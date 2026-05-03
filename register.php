<?php 

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "service/database.php";

$register_message = "";
$message_class = "";

if (isset($_POST["tombol_register"])) {
    $username     = trim($_POST["username"]);
    $email        = trim($_POST["email"]);
    $password     = trim($_POST["password"]);
    $namalengkap  = trim($_POST["namalengkap"]);
    $asalsekolah  = trim($_POST["asalsekolah"]);
    $kelas        = trim($_POST["kelas"]);
    $sex          = trim($_POST["sex"]);

    if (
        $username === "" || $email === "" || $password === "" ||
        $namalengkap === "" || $asalsekolah === "" ||
        $kelas === "" || $sex === ""
    ) {
        $register_message = "⚠️ Semua kolom wajib diisi.";
        $message_class = "warning";
    } elseif (strlen($username) < 6) {
        $register_message = "⚠️ Username minimal 6 karakter.";
        $message_class = "warning";
    } elseif (strlen($password) < 6) {
        $register_message = "⚠️ Password minimal 6 karakter.";
        $message_class = "warning";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $register_message = "⚠️ Format email tidak valid.";
        $message_class = "warning";
    } else {
        // cek username / email
        $stmt = $db->prepare("SELECT 1 FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $register_message = "❌ Username atau email sudah terdaftar.";
            $message_class = "error";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $db->prepare("
                INSERT INTO users 
                (username, email, password, namalengkap, asalsekolah, kelas, sex) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "sssssss",
                $username,
                $email,
                $hashed_password,
                $namalengkap,
                $asalsekolah,
                $kelas,
                $sex
            );

            if ($stmt->execute()) {
                $register_message = "✅ Pendaftaran berhasil! Silakan login.";
                $message_class = "success";
            } else {
                $register_message = "❌ Gagal mendaftar.";
                $message_class = "error";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style/register.css">
</head>
<body>
    


<?php include "layout/partials/header.html"; ?>

<div class="regis-hal">
    <div class="box-regis">

        <h2>Register</h2>
    
        <i class="<?= $message_class ?>"><?= htmlspecialchars($register_message) ?></i>
        <form action="register.php" method="POST">
            <label class = "judulinput" for="fusername">User Name</label>
            <input type="text" id="fusername" placeholder="User name (min. 6 karakter)" name="username" minlength="6">

            <label class="email">Email</label>
            <input type="text" id="femail" placeholder="example@example.com" name="email">

            <label class = "judulinput" for="fpassword">Password</label>
            <input type="password" id="fpassword" placeholder="Password (min. 6 karakter)" name="password" minlength="6">

            <label class = "judulinput" for="fnamalengkap"> Nama Lengkap</label>
            <input type="text" id="fnamalengkap" placeholder="Nama Lengkap Anda.." name="namalengkap">

            <label class = "judulinput" for="fasalsekolah">Asal Sekolah</label>

            <select name="asalsekolah" id="fasalsekolah" required>
                <option value="">Pilih Asal Sekolah</option>
                <option value="SMA Negeri 1 Yogyakarta">SMA Negeri 1 Yogyakarta</option>
                <option value="SMA Negeri 2 Yogyakarta">SMA Negeri 2 Yogyakarta</option>
                <option value="SMA Negeri 3 Yogyakarta">SMA Negeri 3 Yogyakarta</option>
                <option value="SMA Negeri 4 Yogyakarta">SMA Negeri 4 Yogyakarta</option>
                <option value="SMA Negeri 5 Yogyakarta">SMA Negeri 5 Yogyakarta</option>
                <option value="SMA Negeri 6 Yogyakarta">SMA Negeri 6 Yogyakarta</option>
                <option value="SMA Negeri 7 Yogyakarta">SMA Negeri 7 Yogyakarta</option>
                <option value="SMA Negeri 8 Yogyakarta">SMA Negeri 8 Yogyakarta</option>
                <option value="SMA Negeri 9 Yogyakarta">SMA Negeri 9 Yogyakarta</option>
                <option value="SMA Negeri 10 Yogyakarta">SMA Negeri 10 Yogyakarta</option>
                <option value="SMA Negeri 11 Yogyakarta">SMA Negeri 11 Yogyakarta</option>
            </select>

            <label class = "judulinput" for="">Kelas</label>

            <select id="fkelas" name="kelas" required>
                <option value="">Pilih Kelas</option>
                <option value="Kelas 10">Kelas 10</option>
                <option value="Kelas 11">Kelas 11</option>
                <option value="Kelas 12">Kelas 12</option>
            </select>

            <label class = "judulinput" for="">Jenis Kelamin</label>
            <select id=fsex name="sex" required>
                <option value="">Pilih Jenis Kelamin</option>
                <option value="Laki-laki">🚹 Laki-laki</option>
                <option value="Perempuan">🚺 Perempuan</option>
            </select>

        <div class="tbl_regis">
            <button type="submit" name="tombol_register">Register</button>
        </div>
        </form>

        <div class="notif-sudahpunyaakun">
            <p>Sudah memiliki akun? <a href="index.php">Login di sini</a></p>
        </div>
    </div>
</div>

  <?php include "layout/partials/footer.php"; ?>
</body>
</html>