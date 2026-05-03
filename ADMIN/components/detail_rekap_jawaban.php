<?php
// Ambil parameter dari URL
$user_id = $_GET['user_id'] ?? '';
$paket = $_GET['paket'] ?? '';

if (empty($user_id) || empty($paket)) {
    echo '<div class="alert alert-danger">Parameter tidak lengkap!</div>';
    exit;
}

// Ambil informasi user dengan prepared statement
$sql_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($db, $sql_user);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);
mysqli_stmt_close($stmt_user);

if (!$user) {
    echo '<div class="alert alert-danger">User tidak ditemukan!</div>';
    exit;
}

// Query untuk mendapatkan detail jawaban dengan JOIN ke listening_question dan reading_question
$sql = "
    SELECT 
        ua.id,
        ua.paket,
        ua.part,
        ua.item_code,
        ua.user_answer,
        CASE 
            WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') THEN lq.question_text
            WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R') THEN rq.question_text
            ELSE NULL
        END as question_text,
        CASE 
            WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') THEN lq.correct_answer
            WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R') THEN rq.correct_answer
            ELSE NULL
        END as correct_answer,
        CASE 
            WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') THEN 
                (CASE WHEN ua.user_answer = lq.correct_answer THEN 'Benar' ELSE 'Salah' END)
            WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R') THEN 
                (CASE WHEN ua.user_answer = rq.correct_answer THEN 'Benar' ELSE 'Salah' END)
            ELSE 'N/A'
        END as status,
        ua.created_at
    FROM user_answers ua
    LEFT JOIN listening_question lq ON ua.item_code = lq.item_code 
        AND ua.paket = lq.paket 
        AND ua.part = lq.part
    LEFT JOIN reading_question rq ON ua.item_code = rq.item_code 
        AND ua.paket = rq.paket 
        AND ua.part = rq.part
    WHERE ua.user_id = ? AND ua.paket = ?
    ORDER BY ua.part, ua.item_code
";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "is", $user_id, $paket);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Hitung statistik
$total_soal = 0;
$total_benar = 0;
$total_salah = 0;

// Statistik per part
$stats_per_part = [];

// Store all results for display
$answers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $answers[] = $row;
    $total_soal++;
    
    if ($row['status'] === 'Benar') {
        $total_benar++;
    } else {
        $total_salah++;
    }
    
    // Statistik per part
    $part = $row['part'];
    if (!isset($stats_per_part[$part])) {
        $stats_per_part[$part] = [
            'total' => 0,
            'benar' => 0,
            'salah' => 0
        ];
    }
    $stats_per_part[$part]['total']++;
    if ($row['status'] === 'Benar') {
        $stats_per_part[$part]['benar']++;
    } else {
        $stats_per_part[$part]['salah']++;
    }
}

mysqli_stmt_close($stmt);

$akurasi = $total_soal > 0 ? round(($total_benar / $total_soal) * 100, 2) : 0;

