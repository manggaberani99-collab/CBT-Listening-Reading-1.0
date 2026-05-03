<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "../service/database.php";

// Cek apakah admin sudah login
if (!isset($_SESSION['username'])) {
    header("location: login-Admin.php");
    exit();
}

// ==========================================
// PROSES DOWNLOAD CSV - HARUS DI PALING ATAS!
// SEBELUM ADA OUTPUT HTML APAPUN
// ==========================================
$table = $_GET['table'] ?? '';

// Proses download CSV untuk respons_all_angket
if ($table === 'respons_all_angket' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    include 'components/respons_all_angket.php';
    exit();
}

// Proses download CSV untuk respons_all_users
if ($table === 'respons_all_users' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    include 'components/respons_all_users.php';
    exit();
}

// Proses download CSV untuk rekap_jawaban_users
if ($table === 'rekap_jawaban_users' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    include 'components/rekap_jawaban_users.php';
    exit();
}

// Proses download CSV untuk listening_question
if ($table === 'listening_question' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="listening_questions_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Build query dengan filter
    $sort_by = $_GET['sort_by'] ?? 'id';
    $sort_order = $_GET['sort_order'] ?? 'ASC';
    $search = $_GET['search'] ?? '';
    $filter_paket = $_GET['filter_paket'] ?? '';
    $filter_part = $_GET['filter_part'] ?? '';
    
    $sql = "SELECT * FROM listening_question WHERE 1=1";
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
    
    // Execute query
    if (!empty($params)) {
        $stmt = mysqli_prepare($db, $sql);
        if ($stmt) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $download_result = mysqli_stmt_get_result($stmt);
        }
    } else {
        $download_result = mysqli_query($db, $sql);
    }
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Paket', 'Part', 'Item Code', 'Question Text', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Answer', 'Audio Group']);
    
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
            $row['audio_group']
        ]);
    }
    
    fclose($output);
    exit();
}

// Proses download CSV untuk reading_question
if ($table === 'reading_question' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reading_questions_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Build query dengan filter
    $sort_by = $_GET['sort_by'] ?? 'id';
    $sort_order = $_GET['sort_order'] ?? 'ASC';
    $search = $_GET['search'] ?? '';
    $filter_paket = $_GET['filter_paket'] ?? '';
    $filter_part = $_GET['filter_part'] ?? '';
    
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
    
    // Execute query
    if (!empty($params)) {
        $stmt = mysqli_prepare($db, $sql);
        if ($stmt) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $download_result = mysqli_stmt_get_result($stmt);
        }
    } else {
        $download_result = mysqli_query($db, $sql);
    }
    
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

