<?php
// Ambil parameter sorting dan filter
$sort_by = $_GET['sort_by'] ?? 'id';
$sort_order = $_GET['sort_order'] ?? 'ASC';
$search = $_GET['search'] ?? '';

// Toggle sort order untuk next click
$next_order = ($sort_order === 'ASC') ? 'DESC' : 'ASC';

// Query dengan sorting dan filter
$sql = "SELECT * FROM instructions WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (instruction_code LIKE ? OR instruction_content LIKE ?)";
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

// Jika edit, ambil data instruction
$edit_data = null;
if ($action === 'edit' && $id) {
    $edit_data = getDataById($db, 'instructions', $id);
}
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h4><?php echo $edit_data ? 'Edit Instruksi' : 'Tambah Instruksi'; ?></h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="table" value="instructions">
                    <input type="hidden" name="action" value="<?php echo $edit_data ? 'edit' : 'add'; ?>">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label>Instruction Code</label>
                        <input type="text" name="instruction_code" class="form-control" 
                               value="<?php echo $edit_data['instruction_code'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Instruction Content</label>
                        <textarea name="instruction_content" class="form-control" rows="8" required><?php echo $edit_data['instruction_content'] ?? ''; ?></textarea>
                    </div>
                
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4>Daftar Instructions</h4>
            </div>
            <div class="card-body">
                <!-- Filter -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex gap-2">
                            <input type="hidden" name="table" value="instructions">
                            <input type="text" name="search" class="form-control form-control-sm" 
                                   placeholder="Cari berdasarkan code atau content..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-search"></i> Cari
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="?table=instructions" class="btn btn-sm btn-secondary">
                                    <i class="bi bi-x-circle"></i> Reset
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>
                                    <a href="?table=instructions&sort_by=id&sort_order=<?php echo ($sort_by === 'id') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="text-decoration-none text-dark">
                                        ID 
                                        <?php if ($sort_by === 'id'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?table=instructions&sort_by=instruction_code&sort_order=<?php echo ($sort_by === 'instruction_code') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="text-decoration-none text-dark">
                                        Instruction Code
                                        <?php if ($sort_by === 'instruction_code'): ?>
                                            <i class="bi bi-<?php echo $sort_order === 'ASC' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>Content Preview</th>
                                <th>
                                    <a href="?table=instructions&sort_by=created_at&sort_order=<?php echo ($sort_by === 'created_at') ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="text-decoration-none text-dark">
                                        Created At
                                        <?php if ($sort_by === 'created_at'): ?>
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
                                <td><?php echo htmlspecialchars($row['instruction_code']); ?></td>
                                <td><?php echo htmlspecialchars(substr($row['instruction_content'], 0, 50)) . '...'; ?></td>
                                <td><?php echo $row['created_at']; ?></td>
                                <td>
                                    <a href="?table=instructions&action=edit&id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($count === 0): ?>
                            <tr>
                                <td colspan="5" class="text-center">
                                    <?php echo !empty($search) ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Belum ada data instructions.'; ?>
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