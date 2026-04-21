<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: admin.php?msg=invalid');
    exit;
}

// Konfirmasi DELETE via POST (form di admin.php mengirim POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        DB::delete($id);
        header('Location: admin.php?msg=deleted');
    } catch (Exception $e) {
        header('Location: admin.php?msg=error&detail=' . urlencode($e->getMessage()));
    }
    exit;
}

// Tampilkan halaman konfirmasi
require_once __DIR__ . '/includes/config.php';

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

$doc = [];
try {
    $doc = DB::findById($id) ?? [];
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Hapus Inquiry — Naina Camila</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@0,300;0,400;0,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    body { background: var(--sand); display: flex; align-items: center; justify-content: center; min-height: 70vh; }
    .confirm-card {
      background: var(--white);
      border: 1px solid #fecaca;
      border-radius: 16px;
      padding: 40px 36px;
      max-width: 440px;
      width: 100%;
      text-align: center;
      box-shadow: 0 4px 24px rgba(0,0,0,.06);
    }
    .danger-icon { font-size: 2.5rem; margin-bottom: 12px; }
    .confirm-card h2 { font-family: var(--font-display); font-size: 1.6rem; font-weight: 300; margin-bottom: 8px; }
    .confirm-card p { font-size: .88rem; color: var(--muted); margin-bottom: 6px; line-height: 1.6; }
    .name-highlight { font-weight: 600; color: var(--ink); }
    .actions { display: flex; gap: 12px; justify-content: center; margin-top: 28px; }
    .btn { padding: 10px 24px; border-radius: 8px; font-family: var(--font-body); font-size: .88rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; transition: opacity .2s; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-cancel { background: var(--sand); color: var(--ink); border: 1px solid var(--border); }
    .btn:hover { opacity: .8; }
  </style>
</head>
<body>
  <div class="confirm-card">
    <div class="danger-icon">🗑️</div>
    <h2>Hapus <em style="font-style:italic;">Inquiry?</em></h2>
    <?php if ($doc): ?>
    <p>Anda akan menghapus inquiry dari:</p>
    <p class="name-highlight">
      <?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?>
      <?php if (!empty($doc['email'])): ?><br><span style="font-weight:400;font-size:.83rem;"><?= e($doc['email']) ?></span><?php endif; ?>
    </p>
    <?php endif; ?>
    <p style="margin-top:12px;color:#dc2626;font-size:.82rem;">Tindakan ini tidak bisa dibatalkan.</p>

    <div class="actions">
      <form method="POST">
        <input type="hidden" name="confirm_delete" value="1">
        <button type="submit" class="btn btn-danger">Ya, Hapus</button>
      </form>
      <a href="admin.php" class="btn btn-cancel">Batal</a>
    </div>
  </div>
</body>
</html>