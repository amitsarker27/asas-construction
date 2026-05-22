<?php 
require_once '../includes/config.php'; 
require_once '../includes/auth.php';
requireAdmin();
?>

<?php require_once '../includes/header.php'; ?>
<main class="container" style="margin-top: 100px; padding: 4rem 0;">
    <h1>Manage Users</h1>
    
    <?php
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
    ?>
    
    <div class="admin-section">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span style="padding: 0.3rem 0.8rem; border-radius: 20px; 
                                background: <?php echo $user['role'] == 'admin' ? '#007bff' : '#6c757d'; ?>; 
                                color: white;">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require_once '../includes/footer.php'; ?>