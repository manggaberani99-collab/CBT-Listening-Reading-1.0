<?php
session_start();
include "database.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['id'];
$paket = $_GET['paket'] ?? 'A';
$part = $_GET['part'] ?? 'Part1-L';

$sql = "SELECT COUNT(*) as count FROM user_answers 
        WHERE user_id = ? AND paket = ? AND part = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("iss", $user_id, $paket, $part);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

echo json_encode([
    'completed' => ($row['count'] > 0),
    'count' => (int)$row['count']
]);
?>