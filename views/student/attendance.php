<?php
$e = static function ($v): string {
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
};
$stats = $stats ?? [
    'attendancePercentage' => 0,
    'presentDays' => 0,
    'absentDays' => 0,
    'holidayDays' => 0,
    'totalDays' => 0,
];
$calendarData = $calendarData ?? [];
$selectedMonth = $selectedMonth ?? date('Y-m');
$prevMonth = $prevMonth ?? date('Y-m', strtotime('-1 month'));
$nextMonth = $nextMonth ?? date('Y-m', strtotime('+1 month'));
?>
<style>
.sa-page {
    --sa-navy: #001f3f;
    --sa-blue: #00478a;
    --sa-line: #e6eaf0;
    --sa-muted: #64748b;
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    box-sizing: border-box;
}
.sa-page *,
.sa-page *::before,
.sa-page *::after { box-sizing: border-box; }

.sa-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .65rem;
    margin-bottom: .85rem;
}
.sa-top h1 {
    margin: 0;
    font-size: clamp(1.1rem, 4vw, 1.35rem);
    font-weight: 700;
    color: var(--sa-navy);
    line-height: 1.25;
    min-width: 0;
}
.sa-top h1 i { color: var(--sa-blue); }
.sa-top .btn { flex-shrink: 0; }

