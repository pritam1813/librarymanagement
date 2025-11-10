<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch($method) {
    case 'GET':
        if(isset($_GET['id'])) {
            $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($book);
        } elseif(isset($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $stmt = $db->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?");
            $stmt->execute([$search, $search, $search]);
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($books);
        } else {
            $stmt = $db->query("SELECT * FROM books ORDER BY id DESC");
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($books);
        }
        break;

    case 'POST':
        $stmt = $db->prepare("INSERT INTO books (title, author, isbn, publisher, publication_year, category, total_copies, available_copies) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            $input['title'],
            $input['author'],
            $input['isbn'],
            $input['publisher'],
            $input['publication_year'],
            $input['category'],
            $input['total_copies'],
            $input['available_copies']
        ]);
        echo json_encode(['success' => $result, 'id' => $db->lastInsertId()]);
        break;

    case 'PUT':
        $stmt = $db->prepare("UPDATE books SET title=?, author=?, isbn=?, publisher=?, publication_year=?, 
                             category=?, total_copies=?, available_copies=? WHERE id=?");
        $result = $stmt->execute([
            $input['title'],
            $input['author'],
            $input['isbn'],
            $input['publisher'],
            $input['publication_year'],
            $input['category'],
            $input['total_copies'],
            $input['available_copies'],
            $input['id']
        ]);
        echo json_encode(['success' => $result]);
        break;

    case 'DELETE':
        $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
        $result = $stmt->execute([$_GET['id']]);
        echo json_encode(['success' => $result]);
        break;
}
?>