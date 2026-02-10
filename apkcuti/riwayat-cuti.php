<?php
include 'layouts/header.php';

if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}

$userid = $_SESSION['uid'];

/* ===============================
   1. PROSES BATALKAN CUTI
=============================== */
if (isset($_GET['cancel'])) {
    $id = mysqli_real_escape_string($conn, $_GET['cancel']);
    
    // Keamanan: Cek kepemilikan dan status
    $cek = mysqli_query($conn, "SELECT status FROM leave_request WHERE id='$id' AND userid='$userid'");
    $row = mysqli_fetch_assoc($cek);

    if ($row && strpos($row['status'], 'pending') !== false) {
        mysqli_query($conn, "UPDATE leave_request SET status='canceled' WHERE id='$id'");
        echo "<script>alert('Pengajuan berhasil dibatalkan'); window.location.href='riwayat-cuti.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal: Pengajuan tidak ditemukan atau sudah diproses.'); window.location.href='riwayat-cuti.php';</script>";
        exit;
    }
}

// Ambil data riwayat cuti
$query = "SELECT lr.*, u.name AS nama_pengganti 
          FROM leave_request lr 
          LEFT JOIN users u ON lr.alternate_userid = u.id 
          WHERE lr.userid = '$userid' 
          ORDER BY lr.id DESC";
$data = mysqli_query($conn, $query);
?>

<style>
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; color: white; font-weight: bold; }
    .bg-orange { background: #f39c12; }
    .bg-blue { background: #3498db; }
    .bg-purple { background: #9b59b6; }
    .bg-green { background: #27ae60; }
    .bg-red { background: #e74c3c; }
    .bg-gray { background: #95a5a6; }
</style>

<div class="box">
    <div class="box-header" style="background:#2c3e50; color:white; padding:15px;">
        <b>Riwayat Cuti Anda</b>
    </div>
    <div class="box-content">
        <table border="1" cellpadding="12" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background-color: #f8f9fa; text-align: center;">
                    <th width="30">No</th>
                    <th>Jenis Cuti</th>
                    <th width="150">Tanggal</th>
                    <th>Total</th>
                    <th>Pengganti</th>
                    <th width="140">Status</th>
                    <th>Catatan/Alasan Tolak</th>
                    <th width="120">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            if (mysqli_num_rows($data) > 0):
                while ($row = mysqli_fetch_assoc($data)):
            ?>
                <tr>
                    <td align="center"><?= $no++ ?></td>
                    <td><b><?= htmlspecialchars($row['leave_type']) ?></b></td>
                    <td align="center">
                        <?= date('d/m/y', strtotime($row['start_date'])) ?> - <?= date('d/m/y', strtotime($row['end_date'])) ?>
                    </td>
                    <td align="center"><?= $row['total_days'] ?> Hari</td>
                    <td><?= htmlspecialchars($row['nama_pengganti']) ?: '-' ?></td>
                    <td align="center">
                        <?php 
                            if($row['status'] == 'pending_manajer') echo "<span class='badge bg-orange'>Menunggu Manajer</span>";
                            elseif($row['status'] == 'pending_kadev') echo "<span class='badge bg-blue'>Menunggu Kadev</span>";
                            elseif($row['status'] == 'pending_sdm') echo "<span class='badge bg-purple'>Menunggu SDM</span>";
                            elseif($row['status'] == 'approved') echo "<span class='badge bg-green'>Disetujui ✅</span>";
                            elseif($row['status'] == 'rejected') echo "<span class='badge bg-red'>Ditolak ❌</span>";
                            else echo "<span class='badge bg-gray'>Dibatalkan</span>";
                        ?>
                    </td>
                    <td><small><?= htmlspecialchars($row['keterangan']) ?: '-' ?></small></td>
                    <td align="center">
                        <?php if (strpos($row['status'], 'pending') !== false): ?>
                            <a href="edit-cuti.php?id=<?= $row['id'] ?>" style="color:#2980b9; text-decoration:none;">✏️ Edit</a> 
                            <span style="color:#ddd;">|</span>
                            <a href="riwayat-cuti.php?cancel=<?= $row['id'] ?>" style="color:#c0392b; text-decoration:none;" onclick="return confirm('Yakin ingin membatalkan?')">🗑️ Batal</a>
                        
                            <!-- <a href="cetak-cuti.php?id=<?= $row['id'] ?>" target="_blank" style="color:#27ae60; text-decoration:none; font-weight:bold;">🖨️ Cetak Surat</a> -->
                        
                        <?php else: ?>
                            <span style="color:#bdc3c7;">Tidak ada aksi</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="8" align="center" style="padding:20px;">Belum ada riwayat pengajuan cuti.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>