// Proses download CSV untuk instructions
if ($table === 'instructions' && isset($_GET['download']) && $_GET['download'] == 'csv') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="instructions_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Build query dengan filter
    $sort_by = $_GET['sort_by'] ?? 'id';
    $sort_order = $_GET['sort_order'] ?? 'ASC';
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT * FROM instructions WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (instruction_code LIKE ? OR instruction_content LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $sql .= " ORDER BY {$sort_by} {$sort_order}";
    
    // Execute query
    if (!empty($params)) {
        $stmt = mysqli_prepare($db, $sql);
        if ($stmt) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $download_result = mysqli_stmt_get_result($stmt);
        }
    } else {
        $download_result = mysqli_query($db, $sql);
    }
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Instruction Code', 'Instruction Content', 'Created At']);
    
    while ($row = mysqli_fetch_assoc($download_result)) {
        fputcsv($output, [
            $row['id'],
            $row['instruction_code'],
            $row['instruction_content'],
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit();
}

// ==========================================
// SETELAH INI BARU PROSES NORMAL & HTML
// ==========================================

// Tangani aksi CRUD
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';
$message = '';

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $table = $_POST['table'] ?? '';
    $id = $_POST['id'] ?? '';

    switch ($table) {
        case 'users':
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $namalengkap = $_POST['namalengkap'] ?? '';
            $asalsekolah = $_POST['asalsekolah'] ?? '';
            $kelas = $_POST['kelas'] ?? '';
            $sex = $_POST['sex'] ?? '';
            $paket = $_POST['paket'] ?? '';

            if ($action === 'add') {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (username, email, password, namalengkap, asalsekolah, kelas, sex, paket) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssss", $username, $email, $hashed_password, $namalengkap, $asalsekolah, $kelas, $sex, $paket);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "User berhasil ditambahkan!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } elseif ($action === 'edit') {
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username = ?, email = ?, password = ?, namalengkap = ?, asalsekolah = ?, kelas = ?, sex = ?, paket = ? WHERE id = ?";
                    $stmt = mysqli_prepare($db, $sql);
                    mysqli_stmt_bind_param($stmt, "ssssssssi", $username, $email, $hashed_password, $namalengkap, $asalsekolah, $kelas, $sex, $paket, $id);
                } else {
                    $sql = "UPDATE users SET username = ?, email = ?, namalengkap = ?, asalsekolah = ?, kelas = ?, sex = ?, paket = ? WHERE id = ?";
                    $stmt = mysqli_prepare($db, $sql);
                    mysqli_stmt_bind_param($stmt, "sssssssi", $username, $email, $namalengkap, $asalsekolah, $kelas, $sex, $paket, $id);
                }

                if (mysqli_stmt_execute($stmt)) {
                    $message = "User berhasil diupdate!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            }
            break;

        case 'instructions':
            $instruction_code = $_POST['instruction_code'] ?? '';
            $instruction_content = $_POST['instruction_content'] ?? '';

            if ($action === 'add') {
                $sql = "INSERT INTO instructions (instruction_code, instruction_content) 
                        VALUES (?, ?)";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $instruction_code, $instruction_content);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Instruksi berhasil ditambahkan!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } elseif ($action === 'edit') {
                $sql = "UPDATE instructions SET instruction_code = ?, instruction_content = ? WHERE id = ?";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssi", $instruction_code, $instruction_content, $id);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Instruksi berhasil diupdate!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            }
            break;

        case 'listening_question':
            $paket = $_POST['paket'] ?? '';
            $part = $_POST['part'] ?? '';
            $item_code = $_POST['item_code'] ?? '';
            $question_text = $_POST['question_text'] ?? '';
            $option_a = $_POST['option_a'] ?? '';
            $option_b = $_POST['option_b'] ?? '';
            $option_c = $_POST['option_c'] ?? '';
            $option_d = $_POST['option_d'] ?? '';
            $correct_answer = $_POST['correct_answer'] ?? '';
            $audio_group = $_POST['audio_group'] ?? '';

            if ($action === 'add') {
                $sql = "INSERT INTO listening_question (paket, part, item_code, question_text, option_a, option_b, option_c, option_d, correct_answer, audio_group) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssssss", $paket, $part, $item_code, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $audio_group);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Soal listening berhasil ditambahkan!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } elseif ($action === 'edit') {
                $sql = "UPDATE listening_question SET 
                        paket = ?,
                        part = ?,
                        item_code = ?,
                        question_text = ?,
                        option_a = ?,
                        option_b = ?,
                        option_c = ?,
                        option_d = ?,
                        correct_answer = ?,
                        audio_group = ?
                        WHERE id = ?";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssssssi", $paket, $part, $item_code, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $audio_group, $id);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Soal listening berhasil diupdate!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            }
            break;

        case 'reading_question':
            $paket = $_POST['paket'] ?? '';
            $part = $_POST['part'] ?? '';
            $item_code = $_POST['item_code'] ?? '';
            $question_text = $_POST['question_text'] ?? '';
            $option_a = $_POST['option_a'] ?? '';
            $option_b = $_POST['option_b'] ?? '';
            $option_c = $_POST['option_c'] ?? '';
            $option_d = $_POST['option_d'] ?? '';
            $correct_answer = $_POST['correct_answer'] ?? '';
            $text_group = $_POST['text_group'] ?? '';

            if ($action === 'add') {
                $sql = "INSERT INTO reading_question (paket, part, item_code, question_text, option_a, option_b, option_c, option_d, correct_answer, text_group) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssssss", $paket, $part, $item_code, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $text_group);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Soal reading berhasil ditambahkan!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } elseif ($action === 'edit') {
                $sql = "UPDATE reading_question SET 
                        paket = ?,
                        part = ?,
                        item_code = ?,
                        question_text = ?,
                        option_a = ?,
                        option_b = ?,
                        option_c = ?,
                        option_d = ?,
                        correct_answer = ?,
                        text_group = ?
                        WHERE id = ?";
                $stmt = mysqli_prepare($db, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssssssi", $paket, $part, $item_code, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $text_group, $id);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Soal reading berhasil diupdate!";
                } else {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            }
            break;
    }
}

// Proses delete
if ($action === 'delete' && $id && $table) {
    // Whitelist allowed tables for security
    $allowed_tables = ['users', 'instructions', 'listening_question', 'reading_question', 'audio_playback_log', 'user_answers'];
    if (in_array($table, $allowed_tables)) {
        $sql = "DELETE FROM $table WHERE id = ?";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Data berhasil dihapus!";
        } else {
            $message = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "Invalid table name!";
    }
}

// Fungsi untuk mendapatkan data berdasarkan ID
function getDataById($db, $table, $id)
{
    $allowed_tables = ['users', 'instructions', 'listening_question', 'reading_question', 'audio_playback_log', 'user_answers'];
    if (!in_array($table, $allowed_tables)) {
        return null;
    }

    $sql = "SELECT * FROM $table WHERE id = ?";
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $data;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #f8f9fa;
            padding-top: 20px;
        }

        .sidebar a {
            display: block;
            padding: 10px 15px;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .sidebar a:hover {
            background-color: #e9ecef;
        }

        .sidebar a.active {
            background-color: #007bff;
            color: white;
        }

        .content {
            padding: 20px;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <h4 class="text-center mb-4">Admin Panel</h4>

                <a href="app.php" class="mb-3 text-center" style="background-color: #28a745; color: white; font-weight: bold;">
                    <i class="bi bi-speedometer2"></i> Dashboard Utama
                </a>

                <hr>

                <!-- Menu Angket -->
                <div class="mb-2 px-3">
                    <small class="text-muted fw-bold">ANGKET</small>
                </div>
                <a href="?table=butir_angket" class="<?php echo $table === 'butir_angket' ? 'active' : ''; ?>">
                    <i class="bi bi-list-check"></i> Kelola Butir Angket
                </a>
                <a href="?table=jawaban_angket" class="<?php echo $table === 'jawaban_angket' || $table === 'detail_jawaban_angket' ? 'active' : ''; ?>">
                    <i class="bi bi-clipboard-data"></i> Jawaban Angket User
                </a>
                <a href="?table=respons_all_angket" class="<?php echo $table === 'respons_all_angket' ? 'active' : ''; ?>">
                    <i class="bi bi-table"></i> Respons Semua Angket dari Users
                </a>

                <hr>

                <!-- Menu Admin -->
                <div class="mb-2 px-3">
                    <small class="text-muted fw-bold">DATA TES</small>
                </div>
                <a href="?table=user_answers" class="<?php echo $table === 'user_answers' ? 'active' : ''; ?>">
                    <i class="bi bi-check-circle"></i> User Answers
                </a>
                <a href="?table=rekap_jawaban_users" class="<?php echo $table === 'rekap_jawaban_users' ? 'active' : ''; ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i> Rekap Jawaban Users
                </a>
                <a href="?table=respons_all_users" class="<?php echo $table === 'respons_all_users' ? 'active' : ''; ?>">
                    <i class="bi bi-table"></i> Respons Semua User
                </a>
                <a href="?table=audio_playback_log" class="<?php echo $table === 'audio_playback_log' ? 'active' : ''; ?>">
                    <i class="bi bi-headphones"></i> Log Pemutaran Audio
                </a>
                <a href="?table=detect_cheating" class="<?php echo $table === 'detect_cheating' ? 'active' : ''; ?>">
                    <i class="bi bi-exclamation-triangle"></i> Deteksi Kecurangan
                </a>

                <hr>

                <div class="mb-2 px-3">
                    <small class="text-muted fw-bold">MANAJEMEN KONTEN</small>
                </div>
                <a href="?table=users" class="<?php echo $table === 'users' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i> Kelola Users
                </a>
                <a href="?table=instructions" class="<?php echo $table === 'instructions' ? 'active' : ''; ?>">
                    <i class="bi bi-card-text"></i> Kelola Instructions
                </a>
                <a href="?table=listening_question" class="<?php echo $table === 'listening_question' ? 'active' : ''; ?>">
                    <i class="bi bi-ear"></i> Kelola Listening Questions
                </a>
                <a href="?table=reading_question" class="<?php echo $table === 'reading_question' ? 'active' : ''; ?>">
                    <i class="bi bi-book"></i> Kelola Reading Questions
                </a>

                <hr>
                <a href="logout-Admin.php" class="btn btn-danger mt-3">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>

            <!-- Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Admin Dashboard</h2>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php
                // Tampilkan konten berdasarkan table yang dipilih
                switch ($table) {
                    case 'butir_angket':
                        include 'components/manage_butir_angket.php';
                        break;

                    case 'jawaban_angket':
                        include 'components/manage_jawaban_angket.php';
                        break;

                    case 'detail_jawaban_angket':
                        include 'components/detail_jawaban_angket.php';
                        break;

                    case 'respons_all_angket':
                        include 'components/respons_all_angket.php';
                        break;

                    case 'user_answers':
                        include 'components/user_answers.php';
                        break;

                    case 'user_answer_details':
                        include 'components/user_answer_details.php';
                        break;

                    case 'rekap_jawaban_users':
                        include 'components/rekap_jawaban_users.php';
                        break;

                    case 'audio_playback_log':
                        include 'components/audio_playback_log.php';
                        break;

                    case 'detail_audio_playback':
                        include 'components/detail_audio_playback.php';
                        break;

                    case 'detail_rekap_jawaban':
                        include 'components/detail_rekap_jawaban.php';
                        break;

                    case 'respons_all_users':
                        include 'components/respons_all_users.php';
                        break;

                    case 'detect_cheating':
                        include 'components/detect_cheating.php';
                        break;

                    case 'users':
                        include 'components/manage_users.php';
                        break;

                    case 'instructions':
                        include 'components/manage_instructions.php';
                        break;

                    case 'listening_question':
                        include 'components/manage_listening.php';
                        break;

                    case 'reading_question':
                        include 'components/manage_reading.php';
                        break;

                    default:
                        echo '<div class="alert alert-info">Pilih menu di sidebar untuk mulai mengelola data.</div>';
                        break;
                }
                ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">