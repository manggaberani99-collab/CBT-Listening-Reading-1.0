<?php
// Ambil parameter sorting dan filter
$sort_by = $_GET['sort_by'] ?? 'u.id';
$sort_order = $_GET['sort_order'] ?? 'DESC';
$search = $_GET['search'] ?? '';
$filter_paket = $_GET['filter_paket'] ?? '';
$filter_sekolah = $_GET['filter_sekolah'] ?? '';

// Toggle sort order untuk next click
$next_order = ($sort_order === 'ASC') ? 'DESC' : 'ASC';

// Query dengan aggregation untuk statistics - menggunakan UNION untuk listening dan reading
$sql = "SELECT 
            u.id,
            u.username,
            u.email,
            u.namalengkap,
            u.asalsekolah,
            u.kelas,
            u.sex,
            u.paket,
            u.created_at,
            COUNT(ua.id) as total_soal,
            SUM(CASE 
                WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') 
                    THEN (CASE WHEN ua.user_answer = lq.correct_answer THEN 1 ELSE 0 END)
                ELSE 0
            END) as benar_listening,
            SUM(CASE 
                WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R')
                    THEN (CASE WHEN ua.user_answer = rq.correct_answer THEN 1 ELSE 0 END)
                ELSE 0
            END) as benar_reading,
            SUM(CASE 
                WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') 
                    THEN (CASE WHEN ua.user_answer = lq.correct_answer THEN 1 ELSE 0 END)
                WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R')
                    THEN (CASE WHEN ua.user_answer = rq.correct_answer THEN 1 ELSE 0 END)
                ELSE 0
            END) as total_benar,
            SUM(CASE 
                WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') 
                    THEN (CASE WHEN ua.user_answer != lq.correct_answer THEN 1 ELSE 0 END)
                WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R')
                    THEN (CASE WHEN ua.user_answer != rq.correct_answer THEN 1 ELSE 0 END)
                ELSE 0
            END) as total_salah,
            ROUND(SUM(CASE 
                WHEN ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L') 
                    THEN (CASE WHEN ua.user_answer = lq.correct_answer THEN 1 ELSE 0 END)
                WHEN ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R')
                    THEN (CASE WHEN ua.user_answer = rq.correct_answer THEN 1 ELSE 0 END)
                ELSE 0
            END) / COUNT(ua.id) * 100, 2) as akurasi
        FROM users u
        LEFT JOIN user_answers ua ON u.id = ua.user_id
        LEFT JOIN listening_question lq ON ua.item_code = lq.item_code AND ua.paket = lq.paket 
            AND ua.part IN ('Part1-L', 'Part2-L', 'Part3-L', 'Part4-L')
        LEFT JOIN reading_question rq ON ua.item_code = rq.item_code AND ua.paket = rq.paket 
            AND ua.part IN ('Part1-R', 'Part2-R', 'Part3-R', 'Part4-R', 'Part5-R')
        WHERE 1=1";

$params = [];

if (!empty($filter_paket)) {
    $sql .= " AND u.paket = ?";
    $params[] = $filter_paket;
}

if (!empty($filter_sekolah)) {
    $sql .= " AND u.asalsekolah = ?";
    $params[] = $filter_sekolah;
}

