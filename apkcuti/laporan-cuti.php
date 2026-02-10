<?php
include 'layouts/header.php';

/* ========================================
   LOGIK FILTER & SEARCH
   ======================================== */
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search_name   = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

/* PROSES APPROVE / REJECT */
if(isset($_GET['confirm'])){
    $confirm = $_GET['confirm'];
    $id      = $_GET['id'];
    $status  = ($confirm == 'approve') ? 'approved' : 'rejected';

    $query_update = "UPDATE leave_request SET status='$status' WHERE id='$id'";
    $run_query_update = mysqli_query($conn, $query_update);

    if($run_query_update){
        echo "<script>alert('Proses berhasil'); window.location.href='laporan-cuti.php';</script>";
    }
}
?>

<div class="box">
    <div class="box-header">
        <b>Laporan Pengajuan Cuti</b>
    </div>

    <div class="box-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <form method="GET" action="" style="display: flex; gap: 8px;">
                <input type="text" name="q" placeholder="Cari Nama/Departemen..." 
                       value="<?= htmlspecialchars($search_name) ?>" 
                       style="padding: 6px 10px; border: 1px solid #ccc; border-radius: 4px; width: 200px;">

                <select name="status" style="padding: 6px; border: 1px solid #ccc; border-radius: 4px;">
                    <option value="">-- Semua Status --</option>
                    <option value="approved" <?= $filter_status == 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="rejected" <?= $filter_status == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Pending</option>
                </select>

                <button type="submit" style="padding: 6px 15px; background: #333; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                    Cari & Filter
                </button>

                <?php if($filter_status != '' || $search_name != ''): ?>
                    <a href="laporan-cuti.php" style="align-self: center; font-size: 12px; color: red; text-decoration: none;">Reset</a>
                <?php endif; ?>
            </form>

            <a href="export-laporan-cuti.php?status=<?= $filter_status ?>&q=<?= urlencode($search_name) ?>" 
               style="padding: 8px 15px; background: #28a745; color: #fff; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: bold;">
               📥 Export Excel
            </a>
        </div>

        <table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr style="background: #f4f4f4; font-weight: bold; text-align: center;">
                    <td>No</td>
                    <td>Nama</td>
                    <td>Departemen</td> <td>Tgl Pengajuan</td>
                    <td>Jenis Cuti</td>
                    <td>Mulai</td>
                    <td>Selesai</td>
                    <td>Total</td>
                    <td>Alasan</td>
                    <td>Status</td>
                </tr>
            </thead>
            <tbody>
            <?php
                // Bangun Query sesuai Filter
                $where_clauses = ["u.role != 'admin'"];
                if($filter_status != '') { $where_clauses[] = "lr.status = '$filter_status'"; }
                if($search_name != '')   { 
                    $where_clauses[] = "(u.name LIKE '%$search_name%' OR u.department LIKE '%$search_name%')"; 
                }

                $where_sql = " WHERE " . implode(" AND ", $where_clauses);

                // Perhatikan penambahan u.department di SELECT
                $query_get_data = "
                    SELECT lr.*, u.name, u.department 
                    FROM leave_request lr
                    LEFT JOIN users u ON lr.userid = u.id
                    $where_sql
                    ORDER BY lr.created_at DESC
                ";

                $run_query_get_data = mysqli_query($conn, $query_get_data);
                $no = 1;

                if(mysqli_num_rows($run_query_get_data) > 0):
                    while($row = mysqli_fetch_assoc($run_query_get_data)):
                ?>
                    <tr>
                        <td align="center"><?= $no++ ?></td>
                        <td><b><?= $row['name'] ?></b></td>
                        <td align="center"><?= $row['department'] ?></td> <td align="center"><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                        <td align="center"><?= $row['leave_type'] ?></td>
                        <td align="center"><?= $row['start_date'] ?></td>
                        <td align="center"><?= $row['end_date'] ?></td>
                        <td align="center"><?= $row['total_days'] ?> hari</td>
                        <td><?= $row['reason'] ?></td>
                        <td align="center">
                            <?php
                            if($row['status'] == 'approved') echo "<b style='color:green'>Approved</b>";
                            elseif($row['status'] == 'rejected') echo "<b style='color:red'>Rejected</b>";
                            else echo "<b style='color:orange'>Pending</b>";
                            ?>
                        </td>
                    </tr>
                <?php 
                    endwhile; 
                else:
                    echo "<tr><td colspan='10' align='center'>Tidak ada data pengajuan.</td></tr>";
                endif;
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layouts/footer.php' ?>