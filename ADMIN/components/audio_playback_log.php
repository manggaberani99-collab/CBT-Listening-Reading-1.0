<?php
// Ambil parameter sorting dan filter
$sort_by = $_GET['sort_by'] ?? 'last_activity';
$sort_order = $_GET['sort_order'] ?? 'DESC';
$search = $_GET['search'] ?? '';
$filter_paket = $_GET['filter_paket'] ?? '';

// Toggle sort order untuk next click
$next_order = ($sort_order === 'ASC') ? 'DESC' : 'ASC';

// Query dengan aggregation - SEMUA AUDIO (tidak filter audio_type)
$sql = "SELECT 
            u.id as user_id,
            u.username,
            u.namalengkap,
            u.asalsekolah,
            u.kelas,
            u.paket,
            COUNT(DISTINCT apl.part) as total_parts,
            COALESCE(SUM(apl.play_count), 0) as total_plays,
            MAX(apl.last_played_at) as last_activity
        FROM users u
        LEFT JOIN audio_playback_log apl ON u.id = apl.user_id
        WHERE 1=1";

$params = [];
$types = '';

if (!empty($filter_paket)) {
    $sql .= " AND u.paket = ?";
    $params[] = $filter_paket;
    $types .= 's';
}

if (!empty($search)) {
    $sql .= " AND (u.namalengkap LIKE ? OR u.username LIKE ? OR u.asalsekolah LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$sql .= " GROUP BY u.id, u.username, u.namalengkap, u.asalsekolah, u.kelas, u.paket";
$sql .= " ORDER BY {$sort_by} {$sort_order}";

// Prepare and execute query
$result = null;
if (!empty($params)) {
    $stmt = mysqli_prepare($db, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        die("Error preparing statement: " . mysqli_error($db));
    }
} else {
    $result = mysqli_query($db, $sql);
    if (!$result) {
        die("Error executing query: " . mysqli_error($db));
    }
}

// Handle download CSV
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audio_playback_log_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Re-execute query untuk CSV
    if (!empty($params)) {
        $stmt_csv = mysqli_prepare($db, $sql);
        if ($stmt_csv) {
            mysqli_stmt_bind_param($stmt_csv, $types, ...$params);
            mysqli_stmt_execute($stmt_csv);
            $download_result = mysqli_stmt_get_result($stmt_csv);
        }
    } else {
        $download_result = mysqli_query($db, $sql);
    }
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for proper UTF-8 encoding in Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['ID User', 'Username', 'Nama Lengkap', 'Sekolah', 'Kelas', 'Paket', 'Total Part', 'Total Pemutaran', 'Aktivitas Terakhir']);
    
    if ($download_result) {
        while ($row = mysqli_fetch_assoc($download_result)) {
            fputcsv($output, [
                $row['user_id'],
                $row['username'],
                $row['namalengkap'],
                $row['asalsekolah'] ?? '-',
                $row['kelas'] ?? '-',
                $row['paket'] ?? '-',
                $row['total_parts'] ?? 0,
                $row['total_plays'] ?? 0,
                $row['last_activity'] ?? '-'
            ]);
        }
    }
    
    fclose($output);
    exit();
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4><i class="bi bi-headphones"></i> Log Pemutaran Audio</h4>
    </div>
    <div class="card-body">
        <!-- Filter dan Download -->
        <div class="row mb-3">
            <div class="col-md-8">
                <form method="GET" class="d-flex gap-2" style="flex-wrap: wrap;">
                    <input type="hidden" name="table" value="audio_playback_log">
                    
                    <select name="filter_paket" class="form-control form-control-sm" style="width: auto;">
                        <option value="">Semua Paket</option>
                        <option value="A" <?php echo $filter_paket === 'A' ? 'selected' : ''; ?>>Paket A</option>
                        <option value="B" <?php echo $filter_paket === 'B' ? 'selected' : ''; ?>>Paket B</option>
                    </select>
                    
                    <input type="text" name="search" class="form-control form-control-sm" 
                           placeholder="Cari nama, username, atau sekolah..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           style="min-width: 250px;">
                    
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    
                    <?php if (!empty($search) || !empty($filter_paket)): ?>
                        <a href="?table=audio_playback_log" class="btn btn-sm btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <a href="?table=audio_playback_log&download=csv&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&sort_by=<?php echo urlencode($sort_by); ?>&sort_order=<?php echo $sort_order; ?>" 
                   class="btn btn-sm btn-success">
                    <i class="bi bi-download"></i> Download CSV
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>
                            <a href="?table=audio_playback_log&sort_by=user_id&sort_order=<?php echo ($sort_by === 'user_id') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>" 
                               class="text-decoration-none text-dark">
                                ID
                                <?php if ($sort_by === 'user_id'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Username</th>
                        <th>
                            <a href="?table=audio_playback_log&sort_by=namalengkap&sort_order=<?php echo ($sort_by === 'namalengkap') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>" 
                               class="text-decoration-none text-dark">
                                Nama Lengkap
                                <?php if ($sort_by === 'namalengkap'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Sekolah</th>
                        <th>Kelas</th>
                        <th>Paket</th>
                        <th>
                            <a href="?table=audio_playback_log&sort_by=total_parts&sort_order=<?php echo ($sort_by === 'total_parts') ? $next_order : 'DESC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>" 
                               class="text-decoration-none text-dark">
                                Total Part
                                <?php if ($sort_by === 'total_parts'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=audio_playback_log&sort_by=total_plays&sort_order=<?php echo ($sort_by === 'total_plays') ? $next_order : 'DESC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>" 
                               class="text-decoration-none text-dark">
                                Total Pemutaran
                                <?php if ($sort_by === 'total_plays'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=audio_playback_log&sort_by=last_activity&sort_order=<?php echo ($sort_by === 'last_activity') ? $next_order : 'DESC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>" 
                               class="text-decoration-none text-dark">
                                Aktivitas Terakhir
                                <?php if ($sort_by === 'last_activity'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 0;
                    if ($result):
                        while ($row = mysqli_fetch_assoc($result)): 
                            $count++;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['namalengkap']); ?></td>
                        <td><?php echo htmlspecialchars($row['asalsekolah'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['kelas'] ?? '-'); ?></td>
                        <td>
                            <?php if ($row['paket']): ?>
                                <span class="badge bg-info"><?php echo htmlspecialchars($row['paket']); ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-primary"><?php echo (int)($row['total_parts'] ?? 0); ?> part</span></td>
                        <td><strong><?php echo (int)($row['total_plays'] ?? 0); ?>x</strong></td>
                        <td>
                            <?php 
                            if (!empty($row['last_activity'])) {
                                echo '<i class="bi bi-clock"></i> ' . date('d/m/Y H:i', strtotime($row['last_activity']));
                            } else {
                                echo '<span class="text-muted">Belum ada</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($row['paket']): ?>
                                <a href="?table=detail_audio_playback&user_id=<?php echo $row['user_id']; ?>" 
                                   class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">Paket belum ditentukan</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    endif;
                    ?>
                    <?php if ($count === 0): ?>
                    <tr>
                        <td colspan="10" class="text-center">
                            <?php echo !empty($search) || !empty($filter_paket) ? 'Tidak ada data yang sesuai dengan filter.' : 'Belum ada data audio playback.'; ?>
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