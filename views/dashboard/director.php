<?php
/**
 * Director dashboard — SLGTI navy theme.
 * Main focus: Following, Internship, Completed numbers.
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
$completed = $modes['Completed'] ?? ['full_time' => 0, 'part_time' => 0, 'total' => 0];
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
        return '<span class="dd-zero">' . $text . '</span>';
    }
    return '<a class="dd-link-num" href="' . $h($stuUrl($extra)) . '">' . $text . '</a>';
};
$yearRows = [];
foreach ($yearWiseStudents ?? [] as $yr) {
    if ((int) ($yr['following'] ?? 0) + (int) ($yr['internship'] ?? 0) > 0) {
        $yearRows[] = $yr;
    }
}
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
        --done: #0d6e6a;
        --done-bg: #eaf7f6;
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

    .dd-follow-block {
        margin-bottom: 0.85rem;
        padding: 1rem 1.05rem 1.05rem;
        border: 1px solid var(--follow-line, #b7ebcd);
        border-radius: var(--radius);
        background: linear-gradient(180deg, var(--follow-bg), #fff 70%);
        box-shadow: var(--shadow);
    }
    .dd-follow-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.75rem;
    }
    .dd-follow-head h2 {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--follow);
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .dd-follow-head span {
        color: var(--muted);
        font-size: 0.82rem;
    }
    .dd-follow-head strong { color: var(--navy); font-weight: 750; }
    .dd-mode-pair {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.7rem;
    }
    .dd-mode-card {
        display: block;
        padding: 0.95rem 1rem;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: #fff;
        text-decoration: none;
        color: inherit;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    a.dd-mode-card:hover {
        border-color: #9eb6d8;
        box-shadow: 0 6px 16px rgba(0, 31, 63, 0.08);
        color: inherit;
    }
    .dd-mode-card small {
        display: block;
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 750;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .dd-mode-card b {
        display: block;
        margin-top: 0.35rem;
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
        color: var(--navy);
    }
    .dd-status-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.85rem;
    }
    .dd-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.45rem 0.8rem;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: #fff;
        text-decoration: none;
        color: var(--ink);
        font-size: 0.82rem;
        font-weight: 650;
    }
    a.dd-status-pill:hover { border-color: #9eb6d8; background: #f5f8fd; color: var(--ink); }
    .dd-status-pill.is-intern { border-color: #f0d2a8; background: var(--intern-bg); }
    .dd-status-pill.is-done { border-color: #b5e7e1; background: var(--done-bg); }
    .dd-status-pill strong { font-variant-numeric: tabular-nums; color: var(--navy); }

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
    .dd th.col-done { background: var(--done-bg); color: var(--done); }
    .dd tbody tr:hover td { background: #f8fafc; }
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
        grid-template-columns: 1fr 1fr;
        gap: 0.9rem;
    }
    .dd-empty {
        margin: 0;
        padding: 1.1rem 1.05rem;
        color: var(--muted);
        font-size: 0.875rem;
    }

    @media (max-width: 960px) {
        .dd-mode-pair,
        .dd-grid-2 { grid-template-columns: 1fr; }
        .dd-actions { width: 100%; }
        .dd-actions a { flex: 1; justify-content: center; }
    }
</style>

<div class="dd">
    <header class="dd-hero">
        <div class="dd-hero-row">
            <div>
                <h1>Director dashboard</h1>
                <p>Institute overview · Following, Internship and Completed</p>
                <div class="dd-hero-meta">
                    <span class="dd-chip"><i class="far fa-calendar"></i> <?php echo $h($now->format('l, d F Y')); ?></span>
                    <span class="dd-chip"><i class="fas fa-layer-group"></i> All academic years</span>
                </div>
            </div>
            <nav class="dd-actions" aria-label="Quick links">
                <a href="<?php echo $h(APP_URL . '/students?status=Active&enroll_status=Following'); ?>"><i class="fas fa-user-graduate"></i> Following</a>
                <a class="ghost" href="<?php echo $h(APP_URL . '/staff'); ?>"><i class="fas fa-chalkboard-user"></i> Staff</a>
                <a class="ghost" href="<?php echo $h(APP_URL . '/hostel-report'); ?>"><i class="fas fa-bed"></i> Hostel</a>
            </nav>
        </div>
    </header>

    <?php if (!empty($overviewErrors)): ?>
        <div class="alert alert-warning"><?php echo $h(implode(' ', $overviewErrors)); ?></div>
    <?php endif; ?>

    <section class="dd-follow-block" aria-label="Following students">
        <div class="dd-follow-head">
            <h2>Following</h2>
            <span>Total <strong><?php echo $n($following['total'] ?? 0); ?></strong> · in class now</span>
        </div>
        <div class="dd-mode-pair">
            <a class="dd-mode-card" href="<?php echo $h($stuUrl(['enroll_status' => 'Following', 'course_mode' => 'Full'])); ?>">
                <small>Full time</small>
                <b><?php echo $n($following['full_time'] ?? 0); ?></b>
            </a>
            <a class="dd-mode-card" href="<?php echo $h($stuUrl(['enroll_status' => 'Following', 'course_mode' => 'Part'])); ?>">
                <small>Part time</small>
                <b><?php echo $n($following['part_time'] ?? 0); ?></b>
            </a>
        </div>
    </section>

    <div class="dd-status-row" aria-label="Other student counts">
        <a class="dd-status-pill is-intern" href="<?php echo $h($stuUrl(['enroll_status' => 'Internship'])); ?>">
            Internship <strong><?php echo $n($internship['total'] ?? 0); ?></strong>
        </a>
        <a class="dd-status-pill is-done" href="<?php echo $h($stuUrl(['enroll_status' => 'Completed'])); ?>">
            Completed <strong><?php echo $n($completed['total'] ?? 0); ?></strong>
        </a>
        <span class="dd-status-pill">
            Current students <strong><?php echo $n($totalStudents ?? 0); ?></strong>
        </span>
    </div>

    <section class="dd-panel">
        <div class="dd-panel-head">
            <div>
                <h2>By academic year</h2>
                <p>Newest year first. Tap a number to open that list.</p>
            </div>
        </div>
        <?php if ($yearRows === []): ?>
            <p class="dd-empty">No following or internship students found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Year</th>
                            <th class="num col-follow">Following full</th>
                            <th class="num col-follow">Following part</th>
                            <th class="num col-intern">Internship full</th>
                            <th class="num col-intern">Internship part</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($yearRows as $yr): ?>
                            <?php $year = (string) ($yr['academic_year'] ?? ''); ?>
                            <tr>
                                <td><strong><?php echo $h($year); ?></strong></td>
                                <td class="num"><?php echo $linked($yr['following_full'] ?? 0, ['enroll_status' => 'Following', 'course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num"><?php echo $linked($yr['following_part'] ?? 0, ['enroll_status' => 'Following', 'course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                                <td class="num"><?php echo $linked($yr['internship_full'] ?? 0, ['enroll_status' => 'Internship', 'course_mode' => 'Full', 'academic_year' => $year]); ?></td>
                                <td class="num"><?php echo $linked($yr['internship_part'] ?? 0, ['enroll_status' => 'Internship', 'course_mode' => 'Part', 'academic_year' => $year]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dd-panel">
        <div class="dd-panel-head">
            <div>
                <h2>By department</h2>
                <p>Following and internship, full time and part time. Completed is for reference.</p>
            </div>
            <a class="dd-open" href="<?php echo $h($stuUrl(['enroll_status' => 'Following'])); ?>">Open following</a>
        </div>
        <?php if ($departments === []): ?>
            <p class="dd-empty">No department counts found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th class="num col-follow">Following full</th>
                            <th class="num col-follow">Following part</th>
                            <th class="num col-intern">Internship full</th>
                            <th class="num col-intern">Internship part</th>
                            <th class="num col-done">Completed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                            <?php $deptId = $dept['department_id']; ?>
                            <tr>
                                <td><?php echo $h($dept['department']); ?></td>
                                <td class="num"><?php echo $linked($dept['following_full'], ['enroll_status' => 'Following', 'course_mode' => 'Full', 'department_id' => $deptId]); ?></td>
                                <td class="num"><?php echo $linked($dept['following_part'], ['enroll_status' => 'Following', 'course_mode' => 'Part', 'department_id' => $deptId]); ?></td>
                                <td class="num"><?php echo $linked($dept['internship_full'], ['enroll_status' => 'Internship', 'course_mode' => 'Full', 'department_id' => $deptId]); ?></td>
                                <td class="num"><?php echo $linked($dept['internship_part'], ['enroll_status' => 'Internship', 'course_mode' => 'Part', 'department_id' => $deptId]); ?></td>
                                <td class="num"><?php echo $linked($dept['completed_total'], ['enroll_status' => 'Completed', 'department_id' => $deptId]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="dd-grid-2">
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
