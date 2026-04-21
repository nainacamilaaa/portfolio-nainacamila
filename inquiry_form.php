<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

// Mode: 'add' atau 'edit'
$mode = 'add';
$doc  = [];
$id   = $_GET['id'] ?? null;
$pageError = null;

if ($id) {
    $mode = 'edit';
    try {
        $doc = DB::findById($id);
        if (!$doc) {
            header('Location: admin.php?msg=not_found');
            exit;
        }
    } catch (Exception $e) {
        $pageError = $e->getMessage();
    }
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'first_name'   => trim($_POST['first_name']   ?? ''),
        'last_name'    => trim($_POST['last_name']    ?? ''),
        'email'        => trim($_POST['email']        ?? ''),
        'company'      => trim($_POST['company']      ?? ''),
        'inquiry_type' => $_POST['inquiry_type']      ?? 'other',
        'budget'       => trim($_POST['budget']       ?? ''),
        'message'      => trim($_POST['message']      ?? ''),
        'status'       => $_POST['status']            ?? 'new',
    ];

    // Validasi sederhana
    $errors = [];
    if ($data['first_name'] === '') $errors[] = 'Nama depan wajib diisi.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($data['message'] === '') $errors[] = 'Pesan wajib diisi.';

    if (empty($errors)) {
        try {
            if ($mode === 'edit') {
                DB::update($id, $data);
                header('Location: admin.php?msg=updated');
            } else {
                $data['created_at'] = new MongoDB\BSON\UTCDateTime();
                DB::insert($data);
                header('Location: admin.php?msg=added');
            }
            exit;
        } catch (Exception $e) {
            $pageError = $e->getMessage();
        }
    }

    // Repopulate form on error
    $doc = $data;
}

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
function sel(mixed $a, string $b): string {
    return (string)($a ?? '') === $b ? 'selected' : '';
}
$inquiryTypes = ['hire' => '💼 Hire', 'collaboration' => '🤝 Collaboration', 'freelance' => '🎨 Freelance', 'other' => '💬 Other'];
$statusList   = ['new' => '🟢 New', 'read' => '🔵 Read', 'replied' => '🟣 Replied'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $mode === 'edit' ? 'Edit' : 'Tambah' ?> Inquiry — Naina Camila</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@0,300;0,400;0,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    body { background: var(--sand); }
    .form-wrap { max-width: 720px; margin: 0 auto; padding: 32px 24px 80px; }
    .card { background: var(--white); border: 1px solid var(--border); border-radius: 12px; padding: 36px 40px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .form-grid .full { grid-column: 1 / -1; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label {
      font-size: .76rem; font-weight: 600; color: var(--muted);
      text-transform: uppercase; letter-spacing: .06em;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
      padding: 10px 14px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-family: var(--font-body);
      font-size: .9rem;
      background: var(--white);
      color: var(--ink);
      transition: border-color .2s;
      box-sizing: border-box;
      width: 100%;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus { outline: none; border-color: var(--accent); }
    .form-group textarea { resize: vertical; min-height: 120px; }
    .actions { display: flex; gap: 12px; margin-top: 28px; }
    .btn { padding: 10px 24px; border-radius: 8px; font-family: var(--font-body); font-size: .88rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: opacity .2s; }
    .btn-primary { background: var(--ink); color: var(--white); }
    .btn-secondary { background: var(--sand); color: var(--ink); border: 1px solid var(--border); }
    .btn:hover { opacity: .8; }
    .error-list { background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; color: #c2410c; font-size: .84rem; }
    .error-list li { margin-top: 4px; }
    @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } .card { padding: 24px 20px; } }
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
  <div class="form-wrap">
    <div style="margin-bottom: 8px;"><span class="label"><?= $mode === 'edit' ? 'Edit' : 'Tambah' ?> Inquiry</span></div>
    <h1 style="font-family:var(--font-display);font-size:2rem;font-weight:300;margin-bottom:28px;">
      <?= $mode === 'edit' ? '<em>Edit</em> Data' : 'Tambah <em>Inquiry</em>' ?>
    </h1>

    <?php if ($pageError): ?>
    <div class="error-list">⚠️ <?= e($pageError) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="error-list">
      <strong>Terdapat kesalahan:</strong>
      <ul style="margin:6px 0 0 16px;">
        <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <div class="card">
      <form method="POST">
        <div class="form-grid">

          <div class="form-group">
            <label for="first_name">Nama Depan *</label>
            <input type="text" id="first_name" name="first_name"
                   value="<?= e($doc['first_name'] ?? '') ?>" required />
          </div>

          <div class="form-group">
            <label for="last_name">Nama Belakang</label>
            <input type="text" id="last_name" name="last_name"
                   value="<?= e($doc['last_name'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email"
                   value="<?= e($doc['email'] ?? '') ?>" required />
          </div>

          <div class="form-group">
            <label for="company">Perusahaan</label>
            <input type="text" id="company" name="company"
                   value="<?= e($doc['company'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="inquiry_type">Jenis Inquiry</label>
            <select id="inquiry_type" name="inquiry_type">
              <?php foreach ($inquiryTypes as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= sel($doc['inquiry_type'] ?? '', $val) ?>>
                <?= e($label) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="budget">Budget</label>
            <input type="text" id="budget" name="budget"
                   value="<?= e($doc['budget'] ?? '') ?>" placeholder="mis. Rp 5.000.000" />
          </div>

          <div class="form-group full">
            <label for="message">Pesan *</label>
            <textarea id="message" name="message" required><?= e($doc['message'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
              <?php foreach ($statusList as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= sel($doc['status'] ?? 'new', $val) ?>>
                <?= e($label) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

        </div><!-- /.form-grid -->

        <div class="actions">
          <button type="submit" class="btn btn-primary">
            <?= $mode === 'edit' ? '💾 Simpan Perubahan' : '➕ Tambah Inquiry' ?>
          </button>
          <a href="admin.php" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div><!-- /.card -->

  </div>
  </main>

  <footer>
    <p>&copy; 2026 Naina Camila — Admin Panel</p>
  </footer>
</body>
</html>