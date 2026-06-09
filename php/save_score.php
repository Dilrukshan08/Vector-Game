<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $score = intval($input['score']);
    $userId = $_SESSION['user_id'];
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("INSERT INTO scores (user_id, score) VALUES (?, ?)");
        $stmt->execute([$userId, $score]);
        
        echo json_encode(['success' => true, 'message' => 'Score saved']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to save score']);
    }
}
?>
