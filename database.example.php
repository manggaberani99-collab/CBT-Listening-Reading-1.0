<?php
// =============================================
// LireCat CBT - Database Configuration Template
// =============================================
// INSTRUCTIONS:
// 1. Copy this file: cp database.example.php database.php
// 2. Fill in your actual database credentials in database.php
// 3. NEVER commit database.php to GitHub (it is in .gitignore)
// =============================================

$servername    = "localhost";
$username      = "your_db_username";       // ganti dengan username DB Anda
$password      = "your_db_password";       // ganti dengan password DB Anda
$database_name = "lirecat_db";             // ganti dengan nama database Anda

// Create connection
$db = mysqli_connect($servername, $username, $password, $database_name);

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Set timezone ke WIB (Waktu Indonesia Barat)
$db->query("SET time_zone = '+07:00'");
