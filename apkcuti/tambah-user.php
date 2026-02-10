<?php
    include 'layouts/header.php';

    if(isset($_POST['simpan'])){
        $name       = $_POST['name'];
        $username   = $_POST['username'];
        $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role       = $_POST['role'];
        $department = $_POST['department']; // Ambil data departemen dari form

        // Menambahkan kolom department ke dalam query insert
        $query_insert = "insert into users (name, username, password, role, department) values ('$name', '$username', '$password', '$role', '$department')";
        $run_query_insert = mysqli_query($conn, $query_insert);

        if($run_query_insert){
            echo "<script>
                    alert('Data berhasil disimpan');
                    window.location.href='users.php'
                </script>";
        } else {
            echo "<script>
                    alert('Data gagal disimpan');
                </script>";
        }
    }

    // Daftar departemen yang sama dengan edit-user
    $list_dept = ['SDI', 'Teknologi Informasi', 'SUM', 'Pengembangan Bisnis', 'AUM', 'Kepatuhan', 'Sisdur', 'Manajemen Risiko', 'PAK'];
?>

<div class="box w-30">
    <div class="box-header">
        <b>Tambah User</b>
    </div>

    <div class="box-content">
        <form action="" method="post">
            <div class="form-group">
                <label>Nama</label>
                <input type="text" name="name" placeholder="Masukkan nama" required>
            </div>
            
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
            </div>
            
            <div class="form-group">
                <label>Role</label>
                <select name="role" required>
                    <option value="">Pilih Role</option>
                    <option value="admin">admin</option>
                    <option value="user">user</option>
                    <option value="manajer">manajer</option>
                    <option value="kadev">kadev</option>
                </select>
            </div>

            <div class="form-group">
                <label>Departemen</label>
                <select name="department" required>
                    <option value="">Pilih Departemen</option>
                    <?php foreach($list_dept as $dept): ?>
                        <option value="<?= $dept ?>"><?= $dept ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="button" onclick="window.location.href='users.php'" class="btn btn-light">Kembali</button>
            <button type="submit" name="simpan" class="btn btn-dark">Simpan</button>
        </form>
    </div>
</div>  

<?php include 'layouts/footer.php' ?>