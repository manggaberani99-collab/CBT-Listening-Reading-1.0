<?php
// cheating_handler.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "database.php";

// Cek apakah user sudah login
if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Ambil data POST
$user_id = $_POST['user_id'] ?? $_SESSION['id'];
$paket = $_POST['paket'] ?? '';
$part = $_POST['part'] ?? '';
$reason = $_POST['reason'] ?? 'Unknown';
$detail = $_POST['detail'] ?? '';
$exit_count = $_POST['exit_count'] ?? 0;
$timestamp = $_POST['timestamp'] ?? date('Y-m-d H:i:s');

// Convert ISO timestamp (2026-01-18T09:52:23.159Z) to MySQL format (2026-01-18 09:52:23)
if (!empty($timestamp)) {
    // Check if timestamp is in ISO format
    if (strpos($timestamp, 'T') !== false) {
        // Parse ISO format
        $dateTime = DateTime::createFromFormat('Y-m-d\TH:i:s.uP', $timestamp);
        if ($dateTime === false) {
            // Try without milliseconds
            $dateTime = DateTime::createFromFormat('Y-m-d\TH:i:sP', $timestamp);
        }
        if ($dateTime === false) {
            // Try without timezone
            $dateTime = DateTime::createFromFormat('Y-m-d\TH:i:s.u', $timestamp);
        }
        if ($dateTime !== false) {
            $timestamp = $dateTime->format('Y-m-d H:i:s');
        }
    }
}

// Debug: Tampilkan data yang diterima
error_log("=== CHEATING LOG START ===");
error_log("Received Data - User: $user_id, Paket: $paket, Part: $part, Reason: $reason, Detail: $detail, Exit Count: $exit_count, Timestamp: $timestamp");

