<?php
$conn = mysqli_connect("localhost", "root", "", "kehadiran_asrama");

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
