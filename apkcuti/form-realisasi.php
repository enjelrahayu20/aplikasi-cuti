<?php
include 'layouts/header.php';
$id = $_GET['id'];
$userid = $_SESSION['uid'];

// Pastikan data ada dan sudah Approved
$q = mysqli_query($conn, "SELECT * FROM overtime_request WHERE id='$id' AND userid='$userid' AND status='approved'");
$data = mysqli_fetch_assoc($q);
if (!$data) { echo "<script>location.href='riwayat-lembur.php';</script>"; exit; }

if (isset($_POST['submit_realisasi'])) {
    $j_mulai   = $_POST['jam_mulai'];
    $j_selesai = $_POST['jam_selesai'];
    $laporan   = mysqli_real_escape_string($conn, $_POST['hasil_kerja']);

    mysqli_query($conn, "UPDATE overtime_request SET 
        is_realized = 1, jam_mulai = '$j_mulai', jam_selesai = '$j_selesai', 
        realization_details = '$laporan', realized_at = NOW() 
        WHERE id = '$id'");

    echo "<script>alert('Laporan terkirim ke SDI!'); window.location.href='riwayat-lembur.php';</script>";
}
?>

<div class="box w-30" style="max-width: 500px; margin: 20px auto; border-top: 5px solid #28a745;">
    <div class="box-header"><b>Realisasi Lembur (Kirim ke SDI)</b></div>
    <div class="box-content">
        <p>Tanggal: <b><?= date('d M Y', strtotime($data['overtime_date'])) ?></b></p>
        <form method="post">
            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                <div style="flex: 1;"><label>Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
                <div style="flex: 1;"><label>Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" required></div>
            </div>
            <div class="form-group"><label>Laporan Hasil Kerja</label>
                <textarea name="hasil_kerja" rows="4" class="form-control" required placeholder="Apa yang diselesaikan?"></textarea>
            </div>
            <button type="submit" name="submit_realisasi" style="width: 100%; padding: 12px; background: #28a745; color: white; border: none; margin-top: 15px; cursor: pointer;">Kirim ke SDI</button>
        </form>
    </div>
</div>