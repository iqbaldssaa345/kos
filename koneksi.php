<?php
$conn = mysqli_connect(
"localhost",
"root",
"12345678",
"db_kos_bogor");

if(!$conn){
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
