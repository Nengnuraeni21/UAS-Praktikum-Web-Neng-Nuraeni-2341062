<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check if order was successful
if (!isset($_SESSION['order_success']) || !isset($_SESSION['order_id'])) {
    header('Location: dashboard.php');
    exit();
}

$order_id = $_SESSION['order_id'];
$user_id = $_SESSION['user_id'];

// Get order details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get order items
$stmt = $conn->prepare("
    SELECT oi.*, p.name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result();
$stmt->close();

// Clear session flags
unset($_SESSION['order_success']);
unset($_SESSION['order_id']);

// Get cart count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - E-Commerce App</title>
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
            max-width: 800px;
            margin: 50px auto;
            padding: 0 20px;
        }
        
        .success-card {
            background: white;
            border-radius: 15px;
            padding: 50px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            text-align: center;
            animation: slideUp 0.5s;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3em;
            margin: 0 auto 30px;
            animation: checkmark 0.5s 0.3s both;
        }
        
        @keyframes checkmark {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .success-card h1 {
            color: #333;
            margin-bottom: 15px;
            font-size: 2em;
        }
        
        .success-card p {
            color: #666;
            font-size: 1.1em;
            margin-bottom: 30px;
        }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            margin: 30px 0;
            text-align: left;
        }
        
        .order-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .order-detail-row:last-child {
            border-bottom: none;
        }
        
        .order-detail-label {
            color: #666;
            font-weight: 500;
        }
        
        .order-detail-value {
            color: #333;
            font-weight: 600;
        }
        
        .order-items {
            margin-top: 30px;
        }
        
        .order-items h3 {
            color: #333;
            margin-bottom: 20px;
            text-align: left;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .item-info {
            text-align: left;
        }
        
        .item-name {
            color: #333;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .item-qty {
            color: #666;
            font-size: 0.9em;
        }
        
        .item-price {
            color: #667eea;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .action-btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-secondary:hover {
            background: #f8f9ff;
        }
        
        .payment-info {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            text-align: left;
        }
        
        .payment-info h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .payment-info p {
            color: #856404;
            font-size: 0.95em;
            margin: 5px 0;
        }
        
        @media (max-width: 768px) {
            .navbar-menu {
                flex-direction: column;
                gap: 10px;
            }
            
            .success-card {
                padding: 30px 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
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
        <div class="success-card">
            <div class="success-icon">✓</div>
            
            <h1>Pesanan Berhasil!</h1>
            <p>Terima kasih atas pembelian Anda. Pesanan Anda sedang diproses.</p>
            
            <div class="order-details">
                <div class="order-detail-row">
                    <span class="order-detail-label">ID Pesanan</span>
                    <span class="order-detail-value">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Tanggal Pesanan</span>
                    <span class="order-detail-value"><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Metode Pembayaran</span>
                    <span class="order-detail-value"><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Total Pembayaran</span>
                    <span class="order-detail-value">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Status</span>
                    <span class="order-detail-value"><?php echo ucfirst($order['status']); ?></span>
                </div>
            </div>
            
            <div class="order-items">
                <h3>📦 Detail Pesanan</h3>
                <?php while ($item = $order_items->fetch_assoc()): ?>
                    <div class="order-item">
                        <div class="item-info">
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-qty"><?php echo $item['quantity']; ?>x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                        </div>
                        <div class="item-price">
                            Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                <div class="payment-info">
                    <h3>💳 Informasi Pembayaran</h3>
                    <p><strong>Bank:</strong> BCA</p>
                    <p><strong>No. Rekening:</strong> 1234567890</p>
                    <p><strong>Atas Nama:</strong> E-Commerce App</p>
                    <p><strong>Jumlah:</strong> Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></p>
                    <p style="margin-top: 10px;">Silakan lakukan transfer sesuai jumlah di atas dan konfirmasi pembayaran Anda.</p>
                </div>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="products.php" class="action-btn btn-primary">🛍️ Lanjut Belanja</a>
                <a href="dashboard.php" class="action-btn btn-secondary">📊 Lihat Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
