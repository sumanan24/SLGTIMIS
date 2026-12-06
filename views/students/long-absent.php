<?php
$h = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$n = function ($value) {
    return number_format((int) $value);
};
$fmt = function ($ymd) {
    $ymd = trim((string) $ymd);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return '—';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $ymd);
    return $date ? $date->format('d M Y') : '—';
};
$modeLabel = function ($mode) {
    if ($mode === 'Full') {
        return 'Full time';
    }
    if ($mode === 'Part') {
        return 'Part time';
    }
    return $mode !== '' ? $mode : '—';
};
$groups = $groups ?? [];
$totalStudents = (int) ($totalStudents ?? 0);
$totalAbsentDays = 0;
$totalPresentDays = 0;
foreach ($groups as $group) {
    foreach ($group['rows'] as $row) {
        $totalAbsentDays += (int) ($row['absent_days'] ?? 0);
        $totalPresentDays += (int) ($row['present_days'] ?? 0);
    }
}
$canBulkInactive = !empty($canBulkInactive);
$departmentLocked = !empty($departmentLocked);
?>
<style>
    .la-page { max-width: 1280px; margin: 0 auto; color: #0f172a; }
    .la-head { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: flex-end; margin-bottom: 1rem; }
    .la-head h1 { font-size: 1.45rem; font-weight: 800; margin: 0 0 0.25rem; }
    .la-head p { margin: 0; color: #64748b; max-width: 46rem; }
    .la-stats { display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .la-stat { background: #fff; border: 1px solid #e5eaf2; border-radius: 14px; padding: 0.75rem 1rem; min-width: 8rem; }
    .la-stat span { display: block; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; color: #64748b; }
    .la-stat strong { font-size: 1.45rem; font-variant-numeric: tabular-nums; }
    .la-filter { display: flex; gap: 0.5rem; align-items: end; flex-wrap: wrap; }
    .la-card { background: #fff; border: 1px solid #e5eaf2; border-radius: 16px; margin-bottom: 1rem; overflow: hidden; }
    .la-card h2 { margin: 0; font-size: 1.05rem; font-weight: 800; }
    .la-card-head { display: flex; justify-content: space-between; gap: 0.75rem; align-items: center; padding: 0.9rem 1rem; background: #f8fafc; border-bottom: 1px solid #e5eaf2; }
    .la-table { width: 100%; margin: 0; font-size: 0.9rem; }
    .la-table th { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em; color: #475569; background: #fff; white-space: nowrap; }
    .la-table td, .la-table th { padding: 0.65rem 0.75rem; border-bottom: 1px solid #eef2f7; vertical-align: middle; }
    .la-table .num { text-align: right; font-variant-numeric: tabular-nums; }
    .la-table tbody tr:hover td { background: #f8fafc; }
    .la-table tfoot td { background: #f8fafc; font-weight: 800; border-top: 1px solid #e5eaf2; }
    .la-name { font-weight: 700; }
    .la-sub { display: block; color: #64748b; font-size: 0.78rem; font-weight: 500; }
    .la-bar { position: sticky; bottom: 0.75rem; display: flex; justify-content: space-between; gap: 0.75rem; align-items: center; flex-wrap: wrap; background: #0f172a; color: #fff; border-radius: 14px; padding: 0.75rem 1rem; margin-top: 0.5rem; }
    .la-bar button { border: 0; background: #fff; color: #0f172a; font-weight: 800; border-radius: 10px; padding: 0.55rem 0.9rem; }
    .la-empty { padding: 2rem 1rem; text-align: center; color: #64748b; }
    .la-days { display: inline; }
    .la-days summary { cursor: pointer; font-weight: 800; color: #1d4ed8; list-style: none; }
    .la-days summary::-webkit-details-marker { display: none; }
    .la-days div { margin-top: 0.35rem; font-weight: 600; color: #334155; white-space: normal; text-align: left; max-width: 16rem; }
    @media (max-width: 767.98px) {
        .la-head h1 { font-size: 1.25rem; }
        .la-bar { position: static; }
    }
</style>

<div class="la-page">
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $h($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['message'])): ?>
        <div class="alert alert-success"><?php echo $h($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php endif; ?>
    <div class="la-head">
        <div>
            <h1>Long absent students</h1>
            <p>Active students who are Following or on Internship and have not had a fingerprint attendance for more than 2 months in a row. Days start from the later of the registration date and the first day attendance was recorded. 2026/2027 attendance is counted from 18 November 2026.</p>
        </div>
        <form class="la-filter" method="get" action="<?php echo APP_URL; ?>/students/long-absent">
            <?php if (!$departmentLocked): ?>
                <div>
                    <label class="form-label mb-1" for="department_id">Department</label>
                    <select class="form-select" id="department_id" name="department_id">
                        <option value="">All departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $h($dept['department_id'] ?? ''); ?>" <?php echo (string) ($departmentId ?? '') === (string) ($dept['department_id'] ?? '') ? 'selected' : ''; ?>>
                                <?php echo $h($dept['department_name'] ?? ''); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div>
                <label class="form-label mb-1" for="course_mode">Study mode</label>
                <select class="form-select" id="course_mode" name="course_mode">
                    <option value="">Full time and part time</option>
                    <option value="Full" <?php echo (string) ($courseMode ?? '') === 'Full' ? 'selected' : ''; ?>>Full time</option>
                    <option value="Part" <?php echo (string) ($courseMode ?? '') === 'Part' ? 'selected' : ''; ?>>Part time</option>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" for="academic_year">Academic year</label>
                <select class="form-select" id="academic_year" name="academic_year">
                    <option value="">All academic years</option>
                    <?php foreach (($academicYears ?? []) as $year): ?>
                        <option value="<?php echo $h($year); ?>" <?php echo (string) ($academicYear ?? '') === (string) $year ? 'selected' : ''; ?>>
                            <?php echo $h($year); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Show</button>
        </form>
    </div>

    <div class="la-stats">
        <div class="la-stat"><span>Total students</span><strong><?php echo $n($totalStudents); ?></strong></div>
        <div class="la-stat"><span>Total present days</span><strong><?php echo $n($totalPresentDays); ?></strong></div>
        <div class="la-stat"><span>Total absent days</span><strong><?php echo $n($totalAbsentDays); ?></strong></div>
    </div>

    <?php if ($groups === []): ?>
        <div class="la-card"><p class="la-empty">No student has been continuously absent for more than 2 months.</p></div>
    <?php else: ?>
        <form method="post" action="<?php echo APP_URL; ?>/students/long-absent/inactive" id="longAbsentForm">
            <input type="hidden" name="csrf_token" value="<?php echo $h($csrfToken ?? ''); ?>">
            <input type="hidden" name="department_id" value="<?php echo $h($departmentId ?? ''); ?>">
            <input type="hidden" name="academic_year" value="<?php echo $h($academicYear ?? ''); ?>">
            <input type="hidden" name="course_mode" value="<?php echo $h($courseMode ?? ''); ?>">

            <?php foreach ($groups as $group): ?>
                <?php
                $deptAbsentDays = 0;
                $deptPresentDays = 0;
                foreach ($group['rows'] as $deptRow) {
                    $deptAbsentDays += (int) ($deptRow['absent_days'] ?? 0);
                    $deptPresentDays += (int) ($deptRow['present_days'] ?? 0);
                }
                ?>
                <section class="la-card">
                    <div class="la-card-head">
                        <h2><?php echo $h($group['department_name']); ?></h2>
                        <span class="badge bg-secondary"><?php echo $n(count($group['rows'])); ?> students · <?php echo $n($deptPresentDays); ?> present days · <?php echo $n($deptAbsentDays); ?> absent days</span>
                    </div>
                    <div class="table-responsive">
                        <table class="la-table">
                            <thead>
                                <tr>
                                    <?php if ($canBulkInactive): ?>
                                        <th style="width:2.5rem"><input type="checkbox" class="form-check-input js-dept-all" data-dept="<?php echo $h($group['department_id']); ?>" aria-label="Select all in <?php echo $h($group['department_name']); ?>"></th>
                                    <?php endif; ?>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Phone</th>
                                    <th class="num">Present days</th>
                                    <th>Last present day</th>
                                    <th>Absent since</th>
                                    <th class="num">Absent days</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['rows'] as $row): ?>
                                    <tr>
                                        <?php if ($canBulkInactive): ?>
                                            <td><input type="checkbox" class="form-check-input js-student" name="student_ids[]" value="<?php echo $h($row['student_id']); ?>" data-dept="<?php echo $h($group['department_id']); ?>"></td>
                                        <?php endif; ?>
                                        <td>
                                            <span class="la-name"><?php echo $h($row['student_fullname'] ?? ''); ?></span>
                                            <span class="la-sub"><?php echo $h($row['student_id'] ?? ''); ?><?php echo ($row['student_nic'] ?? '') !== '' ? ' · ' . $h($row['student_nic']) : ''; ?></span>
                                        </td>
                                        <td>
                                            <?php echo $h($row['course_name'] ?? ''); ?>
                                            <span class="la-sub"><?php echo $h($row['academic_year'] ?? ''); ?> · <?php echo $h($modeLabel((string) ($row['course_mode'] ?? ''))); ?> · <?php echo $h($row['student_enroll_status'] ?? ''); ?></span>
                                        </td>
                                        <td><?php echo $h(($row['student_phone'] ?? '') !== '' ? $row['student_phone'] : '—'); ?></td>
                                        <td class="num">
                                            <?php $presentDates = $row['present_dates'] ?? []; ?>
                                            <?php if ($presentDates === []): ?>
                                                <strong>0</strong>
                                            <?php else: ?>
                                                <details class="la-days">
                                                    <summary><?php echo $n(count($presentDates)); ?> Show</summary>
                                                    <div><?php echo $h(implode(', ', array_map($fmt, $presentDates))); ?></div>
                                                </details>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $row['last_attendance'] !== '' ? $h($fmt($row['last_attendance'])) : 'Never'; ?></td>
                                        <td><?php echo $h($fmt($row['absent_since'] ?? '')); ?></td>
                                        <td class="num"><strong><?php echo $n($row['absent_days'] ?? 0); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <?php if ($canBulkInactive): ?><td></td><?php endif; ?>
                                    <td colspan="3"><?php echo $n(count($group['rows'])); ?> students</td>
                                    <td class="num"><?php echo $n($deptPresentDays); ?></td>
                                    <td colspan="2">Present days · absent days</td>
                                    <td class="num"><?php echo $n($deptAbsentDays); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>

            <?php if ($canBulkInactive): ?>
                <div class="la-bar">
                    <span><strong id="laSelected">0</strong> selected. Inactive turns off sign-in and sets enrolment to Long Absent.</span>
                    <button type="submit">Mark selected inactive</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<?php if ($canBulkInactive && $groups !== []): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('longAbsentForm');
    var boxes = [].slice.call(document.querySelectorAll('.js-student'));
    var count = document.getElementById('laSelected');
    function refresh() {
        var selected = boxes.filter(function (box) { return box.checked; }).length;
        if (count) { count.textContent = String(selected); }
        document.querySelectorAll('.js-dept-all').forEach(function (all) {
            var dept = all.getAttribute('data-dept');
            var mine = boxes.filter(function (box) { return box.getAttribute('data-dept') === dept; });
            all.checked = mine.length > 0 && mine.every(function (box) { return box.checked; });
        });
    }
    boxes.forEach(function (box) { box.addEventListener('change', refresh); });
    document.querySelectorAll('.js-dept-all').forEach(function (all) {
        all.addEventListener('change', function () {
            var dept = all.getAttribute('data-dept');
            boxes.forEach(function (box) {
                if (box.getAttribute('data-dept') === dept) { box.checked = all.checked; }
            });
            refresh();
        });
    });
    form.addEventListener('submit', function (event) {
        var selected = boxes.filter(function (box) { return box.checked; }).length;
        if (selected === 0) {
            event.preventDefault();
            window.alert('Select at least one student.');
            return;
        }
        if (!window.confirm('Mark ' + selected + ' student' + (selected === 1 ? '' : 's') + ' inactive? They will not be able to sign in.')) {
            event.preventDefault();
        }
    });
    refresh();
});
</script>
<?php endif; ?>
