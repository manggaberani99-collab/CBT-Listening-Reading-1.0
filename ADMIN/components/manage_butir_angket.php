<?php
// Komponen untuk mengelola Butir Angket
$butir_angket = [];
$sql = "SELECT * FROM butir_angket ORDER BY id ASC";
$result = mysqli_query($db, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $butir_angket[] = $row;
    }
}

// Get data for edit
$edit_data = null;
if ($action === 'edit' && $id && $table === 'butir_angket') {
    $edit_data = getDataById($db, 'butir_angket', $id);
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Kelola Butir Angket</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addButirModal">
            <i class="bi bi-plus-circle"></i> Tambah Butir Angket
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Butir</th>
                        <th>Pernyataan</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($butir_angket)): ?>
                        <tr>
                            <td colspan="5" class="text-center">Belum ada data butir angket</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($butir_angket as $index => $butir): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($butir['kode_butir']); ?></td>
                                <td><?php echo htmlspecialchars(substr($butir['pernyataan'], 0, 100)) . (strlen($butir['pernyataan']) > 100 ? '...' : ''); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($butir['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editButir(<?php echo $butir['id']; ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <a href="?table=butir_angket&action=delete&id=<?php echo $butir['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus butir angket ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Butir Angket -->
<div class="modal fade" id="addButirModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Butir Angket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="table" value="butir_angket">
                    
                    <div class="mb-3">
                        <label class="form-label">Kode Butir *</label>
                        <input type="text" name="kode_butir" class="form-control" required 
                               placeholder="Contoh: T-AL-01">
                        <small class="text-muted">Gunakan format yang konsisten (misal: T-AL-01, L-AUD-01, dll)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Pernyataan/Pertanyaan *</label>
                        <textarea name="pernyataan" class="form-control" rows="4" required 
                                  placeholder="Masukkan pernyataan atau pertanyaan angket"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Butir Angket -->
<div class="modal fade" id="editButirModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Butir Angket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="table" value="butir_angket">
                    <input type="hidden" name="id" id="edit_butir_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Kode Butir *</label>
                        <input type="text" name="kode_butir" id="edit_kode_butir" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Pernyataan/Pertanyaan *</label>
                        <textarea name="pernyataan" id="edit_pernyataan" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editButir(id) {
    // Fetch data via AJAX
    fetch(`get_butir_data.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_butir_id').value = data.id;
            document.getElementById('edit_kode_butir').value = data.kode_butir;
            document.getElementById('edit_pernyataan').value = data.pernyataan;
            
            var modal = new bootstrap.Modal(document.getElementById('editButirModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Gagal memuat data butir angket');
        });
}
</script>