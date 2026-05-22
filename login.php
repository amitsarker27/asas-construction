<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
if ($_POST) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if (login($email, $password, $pdo)) {
        if (isAdmin()) {
            header('Location: admin/index.php');
        } else {
            header('Location: index.php');
        }
        exit();
    } else {
        $error = 'Invalid credentials!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Asas Construction</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:     #0d0d0d;
            --panel:  #141414;
            --border: #252525;
            --gold:   #c9a84c;
            --text:   #f0ece4;
            --muted:  #5a5652;
            --error:  #d94f4f;
        }

        body {
            min-height: 100vh;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
            background-image:
                linear-gradient(rgba(201,168,76,.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201,168,76,.04) 1px, transparent 1px);
            background-size: 56px 56px;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 52px 44px 44px;
            position: relative;
            animation: rise .5s cubic-bezier(.16,1,.3,1) both;
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            border-radius: 4px 4px 0 0;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 36px;
        }

        .logo-diamond {
            width: 28px;
            height: 28px;
            border: 2px solid var(--gold);
            transform: rotate(45deg);
            position: relative;
            flex-shrink: 0;
        }

        .logo-diamond::after {
            content: '';
            position: absolute;
            inset: 5px;
            background: var(--gold);
        }

        .logo-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px;
            letter-spacing: 0.15em;
            color: var(--gold);
        }

        h2 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 40px;
            letter-spacing: 0.04em;
            line-height: 1;
            margin-bottom: 32px;
        }

        .alert-error {
            background: rgba(217,79,79,.07);
            border: 1px solid rgba(217,79,79,.3);
            border-left: 3px solid var(--error);
            color: #e07878;
            padding: 11px 14px;
            font-size: 13px;
            border-radius: 2px;
            margin-bottom: 24px;
            animation: fadeIn .3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .field {
            position: relative;
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            font-size: 11px;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 7px;
            font-weight: 500;
            transition: color .2s;
        }

        .field:focus-within label { color: var(--gold); }

        .field input {
            width: 100%;
            background: rgba(255,255,255,.03);
            border: 1px solid var(--border);
            border-radius: 2px;
            padding: 13px 14px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--text);
            outline: none;
            transition: border-color .2s, background .2s;
        }

        .field input::placeholder { color: #2e2c2a; }

        .field input:focus {
            border-color: var(--gold);
            background: rgba(201,168,76,.04);
        }

        .btn {
            width: 100%;
            margin-top: 10px;
            padding: 14px;
            background: var(--gold);
            border: none;
            border-radius: 2px;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 17px;
            letter-spacing: 0.14em;
            color: #0d0d0d;
            cursor: pointer;
            transition: background .2s, transform .1s;
        }

        .btn:hover  { background: #d4b060; }
        .btn:active { transform: scale(.98); }

        .footer-link {
            margin-top: 24px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        .footer-link a {
            color: var(--gold);
            text-decoration: none;
            border-bottom: 1px solid transparent;
            transition: border-color .2s;
        }

        .footer-link a:hover { border-color: var(--gold); }

        @media (max-width: 480px) {
            .card { padding: 40px 28px 36px; margin: 16px; }
        }
    </style>
</head>
<body>

    <div class="card">
        <div class="logo">
            <div class="logo-diamond"></div>
            <span class="logo-name">Asas Construction</span>
        </div>

        <h2>Sign In</h2>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@email.com" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>

        <p class="footer-link">No account? <a href="register.php">Create one</a></p>
    </div>

</body>
</html>