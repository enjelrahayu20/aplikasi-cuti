<?php
session_start();
include 'config/db.php';

// 1. Proteksi Akses
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['admin', 'sdm'])) {
    exit('Akses ditolak');
}

// 2. Ambil Parameter Filter dari URL (Termasuk Filter Nama)
$month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('m');
$year  = isset($_GET['year']) ? mysqli_real_escape_string($conn, $_GET['year']) : date('Y');
$nama  = isset($_GET['nama']) ? mysqli_real_escape_string($conn, $_GET['nama']) : '';

// 3. Nama file dinamis mengikuti filter
$filename = "Rekap_Lembur_" . ($nama != '' ? str_replace(' ', '_', $nama) . "_" : "") . "{$month}_{$year}.xls";

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// 4. Query SQL yang identik dengan halaman Laporan
$sql = "SELECT o.*, u.name 
        FROM overtime_request o
        JOIN users u ON o.userid = u.id
        WHERE MONTH(o.overtime_date) = '$month' AND YEAR(o.overtime_date) = '$year'";

// Tambahkan filter nama jika ada
if ($nama != '') {
    $sql .= " AND u.name LIKE '%$nama%'";
}

$sql .= " ORDER BY o.overtime_date ASC";
$query = mysqli_query($conn, $sql);
?>

<table border="1">
    <tr>
        <th colspan="6" style="font-size:16px; background-color: #f2f2f2;">
            LAPORAN LEMBUR KARYAWAN PERIODE <?= $month ?> / <?= $year ?>
        </th>
    </tr>
    <?php if($nama != ''): ?>
    <tr>
        <th colspan="6">Filter Nama: <?= htmlspecialchars($nama) ?></th>
    </tr>
    <?php endif; ?>
    <tr style="background-color: #eee; font-weight: bold;">
        <th>No</th>
        <th>Nama</th>
        <th>Tanggal</th>
        <th>Rencana (Pekerjaan)</th>
        <th>Jam Realisasi</th>
        <th>Detail Laporan</th>
    </tr>
    <?php 
    $n=1; 
    if(mysqli_num_rows($query) > 0):
        while($r = mysqli_fetch_assoc($query)): 
    ?>
    <tr>
        <td align="center"><?= $n++ ?></td>
        <td><?= htmlspecialchars($r['name']) ?></td>
        <td align="center"><?= date('d/m/Y', strtotime($r['overtime_date'])) ?></td>
        <td><?= htmlspecialchars($r['reason']) ?></td>
        <td align="center">
            <?= $r['is_realized'] ? substr($r['jam_mulai'],0,5)." - ".substr($r['jam_selesai'],0,5) : 'Belum Realisasi' ?>
        </td>
        <td><?= htmlspecialchars($r['realization_details']) ?></td>
    </tr>
    <?php 
        endwhile; 
    else: 
        echo "<tr><td colspan='6' align='center'>Data tidak ditemukan</td></tr>";
    endif; 
    ?>
</table>