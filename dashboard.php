<?php
session_start();
include 'koneksi.php';

// 🔒 Cek login
if (!isset($_SESSION['role']) || !isset($_SESSION['nama'])) {
    header("Location: login.php");
    exit;
}

$role = htmlspecialchars($_SESSION['role']);
$nama = htmlspecialchars($_SESSION['nama']);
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
        <a href="?menu=tulis" class="<?= (isset($_GET['menu']) && $_GET['menu']=='tulis') ? 'active' : ''; ?>">✏️ Tulis Berita</a>
    <?php endif; ?>

    <?php if ($role == 'editor'): ?>
        <a href="?menu=review" class="<?= (isset($_GET['menu']) && $_GET['menu']=='review') ? 'active' : ''; ?>">📰 Review Berita</a>
    <?php endif; ?>

    <?php if ($role == 'admin'): ?>
        <a href="?menu=upload" class="<?= (isset($_GET['menu']) && $_GET['menu']=='upload') ? 'active' : ''; ?>">📢 Upload Berita</a>
        <a href="?menu=user" class="<?= (isset($_GET['menu']) && $_GET['menu']=='user') ? 'active' : ''; ?>">👤 Kelola User</a>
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
    $menu = isset($_GET['menu']) ? $_GET['menu'] : 'home';

    // ---------------------- DASHBOARD ----------------------
    if ($menu == 'home') {
        echo "<h3>Selamat datang di Dashboard iNews!</h3>
              <p>Silakan pilih menu di sidebar untuk mulai bekerja.</p>";
    }

    // ---------------------- JURNALIS ----------------------
    if ($role == 'jurnalis' && $menu == 'tulis') {
        ?>
        <h3>Tulis Berita Baru</h3>
        <!-- ✅ Tambahkan enctype dan input gambar -->
        <form method="POST" enctype="multipart/form-data">
            <input type="text" name="judul" placeholder="Judul Berita" required><br><br>
            <textarea name="isi" rows="8" cols="70" placeholder="Tulis isi berita..." required></textarea><br><br>
            <label>Unggah Gambar:</label><br>
            <input type="file" name="gambar" accept="image/*"><br><br>
            <button type="submit" name="kirim">Kirim ke Editor</button>
        </form>
        <?php
        if (isset($_POST['kirim'])) {
            $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
            $isi = mysqli_real_escape_string($koneksi, $_POST['isi']);
            $id_user = $_SESSION['id_user'] ?? 0;

            // ✅ Proses upload gambar
            $gambar = $_FILES['gambar']['name'] ?? '';
            $tmp = $_FILES['gambar']['tmp_name'] ?? '';
            $folder = "uploads/";

            if (!empty($gambar)) {
                // Biar nama unik, tambahkan timestamp
                $namaFileBaru = time() . "_" . basename($gambar);
                move_uploaded_file($tmp, $folder . $namaFileBaru);
            } else {
                $namaFileBaru = NULL;
            }

            // ✅ Tambahkan ke query insert
            $sql = "INSERT INTO berita2 (judul, isi, penulis_id, gambar, status) 
                    VALUES ('$judul','$isi','$id_user','$namaFileBaru','dikirim_ke_editor')";
            if (mysqli_query($koneksi, $sql)) {
                echo "<script>alert('Berita berhasil dikirim ke editor!');window.location='dashboard.php';</script>";
            } else {
                echo "<p style='color:red;'>Terjadi kesalahan: " . mysqli_error($koneksi) . "</p>";
            }
        }
    }

    // ---------------------- EDITOR ----------------------
    if ($role == 'editor' && $menu == 'review') {
        echo "<h3>Daftar Berita dari Jurnalis</h3>";

        if (isset($_POST['update'])) {
            $id = $_POST['id'];
            $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
            $isi = mysqli_real_escape_string($koneksi, $_POST['isi']);
            mysqli_query($koneksi, "UPDATE berita SET judul='$judul', isi='$isi', status='diedit_editor' WHERE id_berita='$id'");
            echo "<div class='alert success'>Berita berhasil diperbarui!</div>";
        }

        if (isset($_GET['id']) && !isset($_GET['edit'])) {
            $id = $_GET['id'];
            mysqli_query($koneksi, "UPDATE berita SET status='siap_upload' WHERE id_berita='$id'");
            echo "<div class='alert info'>Berita berhasil dikirim ke Admin!</div>";
        }

        mysqli_query($koneksi, "UPDATE berita2 SET judul='$judul', isi='$isi', status='diedit_editor' WHERE id_berita='$id'");
        $q = mysqli_query($koneksi, "SELECT b.*, u.nama 
                                    FROM berita2 b 
                                    JOIN users u ON b.penulis_id = u.id_user 
                                    WHERE b.status = 'dikirim_ke_editor' 
                                    ORDER BY b.id_berita DESC");
        $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM berita2 WHERE id_berita='$id'"));

        echo "<table class='table'>
                <tr>
                    <th style='width:30%'>Judul</th>
                    <th style='width:20%'>Penulis</th>
                    <th style='width:20%'>Status</th>
                    <th style='width:30%'>Aksi</th>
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
                    <?php if (!empty($data['gambar'])): ?>
                        <img src="uploads/<?= $data['gambar']; ?>" width="300"><br><br>
                    <?php endif; ?>
                    <button type="submit" name="update" class="btn btn-success">💾 Simpan Perubahan</button>
                </form>
            </div>
            <?php
        }
    }

    // ---------------------- ADMIN ----------------------
    if ($role == 'admin' && $menu == 'upload') {
        echo "<h3>Berita Siap Diupload</h3>";
        $q = mysqli_query($koneksi, "SELECT b.*, u.nama FROM berita2 b JOIN users u ON b.penulis_id=u.id_user WHERE b.status='siap_upload'");
        mysqli_query($koneksi, "UPDATE berita2 SET status='dipublikasikan' WHERE id_berita='$id'");
        echo "<table class='table'><tr><th>Judul</th><th>Penulis</th><th>Gambar</th><th>Aksi</th></tr>";
        while ($r = mysqli_fetch_assoc($q)) {
            echo "<tr>
                    <td>{$r['judul']}</td>
                    <td>{$r['nama']}</td>
                    <td>";
            if (!empty($r['gambar'])) {
                echo "<img src='uploads/{$r['gambar']}' width='100'>";
            } else {
                echo "-";
            }
            echo "</td>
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
