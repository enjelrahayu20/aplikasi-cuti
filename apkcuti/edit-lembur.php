<?php
include 'layouts/header.php';

if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}

$userid = $_SESSION['uid'];
$role   = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

/* ===============================
   VALIDASI ID
================================ */
if (!isset($_GET['id'])) {
    header("Location: riwayat-lembur.php");
    exit;
}

$id = intval($_GET['id']);

/* ===============================
   AMBIL DATA LEMBUR
   (HANYA BOLEH EDIT JIKA PENDING)
================================ */
$q = mysqli_query($conn, "
    SELECT * FROM overtime_request 
    WHERE id = '$id'
    AND userid = '$userid'
    AND status LIKE '%pending%'
");

$data = mysqli_fetch_assoc($q);

if (!$data) {
    echo "<script>
        alert('Data lembur tidak ditemukan atau sudah diproses');
        window.location='riwayat-lembur.php';
    </script>";
    exit;
}

/* ===============================
   PROSES SIMPAN PERUBAHAN
================================ */
if (isset($_POST['simpan'])) {
    $overtime_date = $_POST['overtime_date'];
    $reason        = mysqli_real_escape_string($conn, $_POST['reason']);

    mysqli_query($conn, "
        UPDATE overtime_request 
        SET overtime_date = '$overtime_date',
            reason = '$reason'
        WHERE id = '$id'
        AND userid = '$userid'
        AND status LIKE '%pending%'
    ");

    echo "<script>
        alert('Data lembur berhasil diperbarui');
        window.location='riwayat-lembur.php';
    </script>";
    exit;
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<div class="box" style="max-width: 850px; margin: 20px auto; border-top: 5px solid #FF5E0E; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px;">
    
    <!-- HEADER -->
    <div class="box-header" style="padding: 20px; background: #fdfdfd; border-bottom: 1px solid #eee;">
        <h3 style="margin:0;">Edit Pengajuan Lembur</h3>
        <p style="margin: 5px 0 0; color: #7f8c8d; font-size: 13px;">
            Perubahan hanya dapat dilakukan selama status masih <b>Pending</b>.
        </p>
    </div>

    <!-- CONTENT -->
    <div class="box-content" style="padding: 30px;">
        <form method="post">

            <div style="display:flex; gap:20px; margin-bottom:20px;">
                <div style="flex:1;">
                    <label style="font-weight:bold;">Tanggal Lembur</label>
                    <input type="text"
                           name="overtime_date"
                           id="overtime_date"
                           value="<?= $data['overtime_date'] ?>"
                           required
                           class="form-control"
                           style="width:100%; padding:10px; margin-top:8px; background:#fff;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:25px;">
                <label style="font-weight:bold;">Pekerjaan / Alasan Lembur</label>
                <textarea name="reason"
                          rows="4"
                          required
                          class="form-control"
                          style="width:100%; padding:10px; margin-top:8px; resize:none;"
                          placeholder="Tuliskan detail pekerjaan lembur..."><?= htmlspecialchars($data['reason']) ?></textarea>
            </div>

            <div style="background:#e8f4fd; color:#0c5460; padding:15px; border-radius:5px; margin-bottom:20px; font-size:13px;">
                <strong>Info:</strong> Jika pengajuan sudah disetujui atasan, data tidak dapat diubah kembali.
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit"
                        name="simpan"
                        style="flex:1; padding:15px; background:#FF5E0E; color:#fff;
                               border:none; border-radius:5px; font-weight:bold;
                               cursor:pointer; font-size:16px;">
                    Simpan Perubahan
                </button>

                <a href="riwayat-lembur.php"
                   style="flex:1; text-align:center; padding:15px; background:#6c757d; color:#fff;
                          border-radius:5px; font-weight:bold; text-decoration:none; font-size:16px;">
                    Kembali
                </a>
            </div>

        </form>
    </div>
</div>

<script>
    flatpickr("#overtime_date", {
        dateFormat: "Y-m-d",
        locale: { firstDayOfWeek: 1 }
    });
</script>

<?php include 'layouts/footer.php'; ?>
