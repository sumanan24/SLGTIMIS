<?php
/**
 * Director dashboard — SLGTI navy theme.
 * First view: Institute + Industrial = full-time total, then + Part time = full count.
 */
$h = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$n = function ($value) {
    return number_format((int) $value);
};
$now = new DateTime('now', new DateTimeZone('Asia/Colombo'));
$modes = $studyModeTotals ?? [];
$following = $modes['Following'] ?? ['full_time' => 0, 'part_time' => 0, 'total' => 0];
$internship = $modes['Internship'] ?? ['full_time' => 0, 'part_time' => 0, 'total' => 0];
$partTimeStudents = (int) ($modes['part_time'] ?? ($following['part_time'] ?? 0));
$fullTimeTotal = (int) ($modes['full_time'] ?? 0);
$fullCount = $fullTimeTotal + $partTimeStudents;
$departments = $directorDepartments ?? [];
$hostels = $hostelOverview['hostels'] ?? [];
$hostelTotals = $hostelOverview['totals'] ?? [];
$staffTypes = $staffBreakdown['types'] ?? [];
$staffTotals = $staffBreakdown['totals'] ?? [];
$staffAll = (int) ($staffTotals['all'] ?? 0);
$stuUrl = function (array $extra) {
    return APP_URL . '/students?' . http_build_query(array_merge(['status' => 'Active'], $extra));
};
$linked = function ($count, array $extra) use ($n, $h, $stuUrl) {
    $count = (int) $count;
    $text = $n($count);
    if ($count < 1) {
        return '<span class="dd-zero">–</span>';
    }
    return '<a class="dd-link-num" href="' . $h($stuUrl($extra)) . '">' . $text . '</a>';
};
$quiet = function ($count, array $extra) use ($n, $h, $stuUrl) {
    $count = (int) $count;
    if ($count < 1) {
        return '<span class="dd-zero">–</span>';
    }
    return '<a class="dd-quiet" href="' . $h($stuUrl($extra)) . '">' . $n($count) . '</a>';
};
$figure = function ($count) use ($n) {
    $count = (int) $count;
    if ($count < 1) {
        return '<span class="dd-zero">–</span>';
    }
    return '<span class="dd-fig">' . $n($count) . '</span>';
};
$yearRows = [];
foreach ($yearWiseStudents ?? [] as $yr) {
    $active = (int) ($yr['following'] ?? 0) + (int) ($yr['internship'] ?? 0) + (int) ($yr['completed'] ?? 0);
    if ($active > 0) {
        $yearRows[] = $yr;
    }
}
$chartYears = [];
foreach (array_reverse($yearRows) as $yr) {
    $chartYears[] = [
        'label' => (string) ($yr['academic_year'] ?? ''),
        'full' => (int) ($yr['following_full'] ?? 0) + (int) ($yr['internship_full'] ?? 0),
        'part' => (int) ($yr['following_part'] ?? 0) + (int) ($yr['internship_part'] ?? 0),
        'completed' => (int) ($yr['completed'] ?? 0),
    ];
}
$chartCourses = [];
foreach ($yearRows as $yr) {
    foreach ($yr['departments'] ?? [] as $dept) {
        foreach ($dept['courses'] ?? [] as $course) {
            $name = trim((string) ($course['course_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($course['course_id'] ?? 'Course'));
            }
            if (!isset($chartCourses[$name])) {
                $chartCourses[$name] = [
                    'label' => $name,
                    'course_id' => trim((string) ($course['course_id'] ?? '')),
                    'full' => 0,
                    'part' => 0,
                    'completed' => 0,
                ];
            }
            $chartCourses[$name]['full'] += (int) ($course['following_full'] ?? 0) + (int) ($course['internship_full'] ?? 0);
            $chartCourses[$name]['part'] += (int) ($course['following_part'] ?? 0) + (int) ($course['internship_part'] ?? 0);
            $chartCourses[$name]['completed'] += (int) ($course['completed'] ?? 0);
        }
    }
}
$chartCourses = array_values($chartCourses);
usort($chartCourses, static function ($a, $b) {
    $ta = $a['full'] + $a['part'] + $a['completed'];
    $tb = $b['full'] + $b['part'] + $b['completed'];
    return $tb <=> $ta;
});
?>
<style>
    .dd {
        --navy: #001f3f;
        --navy-mid: #003366;
        --navy-soft: #e8eef6;
        --ink: #1a2b3c;
        --muted: #5f6f82;
        --line: #d9e1ec;
        --panel: #ffffff;
        --page: #f3f6fa;
        --follow: #1f7a45;
        --follow-bg: #edf8f1;
        --intern: #9a5b12;
        --intern-bg: #fff5e8;
        --total: #0b4f9c;
        --total-bg: #eef4fb;
        --link: #0b4f9c;
        --radius: 12px;
        --shadow: 0 1px 2px rgba(0, 31, 63, 0.05), 0 6px 18px rgba(0, 31, 63, 0.05);
        max-width: 1140px;
        margin: 0 auto;
        color: var(--ink);
    }
    .dd * { box-sizing: border-box; }

    .dd-hero {
        background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 100%);
        color: #fff;
        border-radius: var(--radius);
        padding: 1.25rem 1.4rem;
        margin-bottom: 1rem;
        box-shadow: var(--shadow);
    }
    .dd-hero-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .dd-hero h1 {
        margin: 0;
        font-size: 1.4rem;
        font-weight: 700;
        letter-spacing: -0.02em;
    }
    .dd-hero p {
        margin: 0.35rem 0 0;
        color: rgba(255, 255, 255, 0.78);
        font-size: 0.88rem;
    }
    .dd-hero-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: 0.75rem;
    }
    .dd-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.7rem;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, 0.22);
        background: rgba(255, 255, 255, 0.1);
        font-size: 0.76rem;
        font-weight: 600;
    }
    .dd-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
    }
    .dd-actions a {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        min-height: 2.15rem;
        padding: 0 0.9rem;
        border-radius: 8px;
        background: #fff;
        color: var(--navy);
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 700;
    }
    .dd-actions a.ghost {
        background: rgba(255, 255, 255, 0.12);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }
    .dd-actions a:hover { filter: brightness(0.97); color: var(--navy); }
    .dd-actions a.ghost:hover { background: rgba(255, 255, 255, 0.2); color: #fff; }

    .dd-ledger {
        display: flex;
        align-items: stretch;
        margin-bottom: 0.95rem;
        border: 1px solid #c5d4e8;
        border-radius: var(--radius);
        background: #fff;
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .dd-cell {
        flex: 1 1 0;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 1.1rem;
        padding: 1rem 1rem 1.05rem;
        text-decoration: none;
        color: inherit;
        border-right: 1px solid #e6edf5;
    }
    .dd-cell:hover { color: inherit; background: #f8fbff; }
    .dd-cell.is-institute { background: linear-gradient(180deg, #f3faf6 0%, #fff 70%); }
    .dd-cell.is-industrial { background: linear-gradient(180deg, #fff8f0 0%, #fff 70%); }
    .dd-cell.is-part { background: linear-gradient(180deg, #f6f3fb 0%, #fff 70%); }
    .dd-cell.is-count {
        background: var(--navy);
        border-right: 0;
    }
    .dd-cell.is-count:hover { background: var(--navy-mid); color: #fff; }
    .dd-cell .kicker {
        display: block;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--navy);
    }
    .dd-cell.is-institute .kicker { color: var(--follow); }
    .dd-cell.is-industrial .kicker { color: var(--intern); }
    .dd-cell.is-part .kicker { color: #5b4b8a; }
    .dd-cell.is-count .kicker,
    .dd-cell.is-count .label,
    .dd-cell.is-count b { color: #fff; }
    .dd-cell .label {
        display: block;
        margin-top: 0.22rem;
        color: var(--muted);
        font-size: 0.75rem;
        font-weight: 650;
        line-height: 1.3;
    }
    .dd-cell b {
        display: block;
        font-size: 2.05rem;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.03em;
        font-variant-numeric: tabular-nums;
        color: var(--navy);
    }
    .dd-op {
        flex: 0 0 2.1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f4f7fb;
        color: #7b8da3;
        font-size: 1.15rem;
        font-weight: 800;
        border-right: 1px solid #e6edf5;
    }

    .dd-panel {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        overflow: hidden;
        margin-bottom: 0.9rem;
        box-shadow: var(--shadow);
    }
    .dd-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.9rem 1.05rem;
        border-bottom: 1px solid var(--line);
        background: #fafbfd;
    }
    .dd-panel-head h2 {
        margin: 0;
        font-size: 0.98rem;
        font-weight: 750;
        color: var(--navy);
    }
    .dd-panel-head p {
        margin: 0.15rem 0 0;
        color: var(--muted);
        font-size: 0.78rem;
    }
    .dd-open {
        display: inline-flex;
        align-items: center;
        min-height: 1.85rem;
        padding: 0 0.7rem;
        border-radius: 8px;
        border: 1px solid #c9d7ea;
        background: #f2f6fc;
        color: var(--link);
        font-size: 0.76rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }
    .dd-open:hover { background: #e7effa; }

    .dd .table-responsive { overflow-x: auto; }
    .dd table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
    }
    .dd th,
    .dd td {
        padding: 0.62rem 0.9rem;
        border-bottom: 1px solid #eef2f7;
        vertical-align: middle;
    }
    .dd th {
        background: #f5f8fc;
        color: #4d5f75;
        font-size: 0.68rem;
        font-weight: 750;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        text-align: left;
        white-space: nowrap;
    }
    .dd th.col-follow { background: var(--follow-bg); color: var(--follow); }
    .dd th.col-intern { background: var(--intern-bg); color: var(--intern); }
    .dd table:not(.dd-sheet) tbody tr:hover td { background: #f8fafc; }
    .dd table.dd-sheet { border-collapse: separate; border-spacing: 0; }
    .dd table.dd-sheet th,
    .dd table.dd-sheet td { text-align: center; padding: 0.7rem 0.55rem; }
    .dd table.dd-sheet th:first-child,
    .dd table.dd-sheet td:first-child {
        text-align: left;
        padding-left: 1rem;
        width: 16rem;
        min-width: 14.5rem;
        max-width: 18rem;
    }
    .dd table.dd-sheet td.num {
        text-align: center;
        white-space: nowrap;
        width: 4.15rem;
    }
    .dd table.dd-sheet thead th {
        border-bottom: 0;
        font-size: 0.66rem;
        letter-spacing: 0.06em;
    }
    .dd table.dd-sheet thead tr:last-child th {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        border-bottom: 1px solid #e4ebf4;
    }
    .dd table.dd-sheet th.ft-h { background: #d6e6fa; color: #0d47a1; }
    .dd table.dd-sheet th.ft-sub { background: #f3f8fe; color: #1565c0; }
    .dd table.dd-sheet th.pt-h { background: #ffe4c4; color: #e65100; }
    .dd table.dd-sheet th.pt-sub { background: #fff6eb; color: #ef6c00; }
    .dd table.dd-sheet th.done-h { background: #e6d5f5; color: #4a148c; }
    .dd table.dd-sheet th.done-sub { background: #f8f1fc; color: #6a1b9a; }
    .dd table.dd-sheet th.all-h { background: #d9e6f5; color: #0b4f9c; }
    .dd table.dd-sheet td.ft { background: #f5f9fe; }
    .dd table.dd-sheet td.ft-sum { background: #e7f1fc; font-weight: 750; }
    .dd table.dd-sheet td.pt { background: #fff8f1; }
    .dd table.dd-sheet td.pt-sum { background: #ffefd9; font-weight: 750; }
    .dd table.dd-sheet td.done { background: #faf6fd; }
    .dd table.dd-sheet td.done-sum { background: #f3e8fa; font-weight: 750; }
    .dd table.dd-sheet td.all { background: #eef3fa; }
    .dd table.dd-sheet td.split { box-shadow: inset 2px 0 0 #e7edf4; }
    .dd table.dd-sheet tbody tr:hover td.ft,
    .dd table.dd-sheet tbody tr:hover td.ft-sum { background: #d6e6fa; }
    .dd table.dd-sheet tbody tr:hover td.pt,
    .dd table.dd-sheet tbody tr:hover td.pt-sum { background: #ffe4c4; }
    .dd table.dd-sheet tbody tr:hover td.done,
    .dd table.dd-sheet tbody tr:hover td.done-sum { background: #e6d5f5; }
    .dd table.dd-sheet tbody tr:hover td.all,
    .dd table.dd-sheet tbody tr:hover td:first-child { background: #f4f7fb; }
    .dd table.dd-sheet .dd-zero { color: #c5ced8; font-weight: 650; }
    .dd .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 650;
    }
    .dd a.dd-link-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.5rem;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        background: var(--navy-soft);
        color: var(--link);
        font-weight: 750;
        text-decoration: none;
    }
    .dd a.dd-link-num:hover {
        background: var(--navy);
        color: #fff;
    }
    .dd .dd-zero { color: #a8b4c4; font-weight: 600; }
    .dd-grid-2 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 0.9rem;
    }
    .dd-chart-box { position: relative; width: 100%; border-top: 1px solid var(--line); }
    .dd-chart-box canvas { width: 100% !important; }
    .dd-empty {
        margin: 0;
        padding: 1.1rem 1.05rem;
        color: var(--muted);
        font-size: 0.875rem;
    }
    .dd-year-label {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-height: 1.7rem;
    }
    .dd-year-label strong {
        white-space: nowrap;
        font-size: 0.92rem;
        letter-spacing: -0.01em;
    }
    .dd-arrow {
        flex: 0 0 1.55rem;
        width: 1.55rem;
        height: 1.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #c5d4e8;
        border-radius: 999px;
        background: #fff;
        color: var(--navy);
        cursor: pointer;
        padding: 0;
    }
    .dd-arrow i { font-size: 0.68rem; transition: transform 0.15s ease; }
    .dd-arrow:hover { background: var(--navy-soft); }
    .dd-arrow[aria-expanded="true"] {
        background: var(--navy);
        border-color: var(--navy);
        color: #fff;
    }
    .dd-arrow[aria-expanded="true"] i { transform: rotate(90deg); }
    .dd-arrow:focus-visible { outline: 2px solid var(--navy); outline-offset: 2px; }
    tr.dd-year-row.is-open td:first-child { box-shadow: inset 3px 0 0 var(--navy); }
    tr.dd-dept-line td {
        padding-top: 0.72rem;
        padding-bottom: 0.28rem;
        border-bottom-color: transparent;
    }
    tr.dd-dept-line td:first-child {
        padding-left: 2.35rem;
        color: var(--navy);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        background: #f7f9fc;
    }
    tr.dd-dept-line td.num { font-weight: 750; }
    tr.dd-course-line td {
        padding-top: 0.34rem;
        padding-bottom: 0.34rem;
        border-bottom-color: #f3f6fa;
    }
    tr.dd-course-line td:first-child {
        padding-left: 3.15rem;
        font-size: 0.84rem;
        font-weight: 600;
        line-height: 1.3;
        color: #243447;
        white-space: normal;
        background: #fff;
    }
    tr.dd-course-line:hover td:first-child { background: #f8fbff; }
    .dd a.dd-quiet,
    .dd .dd-fig {
        color: var(--navy);
        font-weight: 650;
        font-variant-numeric: tabular-nums;
        text-decoration: none;
    }
    .dd a.dd-quiet:hover { text-decoration: underline; }
    tr.dd-dept-line .dd-fig { font-weight: 800; }

    @media (max-width: 960px) {
        .dd-grid-2 { grid-template-columns: 1fr; }
        .dd-ledger { flex-direction: column; }
        .dd-cell { border-right: 0; border-bottom: 1px solid #e6edf5; }
        .dd-op { flex: 0 0 1.7rem; border-right: 0; border-bottom: 1px solid #e6edf5; }
        .dd-actions { width: 100%; }
        .dd-actions a { flex: 1; justify-content: center; }
    }
</style>

<div class="dd">
    <header class="dd-hero">
        <div class="dd-hero-row">
            <div>
                <h1><?php echo $h($dashboardHeading ?? 'Dashboard'); ?></h1>
                <p>Institute + Industrial = full time total, then + part time = full count</p>
                <div class="dd-hero-meta">
                    <span class="dd-chip"><i class="far fa-calendar"></i> <?php echo $h($now->format('l, d F Y')); ?></span>
                    <span class="dd-chip"><i class="fas fa-layer-group"></i> All academic years</span>
                </div>
            </div>
            <nav class="dd-actions" aria-label="Quick links">
                <?php if (!empty($canViewStudents)): ?>
                    <a href="<?php echo $h(APP_URL . '/students?status=Active&enroll_status=Following'); ?>"><i class="fas fa-user-graduate"></i> Following</a>
                <?php endif; ?>
                <?php if (!empty($canViewStaff)): ?>
                    <a class="ghost" href="<?php echo $h(APP_URL . '/staff'); ?>"><i class="fas fa-chalkboard-user"></i> Staff</a>
                <?php endif; ?>
                <a class="ghost" href="<?php echo $h(APP_URL . '/hostel-report'); ?>"><i class="fas fa-bed"></i> Hostel</a>
            </nav>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-warning"><?php echo $h($error); ?></div>
    <?php endif; ?>
    <?php if (!empty($overviewErrors)): ?>
        <div class="alert alert-warning"><?php echo $h(implode(' ', $overviewErrors)); ?></div>
    <?php endif; ?>

    <section class="dd-ledger" aria-label="Student counts">
        <a class="dd-cell is-institute" href="<?php echo $h($stuUrl(['enroll_status' => 'Following', 'course_mode' => 'Full'])); ?>">
            <span>
                <span class="kicker">Institute</span>
                <span class="label">Full time only</span>
            </span>
            <b><?php echo $n($following['full_time'] ?? 0); ?></b>
        </a>
        <span class="dd-op" aria-hidden="true">+</span>
        <a class="dd-cell is-industrial" href="<?php echo $h($stuUrl(['enroll_status' => 'Internship'])); ?>">
            <span>
                <span class="kicker">Industrial</span>
                <span class="label">Internship</span>
            </span>
            <b><?php echo $n($internship['total'] ?? 0); ?></b>
        </a>
        <span class="dd-op" aria-hidden="true">=</span>
        <a class="dd-cell" href="<?php echo $h($stuUrl(['course_mode' => 'Full'])); ?>">
            <span>
                <span class="kicker">Full time total</span>
                <span class="label">Institute + Industrial</span>
            </span>
            <b><?php echo $n($fullTimeTotal); ?></b>
        </a>
        <span class="dd-op" aria-hidden="true">+</span>
        <a class="dd-cell is-part" href="<?php echo $h($stuUrl(['course_mode' => 'Part'])); ?>">
            <span>
                <span class="kicker">Part time</span>
                <span class="label">Current students</span>
            </span>
            <b><?php echo $n($partTimeStudents); ?></b>
        </a>
        <span class="dd-op" aria-hidden="true">=</span>
        <a class="dd-cell is-count" href="<?php echo $h($stuUrl([])); ?>">
            <span>
                <span class="kicker">Full total</span>
                <span class="label">Full time + Part time</span>
            </span>
            <b><?php echo $n($fullCount); ?></b>
        </a>
    </section>

    <section class="dd-panel">
        <div class="dd-panel-head">
            <div>
                <h2>Academic year</h2>
                <p>Click the arrow beside a year to see that year's courses. Tap a number to open that list.</p>
            </div>
        </div>
        <?php if ($yearRows === []): ?>
            <p class="dd-empty">No following, internship, or completed students found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="dd-sheet">
                    <thead>
                        <tr>
                            <th rowspan="2">Year</th>
                            <th class="grp ft-h" colspan="3">Full time</th>
                            <th class="grp pt-h split" colspan="3">Part time</th>
                            <th class="grp done-h split" colspan="3">Completed</th>
                            <th class="all-h split" rowspan="2">Full total</th>
                        </tr>
                        <tr>
                            <th class="ft-sub">Institute</th>
                            <th class="ft-sub">Industrial</th>
                            <th class="ft-sub">Total</th>
                            <th class="pt-sub split">Institute</th>
                            <th class="pt-sub">Industrial</th>
                            <th class="pt-sub">Total</th>
                            <th class="done-sub split">Full time</th>
                            <th class="done-sub">Part time</th>
                            <th class="done-sub">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($yearRows as $yr): ?>
                            <?php
                            $year = (string) ($yr['academic_year'] ?? '');
                            $ftInstitute = (int) ($yr['following_full'] ?? 0);
                            $ftIndustrial = (int) ($yr['internship_full'] ?? 0);
                            $ftTotal = $ftInstitute + $ftIndustrial;
                            $ptInstitute = (int) ($yr['following_part'] ?? 0);
                            $ptIndustrial = (int) ($yr['internship_part'] ?? 0);
                            $ptTotal = $ptInstitute + $ptIndustrial;
                            $doneFull = (int) ($yr['completed_full'] ?? 0);
                            $donePart = (int) ($yr['completed_part'] ?? 0);
                            $doneTotal = (int) ($yr['completed'] ?? ($doneFull + $donePart));
                            $courseGroups = [];
                            foreach ($yr['departments'] ?? [] as $dept) {
                                $deptName = trim((string) ($dept['department_name'] ?? ''));
                                if ($deptName === '') {
                                    $deptName = 'Not recorded';
                                }
                                $courses = [];
                                $sum = [
                                    'ft_institute' => 0, 'ft_industrial' => 0,
                                    'pt_institute' => 0, 'pt_industrial' => 0,
                                    'done_full' => 0, 'done_part' => 0, 'done_total' => 0,
                                ];
                                foreach ($dept['courses'] ?? [] as $course) {
                                    $courseName = trim((string) ($course['course_name'] ?? ''));
                                    if ($courseName === '') {
                                        $courseName = trim((string) ($course['course_id'] ?? 'Course'));
                                    }
                                    $cFtInstitute = (int) ($course['following_full'] ?? 0);
                                    $cFtIndustrial = (int) ($course['internship_full'] ?? 0);
                                    $cPtInstitute = (int) ($course['following_part'] ?? 0);
                                    $cPtIndustrial = (int) ($course['internship_part'] ?? 0);
                                    $cDoneFull = (int) ($course['completed_full'] ?? 0);
                                    $cDonePart = (int) ($course['completed_part'] ?? 0);
                                    $cDoneTotal = (int) ($course['completed'] ?? ($cDoneFull + $cDonePart));
                                    if ($cFtInstitute + $cFtIndustrial + $cPtInstitute + $cPtIndustrial + $cDoneTotal < 1) {
                                        continue;
                                    }
                                    $courses[] = [
                                        'name' => $courseName,
                                        'course_id' => trim((string) ($course['course_id'] ?? '')),
                                        'ft_institute' => $cFtInstitute,
                                        'ft_industrial' => $cFtIndustrial,
                                        'pt_institute' => $cPtInstitute,
                                        'pt_industrial' => $cPtIndustrial,
                                        'done_full' => $cDoneFull,
                                        'done_part' => $cDonePart,
                                        'done_total' => $cDoneTotal,
                                    ];
                                    $sum['ft_institute'] += $cFtInstitute;
                                    $sum['ft_industrial'] += $cFtIndustrial;
                                    $sum['pt_institute'] += $cPtInstitute;
                                    $sum['pt_industrial'] += $cPtIndustrial;
                                    $sum['done_full'] += $cDoneFull;
                                    $sum['done_part'] += $cDonePart;
                                    $sum['done_total'] += $cDoneTotal;
                                }
                                if ($courses === []) {
                                    continue;
                                }
                                $courseGroups[] = ['name' => $deptName, 'courses' => $courses, 'sum' => $sum];
                            }
                            ?>
                            <tr class="dd-year-row">
                                <td>
                                    <div class="dd-year-label">
                                        <?php if ($courseGroups !== []): ?>
                                            <button type="button" class="dd-arrow" data-year="<?php echo $h($year); ?>" aria-expanded="false" aria-label="Show courses for <?php echo $h($year); ?>">
                                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                            </button>
                                        <?php endif; ?>
                                        <strong><?php echo $h($year); ?></strong>
                                    </div>
                                </td>
                                <td class="num ft"><?php echo $linked($ftInstitute, ['enroll_status' => 'Following', 'course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num ft"><?php echo $linked($ftIndustrial, ['enroll_status' => 'Internship', 'course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num ft ft-sum"><?php echo $linked($ftTotal, ['course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num pt split"><?php echo $linked($ptInstitute, ['enroll_status' => 'Following', 'course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                                <td class="num pt"><?php echo $linked($ptIndustrial, ['enroll_status' => 'Internship', 'course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                                <td class="num pt pt-sum"><?php echo $linked($ptTotal, ['course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                                <td class="num done split"><?php echo $linked($doneFull, ['enroll_status' => 'Completed', 'course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num done"><?php echo $linked($donePart, ['enroll_status' => 'Completed', 'course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                                <td class="num done done-sum"><?php echo $linked($doneTotal, ['enroll_status' => 'Completed', 'academic_year' => $year]); ?></td>
                                <td class="num all split"><?php echo $linked($ftTotal + $ptTotal + $doneTotal, ['academic_year' => $year]); ?></td>
                            </tr>
                            <?php foreach ($courseGroups as $group): ?>
                                <?php
                                $g = $group['sum'];
                                $gFt = $g['ft_institute'] + $g['ft_industrial'];
                                $gPt = $g['pt_institute'] + $g['pt_industrial'];
                                ?>
                                <tr class="dd-year-detail dd-dept-line" data-year="<?php echo $h($year); ?>" hidden>
                                    <td><?php echo $h($group['name']); ?></td>
                                    <td class="num ft"><?php echo $figure($g['ft_institute']); ?></td>
                                    <td class="num ft"><?php echo $figure($g['ft_industrial']); ?></td>
                                    <td class="num ft ft-sum"><?php echo $figure($gFt); ?></td>
                                    <td class="num pt split"><?php echo $figure($g['pt_institute']); ?></td>
                                    <td class="num pt"><?php echo $figure($g['pt_industrial']); ?></td>
                                    <td class="num pt pt-sum"><?php echo $figure($gPt); ?></td>
                                    <td class="num done split"><?php echo $figure($g['done_full']); ?></td>
                                    <td class="num done"><?php echo $figure($g['done_part']); ?></td>
                                    <td class="num done done-sum"><?php echo $figure($g['done_total']); ?></td>
                                    <td class="num all split"><?php echo $figure($gFt + $gPt + $g['done_total']); ?></td>
                                </tr>
                                <?php foreach ($group['courses'] as $line): ?>
                                    <?php
                                    $courseLink = $line['course_id'] !== '' ? ['course_id' => $line['course_id'], 'academic_year' => $year] : ['academic_year' => $year];
                                    $lineFt = $line['ft_institute'] + $line['ft_industrial'];
                                    $linePt = $line['pt_institute'] + $line['pt_industrial'];
                                    ?>
                                    <tr class="dd-year-detail dd-course-line" data-year="<?php echo $h($year); ?>" hidden>
                                        <td><?php echo $h($line['name']); ?></td>
                                        <td class="num ft"><?php echo $quiet($line['ft_institute'], $courseLink + ['enroll_status' => 'Following', 'course_mode' => 'Full']); ?></td>
                                        <td class="num ft"><?php echo $quiet($line['ft_industrial'], $courseLink + ['enroll_status' => 'Internship', 'course_mode' => 'Full']); ?></td>
                                        <td class="num ft ft-sum"><?php echo $quiet($lineFt, $courseLink + ['course_mode' => 'Full']); ?></td>
                                        <td class="num pt split"><?php echo $quiet($line['pt_institute'], $courseLink + ['enroll_status' => 'Following', 'course_mode' => 'Part']); ?></td>
                                        <td class="num pt"><?php echo $quiet($line['pt_industrial'], $courseLink + ['enroll_status' => 'Internship', 'course_mode' => 'Part']); ?></td>
                                        <td class="num pt pt-sum"><?php echo $quiet($linePt, $courseLink + ['course_mode' => 'Part']); ?></td>
                                        <td class="num done split"><?php echo $quiet($line['done_full'], $courseLink + ['enroll_status' => 'Completed', 'course_mode' => 'Full']); ?></td>
                                        <td class="num done"><?php echo $quiet($line['done_part'], $courseLink + ['enroll_status' => 'Completed', 'course_mode' => 'Part']); ?></td>
                                        <td class="num done done-sum"><?php echo $quiet($line['done_total'], $courseLink + ['enroll_status' => 'Completed']); ?></td>
                                        <td class="num all split"><?php echo $quiet($lineFt + $linePt + $line['done_total'], $courseLink); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($chartYears !== []): ?>
                <div class="dd-chart-box" style="height: 320px; padding: 0.85rem 1rem 1rem;">
                    <canvas id="ddYearChart" aria-label="Students by academic year"></canvas>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="dd-panel">
        <div class="dd-panel-head">
            <div>
                <h2>Course</h2>
                <p>Table first, then the chart. Largest course at the top.</p>
            </div>
        </div>
        <?php if ($chartCourses === []): ?>
            <p class="dd-empty">No course figures found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="dd-sheet">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th class="ft-h">Full time</th>
                            <th class="pt-h">Part time</th>
                            <th class="done-h">Completed</th>
                            <th class="all-h">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chartCourses as $course): ?>
                            <?php
                            $courseId = (string) ($course['course_id'] ?? '');
                            $courseFull = (int) $course['full'];
                            $coursePart = (int) $course['part'];
                            $courseDone = (int) $course['completed'];
                            $courseLink = $courseId !== '' ? ['course_id' => $courseId] : [];
                            ?>
                            <tr>
                                <td><?php echo $h($course['label']); ?></td>
                                <td class="num ft"><?php echo $linked($courseFull, $courseLink + ['course_mode' => 'Full']); ?></td>
                                <td class="num pt"><?php echo $linked($coursePart, $courseLink + ['course_mode' => 'Part']); ?></td>
                                <td class="num done"><?php echo $linked($courseDone, $courseLink + ['enroll_status' => 'Completed']); ?></td>
                                <td class="num all"><?php echo $linked($courseFull + $coursePart + $courseDone, $courseLink); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="dd-chart-box" style="height: <?php echo max(280, count($chartCourses) * 34 + 56); ?>px; padding: 0.85rem 1rem 1rem;">
                <canvas id="ddCourseChart" aria-label="Students by course"></canvas>
            </div>
        <?php endif; ?>
    </section>

    <div class="dd-grid-2">
        <?php if (!empty($canViewStaff)): ?>
        <section class="dd-panel">
            <div class="dd-panel-head">
                <div>
                    <h2>Staff</h2>
                    <p><?php echo $n($staffAll); ?> working</p>
                </div>
                <a class="dd-open" href="<?php echo $h(APP_URL . '/staff'); ?>">Open</a>
            </div>
            <?php if ($staffTypes === []): ?>
                <p class="dd-empty">No working staff found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th class="num">Staff</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffTypes as $type): ?>
                                <tr>
                                    <td><?php echo $h($type); ?></td>
                                    <td class="num"><?php echo $n($staffTotals[$type] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="dd-panel">
            <div class="dd-panel-head">
                <div>
                    <h2>Hostel</h2>
                    <p><?php echo $n($hostelTotals['available'] ?? 0); ?> beds free</p>
                </div>
                <a class="dd-open" href="<?php echo $h(APP_URL . '/hostel-report'); ?>">Open</a>
            </div>
            <?php if ($hostels === []): ?>
                <p class="dd-empty">No hostel rooms have been set up.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Hostel</th>
                                <th class="num">Free</th>
                                <th class="num">Beds</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hostels as $hostel): ?>
                                <tr>
                                    <td><?php echo $h($hostel['name'] ?? ''); ?></td>
                                    <td class="num"><?php echo $n($hostel['available'] ?? 0); ?></td>
                                    <td class="num"><?php echo $n($hostel['capacity'] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php if ($chartYears !== [] || $chartCourses !== []): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    var years = <?php echo json_encode($chartYears, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var courses = <?php echo json_encode($chartCourses, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var colors = { full: '#1565C0', part: '#EF6C00', completed: '#6A1B9A' };
    function fmt(n) { return Number(n || 0).toLocaleString(); }
    function series(rows, key, label, color) {
        return {
            label: label,
            data: rows.map(function (row) { return row[key]; }),
            backgroundColor: color,
            borderWidth: 0,
            maxBarThickness: 36,
            stack: 'students'
        };
    }
    function datasets(rows) {
        return [
            series(rows, 'full', 'Full time', colors.full),
            series(rows, 'part', 'Part time', colors.part),
            series(rows, 'completed', 'Completed', colors.completed)
        ];
    }
    var totalsPlugin = {
        id: 'ddTotals',
        afterDatasetsDraw: function (chart) {
            var horizontal = chart.options.indexAxis === 'y';
            var ctx = chart.ctx;
            chart.data.labels.forEach(function (_, index) {
                var sum = 0;
                var edge = null;
                chart.data.datasets.forEach(function (ds, di) {
                    var value = Number(ds.data[index]) || 0;
                    if (value <= 0) return;
                    var meta = chart.getDatasetMeta(di);
                    if (meta.hidden) return;
                    sum += value;
                    edge = meta.data[index];
                });
                if (!edge || sum <= 0) return;
                ctx.save();
                ctx.fillStyle = '#1a2b3c';
                ctx.font = '600 12px Segoe UI, sans-serif';
                ctx.textBaseline = 'middle';
                if (horizontal) {
                    ctx.textAlign = 'left';
                    ctx.fillText(fmt(sum), edge.x + 8, edge.y);
                } else {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(fmt(sum), edge.x, edge.y - 6);
                }
                ctx.restore();
            });
        }
    };
    var tooltip = {
        backgroundColor: '#001f3f',
        titleColor: '#fff',
        bodyColor: '#fff',
        padding: 10,
        cornerRadius: 8,
        filter: function (item) { return Number(item.raw) > 0; },
        callbacks: {
            label: function (item) { return '  ' + item.dataset.label + '   ' + fmt(item.raw); },
            footer: function (items) {
                var total = 0;
                items.forEach(function (item) { total += Number(item.raw) || 0; });
                return 'Total   ' + fmt(total);
            }
        }
    };
    var legend = {
        position: 'top',
        align: 'start',
        labels: { boxWidth: 12, boxHeight: 12, borderRadius: 3, useBorderRadius: true, color: '#1a2b3c', padding: 16, font: { size: 12, weight: '600' } }
    };
    var yearEl = document.getElementById('ddYearChart');
    if (yearEl && years.length) {
        new Chart(yearEl, {
            type: 'bar',
            plugins: [totalsPlugin],
            data: { labels: years.map(function (row) { return row.label; }), datasets: datasets(years) },
            options: {
                maintainAspectRatio: false,
                layout: { padding: { top: 18 } },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: legend, tooltip: tooltip },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { color: '#1a2b3c', font: { size: 12, weight: '600' } } },
                    y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: '#e8eef6' }, ticks: { precision: 0, color: '#5f6f82', callback: function (v) { return fmt(v); } } }
                }
            }
        });
    }
    var courseEl = document.getElementById('ddCourseChart');
    if (courseEl && courses.length) {
        new Chart(courseEl, {
            type: 'bar',
            plugins: [totalsPlugin],
            data: { labels: courses.map(function (row) { return row.label; }), datasets: datasets(courses) },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                layout: { padding: { right: 48 } },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: legend, tooltip: tooltip },
                scales: {
                    x: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: '#e8eef6' }, ticks: { precision: 0, color: '#5f6f82', callback: function (v) { return fmt(v); } } },
                    y: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            autoSkip: false,
                            color: '#1a2b3c',
                            font: { size: 12 },
                            callback: function (value) {
                                var label = this.getLabelForValue(value);
                                return label.length > 36 ? label.slice(0, 34) + '…' : label;
                            }
                        }
                    }
                }
            }
        });
    }
})();
</script>
<?php endif; ?>
<script>
(function () {
    document.querySelectorAll('.dd-arrow').forEach(function (button) {
        button.addEventListener('click', function () {
            var year = button.getAttribute('data-year') || '';
            var open = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', open ? 'false' : 'true');
            button.setAttribute('aria-label', (open ? 'Show' : 'Hide') + ' courses for ' + year);
            var yearRow = button.closest('tr');
            if (yearRow) yearRow.classList.toggle('is-open', !open);
            document.querySelectorAll('.dd-year-detail').forEach(function (row) {
                if (row.getAttribute('data-year') === year) {
                    row.hidden = open;
                }
            });
        });
    });
})();
</script>
