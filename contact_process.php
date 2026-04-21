<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/validator.php';
require_once __DIR__ . '/includes/db.php';

// Hanya izinkan POST 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.html');
    exit;
}

// Validasi
$validator = new Validator();
$isValid   = $validator->validate($_POST);
$errors    = $validator->getErrors();
$formData  = $validator->getData();

// Jika valid → simpan ke MongoDB
$insertedId  = null;
$dbError     = null;
$submittedAt = null;

if ($isValid) {
    $submittedAt = new DateTime('now', new DateTimeZone(TIMEZONE));

    $document = array_merge($formData, [
        'full_name'    => $formData['first_name'] . ' ' . $formData['last_name'],
        'status'       => 'new',                      
        'ip_address'   => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent'   => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'created_at'   => new MongoDB\BSON\UTCDateTime($submittedAt->getTimestamp() * 1000),
        'updated_at'   => new MongoDB\BSON\UTCDateTime($submittedAt->getTimestamp() * 1000),
    ]);

    try {
        $insertedId = DB::insert($document);
    } catch (Exception $e) {
        $dbError = 'Gagal menyimpan data: ' . $e->getMessage();
        $isValid = false; // perlakukan sebagai error
    }
}

$inquiryLabels = [
    'hire'          => '💼 Hire Me — Full-time / Part-time',
    'collaboration' => '🤝 Collaboration — Work on a project',
    'freelance'     => '🎨 Freelance — UI/UX or Frontend',
    'other'         => '💬 Just Saying Hi',
];
$budgetLabels = [
    ''          => 'Prefer not to say',
    'under_1m'  => 'Under Rp 1.000.000',
    '1m_5m'     => 'Rp 1.000.000 – Rp 5.000.000',
    '5m_15m'    => 'Rp 5.000.000 – Rp 15.000.000',
    'above_15m' => 'Above Rp 15.000.000',
    'discuss'   => 'Let\'s discuss',
];
$timelineLabels = [
    ''           => '—',
    'asap'       => 'ASAP',
    '1_month'    => 'Within 1 month',
    '1_3_months' => '1 – 3 months',
    'flexible'   => 'Flexible / Not sure yet',
];
$sourceLabels = [
    ''         => '—',
    'linkedin'  => 'LinkedIn',
    'github'    => 'GitHub',
    'instagram' => 'Instagram',
    'referral'  => 'Referral / Word of mouth',
    'google'    => 'Google Search',
    'other'     => 'Other',
];

