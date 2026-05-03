<?php


// Inisialisasi variabel
$message = '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;
$edit_data = null;

// Proses tambah/edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action_type = $_POST['action'];
    $user_id = $_POST['id'] ?? 0;
    
    if ($action_type === 'add' || $action_type === 'edit') {
        $username = mysqli_real_escape_string($db, $_POST['username']);
        $email = mysqli_real_escape_string($db, $_POST['email']);
        $namalengkap = mysqli_real_escape_string($db, $_POST['namalengkap']);
        $asalsekolah = mysqli_real_escape_string($db, $_POST['asalsekolah']);
        $kelas = mysqli_real_escape_string($db, $_POST['kelas']);
        $sex = mysqli_real_escape_string($db, $_POST['sex']);
        $paket = mysqli_real_escape_string($db, $_POST['paket']);
        $status = mysqli_real_escape_string($db, $_POST['status'] ?? 'active');
        
        // Jika ada password baru
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        
        if ($action_type === 'add') {
            // Cek apakah username atau email sudah ada
            $check_sql = "SELECT id FROM users WHERE username = '$username' OR email = '$email'";
            $check_result = mysqli_query($db, $check_sql);
            
            if (mysqli_num_rows($check_result) > 0) {
                $message = "Error: Username atau email sudah terdaftar!";
            } else {
                $sql = "INSERT INTO users (username, email, password, namalengkap, asalsekolah, kelas, sex, paket, status) 
                        VALUES ('$username', '$email', '$password', '$namalengkap', '$asalsekolah', '$kelas', '$sex', '$paket', '$status')";
                
                if (mysqli_query($db, $sql)) {
                    $message = "User berhasil ditambahkan!";
                } else {
                    $message = "Error: " . mysqli_error($db);
                }
            }
        } elseif ($action_type === 'edit' && $user_id > 0) {
            // Update user
            if (isset($password)) {
                $sql = "UPDATE users SET 
                        username = '$username',
                        email = '$email',
                        password = '$password',
                        namalengkap = '$namalengkap',
                        asalsekolah = '$asalsekolah',
                        kelas = '$kelas',
                        sex = '$sex',
                        paket = '$paket',
                        status = '$status'
                        WHERE id = $user_id";
            } else {
                $sql = "UPDATE users SET 
                        username = '$username',
                        email = '$email',
                        namalengkap = '$namalengkap',
                        asalsekolah = '$asalsekolah',
                        kelas = '$kelas',
                        sex = '$sex',
                        paket = '$paket',
                        status = '$status'
                        WHERE id = $user_id";
            }
            
            if (mysqli_query($db, $sql)) {
                $message = "User berhasil diupdate!";
            } else {
                $message = "Error: " . mysqli_error($db);
            }
        }
    }
}

// Proses delete user
if ($action === 'delete' && $id > 0) {
    $sql = "DELETE FROM users WHERE id = $id";
    if (mysqli_query($db, $sql)) {
        $message = "User berhasil dihapus!";
    } else {
        $message = "Error: " . mysqli_error($db);
    }
    header("Location: ?table=users");
    exit();
}

// Proses disable/enable user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_action'])) {
    $disable_action = $_POST['disable_action'];
    $user_id = $_POST['user_id'];
    
    if ($disable_action === 'disable') {
        $disable_reason = mysqli_real_escape_string($db, $_POST['disable_reason'] ?? 'Disabled by admin');
        $sql = "UPDATE users SET status = 'disabled', disabled_reason = '$disable_reason', disabled_at = NOW() WHERE id = $user_id";
        
        if (mysqli_query($db, $sql)) {
            $message = "User berhasil di-disable!";
        } else {
            $message = "Error: " . mysqli_error($db);
        }
        
    } elseif ($disable_action === 'enable') {
        $sql = "UPDATE users SET status = 'active', disabled_reason = NULL, disabled_at = NULL WHERE id = $user_id";
        
        if (mysqli_query($db, $sql)) {
            $message = "User berhasil di-enable!";
        } else {
            $message = "Error: " . mysqli_error($db);
        }
    }
    
    // Refresh halaman
    header("Refresh: 1; URL=?table=users");
}

// Jika edit, ambil data user
if ($action === 'edit' && $id > 0) {
    $sql = "SELECT * FROM users WHERE id = $id";
    $result = mysqli_query($db, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $edit_data = mysqli_fetch_assoc($result);
    }
}

// Ambil semua users
$sql = "SELECT * FROM users ORDER BY id DESC";
$result = mysqli_query($db, $sql);
?>

