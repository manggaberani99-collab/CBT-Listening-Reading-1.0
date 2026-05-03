<?php
// ==========================================
// PENTING: Proses download CSV HARUS di paling atas
// SEBELUM require/include file apapun yang menghasilkan output
// ==========================================

// Ambil filter sekolah dari URL
$sekolah_filter = isset($_GET['sekolah']) ? trim($_GET['sekolah']) : 'all';

// Proses Download CSV
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    // Clear any output buffer yang mungkin sudah ada
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Ambil semua butir angket
    $sql_butir = "SELECT id, kode_butir, pernyataan FROM butir_angket ORDER BY id ASC";
    $result_butir = mysqli_query($db, $sql_butir);
    $butir_list = [];
    while ($butir = mysqli_fetch_assoc($result_butir)) {
        $butir_list[] = $butir;
    }

    // Query users berdasarkan filter sekolah
    $sql_where = "";
    if ($sekolah_filter != 'all') {
        $sql_where = "WHERE asalsekolah = '" . mysqli_real_escape_string($db, $sekolah_filter) . "'";
    }

    $sql_users = "SELECT id, username, email, namalengkap, asalsekolah, kelas, sex, paket 
                  FROM users $sql_where ORDER BY asalsekolah, id";
    $result_users = mysqli_query($db, $sql_users);

    // Set header untuk download CSV
    $filename = 'respons_all_angket';
    if ($sekolah_filter != 'all') {
        $safe_sekolah = preg_replace('/[^a-zA-Z0-9_-]/', '_', $sekolah_filter);
        $filename .= '_' . $safe_sekolah;
    }
    $filename .= '_' . date('Y-m-d_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Header CSV - Baris 1: Info Kolom
    $csv_header = ['User ID', 'Username', 'Email', 'Nama Lengkap', 'Asal Sekolah', 'Kelas', 'Jenis Kelamin', 'Paket'];
    foreach ($butir_list as $butir) {
        $csv_header[] = $butir['kode_butir'];
    }
    fputcsv($output, $csv_header);

    // Header CSV - Baris 2: Pernyataan Lengkap
    $csv_header_detail = ['', '', '', '', '', '', '', ''];
    foreach ($butir_list as $butir) {
        $csv_header_detail[] = $butir['pernyataan'];
    }
    fputcsv($output, $csv_header_detail);

    // Data CSV
    while ($user = mysqli_fetch_assoc($result_users)) {
        $sql_answers = "SELECT id_butir_angket, jawaban 
                        FROM jawaban_angket 
                        WHERE username = '" . mysqli_real_escape_string($db, $user['username']) . "' 
                        AND email = '" . mysqli_real_escape_string($db, $user['email']) . "'";
        $result_answers = mysqli_query($db, $sql_answers);

        $answers = [];
        while ($ans = mysqli_fetch_assoc($result_answers)) {
            $answers[$ans['id_butir_angket']] = $ans['jawaban'];
        }

        $csv_row = [
            $user['id'],
            $user['username'],
            $user['email'],
            $user['namalengkap'],
            $user['asalsekolah'],
            $user['kelas'],
            $user['sex'],
            $user['paket'] ?? 'Tidak Ada'
        ];

        foreach ($butir_list as $butir) {
            $csv_row[] = $answers[$butir['id']] ?? '-';
        }

        fputcsv($output, $csv_row);
    }

    fclose($output);
    exit(); // PENTING: Stop eksekusi setelah download
}

// ==========================================
// SETELAH INI BARU TAMPILAN HTML
// ==========================================

// Ambil daftar sekolah untuk dropdown filter
$sql_sekolah = "SELECT DISTINCT asalsekolah FROM users WHERE asalsekolah IS NOT NULL AND asalsekolah != '' ORDER BY asalsekolah ASC";
$result_sekolah_list = mysqli_query($db, $sql_sekolah);
$sekolah_list = [];
while ($row = mysqli_fetch_assoc($result_sekolah_list)) {
    $sekolah_list[] = $row['asalsekolah'];
}

