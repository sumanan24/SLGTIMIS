<?php
/**
 * Main dashboard (admin / management view).
 * Sections live in views/dashboard/partials/: students, hostel, staff.
 * Figures are shown in tables: a count and that count as a share of the table total.
 */
$h = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$n = function ($value) {
    return number_format((int) $value);
};
$palette = ['#2563eb', '#16a34a', '#f59e0b', '#e11d48', '#7c3aed', '#0d9488', '#ea580c', '#0284c7', '#db2777', '#65a30d'];
$statusColors = [
    'Following' => '#16a34a',
    'Internship' => '#f59e0b',
    'Dropout' => '#e11d48',
    'Completed' => '#0d9488',
    'Long Absent' => '#64748b',
];
$statusNotes = [
    'Following' => 'In the total',
    'Internship' => 'In the total',
    'Dropout' => 'Not in the total',
    'Completed' => 'Not in the total',
    'Long Absent' => 'Not in the total',
];
$rankRows = function ($map) {
    $rows = [];
    foreach ($map ?? [] as $label => $count) {
        $label = trim((string) $label);
        $rows[] = ['label' => $label !== '' ? $label : 'Not recorded', 'count' => (int) $count];
    }
    usort($rows, function ($a, $b) {
        if ($a['count'] === $b['count']) {
            return strcmp($a['label'], $b['label']);
        }
        return $b['count'] <=> $a['count'];
    });
    return $rows;
};
$renderModeTable = function (array $rows, $firstCol) use ($h, $n) {
    if ($rows === []) {
        echo '<p class="dh-empty">No records.</p>';
        return;
    }
    $full = 0;
    $part = 0;
    $total = 0;
    foreach ($rows as $row) {
        $full += (int) $row['full_time'];
        $part += (int) $row['part_time'];
        $total += (int) $row['total'];
    }
    echo '<div class="table-responsive"><table class="dh-table">';
    echo '<thead><tr><th>' . $h($firstCol) . '</th><th class="num">Full time</th><th class="num">Part time</th><th class="num">Total</th><th class="num">Share</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $share = $total > 0 ? number_format(((int) $row['total']) / $total * 100, 1) . '%' : '0%';
        echo '<tr><td>' . $h($row['label']) . '</td><td class="num">' . $n($row['full_time']) . '</td><td class="num">' . $n($row['part_time']) . '</td><td class="num">' . $n($row['total']) . '</td><td class="num">' . $h($share) . '</td></tr>';
    }
    $footShare = $total > 0 ? '100%' : '0%';
    echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . $n($full) . '</td><td class="num">' . $n($part) . '</td><td class="num">' . $n($total) . '</td><td class="num">' . $footShare . '</td></tr></tfoot>';
    echo '</table></div>';
};
$renderCountTable = function (array $rows, $firstCol) use ($h, $n) {
    $total = 0;
    foreach ($rows as $row) {
        $total += (int) $row['count'];
    }
    if ($rows === []) {
        echo '<p class="dh-empty">No records.</p>';
        return;
    }
    echo '<div class="table-responsive"><table class="dh-table">';
    echo '<thead><tr><th>' . $h($firstCol) . '</th><th class="num">Students</th><th class="num">Share</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $share = $total > 0 ? number_format(((int) $row['count']) / $total * 100, 1) . '%' : '0%';
        echo '<tr><td>' . $h($row['label']) . '</td><td class="num">' . $n($row['count']) . '</td><td class="num">' . $h($share) . '</td></tr>';
    }
    $footShare = $total > 0 ? '100%' : '0%';
    echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . $n($total) . '</td><td class="num">' . $footShare . '</td></tr></tfoot>';
    echo '</table></div>';
};

// The institute runs on Sri Lanka time; do not depend on the server's default timezone.
$now = new DateTime('now', new DateTimeZone('Asia/Colombo'));
$hour = (int) $now->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = trim((string) ($user_name ?? 'User'));
$firstName = $firstName !== '' ? $firstName : 'User';

$canViewStudents = !empty($canViewStudents);
$canViewStaff = !empty($canViewStaff);
$canViewCourses = !empty($canViewCourses);
$canViewDepartments = !empty($canViewDepartments);

$departmentRows = [];
foreach ($departmentStats ?? [] as $dept) {
    $name = trim((string) ($dept['name'] ?? $dept['department_name'] ?? ''));
    $departmentRows[] = ['label' => $name !== '' ? $name : 'Not recorded', 'count' => (int) ($dept['count'] ?? 0)];
}
usort($departmentRows, function ($a, $b) {
    if ($a['count'] === $b['count']) {
        return strcmp($a['label'], $b['label']);
    }
    return $b['count'] <=> $a['count'];
});
$hasCourseTable = false;
foreach ($courseEnrollmentByDepartment ?? [] as $d) {
    if (!empty($d['nvq_levels'])) {
        $hasCourseTable = true;
        break;
    }
}

