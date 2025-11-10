<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch($method) {
    case 'POST':
        // Register new user
        if(isset($input['action']) && $input['action'] === 'register') {
            if(!isset($input['username']) || !isset($input['password']) || !isset($input['full_name'])) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                break;
            }
            
            // Check if username already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$input['username']]);
            if($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Username already exists']);
                break;
            }
            
            // Hash the password
            $password_hash = password_hash($input['password'], PASSWORD_BCRYPT);
            
            // Insert new user
            $stmt = $db->prepare("INSERT INTO users (username, password, full_name) VALUES (?, ?, ?)");
            if($stmt->execute([$input['username'], $password_hash, $input['full_name']])) {
                echo json_encode(['success' => true, 'message' => 'User registered successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registration failed']);
            }
            break;
        }
        // Login
        if(isset($input['action']) && $input['action'] === 'login') {
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$input['username']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($user && password_verify($input['password'], $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                echo json_encode(['success' => true, 'user' => [
                    'username' => $user['username'],
                    'full_name' => $user['full_name']
                ]]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            }
        }
        // Logout
        elseif(isset($input['action']) && $input['action'] === 'logout') {
            session_destroy();
            echo json_encode(['success' => true]);
        }
        break;
    
    case 'GET':
        // Check if logged in
        if(isset($_SESSION['user_id'])) {
            echo json_encode([
                'logged_in' => true,
                'user' => [
                    'username' => $_SESSION['username'],
                    'full_name' => $_SESSION['full_name']
                ]
            ]);
        } else {
            echo json_encode(['logged_in' => false]);
        }
        break;
}
?>