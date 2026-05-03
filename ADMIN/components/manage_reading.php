<?php
// Ambil parameter sorting dan filter
$sort_by = $_GET['sort_by'] ?? 'id';
$sort_order = $_GET['sort_order'] ?? 'ASC';
$search = $_GET['search'] ?? '';
$filter_paket = $_GET['filter_paket'] ?? '';
$filter_part = $_GET['filter_part'] ?? '';

// Toggle sort order untuk next click
$next_order = ($sort_order === 'ASC') ? 'DESC' : 'ASC';

// Query dengan sorting dan filter
$sql = "SELECT * FROM reading_question WHERE 1=1";
$params = [];

if (!empty($filter_paket)) {
    $sql .= " AND paket = ?";
    $params[] = $filter_paket;
}

if (!empty($filter_part)) {
    $sql .= " AND part = ?";
    $params[] = $filter_part;
}

if (!empty($search)) {
    $sql .= " AND (item_code LIKE ? OR question_text LIKE ?)";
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
    header('Content-Disposition: attachment; filename="reading_questions_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    ob_end_clean();
    
    $download_result = mysqli_query($db, $sql);
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['ID', 'Paket', 'Part', 'Item Code', 'Question Text', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Answer', 'Teks Group']);
    
    while ($row = mysqli_fetch_assoc($download_result)) {
        fputcsv($output, [
            $row['id'],
            $row['paket'],
            $row['part'],
            $row['item_code'],
            $row['question_text'],
            $row['option_a'],
            $row['option_b'],
            $row['option_c'],
            $row['option_d'],
            $row['correct_answer'],
            $row['text_group']
        ]);
    }
    
    fclose($output);
    exit();
}

// Jika edit, ambil data soal
$edit_data = null;
if ($action === 'edit' && $id) {
    $edit_data = getDataById($db, 'reading_question', $id);
}
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h4><?php echo $edit_data ? 'Edit Soal Reading' : 'Tambah Soal Reading'; ?></h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="table" value="reading_question">
                    <input type="hidden" name="action" value="<?php echo $edit_data ? 'edit' : 'add'; ?>">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label>Paket</label>
                        <select name="paket" class="form-control" required>
                            <option value="">Pilih Paket</option>
                            <option value="A" <?php echo ($edit_data['paket'] ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                            <option value="B" <?php echo ($edit_data['paket'] ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Part</label>
                        <select name="part" class="form-control" required>
                            <option value="">Pilih Part</option>
                            <option value="Part1-R" <?php echo ($edit_data['part'] ?? '') === 'Part1-R' ? 'selected' : ''; ?>>Part1-R</option>
                            <option value="Part2-R" <?php echo ($edit_data['part'] ?? '') === 'Part2-R' ? 'selected' : ''; ?>>Part2-R</option>
                            <option value="Part3-R" <?php echo ($edit_data['part'] ?? '') === 'Part3-R' ? 'selected' : ''; ?>>Part3-R</option>
                            <option value="Part4-R" <?php echo ($edit_data['part'] ?? '') === 'Part4-R' ? 'selected' : ''; ?>>Part4-R</option>
                            <option value="Part5-R" <?php echo ($edit_data['part'] ?? '') === 'Part5-R' ? 'selected' : ''; ?>>Part5-R</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Item Code</label>
                        <input type="text" name="item_code" class="form-control" 
                               value="<?php echo $edit_data['item_code'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Question Text</label>
                        <textarea name="question_text" class="form-control" rows="3" required><?php echo $edit_data['question_text'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Option A</label>
                            <input type="text" name="option_a" class="form-control" 
                                   value="<?php echo $edit_data['option_a'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Option B</label>
                            <input type="text" name="option_b" class="form-control" 
                                   value="<?php echo $edit_data['option_b'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Option C</label>
                            <input type="text" name="option_c" class="form-control" 
                                   value="<?php echo $edit_data['option_c'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Option D</label>
                            <input type="text" name="option_d" class="form-control" 
                                   value="<?php echo $edit_data['option_d'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Correct Answer</label>
                        <select name="correct_answer" class="form-control" required>
                            <option value="">Pilih Jawaban Benar</option>
                            <option value="A" <?php echo ($edit_data['correct_answer'] ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                            <option value="B" <?php echo ($edit_data['correct_answer'] ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                            <option value="C" <?php echo ($edit_data['correct_answer'] ?? '') === 'C' ? 'selected' : ''; ?>>C</option>
                            <option value="D" <?php echo ($edit_data['correct_answer'] ?? '') === 'D' ? 'selected' : ''; ?>>D</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Teks Group</label>
                        <input type="text" name="text_group" class="form-control" 
                               value="<?php echo $edit_data['text_group'] ?? ''; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="?table=reading_question" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4>Daftar Soal Reading</h4>
            </div>
            <div class="card-body">
                <!-- Filter dan Download -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex gap-2">
                            <input type="hidden" name="table" value="reading_question">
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
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" 
                                   placeholder="Cari item code atau question..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-search"></i> Cari
                            </button>
                            <?php if (!empty($search) || !empty($filter_paket) || !empty($filter_part)): ?>
                                <a href="?table=reading_question" class="btn btn-sm btn-secondary">
                                    <i class="bi bi-x-circle"></i> Reset
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="?table=reading_question&download=csv&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>" 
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
                                    <a href="?table=reading_question&sort_by=id&sort_order=<?php echo ($sort_by === 'id') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                                       class="text-decoration-none text-dark">
                                        ID 
                                        <?php if ($sort_by === 'id'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?table=reading_question&sort_by=paket&sort_order=<?php echo ($sort_by === 'paket') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                                       class="text-decoration-none text-dark">
                                        Paket
                                        <?php if ($sort_by === 'paket'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?table=reading_question&sort_by=part&sort_order=<?php echo ($sort_by === 'part') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                                       class="text-decoration-none text-dark">
                                        Part
                                        <?php if ($sort_by === 'part'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?table=reading_question&sort_by=item_code&sort_order=<?php echo ($sort_by === 'item_code') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                                       class="text-decoration-none text-dark">
                                        Item Code
                                        <?php if ($sort_by === 'item_code'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>Content Preview</th>
                                <th>
                                    <a href="?table=reading_question&sort_by=correct_answer&sort_order=<?php echo ($sort_by === 'correct_answer') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&filter_paket=<?php echo urlencode($filter_paket); ?>&filter_part=<?php echo urlencode($filter_part); ?>" 
                                       class="text-decoration-none text-dark">
                                        Correct Answer
                                        <?php if ($sort_by === 'correct_answer'): ?>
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
                                <td><?php echo $row['paket']; ?></td>
                                <td><?php echo $row['part']; ?></td>
                                <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                                <td><?php echo htmlspecialchars(substr($row['question_text'], 0, 50)) . '...'; ?></td>
                                <td><span class="badge bg-primary"><?php echo $row['correct_answer']; ?></span></td>
                                <td>
                                    <a href="?table=reading_question&action=edit&id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?table=reading_question&action=delete&id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Yakin ingin menghapus soal ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($count === 0): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <?php echo !empty($search) || !empty($filter_paket) || !empty($filter_part) ? 'Tidak ada data yang sesuai dengan filter.' : 'Belum ada data reading questions.'; ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">