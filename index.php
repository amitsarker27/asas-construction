<?php 
require_once 'includes/header.php'; 

// Fetch products from DATABASE (not mock data)
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC LIMIT 6");
$featuredProducts = $stmt->fetchAll();
?>

<main>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-overlay"></div>

        <!-- Floating Images -->
        <img src="assets/popup 1.jpg" class="floating img1">
        <img src="assets/popup 2.jpg" class="floating img2">
        <img src="assets/popup 3.jpg" class="floating img3">
        <img src="assets/popup 4.jpg" class="floating img4">

        <div class="hero-content">
            <h1>Asas Construction & Consultancy</h1>
            <p>Premium Construction Books, Expert Courses & Professional Consultancy Services</p>
            <a href="#featured" class="hero-btn">Explore Services</a>
        </div>
    </section>

    <!-- Featured Products -->
    <section id="featured" class="container">
      <div class="text-center mb-4">
            <h2>Featured Products & Services</h2>
            <p class="text-muted">Discover our premium construction resources</p>
        </div>    
    <div class="company-description">
              <p>Asas Construction & Consultancy is a premier provider of construction education and professional services. We specialize in delivering high-quality construction books, expert-led courses, and professional consultancy services to help builders, engineers, and construction professionals excel in their careers.</p>
       
      

        <div class="products-grid">
            <?php if(count($featuredProducts) > 0): ?>
                <?php foreach ($featuredProducts as $product): ?>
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
            <?php else: ?>
                <p>No products found in database.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once 'includes/footer.php'; ?>