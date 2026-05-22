<?php 
require_once 'includes/header.php'; 
require_once 'includes/cart-functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Handle quantity updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $product_id = $_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            updateCartQuantity($product_id, $quantity);
        } else {
            removeFromCart($product_id);
        }
        header('Location: cart.php');
        exit();
    }
    
    if (isset($_POST['remove_item'])) {
        $product_id = $_POST['product_id'];
        removeFromCart($product_id);
        header('Location: cart.php');
        exit();
    }
    
    if (isset($_POST['clear_cart'])) {
        clearCart();
        header('Location: cart.php');
        exit();
    }
}

$cartItems = [];
$total = 0;
$total_items = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
    $stmt->execute($productIds);
    $cartItems = $stmt->fetchAll();
    
    // Calculate totals
    foreach ($cartItems as $item) {
        $quantity = $_SESSION['cart'][$item['id']];
        $total += $item['price'] * $quantity;
        $total_items += $quantity;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Asas Construction</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cart-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .cart-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .cart-header h1 {
            font-size: 2.5rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }
        
        .cart-header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .cart-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
        }
        
        /* Cart Items Table */
        .cart-items-section {
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .cart-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .cart-table th {
            background: #f8f9fa;
            padding: 1.2rem;
            text-align: left;
            font-weight: 600;
            color: #1e3c72;
            border-bottom: 2px solid #e9ecef;
        }
        
        .cart-table td {
            padding: 1.2rem;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }
        
        .product-cell {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .product-title {
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 0.25rem;
        }
        
        .product-category {
            font-size: 0.8rem;
            color: #ff6b35;
            text-transform: uppercase;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .quantity-btn:hover {
            background: #ff6b35;
            color: white;
            border-color: #ff6b35;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .price {
            font-weight: 600;
            color: #1e3c72;
        }
        
        .subtotal {
            font-weight: 700;
            color: #ff6b35;
            font-size: 1.1rem;
        }
        
        .remove-btn {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .remove-btn:hover {
            color: #c82333;
            transform: scale(1.1);
        }
        
        /* Cart Summary */
        .cart-summary {
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            padding: 1.5rem;
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .summary-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            color: #555;
        }
        
        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 1rem 0;
            border-top: 2px solid #e9ecef;
            margin-top: 0.5rem;
            font-size: 1.3rem;
            font-weight: 700;
            color: #1e3c72;
        }
        
        .checkout-btn {
            display: block;
            width: 100%;
            background: #ff6b35;
            color: white;
            text-align: center;
            padding: 1rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            margin-top: 1.5rem;
            transition: all 0.3s;
        }
        
        .checkout-btn:hover {
            background: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,107,53,0.3);
        }
        
        .clear-cart-btn {
            display: block;
            width: 100%;
            background: #f8f9fa;
            color: #dc3545;
            text-align: center;
            padding: 0.8rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            margin-top: 1rem;
            border: 1px solid #dc3545;
            transition: all 0.3s;
        }
        
        .clear-cart-btn:hover {
            background: #dc3545;
            color: white;
        }
        
        .continue-shopping {
            display: inline-block;
            margin-top: 1rem;
            color: #ff6b35;
            text-decoration: none;
            font-weight: 500;
        }
        
        .continue-shopping:hover {
            text-decoration: underline;
        }
        
        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .empty-cart i {
            font-size: 5rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        
        .empty-cart h2 {
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }
        
        .empty-cart p {
            color: #666;
            margin-bottom: 2rem;
        }
        
        .shop-btn {
            display: inline-block;
            background: #ff6b35;
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .cart-grid {
                grid-template-columns: 1fr;
            }
            
            .cart-table th:nth-child(3),
            .cart-table td:nth-child(3) {
                display: none;
            }
            
            .product-cell {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<?php require_once 'includes/header.php'; ?>

<main style="margin-top: 80px; min-height: calc(100vh - 80px); background: #f8f9fa; padding: 3rem 0;">
    <div class="cart-container">
        <div class="cart-header">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            <p>Review and manage your items before checkout</p>
        </div>
        
        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="index.php" class="shop-btn"><i class="fas fa-store"></i> Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <!-- Cart Items -->
                <div class="cart-items-section">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): 
                                $quantity = $_SESSION['cart'][$item['id']];
                                $subtotal = $item['price'] * $quantity;
                            ?>
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            <img src="assets/<?php echo $item['image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                                 class="product-image"
                                                 onerror="this.src='https://via.placeholder.com/80?text=No+Image'">
                                            <div>
                                                <div class="product-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                                <div class="product-category"><?php echo ucfirst($item['category']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="price">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <div class="quantity-control">
                                                <button type="submit" name="update_quantity" value="decrease" 
                                                        onclick="this.form.quantity.value = <?php echo max(1, $quantity - 1); ?>"
                                                        class="quantity-btn">-</button>
                                                <input type="number" name="quantity" value="<?php echo $quantity; ?>" 
                                                       min="1" max="99" class="quantity-input" 
                                                       onchange="this.form.submit()">
                                                <button type="submit" name="update_quantity" value="increase"
                                                        onclick="this.form.quantity.value = <?php echo min(99, $quantity + 1); ?>"
                                                        class="quantity-btn">+</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="subtotal">$<?php echo number_format($subtotal, 2); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="remove_item" class="remove-btn" 
                                                    onclick="return confirm('Remove this item from cart?')">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Cart Summary -->
                <div class="cart-summary">
                    <div class="summary-title">
                        <i class="fas fa-receipt"></i> Order Summary
                    </div>
                    
                    <div class="summary-row">
                        <span>Items (<?php echo $total_items; ?>):</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    
                    <div class="summary-total">
                        <span>Total:</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <a href="checkout.php" class="checkout-btn">
                        <i class="fas fa-lock"></i> Proceed to Checkout
                    </a>
                    
                    <form method="POST" style="display: inline; width: 100%;">
                        <button type="submit" name="clear_cart" class="clear-cart-btn" 
                                onclick="return confirm('Clear all items from cart?')">
                            <i class="fas fa-trash-alt"></i> Clear Cart
                        </button>
                    </form>
                    
                    <a href="index.php" class="continue-shopping">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
// Real-time quantity update with AJAX (optional enhancement)
function updateQuantity(productId, newQuantity) {
    if (newQuantity < 1) return;
    
    fetch('update-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId + '&quantity=' + newQuantity
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
</body>
</html>