<?php
// logout.php
session_start();

// Cek apakah ini logout karena kecurangan
$cheating = isset($_GET['cheating']) && $_GET['cheating'] === 'true';
$reason = $_GET['reason'] ?? '';
$count = $_GET['count'] ?? 0;

// Simpan log logout (opsional)
if ($cheating) {
    include "service/database.php";
    
    $user_id = $_SESSION['id'] ?? 0;
    $sql = "INSERT INTO cheating_log (user_id, paket, part, reason, exit_count, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($sql);
    
    if ($stmt) {
        $part = $_GET['part'] ?? 'Unknown';
        $paket = $_GET['paket'] ?? 'Unknown';
        $reason_msg = "Auto-logout due to cheating: " . $reason;
        $stmt->bind_param("isssi", $user_id, $paket, $part, $reason_msg, $count);
        $stmt->execute();
        $stmt->close();
        
        // AUTO-DISABLE ACCOUNT
        error_log("Auto-disabling user account in logout: $user_id");
        $disableSql = "UPDATE users SET status = 'disabled', disabled_reason = ?, disabled_at = NOW() 
                       WHERE id = ?";
        $disableStmt = $db->prepare($disableSql);
        
        if ($disableStmt) {
            $disableReason = "Auto-disabled due to cheating: " . $reason;
            $disableStmt->bind_param("si", $disableReason, $user_id);
            $disableStmt->execute();
            $disableStmt->close();
            error_log("Account disabled for user: $user_id");
        }
    }
    $db->close();
}

// Hapus semua session
$_SESSION = array();

// Hapus cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke login dengan pesan kecurangan jika ada
if ($cheating) {
    header("location: index.php?cheating=true&reason=" . urlencode($reason));
} else {
    header("location: index.php");
}
exit;
?>