.sa-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .55rem;
    margin-bottom: .85rem;
}
.sa-stat {
    background: #fff;
    border: 1px solid var(--sa-line);
    border-radius: 10px;
    border-left: 3px solid var(--sa-navy);
    padding: .7rem .55rem;
    text-align: center;
    min-width: 0;
}
.sa-stat .n {
    font-size: clamp(1.05rem, 4vw, 1.55rem);
    font-weight: 700;
    color: var(--sa-navy);
    line-height: 1.15;
}
.sa-stat .l {
    margin-top: .2rem;
    font-size: .65rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: var(--sa-muted);
    line-height: 1.2;
}
.sa-stat.ok .n { color: #198754; }
.sa-stat.bad .n { color: #dc3545; }
.sa-stat.warn .n { color: #d97706; }
.sa-stat.blue .n { color: #0d6efd; }

.sa-cal {
    background: #fff;
    border: 1px solid var(--sa-line);
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: .85rem;
    box-shadow: 0 1px 4px rgba(0, 31, 63, .05);
}
.sa-cal-head {
    background: linear-gradient(120deg, var(--sa-navy), var(--sa-blue));
    color: #fff;
    padding: .9rem 1rem;
    display: grid;
    gap: .75rem;
}
.sa-cal-head h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    line-height: 1.25;
}
.sa-cal-head small { opacity: .85; font-size: .78rem; }
.sa-nav {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: .4rem;
}
.sa-nav .btn {
    width: 100%;
    justify-content: center;
    white-space: nowrap;
    font-size: .8rem;
    padding: .35rem .45rem;
}

.sa-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    width: 100%;
}
.sa-wd {
    background: #f8fafc;
    border-bottom: 1px solid var(--sa-line);
    border-right: 1px solid #eef2f7;
    text-align: center;
    font-size: .68rem;
    font-weight: 700;
    color: #475569;
    padding: .45rem .1rem;
    text-transform: uppercase;
}
.sa-wd:nth-child(7n),
.sa-cell:nth-child(7n) { border-right: 0; }

.sa-cell {
    min-width: 0;
    min-height: 4.5rem;
    border-right: 1px solid #eef2f7;
    border-bottom: 1px solid #eef2f7;
    padding: .32rem .12rem .4rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    gap: .18rem;
}
.sa-cell.today { box-shadow: inset 0 0 0 2px var(--sa-blue); }
.sa-cell.empty { background: #fff; }
.sa-cell.weekend { background: #f8fafc; }
.sa-cell.present-finger,
.sa-cell.present-manual { background: #ecfdf5; }
.sa-cell.ongoing { background: #fff4e5; }
.sa-cell.absent-finger,
.sa-cell.absent-manual { background: #fef2f2; }
.sa-cell.holiday { background: #fffbeb; }

.sa-num {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 1.7rem;
    height: 1.15rem;
    font-variant-numeric: tabular-nums;
    font-size: .78rem;
    font-weight: 750;
    color: #0f172a;
    line-height: 1;
}
.sa-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 1.2rem;
    height: 1.2rem;
    font-size: 1.05rem;
    line-height: 1;
}
.sa-icon.present { color: #198754; }
.sa-icon.absent { color: #dc3545; }
.sa-icon.holiday { color: #d97706; }
.sa-icon.ongoing { color: #c2410c; }
.sa-times {
    font-size: .58rem;
    font-variant-numeric: tabular-nums;
    color: var(--sa-muted);
    text-align: center;
    line-height: 1.2;
    max-width: 100%;
    overflow-wrap: anywhere;
}
.sa-punches {
    display: none;
    margin: 0;
    padding: .15rem .85rem .35rem;
    list-style: none;
    border-top: 1px solid #eef2f7;
}
.sa-punches li {
    display: grid;
    grid-template-columns: 3.7rem minmax(0, 1fr) 5.5rem;
    gap: .3rem .6rem;
    align-items: center;
    padding: .55rem .05rem;
    border-bottom: 1px solid #eef2f6;
}
.sa-punches li:last-child { border-bottom: 0; }
.sa-punches .when {
    display: grid;
    grid-template-columns: 1.85rem 1.45rem;
    align-items: baseline;
    column-gap: .15rem;
}
.sa-punches .wd {
    font-size: .66rem;
    font-weight: 700;
    letter-spacing: .03em;
    text-transform: uppercase;
    color: var(--sa-muted);
}
.sa-punches .dn {
    font-variant-numeric: tabular-nums;
    font-size: .95rem;
    font-weight: 800;
    text-align: right;
    line-height: 1;
    color: #0f172a;
}
.sa-punches .io {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .25rem .4rem;
    align-items: baseline;
    min-width: 0;
}
.sa-punches .punch {
    display: grid;
    grid-template-columns: 1.45rem minmax(2.55rem, 1fr);
    align-items: baseline;
    column-gap: .15rem;
}
.sa-punches .punch em {
    font-style: normal;
    font-size: .62rem;
    font-weight: 750;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--sa-muted);
}
.sa-punches .punch b {
    font-variant-numeric: tabular-nums;
    font-size: .86rem;
    font-weight: 750;
    letter-spacing: 0;
}
.sa-punches .io.manual {
    display: flex;
    align-items: center;
    font-size: .78rem;
    font-weight: 750;
    color: #0369a1;
}
.sa-manual {
    font-size: .58rem;
    font-weight: 750;
    color: #0369a1;
    text-align: center;
    line-height: 1.1;
}
.sa-punches .tag {
    justify-self: stretch;
    text-align: center;
    font-size: .64rem;
    font-weight: 750;
    letter-spacing: .03em;
    text-transform: uppercase;
    padding: .2rem .35rem;
    border-radius: 999px;
    background: #eef0f3;
    color: #5f6b76;
}
.sa-punches .tag.present { background: #d1fae5; color: #047857; }
.sa-punches .tag.absent { background: #fee2e2; color: #b91c1c; }
.sa-punches .tag.ongoing { background: #ffedd5; color: #c2410c; }
.sa-punches .tag.holiday { background: #fef3c7; color: #92400e; }
.sa-legend {
    background: #fff;
    border: 1px solid var(--sa-line);
    border-radius: 12px;
    padding: .9rem 1rem;
}
.sa-legend h3 {
    margin: 0 0 .65rem;
    font-size: .9rem;
    font-weight: 700;
    color: var(--sa-navy);
}
.sa-legend-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .65rem .75rem;
}
.sa-legend-item {
    display: flex;
    align-items: flex-start;
    gap: .5rem;
    min-width: 0;
}
.sa-legend-item i {
    margin-top: .1rem;
    flex-shrink: 0;
}
.sa-legend-item strong {
    display: block;
    font-size: .8rem;
    color: #0f172a;
}
.sa-legend-item span {
    display: block;
    font-size: .7rem;
    color: var(--sa-muted);
    line-height: 1.3;
}

@media (min-width: 768px) {
    .sa-cal-head {
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
    }
    .sa-nav { width: auto; }
    .sa-cell { min-height: 5.2rem; padding: .4rem .2rem .45rem; }
    .sa-num { font-size: .86rem; }
    .sa-icon { font-size: 1.15rem; width: 1.3rem; height: 1.3rem; }
    .sa-times { font-size: .62rem; }
    .sa-legend-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

@media (max-width: 575.98px) {
    .sa-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .45rem; }
    .sa-stat { padding: .55rem .4rem; border-radius: 8px; }
    .sa-stat .l { font-size: .6rem; }
    .sa-cal { border-radius: 10px; }
    .sa-cal-head { padding: .75rem .8rem; }
    .sa-cal-head h2 { font-size: .98rem; }
    .sa-wd { font-size: .58rem; padding: .35rem 0; }
    .sa-cell {
        min-height: 3.35rem;
        padding: .28rem .06rem .32rem;
        gap: .12rem;
    }
    .sa-num { font-size: .72rem; height: 1rem; }
    .sa-icon { font-size: .95rem; width: 1.05rem; height: 1.05rem; }
    .sa-times,
    .sa-manual { display: none; }
    .sa-punches { display: block; }
    .sa-legend { padding: .75rem .8rem; }
    .sa-top .btn { width: 100%; }
    .sa-top { align-items: stretch; }
}

@media (max-width: 359.98px) {
    .sa-punches { padding-left: .7rem; padding-right: .7rem; }
    .sa-punches li {
        grid-template-columns: 3.5rem minmax(0, 1fr);
        grid-template-areas: "when tag" "io io";
        row-gap: .28rem;
    }
    .sa-punches .when { grid-area: when; }
    .sa-punches .io { grid-area: io; }
    .sa-punches .tag { grid-area: tag; justify-self: end; width: auto; min-width: 4.6rem; }
}

@media (min-width: 1100px) {
    .sa-page { max-width: 1080px; margin-left: auto; margin-right: auto; }
}
</style>

<div class="sa-page">
    <div class="sa-top">
        <h1><i class="fas fa-calendar-check me-2" aria-hidden="true"></i>My Attendance</h1>
        <a href="<?php echo APP_URL; ?>/student/dashboard" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Dashboard
        </a>
    </div>

    <div class="sa-stats">
        <div class="sa-stat blue">
            <div class="n"><?php echo $e($stats['attendancePercentage']); ?>%</div>
            <div class="l">Rate</div>
        </div>
        <div class="sa-stat ok">
            <div class="n"><?php echo (int) $stats['presentDays']; ?></div>
            <div class="l">Present</div>
        </div>
        <div class="sa-stat bad">
            <div class="n"><?php echo (int) $stats['absentDays']; ?></div>
            <div class="l">Absent</div>
        </div>
        <div class="sa-stat warn">
            <div class="n"><?php echo (int) $stats['holidayDays']; ?></div>
            <div class="l">Holiday</div>
        </div>
    </div>

    <div class="sa-cal">
        <div class="sa-cal-head">
            <div>
                <h2><?php echo $e(date('F Y', strtotime($selectedMonth . '-01'))); ?></h2>
                <small>Working days counted: <?php echo (int) $stats['totalDays']; ?></small>
            </div>
            <div class="sa-nav">
                <a href="?month=<?php echo $e($prevMonth); ?>" class="btn btn-light btn-sm"><i class="fas fa-chevron-left"></i></a>
                <a href="?month=<?php echo $e(date('Y-m')); ?>" class="btn btn-light btn-sm">Today</a>
                <a href="?month=<?php echo $e($nextMonth); ?>" class="btn btn-light btn-sm"><i class="fas fa-chevron-right"></i></a>
            </div>
        </div>

        <div class="sa-grid" aria-label="Attendance calendar">
            <?php foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $i => $wd): ?>
                <div class="sa-wd" title="<?php echo $e(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$i]); ?>"><?php echo $e($wd); ?></div>
            <?php endforeach; ?>

            <?php
            $punchRows = [];
            $clock = static function (string $value): string {
                $value = trim($value);
                if ($value === '') {
                    return '';
                }
                if (preg_match('/^(\d{1,2}:\d{2})/', $value, $match)) {
                    return $match[1];
                }
                return $value;
            };
            foreach ($calendarData as $week): ?>
                <?php foreach ($week as $dayData): ?>
                    <?php
                    $day = $dayData['day'] ?? null;
                    $date = $dayData['date'] ?? null;
                    $status = $dayData['status'] ?? null;
                    $isWeekend = !empty($dayData['isWeekend']);
                    $source = $dayData['source'] ?? null;
                    $timeIn = trim((string) ($dayData['time_in'] ?? ''));
                    $timeOut = trim((string) ($dayData['time_out'] ?? ''));
                    $label = trim((string) ($dayData['label'] ?? ''));

                    $todayYmd = date('Y-m-d');
                    $cellClass = 'empty';
                    $icon = '';
                    $iconClass = '';
                    $statusText = $label !== '' ? $label : 'No record';

                    if ($day === null) {
                        $cellClass = 'empty';
                        $statusText = '';
                    } elseif ($isWeekend || $status === 'weekend') {
                        $cellClass = 'weekend';
                        $statusText = 'Weekend';
                    } elseif ($status === 'present') {
                        $cellClass = $source === 'manual' ? 'present-manual' : 'present-finger';
                        $icon = 'fa-check-circle';
                        $iconClass = 'present';
                        $statusText = $source === 'manual' ? 'Present (manual)' : 'Present (finger)';
                    } elseif ($status === 'ongoing') {
                        $cellClass = 'ongoing';
                        $icon = 'fa-hourglass-half';
                        $iconClass = 'ongoing';
                        $statusText = 'Waiting for end';
                    } elseif ($status === 'absent') {
                        $cellClass = $source === 'manual' ? 'absent-manual' : 'absent-finger';
                        $icon = 'fa-times-circle';
                        $iconClass = 'absent';
                        $statusText = $label !== '' ? $label : ($source === 'manual' ? 'Absent (manual)' : 'Absent (finger)');
                    } elseif ($status === 'holiday') {
                        $cellClass = 'holiday';
                        $icon = 'fa-star';
                        $iconClass = 'holiday';
                        $statusText = 'Holiday';
                    }

                    $titleParts = [];
                    if ($date) {
                        $titleParts[] = date('D, j M Y', strtotime($date));
                    }
                    if ($statusText !== '') {
                        $titleParts[] = $statusText;
                    }
                    $inShort = $clock($timeIn);
                    $outShort = $clock($timeOut);
                    $manualOnly = $day !== null && !$isWeekend && $source === 'manual' && $inShort === '' && $outShort === '' && in_array($status, ['present', 'absent', 'holiday'], true);
                    if (!$isWeekend && ($inShort !== '' || $outShort !== '')) {
                        $titleParts[] = 'In ' . ($inShort !== '' ? $inShort : '—') . ' / Out ' . ($outShort !== '' ? $outShort : '—');
                    } elseif ($manualOnly) {
                        $titleParts[] = 'Manual marking';
                    }
                    $title = implode(' · ', $titleParts);
                    if ($date === $todayYmd) {
                        $cellClass .= ' today';
                    }
                    if ($day !== null && !$isWeekend && ($inShort !== '' || $outShort !== '' || $manualOnly)) {
                        $tag = '';
                        $tagClass = '';
                        if ($status === 'present') {
                            $tag = 'Present';
                            $tagClass = 'present';
                        } elseif ($status === 'ongoing') {
                            $tag = 'Waiting';
                            $tagClass = 'ongoing';
                        } elseif ($status === 'absent') {
                            $tag = 'Absent';
                            $tagClass = 'absent';
                        } elseif ($status === 'holiday') {
                            $tag = 'Holiday';
                            $tagClass = 'holiday';
                        }
                        $punchRows[] = [
                            'weekday' => date('D', strtotime((string) $date)),
                            'day' => (int) $day,
                            'in' => $inShort,
                            'out' => $outShort,
                            'manual' => $manualOnly,
                            'tag' => $tag,
                            'tagClass' => $tagClass,
                        ];
                    }
                    ?>
                    <div class="sa-cell <?php echo $e($cellClass); ?>" title="<?php echo $e($title); ?>">
                        <?php if ($day !== null): ?>
                            <div class="sa-num"><?php echo (int) $day; ?></div>
                            <div class="sa-icon <?php echo $e($iconClass); ?>"><?php if ($icon !== ''): ?><i class="fas <?php echo $e($icon); ?>" aria-hidden="true"></i><?php endif; ?></div>
                            <?php if (!$isWeekend && ($inShort !== '' || $outShort !== '')): ?>
                                <div class="sa-times"><?php echo $e(($inShort !== '' ? $inShort : '—') . '–' . ($outShort !== '' ? $outShort : '—')); ?></div>
                            <?php elseif ($manualOnly): ?>
                                <div class="sa-manual">Manual</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($punchRows !== []): ?>
            <ol class="sa-punches" aria-label="In and out times this month">
                <?php foreach ($punchRows as $row): ?>
                    <li>
                        <span class="when"><span class="wd"><?php echo $e($row['weekday']); ?></span><span class="dn"><?php echo (int) $row['day']; ?></span></span>
                        <?php if (!empty($row['manual'])): ?>
                            <span class="io manual">Manual marking</span>
                        <?php else: ?>
                        <span class="io">
                            <span class="punch"><em>In</em><b><?php echo $e($row['in'] !== '' ? $row['in'] : '—'); ?></b></span>
                            <span class="punch"><em>Out</em><b><?php echo $e($row['out'] !== '' ? $row['out'] : '—'); ?></b></span>
                        </span>
                        <?php endif; ?>
                        <?php if ($row['tag'] !== ''): ?><span class="tag <?php echo $e($row['tagClass']); ?>"><?php echo $e($row['tag']); ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>

    <div class="sa-legend">
        <h3>Legend</h3>
        <div class="sa-legend-grid">
            <div class="sa-legend-item">
                <i class="fas fa-check-circle text-success" aria-hidden="true"></i>
                <div><strong>Present</strong><span>Marked present</span></div>
            </div>
            <div class="sa-legend-item">
                <i class="fas fa-times-circle text-danger" aria-hidden="true"></i>
                <div><strong>Absent</strong><span>Marked absent</span></div>
            </div>
            <div class="sa-legend-item">
                <i class="fas fa-hourglass-half" style="color:#c2410c;" aria-hidden="true"></i>
                <div><strong>Waiting for end</strong><span>Morning finger, day still open</span></div>
            </div>
            <div class="sa-legend-item">
                <i class="fas fa-star" style="color:#d97706;" aria-hidden="true"></i>
                <div><strong>Holiday</strong><span>Not counted</span></div>
            </div>
            <div class="sa-legend-item">
                <i class="fas fa-circle" style="color:#0369a1;font-size:.7rem;" aria-hidden="true"></i>
                <div><strong>Manual marking</strong><span>No fingerprint, changed by staff</span></div>
            </div>
        </div>
    </div>
</div>
