<?php
if (file_exists('config.php')) {
    include 'config.php';
} elseif (file_exists('../config.php')) {
    include '../config.php';
} else {
    $conn = mysqli_connect("localhost", "root", "", "aplikasicuti"); 
}

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);

// HEADER EXCEL
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Cuti_{$bulan}_{$tahun}.xls");
?>

<table border="1">
    <tr>
        <th colspan="<?= $jumlah_hari + 4 ?>" style="font-size: 16px;">REKAP CUTI KARYAWAN PERIODE <?= $bulan ?>/<?= $tahun ?></th>
    </tr>
    <tr style="background-color: #e2e2e2; font-weight: bold;">
        <th>No</th>
        <th>Nama Karyawan</th>
        <th>Departemen</th>
        <?php for($h=1; $h<=$jumlah_hari; $h++) echo "<th>$h</th>"; ?>
        <th>Total Cuti ($tahun)</th>
    </tr>
    <?php
    $where = "WHERE role != 'admin'";
    if($search != '') $where .= " AND (name LIKE '%$search%' OR department LIKE '%$search%')";
    
    $q = mysqli_query($conn, "SELECT * FROM users $where ORDER BY department ASC, name ASC");
    $no = 1;
    while($row = mysqli_fetch_assoc($q)):
    ?>
    <tr>
        <td align="center"><?= $no++ ?></td>
        <td><?= $row['name'] ?></td>
        <td align="center"><?= $row['department'] ?></td>
        <?php
        for($h=1; $h<=$jumlah_hari; $h++){
            $tgl = sprintf("%04d-%02d-%02d", $tahun, $bulan, $h);
            $is_libur = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$tgl'")) > 0;
            $is_weekend = (date('N', strtotime($tgl)) >= 6);
            $is_cuti = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM leave_request WHERE userid = '{$row['id']}' AND status = 'approved' AND '$tgl' BETWEEN start_date AND end_date")) > 0;
            
            $val = '';
            if($is_libur) $val = 'L';
            elseif($is_weekend) $val = 'W';
            elseif($is_cuti) $val = 'C';
            echo "<td align='center'>$val</td>";
        }
        
        $sql_total = "SELECT SUM(DATEDIFF(end_date, start_date) + 1) as tot FROM leave_request WHERE userid = '{$row['id']}' AND status = 'approved' AND YEAR(start_date) = '$tahun'";
        $res_total = mysqli_query($conn, $sql_total);
        $dt_total = mysqli_fetch_assoc($res_total);
        ?>
        <td align="center"><b><?= $dt_total['tot'] ?: 0 ?></b></td>
    </tr>
    <?php endwhile; ?>
</table>