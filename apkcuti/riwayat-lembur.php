<?php
include 'layouts/header.php';
$userid = $_SESSION['uid'];

/* ===============================
   PROSES BATAL LEMBUR
================================ */
if (isset($_GET['cancel'])) {
    $id = intval($_GET['cancel']);

    mysqli_query($conn, "
        UPDATE overtime_request 
        SET status = 'canceled'
        WHERE id = '$id'
        AND userid = '$userid'
        AND status LIKE '%pending%'
    ");

    echo "<script>
        alert('Lembur berhasil dibatalkan');
        window.location='riwayat-lembur.php';
    </script>";
    exit;
}

/* ===============================
   AMBIL DATA LEMBUR
================================ */
$query = "SELECT * FROM overtime_request 
          WHERE userid = '$userid' 
          ORDER BY id DESC";
$data = mysqli_query($conn, $query);
?>

<div class="box">
    <div class="box-header" style="background:#FF5E0E;color:#fff;">
        <b>Riwayat Lembur</b>
    </div>

    <div class="box-content">
        <table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse:collapse;">
            <thead style="background:#fff3cd;">
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Pekerjaan</th>
                    <th>Status</th>
                    <th>Realisasi (Kirim SDI)</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no=1; while($row = mysqli_fetch_assoc($data)): ?>
                <tr>
                    <td align="center"><?= $no++ ?></td>
                    <td align="center"><?= date('d/m/Y', strtotime($row['overtime_date'])) ?></td>
                    <td><?= htmlspecialchars($row['reason']) ?></td>

                    <!-- STATUS -->
                    <td align="center">
                        <?php
                        if ($row['status'] == 'approved') {
                            echo "<b style='color:green;'>Approved ✅</b>";
                        } elseif ($row['status'] == 'canceled') {
                            echo "<b style='color:red;'>Canceled ❌</b>";
                        } elseif (strpos($row['status'], 'pending') !== false) {
                            echo "<b style='color:orange;'>Proses Approval</b>";
                        } else {
                            echo "<b style='color:red;'>Rejected ❌</b>";
                        }
                        ?>
                    </td>

                    <!-- REALISASI -->
                    <td align="center">
                        <?php if ($row['status'] == 'approved'): ?>
                            <?php if ($row['is_realized'] == 0): ?>
                                <a href="form-realisasi.php?id=<?= $row['id'] ?>"
                                   style="background:#28a745;color:#fff;padding:5px 10px;
                                   border-radius:4px;text-decoration:none;font-size:11px;">
                                   Isi Realisasi
                                </a>
                            <?php else: ?>
                                <span style="color:green;font-weight:bold;">Terkirim ke SDI ✅</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <small style="color:#aaa;">Menunggu Approve</small>
                        <?php endif; ?>
                    </td>

                    <!-- AKSI -->
                    <td align="center">
                        <?php if (strpos($row['status'], 'pending') !== false): ?>
                            <a href="edit-lembur.php?id=<?= $row['id'] ?>"
                               style="background:#007bff;color:#fff;padding:4px 8px;
                               border-radius:4px;text-decoration:none;font-size:11px;">
                               Edit
                            </a>

                            <a href="?cancel=<?= $row['id'] ?>"
                               onclick="return confirm('Yakin ingin membatalkan lembur ini?')"
                               style="background:#dc3545;color:#fff;padding:4px 8px;
                               border-radius:4px;text-decoration:none;font-size:11px;margin-left:5px;">
                               Batal
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
