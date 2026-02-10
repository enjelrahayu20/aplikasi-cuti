<?php
include 'layouts/header.php';

// Proteksi: Hanya SDM/Admin
if (!in_array($role, ['admin', 'sdm'])) {
    echo "<script>alert('Akses Ditolak'); window.location.href='index.php';</script>";
    exit;
}

/* ===============================
   PROSES VERIFIKASI SDI
=============================== */
if (isset($_GET['approve_realisasi'])) {
    $id = mysqli_real_escape_string($conn, $_GET['approve_realisasi']);
    
    // Update status atau flag verifikasi (menggunakan is_realized = 2 sebagai tanda terverifikasi SDI)
    $update = mysqli_query($conn, "UPDATE overtime_request SET is_realized = 2 WHERE id = '$id'");
    
    if ($update) {
        echo "<script>alert('Laporan Realisasi Berhasil Diverifikasi!'); window.location.href='verifikasi-realisasi.php';</script>";
    }
}

// Ambil data yang is_realized = 1 (Sudah lapor tapi belum diverifikasi SDI)
$sql = "SELECT o.*, u.name 
        FROM overtime_request o
        JOIN users u ON o.userid = u.id
        WHERE o.is_realized = 1 AND o.status = 'approved'
        ORDER BY o.realized_at ASC";
$query = mysqli_query($conn, $sql);
?>

<div class="box">
    <div class="box-header" style="background: #27ae60; color: white;">
        <b>Verifikasi Realisasi Lembur (SDI)</b>
    </div>
    <div class="box-content">
        <table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8f9fa;">
                    <th>No</th>
                    <th>Karyawan</th>
                    <th>Tanggal Lembur</th>
                    <th>Jam Kerja</th>
                    <th>Hasil Pekerjaan (Laporan)</th>
                    <th>Waktu Lapor</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if(mysqli_num_rows($query) > 0):
                    while($row = mysqli_fetch_assoc($query)): 
                ?>
                <tr>
                    <td align="center"><?= $no++ ?></td>
                    <td><b><?= htmlspecialchars($row['name']) ?></b></td>
                    <td align="center"><?= date('d/m/Y', strtotime($row['overtime_date'])) ?></td>
                    <td align="center">
                        <span style="background: #e8f5e9; padding: 3px 7px; border-radius: 4px;">
                            <?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?>
                        </span>
                    </td>
                    <td><i><?= htmlspecialchars($row['realization_details']) ?></i></td>
                    <td align="center"><small><?= $row['realized_at'] ?></small></td>
                    <td align="center">
                        <a href="?approve_realisasi=<?= $row['id'] ?>" 
                           onclick="return confirm('Konfirmasi verifikasi laporan ini?')"
                           style="background: #27ae60; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-weight: bold;">
                           Verify & Finish
                        </a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7" align="center">Tidak ada laporan realisasi baru yang menunggu verifikasi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>