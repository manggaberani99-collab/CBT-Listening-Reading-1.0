<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "service/database.php";

if (!isset($_SESSION['username']) || !isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}


// Ambil pesan dari session
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

// Hapus pesan dari session setelah diambil
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);


// --- Ambil data profil user ---
$user_id = $_SESSION['id'];

$query = $db->prepare("
    SELECT namalengkap, sex, asalsekolah, kelas, paket
    FROM users
    WHERE id = ?
");
$query->bind_param("i", $user_id);
$query->execute();
$query->bind_result($namalengkap, $sex, $asalsekolah, $kelas, $paket);
$query->fetch();
$query->close();

// Simpan paket ke session
$_SESSION['paket'] = $paket;

// Ambil progress user dari database
$progress = [];

// LIST daftar part sesuai urutan
$ordered_parts = [
    'Part1-L',
    'Part2-L',
    'Part3-L',
    'Part4-L',
    'Part1-R',
    'Part2-R',
    'Part3-R',
    'Part4-R',
    'Part5-R'
];

foreach ($ordered_parts as $part) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM user_answers WHERE user_id = ? AND paket = 'B' AND part = ?");
    $stmt->bind_param("is", $_SESSION['id'], $part);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $progress[$part] = ($count > 0);
    $stmt->close();
}

// Tentukan part mana yang harus aktif
$active_part = null;
foreach ($ordered_parts as $part) {
    if (!$progress[$part]) {
        $active_part = $part;
        break;
    }
}

// Jika semua part selesai → tombol hasil aktif
$semua_selesai = ($active_part == null);

// ===== CEK STATUS ANGKET (untuk menentukan kemana tombol mengarah) =====
$sudah_isi_angket = false;
if ($semua_selesai) {
    $stmt_angket = $db->prepare("SELECT COUNT(*) FROM jawaban_angket WHERE username = ?");
    $stmt_angket->bind_param("s", $_SESSION['username']);
    $stmt_angket->execute();
    $stmt_angket->bind_result($count_angket);
    $stmt_angket->fetch();
    $stmt_angket->close();
    
    $sudah_isi_angket = ($count_angket > 0);
}


// Daftar tombol dan tujuan
$targets = [
    "listening-test1" => "pages/Paket_B/Listening_BP1.php",
    "listening-test2" => "pages/Paket_B/Listening_BP2.php",
    "listening-test3" => "pages/Paket_B/Listening_BP3.php",
    "listening-test4" => "pages/Paket_B/Listening_BP4.php",
    "reading-test1"   => "pages/Paket_B/Reading_BP1.php",
    "reading-test2"   => "pages/Paket_B/Reading_BP2.php",
    "reading-test3"   => "pages/Paket_B/Reading_BP3.php",
    "reading-test4"   => "pages/Paket_B/Reading_BP4.php",
    "reading-test5"   => "pages/Paket_B/Reading_BP5.php"
];

