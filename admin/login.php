<?php
session_start();

// Hardcoded admin credentials (you can change these)
define('ADMIN_EMAIL', 'admin@asas.com');
define('ADMIN_PASSWORD', 'admin123');

$error = '';
if ($_POST) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $email;
        $_SESSION['admin_name'] = 'Administrator';
        $_SESSION['admin_login_time'] = time();
        
        header('Location: index.php');
        exit();
    } else {
        $error = '❌ Invalid admin credentials!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Asas Construction</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        .logo { font-size: 3rem; margin-bottom: 1rem; }
        h1 { color: #1e3c72; margin-bottom: 0.5rem; font-size: 1.8rem; }
        .badge {
            background: #ff6b35;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 2rem;
        }
        .form-group { margin-bottom: 1.5rem; }
        input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #ff6b35;
        }
        button {
            width: 100%;
            padding: 1rem;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover { background: #e55a2b; }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 0.75rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        .demo-info {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #eee;
            font-size: 0.9rem;
            color: #666;
        }
        .demo-info code {
            background: #f4f4f4;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
        }
        .back-link {
            display: inline-block;
            margin-top: 1rem;
            color: #1e3c72;
            text-decoration: none;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">🔧</div>
        <h1>Admin Panel</h1>
        <div class="badge">SECURE ACCESS ONLY</div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <input type="email" name="email" placeholder="Admin Email" required value="admin@asas.com">
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Admin Password" required>
            </div>
            <button type="submit"><i class="fas fa-lock"></i> Login as Admin</button>
        </form>
        
        <div class="demo-info">
            <p><strong>Demo Credentials:</strong></p>
            <p>Email: <code>admin@asas.com</code></p>
            <p>Password: <code>admin123</code></p>
        </div>
    </div>
</body>
</html>