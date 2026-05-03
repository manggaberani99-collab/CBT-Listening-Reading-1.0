<?php
// Ambil parameter sorting dan filter
$sort_by = $_GET['sort_by'] ?? 'ua.created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';
$search = $_GET['search'] ?? '';
$filter_paket = $_GET['filter_paket'] ?? '';
$filter_part = $_GET['filter_part'] ?? '';

// Toggle sort order untuk next click
$next_order = ($sort_order === 'ASC') ? 'DESC' : 'ASC';

// Query dengan sorting dan filter
$sql = "SELECT ua.*, u.username, u.namalengkap, u.asalsekolah 
        FROM user_answers ua 
        LEFT JOIN users u ON ua.user_id = u.id 
        WHERE 1=1";
$params = [];

if (!empty($filter_paket)) {
    $sql .= " AND ua.paket = ?";
    $params[] = $filter_paket;
}

if (!empty($filter_part)) {
    $sql .= " AND ua.part = ?";
    $params[] = $filter_part;
}

if (!empty($search)) {
    $sql .= " AND (u.namalengkap LIKE ? OR u.username LIKE ? OR ua.item_code LIKE ? OR u.asalsekolah LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY {$sort_by} {$sort_order}";

// Prepare and execute query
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

// Handle download CSV
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    ob_clean();
    ob_start();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="user_answers_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    ob_end_clean();
    
    // Re-execute query untuk CSV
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
    
    fputcsv($output, ['ID', 'User', 'Username', 'Asal Sekolah', 'Paket', 'Part', 'Item Code', 'User Answer', 'Timestamp']);
    
    while ($row = mysqli_fetch_assoc($download_result)) {
        fputcsv($output, [
            $row['id'],
            $row['namalengkap'],
            $row['username'],
            $row['asalsekolah'],
            $row['paket'],
            $row['part'],
            $row['item_code'],
            $row['user_answer'],
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4>User Answers</h4>
    </div>
    <div class="card-body">
        <!-- Filter dan Download -->
        <div class="row mb-3">
            <div class="col-md-8">
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="table" value="user_answers">
                    <select name="filter_paket" class="form-control form-control-sm">
                        <option value="">Semua Paket</option>
                        <option value="A" <?php echo $filter_paket === 'A' ? 'selected' : ''; ?>>Paket A</option>
                        <option value="B" <?php echo $filter_paket === 'B' ? 'selected' : ''; ?>>Paket B</option>
                    </select>
                    <select name="filter_part" class="form-control form-control-sm">
                        <option value="">Semua Part</option>
                        <option value="Part1-R" <?php echo $filter_part === 'Part1-R' ? 'selected' : ''; ?>>Part1-R</option>
                        <option value="Part2-R" <?php echo $filter_part === 'Part2-R' ? 'selected' : ''; ?>>Part2-R</option>
                        <option value="Part3-R" <?php echo $filter_part === 'Part3-R' ? 'selected' : ''; ?>>Part3-R</option>
                        <option value="Part4-R" <?php echo $filter_part === 'Part4-R' ? 'selected' : ''; ?>>Part4-R</option>
                        <option value="Part5-R" <?php echo $filter_part === 'Part5-R' ? 'selected' : ''; ?>>Part5-R</option>
                        <option value="Part1-L" <?php echo $filter_part === 'Part1-L' ? 'selected' : ''; ?>>Part1-L</option>
                        <option value="Part2-L" <?php echo $filter_part === 'Part2-L' ? 'selected' : ''; ?>>Part2-L</option>
                        <option value="Part3-L" <?php echo $filter_part === 'Part3-L' ? 'selected' : ''; ?>>Part3-L</option>
                        <option value="Part4-L" <?php echo $filter_part === 'Part4-L' ? 'selected' : ''; ?>>Part4-L</option>
                    </select>
                    <input type="text" name="search" class="form-control form-control-sm" 
                           placeholder="Cari nama, username, sekolah atau item code..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <?php if (!empty($search) || !empty($filter_paket) || !empty($filter_part)): ?>
                        <a href="?table=user_answers" class="btn btn-sm btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <a href="?table=user_answers&download=csv&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>&sort_by=<?php echo urlencode($sort_by); ?>&sort_order=<?php echo $sort_order; ?>" 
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
                            <a href="?table=user_answers&sort_by=ua.id&sort_order=<?php echo ($sort_by === 'ua.id') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                ID 
                                <?php if ($sort_by === 'ua.id'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=user_answers&sort_by=u.namalengkap&sort_order=<?php echo ($sort_by === 'u.namalengkap') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                User
                                <?php if ($sort_by === 'u.namalengkap'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=user_answers&sort_by=u.asalsekolah&sort_order=<?php echo ($sort_by === 'u.asalsekolah') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                Sekolah
                                <?php if ($sort_by === 'u.asalsekolah'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=user_answers&sort_by=ua.paket&sort_order=<?php echo ($sort_by === 'ua.paket') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                Paket
                                <?php if ($sort_by === 'ua.paket'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?table=user_answers&sort_by=ua.part&sort_order=<?php echo ($sort_by === 'ua.part') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                Part
                                <?php if ($sort_by === 'ua.part'): ?>
                                    <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Item Code</th>
                        <th>User Answer</th>
                        <th>
                            <a href="?table=user_answers&sort_by=ua.created_at&sort_order=<?php echo ($sort_by === 'ua.created_at') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                               class="text-decoration-none text-dark">
                                Timestamp
                                <?php if ($sort_by === 'ua.created_at'): ?>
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
                        <td><?php echo htmlspecialchars($row['namalengkap']) . ' (' . htmlspecialchars($row['username']) . ')'; ?></td>
                        <td><?php echo htmlspecialchars($row['asalsekolah'] ?? '-'); ?></td>
                        <td><?php echo $row['paket']; ?></td>
                        <td><?php echo $row['part']; ?></td>
                        <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                        <td><span class="badge bg-info"><?php echo $row['user_answer']; ?></span></td>
                        <td><?php echo $row['created_at']; ?></td>
                        <td>
                            <a href="?table=user_answer_details&answer_id=<?php echo $row['id']; ?>" 
                               class="btn btn-sm btn-info">
                                <i class="bi bi-eye"></i> Detail
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($count === 0): ?>
                    <tr>
                        <td colspan="9" class="text-center">
                            <?php echo !empty($search) || !empty($filter_paket) || !empty($filter_part) ? 'Tidak ada data yang sesuai dengan filter.' : 'Belum ada user answers.'; ?>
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