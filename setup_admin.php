<?php
// Script untuk membuat akun admin
// Hapus file ini setelah setup selesai untuk keamanan

include_once 'includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Cek apakah username sudah ada
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Username sudah ada. Gunakan username lain atau update role di database.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', 'admin')";
        if (mysqli_query($conn, $sql)) {
            $success = "Akun admin berhasil dibuat! Username: $username";
        } else {
            $error = "Gagal membuat akun admin.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Setup Admin</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="register-container">
        <h2>Setup Akun Admin</h2>
        <?php if (isset($error)) echo "<p class='error-message'>$error</p>"; ?>
        <?php if (isset($success)) echo "<p class='success-message'>$success</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username Admin" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit">Buat Akun Admin</button>
        </form>
        <p><a href="index.php">Kembali ke Login</a></p>
    </div>
</body>
</html>
