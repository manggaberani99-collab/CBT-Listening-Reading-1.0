<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "service/database.php";

// Cek apakah user sudah login
if (!isset($_SESSION['username']) || !isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

// Variabel untuk menampung pesan
$pesan_sukses = "";
$pesan_error = "";

// ===== PROSES PENYIMPANAN JAWABAN =====
if (isset($_POST["tmbl_kirim"])) {
    
    // Mulai proses penyimpanan
    $username = $_SESSION['username'];
    $email = $_SESSION['email'];
    $jawaban_array = $_POST['jawaban']; // Ambil semua jawaban dari form
    
    // Variabel untuk mengecek apakah ada error
    $ada_error = false;
    
    // Mulai transaksi database (agar semua data tersimpan atau tidak sama sekali)
    mysqli_begin_transaction($db);
    
    try {
        // Loop untuk setiap jawaban yang diisi user
        foreach ($jawaban_array as $id_butir => $nilai_jawaban) {
            
            // Bersihkan data dari karakter berbahaya (keamanan)
            $id_butir_bersih = mysqli_real_escape_string($db, $id_butir);
            $nilai_jawaban_bersih = mysqli_real_escape_string($db, $nilai_jawaban);
            
            // Query untuk menyimpan jawaban ke database
            $sql_simpan = "INSERT INTO jawaban_angket (username, email, id_butir_angket, jawaban) 
                          VALUES ('$username', '$email', '$id_butir_bersih', '$nilai_jawaban_bersih')";
            
            // Jalankan query
            $hasil = mysqli_query($db, $sql_simpan);
            
            // Cek apakah berhasil
            if (!$hasil) {
                $ada_error = true;
                throw new Exception("Gagal menyimpan jawaban");
            }
        }
        
        // Jika semua berhasil, commit (simpan permanen)
        if (!$ada_error) {
            mysqli_commit($db);
            $pesan_sukses = "Terima kasih! Jawaban Anda berhasil disimpan.";
            
            // Redirect ke halaman hasil setelah 2 detik
            header("refresh:2;url=dashboard-selesai.php");
        }
        
    } catch (Exception $e) {
        // Jika ada error, rollback (batalkan semua)
        mysqli_rollback($db);
        $pesan_error = "Maaf, terjadi kesalahan: " . $e->getMessage();
    }
}

// ===== AMBIL DATA BUTIR ANGKET DARI DATABASE =====
$sql = "SELECT * FROM butir_angket ORDER BY id";
$result = mysqli_query($db, $sql);

// Array keterangan skala
$skala_label = array(
    1 => "Sangat Tidak Setuju",
    2 => "Tidak Setuju", 
    3 => "Setuju",
    4 => "Sangat Setuju"
);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Angket Evaluasi CBT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }
        
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            max-width: 900px;
        }
        
        .header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .question-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-left: 4px solid #0d6efd;
            margin-bottom: 20px;
        }
        
        /* STYLING RADIO BUTTON LEBIH BESAR */
        .form-check-input {
            width: 1.5em;
            height: 1.5em;
            margin-top: 0.1em;
            cursor: pointer;
        }
        
        .form-check-label {
            font-size: 1rem;
            cursor: pointer;
            padding-left: 0.5rem;
        }
        
        .form-check {
            margin-bottom: 10px;
            padding: 8px;
            border-radius: 5px;
            transition: background-color 0.2s;
        }
        
        .form-check:hover {
            background-color: #e9ecef;
        }
        
        /* Untuk skala 1-4, tampilkan vertikal */
        .scale-options {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .scale-options .form-check {
            flex: 1;
        }
        
        /* RESPONSIVE UNTUK MOBILE */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .container {
                padding: 15px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .header p {
                font-size: 0.9rem;
            }
            
            .question-box {
                padding: 12px;
            }
            
            .question-box p {
                font-size: 0.95rem;
            }
            
            .form-check-input {
                width: 1.8em;
                height: 1.8em;
            }
            
            .form-check-label {
                font-size: 1.05rem;
            }
            
            .form-check {
                padding: 12px;
            }
            
            textarea.form-control {
                font-size: 1rem;
            }
        }
        
        /* UNTUK TABLET */
        @media (min-width: 769px) and (max-width: 1024px) {
            .container {
                padding: 25px;
            }
            
            .form-check-input {
                width: 1.6em;
                height: 1.6em;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        
        <!-- Pesan Sukses atau Error -->
        <?php if ($pesan_sukses != "") { ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Berhasil!</strong> <?php echo $pesan_sukses; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>
        
        <?php if ($pesan_error != "") { ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo $pesan_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>
        
        <!-- Header -->
        <div class="header text-center">
            <h1>ANGKET EVALUASI EFEKTIVITAS CBT</h1>
            <p class="mb-0">LISTENING DAN READING</p>
        </div>
        
        <!-- Petunjuk -->
        <div class="alert alert-info">
            <h5>Petunjuk Pengisian:</h5>
            <p>Mohon berikan penilaian Anda dengan jujur berdasarkan pengalaman menggunakan sistem CBT ini.</p>
            <p><strong>Skala penilaian:</strong></p>
            <ul class="mb-0">
                <li>1 = Sangat Tidak Setuju</li>
                <li>2 = Tidak Setuju</li>
                <li>3 = Setuju</li>
                <li>4 = Sangat Setuju</li>
            </ul>
        </div>

        <!-- Form Angket -->
        <form action="angket.php" method="POST" id="formAngket">
            
            <?php
            $no = 1;
            // Loop untuk menampilkan setiap pertanyaan
            while ($row = mysqli_fetch_assoc($result)) {
                $id_butir = $row['id'];
                $kode_butir = $row['kode_butir'];
                $pernyataan = $row['pernyataan'];
            ?>
                
                <div class="question-box">
                    <p class="fw-bold mb-3"><?php echo $no; ?>. <?php echo $pernyataan; ?></p>

                    <?php 
                    // Cek jenis pertanyaan berdasarkan kode_butir
                    
                    // Pertanyaan terbuka (essay)
                    if (strpos($kode_butir, 'O-') === 0) { 
                    ?>
                        <textarea 
                            name="jawaban[<?php echo $id_butir; ?>]" 
                            class="form-control" 
                            rows="3" 
                            placeholder="Tuliskan jawaban Anda di sini..."
                            required></textarea>
                    
                    <?php 
                    // Pertanyaan demografis 50 (Pengalaman CBT)
                    } elseif ($kode_butir == 'DEMO-01') { 
                    ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" 
                                   name="jawaban[<?php echo $id_butir; ?>]" 
                                   id="demo1_ya" value="Ya" required>
                            <label class="form-check-label" for="demo1_ya">
                                Ya
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" 
                                   name="jawaban[<?php echo $id_butir; ?>]" 
                                   id="demo1_tidak" value="Tidak" required>
                            <label class="form-check-label" for="demo1_tidak">
                                Tidak
                            </label>
                        </div>
                    
                    <?php 
                    // Pertanyaan demografis 51 (Perangkat)
                    } elseif ($kode_butir == 'DEMO-02') { 
                    ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" 
                                   name="jawaban[<?php echo $id_butir; ?>]" 
                                   id="demo2_komputer" value="Komputer/Laptop" required>
                            <label class="form-check-label" for="demo2_komputer">
                                Komputer/Laptop
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" 
                                   name="jawaban[<?php echo $id_butir; ?>]" 
                                   id="demo2_tablet" value="Tablet" required>
                            <label class="form-check-label" for="demo2_tablet">
                                Tablet
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" 
                                   name="jawaban[<?php echo $id_butir; ?>]" 
                                   id="demo2_smartphone" value="Smartphone" required>
                            <label class="form-check-label" for="demo2_smartphone">
                                Smartphone
                            </label>
                        </div>
                    
                    <?php 
                    // Pertanyaan skala 1-4 (default)
                    } else { 
                    ?>
                        <div class="scale-options">
                            <?php for ($i = 1; $i <= 4; $i++) { ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" 
                                           name="jawaban[<?php echo $id_butir; ?>]" 
                                           id="q<?php echo $id_butir; ?>_<?php echo $i; ?>" 
                                           value="<?php echo $i; ?>" required>
                                    <label class="form-check-label" for="q<?php echo $id_butir; ?>_<?php echo $i; ?>">
                                        <?php echo $i; ?> - <?php echo $skala_label[$i]; ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    
                </div>

            <?php
                $no++;
            }
            ?>

            <!-- Tombol Kirim -->
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-primary btn-lg" name="tmbl_kirim">
                    Kirim Jawaban
                </button>
            </div>

        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script konfirmasi sebelum submit -->
    <script>
        document.getElementById('formAngket').addEventListener('submit', function(e) {
            if (!confirm('Apakah Anda yakin ingin mengirim jawaban? Pastikan semua pertanyaan sudah diisi.')) {
                e.preventDefault();
            }
        });
    </script>
</body>

</html>