<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Database connection for admin
$host = 'localhost';
$dbname = 'asas_construction';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Fetch dashboard statistics
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$total_courses = $pdo->query("SELECT COUNT(*) FROM products WHERE category = 'course' AND status = 'active'")->fetchColumn();
$total_books = $pdo->query("SELECT COUNT(*) FROM products WHERE category = 'book' AND status = 'active'")->fetchColumn();
$total_consultancy = $pdo->query("SELECT COUNT(*) FROM products WHERE category = 'consultancy' AND status = 'active'")->fetchColumn();

$revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn() ?? 0;
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$recent_orders = $pdo->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Asas Construction</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fb; }
        
        .admin-wrapper { display: flex; min-height: 100vh; }
        
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .admin-logo {
            padding: 2rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .admin-logo h2 { font-size: 1.5rem; margin-bottom: 0.5rem; }
        .admin-logo p { font-size: 0.8rem; opacity: 0.8; }
        
        .admin-nav-menu { list-style: none; padding: 2rem 0; }
        .admin-nav-menu li a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        .admin-nav-menu li a:hover, .admin-nav-menu li.active a {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid #ff6b35;
        }
        .admin-nav-menu li a i { width: 24px; }
        
        .admin-main {
            margin-left: 280px;
            flex: 1;
            padding: 2rem;
        }
        .admin-header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .welcome-text h1 { color: #1e3c72; margin-bottom: 0.25rem; font-size: 1.5rem; }
        .welcome-text p { color: #666; }
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
        }
        .logout-btn:hover { background: #c82333; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .stat-info h3 { font-size: 0.9rem; color: #666; margin-bottom: 0.5rem; }
        .stat-info .number { font-size: 2rem; font-weight: bold; color: #1e3c72; }
        .stat-icon { font-size: 3rem; opacity: 0.3; }
        
        .recent-orders {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .recent-orders h3 { margin-bottom: 1rem; color: #1e3c72; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        @media (max-width: 768px) {
            .admin-sidebar { width: 70px; }
            .admin-sidebar span { display: none; }
            .admin-main { margin-left: 70px; }
            .admin-logo h2, .admin-logo p { display: none; }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="admin-sidebar">
            <div class="admin-logo">
                <h2>🔧 Asas Admin</h2>
                <p>Construction Consultancy</p>
            </div>
            <ul class="admin-nav-menu">
                <li class="active"><a href="index.php"><i class="fas fa-dashboard"></i> <span>Dashboard</span></a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> <span>Products</span></a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </div>
        
        <div class="admin-main">
            <div class="admin-header">
                <div class="welcome-text">
                    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h1>
                    <p>Here's what's happening with your store today.</p>
                </div>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Logout from Admin Panel?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Orders</h3>
                        <div class="number"><?php echo $total_orders; ?></div>
                    </div>
                    <i class="fas fa-shopping-cart stat-icon"></i>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Pending Orders</h3>
                        <div class="number"><?php echo $pending_orders; ?></div>
                    </div>
                    <i class="fas fa-clock stat-icon"></i>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Revenue</h3>
                        <div class="number">$<?php echo number_format($revenue, 2); ?></div>
                    </div>
                    <i class="fas fa-dollar-sign stat-icon"></i>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Users</h3>
                        <div class="number"><?php echo $total_users; ?></div>
                    </div>
                    <i class="fas fa-users stat-icon"></i>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Active Products</h3>
                        <div class="number"><?php echo $total_products; ?></div>
                    </div>
                    <i class="fas fa-box stat-icon"></i>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Courses</h3>
                        <div class="number"><?php echo $total_courses; ?></div>
                    </div>
                    <i class="fas fa-graduation-cap stat-icon"></i>
                </div>
            </div>
            
            <div class="recent-orders">
                <h3><i class="fas fa-history"></i> Recent Orders</h3>
                <table>
                    <thead>
                        <tr><th>Order ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><span class="status-badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="5" style="text-align: center;">No orders found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>