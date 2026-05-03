<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

include "../../service/database.php";

// Cek apakah user sudah login
if (!isset($_SESSION['username']) || !isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

// ============================================
// KONFIGURASI
// ============================================
$user_id = $_SESSION['id'];
$paket = 'A';
$part = 'Part2-L';
$instruction_code = 'LP2';

// ============================================
// FUNGSI: CEK STATUS COMPLETION DARI DATABASE
// ============================================
function checkPartCompletion($db, $user_id, $paket, $part) {
    $sql = "SELECT COUNT(*) as count, 
                   MIN(created_at) as first_submit,
                   MAX(created_at) as last_submit
            FROM user_answers 
            WHERE user_id = ? AND paket = ? AND part = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("iss", $user_id, $paket, $part);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return [
        'is_completed' => $row['count'] > 0,
        'answer_count' => (int)$row['count'],
        'first_submit' => $row['first_submit'],
        'last_submit' => $row['last_submit']
    ];
}

// ============================================
// FUNGSI: LOG AKSES ILEGAL
// ============================================
function logIllegalAccess($db, $user_id, $paket, $part, $reason, $ip_address, $user_agent) {
    $sql = "INSERT INTO illegal_access_log 
            (user_id, paket, part, reason, ip_address, user_agent, attempted_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("isssss", $user_id, $paket, $part, $reason, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
        
        error_log("ILLEGAL ACCESS ATTEMPT - User: $user_id, Paket: $paket, Part: $part, Reason: $reason");
    }
}

// ============================================
// FUNGSI: BLOCK USER DAN FORCE LOGOUT
// ============================================
function blockAndLogout($db, $user_id, $paket, $part, $reason) {
    // Log illegal access
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    logIllegalAccess($db, $user_id, $paket, $part, $reason, $ip, $user_agent);
    
    // Set session untuk pesan error
    $_SESSION['blocked_reason'] = $reason;
    $_SESSION['blocked_part'] = $part;
    
    // Catat waktu block di session (untuk mencegah akses ulang)
    $_SESSION["blocked_until_$paket"."_$part"] = time() + (24 * 3600); // Block 24 jam
    
    // Redirect ke dashboard dengan pesan error
    header("Location: ../../dashboard-PAKET-A.php?blocked=true");
    exit();
}

// ============================================
// CEK COMPLETION STATUS
// ============================================
$completion_status = checkPartCompletion($db, $user_id, $paket, $part);

// Jika ini bukan request POST (submit), cek apakah sudah completed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    
    // Cek apakah part sudah selesai
    if ($completion_status['is_completed']) {
        
        // Cek apakah ini akses dari referer yang valid
        $valid_referer = false;
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            // Hanya izinkan dari dashboard
            if (strpos($referer, 'dashboard-PAKET-A.php') !== false) {
                $valid_referer = true;
            }
        }
        
        // Cek apakah ada session block
        $block_key = "blocked_until_$paket"."_$part";
        if (isset($_SESSION[$block_key]) && $_SESSION[$block_key] > time()) {
            $_SESSION['error_message'] = "⛔ Akses ke Part 2 Listening diblokir. Anda sudah menyelesaikan tes ini pada " . 
                                         date('d M Y H:i', strtotime($completion_status['first_submit']));
            header("Location: ../../dashboard-PAKET-A.php");
            exit();
        }
        
        // Log percobaan akses ilegal
        $reason = $valid_referer ? 
                  "Attempted to access completed test from valid referer" : 
                  "Direct URL access to completed test (possibly using back button)";
        
        blockAndLogout($db, $user_id, $paket, $part, $reason);
    }
    
    // Cek apakah ini direct access (tanpa referer yang valid)
    $is_direct_access = !isset($_SERVER['HTTP_REFERER']) || 
                        strpos($_SERVER['HTTP_REFERER'], 'dashboard-PAKET-A.php') === false;
    
    // Jika direct access dan belum completed, log sebagai suspicious
    if ($is_direct_access) {
        error_log("SUSPICIOUS ACCESS - User: $user_id trying to access $part via direct URL");
        
        // Bisa ditambahkan counter untuk track suspicious behavior
        if (!isset($_SESSION['suspicious_access_count'])) {
            $_SESSION['suspicious_access_count'] = 0;
        }
        $_SESSION['suspicious_access_count']++;
        
        // Jika terlalu banyak suspicious access, block
        if ($_SESSION['suspicious_access_count'] > 3) {
            blockAndLogout($db, $user_id, $paket, $part, "Too many suspicious access attempts");
        }
    }
}

// Mapping audio untuk setiap Audio Group
$audio_files = [
    'Announcement A' => '../../Aset/Audio/PaketA_Part2_AnnouncementA.mp3',
    'Announcement B' => '../../Aset/Audio/PaketA_Part2_AnnouncementB.mp3',
    'Announcement C' => '../../Aset/Audio/PaketA_Part2_AnnouncementC.mp3',
    'Announcement D' => '../../Aset/Audio/PaketA_Part2_AnnouncementD.mp3',
    'Announcement E' => '../../Aset/Audio/PaketA_Part2_AnnouncementE.mp3'
];

