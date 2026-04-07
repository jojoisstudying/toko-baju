<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit();
}
include_once '../includes/koneksi.php';

$page = $_GET['page'] ?? 'dashboard';

switch ($page) {
    case 'dashboard':
        $sql = "SELECT * FROM products ORDER BY id DESC";
        $result = mysqli_query($conn, $sql);
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Katalog Produk</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="user-header">
                <h1>Katalog Produk</h1>
                <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
                <a href="user.php?page=cart" class="btn-cart">Keranjang</a>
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
                        <form action="user.php?page=add_to_cart" method="POST">
                            <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                            <input type="number" name="quantity" value="1" min="1" max="<?= $row['stok']; ?>" style="width: 60px; margin: 10px 0;">
                            <button type="submit" class="btn-add-cart">Tambah ke Keranjang</button>
                        </form>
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

    case 'cart':
        $total = 0;
        $cart_items = [];

        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                $sql = "SELECT * FROM products WHERE id = $product_id";
                $result = mysqli_query($conn, $sql);
                if ($row = mysqli_fetch_assoc($result)) {
                    $row['quantity'] = $quantity;
                    $row['subtotal'] = $row['harga'] * $quantity;
                    $total += $row['subtotal'];
                    $cart_items[] = $row;
                }
            }
        }

        if (isset($_GET['remove'])) {
            $product_id = $_GET['remove'];
            unset($_SESSION['cart'][$product_id]);
            header("Location: user.php?page=cart");
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
            foreach ($_POST['quantity'] as $product_id => $quantity) {
                if ($quantity <= 0) {
                    unset($_SESSION['cart'][$product_id]);
                } else {
                    $_SESSION['cart'][$product_id] = $quantity;
                }
            }
            header("Location: user.php?page=cart");
            exit();
        }
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Keranjang Belanja</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="cart-container">
                <h1>Keranjang Belanja</h1>
                <a href="user.php?page=dashboard" class="btn-back">Kembali ke Katalog</a>
                
                <?php if (empty($cart_items)) : ?>
                    <p>Keranjang Anda kosong.</p>
                <?php else : ?>
                    <form method="POST" action="user.php?page=cart">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item) : ?>
                                <tr>
                                    <td><img src="../uploads/<?= htmlspecialchars($item['gambar']); ?>" width="80"></td>
                                    <td><?= htmlspecialchars($item['nama_produk']); ?></td>
                                    <td>Rp <?= number_format($item['harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <input type="number" name="quantity[<?= $item['id']; ?>]" value="<?= $item['quantity']; ?>" min="1" max="<?= $item['stok']; ?>" style="width: 60px;">
                                    </td>
                                    <td>Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                    <td><a href="user.php?page=cart&remove=<?= $item['id']; ?>" class="btn-remove">Hapus</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align: right;"><strong>Total:</strong></td>
                                    <td><strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                        <button type="submit" name="update_cart" class="btn-update">Update Keranjang</button>
                        <a href="user.php?page=checkout" class="btn-checkout">Checkout</a>
                    </form>
                <?php endif; ?>
            </div>
        </body>
        </html>
        <?php
        break;

    case 'checkout':
        if (empty($_SESSION['cart'])) {
            header("Location: user.php?page=cart");
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
            $user_id = $_SESSION['user_id'];
            
            $total = 0;
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                $product_id = (int)$product_id;
                $sql = "SELECT harga FROM products WHERE id = $product_id";
                $result = mysqli_query($conn, $sql);
                if ($row = mysqli_fetch_assoc($result)) {
                    $total += $row['harga'] * $quantity;
                }
            }
            
            $sql_order = "INSERT INTO orders (user_id, total, alamat, status) VALUES ($user_id, $total, '$alamat', 'pending')";
            if (mysqli_query($conn, $sql_order)) {
                $order_id = mysqli_insert_id($conn);
                
                foreach ($_SESSION['cart'] as $product_id => $quantity) {
                    $product_id = (int)$product_id;
                    $quantity = (int)$quantity;
                    $sql_item = "INSERT INTO order_items (order_id, product_id, quantity) VALUES ($order_id, $product_id, $quantity)";
                    mysqli_query($conn, $sql_item);
                }
                
                unset($_SESSION['cart']);
                
                header("Location: user.php?page=dashboard&status=order_success");
                exit();
            } else {
                $error = "Gagal membuat pesanan.";
            }
        }
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Checkout</title>
            <link rel="stylesheet" href="../css/style.css">
        </head>
        <body>
            <div class="checkout-container">
                <h1>Checkout</h1>
                <?php if (isset($error)) echo "<p class='error-message'>$error</p>"; ?>
                <form method="POST" action="user.php?page=checkout">
                    <label for="alamat">Alamat Pengiriman:</label>
                    <textarea id="alamat" name="alamat" required rows="4" style="width: 100%;"></textarea><br>
                    <button type="submit" class="btn-checkout">Konfirmasi Pesanan</button>
                    <a href="user.php?page=cart" class="btn-cancel">Batal</a>
                </form>
            </div>
        </body>
        </html>
        <?php
        break;

    case 'add_to_cart':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $product_id = $_POST['product_id'];
            $quantity = $_POST['quantity'];
            
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
            
            header("Location: user.php?page=dashboard&status=added");
            exit();
        }
        break;

    default:
        header("Location: user.php?page=dashboard");
        exit();
}
?>