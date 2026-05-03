<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "service/database.php";

// Pastikan user sudah login
if (!isset($_SESSION['username'])) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Ambil data user
$user_query = $db->query("SELECT * FROM users WHERE id = $user_id");
$user = $user_query->fetch_assoc();
$paket = $user['paket'];

// QUERY TERPISAH UNTUK LISTENING DAN READING
// Query untuk listening
$listening_query = $db->query("
    SELECT ua.item_code, ua.user_answer, lq.correct_answer 
    FROM user_answers ua 
    LEFT JOIN listening_question lq ON ua.item_code = lq.item_code 
    WHERE ua.user_id = $user_id 
      AND ua.paket = '$paket'
      AND ua.item_code LIKE 'L%'
      AND lq.paket = '$paket'
");

// Query untuk reading  
$reading_query = $db->query("
    SELECT ua.item_code, ua.user_answer, rq.correct_answer 
    FROM user_answers ua 
    LEFT JOIN reading_question rq ON ua.item_code = rq.item_code 
    WHERE ua.user_id = $user_id 
      AND ua.paket = '$paket'
      AND ua.item_code LIKE 'R%'
      AND rq.paket = '$paket'
");

// Array untuk menyimpan hasil
$listening_results = [];
$reading_results = [];
$benar = 0;
$total = 0;

// Proses hasil listening
while ($row = $listening_query->fetch_assoc()) {
    $user_answer = trim($row['user_answer']);
    $correct_answer = trim($row['correct_answer']);
    
    $status = ($user_answer === $correct_answer) ? "✅ Benar" : "❌ Salah";

    $listening_results[] = [
        'item_code' => $row['item_code'],
        'user_answer' => $user_answer,
        'correct_answer' => $correct_answer,
        'status' => $status
    ];

    if ($status === "✅ Benar") {
        $benar++;
    }
    $total++;
}

// Proses hasil reading
while ($row = $reading_query->fetch_assoc()) {
    $user_answer = trim($row['user_answer']);
    $correct_answer = trim($row['correct_answer']);
    
    $status = ($user_answer === $correct_answer) ? "✅ Benar" : "❌ Salah";

    $reading_results[] = [
        'item_code' => $row['item_code'],
        'user_answer' => $user_answer,
        'correct_answer' => $correct_answer,
        'status' => $status
    ];

    if ($status === "✅ Benar") {
        $benar++;
    }
    $total++;
}

// Hitung skor akhir
$skor = ($total > 0) ? round(($benar / $total) * 100, 2) : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Hasil Tes</title>
    <link rel="stylesheet" href="style/dashboard-selesai.css">
</head>
<body>

<?php include "layout/partials/header-dashboard.php"; ?>

<div class="container">
    <h2>📊 Dashboard Hasil Tes</h2>

    <div class="card-info">
        <div class="info">
            <img src="Aset/component/user-svgrepo-com.svg" alt="users-profile" id="gambar-profile">
            
            <p><strong>Nama:</strong> <?= htmlspecialchars($user['namalengkap']) ?></p>
            <p><strong>Sekolah:</strong> <?= htmlspecialchars($user['asalsekolah']) ?></p>
            <p><strong>Kelas:</strong> <?= htmlspecialchars($user['kelas']) ?></p>
            <p><strong>Paket Tes:</strong> <?= htmlspecialchars($paket) ?></p>
            <br>
            <p><strong>Jumlah Benar:</strong> <?= $benar ?> dari <?= $total ?> soal</p>
            <p class="score">🎯 Skor Akhir: <?= $skor ?></p>
        </div>
    </div>

    <?php if ($total > 0): ?>

    <div class="container-tabel">
        <!-- Hasil Listening -->
        <div class="block">
            <h3>🎧 Listening</h3>
            <?php if (!empty($listening_results)): ?>
                <table>
                    <tr>
                        <th>No</th>
                        <th>Kode Soal</th>
                        <th>Jawaban Siswa</th>
                        <th>Kunci Jawaban</th>
                        <th>Status</th>
                    </tr>

                    <?php $no = 1; foreach ($listening_results as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['item_code']) ?></td>
                            <td><?= htmlspecialchars($row['user_answer']) ?></td>
                            <td><?= htmlspecialchars($row['correct_answer']) ?></td>
                            <td><?= $row['status'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p>❌ Tidak ada data listening.</p>
            <?php endif; ?>
        </div>
        
        <!-- Hasil Reading -->
        <div class="block">
            <h3>📖 Reading</h3>
            <?php if (!empty($reading_results)): ?>
                <table>
                    <tr>
                        <th>No</th>
                        <th>Kode Soal</th>
                        <th>Jawaban Siswa</th>
                        <th>Kunci Jawaban</th>
                        <th>Status</th>
                    </tr>

                    <?php $no = 1; foreach ($reading_results as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['item_code']) ?></td>
                            <td><?= htmlspecialchars($row['user_answer']) ?></td>
                            <td><?= htmlspecialchars($row['correct_answer']) ?></td>
                            <td><?= $row['status'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p>❌ Tidak ada data reading.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php else: ?>
        <p>❌ Tidak ada data hasil tes yang ditemukan.</p>
    <?php endif; ?>
</div>

<?php include "layout/partials/footer.php"; ?>
</body>
</html>