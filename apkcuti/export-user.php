<?php
    session_start();
    include 'config/db.php'; // Sesuaikan path config Anda

    if(!isset($_SESSION['logged_in'])){
        exit("Akses Ditolak");
    }

    $keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Data_User_".date('Ymd').".xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    $sql = "SELECT * FROM users WHERE 1=1";
    if($keyword != '') {
        $sql .= " AND (name LIKE '%$keyword%' OR department LIKE '%$keyword%' OR username LIKE '%$keyword%')";
    }
    $sql .= " ORDER BY department ASC, name ASC";
    $query = mysqli_query($conn, $sql);
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="5" style="background: #f4f4f4; height: 30px;">DATA USER</th>
        </tr>
        <tr style="background: #ccc; font-weight: bold;">
            <th>No</th>
            <th>Nama</th>
            <th>Username</th>
            <th>Role</th>
            <th>Departemen</th>
        </tr>
    </thead>
    <tbody>
        <?php 
            $no = 1;
            while($row = mysqli_fetch_array($query)): 
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $row['name'] ?></td>
            <td><?= $row['username'] ?></td>
            <td style="text-transform: capitalize;"><?= $row['role'] ?></td>
            <td><?= !empty($row['department']) ? $row['department'] : '-' ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>