<style>
    .card-body-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .card-body-scroll::-webkit-scrollbar {
        height: 10px;
    }
    
    .card-body-scroll::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    .card-body-scroll::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }
    
    .card-body-scroll::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    
    .card-body-scroll table {
        margin-bottom: 0;
        white-space: nowrap;
    }
    
    .status-badge {
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: bold;
    }
    
    .status-active {
        background-color: #d4edda;
        color: #155724;
    }
    
    .status-disabled {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .status-suspended {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
</style>

<div class="container-fluid">
    <?php if ($message): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4><?php echo $edit_data ? 'Edit User' : 'Tambah User'; ?></h4>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="table" value="users">
                        <input type="hidden" name="action" value="<?php echo $edit_data ? 'edit' : 'add'; ?>">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label>Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" 
                                   value="<?php echo htmlspecialchars($edit_data['username'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($edit_data['email'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Password <?php echo $edit_data ? '(kosongkan jika tidak diubah)' : '<span class="text-danger">*</span>'; ?></label>
                            <input type="password" name="password" class="form-control" 
                                   <?php echo $edit_data ? '' : 'required'; ?>>
                        </div>
                        
                        <div class="mb-3">
                            <label>Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="namalengkap" class="form-control" 
                                   value="<?php echo htmlspecialchars($edit_data['namalengkap'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Asal Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="asalsekolah" class="form-control" 
                                   value="<?php echo htmlspecialchars($edit_data['asalsekolah'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Kelas <span class="text-danger">*</span></label>
                            <select name="kelas" class="form-control" required>
                                <option value="">Pilih Kelas</option>
                                <option value="Kelas 10" <?php echo ($edit_data['kelas'] ?? '') === 'Kelas 10' ? 'selected' : ''; ?>>Kelas 10</option>
                                <option value="Kelas 11" <?php echo ($edit_data['kelas'] ?? '') === 'Kelas 11' ? 'selected' : ''; ?>>Kelas 11</option>
                                <option value="Kelas 12" <?php echo ($edit_data['kelas'] ?? '') === 'Kelas 12' ? 'selected' : ''; ?>>Kelas 12</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Jenis Kelamin <span class="text-danger">*</span></label>
                            <select name="sex" class="form-control" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="Laki-laki" <?php echo ($edit_data['sex'] ?? '') === 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="Perempuan" <?php echo ($edit_data['sex'] ?? '') === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Paket</label>
                            <select name="paket" class="form-control">
                                <option value="">Pilih Paket</option>
                                <option value="A" <?php echo ($edit_data['paket'] ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?php echo ($edit_data['paket'] ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="active" <?php echo ($edit_data['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="disabled" <?php echo ($edit_data['status'] ?? '') === 'disabled' ? 'selected' : ''; ?>>Disabled</option>
                                <option value="suspended" <?php echo ($edit_data['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> <?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="?table=users" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Batal
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Daftar Users (Total: <?php echo mysqli_num_rows($result); ?>)</h4>
                </div>
                <div class="card-body card-body-scroll">
                    <table class="table table-striped table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Nama Lengkap</th>
                                <th>Sekolah</th>
                                <th>Kelas</th>
                                <th>Jenis Kelamin</th>
                                <th>Paket</th>
                                <th>Status</th>
                                <th>Alasan Disable</th>
                                <th>Waktu Disable</th>
                                <th>Created At</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): 
                                    $status_class = 'status-' . $row['status'];
                                ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['namalengkap']); ?></td>
                                    <td><?php echo htmlspecialchars($row['asalsekolah']); ?></td>
                                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                    <td><?php echo htmlspecialchars($row['sex']); ?></td>
                                    <td><?php echo $row['paket']; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo strtoupper($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['disabled_reason'] ?? '-'); ?></td>
                                    <td><?php echo $row['disabled_at'] ?? '-'; ?></td>
                                    <td><?php echo $row['created_at']; ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="?table=users&action=edit&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            
                                            <?php if ($row['status'] === 'active'): ?>
                                                <!-- Form untuk disable -->
                                                <form method="POST" style="display:inline;" 
                                                      onsubmit="return confirm('Yakin ingin disable user ini?')">
                                                    <input type="hidden" name="table" value="users">
                                                    <input type="hidden" name="disable_action" value="disable">
                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                    <input type="hidden" name="disable_reason" value="Disabled by admin">
                                                    <button type="submit" class="btn btn-danger" title="Disable">
                                                        <i class="bi bi-slash-circle"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <!-- Form untuk enable -->
                                                <form method="POST" style="display:inline;" 
                                                      onsubmit="return confirm('Yakin ingin enable user ini?')">
                                                    <input type="hidden" name="table" value="users">
                                                    <input type="hidden" name="disable_action" value="enable">
                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-success" title="Enable">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <a href="?table=users&action=delete&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-dark" title="Hapus"
                                               onclick="return confirm('Yakin ingin menghapus user ini? Tindakan ini tidak dapat dibatalkan!')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="13" class="text-center">Tidak ada data user</td>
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

<!-- Optional: Tambahkan JavaScript untuk form disable dengan alasan custom -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Untuk disable button, kita bisa tambahkan modal untuk input alasan
    const disableButtons = document.querySelectorAll('button[title="Disable"]');
    
    disableButtons.forEach(button => {
        const form = button.closest('form');
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Prompt untuk alasan disable
            const reason = prompt("Masukkan alasan disable (opsional):", "Disabled by admin");
            if (reason !== null) {
                // Cari input hidden untuk disable_reason
                const reasonInput = form.querySelector('input[name="disable_reason"]');
                if (reasonInput) {
                    reasonInput.value = reason || "Disabled by admin";
                }
                form.submit();
            }
        });
    });
});
</script>