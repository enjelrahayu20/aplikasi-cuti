<?php
include 'layouts/header.php';

/* ===============================
   1. CEK LOGIN
=============================== */
if (!isset($_SESSION['logged_in'])) {
    header("location: login.php");
    exit;
}

$userid = $_SESSION['uid'];
$role   = isset($_SESSION['role']) ? $_SESSION['role'] : '';

/* ===============================
   2. AMBIL DATA CUTI
=============================== */
if (!isset($_GET['id'])) {
    header("location: riwayat-cuti.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM leave_request WHERE id='$id' AND userid='$userid'");
$result = mysqli_fetch_object($q);

if (!$result) {
    header("location: riwayat-cuti.php");
    exit;
}

/* ===============================
   HANYA BISA EDIT JIKA STATUS PENDING MANAJER
=============================== */
if ($result->status != 'pending_manajer') {
    echo "<script>
        alert('Cuti tidak dapat diedit, hanya status pending_manajer yang bisa diubah');
        window.location='riwayat-cuti.php';
    </script>";
    exit;
}

/* ===============================
   3. AMBIL DATA ALTERNATE USER
=============================== */
$qAlternate = mysqli_query($conn, "SELECT id, name FROM users WHERE role = '$role' AND id != '$userid'");

/* ===============================
   4. PROSES SIMPAN EDIT
=============================== */
if (isset($_POST['simpan'])) {

    $leave_type       = $_POST['leave_type'];
    $start_date       = $_POST['start_date'];
    $end_date         = $_POST['end_date'];
    $reason           = mysqli_real_escape_string($conn, $_POST['reason']);
    $alternate_userid = $_POST['alternate_userid'];

    /* VALIDASI: TANGGAL SELESAI TIDAK BOLEH SEBELUM TANGGAL MULAI */
    if (strtotime($end_date) < strtotime($start_date)) {
        echo "<script>alert('Gagal! Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'); history.back();</script>";
        exit;
    }

    $active_status = "('pending_manajer', 'pending_kadev', 'pending_sdm', 'approved')";

    /* A. CEK DOUBLE BOOKING */
    $cekDouble = mysqli_query($conn, "
        SELECT id FROM leave_request 
        WHERE userid = '$userid' 
        AND id != '$id' 
        AND status IN $active_status
        AND (
            ('$start_date' BETWEEN start_date AND end_date)
            OR ('$end_date' BETWEEN start_date AND end_date)
            OR (start_date BETWEEN '$start_date' AND '$end_date')
        )
    ");

    if (mysqli_num_rows($cekDouble) > 0) {
        echo "<script>alert('Gagal! Anda sudah memiliki jadwal cuti lain di tanggal tersebut.'); history.back();</script>";
        exit;
    }

    /* B. HITUNG TOTAL HARI CUTI */
    $start = new DateTime($start_date);
    $end   = new DateTime($end_date);
    $end->modify('+1 day');
    $total_days = $start->diff($end)->days;

    /* C. CEK JATAH CUTI MAKSIMAL (16 HARI) */
    $jatah_cuti = 16;
    $tahun = date('Y', strtotime($start_date));

    $qCutiDiambil = mysqli_query($conn, "
        SELECT SUM(total_days) as cuti_diambil
        FROM leave_request
        WHERE userid = '$userid'
        AND status = 'approved'
        AND id != '$id'
        AND YEAR(start_date) = '$tahun'
    ");
    $dataCuti = mysqli_fetch_assoc($qCutiDiambil);
    $cuti_diambil = $dataCuti['cuti_diambil'] ?? 0;

    if (($cuti_diambil + $total_days) > $jatah_cuti) {
        echo "<script>alert('Gagal! Melebihi jatah cuti tahunan ($jatah_cuti hari). Terpakai: $cuti_diambil hari.'); history.back();</script>";
        exit;
    }

    /* D. UPDATE DATABASE */
    $update = mysqli_query($conn, "
        UPDATE leave_request SET
            leave_type = '$leave_type',
            start_date = '$start_date',
            end_date   = '$end_date',
            total_days = '$total_days',
            reason     = '$reason',
            alternate_userid = '$alternate_userid'
        WHERE id = '$id' AND userid = '$userid'
    ");

    if ($update) {
        echo "<script>alert('Pengajuan cuti berhasil diubah'); window.location='riwayat-cuti.php';</script>";
    } else {
        echo "<script>alert('Gagal mengubah cuti');</script>";
    }
}
?>

<div class="box w-30" style="max-width: 500px; margin: 20px auto; border-top: 5px solid #34495e;">
    <div class="box-header"><b>Edit Pengajuan Cuti</b></div>
    <div class="box-content">
        <form action="" method="post">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>Pengganti (Alternate)</label>
                <select name="alternate_userid" required style="width: 100%; padding: 8px;">
                    <option value="">Pilih Pengganti</option>
                    <?php while($alt = mysqli_fetch_assoc($qAlternate)) { ?>
                        <option value="<?= $alt['id']; ?>" <?= ($result->alternate_userid == $alt['id']) ? 'selected' : '' ?>>
                            <?= $alt['name']; ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label>Jenis Cuti</label>
                <select name="leave_type" required style="width: 100%; padding: 8px;">
                    <?php 
                    $types = ["Cuti Tahunan", "Cuti Sakit", "Cuti Melahirkan", "Cuti Menikah", "Cuti Duka"];
                    foreach($types as $t) {
                        $sel = ($result->leave_type == $t) ? 'selected' : '';
                        echo "<option value='$t' $sel>$t</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label>Tanggal Mulai </label>
                <input type="date" name="start_date" id="start_date" value="<?= $result->start_date ?>" required style="width: 100%; padding: 8px;">
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label>Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" value="<?= $result->end_date ?>" required style="width: 100%; padding: 8px;">
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label>Alasan</label>
                <textarea name="reason" rows="3" required style="width: 100%; padding: 8px; resize: none;"><?= $result->reason ?></textarea>
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="button" onclick="window.location.href='riwayat-cuti.php'" class="btn btn-light" style="flex: 1; padding: 10px; cursor: pointer;">Kembali</button>
                <button type="submit" name="simpan" class="btn btn-dark" style="flex: 1; padding: 10px; cursor: pointer; background: #34495e; color: white; border: none; font-weight: bold;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');

    // Fungsi untuk mengatur batas minimal tanggal selesai
    function updateMinEndDate() {
        endDateInput.min = startDateInput.value;
        if (endDateInput.value && endDateInput.value < startDateInput.value) {
            endDateInput.value = startDateInput.value;
        }
    }

    // Jalankan saat pertama kali halaman dimuat (agar input yang sudah ada tervalidasi)
    updateMinEndDate();

    // Jalankan setiap kali tanggal mulai diubah
    startDateInput.addEventListener('change', updateMinEndDate);
</script>

<?php include 'layouts/footer.php'; ?>

<?php include 'layouts/footer.php'; ?>