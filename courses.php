<?php 
require_once 'includes/header.php'; 

// Mock data for books only
$products = [
 [
        'id' => 5,
        'title' => 'Diploma Engineering Admission Coaching',
        'category' => 'course',
        'price' => 149.99,
        'image' => 'c1.jpeg'
    ],

  [
        'id' => 6,
        'title' => 'HSE/Safety Professional Courses',
        'category' => 'course',
        'price' => 119.99,
        'image' => 'c2.jpeg'
    ],
     [
        'id' => 7,
        'title' => 'Technical & Design Courses',
        'category' => 'course',
        'price' => 99.99,
        'image' => 'c3.jpeg'
    ]
];
?>

<main class="container" style="margin-top: 100px; padding: 4rem 0;">
    <div class="text-center mb-4">
        <h1>Construction Courses</h1>
        <p>Premium Courses for construction professionals</p>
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