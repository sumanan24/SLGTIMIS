<?php
/**
 * Dashboard section: Following, then Internship, then Completed, then full time and part time.
 * Uses $h, $n from views/dashboard/index.php.
 */
$yearRows = $yearWiseStudents ?? [];
$nvqLabel = function ($level) {
    return $level === 'BRI' ? 'Bridging' : ($level !== '' ? 'NVQ ' . $level : '—');
};
$dash = '<span class="dh-muted">–</span>';

$statusBlocks = [
    [
        'key' => 'following',
        'title' => 'Following',
        'tone' => 'tone-green',
        'icon' => 'fa-book-reader',
        'note' => 'Students currently studying. Open a year for departments and courses.',
        'total' => (int) ($enrollStatusCounts['Following'] ?? 0),
    ],
    [
        'key' => 'internship',
        'title' => 'Internship',
        'tone' => 'tone-amber',
        'icon' => 'fa-briefcase',
        'note' => 'Students on training. Open a year for departments and courses.',
        'total' => (int) ($enrollStatusCounts['Internship'] ?? 0),
    ],
    [
        'key' => 'completed',
        'title' => 'Completed',
        'tone' => 'tone-teal',
        'icon' => 'fa-graduation-cap',
        'note' => 'Finished students. They are not included in the current student total.',
        'total' => (int) ($enrollStatusCounts['Completed'] ?? 0),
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
            <p>Following, then internship, then completed, then full time and part time.</p>
        </div>
        <a class="dh-link" href="<?php echo APP_URL; ?>/students">Open students list <i class="fas fa-arrow-right ms-1"></i></a>
    </div>

    <?php foreach ($statusBlocks as $block): ?>
        <?php
            $key = $block['key'];
            $blockYears = [];
            $yearSum = 0;
            foreach ($yearRows as $yr) {
                $count = (int) ($yr[$key] ?? 0);
                if ($count > 0) {
                    $blockYears[] = $yr;
                    $yearSum += $count;
                }
            }
        ?>
        <div class="dh-card <?php echo $h($block['tone']); ?>" style="margin-bottom:1rem">
            <div class="dh-card-head">
                <h3><i class="fas <?php echo $h($block['icon']); ?> me-2"></i><?php echo $h($block['title']); ?></h3>
                <span><?php echo $n($block['total']); ?> students · counted once across all years</span>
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
                                <th class="num">Students</th>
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
                                    if ((int) ($dept[$key] ?? 0) > 0) {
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
                                <td class="num"><span class="dh-pill"><?php echo $n($count); ?></span></td>
                                <td class="num"><?php echo $h($pct); ?>%</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="p-0 border-0">
                                    <div class="collapse" id="<?php echo $collapseId; ?>">
                                        <div class="dh-detail">
                                            <div class="dh-table-wrap table-responsive">
                                                <table class="dh-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Department / Course</th>
                                                            <th>Level</th>
                                                            <th class="num"><?php echo $h($block['title']); ?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    <?php foreach ($depts as $dept): ?>
                                                        <tr class="dh-dept">
                                                            <td colspan="2"><i class="fas fa-building me-2"></i><?php echo $h($dept['department_name']); ?></td>
                                                            <td class="num"><?php echo $n($dept[$key]); ?></td>
                                                        </tr>
                                                        <?php foreach ($dept['courses'] as $course): ?>
                                                            <?php if ((int) ($course[$key] ?? 0) < 1) { continue; } ?>
                                                            <tr class="dh-course">
                                                                <td><?php echo $h($course['course_name']); ?></td>
                                                                <td><?php echo $h($nvqLabel($course['nvq_level'])); ?></td>
                                                                <td class="num"><strong><?php echo $n($course[$key]); ?></strong></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="2">Year total (distinct students)</td>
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

    <?php
        $modeYears = [];
        foreach ($yearRows as $yr) {
            if ((int) ($yr['full_time'] ?? 0) > 0 || (int) ($yr['part_time'] ?? 0) > 0) {
                $modeYears[] = $yr;
            }
        }
        $fullTotal = (int) ($studyModeTotals['full_time'] ?? 0);
        $partTotal = (int) ($studyModeTotals['part_time'] ?? 0);
    ?>
    <div class="dh-card tone-indigo" style="margin-bottom:1rem">
        <div class="dh-card-head">
            <h3><i class="fas fa-clock me-2"></i>Full time and part time</h3>
            <span><?php echo $n($fullTotal); ?> full time · <?php echo $n($partTotal); ?> part time</span>
        </div>
        <p class="px-3 mb-2" style="color:#64748b;font-size:0.82rem">Current students only: Following and Internship. A student in both modes is counted in both figures.</p>
        <?php if ($modeYears === []): ?>
            <p class="dh-empty"><i class="fas fa-clock"></i>No full time or part time students.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="dh-table">
                    <thead>
                        <tr>
                            <th>Academic year</th>
                            <th class="num">Full time</th>
                            <th class="num">Part time</th>
                            <th class="num">Current total</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($modeYears as $i => $yr): ?>
                        <?php $collapseId = 'dhMode' . $i; ?>
                        <tr class="dh-year-row is-clickable">
                            <td>
                                <button type="button" class="dh-toggle" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapseId; ?>" aria-expanded="false" aria-controls="<?php echo $collapseId; ?>">
                                    <?php echo $h($yr['academic_year']); ?>
                                </button>
                            </td>
                            <td class="num"><?php echo (int) $yr['full_time'] > 0 ? '<span class="dh-pill tone-indigo">' . $n($yr['full_time']) . '</span>' : $dash; ?></td>
                            <td class="num"><?php echo (int) $yr['part_time'] > 0 ? '<span class="dh-pill tone-cyan">' . $n($yr['part_time']) . '</span>' : $dash; ?></td>
                            <td class="num"><span class="dh-pill tone-blue"><?php echo $n($yr['total']); ?></span></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="p-0 border-0">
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
                                                        <th class="num">Current total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <?php foreach ($yr['departments'] as $dept): ?>
                                                    <?php if ((int) $dept['full_time'] < 1 && (int) $dept['part_time'] < 1) { continue; } ?>
                                                    <tr class="dh-dept">
                                                        <td colspan="2"><i class="fas fa-building me-2"></i><?php echo $h($dept['department_name']); ?></td>
                                                        <td class="num"><?php echo $n($dept['full_time']); ?></td>
                                                        <td class="num"><?php echo $n($dept['part_time']); ?></td>
                                                        <td class="num"><?php echo $n($dept['total']); ?></td>
                                                    </tr>
                                                    <?php foreach ($dept['courses'] as $course): ?>
                                                        <?php if ((int) $course['full_time'] < 1 && (int) $course['part_time'] < 1) { continue; } ?>
                                                        <tr class="dh-course">
                                                            <td><?php echo $h($course['course_name']); ?></td>
                                                            <td><?php echo $h($nvqLabel($course['nvq_level'])); ?></td>
                                                            <td class="num"><?php echo (int) $course['full_time'] > 0 ? $n($course['full_time']) : $dash; ?></td>
                                                            <td class="num"><?php echo (int) $course['part_time'] > 0 ? $n($course['part_time']) : $dash; ?></td>
                                                            <td class="num"><strong><?php echo $n($course['total']); ?></strong></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="2">Year total (distinct students)</td>
                                                        <td class="num"><?php echo $n($yr['full_time']); ?></td>
                                                        <td class="num"><?php echo $n($yr['part_time']); ?></td>
                                                        <td class="num"><?php echo $n($yr['total']); ?></td>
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