$navItems = [];
if ($canViewStudents) {
    $navItems[] = ['sec-students', 'fa-user-graduate', 'Students'];
}
$navItems[] = ['sec-hostel', 'fa-bed', 'Hostel'];
if ($canViewStaff) {
    $navItems[] = ['sec-staff', 'fa-chalkboard-user', 'Staff'];
}
$navItems[] = ['sec-analytics', 'fa-table', 'Breakdown'];
?>
<style>
    .dash-page {
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e5eaf2;
        --bg-soft: #f6f8fc;
        --blue: #2563eb;   --blue-soft: #dbeafe;
        --green: #16a34a;  --green-soft: #dcfce7;
        --amber: #d97706;  --amber-soft: #fef3c7;
        --teal: #0d9488;   --teal-soft: #ccfbf1;
        --violet: #7c3aed; --violet-soft: #ede9fe;
        --rose: #e11d48;   --rose-soft: #ffe4e6;
        --pink: #db2777;   --pink-soft: #fce7f3;
        --cyan: #0891b2;   --cyan-soft: #cffafe;
        --indigo: #4f46e5; --indigo-soft: #e0e7ff;
        --slate: #475569;  --slate-soft: #e2e8f0;
        color: var(--ink);
        max-width: 1500px;
        margin: 0 auto;
    }
    .dash-page * { box-sizing: border-box; }
    .dash-page .tone-blue   { --tone: var(--blue);   --tone-soft: var(--blue-soft); }
    .dash-page .tone-green  { --tone: var(--green);  --tone-soft: var(--green-soft); }
    .dash-page .tone-amber  { --tone: var(--amber);  --tone-soft: var(--amber-soft); }
    .dash-page .tone-teal   { --tone: var(--teal);   --tone-soft: var(--teal-soft); }
    .dash-page .tone-violet { --tone: var(--violet); --tone-soft: var(--violet-soft); }
    .dash-page .tone-rose   { --tone: var(--rose);   --tone-soft: var(--rose-soft); }
    .dash-page .tone-pink   { --tone: var(--pink);   --tone-soft: var(--pink-soft); }
    .dash-page .tone-cyan   { --tone: var(--cyan);   --tone-soft: var(--cyan-soft); }
    .dash-page .tone-indigo { --tone: var(--indigo); --tone-soft: var(--indigo-soft); }

    /* ---------- Hero (SLGTI navy) ---------- */
    .dh-hero {
        position: relative;
        overflow: hidden;
        color: #fff;
        border-radius: 14px;
        padding: 1.35rem 1.5rem;
        margin-bottom: 1rem;
        background: linear-gradient(135deg, #001f3f 0%, #003366 100%);
        box-shadow: 0 8px 22px rgba(0, 31, 63, 0.18);
    }
    .dh-hero-top { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; }
    .dh-hero h1 { font-size: 1.45rem; font-weight: 750; margin: 0 0 0.3rem; line-height: 1.25; letter-spacing: -0.02em; }
    .dh-hero p { margin: 0; color: rgba(255, 255, 255, 0.78); font-size: 0.92rem; }
    .dh-chips { display: flex; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.8rem; }
    .dh-chip {
        display: inline-flex; align-items: center; gap: 0.4rem;
        background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 999px; padding: 0.28rem 0.75rem; font-size: 0.78rem; font-weight: 600;
    }
    .dh-actions { position: relative; z-index: 1; display: flex; gap: 0.45rem; flex-wrap: wrap; margin-top: 1rem; }
    .dh-action {
        display: inline-flex; align-items: center; gap: 0.45rem;
        background: #fff; color: #001f3f; text-decoration: none;
        border-radius: 8px; padding: 0.5rem 0.95rem; font-size: 0.84rem; font-weight: 700;
        min-height: 40px;
        transition: filter .15s ease;
    }
    .dh-action i { color: #003366; }
    .dh-action:hover { color: #001f3f; filter: brightness(0.97); }
    .dh-action.alt { background: rgba(255, 255, 255, 0.12); color: #fff; border: 1px solid rgba(255, 255, 255, 0.25); }
    .dh-action.alt i { color: #fff; }
    .dh-action.alt:hover { background: rgba(255, 255, 255, 0.2); color: #fff; }

    /* Following: two mode cards only */
    .dh-follow-block {
        margin-bottom: 0.85rem;
        padding: 1rem 1.05rem 1.05rem;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        background: linear-gradient(180deg, #ecfdf3, #fff 70%);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .dh-follow-head {
        display: flex; align-items: baseline; justify-content: space-between;
        gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.75rem;
    }
    .dh-follow-head h2 {
        margin: 0; font-size: 0.95rem; font-weight: 800; color: #15803d;
        letter-spacing: 0.02em; text-transform: uppercase;
    }
    .dh-follow-head span { color: var(--muted); font-size: 0.82rem; }
    .dh-follow-head strong { color: #001f3f; font-weight: 750; }
    .dh-mode-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 0.7rem; }
    .dh-mode-card {
        display: block; padding: 0.95rem 1rem; border-radius: 10px;
        border: 1px solid var(--line); background: #fff; text-decoration: none; color: inherit;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    a.dh-mode-card:hover { border-color: #93b4e0; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08); color: inherit; }
    .dh-mode-card small {
        display: block; color: var(--muted); font-size: 0.78rem; font-weight: 750;
        letter-spacing: 0.04em; text-transform: uppercase;
    }
    .dh-mode-card b {
        display: block; margin-top: 0.35rem; font-size: 2rem; font-weight: 800;
        line-height: 1.1; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; color: #001f3f;
    }
    .dh-status-row {
        display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.85rem;
    }
    .dh-status-pill {
        display: inline-flex; align-items: center; gap: 0.45rem;
        padding: 0.45rem 0.8rem; border-radius: 999px; border: 1px solid var(--line);
        background: #fff; text-decoration: none; color: var(--ink); font-size: 0.82rem; font-weight: 650;
    }
    a.dh-status-pill:hover { border-color: #93b4e0; background: #f5f8fd; color: inherit; }
    .dh-status-pill.is-intern { border-color: #fed7aa; background: #fff7ed; }
    .dh-status-pill.is-done { border-color: #99f6e4; background: #f0fdfa; }
    .dh-status-pill strong { font-variant-numeric: tabular-nums; color: #001f3f; }

    .dash-alert { margin-bottom: 1rem; border-radius: 12px; }

    /* ---------- KPI cards ---------- */
    .dh-kpi-stack { display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.1rem; }
    .dh-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 0; }
    .dh-kpis.cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dh-kpis.cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dh-kpi {
        position: relative; display: flex; align-items: center; gap: 0.9rem;
        background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 1rem 1.05rem;
        text-decoration: none; color: inherit; overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .dh-kpi::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--tone); }
    a.dh-kpi:hover { color: inherit; transform: translateY(-3px); box-shadow: 0 10px 22px rgba(15, 23, 42, 0.1); border-color: var(--tone); }
    .dh-kpi-icon {
        flex: none; width: 3rem; height: 3rem; border-radius: 14px;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--tone-soft); color: var(--tone); font-size: 1.25rem;
    }
    .dh-kpi-body { min-width: 0; }
    .dh-kpi-label { display: block; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted); }
    .dh-kpi strong { display: block; font-size: 1.85rem; line-height: 1.15; font-weight: 800; color: var(--ink); font-variant-numeric: tabular-nums; }
    .dh-kpi em { display: block; font-style: normal; font-size: 0.76rem; color: var(--muted); margin-top: 0.1rem; }

    /* ---------- Section nav ---------- */
    .dh-nav {
        position: sticky; top: 0.5rem; z-index: 20;
        display: flex; gap: 0.4rem; flex-wrap: wrap; align-items: center;
        background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(8px);
        border: 1px solid var(--line); border-radius: 14px; padding: 0.4rem;
        margin-bottom: 1.25rem; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .dh-nav a {
        display: inline-flex; align-items: center; gap: 0.45rem;
        padding: 0.5rem 0.95rem; border-radius: 10px; text-decoration: none;
        font-size: 0.85rem; font-weight: 700; color: var(--slate);
        transition: background .15s ease, color .15s ease;
    }
    .dh-nav a:hover { background: var(--bg-soft); color: var(--ink); }
    .dh-nav a.active { background: #001f3f; color: #fff; }

    /* ---------- Sections & cards ---------- */
    .dh-section { margin-bottom: 1.75rem; scroll-margin-top: 4.5rem; }
    .dh-sec-head { display: flex; align-items: center; gap: 0.8rem; margin-bottom: 0.85rem; flex-wrap: wrap; }
    .dh-sec-icon {
        width: 2.6rem; height: 2.6rem; border-radius: 12px; flex: none;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--tone-soft); color: var(--tone); font-size: 1.1rem;
    }
    .dh-sec-head h2 { font-size: 1.2rem; font-weight: 800; margin: 0; }
    .dh-sec-head p { margin: 0; font-size: 0.82rem; color: var(--muted); }
    .dh-sec-head .dh-link { margin-left: auto; font-size: 0.82rem; font-weight: 700; text-decoration: none; color: var(--tone); white-space: nowrap; }
    .dh-sec-head .dh-link:hover { text-decoration: underline; }

    .dh-card { background: #fff; border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05); overflow: hidden; min-width: 0; }
    .dh-card-head { padding: 0.9rem 1.1rem 0.5rem; display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; }
    .dh-card-head h3 { margin: 0; font-size: 0.98rem; font-weight: 800; }
    .dh-card-head span { font-size: 0.78rem; color: var(--muted); }
    .dh-card-body { padding: 0.25rem 1.1rem 1.1rem; }
    .dh-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1rem; }
    .dh-grid-2.wide-left { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); }
    .dh-grid-2.wide-right { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); }
    .dh-grid-2 > .dh-card, .dh-grid-2 + .dh-card { margin-bottom: 0; }
    .dh-chart { position: relative; height: 260px; }
    .dh-empty { margin: 0; padding: 1.6rem 1rem; text-align: center; color: var(--muted); font-size: 0.9rem; }
    .dh-empty i { display: block; font-size: 1.6rem; margin-bottom: 0.4rem; color: #cbd5e1; }

    /* Legend lists next to donuts */
    .dh-legend { list-style: none; margin: 0; padding: 0; display: grid; gap: 0.4rem; }
    .dh-legend li { display: flex; align-items: center; gap: 0.6rem; padding: 0.45rem 0.65rem; border-radius: 10px; background: var(--bg-soft); font-size: 0.85rem; }
    .dh-legend .dot { width: 0.7rem; height: 0.7rem; border-radius: 50%; flex: none; }
    .dh-legend .name { font-weight: 700; }
    .dh-legend .note { color: var(--muted); font-size: 0.74rem; }
    .dh-legend .val { margin-left: auto; font-weight: 800; font-variant-numeric: tabular-nums; }
    .dh-donut-wrap { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); gap: 1rem; align-items: center; }

    /* ---------- Tables ---------- */
    .dh-table { width: 100%; margin: 0; font-size: 0.875rem; border-collapse: separate; border-spacing: 0; }
    .dh-table th {
        background: var(--bg-soft); color: #475569; font-size: 0.72rem; font-weight: 800;
        letter-spacing: 0.04em; text-transform: uppercase; white-space: nowrap;
        padding: 0.7rem 0.85rem; border-bottom: 1px solid var(--line);
    }
    .dh-table td { padding: 0.65rem 0.85rem; border-bottom: 1px solid #eef2f7; vertical-align: middle; }
    .dh-table tbody tr:last-child td { border-bottom: 0; }
    .dh-table tbody tr:hover > td { background: #f8fafc; }
    .dh-table .num { text-align: right; font-variant-numeric: tabular-nums; }
    .dh-table tfoot td { background: var(--bg-soft); font-weight: 800; border-top: 1px solid var(--line); }
    .dh-table .th-dot { display: inline-block; width: 0.55rem; height: 0.55rem; border-radius: 50%; margin-right: 0.3rem; vertical-align: 0.05rem; }
    .dh-muted { color: #a8b3c4; }
    .dh-pill {
        display: inline-block; min-width: 2.4rem; text-align: center; padding: 0.1rem 0.55rem;
        border-radius: 999px; font-size: 0.82rem; font-weight: 800; background: var(--tone-soft); color: var(--tone);
    }
    .dh-sub { display: block; font-size: 0.72rem; color: var(--muted); margin-top: 0.1rem; }

    /* Year table */
    .dh-year-row.is-clickable { cursor: pointer; }
    .dh-year-row.is-clickable:hover > td { background: #f3f7ff; }
    .dh-toggle { border: 0; background: none; padding: 0; font-weight: 800; color: var(--ink); display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.95rem; }
    .dh-toggle::before {
        content: "\f054"; font-family: "Font Awesome 6 Free"; font-weight: 900; font-size: 0.7rem;
        display: inline-flex; align-items: center; justify-content: center; width: 1.5rem; height: 1.5rem;
        border-radius: 8px; background: var(--blue-soft); color: var(--blue); transition: transform .15s ease;
    }
    .dh-toggle[aria-expanded="true"]::before { transform: rotate(90deg); background: var(--blue); color: #fff; }
    .dh-toggle:disabled { color: var(--muted); font-weight: 600; }
    .dh-toggle:disabled::before { background: var(--slate-soft); color: #94a3b8; }
    .dh-bar { height: 8px; background: var(--slate-soft); border-radius: 4px; overflow: hidden; min-width: 90px; }
    .dh-bar > span { display: block; height: 100%; border-radius: 4px; background: linear-gradient(90deg, #001f3f, #003d7a); }
    .dh-detail { background: var(--bg-soft); padding: 0.85rem 1rem 1rem 2.4rem; }
    .dh-detail .dh-table-wrap { background: #fff; border: 1px solid var(--line); border-radius: 12px; overflow: hidden; }
    .dh-dept td { background: #eef3ff !important; color: #1e3a8a; font-weight: 800; }
    .dh-course td:first-child { padding-left: 1.6rem; }

    /* ---------- Hostel ---------- */
    .dh-hostel-layout { display: grid; grid-template-columns: 17rem minmax(0, 1fr); gap: 1rem; align-items: start; }
    .dh-ring-card { padding: 1.2rem 1rem; text-align: center; }
    .dh-ring {
        --p: 0; --c: #16a34a;
        width: 9.5rem; height: 9.5rem; border-radius: 50%; margin: 0 auto 1rem;
        background: conic-gradient(var(--c) calc(var(--p) * 1%), var(--slate-soft) 0);
        display: grid; place-items: center;
    }
    .dh-ring::before { content: ""; grid-area: 1 / 1; width: 7.2rem; height: 7.2rem; border-radius: 50%; background: #fff; }
    .dh-ring div { grid-area: 1 / 1; text-align: center; line-height: 1.1; }
    .dh-ring strong { display: block; font-size: 1.9rem; font-weight: 800; }
    .dh-ring span { font-size: 0.7rem; letter-spacing: 0.05em; text-transform: uppercase; color: var(--muted); font-weight: 800; }
    .dh-mini-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; }
    .dh-mini { background: var(--bg-soft); border-radius: 12px; padding: 0.55rem 0.3rem; }
    .dh-mini span { display: block; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: var(--muted); }
    .dh-mini strong { display: block; font-size: 1.15rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .dh-mini.good strong { color: var(--green); }
    .dh-hostel-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(15.5rem, 1fr)); gap: 0.9rem; }
    .dh-hostel { display: flex; flex-direction: column; gap: 0.75rem; padding: 1.05rem; border-top: 4px solid var(--tone); }
    .dh-hostel-top { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .dh-hostel h4 { margin: 0; font-size: 1.05rem; font-weight: 800; }
    .dh-tag { font-size: 0.7rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; padding: 0.2rem 0.6rem; border-radius: 999px; background: var(--tone-soft); color: var(--tone); }
    .dh-free { display: flex; align-items: baseline; gap: 0.4rem; }
    .dh-free strong { font-size: 2rem; font-weight: 800; line-height: 1; color: var(--free, var(--green)); font-variant-numeric: tabular-nums; }
    .dh-free span { font-size: 0.8rem; color: var(--muted); font-weight: 600; }
    .dh-occ { height: 10px; border-radius: 6px; background: var(--slate-soft); overflow: hidden; }
    .dh-occ > span { display: block; height: 100%; border-radius: 6px; background: var(--c, var(--green)); }
    .dh-occ-meta { display: flex; justify-content: space-between; font-size: 0.76rem; color: var(--muted); font-weight: 600; margin-top: -0.35rem; }
    .dh-hostel-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; text-align: center; }
    .dh-hostel-stats div { background: var(--bg-soft); border-radius: 10px; padding: 0.4rem 0.2rem; }
    .dh-hostel-stats span { display: block; font-size: 0.64rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: var(--muted); }
    .dh-hostel-stats strong { font-size: 0.98rem; font-variant-numeric: tabular-nums; }
    .dh-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem;
        min-height: 40px; border-radius: 10px; border: 1.5px solid var(--tone); background: #fff; color: var(--tone);
        font-weight: 700; font-size: 0.85rem; padding: 0.4rem 0.9rem; cursor: pointer; text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }
    .dh-btn:hover { background: var(--tone); color: #fff; }
    .dh-room-filter .btn { font-weight: 700; }

    /* ---------- Staff ---------- */
    .dh-tabs { display: flex; gap: 0.3rem; padding: 0.6rem 1.1rem 0; border-bottom: 1px solid var(--line); }
    .dh-tabs button {
        border: 0; background: none; padding: 0.5rem 0.9rem; font-size: 0.85rem; font-weight: 700; color: var(--muted);
        border-bottom: 3px solid transparent; margin-bottom: -1px; border-radius: 8px 8px 0 0;
    }
    .dh-tabs button:hover { color: var(--ink); background: var(--bg-soft); }
    .dh-tabs button.active { color: #001f3f; border-bottom-color: #001f3f; }

    /* ---------- Collapsible blocks ---------- */
    .dh-details > summary {
        list-style: none; cursor: pointer; padding: 0.85rem 1.1rem; font-weight: 800; font-size: 0.95rem;
        display: flex; align-items: center; gap: 0.6rem; color: var(--ink);
    }
    .dh-details > summary::-webkit-details-marker { display: none; }
    .dh-details > summary::after { content: "\f078"; font-family: "Font Awesome 6 Free"; font-weight: 900; font-size: 0.7rem; margin-left: auto; color: var(--muted); transition: transform .15s ease; }
    .dh-details[open] > summary::after { transform: rotate(180deg); }
    .dh-details > summary small { font-weight: 500; color: var(--muted); }

    /* ---------- Responsive ---------- */
    @media (max-width: 1100px) {
        .dh-kpis, .dh-kpis.cols-3, .dh-kpis.cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dh-mode-pair { grid-template-columns: 1fr; }
        .dh-grid-2, .dh-grid-2.wide-left, .dh-grid-2.wide-right { grid-template-columns: 1fr; }
        .dh-hostel-layout { grid-template-columns: 1fr; }
        .dh-ring-card { display: grid; grid-template-columns: auto 1fr; gap: 1rem; align-items: center; text-align: left; }
        .dh-ring { margin: 0; }
    }
    @media (max-width: 767.98px) {
        .dh-hero { padding: 1.1rem 1rem; border-radius: 12px; }
        .dh-hero h1 { font-size: 1.25rem; }
        .dh-actions { display: grid; grid-template-columns: 1fr 1fr; }
        .dh-action { justify-content: center; }
        .dh-mode-pair { grid-template-columns: 1fr; }
        .dh-kpis, .dh-kpis.cols-3, .dh-kpis.cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.6rem; }
        .dh-kpi { flex-direction: column; align-items: flex-start; gap: 0.5rem; padding: 0.85rem; }
        .dh-kpi strong { font-size: 1.5rem; }
        .dh-nav { flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
        .dh-nav::-webkit-scrollbar { display: none; }
        .dh-nav a { white-space: nowrap; }
        .dh-donut-wrap { grid-template-columns: 1fr; }
        .dh-ring-card { grid-template-columns: 1fr; text-align: center; }
        .dh-ring { margin: 0 auto 0.5rem; }
        .dh-detail { padding-left: 0.75rem; padding-right: 0.75rem; }
        .dh-sec-head .dh-link { margin-left: 0; width: 100%; }
        .dh-chart { height: 230px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .dash-page * { transition: none !important; }
    }
</style>

<div class="dash-page">
    <?php if (!empty($error)): ?>
        <div class="alert alert-warning dash-alert" role="alert"><i class="fas fa-triangle-exclamation me-2"></i><?php echo $h($error); ?></div>
    <?php endif; ?>
    <?php foreach (($overviewErrors ?? []) as $msg): ?>
        <div class="alert alert-warning dash-alert py-2" role="alert"><i class="fas fa-triangle-exclamation me-2"></i><?php echo $h($msg); ?></div>
    <?php endforeach; ?>

    <?php /* ================= Hero ================= */ ?>
    <header class="dh-hero">
        <div class="dh-hero-top">
            <div>
                <h1><?php echo $h($greeting); ?>, <?php echo $h($firstName); ?></h1>
                <p>Institute overview · Following, Internship and Completed</p>
                <div class="dh-chips">
                    <span class="dh-chip"><i class="far fa-calendar"></i> <?php echo $h($now->format('l, d F Y')); ?></span>
                    <span class="dh-chip"><i class="fas fa-layer-group"></i> All academic years</span>
                </div>
            </div>
        </div>
        <nav class="dh-actions" aria-label="Quick actions">
            <?php if ($canViewStudents): ?>
                <a class="dh-action" href="<?php echo APP_URL; ?>/students"><i class="fas fa-user-graduate"></i> Students</a>
                <a class="dh-action alt" href="<?php echo APP_URL; ?>/students/long-absent"><i class="fas fa-user-clock"></i> Long absent</a>
            <?php endif; ?>
            <?php if ($canViewStaff): ?>
                <a class="dh-action" href="<?php echo APP_URL; ?>/staff"><i class="fas fa-chalkboard-user"></i> Staff</a>
            <?php endif; ?>
            <?php if ($canViewCourses): ?>
                <a class="dh-action alt" href="<?php echo APP_URL; ?>/courses"><i class="fas fa-book-open"></i> Courses</a>
            <?php endif; ?>
            <?php if ($canViewDepartments): ?>
                <a class="dh-action alt" href="<?php echo APP_URL; ?>/departments"><i class="fas fa-building"></i> Departments</a>
            <?php endif; ?>
            <a class="dh-action alt" href="<?php echo APP_URL; ?>/hostel-report"><i class="fas fa-bed"></i> Hostel report</a>
        </nav>
    </header>

    <?php /* ================= Following: Full time + Part time ================= */ ?>
    <?php
    $stuLink = function (array $extra) {
        return APP_URL . '/students?' . http_build_query(array_merge(['status' => 'Active'], $extra));
    };
    $followMode = $studyModeTotals['Following'] ?? ['full_time' => 0, 'part_time' => 0, 'total' => 0];
    $internTotal = (int) (($studyModeTotals['Internship']['total'] ?? null) ?? ($enrollStatusCounts['Internship'] ?? 0));
    $doneTotal = (int) (($studyModeTotals['Completed']['total'] ?? null) ?? ($enrollStatusCounts['Completed'] ?? 0));
    ?>
    <section class="dh-follow-block" aria-label="Following students">
        <div class="dh-follow-head">
            <h2>Following</h2>
            <span>Total <strong><?php echo $n($followMode['total'] ?? 0); ?></strong> · in class now</span>
        </div>
        <div class="dh-mode-pair">
            <?php if ($canViewStudents): ?>
                <a class="dh-mode-card" href="<?php echo $h($stuLink(['enroll_status' => 'Following', 'course_mode' => 'Full'])); ?>">
                    <small>Full time</small>
                    <b><?php echo $n($followMode['full_time'] ?? 0); ?></b>
                </a>
                <a class="dh-mode-card" href="<?php echo $h($stuLink(['enroll_status' => 'Following', 'course_mode' => 'Part'])); ?>">
                    <small>Part time</small>
                    <b><?php echo $n($followMode['part_time'] ?? 0); ?></b>
                </a>
            <?php else: ?>
                <div class="dh-mode-card">
                    <small>Full time</small>
                    <b><?php echo $n($followMode['full_time'] ?? 0); ?></b>
                </div>
                <div class="dh-mode-card">
                    <small>Part time</small>
                    <b><?php echo $n($followMode['part_time'] ?? 0); ?></b>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="dh-status-row" aria-label="Other student counts">
        <?php if ($canViewStudents): ?>
            <a class="dh-status-pill is-intern" href="<?php echo $h($stuLink(['enroll_status' => 'Internship'])); ?>">
                Internship <strong><?php echo $n($internTotal); ?></strong>
            </a>
        <?php else: ?>
            <span class="dh-status-pill is-intern">Internship <strong><?php echo $n($internTotal); ?></strong></span>
        <?php endif; ?>
        <span class="dh-status-pill is-done">Completed <strong><?php echo $n($doneTotal); ?></strong></span>
        <span class="dh-status-pill">Current students <strong><?php echo $n($totalStudents ?? 0); ?></strong></span>
    </div>

    <div class="dh-kpi-stack">
        <?php
        $renderKpis = function (array $kpis, string $cols) use ($h, $n) {
            echo '<section class="dh-kpis ' . $h($cols) . '" aria-label="Key figures">';
            foreach ($kpis as $k) {
                [$tone, $icon, $label, $value, $note, $href] = $k;
                $tag = $href !== '' ? 'a' : 'div';
                $hrefAttr = $href !== '' ? ' href="' . $h($href) . '"' : '';
                echo '<' . $tag . ' class="dh-kpi ' . $h($tone) . '"' . $hrefAttr . '>';
                echo '<span class="dh-kpi-icon" aria-hidden="true"><i class="fas ' . $h($icon) . '"></i></span>';
                echo '<span class="dh-kpi-body"><span class="dh-kpi-label">' . $h($label) . '</span>';
                echo '<strong>' . $n($value) . '</strong><em>' . $h($note) . '</em></span>';
                echo '</' . $tag . '>';
            }
            echo '</section>';
        };
        $renderKpis([
            ['tone-blue', 'fa-user-graduate', 'Current students', $totalStudents ?? 0, 'Following + Internship', $canViewStudents ? APP_URL . '/students' : ''],
            ['tone-indigo', 'fa-chalkboard-user', 'Staff', $totalStaff ?? 0, 'Registered staff', $canViewStaff ? APP_URL . '/staff' : ''],
            ['tone-cyan', 'fa-book-open', 'Courses', $totalCourses ?? 0, 'Available courses', $canViewCourses ? APP_URL . '/courses' : ''],
        ], 'cols-3');
        ?>
    </div>

    <?php /* ================= Section navigation ================= */ ?>
    <nav class="dh-nav" id="dhNav" aria-label="Jump to section">
        <?php foreach ($navItems as $i => $item): ?>
            <a href="#<?php echo $item[0]; ?>" class="<?php echo $i === 0 ? 'active' : ''; ?>"><i class="fas <?php echo $item[1]; ?>"></i> <?php echo $h($item[2]); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($canViewStudents): ?>
        <?php require BASE_PATH . '/views/dashboard/partials/students.php'; ?>
    <?php endif; ?>

    <?php require BASE_PATH . '/views/dashboard/partials/hostel.php'; ?>

    <?php if ($canViewStaff && !empty($staffBreakdown)): ?>
        <?php require BASE_PATH . '/views/dashboard/partials/staff.php'; ?>
    <?php endif; ?>

    <?php /* ================= Breakdown tables ================= */ ?>
    <section class="dh-section tone-blue" id="sec-analytics">
        <div class="dh-sec-head">
            <span class="dh-sec-icon"><i class="fas fa-table"></i></span>
            <div>
                <h2>Student breakdown</h2>
                <p>Following students, across all academic years. Full time and part time are separate. Total is each student once. Share uses that total.</p>
            </div>
        </div>

        <div class="dh-grid-2">
            <div class="dh-card">
                <div class="dh-card-head"><h3>By gender</h3><span>Full time and part time separate</span></div>
                <?php $renderModeTable($modeBreakdown['gender'] ?? [], 'Gender'); ?>
            </div>
            <div class="dh-card">
                <div class="dh-card-head"><h3>By department</h3><span>Full time and part time separate</span></div>
                <?php $renderModeTable($modeBreakdown['department'] ?? [], 'Department'); ?>
            </div>
        </div>

        <div class="dh-grid-2">
            <div class="dh-card">
                <div class="dh-card-head"><h3>By religion</h3><span>Full time and part time separate</span></div>
                <?php $renderModeTable($modeBreakdown['religion'] ?? [], 'Religion'); ?>
            </div>
            <div class="dh-card">
                <div class="dh-card-head"><h3>By province</h3><span>Full time and part time separate</span></div>
                <?php $renderModeTable($modeBreakdown['province'] ?? [], 'Province'); ?>
            </div>
        </div>

        <div class="dh-card" style="margin-bottom:1rem">
            <div class="dh-card-head"><h3>Top 10 districts</h3><span>Full time and part time separate · largest total first</span></div>
            <?php $renderModeTable($modeBreakdown['district'] ?? [], 'District'); ?>
        </div>

        <div class="dh-card">
            <?php if (!$hasCourseTable): ?>
                <div class="dh-card-head"><h3>Course enrolment by department</h3></div>
                <p class="dh-empty"><i class="fas fa-book-open"></i>No course enrolment found.</p>
            <?php else: ?>
                <div class="dh-card-head"><h3>Course enrolment by department</h3><span>Following students · full time and part time in separate columns</span></div>
                    <div class="table-responsive">
                        <table class="dh-table">
                            <thead>
                                <tr>
                                    <th>Course</th><th>NVQ</th>
                                    <th class="num">Full time</th><th class="num">Part time</th><th class="num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courseEnrollmentByDepartment as $dept): ?>
                                    <?php
                                    if (empty($dept['nvq_levels'])) { continue; }
                                    $courseLines = [];
                                    $deptFull = 0;
                                    $deptPart = 0;
                                    foreach ($dept['nvq_levels'] as $nvqLevel => $courses) {
                                        foreach ($courses as $course) {
                                            $lineKey = (string) ($course['course_id'] ?? '') . '|' . (string) $nvqLevel . '|' . (string) ($course['course_name'] ?? '');
                                            if (!isset($courseLines[$lineKey])) {
                                                $courseLines[$lineKey] = [
                                                    'name' => (string) ($course['course_name'] ?? ''),
                                                    'nvq' => (string) $nvqLevel,
                                                    'full' => 0,
                                                    'part' => 0,
                                                ];
                                            }
                                            $count = (int) ($course['total_count'] ?? 0);
                                            if (($course['course_mode'] ?? '') === 'Part') {
                                                $courseLines[$lineKey]['part'] += $count;
                                                $deptPart += $count;
                                            } else {
                                                $courseLines[$lineKey]['full'] += $count;
                                                $deptFull += $count;
                                            }
                                        }
                                    }
                                    ?>
                                    <tr class="dh-dept">
                                        <td colspan="2"><?php echo $h($dept['department_name'] ?? ''); ?></td>
                                        <td class="num"><?php echo $n($deptFull); ?></td>
                                        <td class="num"><?php echo $n($deptPart); ?></td>
                                        <td class="num"><?php echo $n($deptFull + $deptPart); ?></td>
                                    </tr>
                                    <?php foreach ($courseLines as $course): ?>
                                        <tr class="dh-course">
                                            <td><?php echo $h($course['name']); ?></td>
                                            <td><?php echo $h($course['nvq']); ?></td>
                                            <td class="num"><?php echo $n($course['full']); ?></td>
                                            <td class="num"><?php echo $n($course['part']); ?></td>
                                            <td class="num"><strong><?php echo $n($course['full'] + $course['part']); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ---- Section nav: highlight the section being read ---- */
    var links = [].slice.call(document.querySelectorAll('#dhNav a'));
    var targets = links.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
    function spy() {
        var current = 0;
        targets.forEach(function (t, i) {
            if (t && t.getBoundingClientRect().top <= 140) { current = i; }
        });
        links.forEach(function (a, i) { a.classList.toggle('active', i === current); });
    }
    links.forEach(function (a) {
        a.addEventListener('click', function (e) {
            var t = document.getElementById(a.getAttribute('href').slice(1));
            if (t) {
                e.preventDefault();
                t.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
            }
        });
    });
    // The scrolling element is whichever ancestor scrolls in this layout, so listen on capture.
    window.addEventListener('scroll', spy, true);
    spy();
});
</script>
