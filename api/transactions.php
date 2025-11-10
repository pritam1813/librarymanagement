<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch($method) {
    case 'GET':
        $stmt = $db->query("SELECT t.*, b.title as book_title, b.author, m.name as member_name, m.email 
                           FROM transactions t 
                           JOIN books b ON t.book_id = b.id 
                           JOIN members m ON t.member_id = m.id 
                           ORDER BY t.id DESC");
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($transactions);
        break;

    case 'POST':
        // Borrow book
        $db->beginTransaction();
        try {
            // Check if book is available
            $stmt = $db->prepare("SELECT available_copies FROM books WHERE id = ?");
            $stmt->execute([$input['book_id']]);
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($book['available_copies'] > 0) {
                // Create transaction with custom dates
                $borrowDate = $input['borrow_date'] ?? date('Y-m-d');
                $dueDate = $input['due_date'] ?? date('Y-m-d', strtotime($borrowDate . ' +15 days'));
                
                $stmt = $db->prepare("INSERT INTO transactions (book_id, member_id, borrow_date, due_date, status, fine_per_day) 
                                    VALUES (?, ?, ?, ?, 'borrowed', 10.00)");
                $stmt->execute([$input['book_id'], $input['member_id'], $borrowDate, $dueDate]);
                
                // Update available copies
                $stmt = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                $stmt->execute([$input['book_id']]);
                
                $db->commit();
                echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            } else {
                $db->rollBack();
                echo json_encode(['success' => false, 'message' => 'Book not available']);
            }
        } catch(Exception $e) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'PUT':
        // Return book
        $db->beginTransaction();
        try {
            if(isset($input['action']) && $input['action'] === 'mark_paid') {
                // Mark fine as paid
                $stmt = $db->prepare("UPDATE transactions SET fine_paid = 'yes' WHERE id = ?");
                $stmt->execute([$input['id']]);
                $db->commit();
                echo json_encode(['success' => true]);
            } else {
                // Return book and calculate fine
                $returnDate = $input['return_date'] ?? date('Y-m-d');
                
                // Get transaction details
                $stmt = $db->prepare("SELECT book_id, due_date, fine_per_day FROM transactions WHERE id = ?");
                $stmt->execute([$input['id']]);
                $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Calculate fine if overdue
                $fineAmount = 0;
                $finePaid = 'na';
                $dueDate = new DateTime($transaction['due_date']);
                $returnDateObj = new DateTime($returnDate);
                
                if($returnDateObj > $dueDate) {
                    $daysLate = $returnDateObj->diff($dueDate)->days;
                    $fineAmount = $daysLate * $transaction['fine_per_day'];
                    $finePaid = 'no';
                }
                
                // Update transaction
                $stmt = $db->prepare("UPDATE transactions SET return_date = ?, status = 'returned', fine_amount = ?, fine_paid = ? WHERE id = ?");
                $stmt->execute([$returnDate, $fineAmount, $finePaid, $input['id']]);
                
                // Update book availability
                $stmt = $db->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
                $stmt->execute([$transaction['book_id']]);
                
                $db->commit();
                echo json_encode(['success' => true, 'fine_amount' => $fineAmount]);
            }
        } catch(Exception $e) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
}
?>