<?php
include 'config/db.php';

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$bulan  = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
$nama_bulan = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Cuti_{$bulan}_{$tahun}.xls");
header("Pragma: no-cache");
header("Expires: 0");

function hitungCutiTotal($userid, $tahun, $conn) {
    $sql = "SELECT SUM(DATEDIFF(end_date, start_date) + 1) as total 
            FROM leave_request 
            WHERE userid = '$userid' 
            AND status = 'approved' 
            AND (YEAR(start_date) = '$tahun' OR YEAR(end_date) = '$tahun')";
    $res = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($res);
    return $data['total'] ?: 0;
}
?>

<table border="1">
    <tr>
        <th colspan="<?= $jumlah_hari + 4 ?>" style="font-size: 16px; text-align: center; height: 35px; background-color: #f2f2f2;">
            REKAP CUTI KARYAWAN - PERIODE <?= strtoupper($nama_bulan[(int)$bulan]) ?> <?= $tahun ?>
        </th>
    </tr>
    
    <?php if($search != ''): ?>
    <tr>
        <th colspan="<?= $jumlah_hari + 4 ?>" style="text-align: left; background-color: #ffffcc;">
            Hasil Filter: "<?= htmlspecialchars($search) ?>"
        </th>
    </tr>
    <?php endif; ?>

    <tr style="background-color: #e2e2e2; font-weight: bold; text-align: center;">
        <th>No</th>
        <th>Nama Karyawan</th>
        <th>Departemen</th>
        <?php for($h=1; $h<=$jumlah_hari; $h++) echo "<th width='30'>$h</th>"; ?>
        <th>Total ($tahun)</th>
    </tr>

    <?php
    
    $where = "WHERE role != 'admin'";
    if($search != '') {
        
        $where .= " AND (name LIKE '%$search%' OR department LIKE '%$search%')";
    }
    
    $q = mysqli_query($conn, "SELECT * FROM users $where ORDER BY department ASC, name ASC");
    $no = 1;
    
    if(mysqli_num_rows($q) > 0):
        while($row = mysqli_fetch_assoc($q)):
    ?>
    <tr>
        <td align="center"><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td align="center"><?= htmlspecialchars($row['department']) ?: '-' ?></td>
        <?php
        for($h=1; $h<=$jumlah_hari; $h++){
            $tgl = sprintf("%04d-%02d-%02d", $tahun, $bulan, $h);
            $ts = strtotime($tgl);
            
            $is_weekend = (date('N', $ts) >= 6);
            $is_libur = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$tgl'")) > 0;
            $is_cuti = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM leave_request WHERE userid = '{$row['id']}' AND status = 'approved' AND '$tgl' BETWEEN start_date AND end_date")) > 0;
            
            $val = '';
            $style = "";
            
            if($is_libur) { 
                $val = 'L'; 
                $style = "style='background-color: #ffcccc;'"; 
            } elseif($is_weekend) { 
                $val = 'W'; 
                $style = "style='background-color: #eeeeee;'"; 
            } elseif($is_cuti) { 
                $val = 'C'; 
                $style = "style='background-color: #ccffcc;'"; 
            }
            
            echo "<td align='center' $style>$val</td>";
        }
        ?>
        <td align="center" style="background-color: #f9f9f9;"><b><?= hitungCutiTotal($row['id'], $tahun, $conn) ?></b></td>
    </tr>
    <?php 
        endwhile; 
    else: ?>
    <tr>
        <td colspan="<?= $jumlah_hari + 4 ?>" align="center">Data tidak ditemukan untuk filter ini.</td>
    </tr>
    <?php endif; ?>
</table>

<br>
<table>
    <tr><td colspan="3"><b>Keterangan:</b></td></tr>
    <tr><td align="center" style="background-color: #ccffcc;">C</td><td>:</td><td>Cuti (Approved)</td></tr>
    <tr><td align="center" style="background-color: #ffcccc;">L</td><td>:</td><td>Libur Nasional</td></tr>
    <tr><td align="center" style="background-color: #eeeeee;">W</td><td>:</td><td>Weekend (Sabtu/Minggu)</td></tr>
</table>