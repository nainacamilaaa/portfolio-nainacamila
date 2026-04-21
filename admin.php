<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

// Handle inline status update (dari dropdown)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'], $_POST['status'])) {
    $allowed = ['new', 'read', 'replied'];
    if (in_array($_POST['status'], $allowed)) {
        DB::updateStatus($_POST['update_id'], $_POST['status']);
    }
    header('Location: admin.php');
    exit;
}

// Flash messages
$flashMessages = [
    'added'     => ['✅ Inquiry berhasil ditambahkan.', '#dcfce7', '#16a34a'],
    'updated'   => ['✏️ Inquiry berhasil diperbarui.', '#dbeafe', '#1d4ed8'],
    'deleted'   => ['🗑️ Inquiry berhasil dihapus.', '#fee2e2', '#dc2626'],
    'not_found' => ['⚠️ Inquiry tidak ditemukan.', '#fff7ed', '#c2410c'],
    'invalid'   => ['⚠️ Request tidak valid.', '#fff7ed', '#c2410c'],
    'error'     => ['⚠️ Terjadi kesalahan: ' . htmlspecialchars($_GET['detail'] ?? '', ENT_QUOTES, 'UTF-8'), '#fff7ed', '#c2410c'],
];
$flashMsg = $_GET['msg'] ?? null;

// Ambil semua data dari MongoDB
$inquiries = [];
$dbError   = null;
try {
    $inquiries = DB::findAll();
} catch (Exception $e) {
    $dbError = $e->getMessage();
}

// Hitung statistik
$total   = count($inquiries);
$new     = count(array_filter($inquiries, fn($i) => ($i['status'] ?? '') === 'new'));
$read    = count(array_filter($inquiries, fn($i) => ($i['status'] ?? '') === 'read'));
$replied = count(array_filter($inquiries, fn($i) => ($i['status'] ?? '') === 'replied'));

// Search / filter
$search     = trim($_GET['search'] ?? '');
$filterType = $_GET['type']   ?? '';
$filterStat = $_GET['status'] ?? '';

if ($search || $filterType || $filterStat) {
    $inquiries = array_filter($inquiries, function ($doc) use ($search, $filterType, $filterStat) {
        $fullName = strtolower(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? ''));
        $email    = strtolower($doc['email'] ?? '');
        $msg      = strtolower($doc['message'] ?? '');
        $q        = strtolower($search);

        if ($search && !str_contains($fullName, $q) && !str_contains($email, $q) && !str_contains($msg, $q)) {
            return false;
        }
        if ($filterType && ($doc['inquiry_type'] ?? '') !== $filterType) return false;
        if ($filterStat && ($doc['status']       ?? '') !== $filterStat) return false;
        return true;
    });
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

