<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get cart items
$stmt = $conn->prepare("
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result();
$stmt->close();

// Calculate total
$total = 0;
$items_array = [];
while ($item = $cart_items->fetch_assoc()) {
    $items_array[] = $item;
    $total += $item['price'] * $item['quantity'];
}

// Redirect if cart is empty
if (empty($items_array)) {
    header('Location: cart.php');
    exit();
}

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $payment_method = $_POST['payment_method'];
    $shipping_address = trim($_POST['shipping_address']);
    $phone = trim($_POST['phone']);
    
    if (empty($shipping_address) || empty($phone)) {
        $error = 'Alamat pengiriman dan nomor telepon harus diisi!';
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, payment_method, shipping_address, status) VALUES (?, ?, ?, ?, 'pending')");
            $full_address = $shipping_address . " | Telp: " . $phone;
            $stmt->bind_param("idss", $user_id, $total, $payment_method, $full_address);
            $stmt->execute();
            $order_id = $conn->insert_id;
            $stmt->close();
            
            // Add order items and update stock
            foreach ($items_array as $item) {
                // Check stock again
                $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
                $stmt->bind_param("i", $item['product_id']);
                $stmt->execute();
                $current_stock = $stmt->get_result()->fetch_assoc()['stock'];
                $stmt->close();
                
                if ($current_stock < $item['quantity']) {
                    throw new Exception('Stok produk ' . $item['name'] . ' tidak mencukupi!');
                }
                
                // Insert order item
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $stmt->execute();
                $stmt->close();
                
                // Update stock
                $new_stock = $current_stock - $item['quantity'];
                $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stmt->bind_param("ii", $new_stock, $item['product_id']);
                $stmt->execute();
                $stmt->close();
            }
            
            // Clear cart
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to success page
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $order_id;
            header('Location: order_success.php');
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Get cart count
$cart_count = count($items_array);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - E-Commerce App</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .navbar-brand {
            font-size: 1.5em;
            font-weight: bold;
        }
        
        .navbar-menu {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .navbar-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .navbar-menu a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid white;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #666;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .checkout-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }
        
        .checkout-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3em;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .payment-option {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        
        .payment-option input[type="radio"] {
            display: none;
        }
        
        .payment-option:hover {
            border-color: #667eea;
        }
        
        .payment-option input[type="radio"]:checked + label {
            color: #667eea;
            font-weight: 600;
        }
        
        .payment-option input[type="radio"]:checked ~ .payment-icon {
            transform: scale(1.1);
        }
        
        .payment-option.selected {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .payment-icon {
            font-size: 2em;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 30px;
        }
        
        .summary-title {
            font-size: 1.3em;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-name {
            font-weight: 500;
            color: #333;
            margin-bottom: 5px;
        }
        
        .item-qty {
            color: #666;
            font-size: 0.9em;
        }
        
        .item-price {
            font-weight: 600;
            color: #667eea;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .summary-row.total {
            border-top: 2px solid #e0e0e0;
            border-bottom: none;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 1.2em;
            font-weight: bold;
            color: #667eea;
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        @media (max-width: 768px) {
            .navbar-menu {
                flex-direction: column;
                gap: 10px;
            }
            
            .checkout-content {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">🛒 E-Commerce</div>
            <div class="navbar-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="products.php">Produk</a>
                <a href="cart.php">Keranjang (<?php echo $cart_count; ?>)</a>
                <div class="user-info">
                    <span>👤 <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>💳 Checkout</h1>
            <p>Lengkapi informasi untuk menyelesaikan pembelian Anda</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="checkout-content">
            <div class="checkout-form">
                <form method="POST">
                    <div class="form-section">
                        <h2>📦 Informasi Pengiriman</h2>
                        
                        <div class="form-group">
                            <label for="name">Nama Penerima</label>
                            <input type="text" id="name" value="<?php echo htmlspecialchars($_SESSION['full_name']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Nomor Telepon</label>
                            <input type="tel" id="phone" name="phone" placeholder="08xxxxxxxxxx" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="shipping_address">Alamat Lengkap</label>
                            <textarea id="shipping_address" name="shipping_address" 
                                      placeholder="Masukkan alamat lengkap termasuk kecamatan, kabupaten/kota, dan kode pos" required></textarea>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h2>💰 Metode Pembayaran</h2>
                        
                        <div class="payment-methods">
                            <div class="payment-option" onclick="selectPayment(this, 'bank_transfer')">
                                <input type="radio" name="payment_method" value="bank_transfer" id="bank_transfer" required>
                                <div class="payment-icon">🏦</div>
                                <label for="bank_transfer">Transfer Bank</label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment(this, 'credit_card')">
                                <input type="radio" name="payment_method" value="credit_card" id="credit_card">
                                <div class="payment-icon">💳</div>
                                <label for="credit_card">Kartu Kredit</label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment(this, 'e_wallet')">
                                <input type="radio" name="payment_method" value="e_wallet" id="e_wallet">
                                <div class="payment-icon">📱</div>
                                <label for="e_wallet">E-Wallet</label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment(this, 'cod')">
                                <input type="radio" name="payment_method" value="cod" id="cod">
                                <div class="payment-icon">💵</div>
                                <label for="cod">COD</label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="checkout" class="submit-btn">✅ Proses Pembayaran</button>
                </form>
            </div>
            
            <div class="order-summary">
                <div class="summary-title">Ringkasan Pesanan</div>
                
                <?php foreach ($items_array as $item): ?>
                    <div class="order-item">
                        <div class="item-info">
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-qty"><?php echo $item['quantity']; ?>x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                        </div>
                        <div class="item-price">
                            Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Ongkos Kirim</span>
                    <span>Rp 0</span>
                </div>
                
                <div class="summary-row total">
                    <span>Total Pembayaran</span>
                    <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function selectPayment(element, paymentId) {
            // Remove selected class from all payment options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            
            // Check the radio button
            document.getElementById(paymentId).checked = true;
        }
    </script>
</body>
</html>