// ini helper untuk escape HTML untuk output aman
function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $isValid ? 'Inquiry Sent! ✦' : 'Oops — Check Your Form' ?> — Naina Camila</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/main.css">
  <style>
    /* ── Animations ── */
    @keyframes fadeUp   { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:translateY(0); } }
    @keyframes fadeIn   { from { opacity:0; } to { opacity:1; } }
    @keyframes checkPop { 0%{transform:scale(0) rotate(-10deg);opacity:0} 70%{transform:scale(1.15) rotate(3deg);opacity:1} 100%{transform:scale(1) rotate(0);} }
    @keyframes pulse    { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }
    @keyframes shimmer  { 0%{background-position:200% center} 100%{background-position:-200% center} }

    .result-wrap  { max-width: 760px; margin: 80px auto; padding: 0 24px 80px; animation: fadeUp .6s ease both; }
    .result-card  { border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }

    /* ── Success ── */
    .card-header-success {
      padding: 48px 40px 40px;
      background: linear-gradient(135deg, #f9f5f0 0%, #f2ebe3 100%);
      text-align: center;
      border-bottom: 1px solid var(--border);
      position: relative;
    }
    .check-circle {
      width: 72px; height: 72px;
      background: var(--ink);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 24px;
      animation: checkPop .5s cubic-bezier(.34,1.56,.64,1) .2s both;
    }
    .check-circle svg { stroke: white; width: 32px; height: 32px; }

    /* ── Error ── */
    .card-header-error {
      padding: 40px 40px 32px;
      background: #fff8f8;
      text-align: center;
      border-bottom: 1px solid #fde8e8;
    }
    .error-icon {
      width: 68px; height: 68px;
      background: #fee2e2;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 20px;
      font-size: 2rem;
    }
    .error-list {
      list-style: none; padding: 0; margin: 0;
      display: flex; flex-direction: column; gap: 8px;
    }
    .error-list li {
      display: flex; align-items: flex-start; gap: 10px;
      padding: 10px 14px;
      background: #fff;
      border: 1px solid #fca5a5;
      border-radius: 8px;
      font-size: .85rem;
      color: #b91c1c;
    }
    .error-list li::before { content: '✗'; font-weight: 700; flex-shrink: 0; }

    /* ── Summary table ── */
    .summary-body { padding: 32px 40px; }
    .summary-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0;
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow: hidden;
      margin: 24px 0;
      font-size: .85rem;
    }
    .summary-row {
      display: contents;
    }
    .summary-row > * {
      padding: 12px 16px;
      border-bottom: 1px solid var(--border);
    }
    .summary-row:last-child > * { border-bottom: none; }
    .summary-label { color: var(--muted); background: var(--sand); font-weight: 500; }
    .summary-value { color: var(--ink); word-break: break-word; }

    .meta-id {
      font-family: monospace; font-size: .78rem;
      padding: 6px 12px; background: var(--sand);
      border-radius: 6px; color: var(--muted);
      display: inline-block; margin-top: 4px;
    }
    .back-btn {
      display: inline-block; margin-top: 32px;
      padding: 12px 28px;
      background: var(--ink); color: var(--white);
      border: none; border-radius: 6px;
      font-family: var(--font-body); font-size: .85rem;
      font-weight: 600; letter-spacing: .05em; text-transform: uppercase;
      text-decoration: none; cursor: pointer;
      transition: background .25s, transform .2s;
    }
    .back-btn:hover { background: var(--accent); transform: translateY(-2px); }
    .retry-btn {
      display: inline-block; margin-top: 16px;
      padding: 12px 28px;
      background: transparent; color: var(--ink);
      border: 1px solid var(--border); border-radius: 6px;
      font-family: var(--font-body); font-size: .85rem; font-weight: 600;
      letter-spacing: .05em; text-transform: uppercase;
      text-decoration: none; cursor: pointer;
      transition: border-color .25s, transform .2s;
    }
    .retry-btn:hover { border-color: var(--ink); transform: translateY(-2px); }

    /* ── Progress step indikator ── */
    .steps {
      display: flex; justify-content: center; align-items: center;
      gap: 0; margin-bottom: 48px;
      font-size: .78rem; color: var(--muted);
    }
    .step { display: flex; align-items: center; gap: 8px; }
    .step-dot {
      width: 28px; height: 28px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: .75rem; font-weight: 600;
    }
    .step-dot.done   { background: var(--ink); color: white; }
    .step-dot.active { background: var(--accent); color: white; }
    .step-dot.todo   { background: var(--border); color: var(--muted); }
    .step-line { width: 40px; height: 1px; background: var(--border); margin: 0 4px; }
    .step-line.done-line { background: var(--ink); }

    @media (max-width: 600px) {
      .summary-grid { grid-template-columns: 1fr; }
      .summary-label { border-bottom: none; padding-bottom: 4px; }
      .summary-body { padding: 24px 20px; }
      .card-header-success, .card-header-error { padding: 32px 20px 28px; }
    }
  </style>
