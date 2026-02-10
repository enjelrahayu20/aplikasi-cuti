<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['logged_in'])) {
    exit('Akses ditolak');
}

$status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$date_now = date('Y-m-d');
$filename = "Rekap_Lembur_" . ($search != '' ? str_replace(' ', '_', $search) . "_" : "") . $date_now . ".xls";

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

$sql = "SELECT lr.*, u.name, u.department 
        FROM leave_request lr
        JOIN users u ON lr.userid = u.id
        WHERE 1=1";

if ($status != '') {
    $sql .= " AND lr.status = '$status'";
}

if ($search != '') {
    $sql .= " AND (u.name LIKE '%$search%' OR u.department LIKE '%$search%')";
}

$sql .= " ORDER BY lr.created_at DESC";
$query = mysqli_query($conn, $sql);
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="10" style="font-size:16px; background-color: #f2f2f2; height: 35px; vertical-align: middle;">
                LAPORAN PENGAJUAN CUTI KARYAWAN
            </th>
        </tr>

        <?php if($search != '' || $status != ''): ?>
        <tr>
            <th colspan="10" style="text-align: left; background-color: #fafafa;">
                Filter: 
                <?php 
                    if($search != '') echo "Pencarian '" . htmlspecialchars($search) . "' "; 
                    if($status != '') echo "| Status: " . ucfirst($status); 
                ?>
            </th>
        </tr>
        <?php endif; ?>

        <tr style="background-color: #eeeeee; font-weight: bold; text-align: center;">
            <th width="50">No</th>
            <th width="150">Nama Karyawan</th>
            <th width="120">Departemen</th>
            <th width="120">Tgl Pengajuan</th>
            <th width="100">Jenis Cuti</th>
            <th width="100">Mulai</th>
            <th width="100">Selesai</th>
            <th width="80">Total</th>
            <th width="200">Alasan</th>
            <th width="100">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $n = 1; 
        if(mysqli_num_rows($query) > 0):
            while($r = mysqli_fetch_assoc($query)): 
        ?>
        <tr>
            <td align="center"><?= $n++ ?></td>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td align="center"><?= htmlspecialchars($r['department'] ?? '-') ?></td>
            <td align="center"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
            <td align="center"><?= htmlspecialchars($r['leave_type']) ?></td>
            <td align="center"><?= $r['start_date'] ?></td>
            <td align="center"><?= $r['end_date'] ?></td>
            <td align="center"><?= $r['total_days'] ?> Hari</td>
            <td><?= htmlspecialchars($r['reason']) ?></td>
            <td align="center" style="font-weight: bold;">
                <?= ucfirst($r['status']) ?>
            </td>
        </tr>
        <?php 
            endwhile; 
        else: 
            echo "<tr><td colspan='10' align='center' style='height: 50px;'>Data tidak ditemukan</td></tr>";
        endif; 
        ?>
    </tbody>
</table>