<?php
$koneksi = mysqli_connect("localhost", "root", "", "datab_inews");
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
