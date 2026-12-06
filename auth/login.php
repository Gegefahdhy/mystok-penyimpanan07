<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (!empty($_SESSION['user_id'])) {
    redirect_to('index.php');
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');

    if ($usernameInput === '' || $passwordInput === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->bind_param('s', $usernameInput);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($passwordInput, (string)$user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['nama'] = (string)$user['nama'];
            $_SESSION['username'] = (string)$user['username'];
            $_SESSION['role'] = (string)$user['role'];

            redirect_to('index.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — MyStok Elektronik</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      background: #0f172a;
      color: #e2e8f0;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 20px;
    }
    .card {
      width: 100%;
      max-width: 390px;
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 28px;
      box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
    }
    .brand {
      font-size: 12px;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #38bdf8;
      font-weight: 700;
      margin-bottom: 6px;
    }
    h1 {
      font-size: 22px;
      margin-bottom: 6px;
      color: #f8fafc;
    }
    .subtitle {
      font-size: 13px;
      color: #94a3b8;
      margin-bottom: 22px;
    }
    .alert {
      background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(248, 113, 113, 0.45);
      color: #fca5a5;
      padding: 10px 12px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 16px;
    }
    .field {
      margin-bottom: 14px;
    }
    label {
      display: block;
      font-size: 13px;
      color: #cbd5e1;
      margin-bottom: 6px;
    }
    input {
      width: 100%;
      padding: 10px 12px;
      border-radius: 8px;
      border: 1px solid #475569;
      background: #0f172a;
      color: #f8fafc;
      font-size: 14px;
    }
    input:focus {
      outline: none;
      border-color: #38bdf8;
    }
    button {
      width: 100%;
      margin-top: 6px;
      padding: 11px 14px;
      border: none;
      border-radius: 8px;
      background: #0284c7;
      color: #ffffff;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }
    button:hover {
      background: #0369a1;
    }
    .hint {
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid #334155;
      font-size: 12px;
      color: #94a3b8;
    }
    code {
      color: #e2e8f0;
      background: #0f172a;
      padding: 2px 6px;
      border-radius: 4px;
    }
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus {
    -webkit-text-fill-color: #f8fafc;
    -webkit-box-shadow: 0 0 0 1000px #0f172a inset;
    transition: background-color 5000s ease-in-out 0s;
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="brand">MyStok Elektronik</div>
    <h1>Masuk Sistem</h1>
    <p class="subtitle">Kelola data barang elektronik dan mutasi stok.</p>

    <?php if ($error !== ''): ?>
      <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="" autocomplete="off">
      <div class="field">
        <label for="username">Username</label>
        <input
          type="text"
          id="username"
          name="username"
          value="<?= e($usernameInput) ?>"
          autocomplete="username"
          required
          autofocus
        >
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          autocomplete="current-password"
          required
        >
      </div>

      <button type="submit">Masuk</button>
    </form>

    <div class="hint">
      Akun awal: <code>admin</code> / <code>admin123</code>
    </div>
  </div>
</body>
</html>