<?php
include 'layouts/header.php';

if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}

$userid = $_SESSION['uid'];
$role   = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

// AMBIL DATA USER (Dept & Role)
$q_me = mysqli_query($conn, "SELECT department, role FROM users WHERE id = '$userid'");
$me   = mysqli_fetch_assoc($q_me);
$user_dept = $me['department'] ?? '';
$user_role_raw = $me['role'] ?? '';

// AMBIL TANGGAL DI MANA USER JADI PENGGANTI (Untuk di-block)
$q_blocked = mysqli_query($conn, "SELECT start_date, end_date FROM leave_request WHERE alternate_userid = '$userid' AND status != 'rejected'");
$blocked_dates = [];
while ($row = mysqli_fetch_assoc($q_blocked)) {
    $blocked_dates[] = ["from" => $row['start_date'], "to" => $row['end_date']];
}

// QUERY REKAN PENGGANTI (Satu Dept & Satu Role)
$sql_alt = "SELECT id, name FROM users 
            WHERE LOWER(TRIM(department)) = LOWER(TRIM('$user_dept')) 
            AND LOWER(TRIM(role)) = LOWER(TRIM('$user_role_raw')) 
            AND id != '$userid' ORDER BY name ASC";
$qAlternate = mysqli_query($conn, $sql_alt);

// PROSES SIMPAN
if (isset($_POST['simpan'])) {
    $leave_type       = $_POST['leave_type'];
    $start_date       = $_POST['start_date'];
    $end_date         = $_POST['end_date'];
    $reason           = mysqli_real_escape_string($conn, $_POST['reason']);
    $alternate_userid = $_POST['alternate_userid'];

    // Validasi PHP: Cek bentrok jadwal (Cuti sendiri ATAU sedang jadi pengganti)
    $cekBentrok = mysqli_query($conn, "SELECT id FROM leave_request 
        WHERE (userid = '$userid' OR alternate_userid = '$userid') 
        AND status != 'rejected' 
        AND ('$start_date' <= end_date AND '$end_date' >= start_date)");

    if (mysqli_num_rows($cekBentrok) > 0) {
        echo "<script>alert('Gagal! Tanggal tersebut bentrok dengan jadwal cuti Anda atau jadwal Anda sebagai Rekan Pengganti.'); history.back();</script>";
        exit;
    }

    // Alur Status Approval
    if (in_array($role, ['user', 'karyawan'])) { $status_awal = 'pending_manajer'; }
    elseif ($role == 'manajer') { $status_awal = 'pending_kadev'; }
    elseif ($role == 'kadev') { $status_awal = 'pending_sdm'; }
    else { $status_awal = 'approved'; }

    $query = "INSERT INTO leave_request (userid, leave_type, start_date, end_date, reason, alternate_userid, status, department) 
              VALUES ('$userid', '$leave_type', '$start_date', '$end_date', '$reason', '$alternate_userid', '$status_awal', '$user_dept')";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Pengajuan berhasil dikirim!'); window.location.href='riwayat-cuti.php';</script>";
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<div class="box" style="max-width: 850px; margin: 20px auto; border-top: 5px solid #2c3e50; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px;">
    <div class="box-header" style="padding: 20px; background: #fdfdfd; border-bottom: 1px solid #eee;">
        <h3 style="margin:0;">Form Pengajuan Cuti</h3>
        <p style="margin: 5px 0 0; color: #7f8c8d; font-size: 13px;">Silakan isi formulir di bawah ini dengan lengkap.</p>
    </div>

    <div class="box-content" style="padding: 30px;">
        <form method="post">
            <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label style="font-weight:bold;">Jenis Cuti</label>
                    <select name="leave_type" class="form-control" required style="width:100%; padding:10px; margin-top:8px;">
                        <option value="Cuti Tahunan">Cuti Tahunan</option>
                        <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                        <option value="Cuti Menikah">Cuti Menikah</option>
                        <option value="Cuti Duka">Cuti Duka</option>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label style="font-weight:bold;">Rekan Pengganti</label>
                    <select name="alternate_userid" class="form-control" required style="width:100%; padding:10px; margin-top:8px;">
                        <option value="">-- Pilih Rekan (Satu Dept) --</option>
                        <?php while($alt = mysqli_fetch_assoc($qAlternate)) : ?>
                            <option value="<?= $alt['id'] ?>"><?= htmlspecialchars($alt['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label style="font-weight:bold;">Tanggal Mulai</label>
                    <input type="text" name="start_date" id="start_date" class="form-control" placeholder="Pilih Tanggal" required style="width:100%; padding:10px; margin-top:8px; background:#fff;">
                </div>
                <div style="flex: 1;">
                    <label style="font-weight:bold;">Tanggal Selesai</label>
                    <input type="text" name="end_date" id="end_date" class="form-control" placeholder="Pilih Tanggal" required style="width:100%; padding:10px; margin-top:8px; background:#fff;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label style="font-weight:bold;">Alasan / Keperluan</label>
                <textarea name="reason" rows="4" class="form-control" placeholder="Tuliskan detail alasan Anda..." required style="width:100%; padding:10px; margin-top:8px; resize:none;"></textarea>
            </div>

            <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px; font-size: 13px;">
                <strong>Perhatian:</strong> Tanggal di mana Anda bertugas sebagai <b>Rekan Pengganti</b> untuk staf lain otomatis diblokir oleh sistem dan tidak dapat dipilih.
            </div>

            <button type="submit" name="simpan" style="width:100%; padding:15px; background:#2c3e50; color:#fff; border:none; border-radius:5px; font-weight:bold; cursor:pointer; font-size:16px;">Kirim Pengajuan</button>
        </form>
    </div>
</div>

<script>
    // Data tanggal yang diblokir dari PHP
    const blockedDates = <?php echo json_encode($blocked_dates); ?>;

    const fpConfig = {
        dateFormat: "Y-m-d",
        disable: blockedDates, // Blokir tanggal saat jadi alternate
        locale: { firstDayOfWeek: 1 }
    };

    const startPicker = flatpickr("#start_date", fpConfig);
    const endPicker   = flatpickr("#end_date", fpConfig);

    // Validasi: Tanggal selesai tidak boleh sebelum tanggal mulai
    document.getElementById('start_date').addEventListener('change', function() {
        endPicker.set('minDate', this.value);
    });
</script>

<?php include 'layouts/footer.php'; ?>