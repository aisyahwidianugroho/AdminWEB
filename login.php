<?php
include 'koneksi.php';
session_start();

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    $data = mysqli_fetch_assoc($query);

    if ($data) {
        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['nama'] = $data['nama'];
        $_SESSION['role'] = $data['role'];
        header('Location: dashboard.php');
    } else {
        echo "<script>alert('Username atau password salah!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login - The Surabaya iNews</title>
<link rel="stylesheet" href="login.css">
</head>
<body>
  <div class="login-container">
    <h2>The Surabaya <span style="color:#111;">i</span>News</h2>
    <p>Portal Berita Terpercaya Surabaya</p>
    
    <form method="POST">
        <input type="text" name="username" placeholder="Masukkan Username" required>
        <input type="password" name="password" placeholder="Masukkan Password" required>
        <button type="submit" name="login">Masuk</button>
    </form>

    <div class="footer-text">
        © 2025 The Surabaya iNews<br>
        <a href="#">Kembali ke Beranda</a>
    </div>
  </div>
</body>
</html>
