<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
include_once '../includes/koneksi.php';

$action = $_GET['action'] ?? 'dashboard';

switch ($action) {
    case 'dashboard':
        $sql = "SELECT * FROM products ORDER BY id DESC";
        $result = mysqli_query($conn, $sql);
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Admin Dashboard</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="admin-header">
                <h1>Admin Dashboard</h1>
                <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                <a href="admin.php?action=add" class="btn-primary">Tambah Produk</a>
                <a href="../index.php?logout=1" class="btn-logout">Logout</a>
            </div>
            
            <div class="product-grid">
                <?php if (mysqli_num_rows($result) > 0) : ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <div class="product-card">
                        <img src="../uploads/<?= htmlspecialchars($row['gambar']); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>">
                        <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                        <p class="price">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></p>
                        <p class="description"><?= htmlspecialchars(substr($row['deskripsi'], 0, 100)); ?>...</p>
                        <p>Stok: <?= htmlspecialchars($row['stok']); ?></p>
                        <div class="product-actions">
                            <a href="admin.php?action=edit&id=<?= $row['id']; ?>" class="button-edit">Edit</a>
                            <a href="admin.php?action=delete&id=<?= $row['id']; ?>" class="button-delete" onclick="return confirm('Yakin ingin menghapus produk ini?')">Hapus</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else : ?>
                    <p>Belum ada produk yang tersedia.</p>
                <?php endif; ?>
            </div>
        </body>
        </html>
        <?php
        break;

    case 'add':
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $nama_produk = $_POST['nama_produk'];
            $harga = $_POST['harga'];
            $stok = $_POST['stok'];
            $deskripsi = $_POST['deskripsi'];
            $gambar = $_FILES['gambar']['name'];
            $target_dir = "../uploads/";
            $target_file = $target_dir . basename($gambar);
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                $nama_produk = mysqli_real_escape_string($conn, $nama_produk);
                $deskripsi = mysqli_real_escape_string($conn, $deskripsi);
                $gambar = mysqli_real_escape_string($conn, $gambar);
                $sql = "INSERT INTO products (nama_produk, harga, stok, deskripsi, gambar)
                        VALUES ('$nama_produk', '$harga', '$stok', '$deskripsi', '$gambar')";
                if (mysqli_query($conn, $sql)) {
                    header("Location: admin.php?action=dashboard&status=success");
                    exit();
                } else {
                    $error = "Error: " . $sql . "<br>" . mysqli_error($conn);
                }
            } else {
                $error = "Gagal mengupload gambar.";
            }
        }
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Tambah Produk</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="form-container">
                <h2>Tambah Produk</h2>
                <?php if (isset($error)) echo "<p class='error-message'>$error</p>"; ?>
                <form action="admin.php?action=add" method="post" enctype="multipart/form-data">
                    <label for="nama_produk">Nama Produk:</label>
                    <input type="text" id="nama_produk" name="nama_produk" required><br>
                    <label for="harga">Harga:</label>
                    <input type="number" id="harga" name="harga" required><br>
                    <label for="stok">Stok:</label>
                    <input type="number" id="stok" name="stok" required><br>
                    <label for="deskripsi">Deskripsi:</label>
                    <textarea id="deskripsi" name="deskripsi"></textarea><br>
                    <label for="gambar">Gambar Produk:</label>
                    <input type="file" id="gambar" name="gambar" accept="image/*" required><br>
                    <button type="submit">Tambah Produk</button>
                    <a href="admin.php?action=dashboard" class="btn-cancel">Batal</a>
                </form>
            </div>
        </body>
        </html>
        <?php
        break;

    case 'edit':
        $product_id = $_GET['id'] ?? 0;
        $sql_select = "SELECT * FROM products WHERE id = $product_id";
        $result_select = mysqli_query($conn, $sql_select);
        $product = mysqli_fetch_assoc($result_select);

        if (!$product) {
            echo "Produk tidak ditemukan.";
            exit();
        }

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $nama_produk = $_POST['nama_produk'];
            $harga = $_POST['harga'];
            $stok = $_POST['stok'];
            $deskripsi = $_POST['deskripsi'];
            $gambar_lama = $product['gambar'];
            $gambar_baru = $_FILES['gambar']['name'];
            $target_dir = "../uploads/";
            $gambar_final = $gambar_lama;
            
            if (!empty($gambar_baru)) {
                $target_file = $target_dir . basename($gambar_baru);
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                    $gambar_final = $gambar_baru;
                } else {
                    $error = "Gagal mengupload gambar baru.";
                }
            }
            
            $nama_produk = mysqli_real_escape_string($conn, $nama_produk);
            $deskripsi = mysqli_real_escape_string($conn, $deskripsi);
            $gambar_final = mysqli_real_escape_string($conn, $gambar_final);
            $sql_update = "UPDATE products SET
                            nama_produk = '$nama_produk',
                            harga = '$harga',
                            stok = '$stok',
                            deskripsi = '$deskripsi',
                            gambar = '$gambar_final'
                            WHERE id = $product_id";
            if (mysqli_query($conn, $sql_update)) {
                header("Location: admin.php?action=dashboard&status=updated");
                exit();
            } else {
                $error = "Error: " . $sql_update . "<br>" . mysqli_error($conn);
            }
        }
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Edit Produk</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="form-container">
                <h2>Edit Produk</h2>
                <?php if (isset($error)) echo "<p class='error-message'>$error</p>"; ?>
                <form action="admin.php?action=edit&id=<?= $product_id; ?>" method="post" enctype="multipart/form-data">
                    <label for="nama_produk">Nama Produk:</label>
                    <input type="text" id="nama_produk" name="nama_produk" value="<?= htmlspecialchars($product['nama_produk']); ?>" required><br>
                    <label for="harga">Harga:</label>
                    <input type="number" id="harga" name="harga" value="<?= htmlspecialchars($product['harga']); ?>" required><br>
                    <label for="stok">Stok:</label>
                    <input type="number" id="stok" name="stok" value="<?= htmlspecialchars($product['stok']); ?>" required><br>
                    <label for="deskripsi">Deskripsi:</label>
                    <textarea id="deskripsi" name="deskripsi"><?= htmlspecialchars($product['deskripsi']); ?></textarea><br>
                    <label for="gambar">Gambar Produk (biarkan kosong jika tidak berubah):</label>
                    <input type="file" id="gambar" name="gambar" accept="image/*"><br>
                    <p>Gambar saat ini: <img src="../uploads/<?= htmlspecialchars($product['gambar']); ?>" width="100"></p>
                    <button type="submit">Perbarui Produk</button>
                    <a href="admin.php?action=dashboard" class="btn-cancel">Batal</a>
                </form>
            </div>
        </body>
        </html>
        <?php
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $product_id = $_GET['id'];
            $sql_delete = "DELETE FROM products WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql_delete);
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: admin.php?action=dashboard&status=deleted");
                exit();
            } else {
                echo "Error: Gagal menghapus produk. " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "ID Produk tidak ditemukan.";
        }
        mysqli_close($conn);
        break;

    default:
        header("Location: admin.php?action=dashboard");
        exit();
}
?>