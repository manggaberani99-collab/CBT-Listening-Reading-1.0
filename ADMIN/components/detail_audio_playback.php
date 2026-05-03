<?php
// Ambil ID user dari parameter URL
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$user_id) {
    echo '<div class="alert alert-danger">Parameter user_id tidak valid.</div>';
    exit;
}

// Ambil data user dan paketnya
$sql_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($db, $sql_user);
if (!$stmt_user) {
    die("Error preparing statement: " . mysqli_error($db));
}

mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user_result = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    echo '<div class="alert alert-danger">User tidak ditemukan.</div>';
    exit;
}

// Ambil paket dari data user
$paket = $user['paket'];

if (!$paket) {
    echo '<div class="alert alert-warning">User belum memiliki paket yang ditentukan.</div>';
    exit;
}

// Ambil data audio playback - SEMUA AUDIO (tidak filter audio_type)
$sql_audio = "
    SELECT * 
    FROM audio_playback_log 
    WHERE user_id = ? AND paket = ?
    ORDER BY 
        CASE 
            WHEN part = 'Part1-L' THEN 1
            WHEN part = 'Part2-L' THEN 2
            WHEN part = 'Part3-L' THEN 3
            WHEN part = 'Part4-L' THEN 4
            ELSE 5
        END,
        audio_type
";

$stmt_audio = mysqli_prepare($db, $sql_audio);
if (!$stmt_audio) {
    die("Error preparing statement: " . mysqli_error($db));
}

mysqli_stmt_bind_param($stmt_audio, "is", $user_id, $paket);
mysqli_stmt_execute($stmt_audio);
$audio_result = mysqli_stmt_get_result($stmt_audio);

// Hitung statistik
$total_audios = 0;
$total_plays = 0;
$audio_data = [];

while ($row = mysqli_fetch_assoc($audio_result)) {
    $audio_data[] = $row;
    $total_audios++;
    $total_plays += (int)$row['play_count'];
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="detail_audio_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $user['namalengkap']) . '_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for proper UTF-8 encoding in Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header info user
    fputcsv($output, ['Detail Pemutaran Audio']);
    fputcsv($output, []);
    fputcsv($output, ['ID User', $user['id']]);
    fputcsv($output, ['Nama Lengkap', $user['namalengkap']]);
    fputcsv($output, ['Username', $user['username']]);
    fputcsv($output, ['Email', $user['email']]);
    fputcsv($output, ['Sekolah', $user['asalsekolah']]);
    fputcsv($output, ['Kelas', $user['kelas']]);
    fputcsv($output, ['Paket', $paket]);
    fputcsv($output, []);
    
    // Statistik
    fputcsv($output, ['Total Audio yang Diputar', $total_audios]);
    fputcsv($output, ['Total Pemutaran', $total_plays]);
    fputcsv($output, []);
    
    // Detail
    fputcsv($output, ['Part', 'Tipe Audio', 'Jumlah Pemutaran', 'Batas Maksimal', 'Persentase', 'Terakhir Diputar', 'Status']);
    
    foreach ($audio_data as $row) {
        $max_plays = 2;
        $percentage = round(($row['play_count'] / $max_plays) * 100);
        $status = $row['play_count'] >= $max_plays ? 'Batas Tercapai' : 'Normal';
        
        fputcsv($output, [
            $row['part'],
            $row['audio_type'],
            $row['play_count'],
            $max_plays,
            $percentage . '%',
            $row['last_played_at'] ?? '-',
            $status
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<div class="card">
    <div class="card-header">
        <h4><i class="bi bi-headphones"></i> Detail Pemutaran Audio</h4>
    </div>
    <div class="card-body">
        <!-- Info User -->
        <div class="alert alert-info mb-4">
            <h5>Informasi User</h5>
            <div class="row mt-3">
                <div class="col-md-6">
                    <p><strong>ID User:</strong> <?php echo htmlspecialchars($user['id']); ?></p>
                    <p><strong>Nama Lengkap:</strong> <?php echo htmlspecialchars($user['namalengkap']); ?></p>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Sekolah:</strong> <?php echo htmlspecialchars($user['asalsekolah']); ?></p>
                    <p><strong>Kelas:</strong> <?php echo htmlspecialchars($user['kelas']); ?></p>
                    <p><strong>Jenis Kelamin:</strong> <?php echo htmlspecialchars($user['sex']); ?></p>
                    <p><strong>Paket:</strong> <span class="badge bg-primary"><?php echo htmlspecialchars($paket); ?></span></p>
                </div>
            </div>
        </div>

        <!-- Statistik -->
        <div class="alert alert-warning mb-4">
            <h5><i class="bi bi-graph-up"></i> Statistik Pemutaran Audio</h5>
            <div class="row mt-3">
                <div class="col-md-6 text-center">
                    <div style="font-size: 48px; font-weight: bold; color: #2196F3;">
                        <?php echo $total_audios; ?>
                    </div>
                    <div style="font-size: 18px;">Total Audio yang Diputar</div>
                </div>
                <div class="col-md-6 text-center">
                    <div style="font-size: 48px; font-weight: bold; color: #FF9800;">
                        <?php echo $total_plays; ?>x
                    </div>
                    <div style="font-size: 18px;">Total Pemutaran</div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mb-4" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="?table=audio_playback_log" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="?table=detail_audio_playback&user_id=<?php echo $user_id; ?>&export=csv" class="btn btn-success">
                <i class="bi bi-download"></i> Download CSV
            </a>
        </div>

        <!-- Tabel Detail -->
        <h5 class="mb-3">Detail Pemutaran Per Audio</h5>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Part</th>
                        <th>Tipe Audio</th>
                        <th>Jumlah Pemutaran</th>
                        <th>Terakhir Diputar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (count($audio_data) > 0):
                        foreach ($audio_data as $row):
                            $max_plays = 2; // Batas maksimal pemutaran
                            $play_count = (int)$row['play_count'];
                            $is_maxed = $play_count >= $max_plays;
                            $percentage = min(100, round(($play_count / $max_plays) * 100));
                    ?>
                    <tr class="<?php echo $is_maxed ? 'table-warning' : ''; ?>">
                        <td><strong><?php echo htmlspecialchars($row['part']); ?></strong></td>
                        <td>
                            <span class="badge bg-secondary">
                                <?php echo htmlspecialchars($row['audio_type']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <strong style="font-size: 24px; color: #FF9800;"><?php echo $play_count; ?>x</strong>
                                <small class="text-muted">/ <?php echo $max_plays; ?>x</small>
                                <div style="flex: 1;">
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar <?php echo $is_maxed ? 'bg-danger' : 'bg-success'; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%"
                                             aria-valuenow="<?php echo $play_count; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="<?php echo $max_plays; ?>">
                                            <?php echo $percentage; ?>%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                            if (!empty($row['last_played_at'])) {
                                echo '<i class="bi bi-clock"></i> ' . date('d/m/Y H:i:s', strtotime($row['last_played_at']));
                            } else {
                                echo '<span class="text-muted">-</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($is_maxed): ?>
                                <span class="badge bg-danger" style="font-size: 14px; padding: 8px 12px;">
                                    <i class="bi bi-exclamation-triangle"></i> Batas Tercapai
                                </span>
                            <?php else: ?>
                                <span class="badge bg-success" style="font-size: 14px; padding: 8px 12px;">
                                    <i class="bi bi-check-circle"></i> Normal
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding: 40px;">
                            <i class="bi bi-inbox" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                            <strong>Belum ada aktivitas pemutaran audio</strong>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">