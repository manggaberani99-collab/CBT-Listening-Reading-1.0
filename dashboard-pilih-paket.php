<?php
session_start();
include "service/database.php";


if (
    !isset($_SESSION['username']) ||
    !isset($_SESSION['email'])
) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['id'];

$query = mysqli_query($db, "SELECT paket FROM users WHERE id = $user_id");
$user  = mysqli_fetch_assoc($query);

if ($user['paket'] === 'A') {
    header("Location: dashboard-PAKET-A.php");
    exit();
}

if ($user['paket'] === 'B') {
    header("Location: dashboard-PAKET-B.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["Pilih-Paket-A"])) {
        $update = mysqli_query($db, "UPDATE users SET paket = 'A' WHERE id = $user_id");

        if ($update) {
            header("Location: dashboard-PAKET-A.php");
            exit();
        }
    }

    if (isset($_POST["Pilih-Paket-B"])) {
        $update = mysqli_query($db, "UPDATE users SET paket = 'B' WHERE id = $user_id");

        if ($update) {
            header("Location: dashboard-PAKET-B.php");
            exit();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Paket</title>
    <link rel="stylesheet" href="style/dsahboard-pilih-paket.css">

</head>
<body>

<?php include "layout/partials/header-dashboard.html"; ?>



    <div class="part-petunjuk">
        <h2 class="judul-dashboard">Petunjuk Pemilihan Paket</h2>
        
        <div class="wrap-card1">
            <div class="card1">
                <div class="isi-card1">
                    <h4>🔒 Petunjuk Pemilihan Paket</h4>
                    <p>Setelah Anda memilih satu paket, pilihan tersebut bersifat final.</p>
                        <br>
                    <p>Anda tidak dapat mengubah, mengganti, atau memilih paket lain setelahnya.</p>
                        <br>
                    <p>Pastikan Anda benar-benar yakin sebelum menekan tombol <b>Pilih paket</b>.</p>
                </div>
            </div>
        </div>

        
    </div>


    <div class="part-pilih-paket">
        <h2 class="judul-dashboard">Pilih Paket Ujian</h2>

        <form action="" method="POST" class="wrap-card2">

                <div class="card2">
                    <div class="isi-card2">
                        <h4>Paket A</h4>
                        <p>🎧 Listening Comprehension</p>
                        <p>📖 Reading Comprehension</p>
                        <button type="submit" name="Pilih-Paket-A" class="btn-pilih">Pilih Paket</button>
                    </div>
                </div>

                <div class="card2">
                    <div class="isi-card2">
                        <h4>Paket B</h4>
                        <p>🎧 Listening Comprehension</p>
                        <p>📖 Reading Comprehension</p>
                        <button type="submit" name="Pilih-Paket-B" class="btn-pilih">Pilih Paket</button>
                    </div>
                </div>

        </form>
    </div>

<?php include "layout/partials/footer.php"; ?>

</body>
</html>
