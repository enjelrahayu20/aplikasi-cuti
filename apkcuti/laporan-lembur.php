<?php
include 'layouts/header.php';

// 1. Proteksi Akses
if (!isset($_SESSION['logged_in']) || !in_array($role, ['admin', 'sdm'])) {
    echo "<script>alert('Akses Ditolak'); window.location.href='index.php';</script>";
    exit;
}

// 2. Filter Logic
$filter_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$filter_year  = isset($_GET['year']) ? $_GET['year'] : date('Y');
$filter_name  = isset($_GET['nama']) ? mysqli_real_escape_string($conn, $_GET['nama']) : '';

// 3. Query dengan JOIN
$query_str = "
    SELECT o.*, u.name, u.department, u.role as user_role
    FROM overtime_request o
    JOIN users u ON o.userid = u.id
    WHERE MONTH(o.overtime_date) = '$filter_month' 
    AND YEAR(o.overtime_date) = '$filter_year'
";

if ($filter_name != '') {
    $query_str .= " AND (u.name LIKE '%$filter_name%' OR u.department LIKE '%$filter_name%')";
}

$query_str .= " ORDER BY o.overtime_date ASC";
$data = mysqli_query($conn, $query_str);

$ref_month = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
?>

<div class="box">
    <div class="box-header" style="background:#2c3e50; color:white; display:flex; justify-content:space-between; align-items:center; padding: 12px 15px;">
        <b>Rekapitulasi & Biaya Lembur</b>
        <a href="export-lembur.php?month=<?= $filter_month ?>&year=<?= $filter_year ?>&nama=<?= urlencode($filter_name) ?>" 
           style="background:#27ae60; color:white; padding:7px 12px; text-decoration:none; border-radius:4px; font-size:12px; font-weight:bold;">
           📥 Export Excel
        </a>
    </div>

    <div class="box-content">
        <form method="get" style="margin-bottom: 20px; background:#f4f7f6; padding:15px; border:1px solid #ddd; border-radius:8px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <input type="text" name="nama" placeholder="Cari Nama / Departemen..." value="<?= htmlspecialchars($filter_name) ?>" style="padding:8px; border:1px solid #ccc; border-radius:4px; min-width: 200px;">
            
            <select name="month" style="padding:8px; border:1px solid #ccc; border-radius:4px;">
                <?php foreach($ref_month as $m_code => $m_name): ?>
                    <option value="<?= $m_code ?>" <?= ($filter_month == $m_code) ? 'selected' : '' ?>><?= $m_name ?></option>
                <?php endforeach; ?>
            </select>

            <select name="year" style="padding:8px; border:1px solid #ccc; border-radius:4px;">
                <?php for($y=date('Y'); $y>=2023; $y--): ?>
                    <option value="<?= $y ?>" <?= ($filter_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>

            <button type="submit" style="padding:8px 15px; background:#3498db; color:white; border:none; border-radius:4px; cursor:pointer;">🔍 Filter</button>
        </form>

        <table border="1" width="100%" cellpadding="8" style="border-collapse:collapse; font-size:11px; border: 1px solid #ddd;">
            <thead>
                <tr style="background:#ecf0f1; text-align: center;">
                    <th>No</th>
                    <th>Nama & Dept</th>
                    <th>Tanggal</th>
                    <th>Rencana Pekerjaan</th>
                    <th>Laporan Realisasi</th>
                    <th>Jam</th>
                    <th>Total Jam</th>
                    <th>Total Rupiah</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                $grand_total_rp = 0;
                if(mysqli_num_rows($data) > 0):
                    while($row = mysqli_fetch_assoc($data)): 
                        
                        $total_jam = 0;
                        $rupiah_total = 0;

                        if($row['is_realized'] && $row['status'] == 'approved') {
                            $awal  = new DateTime($row['jam_mulai']);
                            $akhir = new DateTime($row['jam_selesai']);
                            $diff  = $awal->diff($akhir);
                            $total_jam = $diff->h + ($diff->i / 60);

                            if ($total_jam <= 8) {
                                $rupiah_total = $total_jam * 41041;
                            } else {
                                $rupiah_total = (8 * 41041) + (($total_jam - 8) * 61651);
                            }
                        }
                        $grand_total_rp += $rupiah_total;
                ?>
                <tr>
                    <td align="center"><?= $no++ ?></td>
                    <td>
                        <b><?= htmlspecialchars($row['name']) ?></b><br>
                        <span style="color: #2980b9;"><?= htmlspecialchars($row['department']) ?></span>
                    </td>
                    <td align="center"><?= date('d/m/y', strtotime($row['overtime_date'])) ?></td>
                    <td style="color: #7f8c8d;"><i><?= htmlspecialchars($row['reason']) ?></i></td>
                    <td><?= htmlspecialchars($row['realization_details']) ?: '-' ?></td>
                    <td align="center">
                        <?= $row['is_realized'] ? substr($row['jam_mulai'],0,5)." - ".substr($row['jam_selesai'],0,5) : '<small>Belum Realisasi</small>' ?>
                    </td>
                    <td align="center"><?= $total_jam > 0 ? round($total_jam, 1) . " j" : '-' ?></td>
                    <td align="right" style="font-weight: bold;">
                        <?= $rupiah_total > 0 ? "Rp " . number_format($rupiah_total, 0, ',', '.') : '-' ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <tr style="background:#f9f9f9; font-weight:bold; font-size:13px;">
                    <td colspan="7" align="right">GRAND TOTAL :</td>
                    <td align="right" style="background:#2c3e50; color:white;">Rp <?= number_format($grand_total_rp, 0, ',', '.') ?></td>
                </tr>
                <?php else: ?>
                <tr><td colspan="8" align="center" style="padding: 20px;">Data tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>