// Cek tombol yang ditekan
foreach ($targets as $btn => $page) {
    if (isset($_POST[$btn])) {
        header("Location: $page");
        exit;
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket B</title>
    <link rel="stylesheet" href="style/dashboard-PAKET-A-B.css">

    <style>
        .toast-notification {
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 30px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .toast-success { background-color: #28a745; color: white; }
        .toast-error { background-color: #dc3545; color: white; }
    </style>

</head>

<body>
    <?php include "layout/partials/header-dashboard.php"; ?>

    <?php if ($success_message): ?>
        <div class="toast-notification toast-success" id="toast">
            <?php echo $success_message; ?>
        </div>
    <?php elseif ($error_message): ?>
        <div class="toast-notification toast-error" id="toast">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>


    <div class="hal-profil">
        <h2 class="judul-section1">
            Selamat datang
            <br>
            <?= $_SESSION['username'] ?>
        </h2>

        <div class="wrap-card1">

            <div class="card1">
                <!-- profil users siswa -->

                <div class="wrap-id">
                    
                    <div class="profile-wrapper">
                        <img src="Aset/component/user-svgrepo-com.svg" alt="users-profile" id="gambar-profile">
                    </div>

                    <div class="isi-identitas">
                        <span>👤id: <?= $_SESSION['id'] ?></span>
                        <span>PAKET: <?= $paket ?></span>
                        <span>Nama Lengkap: <?= $namalengkap ?></span>
                        <span>Asal Sekolah: <?= $asalsekolah ?></span>
                        <span>Kelas: <?= $kelas ?></span>
                        <span>Jenis Kelamin: <?= $sex ?></span>
                    </div>
                </div>

                <!-- tombol tampilkan hasil - logika berdasarkan status angket -->
                <?php if ($sudah_isi_angket): ?>
                    <!-- Jika sudah isi angket, langsung ke dashboard-selesai.php -->
                    <button type="button" onclick="window.location.href='dashboard-selesai.php'"
                        <?= (!$semua_selesai) ? "disabled" : "" ?>>
                        Tampilkan Hasil Skor
                    </button>
                <?php else: ?>
                    <!-- Jika belum isi angket, ke angket.php dulu -->
                    <button type="button" onclick="window.location.href='angket.php'"
                        <?= (!$semua_selesai) ? "disabled" : "" ?>>
                        Tampilkan Hasil Skor
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hal-instruksi">
        <h2 class="judul-section2"
            data-en="📋 Test Instruction"
            data-id="📋 Petunjuk Pengerjaan Tes">
            📋 Test Instruction
        </h2>

        <h3 class="text-gantibahasa"
            data-en="Switch Language to"
            data-id="Ganti Bahasa ke">
            Switch Language to
        </h3>

        <!-- tombol ganti bahasa -->
        <div class="language-switch">
            <label class="switch">
                <input type="checkbox" onclick="toggleLanguage()">
                <span class="slider"></span>
            </label>
        </div>



        <div class="wrap-card2">

            <!-- LISTENING RULES -->
            <div class="card2">
                <div class="isi-card2">
                    <h3 data-en="🎧 Rules for Listening Section"
                        data-id="🎧 Ketentuan pada Bagian Listening">
                        🎧 Rules for Listening Section
                    </h3>
                    <ul>
                        <li data-en="Each audio can be played a maximum of 2 (two) times."
                            data-id="Setiap audio hanya dapat diputar maksimal 2 (dua) kali.">
                            Each audio can be played a maximum of 2 (two) times.
                        </li>
                        <li data-en="The system automatically records playback counts."
                            data-id="Sistem akan mencatat jumlah pemutaran secara otomatis.">
                            The system automatically records playback counts.
                        </li>
                        <li data-en="After reaching the limit, the audio cannot be played again."
                            data-id="Setelah mencapai batas pemutaran, audio tidak dapat diputar kembali.">
                            After reaching the limit, the audio cannot be played again.
                        </li>
                        <li data-en="This limit applies to each audio separately."
                            data-id="Batas ini berlaku secara terpisah untuk setiap audio.">
                            This limit applies to each audio separately.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- READING RULES -->
            <div class="card2">
                <div class="isi-card2">
                    <h3 data-en="📖 Rules for Reading Section"
                        data-id="📖 Ketentuan pada Bagian Reading">
                        📖 Rules for Reading Section
                    </h3>
                    <ul>
                        <li data-en="Read the text thoroughly before answering."
                            data-id="Bacalah teks secara menyeluruh sebelum menjawab pertanyaan.">
                            Read the text thoroughly before answering.
                        </li>
                        <li data-en="Use explicit and implicit information from the text."
                            data-id="Gunakan informasi eksplisit dan implisit dalam teks untuk menentukan jawaban.">
                            Use explicit and implicit information from the text.
                        </li>
                        <li data-en="Manage your time wisely to answer all questions."
                            data-id="Perhatikan alokasi waktu agar semua soal dapat dijawab.">
                            Manage your time wisely to answer all questions.
                        </li>
                        <li data-en="You can move between questions to review your answers."
                            data-id="Anda dapat berpindah antar pertanyaan untuk mengecek kembali jawaban.">
                            You can move between questions to review your answers.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- HOW TO ANSWER -->
            <div class="card2">
                <div class="isi-card2">
                    <h3 data-en="✍ How to Answer"
                        data-id="✍ Cara Menjawab">
                        ✍ How to Answer
                    </h3>
                    <ul>
                        <li data-en="Choose the best answer (A, B, C, or D) for each question."
                            data-id="Pilih satu jawaban terbaik (A, B, C, atau D) untuk setiap pertanyaan.">
                            Choose the best answer (A, B, C, or D) for each question.
                        </li>
                        <li data-en="Use navigation buttons to move between questions."
                            data-id="Gunakan tombol navigasi untuk berpindah antar pertanyaan.">
                            Use navigation buttons to move between questions.
                        </li>
                        <li data-en="Navigation buttons turn green if the question is answered."
                            data-id="Tombol navigasi akan berubah menjadi warna hijau jika pertanyaan telah dijawab.">
                            Navigation buttons will turn
                            <span style="background-color: #28a745; color: white; border: 2px solid #1e7e34;">green</span>
                            if the question has been answered.
                        </li>
                        <li data-en="Make sure all questions are answered before saving."
                            data-id="Pastikan seluruh pertanyaan terisi sebelum menyimpan.">
                            Make sure all questions are answered before saving.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- TIPS -->
            <div class="card2">
                <div class="isi-card2">
                    <h3 data-en="💡 Tips for Best Results"
                        data-id="💡 Tips untuk Mendapatkan Hasil Terbaik">
                        💡 Tips for Best Results
                    </h3>
                    <ul>
                        <li data-en="Pray first for calmness and smooth test taking."
                            data-id="Berdoa terlebih dahulu agar diberi kelancaran dan ketenangan dalam mengerjakan tes.">
                            Pray first for calmness and smooth test taking.
                        </li>
                        <li data-en="Listening: first playback for context, second for details."
                            data-id="Pada Bagian Listening: manfaatkan pemutaran pertama untuk memahami konteks, pemutaran kedua untuk menangkap detail penting.">
                            Listening: first playback for context, second for details.
                        </li>
                        <li data-en="Reading: focus on main ideas, keywords, and connections."
                            data-id="Pada Bagian Reading: fokus pada ide pokok, kata kunci, serta hubungan antar informasi dalam teks.">
                            Reading: focus on main ideas, keywords, and connections.
                        </li>
                        <li data-en="Manage time wisely."
                            data-id="Kelola waktu dengan bijak agar semua pertanyaan dapat dijawab.">
                            Manage time wisely.
                        </li>
                        <li data-en="Stay calm and confident."
                            data-id="Tetap tenang dan percaya pada kemampuan sendiri.">
                            Stay calm and confident.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- WARNING -->
            <div class="card2">
                <div class="isi-card2">
                    <h3 data-en="⚠️ Warning"
                        data-id="⚠️ Peringatan">
                        ⚠️ Warning
                    </h3>
                    <ul>
                        <li data-en="After saving, you cannot return to this section."
                            data-id="Setelah memilih menu Simpan, Anda tidak dapat kembali ke bagian ini.">
                            After saving, you cannot return to this section.
                        </li>
                        <li data-en="Audio playback limits cannot be reset."
                            data-id="Batas pemutaran audio tidak dapat diulang atau direset.">
                            <b>Audio playback limits cannot be reset.</b>
                        </li>
                        <li data-en="Ensure a stable internet connection."
                            data-id="Pastikan koneksi internet stabil selama pengerjaan tes.">
                            Ensure a stable internet connection.
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <div class="hal-paket">
        <h2 class="judul-section3">Paket B</h2>

        <div class="wrap-card3">
            <!-- LISTENING -->
            <div class="card3">
                <div class="isi-card3">
                    <h4>🎧 <br> Listening</h4>

                    <form method="POST">
                        <button type="submit" name="listening-test1" class="btn-pilih" <?= ($active_part != 'Part1-L') ? "disabled" : "" ?>>Part 1</button>
                        <button type="submit" name="listening-test2" class="btn-pilih" <?= ($active_part != 'Part2-L') ? "disabled" : "" ?>>Part 2</button>
                        <button type="submit" name="listening-test3" class="btn-pilih" <?= ($active_part != 'Part3-L') ? "disabled" : "" ?>>Part 3</button>
                        <button type="submit" name="listening-test4" class="btn-pilih" <?= ($active_part != 'Part4-L') ? "disabled" : "" ?>>Part 4</button>
                    </form>
                </div>
            </div>

            <!-- READING -->
            <div class="card3">
                <div class="isi-card3">
                    <h4>📖 <br> Reading</h4>

                    <form method="POST">
                        <button type="submit" name="reading-test1" class="btn-pilih" <?= ($active_part != 'Part1-R') ? "disabled" : "" ?>>Part 1</button>
                        <button type="submit" name="reading-test2" class="btn-pilih" <?= ($active_part != 'Part2-R') ? "disabled" : "" ?>>Part 2</button>
                        <button type="submit" name="reading-test3" class="btn-pilih" <?= ($active_part != 'Part3-R') ? "disabled" : "" ?>>Part 3</button>
                        <button type="submit" name="reading-test4" class="btn-pilih" <?= ($active_part != 'Part4-R') ? "disabled" : "" ?>>Part 4</button>
                        <button type="submit" name="reading-test5" class="btn-pilih" <?= ($active_part != 'Part5-R') ? "disabled" : "" ?>>Part 5</button>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <?php include "layout/partials/footer.php"; ?>

</body>

</html>

<script>
    let englishMode = true;

    function toggleLanguage() {
        englishMode = !englishMode;
        const elements = document.querySelectorAll('[data-en]');

        elements.forEach(el => {
            el.textContent = englishMode ?
                el.getAttribute('data-en') :
                el.getAttribute('data-id');
        });
    }
    
    <?php if ($success_message || $error_message): ?>
    setTimeout(function() {
        const toast = document.getElementById('toast');
        if (toast) {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
    <?php endif; ?>
</script>