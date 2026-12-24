<?php
/**
 * Wizard-style public Renewable Energy application (NVQ Level 04 only).
 *
 * @var string $application_level
 * @var string $csrf_token
 * @var list<string> $errors
 * @var array<string, mixed> $old
 * @var string|null $flash_success
 * @var bool $readonly_after_submit
 * @var array<string, list<string>> $sl_provinces_districts
 * @var array<string, string> $sl_district_postal_codes
 * @var array<string, array{course_id: string, course_name: string, nvq_level: string}> $renewable_courses
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/RenewableEnergyApplication.php';

$old = $old ?? [];
$sl_provinces_districts = $sl_provinces_districts ?? [];
$sl_district_postal_codes = $sl_district_postal_codes ?? [];
$errors = $errors ?? [];
$readonly_after_submit = !empty($readonly_after_submit);
$renewable_courses = $renewable_courses ?? [];
$v = static function (string $key, string $default = '') use ($old): string {
    return htmlspecialchars((string) ($old[$key] ?? $default), ENT_QUOTES, 'UTF-8');
};

$actionUrl = rtrim(APP_URL, '/') . '/renewableapplication';
$selectedLevel = '04';
$levelLabel = 'Level 04';
$req = '<span class="text-danger fw-bold" aria-hidden="true">*</span>';
$courseNameNow = RenewableEnergyApplication::courseNameForLevel('04');

$today = new DateTimeImmutable('today');
$dobMax = $today->modify('-16 years')->format('Y-m-d');
$dobMin = $today->modify('-90 years')->format('Y-m-d');
?>

<style>
  .re-app {
    --re-navy: #0b2545;
    --re-navy-2: #163a66;
    --re-ink: #1e293b;
    --re-muted: #64748b;
    --re-line: #dbe4f0;
    --re-soft: #f5f8fd;
    --re-accent: #1d4ed8;
    --re-ok: #166534;
    color: var(--re-ink);
  }
  .re-app .wiz-card {
    border: 1px solid var(--re-line);
    border-radius: 1rem;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 18px 48px rgba(11, 37, 69, 0.08);
  }
  .re-app .wiz-card:hover { box-shadow: 0 18px 48px rgba(11, 37, 69, 0.08); }
  .re-hero {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 1rem 1.25rem;
    align-items: start;
    padding: 1.35rem 1.5rem 1.25rem;
    background: linear-gradient(155deg, #0b2545 0%, #123a66 58%, #0f4c81 100%);
    color: #fff;
  }
  .re-kicker {
    margin: 0 0 0.35rem;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #bfdbfe;
  }
  .re-hero h1 {
    margin: 0;
    font-size: clamp(1.2rem, 2.4vw, 1.55rem);
    font-weight: 700;
    letter-spacing: -0.02em;
    line-height: 1.25;
    color: #fff;
  }
  .re-hero-sub {
    margin: 0.45rem 0 0;
    max-width: 38rem;
    font-size: 0.9rem;
    line-height: 1.5;
    color: rgba(255, 255, 255, 0.86);
  }
  .re-level {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.4rem 0.75rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    white-space: nowrap;
    width: fit-content;
    justify-self: start;
  }
  .re-body { padding: 1.15rem 1.5rem 1.4rem; }
  .step-pills {
    display: grid;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 0.35rem;
    margin: 0 0 1.25rem;
    padding: 0.55rem;
    background: var(--re-soft);
    border: 1px solid var(--re-line);
    border-radius: 0.75rem;
  }
  .step-pill {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.28rem;
    min-height: 3.55rem;
    padding: 0.4rem 0.25rem;
    border-radius: 0.55rem;
    color: var(--re-muted);
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    text-align: center;
    line-height: 1.15;
  }
  .step-pill.active {
    background: #fff;
    color: var(--re-navy);
    box-shadow: 0 1px 2px rgba(11, 37, 69, 0.08);
  }
  .step-pill.done { color: var(--re-navy); }
  .step-num {
    width: 1.55rem;
    height: 1.55rem;
    border-radius: 50%;
    background: #cbd5e1;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    font-weight: 700;
  }
  .step-pill.active .step-num { background: var(--re-navy); }
  .step-pill.done .step-num { background: #1d4ed8; }
  .wiz-pane { display: none; animation: reFade 0.22s ease; }
  .wiz-pane.show { display: block; }
  @keyframes reFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
  .re-step-head { margin: 0 0 1rem; }
  .re-step-kicker {
    margin: 0 0 0.2rem;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--re-accent);
  }
  .re-step-head h2 {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--re-navy);
    letter-spacing: -0.015em;
  }
  .re-lead {
    margin: 0.7rem 0 0;
    color: #475569;
    font-size: 0.92rem;
    line-height: 1.55;
  }
  .re-lead + .re-lead { margin-top: 0.45rem; }
  .re-req-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: 0.85rem;
    margin: 1.1rem 0 1.2rem;
  }
  .re-req-card {
    height: 100%;
    border: 1px solid var(--re-line);
    border-radius: 0.75rem;
    background: #fff;
    padding: 0.95rem 1rem;
  }
  .re-req-card.pay { background: #f8fbff; }
  .re-req-card h3 {
    margin: 0 0 0.55rem;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--re-navy);
    display: flex;
    align-items: center;
    gap: 0.4rem;
  }
  .re-req-card p { margin: 0; font-size: 0.86rem; line-height: 1.55; color: #334155; }
  .re-req-card ul { margin: 0.35rem 0 0; padding-left: 1.1rem; }
  .re-req-card li { margin: 0.22rem 0; font-size: 0.86rem; color: #334155; }
  .re-nic-panel {
    border: 1px solid var(--re-line);
    border-radius: 0.75rem;
    background: var(--re-soft);
    padding: 1rem 1.05rem 1.05rem;
  }
  .re-app .form-label {
    display: block;
    margin-bottom: 0.32rem;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--re-muted);
  }
  .re-app .form-control,
  .re-app .form-select {
    min-height: 2.45rem;
    border-color: #cfd9e6;
    border-radius: 0.5rem;
    font-size: 0.92rem;
    color: var(--re-ink);
  }
  .re-app .form-control:focus,
  .re-app .form-select:focus {
    border-color: #93b4e0;
    box-shadow: 0 0 0 0.2rem rgba(29, 78, 216, 0.12);
  }
  .re-app .form-control-lg { min-height: 2.85rem; font-size: 1.02rem; }
  .re-app textarea.form-control { min-height: 6.2rem; }
  .re-app .form-text { font-size: 0.78rem; color: var(--re-muted); }
  .re-help {
    margin: 0 0 1rem;
    padding: 0.75rem 0.9rem;
    border-radius: 0.6rem;
    background: var(--re-soft);
    border: 1px solid var(--re-line);
    color: #475569;
    font-size: 0.86rem;
    line-height: 1.5;
  }
  .l05-exam-card { border-radius: 0.75rem; overflow: hidden; border: 1px solid var(--re-line); background: #fff; }
  .l05-exam-card .card-header { border-bottom: 1px solid var(--re-line); background: var(--re-soft); }
  .l05-exam-card.ol .card-header,
  .l05-exam-card.al .card-header { background: var(--re-soft); }
  .l05-exam-card .card-header .l05-exam-title { color: var(--re-navy); font-weight: 700; font-size: 1rem; }
  .l05-exam-card .card-header .l05-exam-sub { font-size: 0.82rem; color: var(--re-muted); }
  .l05-subject-slot { background: #fff; border: 1px solid var(--re-line); border-radius: 0.6rem; padding: 0.8rem 0.9rem; height: 100%; }
  .l05-subject-slot .l05-slot-label { font-size: 0.68rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: var(--re-muted); margin-bottom: 0.45rem; }
  .l05-section-label { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #475569; margin-bottom: 0.7rem; }
  .l05-course-pref-card { border-radius: 0.75rem; border: 1px solid var(--re-line); background: #fff; }
  .l05-course-pref-card .l05-pref-badge { font-size: 0.68rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--re-muted); margin-bottom: 0.7rem; }
  .re-doc-grid .form-control[type="file"] { padding: 0.45rem 0.7rem; }
  .re-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 1.35rem;
    padding-top: 1.05rem;
    border-top: 1px solid #eef2f7;
  }
  .re-nav .btn {
    min-height: 2.45rem;
    padding: 0.45rem 1rem;
    border-radius: 0.5rem;
    font-size: 0.88rem;
    font-weight: 650;
  }
  .re-nav .btn-primary { background: var(--re-navy); border-color: var(--re-navy); }
  .re-nav .btn-primary:hover { background: var(--re-navy-2); border-color: var(--re-navy-2); }
  .re-nav .btn-success { background: #15803d; border-color: #15803d; }
  .re-app #reviewDl { margin-top: 0.4rem; }
  .re-app #reviewDl dt { color: var(--re-muted); font-weight: 650; }
  .re-app #reviewDl dd { color: var(--re-ink); word-break: break-word; }
  .re-app > .row { margin-left: 0; margin-right: 0; }
  .re-app > .row > .col-12 { padding-left: 0; padding-right: 0; }
  .re-kicker-short { display: none; }
  .re-progress-mobile { display: none; }
  .re-app .l05-exam-card .card-header { flex-wrap: wrap; }
  @media (max-width: 991.98px) {
    .step-pills { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .re-req-grid { grid-template-columns: 1fr; }
  }
  @media (max-width: 767.98px) {
    .re-app { overflow-x: clip; }
    .re-hero { grid-template-columns: 1fr; gap: 0.7rem; padding: 1rem 0.95rem 0.95rem; }
    .re-kicker { font-size: 0.66rem; letter-spacing: 0.05em; line-height: 1.35; }
    .re-hero h1 { font-size: 1.22rem; }
    .re-hero-sub { font-size: 0.86rem; }
    .re-body { padding: 0.9rem 0.9rem 0.35rem; }
    .re-progress-mobile {
      display: block;
      margin: 0 0 0.7rem;
    }
    .re-progress-mobile .lbl {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 0.35rem;
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--re-navy);
    }
    .re-progress-mobile .bar {
      height: 0.38rem;
      border-radius: 999px;
      background: #e2e8f0;
      overflow: hidden;
    }
    .re-progress-mobile .bar > span {
      display: block;
      height: 100%;
      width: 12.5%;
      background: var(--re-navy);
      border-radius: inherit;
      transition: width 0.2s ease;
    }
    .re-kicker-full { display: none; }
    .re-kicker-short { display: inline; }
    .re-step-kicker { display: none; }
    .step-pills {
      display: flex;
      flex-wrap: nowrap;
      gap: 0.35rem;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
      scroll-snap-type: x proximity;
      scrollbar-width: none;
      padding: 0.4rem;
      margin-bottom: 1rem;
    }
    .step-pills::-webkit-scrollbar { display: none; }
    .step-pill {
      flex: 0 0 4.35rem;
      min-height: 3.15rem;
      scroll-snap-align: center;
      font-size: 0.6rem;
      padding: 0.35rem 0.2rem;
    }
    .re-step-head h2 { font-size: 1.05rem; }
    .re-lead, .re-help, .re-req-card p, .re-req-card li { font-size: 0.84rem; }
    .re-req-card, .re-nic-panel { padding: 0.85rem 0.85rem; }
    .re-app .form-control,
    .re-app .form-select,
    .re-app .form-control-lg {
      min-height: 2.75rem;
      font-size: 16px;
    }
    .re-app textarea.form-control { min-height: 6.5rem; }
    .re-app .row.g-3 { --bs-gutter-x: 0.75rem; --bs-gutter-y: 0.75rem; }
    .re-app #reviewDl dt,
    .re-app #reviewDl dd { width: 100%; max-width: 100%; flex: 0 0 100%; }
    .re-app #reviewDl dt { margin-top: 0.55rem; padding-bottom: 0.1rem; }
    .re-app #reviewDl dd { margin-bottom: 0.15rem; }
    .re-nav {
      position: sticky;
      bottom: 0;
      z-index: 6;
      margin: 1rem -0.9rem 0;
      padding: 0.7rem 0.9rem calc(0.7rem + env(safe-area-inset-bottom, 0px));
      background: rgba(255, 255, 255, 0.96);
      border-top: 1px solid var(--re-line);
      box-shadow: 0 -8px 20px rgba(11, 37, 69, 0.06);
    }
    .re-nav .btn {
      min-height: 2.75rem;
      flex: 1 1 0;
    }
    .re-nav > .d-flex { flex: 1 1 0; }
    .re-nav > .d-flex .btn { width: 100%; }
    .l05-exam-card .card-body { padding-left: 0.85rem; padding-right: 0.85rem; }
    .re-doc-grid .form-control[type="file"] { font-size: 0.82rem; }
  }
  @media (max-width: 379.98px) {
    .re-hero, .re-body { padding-left: 0.75rem; padding-right: 0.75rem; }
    .re-nav { margin-left: -0.75rem; margin-right: -0.75rem; padding-left: 0.75rem; padding-right: 0.75rem; }
    .step-pill { flex-basis: 4.05rem; }
  }
</style>

<?php if (!empty($flash_success)): ?>
<div class="alert alert-success mb-4" role="status"><?php echo htmlspecialchars($flash_success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger mb-4" role="alert">
  <strong>Something is wrong. Please check:</strong>
  <ul class="mb-0 mt-2"><?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="re-app">
  <div class="row justify-content-center">
    <div class="col-12">
      <div class="card wiz-card">
        <div class="re-hero">
          <div>
            <p class="re-kicker"><span class="re-kicker-full">Sri Lanka German Training Institute · Apply online 2026</span><span class="re-kicker-short">SLGTI · Apply online 2026</span></p>
            <h1>Renewable Energy application</h1>
            <p class="re-hero-sub">NVQ Level 04, 05, and 06 Renewable Energy Courses. Complete each step, then submit your application.</p>
          </div>
          <span class="re-level" id="levelBadge">Level 04, 05, 06</span>
        </div>
        <div class="re-body">
        <div id="globalAlert" class="alert d-none" role="alert"></div>
        <div id="nicContextBarFixed" class="alert py-2 px-3 small mb-3 d-none" role="status"></div>

        <div class="re-progress-mobile" aria-hidden="true">
          <div class="lbl"><span id="reProgressLabel">Step 1 of 8 · NIC</span><span id="reProgressPct">13%</span></div>
          <div class="bar"><span id="reProgressFill"></span></div>
        </div>
        <div class="step-pills" id="stepPills" aria-label="Progress">
          <?php
          $labels = ['NIC', 'Personal', 'Contact', 'O/L', 'NVQ', 'Courses', 'Documents', 'Review'];
          for ($i = 0; $i < 8; $i++):
          ?>
            <div class="step-pill" data-step="<?php echo $i + 1; ?>">
              <span class="step-num"><?php echo $i + 1; ?></span>
              <span><?php echo htmlspecialchars($labels[$i], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          <?php endfor; ?>
        </div>

        <form method="post" action="<?php echo $actionUrl; ?>" enctype="multipart/form-data" class="app-student-application-form" id="wizardForm" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="application_stream" value="renewable">
          <input type="hidden" name="application_level" id="application_level" value="04">
          <input type="hidden" name="application_id" id="application_id" value="<?php echo htmlspecialchars((string) ($old['application_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="dept_pref_1" id="dept_pref_1" value="EET">
          <input type="hidden" name="course_priority_1" id="course_priority_1" value="<?php echo htmlspecialchars($courseNameNow, ENT_QUOTES, 'UTF-8'); ?>">

          <!-- Step 1 -->
          <div class="wiz-pane show" data-step="1">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 1 of 8</p>
              <h2>National Identity Card</h2>
              <p class="re-lead">This application is for the <strong>NVQ Level 04, 05, and 06 Renewable Energy Courses</strong>.</p>
              <p class="re-lead">Enter your NIC number and click <strong>Next</strong>. If you have applied before, your saved details will be automatically filled in. Review your details, complete the application form, and click <strong>Submit</strong>.</p>
            </div>
            <div class="re-req-grid" role="note" aria-label="Documents and payment requirements">
              <div class="re-req-card pay">
                <h3><i class="fas fa-university" aria-hidden="true"></i>Payment</h3>
                <p>The duly filled application form should be submitted together with the <strong>original bank slip / bank deposit slip</strong> of <strong>Rs.&nbsp;1,000/-</strong>, paid to <strong>Account No:&nbsp;048-1-001-8-0086726</strong> at any branch of People&rsquo;s Bank, in favour of <strong>SLGTI, Ariviyal Nagar, Kilinochchi, Sri Lanka</strong>.</p>
              </div>
              <div class="re-req-card">
                <h3><i class="fas fa-folder-open" aria-hidden="true"></i>Documents</h3>
                <p>You may attach scanned copies or screenshots. Empty document boxes are accepted.</p>
                <ul id="docRequirementList">
                  <li>Bank slip / deposit slip</li>
                  <li>NIC</li>
                  <li>Birth certificate</li>
                  <li>G.C.E. O/L certificate or NVQ Level 03 certificate</li>
                </ul>
              </div>
            </div>
            <div class="re-nic-panel">
              <label for="student_nic" class="form-label">NIC number <?php echo $req; ?></label>
              <input type="text" class="form-control form-control-lg" id="student_nic" name="student_nic" maxlength="20" required autocomplete="off" placeholder="e.g. 123456789V or 12 digits" value="<?php echo $v('student_nic'); ?>" aria-describedby="student_nic_feedback">
              <div class="form-text">Use the NIC exactly as printed on the card.</div>
              <div id="student_nic_feedback" class="app-live-feedback small mt-2" role="status" aria-live="polite"></div>
            </div>
          </div>

          <!-- Step 2 Personal -->
          <div class="wiz-pane" data-step="2">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 2 of 8</p>
              <h2>Personal details</h2>
              <p class="re-lead">Enter your name and personal information as they appear on official documents.</p>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label" for="student_title">Title <?php echo $req; ?></label>
                <select class="form-select" id="student_title" name="student_title" required>
                  <option value="">Choose…</option>
                  <?php foreach (['Mr', 'Miss', 'Mrs'] as $t): ?>
                    <option value="<?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_title'] ?? '') === $t) ? 'selected' : ''; ?>><?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-8">
                <label class="form-label" for="student_full_name">Full name <?php echo $req; ?></label>
                <input type="text" class="form-control" id="student_full_name" name="student_full_name" maxlength="150" required value="<?php echo $v('student_full_name'); ?>" autocomplete="name">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="student_initial_name">Name with initials <?php echo $req; ?></label>
                <input type="text" class="form-control" id="student_initial_name" name="student_initial_name" maxlength="100" required value="<?php echo $v('student_initial_name'); ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label" for="student_gender">Gender <?php echo $req; ?></label>
                <select class="form-select" id="student_gender" name="student_gender" required>
                  <option value="">Choose…</option>
                  <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                    <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_gender'] ?? '') === $g) ? 'selected' : ''; ?>><?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="student_civil_status">Civil status <?php echo $req; ?></label>
                <select class="form-select" id="student_civil_status" name="student_civil_status" required>
                  <option value="">Choose…</option>
                  <?php foreach (['Single', 'Married'] as $cs): ?>
                    <option value="<?php echo htmlspecialchars($cs, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_civil_status'] ?? '') === $cs) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cs, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_dob">Date of birth <?php echo $req; ?></label>
                <input type="date" class="form-control" id="student_dob" name="student_dob" required min="<?php echo htmlspecialchars($dobMin, ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo htmlspecialchars($dobMax, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo $v('student_dob'); ?>">
                <div class="form-text">You must be <strong>16 years or older</strong>.</div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_language">Language <?php echo $req; ?></label>
                <select class="form-select" id="student_language" name="student_language" required>
                  <option value="">Choose…</option>
                  <?php foreach (['Tamil', 'Sinhala', 'English'] as $opt): ?>
                    <option value="<?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_language'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_religion">Religion <?php echo $req; ?></label>
                <select class="form-select" id="student_religion" name="student_religion" required>
                  <option value="">Choose…</option>
                  <?php foreach (['Hinduism', 'Buddhism', 'Islam', 'Christianity'] as $opt): ?>
                    <option value="<?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_religion'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <!-- Step 3 Contact -->
          <div class="wiz-pane" data-step="3">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 3 of 8</p>
              <h2>Contact and address</h2>
              <p class="re-lead">Provide a reachable email, phone number, and your current address.</p>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="student_email">Email <?php echo $req; ?></label>
                <input type="email" class="form-control" id="student_email" name="student_email" maxlength="100" required value="<?php echo $v('student_email'); ?>" autocomplete="email" inputmode="email">
              </div>
              <div class="col-md-3">
                <label class="form-label" for="student_phone">Phone <?php echo $req; ?></label>
                <input type="tel" class="form-control" id="student_phone" name="student_phone" maxlength="20" required value="<?php echo $v('student_phone'); ?>" autocomplete="tel" inputmode="tel" aria-describedby="student_phone_feedback">
                <div id="student_phone_feedback" class="app-live-feedback small mt-2" role="status" aria-live="polite"></div>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="student_whatsapp">WhatsApp <?php echo $req; ?></label>
                <input type="tel" class="form-control" id="student_whatsapp" name="student_whatsapp" maxlength="20" required value="<?php echo $v('student_whatsapp'); ?>" autocomplete="tel" inputmode="tel" aria-describedby="student_whatsapp_feedback">
                <div id="student_whatsapp_feedback" class="app-live-feedback small mt-2" role="status" aria-live="polite"></div>
              </div>
              <div class="col-12">
                <label class="form-label" for="student_address">Address <?php echo $req; ?></label>
                <textarea class="form-control" id="student_address" name="student_address" rows="3" required><?php echo $v('student_address'); ?></textarea>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_province">Province <?php echo $req; ?></label>
                <select class="form-select" id="student_province" name="student_province" required>
                  <option value="">Choose…</option>
                  <?php foreach (array_keys($sl_provinces_districts) as $prov): ?>
                    <option value="<?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($old['student_province'] ?? '') === $prov) ? 'selected' : ''; ?>><?php echo htmlspecialchars($prov, ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_district">District <?php echo $req; ?></label>
                <select class="form-select" id="student_district" name="student_district" required>
                  <option value="">Choose province first…</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="student_zip_code">Postal / ZIP code <?php echo $req; ?></label>
                <input type="text" class="form-control" id="student_zip_code" name="student_zip_code" maxlength="10" required value="<?php echo $v('student_zip_code'); ?>">
              </div>
            </div>
          </div>

          <!-- Step 4 School qualifications -->
          <div class="wiz-pane" data-step="4">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 4 of 8</p>
              <h2>G.C.E. Ordinary Level</h2>
            </div>
            <p class="re-help" id="schoolStepHelp"><strong>Level 04:</strong> Complete <strong>either</strong> this O/L block <strong>or</strong> all NVQ fields in step 5 (you may do both). NVQ-only applicants may leave index, year, and all O/L results empty. If you enter index, year, or any result here, finish the whole section — including <strong>a letter grade (A–W) in each &ldquo;Result&rdquo; box</strong> for all six main subjects and for all three basket subjects you choose.</p>

            <div class="card l05-exam-card ol shadow-sm mb-0">
              <div class="card-header py-3 d-flex align-items-start gap-3">
                <span class="rounded-3 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:2.5rem;height:2.5rem;">
                  <i class="fas fa-book-open" aria-hidden="true"></i>
                </span>
                <div>
                  <div class="l05-exam-title">G.C.E. Ordinary Level (O/L)</div>
                  <p class="l05-exam-sub mb-0">Index, year, grades for six main subjects, three basket subjects <strong>and</strong> a grade for each basket row — or leave the whole section blank if you apply with NVQ only.</p>
                </div>
              </div>
              <div class="card-body pt-0">
                <div class="l05-section-label">Examination details</div>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold text-secondary" for="ol_index_number">Index number</label>
                    <input type="text" class="form-control" id="ol_index_number" name="ol_index_number" maxlength="50" value="<?php echo $v('ol_index_number'); ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold text-secondary" for="ol_exam_year">Year of examination</label>
                    <input type="number" class="form-control" id="ol_exam_year" name="ol_exam_year" min="1990" max="2100" step="1" value="<?php echo $v('ol_exam_year'); ?>" placeholder="e.g. 2019">
                  </div>
                </div>
                <div class="l05-section-label">Subjects &amp; results</div>
                <div class="row g-3">
                  <?php for ($i = 1; $i <= 9; $i++) : ?>
                  <?php
                  $variant = 'wizard';
                  $extraAttr = '';
                  $slotReqHtml = '';
                  require __DIR__ . '/_ol_subject_slot.php';
                  ?>
                  <?php endfor; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- Step 5 NVQ -->
          <div class="wiz-pane" data-step="5">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 5 of 8</p>
              <h2>NVQ qualification</h2>
            </div>
            <p class="re-help" id="nvqStepHelp">Use this section if you apply with <strong>NVQ Level 3</strong> instead of full O/L in step 4. If step 4 is fully filled, NVQ may be left blank.</p>
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label" for="nvq_level">NVQ level</label>
                <select class="form-select" id="nvq_level" name="nvq_level">
                  <option value="">—</option>
                  <option value="3" <?php echo (($old['nvq_level'] ?? '') === '3') ? 'selected' : ''; ?>>NVQ Level 3</option>
                </select>
              </div>
              <div class="col-md-9">
                <label class="form-label" for="nvq_course_name">Course / qualification name</label>
                <input type="text" class="form-control" id="nvq_course_name" name="nvq_course_name" maxlength="255" value="<?php echo $v('nvq_course_name'); ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="nvq_institute_name">Institute</label>
                <input type="text" class="form-control" id="nvq_institute_name" name="nvq_institute_name" maxlength="255" value="<?php echo $v('nvq_institute_name'); ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="nvq_year_completed">Year completed</label>
                <input type="number" class="form-control" id="nvq_year_completed" name="nvq_year_completed" min="1900" max="2100" step="1" value="<?php echo $v('nvq_year_completed'); ?>">
              </div>
            </div>
          </div>

          <!-- Step 6 Course (Renewable Energy only) -->
          <div class="wiz-pane" data-step="6">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 6 of 8</p>
              <h2>Renewable Energy course</h2>
              <p class="re-lead">This application accepts the <strong>NVQ Level 04 Renewable Energy</strong> course only.</p>
            </div>
            <div class="card l05-course-pref-card shadow-sm mb-3">
              <div class="card-body">
                <div class="l05-pref-badge">Course <?php echo $req; ?></div>
                <div class="row g-3">
                  <div class="col-md-5">
                    <label class="form-label small fw-semibold">Department</label>
                    <input type="text" class="form-control" value="Electrical Technology" readonly>
                  </div>
                  <div class="col-md-7">
                    <label class="form-label small fw-semibold" for="course_priority_1_display">Renewable Energy course</label>
                    <input type="text" class="form-control" id="course_priority_1_display" value="<?php echo htmlspecialchars($courseNameNow, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                  </div>
                </div>
              </div>
            </div>
            <p class="small text-muted mb-0"><i class="fas fa-info-circle me-1"></i>Only NVQ Level 04 Renewable Energy is available on this form.</p>
          </div>

          <!-- Step 7 Documents -->
          <div class="wiz-pane" data-step="7">
            <div class="re-step-head">
              <p class="re-step-kicker">Step 7 of 8</p>
              <h2>Documents</h2>
            </div>
            <p class="re-help" id="docHelpNew">Documents are optional. You may upload <strong>NIC copy</strong>, <strong>birth certificate</strong>, <strong>bank slip</strong>, <strong>O/L certificate</strong>, or <strong>NVQ certificate</strong> (PDF, JPG, or PNG, max 5 MB each), or leave any box empty. Images and raster PDFs are stored as compressed JPEG under 100 KB; if the server cannot convert a PDF, the original PDF is stored instead.</p>
            <p class="re-help d-none" id="docHelpUpdate">You already have files on record. Leave a file blank to keep the current upload, choose a new file to replace it, or leave every box empty.</p>
            <div class="row g-3 re-doc-grid">
              <?php
              $docs = [
                  'nic_document' => ['Copy of ID card (NIC)', false, 'nic_document_path'],
                  'birth_certificate' => ['Birth certificate', false, 'birth_certificate_path'],
                  'ol_certificate' => ['O/L certificate (only if you completed O/L in step 4)', false, 'ol_certificate_path'],
                  'nvq_certificate' => ['NVQ certificate (only if you completed NVQ in step 5)', false, 'nvq_certificate_path'],
                  'bank_receipt' => ['Bank slip (payment)', false, 'bank_receipt_path'],
              ];
              foreach ($docs as $name => $info):
                  $lab = $info[0];
                  $mand = $info[1];
                  $pathCol = $info[2];
              ?>
                <div class="col-md-6">
                  <label class="form-label" for="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($lab, ENT_QUOTES, 'UTF-8'); ?> <?php echo $mand ? '<span class="text-danger doc-req">*</span>' : ''; ?></label>
                  <input type="file" class="form-control" id="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                  <div class="form-text existing-hint small text-muted" data-path-key="<?php echo htmlspecialchars($pathCol, ENT_QUOTES, 'UTF-8'); ?>"></div>
                </div>
              <?php endforeach; ?>
            </div>
            <p class="small text-muted mb-0 mt-2">Any document box may be left empty. If a file is already on record, leave that box blank to keep it.</p>
          </div>

          <!-- Step 8 Review -->
          <div class="wiz-pane" data-step="8">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
              <div class="re-step-head mb-0">
                <p class="re-step-kicker">Step 8 of 8</p>
                <h2>Review and submit</h2>
                <p class="re-lead mb-0" id="reviewIntroEdit">Use <strong>Previous</strong> to edit. Submit sends your application to the server.</p>
                <p class="re-lead mb-0 d-none" id="reviewIntroReadonly">Your application is already on file with all required documents. Download a PDF copy for your records. To change details, contact the institute.</p>
              </div>
              <button type="button" class="btn btn-outline-primary btn-sm flex-shrink-0" id="btnDownloadApplicationPdfReview" title="Download a PDF summary of your application">
                <i class="fas fa-file-pdf me-1"></i> Download application (PDF)
              </button>
            </div>
            <dl class="row small mb-0" id="reviewDl"></dl>
          </div>

          <div class="re-nav" id="wizNavRow">
            <button type="button" class="btn btn-outline-secondary" id="btnPrev" disabled>
              <i class="fas fa-arrow-left me-1"></i> Previous
            </button>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-primary" id="btnNext">
                Next <i class="fas fa-arrow-right ms-1"></i>
              </button>
              <button type="submit" class="btn btn-success d-none" id="btnSubmit">
                <i class="fas fa-check me-1"></i> Submit
              </button>
            </div>
          </div>
        </form>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
window.APP_BASE = <?php echo json_encode(rtrim(APP_URL, '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.NVQ_COURSE_LEVEL = <?php echo json_encode($selectedLevel !== '' ? RenewableEnergyApplication::nvqCourseLevelForApplication($selectedLevel) : '4', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.APP_FORM_OLD = <?php echo json_encode($old, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
window.L04_READONLY_AFTER_SUBMIT = <?php echo $readonly_after_submit ? 'true' : 'false'; ?>;
window.SL_PROVINCE_DISTRICTS = <?php echo json_encode($sl_provinces_districts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
window.SL_DISTRICT_POSTAL = <?php echo json_encode($sl_district_postal_codes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
window.RENEWABLE_COURSES = <?php echo json_encode($renewable_courses, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
</script>
<?php require __DIR__ . '/_address_province_scripts.php'; ?>
<?php require __DIR__ . '/_contact_validation_scripts.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js" crossorigin="anonymous"></script>
<script>
(function () {
  var totalSteps = 8;
  var currentStep = 1;
  var form = document.getElementById('wizardForm');
  var nicChecked = false;
  var recordFromDb = false;
  var hadUploadedDocs = false;
  var workflowStatus = '';
  var reviewOnlyMode = false;
  var readonlyAfterSubmit = window.L04_READONLY_AFTER_SUBMIT === true;
  var apiBase = (typeof window.APP_BASE === 'string' ? window.APP_BASE : '').replace(/\/$/, '');
  var PATH_FIELD_TO_COL = {
    nic_document: 'nic_document_path',
    birth_certificate: 'birth_certificate_path',
    ol_certificate: 'ol_certificate_path',
    nvq_certificate: 'nvq_certificate_path',
    bank_receipt: 'bank_receipt_path'
  };

  function selectedLevel() {
    return '04';
  }

  function courseNameForLevel(level) {
    var map = window.RENEWABLE_COURSES || {};
    return (map['04'] && map['04'].course_name) ? String(map['04'].course_name) : 'Renewable Energy';
  }

  function priorNvqForLevel(level) {
    return '3';
  }

  function syncRenewableLevelUi() {
    var level = selectedLevel();
    var hid = $('application_level');
    if (hid) hid.value = level;
    var course = courseNameForLevel(level);
    var cHid = $('course_priority_1');
    var cDisp = $('course_priority_1_display');
    if (cHid) cHid.value = course;
    if (cDisp) cDisp.value = course;
    var badge = $('levelBadge');
    if (badge) badge.textContent = 'Level 04, 05, 06';
    var schoolHelp = $('schoolStepHelp');
    if (schoolHelp) {
      schoolHelp.innerHTML = '<strong>Level 04:</strong> Complete <strong>either</strong> this O/L block <strong>or</strong> all NVQ fields in step 5 (you may do both). NVQ-only applicants may leave index, year, and all O/L results empty.';
    }
    var nvqHelp = $('nvqStepHelp');
    if (nvqHelp) {
      nvqHelp.innerHTML = 'Use this section if you apply with <strong>NVQ Level 3</strong> instead of full O/L in step 4. If step 4 is fully filled, NVQ may be left blank.';
    }
    var nvqSel = $('nvq_level');
    if (nvqSel) {
      var want = priorNvqForLevel(level || '04');
      Array.prototype.forEach.call(nvqSel.options, function (opt) {
        if (!opt.value) return;
        opt.hidden = opt.value !== want;
        opt.disabled = opt.value !== want;
      });
      if (nvqSel.value && nvqSel.value !== want) nvqSel.value = '';
    }
  }

  function lockLevelSelect() {
  }

  function augmentL04FormData(fd) {
    var id = getApplicationId();
    var nicVal = normalizeNic(($('student_nic') && $('student_nic').value) || '');
    try {
      if (fd.delete) {
        fd.delete('application_id');
        fd.delete('student_nic');
      }
    } catch (e) {}
    fd.append('application_id', String(id));
    fd.append('student_nic', nicVal);
  }

  function applyPathHintsFromSave(j) {
    if (!j || !j.paths) return;
    var any = false;
    Object.keys(PATH_FIELD_TO_COL).forEach(function (field) {
      var pk = PATH_FIELD_TO_COL[field];
      var pv = j.paths[pk];
      if (pv && String(pv).trim() !== '') {
        any = true;
        var hint = document.querySelector('.existing-hint[data-path-key="' + pk + '"]');
        if (hint) {
          var parts = String(pv).split(/[/\\\\]/);
          hint.textContent = 'Current file: ' + parts[parts.length - 1];
        }
      }
    });
    if (any) hadUploadedDocs = true;
  }

  var savingProgress = false;
  function saveWizardProgress(done) {
    var id = getApplicationId();
    if (id < 1) {
      if (typeof done === 'function') done(true);
      return;
    }
    if (savingProgress) {
      if (typeof done === 'function') done(false);
      return;
    }
    savingProgress = true;
    var bn = $('btnNext');
    var bp = $('btnPrev');
    var bs = $('btnSubmit');
    if (bn) bn.disabled = true;
    if (bp) bp.disabled = true;
    if (bs) bs.disabled = true;
    var fd = new FormData(form);
    try {
      Object.keys(PATH_FIELD_TO_COL).forEach(function (field) {
        var inp = $(field);
        if (!inp || !inp.files) return;
        if (inp.files.length === 0) {
          if (fd.delete) fd.delete(field);
        }
      });
    } catch (e) {}
    augmentL04FormData(fd);
    fetch(apiBase + '/student-application/api/save-progress', { method: 'POST', body: fd })
      .then(function (r) {
        return r.text().then(function (t) {
          var j = {};
          try {
            j = t ? JSON.parse(t) : {};
          } catch (e) {
            j = {};
          }
          return { ok: r.ok, j: j, raw: t };
        });
      })
      .then(function (res) {
        savingProgress = false;
        if (bn) bn.disabled = false;
        if (bp) bp.disabled = currentStep <= 1;
        if (bs) bs.disabled = false;
        if (!res.ok || !res.j.success) {
          showAlert(res.j.message || 'Could not save progress. Check your connection and try again.');
          if (typeof done === 'function') done(false);
          return;
        }
        applyPathHintsFromSave(res.j);
        if (typeof done === 'function') done(true);
      })
      .catch(function () {
        savingProgress = false;
        if (bn) bn.disabled = false;
        if (bp) bp.disabled = currentStep <= 1;
        if (bs) bs.disabled = false;
        showAlert('Network error while saving.');
        if (typeof done === 'function') done(false);
      });
  }

  function $(id) { return document.getElementById(id); }

  function l04EnsureSelectValue(selId, val) {
    if (val == null) return;
    var el = $(selId);
    if (!el) return;
    if (el.tagName === 'INPUT' && el.type === 'hidden') {
      var t = String(val).trim();
      var fixed = el.getAttribute('data-fixed-subject');
      if (fixed != null && String(fixed).trim() !== '' && t === '') {
        el.value = String(fixed).trim();
        return;
      }
      el.value = t;
      return;
    }
    if (el.tagName !== 'SELECT') return;
    var s = String(val).trim();
    if (s === '') return;
    var i;
    for (i = 0; i < el.options.length; i++) {
      if (el.options[i].value === s) {
        el.selectedIndex = i;
        return;
      }
    }
    var opt = document.createElement('option');
    opt.value = s;
    opt.textContent = s;
    el.appendChild(opt);
    el.value = s;
  }

  function inputVal(id) {
    var el = $(id);
    return el ? String(el.value || '').trim() : '';
  }

  function olExamKeys() {
    var keys = ['ol_index_number', 'ol_exam_year'];
    for (var i = 1; i <= 9; i++) {
      var s = (i < 10 ? '0' : '') + i;
      keys.push('ol_subject_name_' + s, 'ol_subject_' + s + '_marks');
    }
    return keys;
  }

  /** True only if user started O/L intentionally — ignore preset hidden subject names for slots 1–6 (matches PHP isOlAnyFilled). */
  function olAnyFilled() {
    if (inputVal('ol_index_number') !== '' || inputVal('ol_exam_year') !== '') return true;
    for (var mi = 1; mi <= 9; mi++) {
      var sm = (mi < 10 ? '0' : '') + mi;
      if (inputVal('ol_subject_' + sm + '_marks') !== '') return true;
    }
    for (var bi = 7; bi <= 9; bi++) {
      var sb = (bi < 10 ? '0' : '') + bi;
      if (inputVal('ol_subject_name_' + sb) !== '') return true;
    }
    return false;
  }

  function olPathComplete() {
    if (!inputVal('ol_index_number') || !inputVal('ol_exam_year')) return false;
    var yo = parseInt(($('ol_exam_year') && $('ol_exam_year').value) || '', 10);
    if (isNaN(yo) || yo < 1990 || yo > 2100) return false;
    for (var oi = 1; oi <= 9; oi++) {
      var os = (oi < 10 ? '0' : '') + oi;
      if (!inputVal('ol_subject_name_' + os) || !inputVal('ol_subject_' + os + '_marks')) return false;
    }
    return true;
  }

  function nvqExamKeys() {
    return ['nvq_level', 'nvq_course_name', 'nvq_institute_name', 'nvq_year_completed'];
  }

  function nvqAnyFilled() {
    var keys = nvqExamKeys();
    for (var k = 0; k < keys.length; k++) {
      if (inputVal(keys[k]) !== '') return true;
    }
    return false;
  }

  function nvqPathComplete() {
    if (!nvqExamKeys().every(function (id) { return inputVal(id) !== ''; })) return false;
    var want = priorNvqForLevel(selectedLevel() || '04');
    return inputVal('nvq_level') === want;
  }

  function alExamKeys() {
    return ['al_index_number', 'al_exam_year', 'al_stream', 'al_subject_name_01', 'al_subject_01_marks', 'al_subject_name_02', 'al_subject_02_marks', 'al_subject_name_03', 'al_subject_03_marks'];
  }

  function alAnyFilled() {
    return alExamKeys().some(function (id) { return inputVal(id) !== ''; });
  }

  function alPathComplete() {
    return alExamKeys().every(function (id) { return inputVal(id) !== ''; });
  }

  function showAlert(msg, kind) {
    var el = $('globalAlert');
    el.className = 'alert alert-' + (kind || 'danger');
    el.textContent = msg;
    el.classList.remove('d-none');
  }
  function hideAlert() { $('globalAlert').classList.add('d-none'); }

  function normalizeNic(s) {
    return String(s || '').toUpperCase().trim().replace(/[\s\-_]+/g, '');
  }
  function isValidNic(n) {
    return /^(\d{9}[VX]|\d{12})$/.test(normalizeNic(n));
  }

  function digitsOnly(s) { return String(s || '').replace(/\D/g, ''); }
  function phoneOk(v) {
    var d = digitsOnly(v);
    if (d.indexOf('94') === 0 && d.length > 2) d = d.slice(2);
    else if (d.indexOf('0') === 0 && d.length > 1) d = d.slice(1);
    return d.length === 9 && /^[1-9]\d{8}$/.test(d);
  }

  function examResultOk(raw) {
    var m = String(raw || '').trim();
    if (!m) return false;
    return /^[A-FSW][+-]?$/i.test(m);
  }

  function olResultOk(raw) {
    var m = String(raw || '').trim().toUpperCase();
    return m === 'A' || m === 'B' || m === 'C' || m === 'S' || m === 'W';
  }

  function lockNic() {
    var el = $('student_nic');
    if (el) {
      el.readOnly = true;
      el.classList.add('bg-light');
    }
  }

  function clearFileHints() {
    document.querySelectorAll('.existing-hint').forEach(function (h) { h.textContent = ''; });
  }

  function hasStoredDoc(id) {
    var col = PATH_FIELD_TO_COL[id];
    if (!col) return false;
    var hint = document.querySelector('.existing-hint[data-path-key="' + col + '"]');
    return !!(hint && /^Current file:/.test(String(hint.textContent || '')));
  }

  function olCompleteFromData(d) {
    if (!d || typeof d !== 'object') return false;
    if (!String(d.ol_index_number || '').trim() || !String(d.ol_exam_year || '').trim()) return false;
    var y = parseInt(String(d.ol_exam_year || ''), 10);
    if (isNaN(y) || y < 1990 || y > 2100) return false;
    for (var oi = 1; oi <= 9; oi++) {
      var os = (oi < 10 ? '0' : '') + oi;
      if (!String(d['ol_subject_name_' + os] || '').trim()) return false;
      if (!String(d['ol_subject_' + os + '_marks'] || '').trim()) return false;
    }
    return true;
  }

  function nvqCompleteFromData(d) {
    if (!d || typeof d !== 'object') return false;
    return ['nvq_level', 'nvq_course_name', 'nvq_institute_name', 'nvq_year_completed'].every(function (k) {
      return String(d[k] || '').trim() !== '';
    });
  }

  function alCompleteFromData(d) {
    if (!d || typeof d !== 'object') return false;
    return ['al_index_number', 'al_exam_year', 'al_stream', 'al_subject_name_01', 'al_subject_01_marks', 'al_subject_name_02', 'al_subject_02_marks', 'al_subject_name_03', 'al_subject_03_marks'].every(function (k) {
      return String(d[k] || '').trim() !== '';
    });
  }

  function isFullySubmittedLevel04Data(d) {
    if (!d || typeof d !== 'object') return false;
    if (!olCompleteFromData(d) && !nvqCompleteFromData(d)) return false;
    var req = ['nic_document_path', 'birth_certificate_path', 'bank_receipt_path'];
    if (olCompleteFromData(d)) req.push('ol_certificate_path');
    if (nvqCompleteFromData(d)) req.push('nvq_certificate_path');
    return req.every(function (col) {
      return d[col] && String(d[col]).trim() !== '';
    });
  }

  function getApplicationId() {
    var el = $('application_id');
    return parseInt(String(el && el.value ? el.value : ''), 10) || 0;
  }

  function setReviewOnlyMode(on) {
    reviewOnlyMode = !!on;
    var pills = $('stepPills');
    var nav = $('wizNavRow');
    var introE = $('reviewIntroEdit');
    var introR = $('reviewIntroReadonly');
    if (pills) pills.classList.toggle('d-none', reviewOnlyMode);
    if (nav) nav.classList.toggle('d-none', reviewOnlyMode);
    if (introE) introE.classList.toggle('d-none', reviewOnlyMode);
    if (introR) introR.classList.toggle('d-none', !reviewOnlyMode);
  }

  var l04EditEnabled = true;
  function setFormEditable(editable) {
    l04EditEnabled = !!editable;
    if (!form) return;
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
      if (!el || !el.name) return;
      if (el.name === 'student_nic' || el.type === 'hidden') return;
      if (el.type === 'file') {
        el.disabled = !l04EditEnabled;
        return;
      }
      if (el.tagName === 'SELECT') {
        el.disabled = !l04EditEnabled;
      } else {
        el.readOnly = !l04EditEnabled;
      }
      el.classList.toggle('bg-light', !l04EditEnabled);
    });
  }

  function syncDocUi() {
    var newH = $('docHelpNew');
    var upH = $('docHelpUpdate');
    if (recordFromDb && hadUploadedDocs) {
      if (newH) newH.classList.add('d-none');
      if (upH) upH.classList.remove('d-none');
    } else {
      if (newH) newH.classList.remove('d-none');
      if (upH) upH.classList.add('d-none');
    }
    document.querySelectorAll('.doc-req').forEach(function (s) {
      var input = s.closest('.col-md-6') ? s.closest('.col-md-6').querySelector('input[type="file"]') : null;
      var keep = !!(input && recordFromDb && hadUploadedDocs && hasStoredDoc(input.id));
      s.classList.toggle('d-none', keep);
    });
  }

  function syncNicContextBar() {
    var bar = $('nicContextBarFixed');
    if (!bar) return;
    if (currentStep < 2 || !nicChecked) {
      bar.classList.add('d-none');
      bar.innerHTML = '';
      return;
    }
    if (reviewOnlyMode || recordFromDb) {
      bar.classList.add('d-none');
      bar.innerHTML = '';
      return;
    }
    bar.classList.remove('d-none', 'alert-info', 'alert-warning', 'alert-secondary', 'alert-success', 'alert-danger');
    bar.classList.add('alert-info');
    bar.innerHTML =
      '<i class="fas fa-user-plus me-2"></i><strong>New application.</strong> Your NIC is confirmed. Complete all steps, then submit.';
  }

  function applyPrefillFromServer(data) {
    if (!form || !data || typeof data !== 'object') return;
    workflowStatus = String(data.status || '').toLowerCase();
    var lh = $('application_level');
    if (lh) lh.value = '04';
    Object.keys(data).forEach(function (k) {
      if (k.indexOf('_path') !== -1 || k === 'created_at' || k === 'application_workflow_status') return;
      if (/^course_priority_[123]$/.test(k) || /^dept_pref_[123]$/.test(k)) return;
      var el = form.elements.namedItem(k);
      if (!el || el.type === 'file' || el.type === 'hidden') return;
      el.value = data[k] == null ? '' : String(data[k]);
    });
    var p = String(data.student_province || '');
    var d = String(data.student_district || '');
    var map2 = (typeof window.SL_PROVINCE_DISTRICTS === 'object' && window.SL_PROVINCE_DISTRICTS) ? window.SL_PROVINCE_DISTRICTS : {};
    var postal2 = (typeof window.SL_DISTRICT_POSTAL === 'object' && window.SL_DISTRICT_POSTAL) ? window.SL_DISTRICT_POSTAL : {};
    var ps = $('student_province');
    var ds = $('student_district');
    if (ps && p && ds) {
      ps.value = p;
      ds.innerHTML = '';
      var opt0 = document.createElement('option');
      opt0.value = '';
      opt0.textContent = 'Choose district…';
      ds.appendChild(opt0);
      (map2[p] || []).forEach(function (dist) {
        var opt = document.createElement('option');
        opt.value = dist;
        opt.textContent = dist;
        if (d && d === dist) opt.selected = true;
        ds.appendChild(opt);
      });
      if (d) ds.value = d;
      var zip = $('student_zip_code');
      if (zip && d && postal2[d] && !String(zip.value || '').trim()) {
        zip.value = postal2[d];
      }
    }
    try {
      var fn = $('student_full_name');
      if (fn && String(fn.value || '').trim() === '(Pending)') fn.value = '';
    } catch (e1) {}
    for (var oi = 1; oi <= 9; oi++) {
      var os = (oi < 10 ? '0' : '') + oi;
      var nameKey = 'ol_subject_name_' + os;
      var markKey = 'ol_subject_' + os + '_marks';
      if (data[nameKey] != null) l04EnsureSelectValue(nameKey, data[nameKey]);
      if (data[markKey] != null) l04EnsureSelectValue(markKey, data[markKey]);
    }
    repairOlFixedSlotHiddenNames();
    $('application_id').value = data.application_id ? String(data.application_id) : '';
    clearFileHints();
    Object.keys(PATH_FIELD_TO_COL).forEach(function (field) {
      var pk = PATH_FIELD_TO_COL[field];
      if (data[pk] && String(data[pk]).trim() !== '') {
        var hint = document.querySelector('.existing-hint[data-path-key="' + pk + '"]');
        if (hint) {
          var parts = String(data[pk]).split(/[/\\\\]/);
          hint.textContent = 'Current file: ' + parts[parts.length - 1];
        }
      }
    });
    if (typeof window.appCoursePrefsRestore === 'function') {
      window.appCoursePrefsRestore(data);
    }
  }

  function updatePills() {
    var labels = ['NIC', 'Personal', 'Contact', 'O/L', 'NVQ', 'Courses', 'Documents', 'Review'];
    document.querySelectorAll('.step-pill').forEach(function (pill) {
      var n = parseInt(pill.getAttribute('data-step'), 10);
      pill.classList.toggle('active', n === currentStep);
      pill.classList.toggle('done', n < currentStep);
      if (n === currentStep && typeof pill.scrollIntoView === 'function') {
        pill.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
      }
    });
    var labelEl = document.getElementById('reProgressLabel');
    var pctEl = document.getElementById('reProgressPct');
    var fillEl = document.getElementById('reProgressFill');
    var pct = Math.round((currentStep / totalSteps) * 100);
    if (labelEl) labelEl.textContent = 'Step ' + currentStep + ' of ' + totalSteps + ' · ' + (labels[currentStep - 1] || '');
    if (pctEl) pctEl.textContent = pct + '%';
    if (fillEl) fillEl.style.width = pct + '%';
  }

  function showStep(n) {
    document.querySelectorAll('.wiz-pane').forEach(function (pane) {
      var sn = parseInt(pane.getAttribute('data-step'), 10);
      pane.classList.toggle('show', sn === n);
    });
    currentStep = n;
    $('btnPrev').disabled = n === 1 || reviewOnlyMode;
    $('btnNext').classList.toggle('d-none', n === totalSteps || reviewOnlyMode);
    $('btnSubmit').classList.toggle('d-none', n !== totalSteps || reviewOnlyMode);
    updatePills();
    hideAlert();
    syncNicContextBar();
    if (n === 7) syncDocUi();
    if (n === totalSteps) buildReview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function markInvalid(el, on) {
    if (!el) return;
    el.classList.toggle('is-invalid', !!on);
  }

  /** Slots 1–6: hidden subject name must stay the fixed curriculum label (DB/autosave may store ""). */
  function repairOlFixedSlotHiddenNames() {
    for (var ri = 1; ri <= 6; ri++) {
      var rs = (ri < 10 ? '0' : '') + ri;
      var h = $('ol_subject_name_' + rs);
      if (!h || h.tagName !== 'INPUT' || h.type !== 'hidden') continue;
      var fix = h.getAttribute('data-fixed-subject');
      if (!fix || !String(fix).trim()) continue;
      if (!String(h.value || '').trim()) {
        h.value = String(fix).trim();
      }
    }
  }

  function clearOlFieldInvalid() {
    var ids = ['ol_index_number', 'ol_exam_year'];
    for (var ci = 1; ci <= 9; ci++) {
      var cs = (ci < 10 ? '0' : '') + ci;
      ids.push('ol_subject_name_' + cs, 'ol_subject_' + cs + '_marks');
    }
    ids.forEach(function (id) {
      var el = $(id);
      if (el) markInvalid(el, false);
    });
  }

  /** First O/L gap for messaging / scroll (matches olPathComplete ordering). */
  function olFirstGap() {
    if (!inputVal('ol_index_number')) {
      return { el: $('ol_index_number'), hint: 'Enter your O/L index number, or clear the whole O/L section if you apply with NVQ only.' };
    }
    if (!inputVal('ol_exam_year')) {
      return { el: $('ol_exam_year'), hint: 'Enter your O/L examination year, or clear index and the rest of this section for NVQ only.' };
    }
    var yr = parseInt(($('ol_exam_year') && $('ol_exam_year').value) || '', 10);
    if (isNaN(yr) || yr < 1990 || yr > 2100) {
      return { el: $('ol_exam_year'), hint: 'Enter a valid O/L year between 1990 and 2100.' };
    }
    for (var gi = 1; gi <= 9; gi++) {
      var gs = (gi < 10 ? '0' : '') + gi;
      var nameEl = $('ol_subject_name_' + gs);
      var markEl = $('ol_subject_' + gs + '_marks');
      var hasName = !!inputVal('ol_subject_name_' + gs);
      var hasMark = !!inputVal('ol_subject_' + gs + '_marks');
      if (!hasName) {
        if (gi <= 6) {
          return {
            el: markEl || nameEl,
            hint: 'A main O/L subject label is missing from the form (data out of sync). Click Previous then Next to reload this step, or refresh the page.'
          };
        }
        return {
          el: nameEl,
          hint: 'Choose a subject for Basket ' + (gi - 6) + ' (or clear index, year, all results, and all basket choices for NVQ only).'
        };
      }
      if (!hasMark) {
        if (gi <= 6) {
          return { el: markEl, hint: 'Choose a result (A, B, C, S, or W) for every main subject.' };
        }
        return {
          el: markEl,
          hint: 'Under each basket subject, open the Result list and choose A, B, C, S, or W (scroll down if the Result row is below your screen). Or clear the whole O/L section for NVQ only.'
        };
      }
    }
    return { el: null, hint: '' };
  }

  function validateStep(step) {
    hideAlert();
    if (step === 1) {
      var nicEl = $('student_nic');
      var ok = isValidNic(nicEl.value);
      markInvalid(nicEl, !ok);
      if (!ok) showAlert('Enter a valid NIC, then click Next.');
      return ok;
    }
    if (step === 2) {
      var ok2 = true;
      ['student_title','student_full_name','student_initial_name','student_gender','student_civil_status','student_dob','student_language','student_religion'].forEach(function (id) {
        var el = $(id);
        var v = el ? String(el.value || '').trim() : '';
        markInvalid(el, !v);
        if (!v) ok2 = false;
      });
      if (!ok2) showAlert('Please fill all required personal fields.');
      return ok2;
    }
    if (step === 3) {
      var ok3 = true;
      ['student_email','student_address','student_province','student_district','student_zip_code'].forEach(function (id) {
        var el = $(id);
        var v = el ? String(el.value || '').trim() : '';
        markInvalid(el, !v);
        if (!v) ok3 = false;
      });
      var em = $('student_email');
      var ev = em ? String(em.value || '').trim() : '';
      if (em) {
        var emOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(ev);
        markInvalid(em, !emOk);
        if (!emOk) ok3 = false;
      }
      var p = $('student_phone');
      if (p) { markInvalid(p, !phoneOk(p.value)); if (!phoneOk(p.value)) ok3 = false; }
      var w = $('student_whatsapp');
      if (w) { markInvalid(w, !phoneOk(w.value)); if (!phoneOk(w.value)) ok3 = false; }
      if (!ok3) showAlert('Please correct the highlighted contact/address fields.');
      return ok3;
    }
    if (step === 4) {
      repairOlFixedSlotHiddenNames();
      clearOlFieldInvalid();
      if (olAnyFilled() && !olPathComplete()) {
        var gap = olFirstGap();
        var gEl = gap.el;
        for (var gi2 = 1; gi2 <= 9; gi2++) {
          var gs2 = (gi2 < 10 ? '0' : '') + gi2;
          if (!inputVal('ol_subject_name_' + gs2)) {
            var ne = $('ol_subject_name_' + gs2);
            if (ne && ne.type !== 'hidden') markInvalid(ne, true);
            else markInvalid($('ol_subject_' + gs2 + '_marks'), true);
          }
          if (!inputVal('ol_subject_' + gs2 + '_marks')) {
            markInvalid($('ol_subject_' + gs2 + '_marks'), true);
          }
        }
        if (!inputVal('ol_index_number')) markInvalid($('ol_index_number'), true);
        if (!inputVal('ol_exam_year')) markInvalid($('ol_exam_year'), true);
        else {
          var yrG = parseInt(($('ol_exam_year') && $('ol_exam_year').value) || '', 10);
          if (isNaN(yrG) || yrG < 1990 || yrG > 2100) markInvalid($('ol_exam_year'), true);
        }
        showAlert(
          gap.hint ||
            'For O/L: fill every field in this section, or clear index, year, basket subject choices (7–9), and all marks if you apply with NVQ only.'
        );
        if (gEl && typeof gEl.scrollIntoView === 'function') {
          gEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return false;
      }
      if (olPathComplete()) {
        for (var o2 = 1; o2 <= 9; o2++) {
          var os2 = (o2 < 10 ? '0' : '') + o2;
          var mel = $('ol_subject_' + os2 + '_marks');
          if (!mel || !olResultOk(mel.value)) {
            showAlert('O/L results: choose A, B, C, S, or W for every subject.');
            if (mel) markInvalid(mel, true);
            return false;
          }
        }
      }
      return true;
    }
    if (step === 5) {
      var lvl5 = selectedLevel();
      if (nvqAnyFilled() && !nvqPathComplete()) {
        showAlert('For NVQ: fill every field, or clear all NVQ fields if you use school qualifications only.');
        nvqExamKeys().forEach(function (id) {
          var el = $(id);
          if (el) markInvalid(el, inputVal(id) === '');
        });
        return false;
      }
      var olOk = olPathComplete();
      var nvqOk = nvqPathComplete();
      if (!olOk && !nvqOk) {
        showAlert('Complete either O/L (step 4) or all NVQ fields below.');
        nvqExamKeys().forEach(function (id) {
          var el = $(id);
          if (el) markInvalid(el, true);
        });
        return false;
      }
      nvqExamKeys().forEach(function (id) {
        var el = $(id);
        if (el) markInvalid(el, false);
      });
      if (nvqOk) {
        var yn = parseInt(($('nvq_year_completed') && $('nvq_year_completed').value) || '', 10);
        if (isNaN(yn) || yn < 1900 || yn > 2100) {
          showAlert('NVQ year finished must be between 1900 and 2100.');
          markInvalid($('nvq_year_completed'), true);
          return false;
        }
      }
      return true;
    }
    if (step === 6) {
      syncRenewableLevelUi();
      var c1 = $('course_priority_1');
      var okC = c1 && String(c1.value || '').trim() !== '';
      if (!okC) { showAlert('Renewable Energy course is missing. Refresh the page and try again.'); return false; }
      return true;
    }
    if (step === 7) {
      ['nic_document', 'birth_certificate', 'ol_certificate', 'nvq_certificate', 'bank_receipt'].forEach(function (id) {
        var inp = $(id);
        if (inp) markInvalid(inp, false);
      });
      return true;
    }
    return true;
  }

  function escapeHtml(t) {
    var d = document.createElement('div');
    d.textContent = t;
    return d.innerHTML;
  }

  function fieldText(id) {
    var el = $(id);
    if (!el) return '';
    if (el.tagName === 'SELECT') {
      var i = el.selectedIndex;
      if (i < 0 || !el.options[i]) return String(el.value || '').trim();
      var tx = String(el.options[i].text || '').trim();
      if (/^(Choose|Loading|No departments)/i.test(tx)) return '';
      return tx;
    }
    if (el.tagName === 'INPUT' && el.type === 'hidden') {
      return String(el.value || '').trim();
    }
    if (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && el.type !== 'file')) {
      return String(el.value || '').trim();
    }
    return '';
  }

  function buildReview() {
    var pairs = [
      ['NIC', 'student_nic'],
      ['Title', 'student_title'],
      ['Full name', 'student_full_name'],
      ['Name with initials', 'student_initial_name'],
      ['Gender', 'student_gender'],
      ['Civil status', 'student_civil_status'],
      ['Date of birth', 'student_dob'],
      ['Language', 'student_language'],
      ['Religion', 'student_religion'],
      ['Email', 'student_email'],
      ['Phone', 'student_phone'],
      ['WhatsApp', 'student_whatsapp'],
      ['Address', 'student_address'],
      ['Province', 'student_province'],
      ['District', 'student_district'],
      ['Postal / ZIP code', 'student_zip_code'],
      ['NVQ level applying for', 'application_level'],
      ['Renewable Energy course', 'course_priority_1'],
      ['O/L index', 'ol_index_number'],
      ['O/L year', 'ol_exam_year'],
      ['NVQ level', 'nvq_level'],
      ['NVQ course', 'nvq_course_name'],
      ['NVQ institute', 'nvq_institute_name'],
      ['NVQ year completed', 'nvq_year_completed']
    ];
    var html = '';
    pairs.forEach(function (p) {
      var label = p[0];
      var id = p[1];
      var val = fieldText(id);
      if (id === 'student_nic') val = normalizeNic(($('student_nic') && $('student_nic').value) || '');
      html += '<dt class="col-sm-4">' + escapeHtml(label) + '</dt><dd class="col-sm-8">' + escapeHtml(val) + '</dd>';
    });
    html += '<dt class="col-sm-4">Documents</dt><dd class="col-sm-8">';
    ['nic_document','birth_certificate','ol_certificate','nvq_certificate','bank_receipt'].forEach(function (id) {
      var inp = $(id);
      var name = id.replace(/_/g, ' ');
      var v = (inp && inp.files && inp.files.length) ? inp.files[0].name : '';
      if (!v && hasStoredDoc(id)) v = '(keeping existing file)';
      html += escapeHtml(name) + ': ' + escapeHtml(v || '—') + '<br>';
    });
    html += '</dd>';
    $('reviewDl').innerHTML = html;
  }

  var DOC_PDF_LABELS = {
    nic_document: 'NIC copy',
    birth_certificate: 'Birth certificate',
    ol_certificate: 'O/L certificate',
    nvq_certificate: 'NVQ certificate',
    bank_receipt: 'Bank payment slip'
  };

  function l04DownloadApplicationPdf() {
    if (typeof window.jspdf === 'undefined') {
      window.alert('PDF tools did not load. Please check your connection and refresh the page.');
      return;
    }
    var jsPDF = window.jspdf.jsPDF;
    var doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    var pageW = doc.internal.pageSize.getWidth();
    var marginX = 14;
    var y = 14;
    doc.setTextColor(12, 74, 110);
    doc.setFontSize(15);
    doc.setFont('helvetica', 'bold');
    doc.text('Sri Lanka German Training Institute', pageW / 2, y, { align: 'center' });
    y += 7;
    doc.setFontSize(11);
    doc.text('Renewable Energy NVQ Level ' + (selectedLevel() || '04') + ' Application — 2026', pageW / 2, y, { align: 'center' });
    y += 6;
    doc.setFont('helvetica', 'normal');
    doc.setTextColor(71, 85, 105);
    doc.setFontSize(9);
    doc.text('Application summary (copy for your records)', pageW / 2, y, { align: 'center' });
    y += 5;
    var nic = normalizeNic(fieldText('student_nic'));
    var appId = getApplicationId();
    doc.text('NIC: ' + (nic || '—') + '    Reference: ' + (appId ? '#' + appId : '—'), pageW / 2, y, { align: 'center' });
    y += 4;
    doc.text('Generated: ' + new Date().toLocaleString(), pageW / 2, y, { align: 'center' });
    y += 9;
    doc.setTextColor(33, 37, 41);

    function l04PdfCell(s) {
      var t = String(s == null ? '' : s).replace(/\u0000/g, '');
      if (t.length > 650) t = t.substring(0, 647) + '\u2026';
      return t;
    }

    function addSection(title, pairs) {
      var body = [];
      for (var i = 0; i < pairs.length; i++) {
        var val = pairs[i][1];
        if (val === '' || val === undefined || val === null) val = '—';
        body.push([l04PdfCell(pairs[i][0]), l04PdfCell(val)]);
      }
      if (body.length === 0) return;
      var pageH = doc.internal.pageSize.getHeight();
      var estH = 14 + body.length * 6;
      if (y + estH > pageH - 10) {
        doc.addPage();
        y = 14;
      }
      doc.autoTable({
        startY: y,
        margin: { left: marginX, right: marginX, bottom: 14 },
        head: [[{ content: title, colSpan: 2 }]],
        body: body,
        theme: 'striped',
        styles: {
          fontSize: 8.5,
          cellPadding: 1.6,
          textColor: [33, 37, 41],
          lineColor: [200, 208, 216],
          lineWidth: 0.15,
          minCellHeight: 5
        },
        headStyles: {
          fillColor: [12, 74, 110],
          textColor: [255, 255, 255],
          fontStyle: 'bold',
          fontSize: 10,
          halign: 'left',
          valign: 'middle'
        },
        columnStyles: {
          0: { cellWidth: 48, fontStyle: 'bold', textColor: [51, 65, 85] },
          1: { cellWidth: pageW - marginX * 2 - 48 }
        }
      });
      y = doc.lastAutoTable.finalY + 6;
    }

    addSection('1. Personal information', [
      ['Title', fieldText('student_title')],
      ['Full name', fieldText('student_full_name')],
      ['Name with initials', fieldText('student_initial_name')],
      ['Gender', fieldText('student_gender')],
      ['Civil status', fieldText('student_civil_status')],
      ['Date of birth', fieldText('student_dob')],
      ['Language', fieldText('student_language')],
      ['Religion', fieldText('student_religion')]
    ]);

    addSection('2. Contact and address', [
      ['Email', fieldText('student_email')],
      ['Phone', fieldText('student_phone')],
      ['WhatsApp', fieldText('student_whatsapp')],
      ['Address', fieldText('student_address')],
      ['Postal / ZIP code', fieldText('student_zip_code')],
      ['Province', fieldText('student_province')],
      ['District', fieldText('student_district')]
    ]);

    if (olPathComplete()) {
      var olRows = [
        ['O/L index number', fieldText('ol_index_number')],
        ['O/L examination year', fieldText('ol_exam_year')]
      ];
      for (var oi = 1; oi <= 9; oi++) {
        var os = (oi < 10 ? '0' : '') + oi;
        olRows.push(['O/L subject ' + oi + ' — name', fieldText('ol_subject_name_' + os)]);
        olRows.push(['O/L subject ' + oi + ' — result', fieldText('ol_subject_' + os + '_marks')]);
      }
      addSection('3. G.C.E. Ordinary Level (O/L)', olRows);
    }

    if (nvqPathComplete()) {
      addSection(olPathComplete() ? '4. NVQ qualification' : '3. NVQ qualification', [
        ['NVQ level', fieldText('nvq_level')],
        ['Course / qualification name', fieldText('nvq_course_name')],
        ['Institute', fieldText('nvq_institute_name')],
        ['Year completed', fieldText('nvq_year_completed')]
      ]);
    }

    addSection('Renewable Energy course', [
      ['NVQ level applying for', selectedLevel() ? ('Level ' + selectedLevel()) : '—'],
      ['Department', 'Electrical Technology'],
      ['Course', fieldText('course_priority_1')]
    ]);

    var docRows = [];
    ['nic_document', 'birth_certificate', 'ol_certificate', 'nvq_certificate', 'bank_receipt'].forEach(function (fk) {
      var pk = PATH_FIELD_TO_COL[fk];
      var lbl = DOC_PDF_LABELS[fk] || fk;
      var inp = $(fk);
      var val = '';
      if (inp && inp.files && inp.files.length) {
        val = inp.files[0].name;
      } else {
        var hint = document.querySelector('.existing-hint[data-path-key="' + pk + '"]');
        if (hint && hint.textContent) {
          val = hint.textContent.replace(/^Current file:\s*/i, '').trim();
        }
        if (!val && recordFromDb && hadUploadedDocs) {
          val = 'Previously uploaded (unchanged)';
        }
      }
      docRows.push([lbl, val || '—']);
    });
    addSection('Documents', docRows);

    doc.setPage(doc.getNumberOfPages());
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    doc.setTextColor(100, 116, 139);
    doc.text('SLGTI · Renewable Energy · NVQ Level ' + (selectedLevel() || '04') + ' · PDF generated from your application data. Keep this file with your reference number.', marginX, doc.internal.pageSize.getHeight() - 7);

    var fn = 'SLGTI-Renewable-L' + (selectedLevel() || '04') + '-application';
    if (nic) fn += '-' + nic.replace(/[^0-9A-Z]/gi, '');
    fn += '-' + new Date().toISOString().slice(0, 10) + '.pdf';
    doc.save(fn);
  }

  var btnPdfReview = $('btnDownloadApplicationPdfReview');
  if (btnPdfReview) btnPdfReview.addEventListener('click', function () { l04DownloadApplicationPdf(); });

  $('btnNext').addEventListener('click', function () {
    if (currentStep === 1) {
      if (!validateStep(1)) return;
      var nic = normalizeNic($('student_nic').value);
      fetch(apiBase + '/student-application/api/check-application', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ nic: nic, application_level: selectedLevel(), application_stream: 'renewable' })
      })
        .then(function (r) { return r.text().then(function (t) { return { ok: r.ok, status: r.status, t: t }; }); })
        .then(function (res) {
          var j;
          try {
            j = JSON.parse(res.t);
          } catch (e) {
            showAlert('Server did not return JSON (HTTP ' + res.status + '). Check the PHP error log.');
            return;
          }
          if (j.status === 'error') {
            showAlert(j.message || 'NIC check failed.');
            return;
          }
          if ((j.status === 'exists' || j.status === 'prefill') && j.data) {
            var startNewRenewable = j.status === 'prefill';
            recordFromDb = !startNewRenewable;
            applyPrefillFromServer(j.data);
            if (startNewRenewable) {
              $('application_id').value = '';
            }
            hadUploadedDocs = ['nic_document_path', 'birth_certificate_path', 'ol_certificate_path', 'nvq_certificate_path', 'bank_receipt_path'].some(function (c) {
              return j.data[c] && String(j.data[c]).trim() !== '';
            });
            lockNic();
            lockLevelSelect();
            syncRenewableLevelUi();
            if (!startNewRenewable) {
              nicChecked = true;
              reviewOnlyMode = false;
              setReviewOnlyMode(false);
              setFormEditable(true);
              showStep(2);
              return;
            }
            reviewOnlyMode = false;
            setReviewOnlyMode(false);
            setFormEditable(true);
            var fdPrefill = new FormData();
            var csrfPrefill = form.elements.namedItem('csrf_token');
            fdPrefill.append('csrf_token', csrfPrefill && csrfPrefill.value ? csrfPrefill.value : '');
            fdPrefill.append('student_nic', nic);
            fdPrefill.append('application_level', selectedLevel());
            fdPrefill.append('application_stream', 'renewable');
            fdPrefill.append('course_priority_1', courseNameForLevel(selectedLevel()));
            fetch(apiBase + '/student-application/api/insert-draft', { method: 'POST', body: fdPrefill })
              .then(function (r2) {
                return r2.text().then(function (t2) {
                  var j2 = {};
                  try {
                    j2 = t2 ? JSON.parse(t2) : {};
                  } catch (e2) {
                    j2 = {};
                  }
                  return { ok: r2.ok, j: j2 };
                });
              })
              .then(function (res2) {
                if (!res2.ok || !res2.j.success) {
                  showAlert(res2.j.message || 'Could not save your NIC on the server. Try again.');
                  return;
                }
                $('application_id').value = String(res2.j.application_id);
                recordFromDb = true;
                nicChecked = true;
                saveWizardProgress(function (ok) {
                  if (ok) showStep(2);
                });
              })
              .catch(function () {
                showAlert('Could not reach the server to start your application.');
              });
          } else {
            recordFromDb = false;
            reviewOnlyMode = false;
            setReviewOnlyMode(false);
            hadUploadedDocs = false;
            workflowStatus = '';
            clearFileHints();
            lockNic();
            lockLevelSelect();
            syncRenewableLevelUi();
            setFormEditable(true);
            var fdDraft = new FormData();
            var csrfEl = form.elements.namedItem('csrf_token');
            fdDraft.append('csrf_token', csrfEl && csrfEl.value ? csrfEl.value : '');
            fdDraft.append('student_nic', nic);
            fdDraft.append('application_level', selectedLevel());
            fdDraft.append('application_stream', 'renewable');
            fdDraft.append('course_priority_1', courseNameForLevel(selectedLevel()));
            fetch(apiBase + '/student-application/api/insert-draft', { method: 'POST', body: fdDraft })
              .then(function (r2) {
                return r2.text().then(function (t2) {
                  var j2 = {};
                  try {
                    j2 = t2 ? JSON.parse(t2) : {};
                  } catch (e2) {
                    j2 = {};
                  }
                  return { ok: r2.ok, j: j2 };
                });
              })
              .then(function (res2) {
                if (!res2.ok || !res2.j.success) {
                  showAlert(res2.j.message || 'Could not save your NIC on the server. Try again.');
                  return;
                }
                $('application_id').value = String(res2.j.application_id);
                nicChecked = true;
                showStep(2);
              })
              .catch(function () {
                showAlert('Could not reach the server to start your application.');
              });
          }
        })
        .catch(function () {
          showAlert('Could not reach the server to verify your NIC.');
        });
      return;
    }
    if (!validateStep(currentStep)) return;
    if (reviewOnlyMode) return;
    if (currentStep < totalSteps) {
      var nextStep = currentStep + 1;
      if (currentStep >= 2 && getApplicationId() >= 1) {
        saveWizardProgress(function (ok) {
          if (ok) showStep(nextStep);
        });
      } else {
        showStep(nextStep);
      }
    }
  });
  $('btnPrev').addEventListener('click', function () {
    if (reviewOnlyMode) return;
    if (currentStep <= 1) return;
    var prevStep = currentStep - 1;
    if (getApplicationId() >= 1 && currentStep >= 2) {
      saveWizardProgress(function (ok) {
        if (ok) showStep(prevStep);
      });
    } else {
      showStep(prevStep);
    }
  });

  if (form) {
    form.addEventListener('submit', function (ev) {
      if (reviewOnlyMode) {
        ev.preventDefault();
        return;
      }
      syncRenewableLevelUi();
    });
  }

  // If server returned errors, jump to the first likely step.
  if (document.querySelector('.alert.alert-danger')) {
    nicChecked = true;
    var aidEl = $('application_id');
    var aid = aidEl ? parseInt(String(aidEl.value || ''), 10) || 0 : 0;
    if (aid > 0) {
      recordFromDb = true;
      lockNic();
      lockLevelSelect();
      syncRenewableLevelUi();
      setFormEditable(true);
    }
    showStep(2);
  } else if (readonlyAfterSubmit && getApplicationId() > 0) {
    nicChecked = true;
    recordFromDb = true;
    lockNic();
    lockLevelSelect();
    syncRenewableLevelUi();
    var rold = window.APP_FORM_OLD || {};
    applyPrefillFromServer(rold);
    reviewOnlyMode = true;
    setReviewOnlyMode(true);
    setFormEditable(false);
    showStep(8);
  } else {
    showStep(1);
  }

  (function bootDocHintsFromOld() {
    var old = window.APP_FORM_OLD || {};
    if (old.application_workflow_status) {
      workflowStatus = String(old.application_workflow_status).toLowerCase();
    }
    var pathCols = ['nic_document_path', 'birth_certificate_path', 'ol_certificate_path', 'nvq_certificate_path', 'bank_receipt_path'];
    pathCols.forEach(function (c) {
      if (!old[c] || !String(old[c]).trim()) return;
      var hint = document.querySelector('.existing-hint[data-path-key="' + c + '"]');
      if (hint) {
        var parts = String(old[c]).split(/[/\\\\]/);
        hint.textContent = 'Current file: ' + parts[parts.length - 1];
      }
    });
    if (pathCols.some(function (c) { return old[c] && String(old[c]).trim() !== ''; })) {
      hadUploadedDocs = true;
    }
    syncDocUi();
    syncNicContextBar();
  })();

  syncRenewableLevelUi();
})();
</script>

