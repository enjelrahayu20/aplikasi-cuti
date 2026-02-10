<?php
include 'layouts/header.php';

$userid_login = $_SESSION['uid'];
if (!isset($_SESSION['department'])) {
    $q_res = mysqli_query($conn, "SELECT department FROM users WHERE id = '$userid_login'");
    $d_res = mysqli_fetch_assoc($q_res);
    $_SESSION['department'] = $d_res['department'];
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
$user_dept = $_SESSION['department'] ?? ''; 

// APPROVAL
if (isset($_POST['submit_approval'])) {
    $id = $_POST['id'];
    $action = $_POST['status_action'];
    $note = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $q = mysqli_query($conn, "SELECT status FROM leave_request WHERE id='$id'");
    $current = mysqli_fetch_assoc($q)['status'];

    if ($action == 'approved') {
        switch($current) {
            case 'pending_manajer': $next = 'pending_kadev'; break;
            case 'pending_kadev':   $next = 'pending_sdm'; break;
            case 'pending_sdm':     $next = 'approved'; break;
            default: $next = $current;
        }
    } else {
        $next = 'rejected';
    }

    mysqli_query($conn, "UPDATE leave_request SET status='$next', keterangan='$note' WHERE id='$id'");
    echo "<script>alert('Berhasil diproses!'); window.location.href='approval-cuti.php';</script>";
}

if ($role == 'manajer') {
    $where_status = "lr.status='pending_manajer' AND u.department = '$user_dept'";
} elseif ($role == 'kadev') {
    $where_status = "lr.status='pending_kadev' AND u.department = '$user_dept'";
} elseif ($role == 'sdm' || $role == 'admin') {
    $where_status = "lr.status='pending_sdm'";
} else {
    $where_status = "1=0"; 
}


$query = "SELECT lr.*, u.name as pemohon, u.department as dept_pemohon, ua.name as pengganti 
          FROM leave_request lr 
          INNER JOIN users u ON lr.userid = u.id 
          LEFT JOIN users ua ON lr.alternate_userid = ua.id 
          WHERE ($where_status) AND lr.userid != '$userid_login'
          ORDER BY lr.id DESC";

$run = mysqli_query($conn, $query);


?>

<div class="box">
    <div class="box-header" style="background: #34495e; color: white; padding: 15px;">
        <b>Persetujuan Cuti (Role: <?= ucfirst($role) ?> | Dept: <?= $user_dept ?>)</b>
    </div>
    <div class="box-content" style="padding: 20px;">
        <?php if($user_dept == ''): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 10px; border-radius: 5px;">
                ⚠️ <b>Warning:</b> Departemen Anda tidak terdeteksi. Silakan relogin atau cek data user Anda.
            </div>
        <?php endif; ?>

        <table border="1" width="100%" style="border-collapse:collapse;" cellpadding="12">
            <thead>
                <tr style="background:#f4f4f4;">
                    <th>Pemohon</th>
                    <th>Departemen</th>
                    <th>Periode</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($run) > 0): while($row = mysqli_fetch_assoc($run)): ?>
                <tr>
                    <td><b><?= $row['pemohon'] ?></b></td>
                    <td><?= $row['dept_pemohon'] ?></td>
                    <td><?= $row['start_date'] ?> s/d <?= $row['end_date'] ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="status_action" id="act_<?= $row['id'] ?>">
                            <input type="text" name="keterangan" placeholder="Catatan...">
                            <button type="submit" name="submit_approval" onclick="document.getElementById('act_<?= $row['id'] ?>').value='approved'">Setuju</button>
                            <button type="submit" name="submit_approval" onclick="document.getElementById('act_<?= $row['id'] ?>').value='rejected'">Tolak</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="4" align="center">Tidak ada data untuk departemen <?= $user_dept ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>