<?php 
require_once 'includes/header.php'; 

$orderId = $_GET['order_id'] ?? 0;
?>

<main class="container" style="margin-top: 100px; padding: 4rem 0; text-align: center;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div class="alert success" style="font-size: 1.2rem;">
            <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745; margin-bottom: 1rem;"></i>
            <h1>Order Successful!</h1>
            <p>Thank you for your purchase. Your order <strong>#<?php echo $orderId; ?></strong> has been placed successfully.</p>
            <p>You will receive a confirmation email shortly.</p>
        </div>
        
        <div style="margin-top: 3rem;">
            <a href="index.php" class="btn btn-primary" style="margin-right: 1rem;">Continue Shopping</a>
            <a href="cart.php" class="btn btn-outline">View Orders</a>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>