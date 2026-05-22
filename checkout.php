<?php 
require_once 'includes/header.php'; 
require_once 'includes/cart-functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

// Process order when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $total = getCartTotal($pdo);
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get user ID from session
        $user_id = $_SESSION['user_id'];
        
        // Insert order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, created_at) VALUES (?, ?, 'pending', NOW())");
        $stmt->execute([$user_id, $total]);
        $orderId = $pdo->lastInsertId();
        
        // Insert order items
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$orderId, $productId, $quantity, $product['price']]);
            }
        }
        
        // Commit transaction
        $pdo->commit();
        
        // Clear the cart
        clearCart();
        
        // Redirect to success page
        header('Location: order-success.php?order_id=' . $orderId);
        exit();
        
    } catch(Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Failed to place order: " . $e->getMessage();
    }
}

// Get cart items for display
$cartItems = [];
$total = 0;
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
    $stmt->execute($productIds);
    $cartItems = $stmt->fetchAll();
    
    // Calculate total
    foreach ($cartItems as $item) {
        $quantity = $_SESSION['cart'][$item['id']];
        $total += $item['price'] * $quantity;
    }
}
?>

<main class="container" style="margin-top: 100px; padding: 4rem 0;">
    <h1 style="text-align: center; margin-bottom: 2rem;">Checkout</h1>
    
    <?php if (isset($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div style="display: flex; gap: 2rem; flex-wrap: wrap;">
        <!-- Billing Form -->
        <div style="flex: 2; min-width: 300px;">
            <form method="POST" action="" id="checkoutForm">
                <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 1rem;">Billing Details</h3>
                    
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem;">Full Name *</label>
                        <input type="text" name="full_name" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem;">Email *</label>
                        <input type="email" name="email" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem;">Phone Number *</label>
                        <input type="tel" name="phone" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem;">Address *</label>
                        <input type="text" name="address" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 0.5rem;">City *</label>
                            <input type="text" name="city" required 
                                   style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 0.5rem;">Postal Code *</label>
                            <input type="text" name="postal_code" required 
                                   style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem;">Payment Method *</label>
                        <select name="payment_method" required style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;">
                            <option value="">Select payment method</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="cash_on_delivery">Cash on Delivery</option>
                        </select>
                    </div>
                </div>
        </div>
        
        <!-- Order Summary -->
        <div style="flex: 1; min-width: 280px;">
            <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 120px;">
                <h3 style="margin-bottom: 1rem;">Your Order</h3>
                
                <?php foreach ($cartItems as $item): 
                    $quantity = $_SESSION['cart'][$item['id']];
                    $subtotal = $item['price'] * $quantity;
                ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #eee;">
                        <div>
                            <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                            <div style="font-size: 0.9rem; color: #666;">x<?php echo $quantity; ?></div>
                        </div>
                        <div>$<?php echo number_format($subtotal, 2); ?></div>
                    </div>
                <?php endforeach; ?>
                
                <div style="margin: 1rem 0; padding: 1rem 0; border-top: 2px solid #e67e22;">
                    <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: bold;">
                        <span>Total:</span>
                        <span style="color: #e67e22;">$<?php echo number_format($total, 2); ?></span>
                    </div>
                </div>
                
                <button type="submit" name="place_order" class="btn btn-primary" 
                        style="width: 100%; padding: 1rem; font-size: 1.1rem; cursor: pointer;">
                    Place Order
                </button>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
// Form validation
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    var required = ['full_name', 'email', 'phone', 'address', 'city', 'postal_code', 'payment_method'];
    for(var i = 0; i < required.length; i++) {
        var field = document.querySelector('[name="' + required[i] + '"]');
        if(field && !field.value) {
            e.preventDefault();
            alert('Please fill in all required fields');
            field.focus();
            return false;
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>