if (!empty($search)) {
    $sql .= " AND (u.namalengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.asalsekolah LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " GROUP BY u.id ORDER BY {$sort_by} {$sort_order}";

// Handle download CSV - HARUS DI PALING ATAS SEBELUM QUERY NORMAL
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    // Clear semua output buffer yang ada
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers untuk download CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_jawaban_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Execute query untuk CSV
    if (!empty($params)) {
        $stmt_csv = mysqli_prepare($db, $sql);
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt_csv, $types, ...$params);
        mysqli_stmt_execute($stmt_csv);
        $download_result = mysqli_stmt_get_result($stmt_csv);
    } else {
        $download_result = mysqli_query($db, $sql);
    }
    
    $output = fopen('php://output', 'w');
    
    // Header CSV
    fputcsv($output, ['ID', 'Username', 'Email', 'Nama Lengkap', 'Sekolah', 'Kelas', 'Jenis Kelamin', 'Paket', 'Created At', 'Benar Listening', 'Benar Reading', 'Total Butir', 'Benar', 'Salah', 'Akurasi (%)', 'Kategori']);
    
    // Data rows
    while ($row = mysqli_fetch_assoc($download_result)) {
        // Tentukan kategori
        $akurasi = $row['akurasi'] ?? 0;
        if ($akurasi >= 80) {
            $kategori = 'Baik';
        } elseif ($akurasi >= 60) {
            $kategori = 'Cukup';
        } else {
            $kategori = 'Kurang';
        }
        
        // Format created_at
        $created_at = !empty($row['created_at']) ? date('d-m-Y H:i:s', strtotime($row['created_at'])) : '-';
        
        fputcsv($output, [
            $row['id'],
            $row['username'],
            $row['email'],
            $row['namalengkap'],
            $row['asalsekolah'],
            $row['kelas'],
            $row['sex'],
            $row['paket'],
            $created_at,
            $row['benar_listening'] ?? 0,
            $row['benar_reading'] ?? 0,
            $row['total_soal'] ?? 0,
            $row['total_benar'] ?? 0,
            $row['total_salah'] ?? 0,
            $row['akurasi'] ?? 0,
            $kategori
        ]);
    }
    
    fclose($output);
    exit();
}

