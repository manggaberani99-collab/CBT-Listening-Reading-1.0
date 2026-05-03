<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "service/database.php";
$login_message = "";

if (isset($_POST["tombol_login"])) {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if ($username === "" || $password === "") {
        $login_message = "⚠️ Username / email dan password wajib diisi.";
    } else {
        // Login bisa pakai username ATAU email
        $stmt = $db->prepare("
            SELECT * FROM users 
            WHERE username = ? OR email = ?
            LIMIT 1
        ");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $data = $result->fetch_assoc();

            if (password_verify($password, $data['password'])) {
                
                // CEK STATUS AKUN - JIKA DISABLED MAKA REJECT
                if (isset($data['status']) && $data['status'] === 'disabled') {
                    $login_message = "🚫 Akun Anda telah dinonaktifkan karena terdeteksi kecurangan pada ujian sebelumnya. Hubungi administrator untuk bantuan lebih lanjut.";
                } else {
                    $_SESSION['id'] = $data['id'];
                    $_SESSION['username'] = $data['username'];
                    $_SESSION['email'] = $data['email'];

                    // Redirect berdasarkan paket
                    if ($data['paket'] === 'A') {
                        header("Location: dashboard-PAKET-A.php");
                        exit;
                    } elseif ($data['paket'] === 'B') {
                        header("Location: dashboard-PAKET-B.php");
                        exit;
                    } else {
                        header("Location: dashboard-pilih-paket.php");
                        exit;
                    }
                }
            } else {
                $login_message = "❌ Password salah.";
            }
        } else {
            $login_message = "❌ Username atau email tidak ditemukan.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    <link rel="stylesheet" href="style/index.css">
</head>

<body>
    <!-- header -->
    <?php include "layout/partials/header.html"; ?>


    <div class="container">

        <div class="box-tampilan">

            <div class="left-card">
                <h1 class="main-title">Computer Based Test (CBT)</h1>
                <p class="description">
                    Selamat datang di aplikasi Computer Based Test Listening & Reading.
                    Silakan login untuk melanjutkan ke ujian Anda.
                </p>

                <h3 class="features-title">Keunggulan Platform:</h3>
                <ul class="feature-list">
                    <li class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>Ujian online yang terstruktur dan sistematis</span>
                    </li>
                    <li class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>Hasil ujian langsung tersedia setelah selesai</span>
                    </li>
                    <li class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>Antarmuka yang mudah digunakan dan responsif</span>
                    </li>
                    <li class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>Monitoring waktu ujian secara real-time</span>
                    </li>
                    <li class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>Keamanan data dan hasil ujian terjamin</span>
                    </li>
                </ul>
            </div>


            <div class="right-card">
                <h2 class="carousel-title">Tim Pengembang CBT</h2>

                <div class="carousel-container">
                    <div class="carousel-track" id="creatorCarousel">
                        <!-- Creator Slide -->
                        <div class="carousel-slide">
                            <div class="slide-content">
                                <div class="profile-image-container">
                                    <img src="Aset/Image/andi.jpg"
                                        alt="Andi Abdurrahman Manggaberani" class="profile-image">
                                    <div class="profile-badge">Creator</div>
                                </div>
                                <h3 class="profile-name">Andi Abdurrahman Manggaberani</h3>
                                <ul class="profile-details">
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path
                                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        <span>Mahasiswa S3 Penelitian dan Evaluasi Pendidikan (PEP)</span>
                                    </li>
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path d="M12 14l9-5-9-5-9 5 9 5z" />
                                            <path
                                                d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                        </svg>
                                        <span>Sekolah Pascasarjana Universitas Negeri Yogyakarta</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Promotor Slide -->
                        <div class="carousel-slide">
                            <div class="slide-content">
                                <div class="profile-image-container">
                                    <img src="Aset/Image/Prof Samsul.jpeg"
                                        alt="Prof. Dr. Samsul Hadi" class="profile-image">
                                    <div class="profile-badge">Promotor</div>
                                </div>
                                <h3 class="profile-name">Prof. Dr. Samsul Hadi, M.Pd., M.T.</h3>
                                <ul class="profile-details">
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Dosen Pendidikan Teknik Elektro UNY</span>
                                    </li>
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Keahlian: Statistika Pendidikan & Teknik</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Ko-Promotor Slide -->
                        <div class="carousel-slide">
                            <div class="slide-content">
                                <div class="profile-image-container">
                                    <img src="Aset/Image/Prof Nur.jpeg"
                                        alt="Prof. Nur Hidayanto" class="profile-image">
                                    <div class="profile-badge">Ko-Promotor</div>
                                </div>
                                <h3 class="profile-name">Prof. Nur Hidayanto Pancoro Setyo Putro, Ph.D.</h3>
                                <ul class="profile-details">
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Dosen Pendidikan Bahasa Inggris UNY</span>
                                    </li>
                                    <li class="profile-detail">
                                        <svg class="detail-icon" viewBox="0 0 24 24">
                                            <path
                                                d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        <span>Wakil Rektor Bidang Akademik UNY</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <button class="carousel-btn prev-btn" onclick="prevSlide()">‹</button>
                    <button class="carousel-btn next-btn" onclick="nextSlide()">›</button>
                </div>

                <!-- Dots Indicator -->
                <div class="dots-container">
                    <button class="dot active" onclick="goToSlide(0)"></button>
                    <button class="dot" onclick="goToSlide(1)"></button>
                    <button class="dot" onclick="goToSlide(2)"></button>
                </div>
            </div>
        </div>

        <!-- Box Login -->
        <div class="box-login">
            <div class="login-header">
                <h2>Login Akun</h2>
                <p>Masukkan kredensial Anda untuk mengakses sistem</p>
            </div>

            <!-- Warning Message -->

            <div class="message-container">
                <i><?= $login_message ?></i>
            </div>

            <!-- Form -->
            <form action="index.php" method="POST">
                <div class="input-group">
                    <label class="judulinput">Username / Email</label>
                    <input
                        type="text"
                        placeholder="Masukkan username atau email.."
                        name="username"
                        required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input id="password" type="password" name="password" placeholder="Minimal 6 karakter"
                            required>

                        <button type="button" onclick="togglePassword()" class="btn-eye">
                            <img src="Aset/component/eye-svgrepo-com.svg" id="eye">
                            <img src="Aset/component/eye-off-svgrepo-com.svg" id="hidden" style="display: none;">
                        </button>
                    </div>
                </div>

                <button type="submit" name="tombol_login" class="tombol_login">Login</button>
            </form>

            <div class="notif-belumpunyaakun">
                <p>Belum memiliki akun? <a href="register.php">Daftar di sini</a></p>
            </div>
        </div>
    </div>


    <!-- footer -->
    <?php include "layout/partials/footer.php"; ?>

    <script>
        // Carousel functionality
        let currentSlide = 0;
        const track = document.getElementById('creatorCarousel');
        const slides = document.querySelectorAll('.carousel-slide');
        const dots = document.querySelectorAll('.dot');

        function updateCarousel() {
            // Move track to show current slide
            track.style.transform = `translateX(-${currentSlide * 100}%)`;

            // Update dots
            dots.forEach((dot, index) => {
                if (index === currentSlide) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        }

        function nextSlide() {
            currentSlide = (currentSlide + 1) % slides.length;
            updateCarousel();
        }

        function prevSlide() {
            currentSlide = (currentSlide - 1 + slides.length) % slides.length;
            updateCarousel();
        }

        function goToSlide(index) {
            currentSlide = index;
            updateCarousel();
        }

        // Auto-rotate carousel every 5 seconds
        let carouselInterval = setInterval(nextSlide, 5000);

        // Pause auto-rotate on hover
        const carouselContainer = document.querySelector('.carousel-container');
        carouselContainer.addEventListener('mouseenter', () => {
            clearInterval(carouselInterval);
        });

        carouselContainer.addEventListener('mouseleave', () => {
            carouselInterval = setInterval(nextSlide, 5000);
        });

        // Touch/swipe support for mobile
        let touchStartX = 0;
        let touchEndX = 0;

        track.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].clientX;
        });

        track.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].clientX;
            handleSwipe();
        });

        function handleSwipe() {
            const swipeThreshold = 50;
            if (touchStartX - touchEndX > swipeThreshold) {
                nextSlide(); // Swipe left
            } else if (touchEndX - touchStartX > swipeThreshold) {
                prevSlide(); // Swipe right
            }
        }


        function togglePassword() {
            const password = document.getElementById("password");
            const eye = document.getElementById("eye");
            const hidden = document.getElementById("hidden");

            if (password.type === "password") {
                password.type = "text";
                eye.style.display = "none";
                hidden.style.display = "block";
            } else {
                password.type = "password";
                eye.style.display = "block";
                hidden.style.display = "none";
            }
        }
    </script>

</body>

</html>