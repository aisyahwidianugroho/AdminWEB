<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard - iNews CMS</title>
<link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="sidebar">
    <h2>iNews CMS</h2>
    <p><b><?= ucfirst($role); ?></b></p>

    <a href="dashboard.php" class="<?= (!isset($_GET['menu']) || $_GET['menu']=='home') ? 'active' : ''; ?>">🏠 Dashboard</a>

    <?php if ($role == 'jurnalis'): ?>
        <a href="?menu=tulis" class="<?= ($_GET['menu']=='tulis') ? 'active' : ''; ?>">✏️ Tulis Berita</a>
    <?php endif; ?>

    <?php if ($role == 'editor'): ?>
        <a href="?menu=review" class="<?= ($_GET['menu']=='review') ? 'active' : ''; ?>">📰 Review Berita</a>
    <?php endif; ?>

    <?php if ($role == 'admin'): ?>
        <a href="?menu=upload" class="<?= ($_GET['menu']=='upload') ? 'active' : ''; ?>">📢 Upload Berita</a>
        <a href="?menu=user" class="<?= ($_GET['menu']=='user') ? 'active' : ''; ?>">👤 Kelola User</a>
    <?php endif; ?>

    <a href="logout.php">🚪 Logout</a>
</div>



<div class="content">
    <div class="header">
        <h1>Halo, <span><?= $nama; ?></span></h1>
        <p>Role kamu: <b><?= ucfirst($role); ?></b></p>
    </div>

    <div class="card">
    <?php
    // Tentukan menu
    $menu = isset($_GET['menu']) ? $_GET['menu'] : 'home';

    // ---------------------- DASHBOARD KOSONG ----------------------
    if ($menu == 'home') {
        echo "<h3>Selamat datang di Dashboard iNews!</h3>
              <p>Silakan pilih menu di sidebar untuk mulai bekerja.</p>";
    }

    // ---------------------- JURNALIS ----------------------
    if ($role == 'jurnalis' && $menu == 'tulis') {
        ?>
        <h3>Tulis Berita Baru</h3>
        <form method="POST">
            <input type="text" name="judul" placeholder="Judul Berita" required><br><br>
            <textarea name="isi" rows="8" cols="70" placeholder="Tulis isi berita..." required></textarea><br><br>
            <button type="submit" name="kirim">Kirim ke Editor</button>
        </form>
        <?php
        if (isset($_POST['kirim'])) {
            $judul = $_POST['judul'];
            $isi = $_POST['isi'];
            $id_user = $_SESSION['id_user'];
            mysqli_query($koneksi, "INSERT INTO berita (judul, isi, penulis_id, status) VALUES ('$judul','$isi','$id_user','dikirim_ke_editor')");
            echo "<script>alert('Berita berhasil dikirim ke editor!');window.location='dashboard.php';</script>";
        }
    }

    // ---------------------- EDITOR ----------------------
// ---------------------- EDITOR ----------------------
if ($role == 'editor' && $menu == 'review') {

    echo "<h3>Daftar Berita dari Jurnalis</h3>";

    // ✅ Simpan hasil edit berita
    if (isset($_POST['update'])) {
        $id = $_POST['id'];
        $judul = $_POST['judul'];
        $isi = $_POST['isi'];
        mysqli_query($koneksi, "UPDATE berita SET judul='$judul', isi='$isi', status='diedit_editor' WHERE id_berita='$id'");
        echo "<div class='alert success'>Berita berhasil diperbarui!</div>";
    }

    // ✅ Kirim berita ke admin
    if (isset($_GET['id']) && !isset($_GET['edit'])) {
        $id = $_GET['id'];
        mysqli_query($koneksi, "UPDATE berita SET status='siap_upload' WHERE id_berita='$id'");
        echo "<div class='alert info'>Berita berhasil dikirim ke Admin!</div>";
    }

    // ✅ Ambil semua berita dari jurnalis
    $q = mysqli_query($koneksi, "SELECT b.*, u.nama 
                                 FROM berita b 
                                 JOIN users u ON b.penulis_id = u.id_user 
                                 WHERE b.status = 'dikirim_ke_editor' 
                                 ORDER BY b.id_berita DESC");

    echo "<table class='table'>
            <tr>
                <th style='width:35%'>Judul</th>
                <th style='width:25%'>Penulis</th>
                <th style='width:25%'>Status</th>
                <th style='width:15%'>Aksi</th>
            </tr>";

    while ($r = mysqli_fetch_assoc($q)) {
        echo "<tr>
                <td>{$r['judul']}</td>
                <td>{$r['nama']}</td>
                <td><span class='status yellow'>{$r['status']}</span></td>
                <td>
                    <a class='btn btn-warning' href='?menu=review&edit={$r['id_berita']}'>✏️ Edit</a>
                    <a class='btn btn-primary' href='?menu=review&id={$r['id_berita']}'>✔️ Kirim ke Admin</a>
                </td>
              </tr>";
    }
    echo "</table>";

    // ✅ Tampilkan form edit di bawah tabel (kalau klik Edit)
    if (isset($_GET['edit'])) {
        $id = $_GET['edit'];
        $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM berita WHERE id_berita='$id'"));
        ?>
        <hr>
        <div class="edit-container">
            <h3>Edit Berita: <?= htmlspecialchars($data['judul']); ?></h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $data['id_berita']; ?>">
                <label>Judul Berita</label><br>
                <input type="text" name="judul" value="<?= htmlspecialchars($data['judul']); ?>" class="input-field"><br><br>

                <label>Isi Berita</label><br>
                <textarea name="isi" rows="8" class="textarea-field"><?= htmlspecialchars($data['isi']); ?></textarea><br><br>

                <button type="submit" name="update" class="btn btn-success">💾 Simpan Perubahan</button>
            </form>
        </div>
        <?php
    }
}


    // ---------------------- ADMIN ----------------------
    if ($role == 'admin' && $menu == 'upload') {
        echo "<h3>Berita Siap Diupload</h3>";
        $q = mysqli_query($koneksi, "SELECT b.*, u.nama FROM berita b JOIN users u ON b.penulis_id=u.id_user WHERE b.status='siap_upload'");
        echo "<table class='table'><tr><th>Judul</th><th>Penulis</th><th>Aksi</th></tr>";
        while ($r = mysqli_fetch_assoc($q)) {
            echo "<tr>
                    <td>{$r['judul']}</td>
                    <td>{$r['nama']}</td>
                    <td><a class='btn btn-primary' href='?menu=upload&id={$r['id_berita']}'>🚀 Publikasikan</a></td>
                  </tr>";
        }
        echo "</table>";

        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            mysqli_query($koneksi, "UPDATE berita SET status='dipublikasikan' WHERE id_berita='$id'");
            echo "<script>alert('Berita berhasil dipublikasikan!');window.location='dashboard.php?menu=upload';</script>";
        }
    }
    ?>
    </div>
</div>
</body>
</html>
