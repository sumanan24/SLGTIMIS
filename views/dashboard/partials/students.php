<?php
/**
 * Dashboard section: Following, Internship, then Completed.
 * Every table splits full time and part time. Uses $h, $n, $studyModeTotals from the dashboard view.
 */
$yearRows = $yearWiseStudents ?? [];
$nvqLabel = function ($level) {
    return $level === 'BRI' ? 'Bridging' : ($level !== '' ? 'NVQ ' . $level : '—');
};
$dash = '<span class="dh-muted">–</span>';
$cell = function ($value) use ($n, $dash) {
    return (int) $value > 0 ? $n($value) : $dash;
};

$statusBlocks = [
    [
        'key' => 'following',
        'title' => 'Following',
        'tone' => 'tone-green',
        'icon' => 'fa-book-reader',
        'note' => 'Students currently studying. Full time and part time are separate columns. Open a year for departments and courses.',
    ],
    [
        'key' => 'internship',
        'title' => 'Internship',
        'tone' => 'tone-amber',
        'icon' => 'fa-briefcase',
        'note' => 'Students on training. Full time and part time are separate columns. Open a year for departments and courses.',
    ],
    [
        'key' => 'completed',
        'title' => 'Completed',
        'tone' => 'tone-teal',
        'icon' => 'fa-graduation-cap',
        'note' => 'Finished students. They are not included in the current student total. Full time and part time are separate columns.',
    ],
];

