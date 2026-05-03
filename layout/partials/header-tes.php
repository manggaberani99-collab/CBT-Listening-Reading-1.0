<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

<style>
header {
    background: linear-gradient(90deg, #0059ff, #0099ff);
    color: white;
    padding: 20px 0;
    font-family: Arial, sans-serif;
    position: sticky;
    top: 0;
    z-index: 10000;
}

.header-content {
    margin: auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

a {
    color: white;
    text-decoration: none;
}

/* ===== Dropdown Style ===== */
.dropdown {
    position: relative;
}

.dropbtn {
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: white;
    transition: transform 0.2s;
}

.dropbtn:hover {
    transform: scale(1.1);
}

/* Menu konten */
.dropdown-content {
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    overflow: hidden;
    min-width: 220px;
    opacity: 0;
    transform: translateY(-10px);
    pointer-events: none;
    transition: opacity 0.25s ease, transform 0.25s ease;
}

/* Ketika aktif */
.dropdown-content.show {
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
}

/* Isi menu */
.dropdown-content a {
    display: block;
    padding: 12px 18px;
    text-decoration: none;
    color: #333;
    font-size: 0.95rem;
    transition: background 0.2s;
}

.dropdown-content a:hover {
    background-color: #d9534f;
    color: white;
}

/* Responsif di layar kecil */
@media (max-width: 768px) {
    .header-content h1 {
        font-size: 18px;
    }
}
</style>

</head>
<body>
    
    <header>
        <div class="header-content">
            <h1>CBT Listening & Reading</h1>

            <div class="dropdown">
                <button class="dropbtn" onclick="toggleDropdown()">☰</button>
                <div class="dropdown-content" id="myDropdown">
                    <!-- Path relatif dari file yang include header ini -->
                    <a href="../../logout.php">Logout</a>
                </div>  
            </div>  
        </div>
    </header>

<script src="../../Aset/js/test-common.js"></script>

<script>
// Toggle tampil/sembunyi dropdown
function toggleDropdown() {
    document.getElementById("myDropdown").classList.toggle("show");
}

// Tutup dropdown saat klik di luar
window.onclick = function(event) {
    if (!event.target.matches('.dropbtn')) {
        const dropdowns = document.getElementsByClassName("dropdown-content");
        for (let i = 0; i < dropdowns.length; i++) {
            const openDropdown = dropdowns[i];
            if (openDropdown.classList.contains('show')) {
                openDropdown.classList.remove('show');
            }
        }
    }
}
</script>

</body>
</html>