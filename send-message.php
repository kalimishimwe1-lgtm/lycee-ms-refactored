<?php
require_once 'config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$name = sanitize($data['name'] ?? '');
$email = sanitize($data['email'] ?? '');
$message = sanitize($data['message'] ?? '');

$errors = [];
if(empty($name)) $errors[] = "Name is required";
if(empty($message)) $errors[] = "Message is required";
if($email && !validateEmail($email)) $errors[] = "Invalid email format";

if(!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

$stmt = $pdo->prepare("INSERT INTO support_messages (sender_name, sender_email, message, status) VALUES (?, ?, ?, 'unread')");
$result = $stmt->execute([$name, $email, $message]);

if($result) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>