// Ambil semua butir angket
$sql_butir = "SELECT id, kode_butir, pernyataan FROM butir_angket ORDER BY id ASC";
$result_butir = mysqli_query($db, $sql_butir);
$butir_list = [];
while ($butir = mysqli_fetch_assoc($result_butir)) {
    $butir_list[] = $butir;
}

// Query users berdasarkan filter sekolah
$sql_where = "";
if ($sekolah_filter != 'all') {
    $sql_where = "WHERE asalsekolah = '" . mysqli_real_escape_string($db, $sekolah_filter) . "'";
}

$sql_users = "SELECT id, username, email, namalengkap, asalsekolah, kelas, sex, paket 
              FROM users $sql_where ORDER BY asalsekolah, id";
$result_users = mysqli_query($db, $sql_users);

// Hitung total users dan butir
$total_users = mysqli_num_rows($result_users);
$total_butir = count($butir_list);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Respons Semua Angket</h5>
        <div>
            <a href="?table=respons_all_angket&sekolah=<?php echo urlencode($sekolah_filter); ?>&download=csv" class="btn btn-success">
                <i class="bi bi-download"></i> Download CSV
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Filter Sekolah -->
        <div class="alert alert-primary">
            <form method="GET" class="row g-3 align-items-center">
                <input type="hidden" name="table" value="respons_all_angket">
                <div class="col-auto">
                    <label for="sekolah" class="form-label mb-0"><strong>Filter Sekolah:</strong></label>
                </div>
                <div class="col-auto" style="min-width: 300px;">
                    <select name="sekolah" id="sekolah" class="form-select">
                        <option value="all" <?php echo $sekolah_filter == 'all' ? 'selected' : ''; ?>>Semua Sekolah</option>
                        <?php foreach ($sekolah_list as $sekolah): ?>
                            <option value="<?php echo htmlspecialchars($sekolah); ?>" 
                                    <?php echo $sekolah_filter == $sekolah ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sekolah); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Terapkan Filter
                    </button>
                </div>
                <?php if ($sekolah_filter != 'all'): ?>
                    <div class="col-auto">
                        <a href="?table=respons_all_angket" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset Filter
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            <?php if ($sekolah_filter == 'all'): ?>
                Menampilkan semua user dari semua sekolah dengan semua jawaban angket mereka
            <?php else: ?>
                Menampilkan user dari <strong><?php echo htmlspecialchars($sekolah_filter); ?></strong> dengan semua jawaban angket mereka
            <?php endif; ?>
        </div>

        <?php if ($total_butir == 0): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> Belum ada butir angket yang tersedia. 
                Silakan tambahkan butir angket terlebih dahulu di menu <a href="?table=butir_angket" class="alert-link">Kelola Butir Angket</a>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover table-sm">
                    <thead class="table-dark">
                        <tr>
                            <th class="sticky-col" style="min-width: 50px;">ID</th>
                            <th class="sticky-col" style="left: 50px; min-width: 120px;">Username</th>
                            <th style="min-width: 200px;">Email</th>
                            <th style="min-width: 180px;">Nama Lengkap</th>
                            <th style="min-width: 200px;">Asal Sekolah</th>
                            <th style="min-width: 100px;">Kelas</th>
                            <th style="min-width: 120px;">Jenis Kelamin</th>
                            <th style="min-width: 80px;">Paket</th>

                            <?php foreach ($butir_list as $butir): ?>
                                <th style="min-width: 80px; text-align: center;" title="<?php echo htmlspecialchars($butir['pernyataan']); ?>">
                                    <?php echo htmlspecialchars($butir['kode_butir']); ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($total_users > 0) {
                            mysqli_data_seek($result_users, 0);
                            while ($user = mysqli_fetch_assoc($result_users)) {
                                // Ambil semua jawaban angket user
                                $sql_answers = "SELECT id_butir_angket, jawaban FROM jawaban_angket 
                                                WHERE username = '" . mysqli_real_escape_string($db, $user['username']) . "' 
                                                AND email = '" . mysqli_real_escape_string($db, $user['email']) . "'";
                                $result_answers = mysqli_query($db, $sql_answers);

                                $user_answers = [];
                                while ($ans = mysqli_fetch_assoc($result_answers)) {
                                    $user_answers[$ans['id_butir_angket']] = $ans['jawaban'];
                                }

                                // Persiapkan variabel paket
                                $paket_value = $user['paket'] ?? null;
                                $paket_display = $paket_value ?? 'Tidak Ada';
                                $paket_lower = $paket_value ? strtolower($paket_value) : 'unknown';
                                $row_class = ($paket_value == 'A') ? 'row-paket-a' : (($paket_value == 'B') ? 'row-paket-b' : 'row-paket-unknown');

                                echo '<tr class="' . $row_class . '">';
                                echo '<td class="sticky-col cell-paket-' . $paket_lower . '" style="font-weight: bold;">' . htmlspecialchars($user['id']) . '</td>';
                                echo '<td class="sticky-col cell-paket-' . $paket_lower . '" style="left: 50px; font-weight: bold;">' . htmlspecialchars($user['username']) . '</td>';
                                echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                                echo '<td>' . htmlspecialchars($user['namalengkap']) . '</td>';
                                echo '<td><strong>' . htmlspecialchars($user['asalsekolah']) . '</strong></td>';
                                echo '<td>' . htmlspecialchars($user['kelas']) . '</td>';
                                echo '<td>' . htmlspecialchars($user['sex']) . '</td>';
                                echo '<td style="text-align: center; font-weight: bold;">';
                                echo '<span class="badge badge-paket-' . $paket_lower . '">';
                                echo 'Paket ' . htmlspecialchars($paket_display);
                                echo '</span>';
                                echo '</td>';

                                // Tampilkan jawaban untuk setiap butir angket
                                foreach ($butir_list as $butir) {
                                    $answer = $user_answers[$butir['id']] ?? '-';
                                    
                                    $class = '';
                                    $display_answer = htmlspecialchars($answer);
                                    
                                    if ($answer != '-') {
                                        if (is_numeric($answer) && $answer >= 1 && $answer <= 4) {
                                            $class = 'cell-likert-' . $answer;
                                        } else {
                                            $class = 'cell-text';
                                            if (strlen($answer) > 30) {
                                                $display_answer = '<span title="' . htmlspecialchars($answer) . '">' . htmlspecialchars(substr($answer, 0, 30)) . '...</span>';
                                            }
                                        }
                                    } else {
                                        $class = 'cell-empty';
                                    }

                                    echo '<td style="text-align: center; font-weight: bold;" class="' . $class . '">' . $display_answer . '</td>';
                                }

                                echo '</tr>';
                            }
                        } else {
                            $colspan = 8 + count($butir_list);
                            echo '<tr><td colspan="' . $colspan . '" class="text-center">';
                            echo 'Tidak ada data user untuk ';
                            if ($sekolah_filter == 'all') {
                                echo 'semua sekolah';
                            } else {
                                echo htmlspecialchars($sekolah_filter);
                            }
                            echo '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer">
        <small class="text-muted">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span>
                    <i class="bi bi-people"></i> Total User: <strong><?php echo $total_users; ?></strong>
                    <?php if ($sekolah_filter != 'all'): ?>
                        (<?php echo htmlspecialchars($sekolah_filter); ?>)
                    <?php endif; ?>
                </span>
                <span class="legend-separator">|</span>
                <span>
                    <i class="bi bi-list-check"></i> Total Butir: <strong><?php echo $total_butir; ?></strong>
                </span>
                <span class="legend-separator">|</span>
                <span class="legend-group">
                    <strong>Skala Likert:</strong>
                    <span class="legend-item">
                        <span class="legend-box legend-likert-1"></span> 1 (STS)
                    </span>
                    <span class="legend-item">
                        <span class="legend-box legend-likert-2"></span> 2 (TS)
                    </span>
                    <span class="legend-item">
                        <span class="legend-box legend-likert-3"></span> 3 (S)
                    </span>
                    <span class="legend-item">
                        <span class="legend-box legend-likert-4"></span> 4 (SS)
                    </span>
                </span>
                <span class="legend-separator">|</span>
                <span class="legend-group">
                    <strong>Paket User:</strong>
                    <span class="legend-item">
                        <span class="legend-box legend-paket-a"></span> Paket A
                    </span>
                    <span class="legend-item">
                        <span class="legend-box legend-paket-b"></span> Paket B
                    </span>
                </span>
            </div>
        </small>
    </div>
</div>

<style>
    /* Table Responsive */
    .table-responsive {
        max-height: 600px;
        overflow: auto;
    }

    /* Sticky Header */
    .table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #212529 !important;
    }

    /* Sticky Columns */
    .sticky-col {
        position: sticky;
        left: 0;
        z-index: 9;
    }

    .table thead th.sticky-col {
        z-index: 11;
    }

    /* Table Size */
    .table-sm td,
    .table-sm th {
        padding: 0.3rem;
        font-size: 0.875rem;
    }

    /* WARNA CELL JAWABAN ANGKET (SKALA LIKERT) */
    .cell-likert-1 {
        background-color: #f8d7da !important;
        color: #721c24 !important;
    }

    .cell-likert-2 {
        background-color: #fff3cd !important;
        color: #856404 !important;
    }

    .cell-likert-3 {
        background-color: #d1ecf1 !important;
        color: #0c5460 !important;
    }

    .cell-likert-4 {
        background-color: #d4edda !important;
        color: #155724 !important;
    }

    .cell-text {
        background-color: #fff3cd !important;
        color: #856404 !important;
        font-size: 0.8rem;
    }

    .cell-empty {
        background-color: #f8f9fa !important;
        color: #6c757d !important;
    }

    /* WARNA BARIS PAKET USER */
    .row-paket-a {
        background-color: #cfe2ff !important;
    }

    .row-paket-b {
        background-color: #fff3cd !important;
    }

    .row-paket-unknown {
        background-color: #f8f9fa !important;
    }

    .cell-paket-a {
        background-color: #b6d4fe !important;
    }

    .cell-paket-b {
        background-color: #ffe69c !important;
    }

    .cell-paket-unknown {
        background-color: #e9ecef !important;
    }

    /* BADGE PAKET */
    .badge-paket-a {
        background-color: #0d6efd !important;
        color: white !important;
        padding: 0.35em 0.65em;
        font-size: 0.875rem;
        font-weight: 600;
        border-radius: 0.25rem;
    }

    .badge-paket-b {
        background-color: #ffc107 !important;
        color: #000 !important;
        padding: 0.35em 0.65em;
        font-size: 0.875rem;
        font-weight: 600;
        border-radius: 0.25rem;
    }

    .badge-paket-unknown {
        background-color: #6c757d !important;
        color: white !important;
        padding: 0.35em 0.65em;
        font-size: 0.875rem;
        font-weight: 600;
        border-radius: 0.25rem;
    }

    /* LEGEND STYLING */
    .legend-separator {
        color: #6c757d;
        font-weight: bold;
    }

    .legend-group {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        margin-left: 0.5rem;
    }

    .legend-box {
        display: inline-block;
        width: 18px;
        height: 18px;
        border: 1px solid #dee2e6;
        border-radius: 3px;
    }

    .legend-likert-1 {
        background-color: #f8d7da;
    }

    .legend-likert-2 {
        background-color: #fff3cd;
    }

    .legend-likert-3 {
        background-color: #d1ecf1;
    }

    .legend-likert-4 {
        background-color: #d4edda;
    }

    .legend-paket-a {
        background-color: #cfe2ff;
    }

    .legend-paket-b {
        background-color: #fff3cd;
    }
</style>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">