<?php 
require_once 'includes/header.php'; 
require_once 'includes/cart-functions.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
$stmt->execute([$_GET['id']]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit();
}

if ($_POST && isset($_POST['add_to_cart'])) {
    addToCart($product['id'], $pdo);
    header('Location: cart.php');
    exit();
}
?>

<main class="container" style="margin-top: 100px; padding: 4rem 0;">
    <div style="display: flex; gap: 4rem; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 300px;">
            <img src="assets/<?php echo $product['image']; ?>" 
                 alt="<?php echo htmlspecialchars($product['title']); ?>" 
                 style="width: 100%; height: 400px; object-fit: cover; border-radius: 15px;">
        </div>
        
        <div style="flex: 1;">
            <span class="category-badge category-<?php echo $product['category']; ?>">
                <?php echo ucfirst($product['category']); ?>
            </span>
            <h1 style="font-size: 2.5rem; margin: 1rem 0; color: #1e3c72;"><?php echo htmlspecialchars($product['title']); ?></h1>
            <div class="product-price" style="font-size: 2rem; margin: 1rem 0;">$<?php echo number_format($product['price'], 2); ?></div>
            
            <div style="background: #f8f9fa; padding: 2rem; border-radius: 10px; margin: 2rem 0;">
                <form method="POST">
                    <button type="submit" name="add_to_cart" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.2rem;">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </form>
            </div>
            
            <div style="margin-top: 2rem;">
                <h3>Description</h3>
                <p style="line-height: 1.8; color: #666;"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>