$statusColors = ['new' => '#16a34a', 'read' => '#2563eb', 'replied' => '#7c3aed'];
$statusBg     = ['new' => '#dcfce7', 'read' => '#dbeafe', 'replied' => '#ede9fe'];
$typeIcon     = ['hire' => '💼', 'collaboration' => '🤝', 'freelance' => '🎨', 'other' => '💬'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin — Naina Camila</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@0,300;0,400;0,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    body { background: var(--sand); }
    .admin-wrap { max-width: 1200px; margin: 0 auto; padding: 32px 24px 80px; }

    /* Stats */
    .stat-grid  { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin: 28px 0; }
    .stat-card  { background: var(--white); border: 1px solid var(--border); border-radius: 12px; padding: 20px 24px; }
    .stat-num   { font-family: var(--font-display); font-size: 2.4rem; font-weight: 300; line-height: 1; }
    .stat-label { font-size: .78rem; color: var(--muted); margin-top: 4px; text-transform: uppercase; letter-spacing: .05em; }

    /* Toolbar */
    .toolbar { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
    .toolbar input[type=text],
    .toolbar select {
      padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px;
      font-family: var(--font-body); font-size: .84rem; background: var(--white); color: var(--ink);
    }
    .toolbar input[type=text] { width: 220px; }
    .toolbar input[type=text]:focus,
    .toolbar select:focus { outline: none; border-color: var(--accent); }

    /* Table */
    .table-wrap { background: var(--white); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
    table       { width: 100%; border-collapse: collapse; font-size: .84rem; }
    thead th    { padding: 12px 16px; text-align: left; font-size: .72rem; font-weight: 600; color: var(--muted); letter-spacing: .06em; text-transform: uppercase; background: var(--sand); border-bottom: 1px solid var(--border); }
    tbody td    { padding: 13px 16px; border-bottom: 1px solid var(--border); vertical-align: top; }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: rgba(0,0,0,.018); }

    .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: .72rem; font-weight: 600; }
    .msg-preview { color: var(--muted); font-size: .79rem; line-height: 1.5; max-width: 260px; }
    select.status-select { font-size: .78rem; padding: 4px 8px; border: 1px solid var(--border); border-radius: 6px; background: var(--white); cursor: pointer; }

    /* Action buttons */
    .btn-group { display: flex; gap: 6px; flex-wrap: wrap; }
    .btn-sm {
      padding: 5px 10px; border-radius: 6px; font-size: .75rem; font-weight: 500;
      text-decoration: none; cursor: pointer; border: none; display: inline-flex;
      align-items: center; gap: 4px; transition: opacity .18s; white-space: nowrap;
    }
    .btn-view   { background: #e0f2fe; color: #0369a1; }
    .btn-edit   { background: #fef3c7; color: #92400e; }
    .btn-delete { background: #fee2e2; color: #991b1b; }
    .btn-sm:hover { opacity: .75; }

    /* Top-right add button */
    .btn-add { background: var(--ink); color: var(--white); padding: 9px 18px; border-radius: 8px; font-size: .85rem; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: opacity .2s; }
    .btn-add:hover { opacity: .82; }

    /* Flash */
    .flash { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: .85rem; border: 1px solid; }

    /* User info */
    .user-chip { font-size: .78rem; color: var(--muted); background: var(--white); border: 1px solid var(--border); border-radius: 20px; padding: 4px 12px; }

    @media (max-width: 900px) {
      .stat-grid { grid-template-columns: 1fr 1fr; }
      table { display: block; overflow-x: auto; }
    }
    @media (max-width: 600px) {
      .toolbar { flex-direction: column; align-items: stretch; }
      .toolbar input[type=text] { width: 100%; box-sizing: border-box; }
    }
  </style>
</head>
<body>
  <header>
    <a href="index.html" class="logo">Naina Camila</a>
    <nav><ul>
      <li><span class="user-chip">👤 <?= e($_SESSION['admin_user'] ?? 'admin') ?></span></li>
      <li><a href="index.html" class="nav-link">← Site</a></li>
      <li><a href="logout.php" class="nav-link">Logout</a></li>
    </ul></nav>
  </header>

  <main>
  <div class="admin-wrap">
    <div style="margin-bottom:8px;"><span class="label">Admin Panel</span></div>
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:8px;">
      <h1 style="font-family:var(--font-display);font-size:2.2rem;font-weight:300;margin:0;">
        Contact <em style="font-style:italic;">Inquiries</em>
      </h1>
      <a href="inquiry_form.php" class="btn-add">➕ Tambah Inquiry</a>
    </div>

    <!-- Flash message -->
    <?php if ($flashMsg && isset($flashMessages[$flashMsg])): ?>
    <?php [$fText, $fBg, $fColor] = $flashMessages[$flashMsg]; ?>
    <div class="flash" style="background:<?= $fBg ?>;border-color:<?= $fColor ?>;color:<?= $fColor ?>;">
      <?= $fText ?>
    </div>
    <?php endif; ?>

    <?php if ($dbError): ?>
    <div class="flash" style="background:#fff7ed;border-color:#fed7aa;color:#c2410c;">
      ⚠️ Database error: <?= e($dbError) ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-num"><?= $total ?></div>
        <div class="stat-label">Total Inquiry</div>
      </div>
      <div class="stat-card" style="border-left:3px solid #16a34a;">
        <div class="stat-num" style="color:#16a34a;"><?= $new ?></div>
        <div class="stat-label">New</div>
      </div>
      <div class="stat-card" style="border-left:3px solid #2563eb;">
        <div class="stat-num" style="color:#2563eb;"><?= $read ?></div>
        <div class="stat-label">Read</div>
      </div>
      <div class="stat-card" style="border-left:3px solid #7c3aed;">
        <div class="stat-num" style="color:#7c3aed;"><?= $replied ?></div>
        <div class="stat-label">Replied</div>
      </div>
    </div>

    <!-- Toolbar: search & filter -->
    <form method="GET" class="toolbar">
      <input type="text" name="search" placeholder="🔍 Cari nama, email, pesan…"
             value="<?= e($search) ?>" />
      <select name="type">
        <option value="">Semua Jenis</option>
        <option value="hire"          <?= $filterType === 'hire'          ? 'selected' : '' ?>>💼 Hire</option>
        <option value="collaboration" <?= $filterType === 'collaboration' ? 'selected' : '' ?>>🤝 Collaboration</option>
        <option value="freelance"     <?= $filterType === 'freelance'     ? 'selected' : '' ?>>🎨 Freelance</option>
        <option value="other"         <?= $filterType === 'other'         ? 'selected' : '' ?>>💬 Other</option>
      </select>
      <select name="status">
        <option value="">Semua Status</option>
        <option value="new"     <?= $filterStat === 'new'     ? 'selected' : '' ?>>🟢 New</option>
        <option value="read"    <?= $filterStat === 'read'    ? 'selected' : '' ?>>🔵 Read</option>
        <option value="replied" <?= $filterStat === 'replied' ? 'selected' : '' ?>>🟣 Replied</option>
      </select>
      <button type="submit" style="padding:8px 16px;background:var(--ink);color:var(--white);border:none;border-radius:8px;font-size:.84rem;cursor:pointer;">Filter</button>
      <?php if ($search || $filterType || $filterStat): ?>
      <a href="admin.php" style="font-size:.82rem;color:var(--muted);text-decoration:none;">✕ Reset</a>
      <?php endif; ?>
    </form>

    <!-- Table -->
    <?php if (empty($inquiries)): ?>
    <div style="text-align:center;padding:60px;color:var(--muted);background:var(--white);border:1px solid var(--border);border-radius:12px;">
      <?= $search || $filterType || $filterStat ? 'Tidak ada hasil yang cocok dengan filter.' : 'Belum ada inquiry yang masuk.' ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Tanggal</th>
            <th>Nama</th>
            <th>Email</th>
            <th>Jenis</th>
            <th>Budget</th>
            <th>Pesan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_values($inquiries) as $i => $doc): ?>
          <?php $docId = (string)($doc['_id'] ?? ''); ?>
          <tr>
            <td style="color:var(--muted);font-size:.75rem;"><?= $i + 1 ?></td>

            <td style="white-space:nowrap;font-size:.78rem;color:var(--muted);">
              <?= e(formatDate($doc['created_at'] ?? '')) ?>
            </td>

            <td>
              <strong><?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?></strong>
              <?php if (!empty($doc['company'])): ?>
              <div style="font-size:.75rem;color:var(--muted);"><?= e($doc['company']) ?></div>
              <?php endif; ?>
            </td>

            <td>
              <a href="mailto:<?= e($doc['email'] ?? '') ?>" style="color:var(--accent);font-size:.83rem;">
                <?= e($doc['email'] ?? '') ?>
              </a>
            </td>

            <td style="white-space:nowrap;">
              <?= $typeIcon[$doc['inquiry_type'] ?? ''] ?? '?' ?> <?= e(ucfirst($doc['inquiry_type'] ?? '')) ?>
            </td>

            <td style="font-size:.78rem;color:var(--muted);white-space:nowrap;">
              <?= e($doc['budget'] ?? '—') ?>
            </td>

            <td>
              <div class="msg-preview">
                <?= e(mb_substr($doc['message'] ?? '', 0, 90)) ?><?= mb_strlen($doc['message'] ?? '') > 90 ? '…' : '' ?>
              </div>
            </td>

            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="update_id" value="<?= e($docId) ?>">
                <select name="status" class="status-select"
                        onchange="this.form.submit()"
                        style="border-color:<?= $statusColors[$doc['status'] ?? 'new'] ?? '#ccc' ?>;">
                  <option value="new"     <?= ($doc['status'] ?? '') === 'new'     ? 'selected' : '' ?>>🟢 New</option>
                  <option value="read"    <?= ($doc['status'] ?? '') === 'read'    ? 'selected' : '' ?>>🔵 Read</option>
                  <option value="replied" <?= ($doc['status'] ?? '') === 'replied' ? 'selected' : '' ?>>🟣 Replied</option>
                </select>
              </form>
            </td>

            <td>
              <div class="btn-group">
                <a href="inquiry_view.php?id=<?= e($docId) ?>"   class="btn-sm btn-view">👁 View</a>
                <a href="inquiry_form.php?id=<?= e($docId) ?>"   class="btn-sm btn-edit">✏️ Edit</a>
                <a href="inquiry_delete.php?id=<?= e($docId) ?>" class="btn-sm btn-delete">🗑️ Hapus</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p style="font-size:.78rem;color:var(--muted);margin-top:10px;text-align:right;">
      Menampilkan <?= count($inquiries) ?> dari <?= $total ?> inquiry
    </p>
    <?php endif; ?>

  </div>
  </main>

  <footer>
    <p>&copy; 2026 Naina Camila — Admin Panel</p>
  </footer>
</body>
</html>