<div align="center">

# 🎧📖 LireCat CBT Platform

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-22c55e?style=flat-square)
![Platform](https://img.shields.io/badge/Platform-Web%20Based-2E75B6?style=flat-square)

**Computer-Based Test (CBT) platform for measuring English Listening and Reading competencies of Senior High School students in Yogyakarta, Indonesia.**

[🌐 Live Demo](https://www.lirecat.com) &nbsp;·&nbsp; [📄 Research Article](#-citation) &nbsp;·&nbsp; [🐛 Report Bug](../../issues) &nbsp;·&nbsp; [💡 Request Feature](../../issues)

</div>

---

## 📌 About

**LireCat** (*Listening and Reading Computer-Based Test*) is an open-source web-based assessment platform developed as part of a doctoral research project at the **Doctoral Program in Educational Research and Evaluation (PEP), Universitas Negeri Yogyakarta**.

The platform was built using the **4D development model** (Define, Design, Develop, Disseminate) to address the lack of standardized, locally-developed CBT instruments for evaluating English receptive competencies at the SMA level in Indonesia.

### 📊 Research Summary

| | |
|---|---|
| **Development Model** | 4D Model (Thiagarajan et al., 1974) |
| **Target Users** | SMA Students, Yogyakarta |
| **Test Packages** | Package A & Package B (parallel forms) |
| **Listening Items** | 4 parts · **50 items/package** (multiple choice) |
| **Reading Items** | 5 parts · **45 items/package** (multiple choice) |
| **Total Respondents** | **1,016 students** (Pkg A: 528 · Pkg B: 488) |
| **Embedded Instrument** | Likert-scale usability questionnaire |

---

## ✨ Features

### 👩‍🎓 Student Side
- Secure registration & login system
- Package selection dashboard (Package A / Package B)
- **Listening test** — 4 parts with integrated audio player (MP3, auto-advance)
- **Reading test** — 5 parts with passage-based comprehension items
- Real-time countdown timer per session
- Auto-submit & instant score display on completion
- Embedded post-test Likert questionnaire

### 👩‍🏫 Teacher Dashboard (`/GURU/`)
- View and monitor student answer recaps
- Individual student response detail viewer
- Audio playback log monitoring
- Manage listening & reading items

### 🔧 Admin Dashboard (`/ADMIN/`)
- Full CRUD for listening & reading items
- Questionnaire item management
- User management
- **Cheating detection module**
- Questionnaire response analysis
- Complete answer recap with export
- Test instruction management

---

## 🗂️ Project Structure

```
lirecat-cbt/
│
├── index.php                      # Landing page & student login
├── register.php                   # Student registration
├── logout.php
├── dashboard-pilih-paket.php      # Package selection
├── dashboard-PAKET-A.php          # Package A dashboard
├── dashboard-PAKET-B.php          # Package B dashboard
├── dashboard-selesai.php          # Test completion page
├── angket.php                     # Post-test Likert questionnaire
│
├── pages/
│   ├── Paket_A/
│   │   ├── Listening_AP1.php ~ Listening_AP4.php   # 4 listening parts
│   │   ├── Reading_AP1.php ~ Reading_AP5.php        # 5 reading parts
│   │   └── includes/                                # Scoring & save logic
│   └── Paket_B/
│       ├── Listening_BP1.php ~ Listening_BP4.php
│       ├── Reading_BP1.php ~ Reading_BP5.php
│       └── includes/
│
├── ADMIN/
│   ├── login-Admin.php
│   ├── app.php
│   └── components/                # All admin feature modules
│
├── GURU/
│   ├── login-guru.php
│   ├── appguru.php
│   └── components/                # Teacher feature modules
│
├── service/
│   ├── database.example.php       # ⚠️ DB config template
│   ├── audio_handler.php          # Audio playback API
│   ├── cheating_handler.php       # Anti-cheating logic
│   └── check_completion.php
│
├── style/                         # CSS stylesheets per page
├── layout/                        # Shared partials & reading passages
└── Aset/                          # Audio files, images, SVG icons
```

---

## 🚀 Installation

### Prerequisites
- PHP >= 7.4
- MySQL >= 5.7
- Apache web server (XAMPP / LAMP / WAMP for local)

### Steps

**1. Clone the repository**
```bash
git clone https://github.com/[YOUR-USERNAME]/lirecat-cbt.git
cd lirecat-cbt
```

**2. Place in your web server root**
```bash
# XAMPP example
cp -r lirecat-cbt/ C:/xampp/htdocs/lirecat
```

**3. Create the database and import schema**
```bash
mysql -u root -p lirecat_db < database/lirecat_structure.sql
```

**4. Configure database connection**
```bash
cp service/database.example.php service/database.php
```

Edit `service/database.php` with your credentials:
```php
<?php
$servername    = "localhost";
$username      = "your_db_username";
$password      = "your_db_password";
$database_name = "lirecat_db";

$db = mysqli_connect($servername, $username, $password, $database_name);
if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}
$db->query("SET time_zone = '+07:00'");
?>
```

**5. Place audio files**

Upload your MP3 audio files into `Aset/Audio/` following the naming convention:
```
Aset/Audio/PaketA_Part1_[title].mp3
Aset/Audio/PaketA_Part2_[title].mp3
...
Aset/Audio/PaketB_Part1_[title].mp3
```

**6. Access the platform**
```
Student Login : http://localhost/lirecat/
Teacher Login : http://localhost/lirecat/GURU/login-guru.php
Admin Login   : http://localhost/lirecat/ADMIN/login-Admin.php
```

---

## 🔒 Security Checklist Before Uploading to GitHub

> ⚠️ **Critical — verify these before your first `git push`:**

- [ ] `service/database.php` is listed in `.gitignore` and **NOT committed**
- [ ] Use `service/database.example.php` (with dummy values) instead
- [ ] `.DS_Store` files are excluded (macOS artifacts)
- [ ] Audio MP3 files with actual test content are excluded (exam integrity)
- [ ] No real student response data is included

### Recommended `.gitignore`
```gitignore
# Database credentials — NEVER commit this
service/database.php

# macOS system files
.DS_Store
**/.DS_Store

# Audio test content (exam integrity + large file size)
Aset/Audio/

# Student data exports
*.csv
*.xlsx
```

---

## 🖼️ Screenshots

> _Replace with actual screenshots after deployment._

| Student Login | Package Selection | Listening Test |
|:---:|:---:|:---:|
| _(add screenshot)_ | _(add screenshot)_ | _(add screenshot)_ |

| Reading Test | Post-Test Questionnaire | Admin Dashboard |
|:---:|:---:|:---:|
| _(add screenshot)_ | _(add screenshot)_ | _(add screenshot)_ |

---

## 👥 Development Team

| Role | Name | Affiliation |
|------|------|-------------|
| **Creator / Developer** | Andi Abdurrahman Manggaberani | Doctoral Student, PEP – Universitas Negeri Yogyakarta |
| **Promotor** | Prof. Dr. Samsul Hadi, M.Pd., M.T. | Electrical Engineering Education, UNY |
| **Co-Promotor** | Prof. Nur Hidayanto Pancoro Setyo Putro, Ph.D. | English Language Education / Vice Rector Academic, UNY |

---

## 📄 Citation

If you use LireCat in your research or teaching, please cite:

```bibtex
@article{manggaberani2025lirecat,
  title     = {Development and Validation of LireCat: A Computer-Based Test Platform
               for Measuring Listening and Reading Competencies of Senior High School
               Students in Yogyakarta},
  author    = {Manggaberani, Andi Abdurrahman and Hadi, Samsul and
               Putro, Nur Hidayanto Pancoro Setyo},
  journal   = {Research and Development in Education (RaDEn)},
  year      = {2025},
  publisher = {Universitas Muhammadiyah Malang},
  url       = {https://ejournal.umm.ac.id/index.php/raden}
}
```

---

## 📜 License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

You are free to use, modify, and distribute this platform for educational and research purposes **with proper attribution**.

---

## 🤝 Contributing

Contributions, issues, and feature requests are welcome!
Feel free to open an [issue](../../issues) or submit a pull request.

---

<div align="center">

Made with ❤️ for Indonesian Education &nbsp;·&nbsp; © 2026 Andi Abdurrahman Manggaberani &nbsp;·&nbsp; Universitas Negeri Yogyakarta

</div>
