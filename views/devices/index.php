<?php
$e = static function (?string $s): string {
    return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
};
$scopeMode = (string) ($assetScope['mode'] ?? 'all');
$title = $scopeMode === 'staff' || $scopeMode === 'student' ? 'My Assets' : 'My Department Assets';
?>
<div class="container-fluid px-3 px-md-4 devices-page-wrap">
    <?php require BASE_PATH . '/views/devices/_styles.php'; ?>
    <h1 class="asset-title"><?php echo $e($title); ?></h1>
    <p class="asset-help">Search by asset name or asset code. Open an asset to view, assign, or update it.</p>
    <?php require BASE_PATH . '/views/devices/_nav.php'; ?>
    <?php if (!empty($_SESSION['success'])): ?><div class="alert alert-success"><?php echo $e($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?><div class="alert alert-danger"><?php echo $e($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

    <form method="get" action="<?php echo APP_URL; ?>/devices/list" class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div class="flex-grow-1">
                <label class="form-label" for="assetSearch">Search</label>
                <input id="assetSearch" name="q" class="form-control form-control-lg" value="<?php echo $e($filters['search'] ?? ''); ?>" placeholder="Asset name or asset code">
            </div>
            <div>
                <label class="form-label" for="assetCondition">Condition</label>
                <select id="assetCondition" name="condition" class="form-select form-select-lg">
                    <option value="">All</option>
                    <?php foreach (DeviceModel::SIMPLE_CONDITIONS as $cond): ?>
                    <option value="<?php echo $e($cond); ?>" <?php echo ($filters['condition'] ?? '') === $cond ? 'selected' : ''; ?>><?php echo $e($cond); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-lg" type="submit">Search</button>
            <a class="btn btn-outline-secondary btn-lg" href="<?php echo APP_URL; ?>/devices/list">Clear</a>
        </div>
    </form>

    <?php if (empty($devices)): ?>
    <div class="asset-empty">
        <i class="fas fa-box-open"></i>
        <p>No assets found.</p>
        <?php if (!empty($canManage)): ?><a class="btn btn-primary" href="<?php echo APP_URL; ?>/devices/create">Add New Asset</a><?php endif; ?>
    </div>
    <?php else: ?>
    <?php
    $listQuery = [
        'q' => (string) ($filters['search'] ?? ''),
        'condition' => (string) ($filters['condition'] ?? ''),
    ];
    ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Asset code</th>
                        <th>Asset name</th>
                        <th>Location</th>
                        <th>Assigned person</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($devices as $d):
                        $id = (int) ($d['id'] ?? 0);
                        $name = trim((string) ($d['asset_name'] ?? ''));
                        if ($name === '') {
                            $name = trim((string) (($d['brand'] ?? '') . ' ' . ($d['model'] ?? '')));
                        }
                        if ($name === '') {
                            $name = 'Asset';
                        }
                        $who = trim((string) (($d['assigned_student_name'] ?? '') ?: ($d['assigned_staff_name'] ?? '')));
                        $whoKind = !empty($d['assigned_student_name']) ? 'Student' : ($who !== '' ? 'Staff' : '');
                        $location = trim((string) ($d['room_location'] ?? ''));
                        if ($location === '') {
                            $location = trim((string) ($d['owner_department_name'] ?? ''));
                        }
                    ?>
                    <tr>
                        <td><?php echo $e($d['asset_id'] ?? ''); ?></td>
                        <td><?php echo $e($name); ?></td>
                        <td><?php echo $e($location !== '' ? $location : '—'); ?></td>
                        <td><?php echo $who !== '' ? $e($whoKind . ' — ' . $who) : 'Not assigned'; ?></td>
                        <td><?php echo $e($d['asset_condition'] ?: 'Good'); ?></td>
                        <td><?php echo $e(DeviceModel::statusLabel((string) ($d['status'] ?? ''))); ?></td>
                        <td class="text-nowrap">
                            <a href="<?php echo APP_URL; ?>/devices/view?id=<?php echo $id; ?>">View</a>
                            <?php if (!empty($canManage)): ?>
                            · <a href="<?php echo APP_URL; ?>/devices/edit?id=<?php echo $id; ?>">Edit</a>
                            · <a href="<?php echo APP_URL; ?>/devices/assign?id=<?php echo $id; ?>">Assign</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    $pages = (int) ceil(((int) ($total ?? 0)) / max(1, (int) ($perPage ?? 25)));
    if ($pages > 1):
    ?>
    <nav class="mt-3 d-flex flex-wrap gap-1">
        <?php for ($p = 1; $p <= $pages; $p++):
            $listQuery['page'] = $p;
        ?>
        <a class="btn btn-sm <?php echo $p === (int) ($currentPage ?? 1) ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo APP_URL; ?>/devices/list?<?php echo $e(http_build_query($listQuery)); ?>"><?php echo $p; ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>
