<?php
session_start();

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $ADMIN_USER = 'admin';
    $ADMIN_PASS = 'naina2026';

    if ($username === $ADMIN_USER && $password === $ADMIN_PASS) {
        session_regenerate_id(true); 
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — Naina Camila Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@0,300;0,400;0,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    body {
      background: var(--sand);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }
    .login-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 48px 40px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 4px 24px rgba(0,0,0,.06);
    }
    .login-card h1 {
      font-family: var(--font-display);
      font-size: 2rem;
      font-weight: 300;
      margin-bottom: 4px;
    }
    .login-card .subtitle {
      font-size: .82rem;
      color: var(--muted);
      margin-bottom: 32px;
    }
    .form-group {
      margin-bottom: 18px;
    }
    .form-group label {
      display: block;
      font-size: .78rem;
      font-weight: 500;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .06em;
      margin-bottom: 6px;
    }
    .form-group input {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-family: var(--font-body);
      font-size: .9rem;
      background: var(--white);
      color: var(--ink);
      box-sizing: border-box;
      transition: border-color .2s;
    }
    .form-group input:focus {
      outline: none;
      border-color: var(--accent);
    }
    .btn-login {
      width: 100%;
      padding: 12px;
      background: var(--ink);
      color: var(--white);
      border: none;
      border-radius: 8px;
      font-family: var(--font-body);
      font-size: .9rem;
      font-weight: 500;
      cursor: pointer;
      margin-top: 8px;
      transition: opacity .2s;
    }
    .btn-login:hover { opacity: .85; }
    .error-msg {
      background: #fff7ed;
      border: 1px solid #fed7aa;
      color: #c2410c;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: .83rem;
      margin-bottom: 18px;
    }
    .back-link {
      display: block;
      text-align: center;
      margin-top: 20px;
      font-size: .8rem;
      color: var(--muted);
      text-decoration: none;
    }
    .back-link:hover { color: var(--ink); }
  </style>
</head>
<body>
  <div class="login-card">
    <h1>Admin <em style="font-style:italic;">Login</em></h1>
    <p class="subtitle">Naina Camila — Panel Administrasi</p>

    <?php if ($error): ?>
    <div class="error-msg">⚠️ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
               placeholder="admin" required autofocus />
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required />
      </div>
      <button type="submit" class="btn-login">Masuk →</button>
    </form>

    <a href="index.html" class="back-link">← Kembali ke website</a>
  </div>
</body>
</html>