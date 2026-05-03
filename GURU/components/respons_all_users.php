<?php
// ==========================================
// PENTING: Proses download CSV HARUS di paling atas
// SEBELUM ada output HTML apapun
// ==========================================

// Ambil filter paket dari URL
$paket_filter = isset($_GET['paket']) ? $_GET['paket'] : 'all';

// Validasi nilai paket
$allowed_paket = ['all', 'A', 'B'];
if (!in_array($paket_filter, $allowed_paket)) {
    $paket_filter = 'all';
}

// Proses Download CSV
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    // Clear any output buffer yang mungkin sudah ada
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Tentukan item codes berdasarkan filter paket
    $item_codes = [];

    if ($paket_filter == 'all' || $paket_filter == 'A') {
        // Listening Part A (LA1-LA50)
        for ($i = 1; $i <= 50; $i++) {
            $item_codes[] = 'LA' . $i;
        }
        // Reading Part A (RA1-RA45)
        for ($i = 1; $i <= 45; $i++) {
            $item_codes[] = 'RA' . $i;
        }
    }

    if ($paket_filter == 'all' || $paket_filter == 'B') {
        // Listening Part B (LB1-LB50)
        for ($i = 1; $i <= 50; $i++) {
            $item_codes[] = 'LB' . $i;
        }
        // Reading Part B (RB1-RB45)
        for ($i = 1; $i <= 45; $i++) {
            $item_codes[] = 'RB' . $i;
        }
    }

    // Query users berdasarkan filter paket
    $sql_where = "";
    if ($paket_filter != 'all') {
        $sql_where = "WHERE paket = '" . mysqli_real_escape_string($db, $paket_filter) . "'";
    }

    $sql_users = "SELECT id, username, email, namalengkap, asalsekolah, kelas, sex, paket FROM users $sql_where ORDER BY paket, id";
    $result_users = mysqli_query($db, $sql_users);

    // Set header untuk download CSV
    $filename = 'respons_all_users';
    if ($paket_filter != 'all') {
        $filename .= '_paket_' . $paket_filter;
    }
    $filename .= '_' . date('Y-m-d_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Header CSV
    $csv_header = ['User ID', 'Username', 'Email', 'Nama Lengkap', 'Asal Sekolah', 'Kelas', 'Jenis Kelamin', 'Paket'];

    // Tambahkan header item codes
    foreach ($item_codes as $code) {
        $csv_header[] = $code;
    }

    fputcsv($output, $csv_header);

    // Data CSV
    while ($user = mysqli_fetch_assoc($result_users)) {
        // Ambil semua jawaban user
        $sql_answers = "SELECT item_code, user_answer FROM user_answers WHERE user_id = " . intval($user['id']);
        $result_answers = mysqli_query($db, $sql_answers);

        $answers = [];
        while ($ans = mysqli_fetch_assoc($result_answers)) {
            $answers[$ans['item_code']] = $ans['user_answer'];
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

        // Tambahkan jawaban untuk setiap item code
        foreach ($item_codes as $code) {
            $csv_row[] = $answers[$code] ?? '-';
        }

        fputcsv($output, $csv_row);
    }

    fclose($output);
    exit(); // PENTING: Stop eksekusi setelah download
}

// ==========================================
// SETELAH INI BARU TAMPILAN HTML
// ==========================================

// Query users berdasarkan filter paket
$sql_where = "";
if ($paket_filter != 'all') {
    $sql_where = "WHERE paket = '" . mysqli_real_escape_string($db, $paket_filter) . "'";
}

$sql_users = "SELECT id, username, email, namalengkap, asalsekolah, kelas, sex, paket FROM users $sql_where ORDER BY paket, id";
$result_users = mysqli_query($db, $sql_users);

// Tentukan item codes untuk tampilan berdasarkan filter
$item_codes_a = [];
$item_codes_b = [];

// Listening Part A (LA1-LA50)
for ($i = 1; $i <= 50; $i++) {
    $item_codes_a[] = 'LA' . $i;
}
// Reading Part A (RA1-RA45)
for ($i = 1; $i <= 45; $i++) {
    $item_codes_a[] = 'RA' . $i;
}

// Listening Part B (LB1-LB50)
for ($i = 1; $i <= 50; $i++) {
    $item_codes_b[] = 'LB' . $i;
}
// Reading Part B (RB1-RB45)
for ($i = 1; $i <= 45; $i++) {
    $item_codes_b[] = 'RB' . $i;
}

// Tentukan display items berdasarkan filter - PENTING: hanya tampilkan yang sesuai filter
$display_items = [];
if ($paket_filter == 'A') {
    // Hanya Paket A
    $display_items = $item_codes_a;
} elseif ($paket_filter == 'B') {
    // Hanya Paket B
    $display_items = $item_codes_b;
} else {
    // Semua paket - cek paket apa saja yang ada di database
    $sql_check_paket = "SELECT DISTINCT paket FROM users WHERE paket IS NOT NULL ORDER BY paket";
    $result_check_paket = mysqli_query($db, $sql_check_paket);
    $pakets_ada = [];
    while ($row = mysqli_fetch_assoc($result_check_paket)) {
        if ($row['paket']) {
            $pakets_ada[] = $row['paket'];
        }
    }

    // Hanya tampilkan kolom untuk paket yang memang ada datanya
    if (in_array('A', $pakets_ada)) {
        $display_items = array_merge($display_items, $item_codes_a);
    }
    if (in_array('B', $pakets_ada)) {
        $display_items = array_merge($display_items, $item_codes_b);
    }
}

// Hitung total users
$total_users = mysqli_num_rows($result_users);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Respons Semua User</h5>
        <div>
            <a href="?table=respons_all_users&paket=<?php echo htmlspecialchars($paket_filter); ?>&download=csv" class="btn btn-success">
                <i class="bi bi-download"></i> Download CSV
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Filter Paket -->
        <div class="alert alert-primary">
            <form method="GET" class="row g-3 align-items-center">
                <input type="hidden" name="table" value="respons_all_users">
                <div class="col-auto">
                    <label for="paket" class="form-label mb-0"><strong>Filter Paket:</strong></label>
                </div>
                <div class="col-auto">
                    <select name="paket" id="paket" class="form-select">
                        <option value="all" <?php echo $paket_filter == 'all' ? 'selected' : ''; ?>>Semua Paket</option>
                        <option value="A" <?php echo $paket_filter == 'A' ? 'selected' : ''; ?>>Paket A</option>
                        <option value="B" <?php echo $paket_filter == 'B' ? 'selected' : ''; ?>>Paket B</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Terapkan Filter
                    </button>
                </div>
                <?php if ($paket_filter != 'all'): ?>
                    <div class="col-auto">
                        <a href="?table=respons_all_users" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset Filter
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            <?php if ($paket_filter == 'all'): ?>
                Menampilkan semua user dari Paket A dan Paket B dengan semua jawaban mereka
            <?php elseif ($paket_filter == 'A'): ?>
                Menampilkan user Paket A dengan jawaban LA1-LA50 dan RA1-RA45
            <?php else: ?>
                Menampilkan user Paket B dengan jawaban LB1-LB50 dan RB1-RB45
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover table-sm">
                <thead class="table-dark">
                    <tr>
                        <th class="sticky-col" style="min-width: 50px;">ID</th>
                        <th class="sticky-col" style="left: 50px; min-width: 120px;">Username</th>
                        <th style="min-width: 200px;">Email</th>
                        <th style="min-width: 180px;">Nama Lengkap</th>
                        <th style="min-width: 180px;">Asal Sekolah</th>
                        <th style="min-width: 100px;">Kelas</th>
                        <th style="min-width: 120px;">Jenis Kelamin</th>
                        <th style="min-width: 80px;">Paket</th>

                        <?php foreach ($display_items as $code): ?>
                            <th style="min-width: 50px; text-align: center;"><?php echo htmlspecialchars($code); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($total_users > 0) {
                        mysqli_data_seek($result_users, 0);
                        while ($user = mysqli_fetch_assoc($result_users)) {
                            // Ambil semua jawaban user ini
                            $sql_answers = "SELECT item_code, user_answer FROM user_answers WHERE user_id = " . intval($user['id']);
                            $result_answers = mysqli_query($db, $sql_answers);

                            $user_answers = [];
                            while ($ans = mysqli_fetch_assoc($result_answers)) {
                                $user_answers[$ans['item_code']] = $ans['user_answer'];
                            }

                            // Persiapkan variabel paket dengan pengecekan NULL
                            $paket_value = $user['paket'] ?? null;
                            $paket_display = $paket_value ?? 'Tidak Ada';
                            $paket_lower = $paket_value ? strtolower($paket_value) : 'unknown';
                            $row_class = ($paket_value == 'A') ? 'row-paket-a' : (($paket_value == 'B') ? 'row-paket-b' : 'row-paket-unknown');

                            echo '<tr class="' . $row_class . '">';
                            echo '<td class="sticky-col cell-paket-' . $paket_lower . '" style="font-weight: bold;">' . htmlspecialchars($user['id']) . '</td>';
                            echo '<td class="sticky-col cell-paket-' . $paket_lower . '" style="left: 50px; font-weight: bold;">' . htmlspecialchars($user['username']) . '</td>';
                            echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                            echo '<td>' . htmlspecialchars($user['namalengkap']) . '</td>';
                            echo '<td>' . htmlspecialchars($user['asalsekolah']) . '</td>';
                            echo '<td>' . htmlspecialchars($user['kelas']) . '</td>';
                            echo '<td>' . htmlspecialchars($user['sex']) . '</td>';
                            echo '<td style="text-align: center; font-weight: bold;">';
                            echo '<span class="badge badge-paket-' . $paket_lower . '">';
                            echo 'Paket ' . htmlspecialchars($paket_display);
                            echo '</span>';
                            echo '</td>';

                            // Tampilkan jawaban untuk setiap item code
                            foreach ($display_items as $code) {
                                $answer = $user_answers[$code] ?? '-';

                                // Tentukan apakah ini listening atau reading berdasarkan prefix
                                $prefix = substr($code, 0, 1); // L atau R
                                $table_name = '';

                                if ($prefix == 'L') {
                                    $table_name = 'listening_question';
                                } elseif ($prefix == 'R') {
                                    $table_name = 'reading_question';
                                }

                                // Cek apakah jawaban benar atau salah
                                $correct = null;
                                if ($table_name != '' && $code && $paket_value) {
                                    $code_escaped = mysqli_real_escape_string($db, $code);
                                    $paket_escaped = mysqli_real_escape_string($db, $paket_value);

                                    $sql_check = "SELECT correct_answer FROM " . $table_name . " 
                                        WHERE item_code = '" . $code_escaped . "' 
                                        AND paket = '" . $paket_escaped . "'";
                                    $result_check = mysqli_query($db, $sql_check);
                                    if ($result_check && mysqli_num_rows($result_check) > 0) {
                                        $correct = mysqli_fetch_assoc($result_check);
                                    }
                                }

                                $class = '';
                                if ($answer != '-' && $correct && isset($correct['correct_answer'])) {
                                    if ($answer == $correct['correct_answer']) {
                                        $class = 'cell-correct';
                                    } else {
                                        $class = 'cell-wrong';
                                    }
                                }

                                echo '<td style="text-align: center; font-weight: bold;" class="' . $class . '">' . htmlspecialchars($answer) . '</td>';
                            }

                            echo '</tr>';
                        }
                    } else {
                        $colspan = 8 + count($display_items);
                        echo '<tr><td colspan="' . $colspan . '" class="text-center">';
                        echo 'Tidak ada data user untuk ';
                        if ($paket_filter == 'all') {
                            echo 'semua paket';
                        } else {
                            echo 'Paket ' . htmlspecialchars($paket_filter);
                        }
                        echo '</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer">
        <small class="text-muted">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span>
                    <i class="bi bi-people"></i> Total User: <strong><?php echo $total_users; ?></strong>
                    <?php if ($paket_filter != 'all'): ?>
                        (Paket <?php echo htmlspecialchars($paket_filter); ?>)
                    <?php endif; ?>
                </span>
                <span class="legend-separator">|</span>
                <span class="legend-group">
                    <strong>Status Jawaban:</strong>
                    <span class="legend-item">
                        <span class="legend-box legend-correct"></span> Benar
                    </span>
                    <span class="legend-item">
                        <span class="legend-box legend-wrong"></span> Salah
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

    /* ========================================
       WARNA JAWABAN (BENAR/SALAH)
       ======================================== */
    .cell-correct {
        background-color: #d4edda !important;
        color: #155724 !important;
    }

    .cell-wrong {
        background-color: #f8d7da !important;
        color: #721c24 !important;
    }

    /* ========================================
       WARNA BARIS PAKET USER
       ======================================== */
    .row-paket-a {
        background-color: #cfe2ff !important;
    }

    .row-paket-b {
        background-color: #fff3cd !important;
    }

    .row-paket-unknown {
        background-color: #f8f9fa !important;
    }

    /* Sticky column background untuk paket A */
    .cell-paket-a {
        background-color: #b6d4fe !important;
    }

    /* Sticky column background untuk paket B */
    .cell-paket-b {
        background-color: #ffe69c !important;
    }

    /* Sticky column background untuk paket unknown */
    .cell-paket-unknown {
        background-color: #e9ecef !important;
    }

    /* ========================================
       BADGE PAKET
       ======================================== */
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

    /* ========================================
       LEGEND STYLING
       ======================================== */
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

    .legend-correct {
        background-color: #d4edda;
    }

    .legend-wrong {
        background-color: #f8d7da;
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