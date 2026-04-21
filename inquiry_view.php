<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$id  = $_GET['id'] ?? null;
$doc = [];

if (!$id) {
    header('Location: admin.php');
    exit;
}

try {
    $doc = DB::findById($id);
    if (!$doc) {
        header('Location: admin.php?msg=not_found');
        exit;
    }
    // Auto-mark as 'read' jika masih 'new'
    if (($doc['status'] ?? '') === 'new') {
        DB::updateStatus($id, 'read');
        $doc['status'] = 'read';
    }
} catch (Exception $e) {
    $pageError = $e->getMessage();
}

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
function formatDate(mixed $d): string {
    if ($d instanceof MongoDB\BSON\UTCDateTime) {
        return $d->toDateTime()->setTimezone(new DateTimeZone(TIMEZONE))->format('d M Y, H:i');
    }
    return (string)$d;
}
$typeIcon   = ['hire' => '💼', 'collaboration' => '🤝', 'freelance' => '🎨', 'other' => '💬'];
$statusColors = ['new' => '#16a34a', 'read' => '#2563eb', 'replied' => '#7c3aed'];
$statusBg     = ['new' => '#dcfce7', 'read' => '#dbeafe', 'replied' => '#ede9fe'];
$status = $doc['status'] ?? 'new';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Detail Inquiry — Naina Camila</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@0,300;0,400;0,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    body { background: var(--sand); }
    .view-wrap { max-width: 680px; margin: 0 auto; padding: 32px 24px 80px; }
    .card { background: var(--white); border: 1px solid var(--border); border-radius: 12px; padding: 36px 40px; }
    .meta-row { display: flex; gap: 8px; align-items: center; margin-bottom: 28px; flex-wrap: wrap; }
    .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: .75rem; font-weight: 600; }
    .field { margin-bottom: 20px; }
    .field-label { font-size: .74rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
    .field-value { font-size: .92rem; color: var(--ink); line-height: 1.65; }
    .message-box { background: var(--sand); border-radius: 8px; padding: 16px 18px; font-size: .88rem; line-height: 1.75; color: var(--ink); white-space: pre-wrap; }
    .actions { display: flex; gap: 10px; margin-top: 28px; flex-wrap: wrap; }
    .btn { padding: 10px 20px; border-radius: 8px; font-family: var(--font-body); font-size: .85rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: opacity .2s; }
    .btn-primary { background: var(--ink); color: var(--white); }
    .btn-warning { background: #d97706; color: #fff; }
    .btn-danger  { background: #dc2626; color: #fff; }
    .btn-secondary { background: var(--sand); color: var(--ink); border: 1px solid var(--border); }
    .btn:hover { opacity: .8; }
    .divider { border: none; border-top: 1px solid var(--border); margin: 24px 0; }
    @media (max-width: 600px) { .card { padding: 24px 18px; } }
  </style>
</head>
<body>
  <header>
    <a href="index.html" class="logo">Naina Camila</a>
    <nav><ul>
      <li><a href="admin.php" class="nav-link">← Kembali ke Admin</a></li>
      <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul></nav>
  </header>

  <main>
  <div class="view-wrap">
    <div style="margin-bottom:8px;"><span class="label">Detail Inquiry</span></div>
    <h1 style="font-family:var(--font-display);font-size:2rem;font-weight:300;margin-bottom:24px;">
      <?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?>
    </h1>

    <div class="card">
      <!-- Meta badges -->
      <div class="meta-row">
        <span class="badge" style="background:<?= $statusBg[$status] ?? '#f3f4f6' ?>;color:<?= $statusColors[$status] ?? '#374151' ?>;">
          <?= $status === 'new' ? '🟢' : ($status === 'read' ? '🔵' : '🟣') ?> <?= ucfirst($status) ?>
        </span>
        <span class="badge" style="background:#f3f4f6;color:#374151;">
          <?= $typeIcon[$doc['inquiry_type'] ?? ''] ?? '?' ?> <?= e(ucfirst($doc['inquiry_type'] ?? 'other')) ?>
        </span>
        <span style="font-size:.78rem;color:var(--muted);margin-left:auto;">
          📅 <?= e(formatDate($doc['created_at'] ?? '')) ?>
        </span>
      </div>

      <hr class="divider">

      <!-- Fields -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="field">
          <div class="field-label">Nama</div>
          <div class="field-value"><?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?></div>
        </div>
        <div class="field">
          <div class="field-label">Email</div>
          <div class="field-value">
            <a href="mailto:<?= e($doc['email'] ?? '') ?>" style="color:var(--accent);"><?= e($doc['email'] ?? '—') ?></a>
          </div>
        </div>
        <div class="field">
          <div class="field-label">Perusahaan</div>
          <div class="field-value"><?= e($doc['company'] ?? '—') ?></div>
        </div>
        <div class="field">
          <div class="field-label">Budget</div>
          <div class="field-value"><?= e($doc['budget'] ?? '—') ?></div>
        </div>
      </div>

      <hr class="divider">

      <div class="field">
        <div class="field-label">Pesan</div>
        <div class="message-box"><?= e($doc['message'] ?? '') ?></div>
      </div>

      <!-- Quick reply mailto -->
      <div class="field" style="margin-top:20px;">
        <div class="field-label">Quick Reply</div>
        <a href="mailto:<?= e($doc['email'] ?? '') ?>?subject=Re: Inquiry dari <?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?>"
           class="btn btn-primary" style="display:inline-flex;">
          ✉️ Balas via Email
        </a>
      </div>

      <hr class="divider">

      <!-- Actions -->
      <div class="actions">
        <a href="inquiry_form.php?id=<?= e($id) ?>" class="btn btn-warning">✏️ Edit</a>
        <a href="inquiry_delete.php?id=<?= e($id) ?>" class="btn btn-danger">🗑️ Hapus</a>
        <a href="admin.php" class="btn btn-secondary">← Kembali</a>
      </div>
    </div>
  </div>
  </main>

  <footer>
    <p>&copy; 2026 Naina Camila — Admin Panel</p>
  </footer>
</body>
</html>