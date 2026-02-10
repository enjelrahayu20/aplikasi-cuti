<?php
    include 'layouts/header.php';

    // Fungsi bantuan (diletakkan di atas agar bisa langsung digunakan)
    function escape_input($str, $conn) {
        return mysqli_real_escape_string($conn, $str);
    }

    /* ==============================
        PROSES HAPUS USER
    ================================ */
    if(isset($_GET['hapus-user'])){
        $id = escape_input($_GET['hapus-user'], $conn);
        $query_delete = "DELETE FROM users WHERE id = '$id'";
        $run_query_delete = mysqli_query($conn, $query_delete);
        
        if($run_query_delete){
            echo "<script>alert('Hapus berhasil'); window.location.href='users.php';</script>";
        }
    }

    // Menangani Keyword Pencarian
    $keyword = isset($_GET['q']) ? escape_input($_GET['q'], $conn) : '';
?>

<div class="box">
    <div class="box-header">
        <b>Data User</b>
    </div>

    <div class="box-content">
        <div style="display: flex; justify-content: space-between; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <div>
                <a href="tambah-user.php" style="padding: 8px 15px; background: #5cb85c; color: #fff; text-decoration: none; border-radius: 4px;">+ Tambah Data</a>
                <a href="export-user.php?q=<?= urlencode($keyword) ?>" style="padding: 8px 15px; background: #337ab7; color: #fff; text-decoration: none; border-radius: 4px;">Export Excel</a>
            </div>
            
            <form method="get" action="">
                <input type="text" name="q" placeholder="Cari nama/departemen..." value="<?= htmlspecialchars($keyword) ?>" style="padding: 7px; border: 1px solid #ccc; border-radius: 4px;">
                <button type="submit" style="padding: 7px 15px; cursor: pointer;">Cari</button>
                <?php if($keyword != ''): ?>
                    <a href="users.php" style="font-size: 12px; color: red; margin-left: 5px;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="box-table" style="overflow-x: auto;">
            <table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse: collapse;">
                <thead>
                    <tr style="background: #f4f4f4; font-weight: bold;">
                        <td width="50">No</td>
                        <td>Nama</td>
                        <td>Username</td>
                        <td>Role</td>
                        <td>Departemen</td> 
                        <td width="150">Aksi</td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $sql = "SELECT * FROM users WHERE 1=1";
                        if($keyword != '') {
                            $sql .= " AND (name LIKE '%$keyword%' OR department LIKE '%$keyword%' OR username LIKE '%$keyword%')";
                        }
                        $sql .= " ORDER BY department ASC, name ASC";
                        
                        $run_query_get_data = mysqli_query($conn, $sql);
                        $no = 1;

                        if(mysqli_num_rows($run_query_get_data) > 0):
                            while($row = mysqli_fetch_array($run_query_get_data)):
                    ?>
                    <tr>
                        <td align="center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><span style="text-transform: capitalize;"><?= $row['role'] ?></span></td>
                        <td><?= !empty($row['department']) ? htmlspecialchars($row['department']) : '-' ?></td>
                        <td align="center">
                            <a href="edit-user.php?id=<?= $row['id'] ?>" style="color: #337ab7;">Edit</a> | 
                            <a href="?hapus-user=<?= $row['id'] ?>" style="color: #d9534f;" onclick="return confirm('Yakin hapus <?= $row['name'] ?>?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" align="center">Data tidak ditemukan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>