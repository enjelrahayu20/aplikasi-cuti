<?php
include 'layouts/header.php';

if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit;
}

$userid = $_SESSION['uid'];
$role   = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';


if (!isset($_SESSION['department']) || empty($_SESSION['department'])) {
    $q_dept = mysqli_query($conn, "SELECT department FROM users WHERE id = '$userid'");
    $row_dept = mysqli_fetch_assoc($q_dept);
    $_SESSION['department'] = $row_dept['department'] ?? '';
}
$user_dept = $_SESSION['department'];

if ($role == 'manajer') {
    $status_target = "lr.status = 'pending_manajer' AND u.department = '$user_dept'";
} elseif ($role == 'kadev') {
    $status_target = "lr.status = 'pending_kadev' AND u.department = '$user_dept'";
} elseif ($role == 'sdm' || $role == 'admin') {
    $status_target = "lr.status = 'pending_sdm'";
} else {
    echo "<div class='alert alert-danger'>Anda tidak memiliki akses ke halaman ini.</div>";
    include 'layouts/footer.php';
    exit;
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];
    $note = isset($_POST['keterangan']) ? mysqli_real_escape_string($conn, $_POST['keterangan']) : '';

    if ($action == 'approve') {
        $next_status = '';
        if ($role == 'manajer') $next_status = 'pending_kadev';
        elseif ($role == 'kadev') $next_status = 'pending_sdm';
        elseif ($role == 'sdm' || $role == 'admin') $next_status = 'approved';

        if ($next_status != '') {
            mysqli_query($conn, "UPDATE overtime_request SET status = '$next_status' WHERE id = '$id'");
            echo "<script>alert('Berhasil Disetujui!'); window.location.href='approval-lembur.php';</script>";
            exit;
        }
    } elseif ($action == 'reject') {
        mysqli_query($conn, "UPDATE overtime_request SET status = 'rejected', keterangan_atasan = '$note' WHERE id = '$id'");
        echo "<script>alert('Pengajuan Ditolak!'); window.location.href='approval-lembur.php';</script>";
        exit;
    }
}


$sql = "SELECT lr.*, u.name as nama_karyawan, u.department as dept_karyawan 
        FROM overtime_request lr
        JOIN users u ON lr.userid = u.id
        WHERE ($status_target) 
        AND lr.userid != '$userid'
        ORDER BY lr.overtime_date ASC";

$query = mysqli_query($conn, $sql);
?>

<div class="box">
    <div class="box-header" style="background: #2c3e50; color: white; padding: 15px; display: flex; justify-content: space-between;">
        <span><b>Persetujuan Lembur</b></span>
        <span>Role: <?= ucfirst($role) ?> | Dept: <?= $user_dept ?: '<span style="color:yellow;">Tidak Terdeteksi</span>' ?></span>
    </div>
    
    <div class="box-content" style="padding: 20px;">
        <?php if (empty($user_dept) && ($role == 'manajer' || $role == 'kadev')): ?>
            <div style="background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <b>Peringatan:</b> Departemen Anda tidak terdeteksi di sistem. Data tidak akan muncul. Hubungi Admin untuk cek kolom <i>department</i> di tabel users.
            </div>
        <?php endif; ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr style="background: #f8f9fa;">
                    <th width="5%">No</th>
                    <th width="20%">Nama / Dept</th>
                    <th width="15%">Tanggal Lembur</th>
                    <th width="35%">Tugas Pekerjaan</th>
                    <th width="25%">Aksi</th>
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
                    <td>
                        <b><?= htmlspecialchars($row['nama_karyawan']) ?></b><br>
                        <small style="color: #2980b9;"><?= htmlspecialchars($row['dept_karyawan']) ?></small>
                    </td>
                    <td align="center"><b><?= date('d M Y', strtotime($row['overtime_date'])) ?></b></td>
                    <td><em>"<?= htmlspecialchars($row['reason']) ?>"</em></td>
                    <td align="center">
                        <div style="display: flex; gap: 5px; justify-content: center;">
                            <a href="?action=approve&id=<?= $row['id'] ?>" 
                               onclick="return confirm('Setujui lembur ini?')"
                               style="background: #27ae60; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 11px;">
                                APPROVE
                            </a>
                            <button onclick="showRejectBox(<?= $row['id'] ?>)"
                               style="background: #e74c3c; color: white; padding: 8px 12px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px;">
                                REJECT
                            </button>
                        </div>
                    </td>
                </tr>
                <tr id="reject-row-<?= $row['id'] ?>" style="display:none; background: #fff5f5;">
                    <td colspan="5">
                        <form method="post" action="?action=reject&id=<?= $row['id'] ?>" style="display: flex; gap: 10px; align-items: center; padding: 5px;">
                            <span style="font-weight: bold; color: #c0392b;">Alasan Tolak:</span>
                            <input type="text" name="keterangan" placeholder="Berikan alasan mengapa ditolak..." required style="flex-grow: 1; padding: 8px; border: 1px solid #ddd;">
                            <button type="submit" style="background: #c0392b; color: white; border: none; padding: 8px 15px; cursor: pointer; border-radius: 4px;">Kirim Penolakan</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="5" align="center" style="padding: 40px; color: #95a5a6;">
                        <img src="https://cdn-icons-png.flaticon.com/512/7466/7466140.png" width="50" style="opacity: 0.3;"><br><br>
                        Belum ada antrian pengajuan lembur untuk departemen <b><?= $user_dept ?></b>.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function showRejectBox(id) {
    var row = document.getElementById('reject-row-' + id);
    if(row.style.display === 'none') {
        row.style.display = 'table-row';
    } else {
        row.style.display = 'none';
    }
}
</script>

<?php include 'layouts/footer.php'; ?>