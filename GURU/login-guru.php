<?php
session_start();
include "../service/database.php"; // Pastikan file ini ada dan berisi koneksi database.

$login_message = "";

if (isset($_POST['tombol_login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Hati-hati: ini rentan SQL injection, hanya untuk contoh sederhana.
    $sql = "SELECT * FROM `users-Guru` WHERE username='$username' AND password='$password'";
    $result = $db->query($sql);

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $_SESSION['id'] = $data['id'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['is_logged_in'] = true;

        header("Location: appguru.php");
        exit;
    } else {
        $login_message = "❌ Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Guru</title>
    <link rel="stylesheet" href="../style/login.css">
</head>
<body>
    <?php include "header.html"; ?>
    <hr>

    <section class="section-login">
        <div class="login-hal">
            <div class="box-login">
                <h2>Login Akun Guru</h2>

                <i><?= $login_message ?></i>

                <form action="login-guru.php" method="POST">
                    <label class="judulinput">Username</label>
                    <input type="text" placeholder="Username.." name="username" required>

                    <label class="judulinput">Password</label>
                    <input type="password" placeholder="Password.." name="password" required>

                    <button type="submit" name="tombol_login">Login</button> 
                </form>
            </div>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>