// Cek koneksi database
if (!$db) {
    error_log("DATABASE CONNECTION FAILED");
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    // Cek apakah table ada
    $tableCheckSql = "SHOW TABLES LIKE 'cheating_log'";
    $tableCheckResult = $db->query($tableCheckSql);
    
    if (!$tableCheckResult) {
        error_log("TABLE CHECK FAILED: " . $db->error);
        throw new Exception("Cannot check if table exists: " . $db->error);
    }
    
    if ($tableCheckResult->num_rows === 0) {
        error_log("TABLE 'cheating_log' DOES NOT EXIST - Creating table...");
        $createTableSql = "CREATE TABLE `cheating_log` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `user_id` int(11) NOT NULL,
          `paket` varchar(10) DEFAULT NULL,
          `part` varchar(20) DEFAULT NULL,
          `reason` varchar(255) NOT NULL,
          `exit_count` int(11) DEFAULT 0,
          `created_at` datetime DEFAULT current_timestamp(),
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$db->query($createTableSql)) {
             throw new Exception("Failed to create table: " . $db->error);
        }
        error_log("Table 'cheating_log' created successfully.");
    }
    
    error_log("Table 'cheating_log' exists - Proceeding with insert");
    
    // Simpan ke database
    $sql = "INSERT INTO cheating_log 
            (user_id, paket, part, reason, exit_count, created_at) 
            VALUES (?, ?, ?, ?, ?, ?)";

    error_log("Preparing SQL: " . $sql);
    $stmt = $db->prepare($sql);
    
    if (!$stmt) {
        error_log("PREPARE FAILED: " . $db->error);
        throw new Exception("Prepare failed: " . $db->error);
    }
    
    error_log("Binding parameters: isssis with values ($user_id, $paket, $part, [reason], $exit_count, $timestamp)");
    $stmt->bind_param("isssis", 
        $user_id, 
        $paket, 
        $part, 
        $reason, 
        $exit_count, 
        $timestamp
    );

    error_log("Executing statement...");
    if ($stmt->execute()) {
        $insert_id = $db->insert_id;
        error_log("SUCCESS: Cheating log saved for user: $user_id (Insert ID: " . $insert_id . ")");
        // Prepare response
        $response = [
            'success' => true,
            'insert_id' => $insert_id,
            'user_disabled' => false,
            'message' => 'Cheating logged'
        ];
    } else {
        error_log("EXECUTE FAILED: " . $stmt->error);
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $stmt->close();
    
    // ------------------------------------------
    // 3-STRIKE RULE IMPLEMENTATION
    // ------------------------------------------
    
    // 1. Hitung total pelanggaran user ini
    $countSql = "SELECT COUNT(*) as total_violation FROM cheating_log WHERE user_id = ?";
    $countStmt = $db->prepare($countSql);
    $countStmt->bind_param("i", $user_id);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult->fetch_assoc();
    $totalViolations = intval($countRow['total_violation']);
    $countStmt->close();

    error_log("Total violations for user $user_id: $totalViolations");

    // 2. Cek apakah sudah mencapai batas 3 kali
    $isDisabled = false;
    $disableMessage = 'Cheating logged';

    // Jika sudah 3 atau lebih, disable akun (jika belum disabled)
    if ($totalViolations >= 3) {
        // Cek status user saat ini dulu
        $checkUserSql = "SELECT status FROM users WHERE id = ?";
        $checkUserStmt = $db->prepare($checkUserSql);
        $checkUserStmt->bind_param("i", $user_id);
        $checkUserStmt->execute();
        $userStatusResult = $checkUserStmt->get_result();
        $userData = $userStatusResult->fetch_assoc();
        $checkUserStmt->close();

        if ($userData && $userData['status'] !== 'disabled') {
            error_log("VIOLATION LIMIT REACHED ($totalViolations) - Disabling user $user_id");
            
            $disableSql = "UPDATE users SET status = 'disabled', disabled_reason = ?, disabled_at = NOW() WHERE id = ?";
            $disableStmt = $db->prepare($disableSql);
            $reasonText = "Auto-disabled: Reached 3 violations limit (Last: $reason)";
            $disableStmt->bind_param("si", $reasonText, $user_id);
            
            if ($disableStmt->execute()) {
                $isDisabled = true;
                $disableMessage = "Account disabled due to MULTIPLE violations ($totalViolations/3).";
                error_log("User $user_id successfully disabled.");
            } else {
                error_log("Failed to disable user $user_id: " . $disableStmt->error);
            }
            $disableStmt->close();
        } else {
            error_log("User $user_id is already disabled or not found.");
            $isDisabled = true; // Sudah disabled sebelumnya
            $disableMessage = "Account is already disabled.";
        }
    }

    // Hanya non-aktifkan user jika request mengandung flag 'finalize' = 1 (Legacy / Manual Finalize override)
    // TAPI dengan aturan baru 3-strike, kita otomatis disable di atas.
    // Kode di bawah ini tetap disimpan untuk backward compatibility jika FE mengirim finalize=1 explicit force disable.
    $finalize = $_POST['finalize'] ?? '0';
    if (!$isDisabled && ($finalize === '1' || $finalize === 'true')) {
        error_log("Finalizing cheating detection (FORCE) and disabling user account: $user_id");
        $disableSql = "UPDATE users SET status = 'disabled', disabled_reason = ?, disabled_at = NOW() WHERE id = ?";
        $disableStmt = $db->prepare($disableSql);
        
        $disableReason = "Auto-disabled due to cheating detected (Force Finalize): " . $reason;
        $disableStmt->bind_param("si", $disableReason, $user_id);
        
        if ($disableStmt->execute()) {
            $isDisabled = true;
            $disableMessage .= ' (Force Finalized)';
        }
        $disableStmt->close();
    }

    // Response
    $response = [
        'success' => true,
        'insert_id' => $insert_id,
        'user_disabled' => $isDisabled,
        'violation_count' => $totalViolations,
        'message' => $disableMessage
    ];

    // Return single JSON response
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("EXCEPTION in cheating_handler: " . $e->getMessage());
    error_log("=== CHEATING LOG END (ERROR) ===");
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

error_log("=== CHEATING LOG END (SUCCESS) ===");

$db->close();
?>