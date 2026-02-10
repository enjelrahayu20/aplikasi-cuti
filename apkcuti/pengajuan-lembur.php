<?php
include 'layouts/header.php';

if (!isset($_SESSION['logged_in'])) { 
    header("Location: login.php"); 
    exit; 
}

$userid    = $_SESSION['uid'];
$role      = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
$user_dept = $_SESSION['department'] ?? ''; // Mengambil departemen dari session

if (isset($_POST['simpan'])) {
    $overtime_date = $_POST['overtime_date'];
    $reason        = mysqli_real_escape_string($conn, $_POST['reason']);
    $hari_ini      = date('Y-m-d');

    //  Minimal H-1
    if ($overtime_date <= $hari_ini) {
        echo "<script>alert('Gagal! Pengajuan minimal H-1.'); history.back();</script>"; 
        exit;
    }

    //  Wajib Hari Libur (Sabtu/Minggu/Tanggal Merah)
    $day_no = date('N', strtotime($overtime_date));
    $qLibur = mysqli_query($conn, "SELECT holiday_name FROM public_holiday WHERE holiday_date = '$overtime_date'");
    $is_holiday = mysqli_num_rows($qLibur) > 0;

    if ($day_no < 6 && !$is_holiday) {
        echo "<script>alert('Gagal! Lembur hanya diperbolehkan pada akhir pekan (Sabtu/Minggu) atau Tanggal Merah.'); history.back();</script>"; 
        exit;
    }

    // Validasi Cek Double Booking Lembur
    $cekLembur = mysqli_query($conn, "SELECT id FROM overtime_request WHERE userid = '$userid' AND overtime_date = '$overtime_date' AND status != 'rejected'");
    if (mysqli_num_rows($cekLembur) > 0) {
        echo "<script>alert('Gagal! Anda sudah mengajukan lembur untuk tanggal tersebut.'); history.back();</script>";
        exit;
    }

    /* ==================================================
       PENENTUAN STATUS AWAL (ESTAFET APPROVAL)
    ===================================================== */
    // Alur: User -> Manajer Dept -> Kadev Dept -> SDM
    if ($role == 'user' || $role == 'karyawan') {
        $status_awal = 'pending_manajer';
        $pesan = 'Menunggu persetujuan Manajer ' . $user_dept;
    } elseif ($role == 'manajer') {
        $status_awal = 'pending_kadev';
        $pesan = 'Menunggu persetujuan Kadev ' . $user_dept;
    } elseif ($role == 'kadev') {
        $status_awal = 'pending_sdm';
        $pesan = 'Menunggu persetujuan SDM';
    } elseif ($role == 'sdm' || $role == 'admin') {
        $status_awal = 'approved';
        $pesan = 'Otomatis Disetujui';
    } else {
        $status_awal = 'pending_manajer';
        $pesan = 'Menunggu persetujuan';
    }

    // Menyertakan department dalam insert agar bisa difilter di halaman approval
    $query = "INSERT INTO overtime_request (userid, department, overtime_date, reason, status) 
              VALUES ('$userid', '$user_dept', '$overtime_date', '$reason', '$status_awal')";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Berhasil! $pesan'); window.location.href='riwayat-lembur.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan data ke database.');</script>";
    }
}
?>

<div class="box w-30" style="max-width: 500px; margin: 20px auto; border-top: 5px solid #FF5E0E; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
    <div class="box-header" style="background: #fff; padding: 15px; border-bottom: 1px solid #eee;">
        <b>Form Pengajuan Lembur</b><br>
        <small style="color: #666;">Khusus Hari Libur & Akhir Pekan (Dept: <?= htmlspecialchars($user_dept) ?>)</small>
    </div>
    <div class="box-content" style="padding: 20px;">
        <form method="post">
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tanggal Lembur</label>
                <input type="date" name="overtime_date" class="form-control" required 
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>" 
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                <small style="color: #e67e22;">*Minimal H-1 dari tanggal hari ini.</small>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tugas / Pekerjaan</label>
                <textarea name="reason" rows="4" class="form-control" placeholder="Jelaskan detail pekerjaan yang akan dilakukan..." required 
                          style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; resize: none;"></textarea>
            </div>
            
            <button type="submit" name="simpan" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #FF914D, #FF5E0E); color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.3s;">
                Kirim Pengajuan Lembur
            </button>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>