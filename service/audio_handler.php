<?php
session_start();
include "database.php";

header('Content-Type: application/json');

// Cek autentikasi
if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['id'];
$paket = $_POST['paket'] ?? '';
$part = $_POST['part'] ?? '';
$audio_type = $_POST['audio_type'] ?? '';

// Validasi parameter
if (empty($paket) || empty($part) || empty($audio_type)) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

// Cek apakah sudah ada record
$sql = "SELECT play_count FROM audio_playback_log 
        WHERE user_id = ? AND paket = ? AND part = ? AND audio_type = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("isss", $user_id, $paket, $part, $audio_type);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing record
    $row = $result->fetch_assoc();
    $new_count = $row['play_count'] + 1;
    
    $sql = "UPDATE audio_playback_log 
            SET play_count = ?, last_played_at = NOW() 
            WHERE user_id = ? AND paket = ? AND part = ? AND audio_type = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("iisss", $new_count, $user_id, $paket, $part, $audio_type);
    $stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'play_count' => $new_count,
        'message' => 'Audio play count updated'
    ]);
} else {
    // Insert new record
    $sql = "INSERT INTO audio_playback_log (user_id, paket, part, audio_type, play_count, last_played_at) 
            VALUES (?, ?, ?, ?, 1, NOW())";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("isss", $user_id, $paket, $part, $audio_type);
    $stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'play_count' => 1,
        'message' => 'Audio play logged'
    ]);
}

$stmt->close();
$db->close();
?>