// Prepare and execute query untuk tampilan normal
if (!empty($params)) {
    $stmt = mysqli_prepare($db, $sql);
    if ($stmt) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    }
} else {
    $result = mysqli_query($db, $sql);
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4>Rekap Jawaban Users</h4>
    </div>
    <div class="card-body">
        <!-- Filter dan Download -->
        <div class="row mb-3">
            <div class="col-md-8">
                <form method="GET" class="d-flex gap-2" style="flex-wrap: wrap;">
                    <input type="hidden" name="table" value="rekap_jawaban_users">
                    <select name="filter_paket" class="form-control form-control-sm">
                        <option value="">Semua Paket</option>
                        <option value="A" <?php echo $filter_paket === 'A' ? 'selected' : ''; ?>>Paket A</option>
                        <option value="B" <?php echo $filter_paket === 'B' ? 'selected' : ''; ?>>Paket B</option>
                    </select>
                    <select name="filter_sekolah" class="form-control form-control-sm">
                        <option value="">Semua Sekolah</option>
                        <option value="SMA Negeri 1 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 1 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 1 Yogyakarta</option>
                        <option value="SMA Negeri 2 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 2 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 2 Yogyakarta</option>
                        <option value="SMA Negeri 3 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 3 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 3 Yogyakarta</option>
                        <option value="SMA Negeri 4 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 4 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 4 Yogyakarta</option>
                        <option value="SMA Negeri 5 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 5 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 5 Yogyakarta</option>
                        <option value="SMA Negeri 6 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 6 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 6 Yogyakarta</option>
                        <option value="SMA Negeri 7 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 7 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 7 Yogyakarta</option>
                        <option value="SMA Negeri 8 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 8 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 8 Yogyakarta</option>
                        <option value="SMA Negeri 9 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 9 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 9 Yogyakarta</option>
                        <option value="SMA Negeri 10 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 10 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 10 Yogyakarta</option>
                        <option value="SMA Negeri 11 Yogyakarta" <?php echo $filter_sekolah === 'SMA Negeri 11 Yogyakarta' ? 'selected' : ''; ?>>SMA Negeri 11 Yogyakarta</option>
                    </select>
                    <input type="text" name="search" class="form-control form-control-sm" 
                           placeholder="Cari nama, username, email atau sekolah..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <?php if (!empty($search) || !empty($filter_paket) || !empty($filter_sekolah)): ?>
                        <a href="?table=rekap_jawaban_users" class="btn btn-sm btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <a href="?table=rekap_jawaban_users&download=csv&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>&sort_by=<?php echo urlencode($sort_by); ?>&sort_order=<?php echo $sort_order; ?>" 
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
                            <a href="?table=rekap_jawaban_users&sort_by=u.id&sort_order=<?php echo ($sort_by === 'u.id') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                ID 
                                <?php if ($sort_by === 'u.id'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=u.username&sort_order=<?php echo ($sort_by === 'u.username') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Username
                                <?php if ($sort_by === 'u.username'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Email</th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=u.namalengkap&sort_order=<?php echo ($sort_by === 'u.namalengkap') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Nama Lengkap
                                <?php if ($sort_by === 'u.namalengkap'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=u.asalsekolah&sort_order=<?php echo ($sort_by === 'u.asalsekolah') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Sekolah
                                <?php if ($sort_by === 'u.asalsekolah'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Kelas</th>
                        <th>Jenis Kelamin</th>
                        <th>Paket</th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=u.created_at&sort_order=<?php echo ($sort_by === 'u.created_at') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Created At
                                <?php if ($sort_by === 'u.created_at'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=benar_listening&sort_order=<?php echo ($sort_by === 'benar_listening') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Benar Listening
                                <?php if ($sort_by === 'benar_listening'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=benar_reading&sort_order=<?php echo ($sort_by === 'benar_reading') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Benar Reading
                                <?php if ($sort_by === 'benar_reading'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=total_soal&sort_order=<?php echo ($sort_by === 'total_soal') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Total Butir
                                <?php if ($sort_by === 'total_soal'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=total_benar&sort_order=<?php echo ($sort_by === 'total_benar') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Benar
                                <?php if ($sort_by === 'total_benar'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=total_salah&sort_order=<?php echo ($sort_by === 'total_salah') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Salah
                                <?php if ($sort_by === 'total_salah'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=rekap_jawaban_users&sort_by=akurasi&sort_order=<?php echo ($sort_by === 'akurasi') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_sekolah=<?php echo urlencode($filter_sekolah); ?>" 
                               class="text-decoration-none text-dark">
                                Akurasi (%)
                                <?php if ($sort_by === 'akurasi'): ?>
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
                    while ($row = mysqli_fetch_assoc($result)): 
                        $count++;
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['namalengkap']); ?></td>
                        <td><?php echo htmlspecialchars($row['asalsekolah'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['kelas'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['sex'] ?? '-'); ?></td>
                        <td><span class="badge bg-info"><?php echo $row['paket']; ?></span></td>
                        <td>
                            <?php 
                            if (!empty($row['created_at'])) {
                                echo date('d-m-Y H:i', strtotime($row['created_at']));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td><span class="badge bg-primary"><?php echo $row['benar_listening'] ?? 0; ?></span></td>
                        <td><span class="badge bg-info"><?php echo $row['benar_reading'] ?? 0; ?></span></td>
                        <td><strong><?php echo $row['total_soal'] ?? 0; ?></strong></td>
                        <td><span class="badge bg-success"><?php echo $row['total_benar'] ?? 0; ?></span></td>
                        <td><span class="badge bg-danger"><?php echo $row['total_salah'] ?? 0; ?></span></td>
                        <td>
                            <strong><?php echo $row['akurasi'] ?? 0; ?>%</strong>
                            <?php 
                                $akurasi = $row['akurasi'] ?? 0;
                                if ($akurasi >= 80) {
                                    echo '<span class="badge bg-success">Baik</span>';
                                } elseif ($akurasi >= 60) {
                                    echo '<span class="badge bg-warning">Cukup</span>';
                                } else {
                                    echo '<span class="badge bg-danger">Kurang</span>';
                                }
                            ?>
                        </td>
                        <td>
                            <a href="appguru.php?table=detail_rekap_jawaban&user_id=<?php echo $row['id']; ?>&paket=<?php echo urlencode($row['paket']); ?>" 
                               class="btn btn-sm btn-info">
                                <i class="bi bi-eye"></i> Detail
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($count === 0): ?>
                    <tr>
                        <td colspan="16" class="text-center">
                            <?php echo !empty($search) || !empty($filter_paket) || !empty($filter_sekolah) ? 'Tidak ada data yang sesuai dengan filter.' : 'Belum ada data user answers.'; ?>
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