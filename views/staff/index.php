<?php
$h = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$canManageStaff = !empty($canManageStaff);
$canOpenPersonalFile = !empty($canOpenPersonalFile);
$search = (string) ($search ?? '');
$filters = $filters ?? ['status' => '', 'position' => '', 'staff_type' => '', 'department_id' => ''];
$status = (string) ($filters['status'] ?? '');
$position = (string) ($filters['position'] ?? '');
$staffType = (string) ($filters['staff_type'] ?? '');
$departmentId = (string) ($filters['department_id'] ?? '');
$lockedDepartmentId = (string) ($lockedDepartmentId ?? '');
$departments = $departments ?? [];
$positionOptions = $positionOptions ?? [];
$staffTypes = $staffTypes ?? ['Permanent', 'On Contract', 'Visiting Lecturer'];
$staff = $staff ?? [];
$total = (int) ($total ?? 0);
$currentPage = max(1, (int) ($currentPage ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$showActions = $canManageStaff || $canOpenPersonalFile;
$hasActiveFilters = $search !== '' || $status !== '' || $position !== '' || $staffType !== '' || $departmentId !== '';

$initials = static function ($name) {
    $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) {
        return '?';
    }
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
};
$queryBase = array_filter([
    'search' => $search,
    'status' => $status,
    'position' => $position,
    'staff_type' => $staffType,
    'department_id' => $departmentId,
], static function ($v) {
    return $v !== '' && $v !== null;
});
$pageUrl = static function ($page) use ($queryBase) {
    $q = $queryBase;
    $q['page'] = (int) $page;
    return '?' . http_build_query($q);
};
$perPage = 20;
$firstShown = ($currentPage - 1) * $perPage + 1;
?>
<style>
.sti {
    --sti-text: #0f172a;
    --sti-muted: #64748b;
    --sti-border: #e2e8f0;
    --sti-soft: #f8fafc;
    --sti-navy: #001f3f;
    --sti-accent: #0d6efd;
    max-width: 1600px;
}
.sti-head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1rem;
}
.sti-title { font-size: 1.3rem; font-weight: 700; color: var(--sti-text); margin: 0 0 0.2rem; line-height: 1.3; }
.sti-title i { color: var(--sti-navy); }
.sti-lead { margin: 0; font-size: 0.875rem; color: var(--sti-muted); }
.sti-head .btn {
    flex-shrink: 0; min-height: 40px; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap;
}

.sti-panel { background: #fff; border: 1px solid var(--sti-border); border-radius: 0.75rem; overflow: hidden; margin-bottom: 0.9rem; }
.sti-panel-head {
    display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;
    padding: 0.8rem 1rem; border-bottom: 1px solid var(--sti-border); background: var(--sti-soft);
}
.sti-panel-head h2 { margin: 0; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; color: var(--sti-navy); }
.sti-count {
    font-size: 0.8rem; font-weight: 700; color: #475569; background: #fff;
    border: 1px solid var(--sti-border); border-radius: 999px; padding: 0.28rem 0.75rem; white-space: nowrap;
}

.sti-filters { padding: 1rem 1rem 0.85rem; }
.sti-filters .row { --bs-gutter-x: 0.75rem; --bs-gutter-y: 0.75rem; }
.sti-field label {
    display: block; margin-bottom: 0.28rem; font-size: 0.72rem; font-weight: 750;
    letter-spacing: 0.04em; text-transform: uppercase; color: var(--sti-muted);
}
.sti-field .form-control,
.sti-field .form-select {
    min-height: 40px; border-radius: 8px; border-color: #cbd5e1; font-size: 0.875rem;
}
.sti-field .form-control:focus,
.sti-field .form-select:focus {
    border-color: var(--sti-navy); box-shadow: 0 0 0 3px rgba(0, 31, 63, 0.12);
}
.sti-search-field { position: relative; }
.sti-search-field i {
    position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%);
    color: #94a3b8; font-size: 0.85rem; pointer-events: none;
}
.sti-search-field .form-control { padding-left: 2.35rem; }
.sti-filter-foot {
    display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;
    margin-top: 0.85rem; padding-top: 0.85rem; border-top: 1px solid #eef2f7;
}
.sti-filter-foot .sti-hint { margin: 0; font-size: 0.8rem; color: var(--sti-muted); }
.sti-filter-foot .btn {
    min-height: 38px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-weight: 650;
}

