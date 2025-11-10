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
            $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($member);
        } elseif(isset($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $stmt = $db->prepare("SELECT * FROM members WHERE name LIKE ? OR email LIKE ?");
            $stmt->execute([$search, $search]);
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($members);
        } else {
            $stmt = $db->query("SELECT * FROM members ORDER BY id DESC");
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($members);
        }
        break;

    case 'POST':
        $stmt = $db->prepare("INSERT INTO members (name, email, phone, address, status) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            $input['name'],
            $input['email'],
            $input['phone'],
            $input['address'],
            $input['status'] ?? 'active'
        ]);
        echo json_encode(['success' => $result, 'id' => $db->lastInsertId()]);
        break;

    case 'PUT':
        $stmt = $db->prepare("UPDATE members SET name=?, email=?, phone=?, address=?, status=? WHERE id=?");
        $result = $stmt->execute([
            $input['name'],
            $input['email'],
            $input['phone'],
            $input['address'],
            $input['status'],
            $input['id']
        ]);
        echo json_encode(['success' => $result]);
        break;

    case 'DELETE':
        $stmt = $db->prepare("DELETE FROM members WHERE id = ?");
        $result = $stmt->execute([$_GET['id']]);
        echo json_encode(['success' => $result]);
        break;
}
?>