// Handle download CSV
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    ob_clean();
    ob_start();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="detail_jawaban_' . $user['username'] . '_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    ob_end_clean();
    
    $output = fopen('php://output', 'w');
    
    // Header CSV
    fputcsv($output, ['Detail Jawaban User']);
    fputcsv($output, ['Nama', $user['namalengkap']]);
    fputcsv($output, ['Username', $user['username']]);
    fputcsv($output, ['Email', $user['email']]);
    fputcsv($output, ['Sekolah', $user['asalsekolah']]);
    fputcsv($output, ['Kelas', $user['kelas']]);
    fputcsv($output, ['Paket', $paket]);
    fputcsv($output, ['']);
    fputcsv($output, ['Statistik']);
    fputcsv($output, ['Total Soal', $total_soal]);
    fputcsv($output, ['Benar', $total_benar]);
    fputcsv($output, ['Salah', $total_salah]);
    fputcsv($output, ['Akurasi', $akurasi . '%']);
    fputcsv($output, ['']);
    
    // Detail jawaban
    fputcsv($output, ['No', 'Part', 'Item Code', 'Jawaban User', 'Jawaban Benar', 'Status', 'Waktu Menjawab']);
    
    $no = 1;
    foreach ($answers as $row) {
        fputcsv($output, [
            $no++,
            $row['part'],
            $row['item_code'],
            $row['user_answer'],
            $row['correct_answer'],
            $row['status'],
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<div class="mb-3">
    <a href="?table=rekap_jawaban_users" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <a href="?table=detail_rekap_jawaban&user_id=<?php echo $user_id; ?>&paket=<?php echo urlencode($paket); ?>&download=csv" 
       class="btn btn-success">
        <i class="bi bi-download"></i> Download CSV
    </a>
</div>

<!-- Informasi User -->
<div class="card mb-3">
    <div class="card-header bg-primary text-white">
        <h5><i class="bi bi-person-circle"></i> Informasi User</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td width="150"><strong>Nama Lengkap</strong></td>
                        <td>: <?php echo htmlspecialchars($user['namalengkap']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Username</strong></td>
                        <td>: <?php echo htmlspecialchars($user['username']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td>: <?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Sekolah</strong></td>
                        <td>: <?php echo htmlspecialchars($user['asalsekolah']); ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td width="150"><strong>Kelas</strong></td>
                        <td>: <?php echo htmlspecialchars($user['kelas']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Jenis Kelamin</strong></td>
                        <td>: <?php echo htmlspecialchars($user['sex']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Paket Soal</strong></td>
                        <td>: <span class="badge bg-info"><?php echo htmlspecialchars($paket); ?></span></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Statistik Keseluruhan -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="card-title">Total Soal</h6>
                <h2 class="text-primary"><?php echo $total_soal; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="card-title">Benar</h6>
                <h2 class="text-success"><?php echo $total_benar; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="card-title">Salah</h6>
                <h2 class="text-danger"><?php echo $total_salah; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h6 class="card-title">Akurasi</h6>
                <h2 class="text-info"><?php echo $akurasi; ?>%</h2>
            </div>
        </div>
    </div>
</div>

<!-- Statistik Per Part -->
<div class="card mb-3">
    <div class="card-header bg-secondary text-white">
        <h5><i class="bi bi-bar-chart"></i> Statistik Per Part</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Part</th>
                        <th>Total Soal</th>
                        <th>Benar</th>
                        <th>Salah</th>
                        <th>Akurasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats_per_part as $part => $stat): 
                        $part_akurasi = round(($stat['benar'] / $stat['total']) * 100, 2);
                    ?>
                    <tr>
                        <td><strong><?php echo $part; ?></strong></td>
                        <td><?php echo $stat['total']; ?></td>
                        <td><span class="badge bg-success"><?php echo $stat['benar']; ?></span></td>
                        <td><span class="badge bg-danger"><?php echo $stat['salah']; ?></span></td>
                        <td>
                            <strong><?php echo $part_akurasi; ?>%</strong>
                            <?php 
                                if ($part_akurasi >= 80) {
                                    echo '<span class="badge bg-success ms-2">Baik</span>';
                                } elseif ($part_akurasi >= 60) {
                                    echo '<span class="badge bg-warning ms-2">Cukup</span>';
                                } else {
                                    echo '<span class="badge bg-danger ms-2">Kurang</span>';
                                }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Detail Jawaban -->
<div class="card">
    <div class="card-header bg-info text-white">
        <h5><i class="bi bi-list-check"></i> Detail Jawaban</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Part</th>
                        <th>Item Code</th>
                        <th>Pertanyaan</th>
                        <th>Jawaban User</th>
                        <th>Jawaban Benar</th>
                        <th>Status</th>
                        <th>Waktu Menjawab</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    foreach ($answers as $row): 
                    ?>
                    <tr class="<?php echo $row['status'] === 'Benar' ? 'table-success' : 'table-danger'; ?>">
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($row['part']); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['item_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars(substr($row['question_text'], 0, 80)) . '...'; ?></td>
                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['user_answer']); ?></span></td>
                        <td><span class="badge bg-success"><?php echo htmlspecialchars($row['correct_answer']); ?></span></td>
                        <td>
                            <?php if ($row['status'] === 'Benar'): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Benar</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Salah</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($answers)): ?>
                    <tr>
                        <td colspan="8" class="text-center">Belum ada data jawaban</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">