<?php 
require_once 'includes/header.php'; 

// Mock data for books only
$products = [
    [
        'id' => 8,
        'title' => 'building technology & ideas',
        'category' => 'consultancy',
        'price' => 59.99,
        'image' => 'popup 1.jpg'
    ],
    [
        'id' => 9,
        'title' => 'Project Management Consultancy',
        'category' => 'consultancy',
        'price' => 99.99,
        'image' => 'popup 2.jpg'
    ]
];
?>

<main class="container" style="margin-top: 100px; padding: 4rem 0;">
    <div class="text-center mb-4">
        <h1>consultancy</h1>
        <p>Premium consultancy for construction professionals</p>
    </div>
    
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <img src="assets/<?php echo $product['image']; ?>" 
                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                     class="product-image"
                     onerror="this.src='https://via.placeholder.com/300x250?text=No+Image'">
                <div class="product-info">
                    <span class="category-badge category-<?php echo $product['category']; ?>">
                                <?php echo ucfirst($product['category']); ?>
                            </span>
                    <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                    <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>