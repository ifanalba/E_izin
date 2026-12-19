<?php
session_start();
require 'config.php';

$username = $_POST['username'];
$password = $_POST['password'];
    
// Query untuk memeriksa kredensial pengguna
$query = "SELECT * FROM users WHERE username = '$username'";
$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) == 1) {
    $user = mysqli_fetch_assoc($result); 

    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        if ($user['role'] == 'keamanan') {
            header("Location: keamanan/dashboard.php");
        } else if ($user['role'] == 'pengurus') {
            header("Location: pengurus/dashboard.php");
        } else if ($user['role'] == 'santri') {
            header("Location: santri/dashboard.php");
        } else {
            header("Location: login.php");
        }
        exit();
    } else {
        
        header("Location: index.html?error=wrongpassword");
        exit();
    }
} else {
    header("Location: index.html?error=notfound");
    exit();
}
?>