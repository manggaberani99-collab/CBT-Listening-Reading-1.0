<?php
/**
 * clear_user_session.php
 * 
 * Tool untuk membersihkan SESSION dan DATABASE secara bersamaan
 * Upload file ini ke root folder project Anda
 */

session_start();
include "service/database.php";

// KONFIGURASI - Ganti dengan username yang ingin dibersihkan
$target_username = "paketAAA"; // <-- GANTI INI

echo "<h2>🗑️ Complete User Session & Database Cleanup</h2>";
echo "<hr>";

// ============================================
// STEP 1: HAPUS DATA DARI DATABASE
// ============================================
echo "<h3>📊 Step 1: Database Cleanup</h3>";

try {
    // Cari user_id berdasarkan username
    $sql = "SELECT id, username, email FROM users WHERE username = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $target_username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo "❌ User '$target_username' tidak ditemukan di database.<br>";
        echo "<p style='color: orange;'>Lanjut ke pembersihan session...</p>";
        $user_id = null;
    } else {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $username = $user['username'];
        $email = $user['email'];
        
        echo "<strong>Target User:</strong><br>";
        echo "- ID: $user_id<br>";
        echo "- Username: $username<br>";
        echo "- Email: $email<br>";
        echo "<hr>";
        
        // Daftar tabel yang perlu dibersihkan
        $tables_to_clean = [
            ['table' => 'user_answers', 'field' => 'user_id'],
            ['table' => 'audio_playback_log', 'field' => 'user_id'],
            ['table' => 'cheating_log', 'field' => 'user_id'],
            ['table' => 'illegal_access_log', 'field' => 'user_id'],
            ['table' => 'suspicious_activity', 'field' => 'user_id'],
        ];
        
        $total_deleted = 0;
        
        foreach ($tables_to_clean as $table_info) {
            $table = $table_info['table'];
            $field = $table_info['field'];
            
            // Cek apakah tabel ada
            $check_table = $db->query("SHOW TABLES LIKE '$table'");
            if ($check_table->num_rows === 0) {
                echo "⚠️ Tabel <code>$table</code> tidak ada (skip)<br>";
                continue;
            }
            
            // Hitung jumlah record
            $count_sql = "SELECT COUNT(*) as total FROM `$table` WHERE `$field` = ?";
            $count_stmt = $db->prepare($count_sql);
            $count_stmt->bind_param("i", $user_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $total_records = $count_row['total'];
            $count_stmt->close();
            
            if ($total_records > 0) {
                // Hapus data
                $delete_sql = "DELETE FROM `$table` WHERE `$field` = ?";
                $delete_stmt = $db->prepare($delete_sql);
                $delete_stmt->bind_param("i", $user_id);
                
                if ($delete_stmt->execute()) {
                    $affected = $delete_stmt->affected_rows;
                    echo "✅ <code>$table</code>: $affected records dihapus<br>";
                    $total_deleted += $affected;
                } else {
                    echo "❌ <code>$table</code>: Gagal - " . $delete_stmt->error . "<br>";
                }
                $delete_stmt->close();
            } else {
                echo "ℹ️ <code>$table</code>: Tidak ada data<br>";
            }
        }
        
        echo "<p style='font-weight: bold; color: green;'>Total $total_deleted records dihapus dari database</p>";
    }
    $stmt->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// ============================================
// STEP 2: HAPUS SESSION BLOCKS
// ============================================
echo "<h3>🔓 Step 2: Clear Session Blocks</h3>";

$session_cleaned = false;
$session_keys_removed = [];

// Daftar semua part yang ada
$all_parts = [
    'Part1-L', 'Part2-L', 'Part3-L', 'Part4-L',
    'Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R'
];

$pakets = ['A', 'B'];

foreach ($pakets as $paket) {
    foreach ($all_parts as $part) {
        // Hapus session block
        $block_key = "blocked_until_{$paket}_{$part}";
        if (isset($_SESSION[$block_key])) {
            unset($_SESSION[$block_key]);
            $session_keys_removed[] = $block_key;
            $session_cleaned = true;
        }
        
        // Hapus session completed
        $completed_key = "completed_{$paket}_{$part}";
        if (isset($_SESSION[$completed_key])) {
            unset($_SESSION[$completed_key]);
            $session_keys_removed[] = $completed_key;
            $session_cleaned = true;
        }
    }
}

// Hapus session lain yang berkaitan dengan blocking
$other_session_keys = [
    'blocked_reason',
    'blocked_part',
    'suspicious_access_count',
    'error_message',
    'success_message'
];

foreach ($other_session_keys as $key) {
    if (isset($_SESSION[$key])) {
        unset($_SESSION[$key]);
        $session_keys_removed[] = $key;
        $session_cleaned = true;
    }
}

if ($session_cleaned) {
    echo "✅ Session blocks berhasil dihapus:<br>";
    echo "<ul>";
    foreach ($session_keys_removed as $key) {
        echo "<li><code>$key</code></li>";
    }
    echo "</ul>";
    echo "<p style='font-weight: bold; color: green;'>Total " . count($session_keys_removed) . " session keys dihapus</p>";
} else {
    echo "ℹ️ Tidak ada session block yang perlu dihapus<br>";
}

echo "<hr>";

// ============================================
// STEP 3: INSTRUKSI TAMBAHAN
// ============================================
echo "<h3>📝 Step 3: Final Instructions</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>";
echo "<strong>⚠️ PENTING - Lakukan langkah berikut:</strong><br><br>";
echo "1. <strong>LOGOUT</strong> dari akun saat ini<br>";
echo "2. <strong>TUTUP SEMUA TAB</strong> browser<br>";
echo "3. <strong>CLEAR BROWSER CACHE & COOKIES</strong>:<br>";
echo "&nbsp;&nbsp;&nbsp;- Chrome: Ctrl+Shift+Delete → Pilih 'All time' → Clear<br>";
echo "&nbsp;&nbsp;&nbsp;- Firefox: Ctrl+Shift+Delete → Everything → Clear Now<br>";
echo "4. <strong>RESTART BROWSER</strong><br>";
echo "5. <strong>LOGIN KEMBALI</strong> dengan user baru<br>";
echo "</div>";

echo "<hr>";

// ============================================
// STEP 4: VERIFIKASI
// ============================================
echo "<h3>🔍 Step 4: Verification</h3>";

if ($user_id) {
    $remaining_data = false;
    
    $verify_tables = [
        'user_answers' => 'user_id',
        'audio_playback_log' => 'user_id',
        'cheating_log' => 'user_id',
        'illegal_access_log' => 'user_id'
    ];
    
    foreach ($verify_tables as $table => $field) {
        $check_table = $db->query("SHOW TABLES LIKE '$table'");
        if ($check_table->num_rows === 0) continue;
        
        $verify_sql = "SELECT COUNT(*) as total FROM `$table` WHERE `$field` = ?";
        $verify_stmt = $db->prepare($verify_sql);
        $verify_stmt->bind_param("i", $user_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        $verify_row = $verify_result->fetch_assoc();
        
        if ($verify_row['total'] > 0) {
            echo "⚠️ <code>$table</code>: Masih ada {$verify_row['total']} records!<br>";
            $remaining_data = true;
        }
        $verify_stmt->close();
    }
    
    if (!$remaining_data) {
        echo "✅ Database bersih - tidak ada data tersisa<br>";
    }
} else {
    echo "ℹ️ Skip verifikasi database (user tidak ditemukan)<br>";
}

// Verifikasi session
$remaining_sessions = [];
foreach ($pakets as $paket) {
    foreach ($all_parts as $part) {
        $block_key = "blocked_until_{$paket}_{$part}";
        if (isset($_SESSION[$block_key])) {
            $remaining_sessions[] = $block_key;
        }
    }
}

if (count($remaining_sessions) > 0) {
    echo "<br>⚠️ Masih ada session blocks:<br>";
    echo "<ul>";
    foreach ($remaining_sessions as $key) {
        echo "<li><code>$key</code></li>";
    }
    echo "</ul>";
} else {
    echo "<br>✅ Session bersih - tidak ada blocks tersisa<br>";
}

echo "<hr>";
echo "<h3 style='color: green;'>✅ Cleanup Process Complete!</h3>";
echo "<p>User '$target_username' sekarang dapat mendaftar ulang dan mengerjakan tes dari awal.</p>";

// Tombol logout
echo "<br><br>";
echo "<form method='POST' action='logout.php'>";
echo "<button type='submit' style='padding: 15px 30px; background: #dc3545; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;'>";
echo "🚪 LOGOUT SEKARANG";
echo "</button>";
echo "</form>";

$db->close();
?>

<style>
    body {
        font-family: Arial, sans-serif;
        max-width: 900px;
        margin: 20px auto;
        padding: 20px;
        background: #f5f5f5;
    }
    h2, h3 {
        color: #333;
    }
    code {
        background: #e0e0e0;
        padding: 2px 6px;
        border-radius: 3px;
        font-family: monospace;
    }
    hr {
        border: none;
        border-top: 2px solid #ddd;
        margin: 20px 0;
    }
</style>