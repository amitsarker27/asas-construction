<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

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

$success = '';
$error = '';

// Update order status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $orderId = (int)$_GET['id'];
    
    // Validate action
    $valid_actions = ['pending', 'completed', 'cancelled'];
    if (in_array($action, $valid_actions)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$action, $orderId]);
            $success = "Order #$orderId status updated to " . ucfirst($action);
        } catch(PDOException $e) {
            $error = "Failed to update order: " . $e->getMessage();
        }
    }
}

// Delete order (optional)
if (isset($_GET['delete'])) {
    $orderId = (int)$_GET['delete'];
    try {
        // First delete order items
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        // Then delete order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $success = "Order #$orderId deleted successfully";
    } catch(PDOException $e) {
        $error = "Failed to delete order: " . $e->getMessage();
    }
}

// Fetch all orders with customer details
$stmt = $pdo->query("
    SELECT o.*, u.name as customer_name, u.email as customer_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

// Get order counts by status
$status_counts = [];
$status_query = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
while ($row = $status_query->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin Panel</title>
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
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .page-header h1 { color: #1e3c72; margin-bottom: 0.25rem; }
        .page-header p { color: #666; }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid #dc3545;
        }
        
        .status-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .status-filter {
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            background: white;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        .status-filter:hover { background: #e0e0e0; }
        .status-filter.active { background: #1e3c72; color: white; }
        
        .orders-table-container {
            background: white;
            border-radius: 15px;
            overflow-x: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #1e3c72; }
        tr:hover { background: #f8f9fa; }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
            font-weight: 500;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .action-btn {
            padding: 0.3rem 0.8rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.8rem;
            margin: 0 0.2rem;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-complete { background: #28a745; color: white; }
        .btn-complete:hover { background: #218838; }
        .btn-cancel { background: #dc3545; color: white; }
        .btn-cancel:hover { background: #c82333; }
        .btn-delete { background: #6c757d; color: white; }
        .btn-delete:hover { background: #5a6268; }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .view-details-btn {
            background: #17a2b8;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
        }
        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        .close:hover { color: #000; }
        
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
                <li><a href="index.php"><i class="fas fa-dashboard"></i> <span>Dashboard</span></a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> <span>Products</span></a></li>
                <li class="active"><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </div>
        
        <div class="admin-main">
            <div class="page-header">
                <h1><i class="fas fa-shopping-cart"></i> Manage Orders</h1>
                <p>View, update, and manage customer orders</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Status Summary -->
            <div class="status-filters">
                <a href="?status=all" class="status-filter <?php echo !isset($_GET['status']) || $_GET['status'] == 'all' ? 'active' : ''; ?>">
                    All (<?php echo array_sum($status_counts); ?>)
                </a>
                <a href="?status=pending" class="status-filter <?php echo isset($_GET['status']) && $_GET['status'] == 'pending' ? 'active' : ''; ?>">
                    Pending (<?php echo $status_counts['pending'] ?? 0; ?>)
                </a>
                <a href="?status=completed" class="status-filter <?php echo isset($_GET['status']) && $_GET['status'] == 'completed' ? 'active' : ''; ?>">
                    Completed (<?php echo $status_counts['completed'] ?? 0; ?>)
                </a>
                <a href="?status=cancelled" class="status-filter <?php echo isset($_GET['status']) && $_GET['status'] == 'cancelled' ? 'active' : ''; ?>">
                    Cancelled (<?php echo $status_counts['cancelled'] ?? 0; ?>)
                </a>
            </div>
            
            <div class="orders-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $filter = $_GET['status'] ?? 'all';
                        foreach ($orders as $order): 
                            if ($filter != 'all' && $order['status'] != $filter) {
                                continue;
                            }
                        ?>
                            <tr>
                                <td><strong>#<?php echo $order['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_email']); ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <button onclick="viewOrder(<?php echo $order['id']; ?>)" class="view-details-btn">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <?php if ($order['status'] == 'pending'): ?>
                                        <a href="?action=completed&id=<?php echo $order['id']; ?>" class="action-btn btn-complete" onclick="return confirm('Mark order #<?php echo $order['id']; ?> as completed?')">
                                            <i class="fas fa-check"></i> Complete
                                        </a>
                                        <a href="?action=cancelled&id=<?php echo $order['id']; ?>" class="action-btn btn-cancel" onclick="return confirm('Cancel order #<?php echo $order['id']; ?>?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($order['status'] != 'completed'): ?>
                                        <a href="?delete=<?php echo $order['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete order #<?php echo $order['id']; ?>? This cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    <?php endif; ?>
                                 </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                    <p>No orders found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Order Details Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Order Details</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div id="orderDetails">
                Loading...
            </div>
        </div>
    </div>
    
    <script>
        function viewOrder(orderId) {
            const modal = document.getElementById('orderModal');
            const detailsDiv = document.getElementById('orderDetails');
            
            modal.style.display = 'block';
            detailsDiv.innerHTML = 'Loading order details...';
            
            // Fetch order details via AJAX
            fetch(`get-order-details.php?id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <p><strong>Order ID:</strong> #${data.order.id}</p>
                            <p><strong>Customer:</strong> ${data.order.customer_name}</p>
                            <p><strong>Email:</strong> ${data.order.customer_email}</p>
                            <p><strong>Date:</strong> ${data.order.created_at}</p>
                            <p><strong>Status:</strong> ${data.order.status}</p>
                            <p><strong>Total Amount:</strong> $${data.order.total_amount}</p>
                            <h3 style="margin-top: 1rem;">Items:</h3>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background: #f8f9fa;">
                                        <th style="padding: 0.5rem; text-align: left;">Product</th>
                                        <th style="padding: 0.5rem; text-align: left;">Quantity</th>
                                        <th style="padding: 0.5rem; text-align: left;">Price</th>
                                        <th style="padding: 0.5rem; text-align: left;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        data.items.forEach(item => {
                            html += `
                                <tr>
                                    <td style="padding: 0.5rem;">${item.product_title}</td>
                                    <td style="padding: 0.5rem;">${item.quantity}</td>
                                    <td style="padding: 0.5rem;">$${item.price}</td>
                                    <td style="padding: 0.5rem;">$${item.subtotal}</td>
                                </tr>
                            `;
                        });
                        html += `</tbody></table>`;
                        detailsDiv.innerHTML = html;
                    } else {
                        detailsDiv.innerHTML = '<p style="color: red;">Failed to load order details</p>';
                    }
                })
                .catch(error => {
                    detailsDiv.innerHTML = '<p style="color: red;">Error loading order details</p>';
                });
        }
        
        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>