$otherStatuses = [
    'Dropout' => (int) ($enrollStatusCounts['Dropout'] ?? 0),
    'Long Absent' => (int) ($enrollStatusCounts['Long Absent'] ?? 0),
];
?>
<section class="dh-section tone-blue" id="sec-students">
    <div class="dh-sec-head">
        <span class="dh-sec-icon"><i class="fas fa-user-graduate"></i></span>
        <div>
            <h2>Students</h2>
            <p>Following, then internship, then completed. Each table keeps full time and part time apart. The total counts each student once.</p>
        </div>
        <a class="dh-link" href="<?php echo APP_URL; ?>/students">Open students list <i class="fas fa-arrow-right ms-1"></i></a>
    </div>

    <?php foreach ($statusBlocks as $block): ?>
        <?php
            $key = $block['key'];
            $fullKey = $key . '_full';
            $partKey = $key . '_part';
            $mode = $studyModeTotals[$block['title']] ?? [];
            $fullTotal = (int) ($mode['full_time'] ?? 0);
            $partTotal = (int) ($mode['part_time'] ?? 0);
            $statusTotal = (int) ($mode['total'] ?? ($enrollStatusCounts[$block['title']] ?? 0));
            $blockYears = [];
            $yearSum = 0;
            foreach ($yearRows as $yr) {
                $count = (int) ($yr[$key] ?? 0);
                if ($count > 0 || (int) ($yr[$fullKey] ?? 0) > 0 || (int) ($yr[$partKey] ?? 0) > 0) {
                    $blockYears[] = $yr;
                    $yearSum += $count;
                }
            }
        ?>
        <div class="dh-card <?php echo $h($block['tone']); ?>" style="margin-bottom:1rem">
            <div class="dh-card-head">
                <h3><i class="fas <?php echo $h($block['icon']); ?> me-2"></i><?php echo $h($block['title']); ?></h3>
                <span><?php echo $n($fullTotal); ?> full time · <?php echo $n($partTotal); ?> part time · <?php echo $n($statusTotal); ?> students</span>
            </div>
            <p class="px-3 mb-2" style="color:#64748b;font-size:0.82rem"><?php echo $h($block['note']); ?></p>
            <?php if ($blockYears === []): ?>
                <p class="dh-empty"><i class="fas fa-user-graduate"></i>No <?php echo $h(strtolower($block['title'])); ?> students.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="dh-table">
                        <thead>
                            <tr>
                                <th>Academic year</th>
                                <th class="num">Full time</th>
                                <th class="num">Part time</th>
                                <th class="num">Total</th>
                                <th class="num">Share of years</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($blockYears as $i => $yr): ?>
                            <?php
                                $collapseId = 'dh' . ucfirst($key) . $i;
                                $count = (int) $yr[$key];
                                $pct = $yearSum > 0 ? number_format($count / $yearSum * 100, 1) : '0.0';
                                $depts = [];
                                foreach ($yr['departments'] as $dept) {
                                    if ((int) ($dept[$key] ?? 0) > 0 || (int) ($dept[$fullKey] ?? 0) > 0 || (int) ($dept[$partKey] ?? 0) > 0) {
                                        $depts[] = $dept;
                                    }
                                }
                            ?>
                            <tr class="dh-year-row is-clickable">
                                <td>
                                    <button type="button" class="dh-toggle" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapseId; ?>" aria-expanded="false" aria-controls="<?php echo $collapseId; ?>">
                                        <?php echo $h($yr['academic_year']); ?>
                                    </button>
                                </td>
                                <td class="num"><?php echo $cell($yr[$fullKey] ?? 0); ?></td>
                                <td class="num"><?php echo $cell($yr[$partKey] ?? 0); ?></td>
                                <td class="num"><span class="dh-pill"><?php echo $n($count); ?></span></td>
                                <td class="num"><?php echo $h($pct); ?>%</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="p-0 border-0">
                                    <div class="collapse" id="<?php echo $collapseId; ?>">
                                        <div class="dh-detail">
                                            <div class="dh-table-wrap table-responsive">
                                                <table class="dh-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Department / Course</th>
                                                            <th>Level</th>
                                                            <th class="num">Full time</th>
                                                            <th class="num">Part time</th>
                                                            <th class="num">Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    <?php foreach ($depts as $dept): ?>
                                                        <tr class="dh-dept">
                                                            <td colspan="2"><i class="fas fa-building me-2"></i><?php echo $h($dept['department_name']); ?></td>
                                                            <td class="num"><?php echo $n($dept[$fullKey] ?? 0); ?></td>
                                                            <td class="num"><?php echo $n($dept[$partKey] ?? 0); ?></td>
                                                            <td class="num"><?php echo $n($dept[$key]); ?></td>
                                                        </tr>
                                                        <?php foreach ($dept['courses'] as $course): ?>
                                                            <?php if ((int) ($course[$key] ?? 0) < 1 && (int) ($course[$fullKey] ?? 0) < 1 && (int) ($course[$partKey] ?? 0) < 1) { continue; } ?>
                                                            <tr class="dh-course">
                                                                <td><?php echo $h($course['course_name']); ?></td>
                                                                <td><?php echo $h($nvqLabel($course['nvq_level'])); ?></td>
                                                                <td class="num"><?php echo $cell($course[$fullKey] ?? 0); ?></td>
                                                                <td class="num"><?php echo $cell($course[$partKey] ?? 0); ?></td>
                                                                <td class="num"><strong><?php echo $n($course[$key]); ?></strong></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="2">Year total (distinct students)</td>
                                                            <td class="num"><?php echo $n($yr[$fullKey] ?? 0); ?></td>
                                                            <td class="num"><?php echo $n($yr[$partKey] ?? 0); ?></td>
                                                            <td class="num"><?php echo $n($count); ?></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="dh-card">
        <div class="dh-card-head"><h3>Other enrolment</h3><span>Not included above</span></div>
        <div class="table-responsive">
            <table class="dh-table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="num">Students</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($otherStatuses as $label => $count): ?>
                        <tr>
                            <td><?php echo $h($label); ?></td>
                            <td class="num"><?php echo $n($count); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.dh-year-row.is-clickable').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('button')) { return; }
            var btn = row.querySelector('.dh-toggle');
            if (btn) { btn.click(); }
        });
    });
});
</script>
