<?php
// Memulai session, menghapus seluruh isi session login, lalu mengarahkan kembali ke halaman login.
session_start();
session_unset();
session_destroy();
header("Location: auth.php");
exit();
?>
