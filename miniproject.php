<?php
$db = new PDO('sqlite:' . __DIR__ . '/shop.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tables for Products and Orders
$db->exec("CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, price REAL)");
$db->exec("CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name TEXT, phone TEXT, product_name TEXT, quantity INT, total_price REAL, address TEXT)");

// Seed products if empty
if ($db->query("SELECT COUNT(*) FROM products")->fetchColumn() == 0) {
    $db->exec("INSERT INTO products (name, price) VALUES ('Mango Pickle (500g)', 180), ('Lemon Pickle (500g)', 160), ('Green Chilli Pickle (400g)', 190), ('Urad Dal Wadian (500g)', 220), ('Wheat Pinnis (500g)', 350)");
}

$msg = '';
$whatsapp = "919876543210"; // Shopkeeper WhatsApp

// Add Product
if (isset($_POST['add_product'])) {
    $db->prepare("INSERT INTO products (name, price) VALUES (?, ?)")->execute([$_POST['name'], $_POST['price']]);
    $msg = "Product added successfully!";
}

// Place Order
if (isset($_POST['place_order'])) {
    $total = (int)$_POST['quantity'] * (float)$_POST['price'];
    $db->prepare("INSERT INTO orders (customer_name, phone, product_name, quantity, total_price, address) VALUES (?, ?, ?, ?, ?, ?)")
       ->execute([$_POST['customer_name'], $_POST['phone'], $_POST['product_name'], (int)$_POST['quantity'], $total, $_POST['address']]);
    $msg = "Order placed! Total: Rs. $total";
}

// Delete
if (isset($_GET['del_prod']))  { $db->prepare("DELETE FROM products WHERE id = ?")->execute([$_GET['del_prod']]); header("Location: miniproject.php"); exit; }
if (isset($_GET['del_order'])) { $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$_GET['del_order']]); header("Location: miniproject.php"); exit; }

$products = $db->query("SELECT * FROM products ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$orders   = $db->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Home Pickle & Snack Store</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fdfaf6; margin: 20px; color: #333; }
        .box { background: #fff; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #fed7aa; }
        h2 { color: #9a3412; margin-top: 0; }
        input, select, textarea { width: 100%; padding: 8px; margin: 5px 0 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 7px 12px; border-radius: 4px; text-decoration: none; color: #fff; border: 0; cursor: pointer; font-weight: bold; }
        .btn-wa { background: #25d366; }
        .btn-main { background: #9a3412; }
        .btn-del { background: #dc2626; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background: #ffedd5; }
        .items { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; }
        .card { border: 1px solid #fed7aa; padding: 12px; border-radius: 6px; background: #fffdfa; }
    </style>
</head>
<body>
    <h2>🏺 Home Pickle & Snack Store (Social Media & Online Orders)</h2>
    <?php if ($msg): ?><p style="color:green; font-weight:bold;"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

    <!-- 1. Product Catalog with WhatsApp Order -->
    <div class="box">
        <h3>🛍️ Our Homemade Products</h3>
        <div class="items">
            <?php foreach ($products as $p): ?>
                <?php $wa = "https://api.whatsapp.com/send?phone=$whatsapp&text=" . urlencode("I want to order " . $p['name'] . " for Rs." . $p['price']); ?>
                <div class="card">
                    <b><?= htmlspecialchars($p['name']) ?></b>
                    <p style="color:#15803d; font-size:18px; margin:6px 0;">Rs. <?= $p['price'] ?></p>
                    <a href="<?= $wa ?>" target="_blank" class="btn btn-wa">📲 Order on WhatsApp</a>
                    <a href="miniproject.php?del_prod=<?= $p['id'] ?>" class="btn btn-del" onclick="return confirm('Delete?')">Delete</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2. Simple Place Order Form -->
    <div class="box">
        <h3>🛒 Order Online</h3>
        <form method="post">
            <input type="text" name="customer_name" placeholder="Your Name" required>
            <input type="tel" name="phone" placeholder="Phone Number" required>
            <select name="product_name" required onchange="this.form.price.value=this.options[this.selectedIndex].dataset.price">
                <option value="">-- Select Homemade Product --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= htmlspecialchars($p['name']) ?>" data-price="<?= $p['price'] ?>"><?= htmlspecialchars($p['name']) ?> (Rs. <?= $p['price'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="price" value="0">
            <input type="number" name="quantity" value="1" min="1" placeholder="Quantity" required>
            <textarea name="address" rows="2" placeholder="Delivery Address" required></textarea>
            <button type="submit" name="place_order" class="btn btn-main">Submit Order</button>
        </form>
    </div>

    <!-- 3. Add Product (Shopkeeper) -->
    <div class="box">
        <h3>➕ Add New Item (Shopkeeper Panel)</h3>
        <form method="post">
            <input type="text" name="name" placeholder="Item Name (e.g. Mixed Pickle 500g)" required>
            <input type="number" name="price" placeholder="Price (Rs.)" required>
            <button type="submit" name="add_product" class="btn btn-main">Add Product</button>
        </form>
    </div>

    <!-- 4. Customer Orders Table -->
    <div class="box">
        <h3>📋 Customer Orders (<?= count($orders) ?>)</h3>
        <?php if (empty($orders)): ?><p>No orders yet.</p><?php else: ?>
            <table>
                <tr><th>#</th><th>Customer</th><th>Phone</th><th>Item</th><th>Qty</th><th>Total</th><th>Address</th><th>Action</th></tr>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?? '') ?></td>
                    <td><a href="https://api.whatsapp.com/send?phone=91<?= $o['phone'] ?>" target="_blank" style="color:green;">💬 <?= htmlspecialchars($o['phone'] ?? '') ?></a></td>
                    <td><?= htmlspecialchars($o['product_name'] ?? '') ?></td>
                    <td><?= $o['quantity'] ?? 1 ?></td>
                    <td><b>Rs. <?= $o['total_price'] ?? 0 ?></b></td>
                    <td><?= htmlspecialchars($o['address'] ?? '') ?></td>
                    <td><a href="miniproject.php?del_order=<?= $o['id'] ?>" class="btn btn-del" onclick="return confirm('Delete?')">Delete</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
