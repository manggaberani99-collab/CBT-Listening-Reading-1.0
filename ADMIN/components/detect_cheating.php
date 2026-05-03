<?php
// Start session untuk message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil data dari cheating_log
$cheating_sql = "SELECT cl.*, u.id as user_id, u.username, u.namalengkap, u.kelas, u.asalsekolah, u.status, u.disabled_reason
                 FROM cheating_log cl
                 JOIN users u ON cl.user_id = u.id
                 ORDER BY cl.created_at DESC";
$cheating_result = mysqli_query($db, $cheating_sql);

// Proses disable user dari cheating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_cheater'])) {
    $user_id = intval($_POST['user_id'] ?? 0);
    $cheating_reason = $_POST['cheating_reason'] ?? 'Terdeteksi Kecurangan';
    
    if ($user_id > 0) {
        $sql = "UPDATE users SET status = 'disabled', disabled_reason = ?, disabled_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "si", $cheating_reason, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "User berhasil di-disable!";
        } else {
            $_SESSION['error'] = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
        
        // Redirect untuk menghindari resubmit
        header("Location: ?table=detect_cheating");
        exit();
    }
}



// Tampilkan pesan jika ada
if (isset($_SESSION['message'])) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
            ' . $_SESSION['message'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
    unset($_SESSION['message']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            ' . $_SESSION['error'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
    unset($_SESSION['error']);
}

// Hitung statistik kecurangan
$stats_sql = "SELECT 
              COUNT(DISTINCT user_id) as total_cheaters,
              COUNT(*) as total_cheating_incidents,
              COUNT(DISTINCT reason) as cheating_types
              FROM cheating_log";
$stats_result = mysqli_query($db, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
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
    
    .stat-card {
        text-align: center;
        padding: 20px;
        border-radius: 8px;
        color: white;
        margin-bottom: 15px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-card h3 {
        font-size: 32px;
        margin: 10px 0;
        font-weight: bold;
    }
    
    .stat-card p {
        margin: 0;
        font-size: 14px;
        opacity: 0.9;
    }
    
    .cheating-badge {
        font-size: 0.75em;
        padding: 3px 8px;
    }
    
    .action-buttons {
        min-width: 120px;
    }
</style>

<!-- Statistik Kecurangan -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <i class="bi bi-person-x" style="font-size: 2em;"></i>
            <p>Total Pelaku Curang</p>
            <h3><?php echo $stats['total_cheaters'] ?? 0; ?></h3>
            <p>User yang terdeteksi curang</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <i class="bi bi-exclamation-triangle" style="font-size: 2em;"></i>
            <p>Total Insiden Curang</p>
            <h3><?php echo $stats['total_cheating_incidents'] ?? 0; ?></h3>
            <p>Jumlah kejadian kecurangan</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <i class="bi bi-list-ul" style="font-size: 2em;"></i>
            <p>Tipe Kecurangan</p>
            <h3><?php echo $stats['cheating_types'] ?? 0; ?></h3>
            <p>Berbagai jenis kecurangan</p>
        </div>
    </div>
</div>

<!-- Tabel Kecurangan -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4><i class="bi bi-shield-exclamation me-2"></i>Log Deteksi Kecurangan</h4>
        <span class="badge bg-dark"><?php echo date('d-m-Y H:i:s'); ?></span>
    </div>
    <div class="card-body card-body-scroll">
        <?php if (mysqli_num_rows($cheating_result) > 0): ?>
        <table class="table table-striped table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Nama Lengkap</th>
                    <th>Kelas</th>
                    <th>Paket</th>
                    <th>Part</th>
                    <th>Jenis Kecurangan</th>
                    <th>Status User</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                // Reset pointer result
                mysqli_data_seek($cheating_result, 0);
                while ($row = mysqli_fetch_assoc($cheating_result)): 
                    $user_status = $row['status'] ?? 'active';
                    $is_disabled = $user_status === 'disabled';
                ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['namalengkap']); ?></td>
                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                    <td>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($row['paket']); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars($row['part'] ?? '-'); ?></td>
                    <td>
                        <?php 
                        $reason = $row['reason'] ?? 'Unknown';
                        $badge_color = match($reason) {
                            'fullscreen_exit' => 'danger',
                            'tab_switch' => 'warning',
                            'mouse_leave' => 'info',
                            'copy_paste' => 'secondary',
                            default => 'secondary'
                        };
                        ?>
                        <span class="badge bg-<?php echo $badge_color; ?> cheating-badge">
                            <i class="bi bi-shield-exclamation me-1"></i>
                            <?php echo ucwords(str_replace('_', ' ', htmlspecialchars($reason))); ?>
                        </span>
                        <?php if ($row['exit_count'] > 0): ?>
                            <br>
                            <small class="text-muted">Exit count: <?php echo $row['exit_count']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($is_disabled): ?>
                            <span class="badge bg-danger">
                                <i class="bi bi-slash-circle me-1"></i>Disabled
                            </span>
                            <?php if ($row['disabled_reason']): ?>
                                <br>
                                <small class="text-muted"><?php echo htmlspecialchars(substr($row['disabled_reason'], 0, 30)); ?>...</small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge bg-success">
                                <i class="bi bi-check-circle me-1"></i>Active
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo date('d-m-Y', strtotime($row['created_at'])); ?><br>
                        <small class="text-muted"><?php echo date('H:i:s', strtotime($row['created_at'])); ?></small>
                    </td>

                </tr>
                
                <!-- Modal Disable Cheater -->
                <div class="modal fade" id="disableCheaterModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">
                                    <i class="bi bi-lock me-2"></i>Disable User - Kecurangan
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST">
                                <div class="modal-body">
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Peringatan:</strong> User akan dinonaktifkan karena terdeteksi kecurangan.
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['username']); ?>" readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['namalengkap']); ?>" readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Jenis Kecurangan</label>
                                        <input type="text" class="form-control" value="<?php echo ucwords(str_replace('_', ' ', htmlspecialchars($row['reason']))); ?>" readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Waktu Kejadian</label>
                                        <input type="text" class="form-control" value="<?php echo date('d-m-Y H:i:s', strtotime($row['created_at'])); ?>" readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Alasan Disable <span class="text-danger">*</span></label>
                                        <textarea name="cheating_reason" class="form-control" rows="3" required 
                                                  placeholder="Jelaskan alasan disable user...">Terdeteksi kecurangan: <?php echo ucwords(str_replace('_', ' ', htmlspecialchars($row['reason']))); ?> pada <?php echo date('d-m-Y H:i:s', strtotime($row['created_at'])); ?></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="bi bi-x-circle me-1"></i>Batal
                                    </button>
                                    <input type="hidden" name="disable_cheater" value="1">
                                    <input type="hidden" name="user_id" value="<?php echo intval($row['user_id']); ?>">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-lock me-1"></i>Disable User
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-check-circle me-2" style="font-size: 1.5em;"></i>
                <strong>Belum ada data kecurangan terdeteksi.</strong>
                <p class="mt-2 mb-0">Sistem akan mencatat aktivitas kecurangan secara otomatis.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        var bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);

// Tambahkan tooltip untuk button
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>