<?php
/**
 * Staff-focused dashboard for HRO / Admin MA2 / Admin-department duty roles.
 */
$h = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$n = static function ($value) {
    return number_format((int) $value);
};
$breakdown = $staffBreakdown ?? null;
$totals = $breakdown['totals'] ?? [];
$types = $breakdown['types'] ?? [];
$byCategory = $breakdown['by_category'] ?? [];
$staffAll = (int) ($totals['all'] ?? 0);
$canViewStaff = !empty($canViewStaff);
$canManageStaff = !empty($canManageStaff);
$canViewStaffAttendance = !empty($canViewStaffAttendance);
$canManageLeave = !empty($canManageLeave);
$role = (string) ($user_role ?? '');
$roleLabel = $role === 'HRO' ? 'HR Officer' : ($role === 'MA2' ? 'Management Assistant' : 'Staff office');
?>
<style>
.sd { max-width: 980px; margin: 0 auto; color: #1a2b3c; }
.sd-hero {
    background: linear-gradient(135deg, #001f3f 0%, #003366 100%);
    color: #fff; border-radius: 12px; padding: 1.2rem 1.35rem; margin-bottom: 1rem;
    display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;
}
.sd-hero h1 { margin: 0; font-size: 1.35rem; font-weight: 700; letter-spacing: -0.02em; }
.sd-hero p { margin: 0.3rem 0 0; color: rgba(255,255,255,0.78); font-size: 0.88rem; }
.sd-actions { display: flex; flex-wrap: wrap; gap: 0.45rem; }
.sd-actions a {
    display: inline-flex; align-items: center; gap: 0.4rem; min-height: 2.15rem;
    padding: 0 0.9rem; border-radius: 8px; background: #fff; color: #001f3f;
    text-decoration: none; font-size: 0.8rem; font-weight: 700;
}
.sd-actions a.ghost {
    background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(255,255,255,0.25);
}
.sd-kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 1rem; }
.sd-kpi {
    display: block; background: #fff; border: 1px solid #d9e1ec; border-radius: 12px;
    padding: 1rem 1.05rem; text-decoration: none; color: inherit;
    border-top: 3px solid #001f3f; box-shadow: 0 1px 2px rgba(0,31,63,0.05);
}
a.sd-kpi:hover { border-color: #9eb6d8; color: inherit; }
.sd-kpi span { display: block; font-size: 0.7rem; font-weight: 750; letter-spacing: 0.04em; text-transform: uppercase; color: #5f6f82; }
.sd-kpi strong { display: block; margin-top: 0.25rem; font-size: 1.85rem; font-weight: 800; color: #001f3f; font-variant-numeric: tabular-nums; }
.sd-kpi em { display: block; margin-top: 0.2rem; font-style: normal; font-size: 0.78rem; color: #5f6f82; }
.sd-panel {
    background: #fff; border: 1px solid #d9e1ec; border-radius: 12px; overflow: hidden; margin-bottom: 0.9rem;
    box-shadow: 0 1px 2px rgba(0,31,63,0.05);
}
.sd-panel-head {
    display: flex; justify-content: space-between; align-items: baseline; gap: 0.75rem;
    padding: 0.85rem 1rem; border-bottom: 1px solid #eef2f7; background: #fafbfd;
}
.sd-panel-head h2 { margin: 0; font-size: 0.95rem; font-weight: 750; color: #001f3f; }
.sd-panel-head p { margin: 0.1rem 0 0; color: #5f6f82; font-size: 0.78rem; }
.sd table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
.sd th, .sd td { padding: 0.55rem 0.9rem; border-bottom: 1px solid #eef2f7; }
.sd th { background: #f5f8fc; color: #4d5f75; font-size: 0.68rem; font-weight: 750; letter-spacing: 0.04em; text-transform: uppercase; text-align: left; }
.sd .num { text-align: right; font-variant-numeric: tabular-nums; font-weight: 650; }
.sd-empty { margin: 0; padding: 1rem; color: #5f6f82; }
.sd-links { display: grid; grid-template-columns: 1fr 1fr; gap: 0.55rem; padding: 0.9rem 1rem 1rem; }
.sd-links a {
    display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem 0.8rem;
    border: 1px solid #d9e1ec; border-radius: 8px; text-decoration: none; color: #001f3f; font-weight: 700; font-size: 0.84rem;
}
.sd-links a:hover { background: #f5f8fd; border-color: #9eb6d8; }
.sd-links i { width: 1.6rem; text-align: center; color: #003366; }
@media (max-width: 800px) {
    .sd-kpis, .sd-links { grid-template-columns: 1fr; }
}
</style>

<div class="sd">
    <header class="sd-hero">
        <div>
            <h1>Staff dashboard</h1>
            <p><?php echo $h($roleLabel); ?> · <?php echo $h($today ?? ''); ?> · Staff information only</p>
        </div>
        <nav class="sd-actions" aria-label="Quick links">
            <?php if ($canViewStaff): ?>
                <a href="<?php echo APP_URL; ?>/staff"><i class="fas fa-chalkboard-teacher"></i> Staff list</a>
            <?php endif; ?>
            <?php if ($canViewStaffAttendance): ?>
                <a class="ghost" href="<?php echo APP_URL; ?>/attendance/staff-device"><i class="fas fa-id-card"></i> Attendance</a>
            <?php endif; ?>
        </nav>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-warning"><?php echo $h($error); ?></div>
    <?php endif; ?>

    <section class="sd-kpis" aria-label="Staff figures">
        <div class="sd-kpi">
            <span>Working staff</span>
            <strong><?php echo $n($staffAll); ?></strong>
            <em>Currently working</em>
        </div>
        <?php if ($canViewStaff): ?>
            <a class="sd-kpi" href="<?php echo APP_URL; ?>/staff">
                <span>Staff records</span>
                <strong><i class="fas fa-users" style="font-size:1.4rem"></i></strong>
                <em><?php echo $canManageStaff ? 'Add, edit and manage staff' : 'View staff list'; ?></em>
            </a>
        <?php else: ?>
            <div class="sd-kpi">
                <span>Staff records</span>
                <strong>—</strong>
                <em>No staff list access</em>
            </div>
        <?php endif; ?>
        <?php if ($canViewStaffAttendance): ?>
            <a class="sd-kpi" href="<?php echo APP_URL; ?>/attendance/staff-device">
                <span>Staff attendance</span>
                <strong><i class="fas fa-calendar-check" style="font-size:1.4rem"></i></strong>
                <em><?php echo $canManageLeave ? 'Reports, leave and duty records' : 'Attendance reports'; ?></em>
            </a>
        <?php else: ?>
            <div class="sd-kpi">
                <span>Staff attendance</span>
                <strong>—</strong>
                <em>No attendance access</em>
            </div>
        <?php endif; ?>
    </section>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <section class="sd-panel">
                <div class="sd-panel-head">
                    <div>
                        <h2>Staff by type</h2>
                        <p>Working staff only</p>
                    </div>
                </div>
                <?php if ($types === []): ?>
                    <p class="sd-empty">No working staff found.</p>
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
                                <?php foreach ($types as $type): ?>
                                    <tr>
                                        <td><?php echo $h($type); ?></td>
                                        <td class="num"><?php echo $n($totals[$type] ?? 0); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-12 col-lg-5">
            <section class="sd-panel">
                <div class="sd-panel-head">
                    <div>
                        <h2>Quick links</h2>
                        <p>Staff-related pages only</p>
                    </div>
                </div>
                <div class="sd-links">
                    <?php if ($canViewStaff): ?>
                        <a href="<?php echo APP_URL; ?>/staff"><i class="fas fa-list"></i> Open staff list</a>
                    <?php endif; ?>
                    <?php if ($canManageStaff): ?>
                        <a href="<?php echo APP_URL; ?>/staff/create"><i class="fas fa-user-plus"></i> Add staff</a>
                    <?php endif; ?>
                    <?php if ($canViewStaffAttendance): ?>
                        <a href="<?php echo APP_URL; ?>/attendance/staff-device"><i class="fas fa-id-card"></i> Attendance dashboard</a>
                        <a href="<?php echo APP_URL; ?>/attendance/staff-device/month"><i class="fas fa-file-excel"></i> Month report</a>
                    <?php endif; ?>
                    <?php if ($canManageLeave && $canViewStaff): ?>
                        <a href="<?php echo APP_URL; ?>/staff"><i class="fas fa-suitcase"></i> Leave &amp; duty (via staff file)</a>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($byCategory !== []): ?>
            <section class="sd-panel">
                <div class="sd-panel-head">
                    <div>
                        <h2>By category</h2>
                        <p>Top working groups</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="num">Staff</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $shown = 0;
                            foreach ($byCategory as $row):
                                if ($shown >= 8) {
                                    break;
                                }
                                $shown++;
                            ?>
                                <tr>
                                    <td><?php echo $h($row['label'] ?? $row['name'] ?? ''); ?></td>
                                    <td class="num"><?php echo $n($row['total'] ?? $row['all'] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </div>
</div>