.sti-chips { display: flex; flex-wrap: wrap; gap: 0.4rem; padding: 0 1rem 0.85rem; }
.sti-chip-filter {
    display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.28rem 0.65rem;
    border-radius: 999px; background: #eef3f8; color: var(--sti-navy); font-size: 0.76rem; font-weight: 700;
}
.sti-chip-filter a { color: #64748b; text-decoration: none; line-height: 1; }
.sti-chip-filter a:hover { color: #b91c1c; }

.sti-table { width: 100%; margin: 0; table-layout: fixed; border-collapse: collapse; }
.sti-table thead th {
    padding: 0.7rem 1rem; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;
    color: var(--sti-muted); background: #fff; border-bottom: 1px solid var(--sti-border); white-space: nowrap; text-align: left; vertical-align: middle;
}
.sti-table tbody td {
    padding: 0.75rem 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9;
    font-size: 0.875rem; color: var(--sti-text); overflow: hidden;
}
.sti-table tbody tr:last-child td { border-bottom: 0; }
.sti-table tbody tr:hover td { background: #f8fafc; }
.sti-table col.c-no { width: 56px; }
.sti-table col.c-person { width: auto; }
.sti-table col.c-finger { width: 100px; }
.sti-table col.c-dept { width: 18%; }
.sti-table col.c-pos { width: 16%; }
.sti-table col.c-type { width: 120px; }
.sti-table col.c-status { width: 120px; }
.sti-table col.c-actions { width: 104px; }
.sti-table th.c-no, .sti-table td.c-no { text-align: center; color: var(--sti-muted); font-variant-numeric: tabular-nums; }
.sti-table th.c-actions, .sti-table td.c-actions { text-align: right; }

.sti-person { display: flex; align-items: center; gap: 0.75rem; min-width: 0; }
.sti-avatar {
    flex: 0 0 38px; width: 38px; height: 38px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    background: #e8eef6; color: #001f3f; font-size: 0.8rem; font-weight: 700;
}
.sti-person-text { min-width: 0; line-height: 1.3; }
.sti-name { display: block; font-weight: 600; color: var(--sti-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sti-sub { display: block; font-size: 0.78rem; color: var(--sti-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sti-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
.sti-muted { color: #94a3b8; }
.sti-tag {
    display: inline-block; max-width: 100%; padding: 0.2rem 0.55rem; border-radius: 6px;
    background: #f1f5f9; color: #334155; font-size: 0.8rem; font-weight: 500;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: middle;
}
.sti-pos {
    display: inline-block; max-width: 100%; padding: 0.2rem 0.55rem; border-radius: 6px;
    background: #eef3f8; color: #0b4a8f; font-size: 0.8rem; font-weight: 600;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: middle;
}
.sti-status {
    display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.2rem 0.65rem;
    border-radius: 999px; font-size: 0.75rem; font-weight: 600; white-space: nowrap;
}
.sti-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.sti-status.is-working { background: #dcfce7; color: #166534; }
.sti-status.is-other { background: #fef3c7; color: #92400e; }

.sti-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: 0.35rem; }
.sti-actions .btn {
    width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px;
}

.sti-foot {
    display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;
    padding: 0.8rem 1rem; border-top: 1px solid var(--sti-border); background: var(--sti-soft);
    font-size: 0.8125rem; color: var(--sti-muted);
}
.sti-foot .pagination { margin: 0; flex-wrap: wrap; }
.sti-foot .page-link { min-width: 34px; text-align: center; }
.sti-empty { text-align: center; padding: 3rem 1rem; color: var(--sti-muted); }
.sti-empty i { font-size: 2rem; color: #cbd5e1; margin-bottom: 0.75rem; display: block; }
.sti-empty p { margin: 0 0 1rem; }

@media (max-width: 1199.98px) {
    .sti-table col.c-finger, .sti-table th.c-finger, .sti-table td.c-finger { display: none; }
}
@media (max-width: 991.98px) {
    .sti-table col.c-type, .sti-table th.c-type, .sti-table td.c-type { display: none; }
}
@media (max-width: 767.98px) {
    .sti.container-fluid { padding-left: 0.75rem !important; padding-right: 0.75rem !important; }
    .sti-head { align-items: stretch; flex-direction: column; }
    .sti-head .btn { width: 100%; }
    .sti-filter-foot { flex-direction: column; align-items: stretch; }
    .sti-filter-foot .d-flex { width: 100%; }
    .sti-filter-foot .btn { flex: 1; }
    .sti-table, .sti-table tbody, .sti-table tr, .sti-table td { display: block; width: 100%; }
    .sti-table colgroup, .sti-table thead { display: none; }
    .sti-table tbody tr { padding: 0.85rem 1rem; border-bottom: 1px solid var(--sti-border); }
    .sti-table tbody tr:last-child { border-bottom: 0; }
    .sti-table tbody td, .sti-table tbody tr:hover td { padding: 0.3rem 0; border: 0; background: transparent; }
    .sti-table td.c-no { display: none; }
    .sti-table td.c-person { padding-bottom: 0.6rem; }
    .sti-table td.c-finger, .sti-table td.c-dept, .sti-table td.c-pos, .sti-table td.c-type, .sti-table td.c-status {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem; text-align: right;
    }
    .sti-table td[data-label]::before {
        content: attr(data-label); flex: 0 0 auto; font-size: 0.7rem; font-weight: 700;
        letter-spacing: 0.05em; text-transform: uppercase; color: var(--sti-muted); text-align: left;
    }
    .sti-table td.c-actions { padding-top: 0.6rem; text-align: left; }
    .sti-table td.c-actions::before { display: none; }
    .sti-actions { width: 100%; justify-content: flex-start; }
    .sti-actions .btn { flex: 1 1 0; width: auto; height: 40px; }
    .sti-foot { flex-direction: column; align-items: stretch; text-align: center; }
    .sti-foot .pagination { justify-content: center; }
}
</style>

<div class="container-fluid px-4 py-3 sti">
    <div class="sti-head">
        <div>
            <h1 class="sti-title"><i class="fas fa-chalkboard-teacher me-2"></i>Staff</h1>
            <p class="sti-lead">Find staff by name, department, position, type or status.</p>
        </div>
        <?php if ($canManageStaff): ?>
            <a href="<?php echo APP_URL; ?>/staff/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Add Staff
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            <?php echo $h($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
            <?php echo $h($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="sti-panel">
        <div class="sti-panel-head">
            <h2><i class="fas fa-sliders-h me-2"></i>Filters</h2>
            <span class="sti-count"><?php echo number_format($total); ?> member<?php echo $total === 1 ? '' : 's'; ?></span>
        </div>
        <form method="GET" action="<?php echo APP_URL; ?>/staff" class="sti-filters">
            <div class="row">
                <div class="col-12 col-lg-4 sti-field">
                    <label for="search">Search</label>
                    <div class="sti-search-field">
                        <i class="fas fa-search"></i>
                        <input type="text" id="search" name="search" class="form-control"
                               placeholder="Name, ID, finger no, email or NIC"
                               value="<?php echo $h($search); ?>" autocomplete="off">
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 sti-field">
                    <label for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All</option>
                        <option value="Working" <?php echo $status === 'Working' ? 'selected' : ''; ?>>Working</option>
                        <option value="Resigned" <?php echo $status === 'Resigned' ? 'selected' : ''; ?>>Resigned</option>
                        <option value="Terminated" <?php echo $status === 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2 sti-field">
                    <label for="staff_type">Type</label>
                    <select class="form-select" id="staff_type" name="staff_type">
                        <option value="">All</option>
                        <?php foreach ($staffTypes as $typeOpt): ?>
                            <option value="<?php echo $h($typeOpt); ?>" <?php echo $staffType === $typeOpt ? 'selected' : ''; ?>>
                                <?php echo $h($typeOpt); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($lockedDepartmentId === ''): ?>
                <div class="col-6 col-md-4 col-lg-2 sti-field">
                    <label for="department_id">Department</label>
                    <select class="form-select" id="department_id" name="department_id">
                        <option value="">All</option>
                        <?php foreach ($departments as $deptCode => $deptName): ?>
                            <option value="<?php echo $h($deptCode); ?>" <?php echo $departmentId === (string) $deptCode ? 'selected' : ''; ?>>
                                <?php echo $h($deptName); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-6 col-md-4 col-lg-2 sti-field">
                    <label for="position">Position</label>
                    <select class="form-select" id="position" name="position">
                        <option value="">All</option>
                        <?php foreach ($positionOptions as $posCode => $posName): ?>
                            <option value="<?php echo $h($posCode); ?>" <?php echo $position === (string) $posCode ? 'selected' : ''; ?>>
                                <?php echo $h($posName); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="sti-filter-foot">
                <p class="sti-hint">Working staff are listed first.</p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?php echo APP_URL; ?>/staff" class="btn btn-outline-secondary">Clear</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>Apply filters
                    </button>
                </div>
            </div>
        </form>

        <?php if ($hasActiveFilters): ?>
            <div class="sti-chips" aria-label="Active filters">
                <?php if ($search !== ''): ?>
                    <span class="sti-chip-filter">Search: <?php echo $h($search); ?></span>
                <?php endif; ?>
                <?php if ($status !== ''): ?>
                    <span class="sti-chip-filter">Status: <?php echo $h($status); ?></span>
                <?php endif; ?>
                <?php if ($staffType !== ''): ?>
                    <span class="sti-chip-filter">Type: <?php echo $h($staffType); ?></span>
                <?php endif; ?>
                <?php if ($departmentId !== '' && isset($departments[$departmentId])): ?>
                    <span class="sti-chip-filter">Department: <?php echo $h($departments[$departmentId]); ?></span>
                <?php endif; ?>
                <?php if ($position !== '' && isset($positionOptions[$position])): ?>
                    <span class="sti-chip-filter">Position: <?php echo $h($positionOptions[$position]); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="sti-panel">
        <?php if (!empty($staff)): ?>
            <div class="table-responsive">
                <table class="sti-table">
                    <colgroup>
                        <col class="c-no">
                        <col class="c-person">
                        <col class="c-finger">
                        <col class="c-dept">
                        <col class="c-pos">
                        <col class="c-type">
                        <col class="c-status">
                        <?php if ($showActions): ?><col class="c-actions"><?php endif; ?>
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="c-no">#</th>
                            <th class="c-person">Staff member</th>
                            <th class="c-finger">Finger No</th>
                            <th class="c-dept">Department</th>
                            <th class="c-pos">Position</th>
                            <th class="c-type">Type</th>
                            <th class="c-status">Status</th>
                            <?php if ($showActions): ?><th class="c-actions">Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff as $i => $member): ?>
                            <?php
                            $isWorking = ($member['staff_status'] ?? '') === 'Working';
                            $finger = trim((string) ($member['finger_machine_no'] ?? ''));
                            $dept = trim((string) ($member['department_name'] ?? ''));
                            $posCode = trim((string) ($member['staff_position'] ?? ''));
                            $pos = $posCode !== '' ? (string) (($positionNames ?? [])[$posCode] ?? $posCode) : '';
                            $typeLabel = trim((string) ($member['staff_type'] ?? ''));
                            ?>
                            <tr>
                                <td class="c-no"><?php echo $firstShown + $i; ?></td>
                                <td class="c-person">
                                    <div class="sti-person">
                                        <span class="sti-avatar" aria-hidden="true"><?php echo $h($initials($member['staff_name'] ?? '')); ?></span>
                                        <span class="sti-person-text">
                                            <span class="sti-name" title="<?php echo $h($member['staff_name'] ?? ''); ?>"><?php echo $h($member['staff_name'] ?? ''); ?></span>
                                            <span class="sti-sub sti-mono"><?php echo $h($member['staff_id']); ?></span>
                                        </span>
                                    </div>
                                </td>
                                <td class="c-finger" data-label="Finger No">
                                    <?php echo $finger !== '' ? $h($finger) : '<span class="sti-muted">—</span>'; ?>
                                </td>
                                <td class="c-dept" data-label="Department">
                                    <?php if ($dept !== ''): ?>
                                        <span class="sti-tag" title="<?php echo $h($dept); ?>"><?php echo $h($dept); ?></span>
                                    <?php else: ?>
                                        <span class="sti-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="c-pos" data-label="Position">
                                    <?php if ($pos !== ''): ?>
                                        <span class="sti-pos" title="<?php echo $h($pos); ?>"><?php echo $h($pos); ?></span>
                                    <?php else: ?>
                                        <span class="sti-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="c-type" data-label="Type">
                                    <?php echo $typeLabel !== '' ? $h($typeLabel) : '<span class="sti-muted">—</span>'; ?>
                                </td>
                                <td class="c-status" data-label="Status">
                                    <span class="sti-status <?php echo $isWorking ? 'is-working' : 'is-other'; ?>">
                                        <?php echo $h($member['staff_status'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <?php if ($showActions): ?>
                                    <td class="c-actions">
                                        <div class="sti-actions">
                                            <?php if ($canOpenPersonalFile): ?>
                                                <a href="<?php echo APP_URL; ?>/staff/edit?id=<?php echo urlencode($member['staff_id']); ?>"
                                                   class="btn btn-outline-primary" title="Personal file" aria-label="Open personal file">
                                                    <i class="fas fa-folder-open"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($canManageStaff): ?>
                                                <a href="<?php echo APP_URL; ?>/staff/delete?id=<?php echo urlencode($member['staff_id']); ?>"
                                                   class="btn btn-outline-danger" title="Delete" aria-label="Delete staff"
                                                   onclick="return confirm('Delete this staff member?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="sti-foot">
                <div>Showing <?php echo count($staff); ?> of <?php echo number_format($total); ?></div>
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Staff pages">
                        <ul class="pagination pagination-sm">
                            <?php if ($currentPage > 1): ?>
                                <li class="page-item"><a class="page-link" href="<?php echo $h($pageUrl($currentPage - 1)); ?>">Prev</a></li>
                            <?php endif; ?>
                            <?php
                            $window = 7;
                            $start = max(1, $currentPage - (int) floor($window / 2));
                            $end = min($totalPages, $start + $window - 1);
                            $start = max(1, $end - $window + 1);
                            for ($p = $start; $p <= $end; $p++):
                            ?>
                                <li class="page-item <?php echo $p === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo $h($pageUrl($p)); ?>"><?php echo $p; ?></a>
                                </li>
                            <?php endfor; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <li class="page-item"><a class="page-link" href="<?php echo $h($pageUrl($currentPage + 1)); ?>">Next</a></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="sti-empty">
                <i class="fas fa-user-tie"></i>
                <p><?php echo $hasActiveFilters ? 'No staff match these filters.' : 'No staff members found.'; ?></p>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?php echo APP_URL; ?>/staff" class="btn btn-outline-secondary">Clear filters</a>
                <?php elseif ($canManageStaff): ?>
                    <a href="<?php echo APP_URL; ?>/staff/create" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Add Staff
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
