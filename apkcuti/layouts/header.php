<?php
session_start();
include 'config/db.php';

/* ===============================
   CEK LOGIN
================================ */
if (!isset($_SESSION['logged_in'])) {
    header('location: login.php');
    exit;
}

/* ===============================
   SESSION DATA
================================ */
date_default_timezone_set('Asia/Jakarta');

$userid   = $_SESSION['uid'];
$username = $_SESSION['uname']; 
$role     = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'user';

/* ===============================
   REFERENSI HARI & BULAN
================================ */
$ref_day = [
    1 => "Senin", "Selasa", "Rabu", "Kamis",
    "Jum'at", "Sabtu", "Minggu"
];

$ref_month = [
    "01" => "Januari", "02" => "Februari", "03" => "Maret",
    "04" => "April", "05" => "Mei", "06" => "Juni",
    "07" => "Juli", "08" => "Agustus", "09" => "September",
    "10" => "Oktober", "11" => "November", "12" => "Desember"
];

/* ===============================
   LOGOUT
================================ */
if (isset($_GET['logout'])) {
    session_destroy();
    echo "<script>
            alert('Logout berhasil');
            window.location.href='login.php';
          </script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIM Cuti & Lembur Online</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">SIM Cuti & Lembur Online</a>

    <ul>
        <li><a href="index.php">Beranda</a></li>
<?php if (in_array($role, ['kadev','manajer','admin','user'])) : ?>
        <li class="dropdown">
            <a href="#">Cuti</a>
            <ul>
               <?php if (in_array($role, ['kadev', 'manajer', 'user'])) : ?>
                <li><a href="pengajuan-cuti.php">Pengajuan Cuti</a></li>
                <?php endif; ?>
                <?php if (in_array($role, ['kadev','manajer','admin'])) : ?>
                    <li><a href="approval-cuti.php">Approval Cuti</a></li>
                <?php endif; ?>
            </ul>
        </li>
 <?php endif; ?>

 <?php if (in_array($role, ['kadev','manajer','admin','user'])) : ?>
        <li class="dropdown">
            <a href="#">Lembur</a>
            <ul>
                <?php if (in_array($role, ['user'])) : ?>
                <li><a href="pengajuan-lembur.php">Pengajuan Lembur</a></li>
                <li><a href="riwayat-lembur.php">Riwayat Lembur</a></li>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'kadev', 'manajer', 'sdm'])) : ?>
                    <li><a href="approval-lembur.php">Approval Lembur</a></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin') : ?>
            <li><a href="libur-nasional.php">Libur Nasional</a></li>
            <li><a href="users.php">Data Users</a></li>

            <li class="dropdown">
                <a href="#">Laporan</a>
                <ul>
                    <li><a href="laporan-absensi.php">Absensi</a></li>
                    <li><a href="laporan-cuti.php">Cuti</a></li>
                    <li><a href="laporan-lembur.php">Rekap Lembur</a></li>
                </ul>
            </li>
        <?php endif; ?>

        <li class="dropdown user-menu">
            <a href="#">👤 <?= htmlspecialchars($username) ?></a>
            <ul>
                <li>
                    <small style="padding:10px;display:block;color:#888;">
                        Role: <?= ucfirst($role) ?>
                    </small>
                </li>
                <li><a href="?logout">Logout</a></li>
            </ul>
        </li>
    </ul>
</nav>

<div class="content">