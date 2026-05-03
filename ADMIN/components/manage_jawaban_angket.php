<?php
// Komponen untuk mengelola Jawaban Angket
$search_username = $_GET['search_username'] ?? '';
$search_email = $_GET['search_email'] ?? '';

// Query untuk mendapatkan daftar user yang sudah mengisi angket
$sql = "SELECT DISTINCT ja.username, ja.email, u.namalengkap, u.asalsekolah, u.kelas, u.paket,
        COUNT(ja.id) as total_jawaban,
        MIN(ja.created_at) as first_submitted,
        MAX(ja.created_at) as last_submitted
        FROM jawaban_angket ja
        LEFT JOIN users u ON ja.username = u.username
        WHERE 1=1";

if ($search_username) {
    $sql .= " AND ja.username LIKE '%" . mysqli_real_escape_string($db, $search_username) . "%'";
}
if ($search_email) {
    $sql .= " AND ja.email LIKE '%" . mysqli_real_escape_string($db, $search_email) . "%'";
}

$sql .= " GROUP BY ja.username, ja.email
          ORDER BY last_submitted DESC";

$result = mysqli_query($db, $sql);
$users_with_answers = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users_with_answers[] = $row;
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5>Kelola Jawaban Angket User</h5>
    </div>
    <div class="card-body">
        <!-- Filter -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="table" value="jawaban_angket">
            <div class="col-md-4">
                <label class="form-label">Cari Username</label>
                <input type="text" name="search_username" class="form-control" 
                       value="<?php echo htmlspecialchars($search_username); ?>" 
                       placeholder="Masukkan username">
            </div>
            <div class="col-md-4">
                <label class="form-label">Cari Email</label>
                <input type="text" name="search_email" class="form-control" 
                       value="<?php echo htmlspecialchars($search_email); ?>" 
                       placeholder="Masukkan email">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <a href="?table=jawaban_angket" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- Tabel User -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Nama Lengkap</th>
                        <th>Sekolah</th>
                        <th>Kelas</th>
                        <th>Paket</th>
                        <th>Total Jawaban</th>
                        <th>Terakhir Submit</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users_with_answers)): ?>
                        <tr>
                            <td colspan="10" class="text-center">Belum ada jawaban angket</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users_with_answers as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['namalengkap'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['asalsekolah'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['kelas'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['paket'] === 'A' ? 'primary' : 'success'; ?>">
                                        Paket <?php echo htmlspecialchars($user['paket'] ?? '-'); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['total_jawaban']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($user['last_submitted'])); ?></td>
                                <td>
                                    <a href="?table=detail_jawaban_angket&username=<?php echo urlencode($user['username']); ?>&email=<?php echo urlencode($user['email']); ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Lihat Detail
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