// ============================================
// AMBIL DATA INSTRUKSI
// ============================================
$sql = "SELECT instruction_content FROM instructions WHERE instruction_code = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("s", $instruction_code);
$stmt->execute();
$result = $stmt->get_result();
$instruksi = $result->fetch_assoc();
$stmt->close();

// ============================================
// AMBIL DATA SOAL (Dikelompokkan per Audio Group)
// ============================================
$sql = "SELECT * FROM listening_question 
        WHERE paket = ? AND part = ? 
        ORDER BY 
            CASE 
                WHEN audio_group = 'Announcement A' THEN 1
                WHEN audio_group = 'Announcement B' THEN 2
                WHEN audio_group = 'Announcement C' THEN 3
                WHEN audio_group = 'Announcement D' THEN 4
                WHEN audio_group = 'Announcement E' THEN 5
                ELSE 6
            END,
            CAST(SUBSTRING(item_code, 3) AS UNSIGNED)"; 
            // 3 adalah perhitungan dimulai dari huru ke tiga contoh LA1 
            
$stmt = $db->prepare($sql);
$stmt->bind_param("ss", $paket, $part);
$stmt->execute();
$result = $stmt->get_result();

// Kelompokkan soal berdasarkan audio_group
$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[$row['audio_group']][] = $row;
}
$stmt->close();

// ============================================
// CEK STATUS AUDIO DARI DATABASE
// ============================================
function getAudioPlayCount($db, $user_id, $paket, $part, $audio_type)
{
    $sql = "SELECT play_count FROM audio_playback_log 
            WHERE user_id = ? AND paket = ? AND part = ? AND audio_type = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("isss", $user_id, $paket, $part, $audio_type);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ? (int)$row['play_count'] : 0;
}

// Ambil status audio instruksi dari database
$instruction_played = getAudioPlayCount($db, $user_id, $paket, $part, 'instruction');

// Ambil status audio untuk setiap message
$message_play_counts = [];
foreach (array_keys($questions) as $audio_group) {
    $message_play_counts[$audio_group] = getAudioPlayCount($db, $user_id, $paket, $part, $audio_group);
}

// ============================================
// PROSES SIMPAN JAWABAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // CEK SEKALI LAGI apakah sudah pernah submit
    $recheck_status = checkPartCompletion($db, $user_id, $paket, $part);
    
    if ($recheck_status['is_completed']) {
        // Sudah pernah submit! Ini adalah duplicate submit
        error_log("DUPLICATE SUBMIT DETECTED - User: $user_id, Part: $part");
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Tes ini sudah selesai dikerjakan sebelumnya',
                'already_completed' => true
            ]);
            exit;
        }
        
        blockAndLogout($db, $user_id, $paket, $part, "Attempted duplicate submission");
    }
    
    $is_auto_submit = isset($_POST['auto_submit']) && $_POST['auto_submit'] === 'true';
    
    // Catat log jika ini auto-submit karena waktu habis
    if ($is_auto_submit) {
        error_log("Auto-submit triggered for user_id: $user_id, paket: $paket, part: $part");
    }
    
    // Mulai transaksi
    $db->begin_transaction();
    
    try {
        foreach ($questions as $group_questions) {
            foreach ($group_questions as $question) {
                $item_code = $question['item_code'];
                $user_answer = $_POST[$item_code] ?? 'INCOMPLETE';

                $sql = "INSERT INTO user_answers (user_id, paket, part, item_code, user_answer)
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE user_answer = VALUES(user_answer)";

                $stmt = $db->prepare($sql);
                $stmt->bind_param("issss", $user_id, $paket, $part, $item_code, $user_answer);
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Commit transaksi
        $db->commit();
        
        // PENTING: Set session block agar tidak bisa akses lagi
        $_SESSION["blocked_until_$paket"."_$part"] = time() + (24 * 3600); // Block 24 jam
        $_SESSION["completed_$paket"."_$part"] = true;
        
        // Log successful submission
        error_log("SUCCESSFUL SUBMISSION - User: $user_id, Part: $part");
        
        // Jika request via AJAX (auto-submit), kirim response JSON
        if ($is_auto_submit && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'Jawaban berhasil disimpan',
                'redirect' => '../../dashboard-PAKET-A.php'
            ]);
            exit;
        }
        
        // Set session message untuk success
        $_SESSION['success_message'] = "✅ Jawaban Part 2 Listening berhasil disimpan!";
        
        // Redirect normal untuk submit manual
        header("location: ../../dashboard-PAKET-A.php");
        exit;
        
    } catch (Exception $e) {
        // Rollback jika ada error
        $db->rollback();
        
        error_log("Error saving answers: " . $e->getMessage());
        
        if ($is_auto_submit && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan jawaban']);
            exit;
        }
        
        $_SESSION['error_message'] = "❌ Gagal menyimpan jawaban. Silakan coba lagi.";
        header("location: Listening_AP2.php");
        exit;
    }
}
?>