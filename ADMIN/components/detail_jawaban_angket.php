<?php
// Komponen untuk melihat dan mengedit detail jawaban angket user
$username = $_GET['username'] ?? '';
$email = $_GET['email'] ?? '';

if (!$username || !$email) {
    echo '<div class="alert alert-danger">Username atau email tidak valid</div>';
    return;
}

// Get user info
$user_info = [];
$sql = "SELECT * FROM users WHERE username = ? AND email = ? LIMIT 1";
$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user_info = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Get user answers with butir angket details
$sql = "SELECT ja.*, ba.kode_butir, ba.pernyataan
        FROM jawaban_angket ja
        JOIN butir_angket ba ON ja.id_butir_angket = ba.id
        WHERE ja.username = ? AND ja.email = ?
        ORDER BY ba.id ASC";
$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$jawaban_list = [];
while ($row = mysqli_fetch_assoc($result)) {
    $jawaban_list[] = $row;
}
mysqli_stmt_close($stmt);
?>

<div class="mb-3">
    <a href="?table=jawaban_angket" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<!-- User Info Card -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Informasi User</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr>
                        <th width="150">Username:</th>
                        <td><?php echo htmlspecialchars($user_info['username'] ?? $username); ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?php echo htmlspecialchars($user_info['email'] ?? $email); ?></td>
                    </tr>
                    <tr>
                        <th>Nama Lengkap:</th>
                        <td><?php echo htmlspecialchars($user_info['namalengkap'] ?? '-'); ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr>
                        <th width="150">Asal Sekolah:</th>
                        <td><?php echo htmlspecialchars($user_info['asalsekolah'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <th>Kelas:</th>
                        <td><?php echo htmlspecialchars($user_info['kelas'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <th>Paket:</th>
                        <td>
                            <span class="badge bg-<?php echo ($user_info['paket'] ?? '') === 'A' ? 'primary' : 'success'; ?>">
                                Paket <?php echo htmlspecialchars($user_info['paket'] ?? '-'); ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Jawaban Angket Card -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Detail Jawaban Angket</h5>
        <span class="badge bg-info">Total: <?php echo count($jawaban_list); ?> jawaban</span>
    </div>
    <div class="card-body">
        <?php if (empty($jawaban_list)): ?>
            <div class="alert alert-warning">User ini belum mengisi angket</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="10%">Kode Butir</th>
                            <th width="50%">Pernyataan</th>
                            <th width="20%">Jawaban</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jawaban_list as $index => $jawaban): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><strong><?php echo htmlspecialchars($jawaban['kode_butir']); ?></strong></td>
                                <td><?php echo htmlspecialchars($jawaban['pernyataan']); ?></td>
                                <td>
                                    <?php 
                                    $answer = htmlspecialchars($jawaban['jawaban']);
                                    // Cek apakah jawaban berupa angka (skala likert) atau teks
                                    if (is_numeric($answer) && $answer >= 1 && $answer <= 4) {
                                        $labels = ['', 'Sangat Tidak Setuju', 'Tidak Setuju', 'Setuju', 'Sangat Setuju'];
                                        $colors = ['', 'danger', 'warning', 'info', 'success'];
                                        echo '<span class="badge bg-' . $colors[$answer] . '">' . $answer . ' - ' . $labels[$answer] . '</span>';
                                    } else {
                                        echo '<div class="text-break">' . $answer . '</div>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" 
                                            onclick="editJawaban(<?php echo $jawaban['id']; ?>, '<?php echo htmlspecialchars($jawaban['kode_butir']); ?>', '<?php echo addslashes($jawaban['pernyataan']); ?>', '<?php echo addslashes($jawaban['jawaban']); ?>')">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Edit Jawaban -->
<div class="modal fade" id="editJawabanModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Jawaban Angket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="table" value="jawaban_angket">
                    <input type="hidden" name="id" id="edit_jawaban_id">
                    <input type="hidden" name="redirect_username" value="<?php echo htmlspecialchars($username); ?>">
                    <input type="hidden" name="redirect_email" value="<?php echo htmlspecialchars($email); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Kode Butir</label>
                        <input type="text" id="edit_kode_butir_display" class="form-control" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Pernyataan</label>
                        <textarea id="edit_pernyataan_display" class="form-control" rows="3" readonly></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Jawaban *</label>
                        <textarea name="jawaban" id="edit_jawaban_input" class="form-control" rows="4" required></textarea>
                        <small class="text-muted">Untuk skala Likert: 1 = Sangat Tidak Setuju, 2 = Tidak Setuju, 3 = Setuju, 4 = Sangat Setuju</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Jawaban</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editJawaban(id, kode, pernyataan, jawaban) {
    document.getElementById('edit_jawaban_id').value = id;
    document.getElementById('edit_kode_butir_display').value = kode;
    document.getElementById('edit_pernyataan_display').value = pernyataan;
    document.getElementById('edit_jawaban_input').value = jawaban;
    
    var modal = new bootstrap.Modal(document.getElementById('editJawabanModal'));
    modal.show();
}
</script>