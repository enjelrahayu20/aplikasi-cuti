<?php 
include 'layouts/header.php'; 

/* 1. CEK LOGIN */
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}

/* 2. INISIALISASI */
$userid     = $_SESSION['uid'];
$role       = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : ''; 
$tahun      = date('Y');
$hari_ini   = date('Y-m-d');
$jatah_cuti = 16; 

// Cek Weekend & Libur Hari Ini
$hari_ke = date('N');
$is_weekend_today = ($hari_ke >= 6);
$qLiburHariIni = mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$hari_ini'");
$is_holiday_today = (mysqli_num_rows($qLiburHariIni) > 0);

/* 3. FUNGSI HITUNG CUTI (Sesuai Logika Laporan Absensi) */
function getSummaryCuti($userid, $tahun, $conn) {
    $total = 0;
    $query = mysqli_query($conn, "SELECT start_date, end_date FROM leave_request 
                                  WHERE userid = '$userid' AND status = 'approved' 
                                  AND (YEAR(start_date) = '$tahun' OR YEAR(end_date) = '$tahun')");
    
    while ($row = mysqli_fetch_assoc($query)) {
        $begin = new DateTime($row['start_date']);
        $end   = new DateTime($row['end_date']);
        $end->modify('+1 day'); 
        $interval = new DateInterval('P1D');
        $period   = new DatePeriod($begin, $interval, $end);

        foreach ($period as $dt) {
            $tgl = $dt->format("Y-m-d");
            $w   = $dt->format("N");
            if ($dt->format("Y") == $tahun && $w < 6) {
                $cekLibur = mysqli_query($conn, "SELECT 1 FROM public_holiday WHERE holiday_date = '$tgl'");
                if (mysqli_num_rows($cekLibur) == 0) { $total++; }
            }
        }
    }
    return $total;
}

$total_cuti_tahunan = getSummaryCuti($userid, $tahun, $conn);
$sisa_cuti_tahunan  = $jatah_cuti - $total_cuti_tahunan;

/* 4. LOGIKA SDM / ADMIN */
$total_user_cuti_hari_ini = 0;
if ($role === 'sdm' || $role === 'admin') {
    if (!$is_weekend_today && !$is_holiday_today) {
        $qTotal = mysqli_query($conn, "SELECT COUNT(DISTINCT userid) as total FROM leave_request 
                                       WHERE '$hari_ini' BETWEEN start_date AND end_date 
                                       AND status = 'approved'");
        $res = mysqli_fetch_assoc($qTotal);
        $total_user_cuti_hari_ini = $res['total'] ?? 0;
    }
}
?>

<style>
    .dashboard-wrapper {
        display: flex;
        justify-content: center; 
        align-items: flex-start; 
        gap: 30px;              
        padding: 50px 20px;
        flex-wrap: wrap;        
    }
    .card {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.07);
        padding: 40px 30px;
        flex: 1;                 
        max-width: 400px;       
        min-width: 320px;        
        text-align: center;
        transition: 0.3s;
    }
    .card:hover { transform: translateY(-10px); }
    .card-icon { font-size: 60px; margin-bottom: 10px; }
    .card-label { color: #888; font-weight: 700; text-transform: uppercase; font-size: 13px; letter-spacing: 1px; }
    .card-value { font-size: 4rem; font-weight: 900; margin: 5px 0; color: #333; }
    .card-stats { 
        display: flex; 
        justify-content: space-between; 
        margin-top: 25px; 
        padding-top: 20px; 
        border-top: 1px dashed #ddd; 
    }
    .stat-item { flex: 1; }
    .stat-item p { margin: 0; font-size: 12px; color: #999; }
    .stat-item b { font-size: 20px; color: #333; }
    .btn-link { 
        display: block; 
        margin-top: 25px; 
        color: #6f42c1; 
        text-decoration: none; 
        font-weight: 700; 
        font-size: 14px; 
    }
    
    .bg-gradient-purple {
        background: linear-gradient(135deg, #6f42c1 0%, #8e44ad 100%);
        color: white;
    }
    .bg-gradient-purple .card-value, 
    .bg-gradient-purple .card-label, 
    .bg-gradient-purple b { color: #fff; }
    .bg-gradient-purple .btn-link { color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 8px; border-radius: 8px; }
</style>

<div class="dashboard-wrapper">
    <?php if ($role === 'user' || $role === 'manajer'|| $role === 'kadev'): ?>
    <div class="card">
        <div class="card-icon">📅</div>
        <div class="card-label">Sisa Jatah Cuti Anda</div>
        <div class="card-value"><?= $sisa_cuti_tahunan ?></div>
        
        <div class="card-stats">
            <div class="stat-item">
                <p>Total Kuota</p>
                <b>16</b>
            </div>
            <div class="stat-item">
                <p>Telah Digunakan</p>
                <b style="color: #e74c3c;"><?= $total_cuti_tahunan ?></b>
            </div>
        </div>
        <a href="riwayat-cuti.php" class="btn-link">Riwayat Cuti Saya &rarr;</a>
    </div>
     <?php endif; ?>
    <?php if ($role === 'sdm' || $role === 'admin'): ?>
    <div class="card bg-gradient-purple">
        <div class="card-icon">🤝</div>
        <div class="card-label" style="color: rgba(255,255,255,0.8);">Karyawan Cuti Hari Ini</div>
        <div class="card-value"><?= $total_user_cuti_hari_ini ?></div>
        
        <div style="margin-top: 15px;">
            <p style="font-size: 0.85rem; margin-bottom: 20px;">
                <?php 
                    if($is_weekend_today) echo "Status: Libur Akhir Pekan";
                    elseif($is_holiday_today) echo "Status: Libur Nasional";
                    else echo "Update Otomatis: " . date('d M Y');
                ?>
            </p>
            <a href="laporan-absensi.php" class="btn-link">Buka Laporan Cuti &rarr;</a>
        </div>
    </div>
    <?php endif; ?>

<?php if ($role === 'user'): ?>
    <div class="card-dashboard card-orange">
        <div class="card-icon">🕒</div>
        <div class="card-label">Ajukan Lembur</div>
        <div class="card-value">
            <?php 
                // Menampilkan jumlah pengajuan lembur user yang masih pending
                $qPending = mysqli_query($conn, "SELECT COUNT(*) as total FROM overtime_request WHERE userid = '$userid' AND status LIKE 'pending%'");
                echo mysqli_fetch_assoc($qPending)['total'];
            ?>
        </div> 
        
        <div style="margin-top: 15px;">
            <p style="font-size: 0.85rem; margin-bottom: 20px; color: rgba(255,255,255,0.9);">
                <?php 
                    if($is_weekend_today) echo "Status: Libur Akhir Pekan";
                    elseif($is_holiday_today) echo "Status: Libur Nasional";
                    else echo "Update Otomatis: " . date('d M Y');
                ?>
            </p>
            <a href="pengajuan-lembur.php" class="btn-link-dashboard">Ajukan Sekarang &rarr;</a>
        </div>
    </div>

    <div class="card-dashboard card-green" style="background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);">
        <div class="card-icon">✅</div>
        <div class="card-label">Isi Realisasi</div>
        <div class="card-value">
            <?php 
                // Menghitung lembur yang sudah Approved tapi BELUM di-realisasi
                $qApprove = mysqli_query($conn, "SELECT COUNT(*) as total FROM overtime_request WHERE userid = '$userid' AND status = 'approved' AND is_realized = 0");
                $countApprove = mysqli_fetch_assoc($qApprove)['total'];
                echo $countApprove;
            ?>
        </div> 
        
        <div style="margin-top: 15px;">
            <p style="font-size: 0.85rem; margin-bottom: 20px; color: rgba(255,255,255,0.9);">
                <?php if($countApprove > 0): ?>
                    Ada <?= $countApprove ?> laporan yang harus diisi.
                <?php else: ?>
                    Belum ada tugas realisasi.
                <?php endif; ?>
            </p>
            <a href="riwayat-lembur.php" class="btn-link-dashboard" style="background: rgba(255,255,255,0.2);">Lihat Riwayat &rarr;</a>
        </div>
    </div>
<?php endif; ?>

<?php if ($role === 'sdm' || $role === 'admin'): ?>

        <div class="card bg-gradient-orange">
            <div class="card-icon">🕒</div>
            <div class="card-label" style="color: rgba(255,255,255,0.8);">Lembur Bulan Ini</div>
            <div class="card-value">
                <?php 
                // Query sederhana untuk menghitung total pengajuan lembur bulan ini
                $current_month = date('m');
                $qLembur = mysqli_query($conn, "SELECT COUNT(*) as total FROM overtime_request WHERE MONTH(overtime_date) = '$current_month' AND status = 'approved'");
                $dLembur = mysqli_fetch_assoc($qLembur);
                echo $dLembur['total'];
                ?>
            </div>
            <div style="margin-top: 15px;">
                <p style="font-size: 0.85rem; margin-bottom: 20px;">Menunggu Realisasi: 
                    <?php 
                    $qWait = mysqli_query($conn, "SELECT COUNT(*) as total FROM overtime_request WHERE status = 'approved' AND is_realized = 0");
                    echo mysqli_fetch_assoc($qWait)['total'];
                    ?>
                </p>
                <a href="laporan-lembur.php" class="btn-link">Lihat Detail Lembur &rarr;</a>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php include 'layouts/footer.php'; ?>