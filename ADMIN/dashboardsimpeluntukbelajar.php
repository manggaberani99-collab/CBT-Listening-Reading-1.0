<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Sederhana</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f2fbfd;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background-color: #00a9d3;
            color: white;
            padding: 20px;
        }

        .menu {
            padding: 0;
            margin: 0;
        }

        .menu-item {
            list-style: none;
            padding: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            border-radius: 5px;
        }

        .menu-item:hover,
        .menu-item.active {
            background-color: #008fb3;
        }

        /* Main Content */
        .main-wrapper {
            flex: 1;
            padding: 30px;
            background-color: #ffffff;
        }

        h2 {
            margin-top: 0;
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- Sidebar -->
        <div class="sidebar">
            <h3>Menu</h3>
            <ul class="menu">
                <li class="menu-item active" onclick="loadContent('users', this)">
                    Manajemen Users
                </li>
                <li class="menu-item" onclick="loadContent('soal', this)">
                    Manajemen Butir Soal
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-wrapper" id="content">
            <h2>Manajemen Users</h2>
            <p>Halaman untuk mengelola data pengguna.</p>
        </div>

    </div>

    <script>
        function loadContent(page, element) {
            // Hapus class active dari semua menu
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('active');
            });

            // Tambahkan class active ke menu yang diklik
            element.classList.add('active');

            const content = document.getElementById('content');

            if (page === 'users') {
                content.innerHTML = `
                    <h2>Manajemen Users</h2>
                    <p>Halaman untuk menambah, mengubah, dan menghapus user.</p>
                `;
            } else if (page === 'soal') {
                content.innerHTML = `
                    <h2>Manajemen Butir Soal</h2>
                    <p>Halaman untuk mengelola bank soal listening dan reading.</p>
                `;
            }
        }
    </script>

</body>
</html>
