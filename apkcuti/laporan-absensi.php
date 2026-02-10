<?php
include 'layouts/header.php';

/* ==============================
    FILTER & SEARCH
================================ */
$filter_bulan = isset($_GET['bulan']) && $_GET['bulan'] != '' ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) && $_GET['tahun'] != '' ? $_GET['tahun'] : date('Y');
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$hari_ini_tgl = date('Y-m-d'); 

$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $filter_bulan, $filter_tahun);

/* Pengecekan status hari ini */
$libur_hari_ini = mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$hari_ini_tgl'");
$is_libur_nasional_sekarang = mysqli_num_rows($libur_hari_ini) > 0;
$is_weekend_sekarang = (date('N', strtotime($hari_ini_tgl)) >= 6);

function hitungCutiTahunan($userid, $tahun, $conn) {
    $sql = "SELECT SUM(DATEDIFF(end_date, start_date) + 1) as total 
            FROM leave_request 
            WHERE userid = '$userid' 
            AND status = 'approved' 
            AND YEAR(start_date) = '$tahun'";
    $res = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($res);
    return $data['total'] ?: 0;
}
?>

<div class="box">
    <div class="box-header">
        <b>Rekap Cuti Karyawan</b>
    </div>

    <div class="box-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <form method="get" action="" style="display: flex; gap: 5px;">
                <select name="bulan" style="padding: 5px;">
                    <?php foreach($ref_month as $i => $v): ?>
                        <option value="<?= $i ?>" <?= $filter_bulan == $i ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach ?>
                </select>
                <select name="tahun" style="padding: 5px;">
                    <?php for($t=date('Y')-5; $t<=date('Y'); $t++): ?>
                        <option value="<?= $t ?>" <?= $filter_tahun == $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endfor ?>
                </select>
                <input type="text" name="q" placeholder="Cari nama/dept..." value="<?= htmlspecialchars($search) ?>" style="padding: 5px 8px; border: 1px solid #ccc; border-radius: 4px;">
                <button type="submit" style="cursor:pointer; padding: 5px 15px; background: #333; color: #fff; border:none; border-radius: 4px;">Filter & Cari</button>
                <?php if($search != ''): ?>
                    <a href="laporan-absensi.php?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>" style="background: #d9534f; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; align-self: center;">Reset Cari</a>
                <?php endif; ?>
            </form>

            <a href="export-laporan-absensi.php?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>&q=<?= urlencode($search) ?>" 
               style="padding: 8px 15px; background: #337ab7; color: #fff; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: bold;">
               📥 Export Excel
            </a>
        </div>

        <div class="box-table" style="overflow-x: auto;">
            <table border="1" cellpadding="5" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background: #f4f4f4;">
                        <td rowspan="2" align="center">No</td>
                        <td rowspan="2">Nama</td>
                        <td rowspan="2">Departemen</td>
                        <td align="center" colspan="<?= $jumlah_hari ?>"><?= $ref_month[$filter_bulan] ?> <?= $filter_tahun ?></td>
                        <td rowspan="2" align="center">Total (<?= $filter_tahun ?>)</td>
                    </tr>
                    <tr style="background: #f4f4f4;">
                        <?php for($h=1; $h<=$jumlah_hari; $h++): ?>
                            <td align="center" style="font-size: 9px; min-width: 22px;"><?= $h ?></td>
                        <?php endfor ?>
                    </tr>
                </thead>
                <tbody>
                <?php
                    $where = "WHERE u.role != 'admin'";
                    if($search != '') { $where .= " AND (u.name LIKE '%$search%' OR u.department LIKE '%$search%')"; }

                    $sql = "SELECT u.* FROM users u $where ORDER BY u.department ASC, u.name ASC";
                    $query_users = mysqli_query($conn, $sql);
                    $no = 1;
                    while($user = mysqli_fetch_assoc($query_users)):
                ?>
                    <tr>
                        <td align="center"><?= $no++ ?></td>
                        <td nowrap><b><?= $user['name'] ?></b></td>
                        <td align="center"><?= $user['department'] ?: '-' ?></td>
                        <?php
                        for($hari=1; $hari<=$jumlah_hari; $hari++):
                            $tanggal = sprintf("%04d-%02d-%02d", $filter_tahun, $filter_bulan, $hari);
                            $is_libur = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$tanggal'")) > 0;
                            $is_weekend = (date('N', strtotime($tanggal)) >= 6);
                            $is_cuti = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM leave_request WHERE userid = '{$user['id']}' AND status = 'approved' AND '$tanggal' BETWEEN start_date AND end_date")) > 0;

                            $icon = '-';
                            if ($is_libur) { $icon = '🔵'; } 
                            elseif ($is_weekend) { $icon = '⚫'; } 
                            elseif ($is_cuti) { $icon = '🟡'; } 
                        ?>
                            <td align="center" style="font-size: 11px;"><?= $icon ?></td>
                        <?php endfor ?>
                        <td align="center"><b><?= hitungCutiTahunan($user['id'], $filter_tahun, $conn) ?></b></td>
                    </tr>
                <?php endwhile ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'layouts/footer.php'; ?>