</head>
<body>

  <header>
    <a href="index.html" class="logo">Naina Camila</a>
    <nav>
      <ul>
        <li><a href="index.html" class="nav-link">Home</a></li>
        <li><a href="about.html" class="nav-link">About</a></li>
        <li><a href="skill.html" class="nav-link">Skills</a></li>
        <li><a href="project.html" class="nav-link">Project</a></li>
        <li><a href="contact.html" class="nav-link active">Contact</a></li>
      </ul>
    </nav>
    <button class="theme-toggle light-mode" id="themeToggle" title="Toggle dark mode">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="5"></circle>
        <line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>
        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
        <line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>
        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
      </svg>
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
      </svg>
    </button>
  </header>

  <main>
    <div class="result-wrap">

      <!-- Step Progress -->
      <div class="steps">
        <div class="step">
          <div class="step-dot done">✓</div>
          <span>Form</span>
        </div>
        <div class="step-line done-line"></div>
        <div class="step">
          <div class="step-dot done">✓</div>
          <span>Validasi</span>
        </div>
        <div class="step-line <?= $isValid ? 'done-line' : '' ?>"></div>
        <div class="step">
          <div class="step-dot <?= $isValid ? 'done' : 'active' ?>"><?= $isValid ? '✓' : '!' ?></div>
          <span>Simpan</span>
        </div>
        <div class="step-line <?= $isValid ? 'done-line' : '' ?>"></div>
        <div class="step">
          <div class="step-dot <?= $isValid ? 'active' : 'todo' ?>"><?= $isValid ? '★' : '4' ?></div>
          <span>Respon</span>
        </div>
      </div>

      <?php if ($isValid): ?>
      <!-- ═══════════════ SUCCESS ═══════════════ -->
      <div class="result-card">
        <div class="card-header-success">
          <div class="check-circle">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
          </div>
          <span class="label">Inquiry Received</span>
          <h1 style="font-family:var(--font-display);font-size:clamp(1.8rem,3vw,2.6rem);font-weight:300;line-height:1.15;margin:12px 0 8px;">
            Terima kasih, <em style="font-style:italic;"><?= e($formData['first_name']) ?>!</em>
          </h1>
          <p style="color:var(--muted);font-size:.95rem;max-width:480px;margin:0 auto 20px;">
            Pesanmu sudah masuk. Saya akan membalasnya dalam <strong><?= REPLY_WITHIN ?></strong>. 
            Stay tuned! ✦
          </p>
          <div style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border:1px solid var(--border);border-radius:40px;font-size:.8rem;color:var(--muted);">
            <span style="width:7px;height:7px;background:var(--green);border-radius:50%;animation:pulse 2s infinite;display:inline-block;"></span>
            Data tersimpan di database
          </div>
        </div>

        <div class="summary-body">
          <h2 style="font-family:var(--font-display);font-size:1.3rem;font-weight:300;margin:0 0 6px;">
            Ringkasan <em style="font-style:italic;">inquiry-mu</em>
          </h2>
          <p style="font-size:.82rem;color:var(--muted);margin:0 0 20px;">
            Berikut data yang berhasil kami terima dan simpan:
          </p>

          <div class="summary-grid">
            <div class="summary-row">
              <div class="summary-label">📋 ID Inquiry</div>
              <div class="summary-value"><span class="meta-id"><?= e($insertedId) ?></span></div>
            </div>
            <div class="summary-row">
              <div class="summary-label">👤 Nama Lengkap</div>
              <div class="summary-value"><?= e($formData['first_name'] . ' ' . $formData['last_name']) ?></div>
            </div>
            <div class="summary-row">
              <div class="summary-label">📧 Email</div>
              <div class="summary-value"><?= e($formData['email']) ?></div>
            </div>
            <?php if ($formData['company']): ?>
            <div class="summary-row">
              <div class="summary-label">🏢 Perusahaan</div>
              <div class="summary-value"><?= e($formData['company']) ?></div>
            </div>
            <?php endif; ?>
            <div class="summary-row">
              <div class="summary-label">🎯 Jenis Inquiry</div>
              <div class="summary-value"><?= e($inquiryLabels[$formData['inquiry_type']] ?? $formData['inquiry_type']) ?></div>
            </div>
            <?php if ($formData['budget']): ?>
            <div class="summary-row">
              <div class="summary-label">💰 Budget</div>
              <div class="summary-value"><?= e($budgetLabels[$formData['budget']] ?? '—') ?></div>
            </div>
            <?php endif; ?>
            <?php if ($formData['timeline']): ?>
            <div class="summary-row">
              <div class="summary-label">🗓 Timeline</div>
              <div class="summary-value"><?= e($timelineLabels[$formData['timeline']] ?? '—') ?></div>
            </div>
            <?php endif; ?>
            <?php if ($formData['website']): ?>
            <div class="summary-row">
              <div class="summary-label">🔗 Website</div>
              <div class="summary-value"><a href="<?= e($formData['website']) ?>" target="_blank" style="color:var(--accent);"><?= e($formData['website']) ?></a></div>
            </div>
            <?php endif; ?>
            <?php if ($formData['source']): ?>
            <div class="summary-row">
              <div class="summary-label">🔍 Dari mana</div>
              <div class="summary-value"><?= e($sourceLabels[$formData['source']] ?? '—') ?></div>
            </div>
            <?php endif; ?>
            <div class="summary-row">
              <div class="summary-label">📅 Dikirim pada</div>
              <div class="summary-value"><?= $submittedAt->format('d M Y, H:i') . ' WIB' ?></div>
            </div>
            <div class="summary-row">
              <div class="summary-label">⚡ Status</div>
              <div class="summary-value" style="color:#16a34a;font-weight:600;">✓ Tersimpan di MongoDB</div>
            </div>
          </div>

          <!-- Pesan preview -->
          <div style="padding:16px;background:var(--sand);border-radius:10px;margin-top:4px;">
            <div style="font-size:.78rem;font-weight:600;color:var(--muted);letter-spacing:.05em;text-transform:uppercase;margin-bottom:8px;">Pesanmu</div>
            <p style="font-size:.9rem;color:var(--ink);line-height:1.7;margin:0;"><?= nl2br(e($formData['message'])) ?></p>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:32px;">
            <a href="index.html" class="back-btn">← Kembali ke Home</a>
            <a href="contact.html" class="retry-btn">Kirim Inquiry Lain</a>
          </div>
        </div>
      </div>

      <?php else: ?>
      <!-- ═══════════════ ERROR ═══════════════ -->
      <div class="result-card">
        <div class="card-header-error">
          <div class="error-icon">⚠️</div>
          <span class="label" style="background:#fee2e2;color:#b91c1c;border-color:#fca5a5;">
            Ada yang Perlu Diperbaiki
          </span>
          <h1 style="font-family:var(--font-display);font-size:clamp(1.6rem,3vw,2.2rem);font-weight:300;margin:12px 0 8px;color:var(--ink);">
            Form <em style="font-style:italic;">belum lengkap</em>
          </h1>
          <p style="color:var(--muted);font-size:.9rem;max-width:460px;margin:0 auto;">
            Beberapa field perlu diperbaiki sebelum inquiry kamu bisa dikirim.
          </p>
        </div>

        <div class="summary-body">
          <?php if ($dbError): ?>
          <div style="padding:14px 16px;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;margin-bottom:24px;font-size:.85rem;color:#c2410c;">
            ⚠️ <strong>Database error:</strong> <?= e($dbError) ?>
          </div>
          <?php endif; ?>

          <h2 style="font-family:var(--font-display);font-size:1.2rem;font-weight:300;margin:0 0 16px;">
            <?= count($errors) ?> <em style="font-style:italic;">error</em> ditemukan:
          </h2>

          <ul class="error-list">
            <?php foreach ($errors as $field => $msg): ?>
            <li>
              <strong><?= e(ucfirst(str_replace('_', ' ', $field))) ?>:</strong>
              <?= e($msg) ?>
            </li>
            <?php endforeach; ?>
          </ul>

          <!-- Form prefilled -->
          <div style="margin-top:32px;padding-top:28px;border-top:1px solid var(--border);">
            <h3 style="font-size:.9rem;font-weight:600;margin:0 0 16px;color:var(--ink);">
              Perbaiki dan kirim ulang:
            </h3>

            <!-- Re-render form dengan data yang sudah diisi -->
            <form action="contact_process.php" method="POST" style="display:flex;flex-direction:column;gap:16px;">

              <!-- Honeypot field (hidden) -->
              <input type="text" name="hp" style="display:none;" tabindex="-1" autocomplete="off">

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                  <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">
                    First Name <span style="color:var(--accent);">*</span>
                  </label>
                  <input type="text" name="first_name"
                    value="<?= e($_POST['first_name'] ?? '') ?>"
                    style="width:100%;padding:10px 13px;border:1px solid <?= isset($errors['first_name']) ? '#f87171' : 'var(--border)' ?>;border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;" required>
                  <?php if (isset($errors['first_name'])): ?>
                  <span style="font-size:.75rem;color:#b91c1c;"><?= e($errors['first_name']) ?></span>
                  <?php endif; ?>
                </div>
                <div>
                  <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">
                    Last Name <span style="color:var(--accent);">*</span>
                  </label>
                  <input type="text" name="last_name"
                    value="<?= e($_POST['last_name'] ?? '') ?>"
                    style="width:100%;padding:10px 13px;border:1px solid <?= isset($errors['last_name']) ? '#f87171' : 'var(--border)' ?>;border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;" required>
                  <?php if (isset($errors['last_name'])): ?>
                  <span style="font-size:.75rem;color:#b91c1c;"><?= e($errors['last_name']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                  <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">
                    Email <span style="color:var(--accent);">*</span>
                  </label>
                  <input type="email" name="email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    style="width:100%;padding:10px 13px;border:1px solid <?= isset($errors['email']) ? '#f87171' : 'var(--border)' ?>;border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;" required>
                  <?php if (isset($errors['email'])): ?>
                  <span style="font-size:.75rem;color:#b91c1c;"><?= e($errors['email']) ?></span>
                  <?php endif; ?>
                </div>
                <div>
                  <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">Company</label>
                  <input type="text" name="company"
                    value="<?= e($_POST['company'] ?? '') ?>"
                    style="width:100%;padding:10px 13px;border:1px solid var(--border);border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;">
                </div>
              </div>

              <div>
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">
                  Inquiry Type <span style="color:var(--accent);">*</span>
                </label>
                <select name="inquiry_type" required
                  style="width:100%;padding:10px 13px;border:1px solid <?= isset($errors['inquiry_type']) ? '#f87171' : 'var(--border)' ?>;border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;appearance:none;">
                  <option value="" disabled <?= empty($_POST['inquiry_type']) ? 'selected' : '' ?>>Select type...</option>
                  <?php foreach ($inquiryLabels as $val => $lbl): ?>
                  <option value="<?= e($val) ?>" <?= (($_POST['inquiry_type'] ?? '') === $val) ? 'selected' : '' ?>><?= e($lbl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--ink);margin-bottom:5px;">
                  Pesan <span style="color:var(--accent);">*</span>
                </label>
                <textarea name="message" required rows="5"
                  style="width:100%;padding:10px 13px;border:1px solid <?= isset($errors['message']) ? '#f87171' : 'var(--border)' ?>;border-radius:6px;font-family:var(--font-body);font-size:.88rem;background:var(--white);color:var(--ink);box-sizing:border-box;resize:vertical;"><?= e($_POST['message'] ?? '') ?></textarea>
                <?php if (isset($errors['message'])): ?>
                <span style="font-size:.75rem;color:#b91c1c;"><?= e($errors['message']) ?></span>
                <?php endif; ?>
              </div>

              <div style="display:flex;align-items:flex-start;gap:10px;padding:12px;background:var(--sand);border-radius:8px;">
                <input type="checkbox" name="agree" id="agree2" required style="width:16px;height:16px;margin-top:2px;accent-color:var(--accent);flex-shrink:0;">
                <label for="agree2" style="color:var(--muted);font-size:.8rem;line-height:1.5;">
                  I agree that my submitted data is collected and stored.
                </label>
              </div>

              <button type="submit"
                style="padding:13px 28px;background:var(--ink);color:var(--white);border:none;border-radius:6px;font-family:var(--font-body);font-size:.88rem;font-weight:600;cursor:pointer;letter-spacing:.05em;text-transform:uppercase;transition:all .3s;">
                Kirim Ulang →
              </button>
            </form>
          </div>

        </div>
      </div>
      <?php endif; ?>

    </div>
  </main>

  <footer>
    <p>&copy; 2026 Naina Camila. All rights reserved.</p>
    <div class="footer-links">
      <a href="https://github.com/nainacamilaaa" target="_blank">GitHub</a> |
      <a href="https://www.linkedin.com/in/naina-camila-934b8a161/" target="_blank">LinkedIn</a> |
      <a href="https://www.youtube.com/@nainacamila2617" target="_blank">YouTube</a>
    </div>
  </footer>

  <script>
    const themeToggle = document.getElementById('themeToggle');
    const htmlEl = document.documentElement;
    const saved = localStorage.getItem('theme') || 'light';
    if (saved === 'dark') { htmlEl.setAttribute('data-theme','dark'); themeToggle.classList.replace('light-mode','dark-mode'); }
    themeToggle.addEventListener('click', () => {
      const dark = htmlEl.getAttribute('data-theme') === 'dark';
      htmlEl[dark ? 'removeAttribute' : 'setAttribute']('data-theme', 'dark');
      localStorage.setItem('theme', dark ? 'light' : 'dark');
      themeToggle.classList[dark ? 'add' : 'remove']('light-mode');
      themeToggle.classList[dark ? 'remove' : 'add']('dark-mode');
    });
  </script>
</body>
</html> 