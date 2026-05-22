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

// Add Product
if ($_POST && isset($_POST['add_product'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = '../uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $image = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
            $destination = $upload_dir . $image;
            move_uploaded_file($_FILES['image']['tmp_name'], $destination);
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO products (title, description, price, category, image, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$title, $description, $price, $category, $image]);
    $success = "Product added successfully!";
}

// Delete Product
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $success = "Product deleted successfully";
}

// Restore Product
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE products SET status = 'active' WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
    $success = "Product restored successfully";
}

$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin Panel</title>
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
        }
        .admin-logo { padding: 2rem; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .admin-logo h2 { font-size: 1.5rem; margin-bottom: 0.5rem; }
        .admin-nav-menu { list-style: none; padding: 2rem 0; }
        .admin-nav-menu li a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            color: white;
            text-decoration: none;
        }
        .admin-nav-menu li a:hover, .admin-nav-menu li.active a {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid #ff6b35;
        }
        
        .admin-main { margin-left: 280px; flex: 1; padding: 2rem; }
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .add-product-form, .products-list {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
        }
        .form-row { display: flex; gap: 1rem; }
        .form-row .form-group { flex: 1; }
        button[type="submit"] {
            background: #28a745;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .products-table { width: 100%; border-collapse: collapse; }
        .products-table th, .products-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .products-table th { background: #f8f9fa; font-weight: 600; }
        .product-image { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
        .status-active { color: #28a745; font-weight: bold; }
        .status-inactive { color: #dc3545; font-weight: bold; }
        .action-btn {
            padding: 0.3rem 0.8rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.8rem;
            margin: 0 0.2rem;
            display: inline-block;
        }
        .btn-delete { background: #dc3545; color: white; }
        .btn-restore { background: #28a745; color: white; }
        
        @media (max-width: 768px) {
            .admin-sidebar { width: 70px; }
            .admin-sidebar span { display: none; }
            .admin-main { margin-left: 70px; }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="admin-sidebar">
            <div class="admin-logo">
                <h2>🔧 Asas Admin</h2>
            </div>
            <ul class="admin-nav-menu">
                <li><a href="index.php"><i class="fas fa-dashboard"></i> <span>Dashboard</span></a></li>
                <li class="active"><a href="products.php"><i class="fas fa-box"></i> <span>Products</span></a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </div>
        
        <div class="admin-main">
            <div class="page-header">
                <h1><i class="fas fa-box"></i> Manage Products</h1>
                <p>Add, edit, and manage your products</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="add-product-form">
                <h3>Add New Product</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Product Title</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="4" required></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Price ($)</label>
                            <input type="number" name="price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" required>
                                <option value="book">Book</option>
                                <option value="course">Course</option>
                                <option value="consultancy">Consultancy</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Product Image</label>
                        <input type="file" name="image" accept="image/*" required>
                    </div>
                    <button type="submit" name="add_product"><i class="fas fa-plus"></i> Add Product</button>
                </form>
            </div>
            
            <div class="products-list">
                <h3>All Products</h3>
                <table class="products-table">
                    <thead>
                        <tr><th>Image</th><th>Title</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><img src="assets/<?php echo $product['image']; ?>" " class="product-image" onerror="this.src='https://via.placeholder.com/50'"></td>
                            <td><?php echo htmlspecialchars($product['title']); ?></td>
                            <td><?php echo ucfirst($product['category']); ?></td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td class="status-<?php echo $product['status']; ?>"><?php echo ucfirst($product['status']); ?></td>
                            <td>
                                <?php if ($product['status'] == 'active'): ?>
                                    <a href="?delete=<?php echo $product['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this product?')">Delete</a>
                                <?php else: ?>
                                    <a href="?restore=<?php echo $product['id']; ?>" class="action-btn btn-restore" onclick="return confirm('Restore this product?')">Restore</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>