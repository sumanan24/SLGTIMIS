<?php
$can_manage_payments = (bool) ($can_manage_payments ?? true);
$filters = is_array($filters ?? null) ? $filters : [];
$payments = is_array($payments ?? null) ? $payments : [];
$students = is_array($students ?? null) ? $students : [];
$total = (int) ($total ?? 0);
$currentPage = max(1, (int) ($currentPage ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$perPage = max(1, (int) ($perPage ?? 20));
$e = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$hasFilters = ($filters['search'] ?? '') !== ''
    || ($filters['student_id'] ?? '') !== ''
    || ($filters['date_from'] ?? '') !== ''
    || ($filters['date_to'] ?? '') !== '';
$methodLabels = ['CASH' => 'Cash', 'BANK' => 'Bank', 'ONLINE' => 'Online transfer'];
$buildPageUrl = static function (int $page) use ($filters): string {
    $params = array_filter([
        'search' => $filters['search'] ?? '',
        'student_id' => $filters['student_id'] ?? '',
        'payment_type' => $filters['payment_type'] ?? '',
        'date_from' => $filters['date_from'] ?? '',
        'date_to' => $filters['date_to'] ?? '',
        'page' => $page > 1 ? $page : null,
    ], static fn ($v) => $v !== null && $v !== '');
    $qs = http_build_query($params);
    return APP_URL . '/payments' . ($qs !== '' ? '?' . $qs : '');
};
?>
<style>
.pay-idx {
    --pay-navy:#0b2545; --pay-ink:#1e293b; --pay-muted:#64748b; --pay-line:#dbe4f0;
    --pay-soft:#f5f8fd; --pay-accent:#1d4ed8; --pay-ok:#166534; --pay-danger:#b91c1c;
    color:var(--pay-ink); max-width:1280px; margin:0 auto;
}
.pay-idx .pay-head {
    display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between;
    gap:1rem; margin-bottom:1.1rem;
}
.pay-idx .pay-title-row { display:flex; flex-wrap:wrap; align-items:center; gap:.55rem; }
.pay-idx .pay-title {
    margin:0; font-size:1.35rem; font-weight:700; color:var(--pay-navy); letter-spacing:-.02em;
}
.pay-idx .pay-count {
    display:inline-flex; align-items:center; gap:.35rem; padding:.28rem .65rem; border-radius:999px;
    background:#e8eef8; color:var(--pay-navy); font-size:.78rem; font-weight:700; line-height:1.2;
}
.pay-idx .pay-count strong { font-size:.92rem; font-variant-numeric:tabular-nums; }
.pay-idx .pay-sub { margin:.25rem 0 0; color:var(--pay-muted); font-size:.86rem; max-width:38rem; }
.pay-idx .pay-actions { display:flex; flex-wrap:wrap; gap:.45rem; align-items:center; }
.pay-idx .pay-btn {
    display:inline-flex; align-items:center; gap:.4rem; border-radius:.45rem; font-size:.82rem;
    font-weight:600; padding:.42rem .8rem; border:1px solid transparent; text-decoration:none; line-height:1.2;
    background:transparent; cursor:pointer;
}
.pay-idx .pay-btn-primary { background:var(--pay-navy); color:#fff; }
.pay-idx .pay-btn-primary:hover { background:#163a66; color:#fff; }
.pay-idx .pay-btn-ghost { background:#fff; color:var(--pay-navy); border-color:var(--pay-line); }
.pay-idx .pay-btn-ghost:hover { background:var(--pay-soft); color:var(--pay-navy); }
.pay-idx .pay-btn-soft { background:var(--pay-soft); color:var(--pay-navy); border-color:var(--pay-line); }
.pay-idx .pay-btn-soft:hover { background:#e8eef8; color:var(--pay-navy); }
.pay-idx .pay-panel {
    background:#fff; border:1px solid var(--pay-line); border-radius:.7rem; margin-bottom:1rem; overflow:hidden;
}
.pay-idx .pay-panel-head {
    display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem;
    padding:.75rem 1rem; background:var(--pay-soft); border-bottom:1px solid var(--pay-line);
}
.pay-idx .pay-panel-head h2 { margin:0; font-size:.92rem; font-weight:700; color:var(--pay-navy); }
.pay-idx .pay-panel-body { padding:1rem; }
.pay-idx .pay-filters {
    display:grid; grid-template-columns:minmax(12rem,1.4fr) minmax(11rem,1.3fr) minmax(9rem,1fr) minmax(9rem,1fr) auto;
    gap:.85rem 1rem; align-items:end;
}
.pay-idx .pay-field { min-width:0; }
.pay-idx .pay-label {
    display:block; font-size:.68rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase;
    color:var(--pay-muted); margin-bottom:.28rem;
}
.pay-idx .pay-field .form-control,
.pay-idx .pay-field .form-select {
    width:100%; font-size:.86rem; border-color:#cfd9e6; border-radius:.45rem; min-height:2.2rem;
}
.pay-idx .pay-field .form-control:focus,
.pay-idx .pay-field .form-select:focus {
    border-color:#93b4e0; box-shadow:0 0 0 .2rem rgba(29,78,216,.12);
}
.pay-idx .pay-filter-actions { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; }
.pay-idx .pay-meta {
    display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; margin-bottom:.85rem;
}
.pay-idx .pay-meta-text { font-size:.86rem; color:var(--pay-muted); }
.pay-idx .pay-meta-text strong { color:var(--pay-navy); }
.pay-idx .pay-table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.pay-idx table.pay-table { width:100%; border-collapse:collapse; font-size:.86rem; margin:0; }
.pay-idx table.pay-table th {
    background:var(--pay-navy); color:#fff; font-size:.68rem; font-weight:700; letter-spacing:.04em;
    text-transform:uppercase; padding:.65rem .75rem; white-space:nowrap; border:0; vertical-align:middle;
}
.pay-idx table.pay-table td {
    padding:.65rem .75rem; border-bottom:1px solid #eef2f7; vertical-align:middle;
}
.pay-idx table.pay-table tbody tr:hover td { background:#f7faff; }
.pay-idx .pay-id {
    font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.8rem; font-weight:700; color:var(--pay-accent);
}
.pay-idx .pay-student { display:flex; flex-direction:column; gap:.12rem; min-width:11rem; }
.pay-idx .pay-student .sid {
    font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.78rem; font-weight:700; color:var(--pay-accent);
}
.pay-idx .pay-student .sname { font-weight:600; color:var(--pay-ink); line-height:1.25; }
.pay-idx .pay-student .snic { font-size:.74rem; color:var(--pay-muted); }
.pay-idx .pay-amount {
    font-weight:700; color:var(--pay-ok); font-variant-numeric:tabular-nums; white-space:nowrap;
}
.pay-idx .pay-date { white-space:nowrap; color:#334155; font-variant-numeric:tabular-nums; }
.pay-idx .pay-type,
.pay-idx .pay-method {
    display:inline-flex; align-items:center; padding:.2rem .5rem; border-radius:.35rem;
    font-size:.72rem; font-weight:700; background:#eef2f7; color:#334155; white-space:nowrap;
}
.pay-idx .pay-method.cash { background:#dcfce7; color:var(--pay-ok); }
.pay-idx .pay-method.bank { background:#dbeafe; color:#1e40af; }
.pay-idx .pay-method.online { background:#fef3c7; color:#92400e; }
.pay-idx .pay-reason {
    max-width:14rem; color:#475569; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.pay-idx .pay-row-actions { display:inline-flex; flex-wrap:wrap; gap:.28rem; justify-content:flex-end; }
.pay-idx .pay-icon-btn {
    min-width:2rem; height:2rem; padding:0 .45rem; display:inline-flex; align-items:center; justify-content:center;
    border-radius:.35rem; border:1px solid #c5d3e6; background:#fff; color:var(--pay-navy); text-decoration:none; font-size:.8rem;
}
.pay-idx .pay-icon-btn:hover { background:var(--pay-navy); border-color:var(--pay-navy); color:#fff; }
.pay-idx .pay-icon-btn.danger { border-color:#fecaca; color:var(--pay-danger); }
.pay-idx .pay-icon-btn.danger:hover { background:var(--pay-danger); border-color:var(--pay-danger); color:#fff; }
.pay-idx .pay-empty { text-align:center; padding:2.8rem 1rem; color:var(--pay-muted); }
.pay-idx .pay-empty i { font-size:2.2rem; margin-bottom:.7rem; opacity:.55; display:block; }
.pay-idx .pay-pager {
    display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem;
    padding:1rem; border-top:1px solid #eef2f7;
}
.pay-idx .pagination .page-link { color:var(--pay-navy); border-color:var(--pay-line); }
.pay-idx .pagination .page-item.active .page-link { background:var(--pay-navy); border-color:var(--pay-navy); }
@media (max-width:991.98px) {
    .pay-idx .pay-filters { grid-template-columns:repeat(2, minmax(0,1fr)); }
    .pay-idx .pay-filter-actions { grid-column:1 / -1; }
}
@media (max-width:575.98px) {
    .pay-idx .pay-title { font-size:1.15rem; }
    .pay-idx .pay-filters { grid-template-columns:1fr; }
    .pay-idx .pay-actions { width:100%; }
    .pay-idx .pay-actions .pay-btn { flex:1 1 auto; justify-content:center; }
}
</style>

<div class="container-fluid px-3 px-lg-4 py-3 pay-idx">
    <div class="pay-head">
        <div>
            <div class="pay-title-row">
                <h1 class="pay-title">Payments</h1>
                <span class="pay-count" title="Matching current filters">
                    <i class="fas fa-receipt" aria-hidden="true"></i>
                    <strong><?php echo number_format($total); ?></strong>
                    payment<?php echo $total === 1 ? '' : 's'; ?>
                </span>
            </div>
            <p class="pay-sub">Search and review student payments. Print receipts or open reports from here.</p>
        </div>
        <div class="pay-actions">
            <a href="<?php echo APP_URL; ?>/payments/report" class="pay-btn pay-btn-ghost">
                <i class="fas fa-file-alt" aria-hidden="true"></i>Reports
            </a>
            <?php if ($can_manage_payments): ?>
            <a href="<?php echo APP_URL; ?>/payment-types" class="pay-btn pay-btn-soft">
                <i class="fas fa-tags" aria-hidden="true"></i>Payment types
            </a>
            <a href="<?php echo APP_URL; ?>/payments/create" class="pay-btn pay-btn-primary">
                <i class="fas fa-plus" aria-hidden="true"></i>Add payment
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center py-2" role="alert">
            <i class="fas fa-check-circle me-2" aria-hidden="true"></i>
            <div><?php echo $e($message); ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2" role="alert">
            <i class="fas fa-exclamation-circle me-2" aria-hidden="true"></i>
            <div><?php echo $e($error); ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2><i class="fas fa-sliders-h me-2" aria-hidden="true"></i>Filters</h2>
            <?php if ($hasFilters): ?>
            <a href="<?php echo APP_URL; ?>/payments" class="pay-btn pay-btn-ghost" style="padding:.28rem .65rem; font-size:.75rem;">
                <i class="fas fa-times" aria-hidden="true"></i>Reset
            </a>
            <?php endif; ?>
        </div>
        <div class="pay-panel-body">
            <form method="GET" action="<?php echo APP_URL; ?>/payments">
                <div class="pay-filters">
                    <div class="pay-field">
                        <label class="pay-label" for="search">Search</label>
                        <input type="text" class="form-control" id="search" name="search"
                               value="<?php echo $e($filters['search'] ?? ''); ?>"
                               placeholder="Name, ID, NIC, or reason">
                    </div>
                    <div class="pay-field">
                        <label class="pay-label" for="student_id">Student</label>
                        <select class="form-select" id="student_id" name="student_id">
                            <option value="">All students</option>
                            <?php foreach ($students as $student):
                                $sid = (string) ($student['student_id'] ?? '');
                                $studentLabel = $sid . ' — ' . (string) ($student['student_fullname'] ?? '');
                                $studentNic = trim((string) ($student['student_nic'] ?? ''));
                                if ($studentNic !== '') {
                                    $studentLabel .= ' (' . $studentNic . ')';
                                }
                            ?>
                                <option value="<?php echo $e($sid); ?>"
                                    <?php echo (($filters['student_id'] ?? '') === $sid) ? 'selected' : ''; ?>>
                                    <?php echo $e($studentLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pay-field">
                        <label class="pay-label" for="date_from">From</label>
                        <input type="date" class="form-control" id="date_from" name="date_from"
                               value="<?php echo $e($filters['date_from'] ?? ''); ?>">
                    </div>
                    <div class="pay-field">
                        <label class="pay-label" for="date_to">To</label>
                        <input type="date" class="form-control" id="date_to" name="date_to"
                               value="<?php echo $e($filters['date_to'] ?? ''); ?>">
                    </div>
                    <div class="pay-filter-actions">
                        <button type="submit" class="pay-btn pay-btn-primary">
                            <i class="fas fa-filter" aria-hidden="true"></i>Apply
                        </button>
                        <a href="<?php echo APP_URL; ?>/payments" class="pay-btn pay-btn-ghost">Clear</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="pay-meta">
        <div class="pay-meta-text">
            Showing <strong><?php echo count($payments); ?></strong>
            of <strong><?php echo number_format($total); ?></strong> payments
            <?php if ($hasFilters): ?><span>(filtered)</span><?php endif; ?>
        </div>
        <?php if ($hasFilters): ?>
        <a href="<?php echo APP_URL; ?>/payments" class="pay-btn pay-btn-ghost" style="padding:.3rem .7rem; font-size:.78rem;">
            <i class="fas fa-times-circle" aria-hidden="true"></i>Clear filters
        </a>
        <?php endif; ?>
    </div>

    <div class="pay-panel" style="margin-bottom:0;">
        <?php if ($payments !== []): ?>
            <div class="pay-table-wrap">
                <table class="pay-table">
                    <thead>
                        <tr>
                            <th style="width:5.5rem;">ID</th>
                            <th>Student</th>
                            <th style="width:7.5rem;">Date</th>
                            <th class="text-end" style="width:8rem;">Amount</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th style="width:7rem;">Method</th>
                            <th class="text-end" style="width:7.5rem;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment):
                            $rowQty = max(1, (int) ($payment['pays_qty'] ?? 1));
                            $rowTotal = (float) ($payment['pays_amount'] ?? 0) * $rowQty;
                            $methodCode = strtoupper(trim((string) ($payment['payment_method'] ?? '')));
                            $methodClass = strtolower($methodCode);
                            if (!in_array($methodClass, ['cash', 'bank', 'online'], true)) {
                                $methodClass = '';
                            }
                            $methodLabel = $methodLabels[$methodCode] ?? (($payment['payment_method'] ?? '') !== '' ? (string) $payment['payment_method'] : '—');
                            $paysDate = (string) ($payment['pays_date'] ?? '');
                            $dateLabel = $paysDate !== '' ? date('d M Y', strtotime($paysDate)) : '—';
                            $studentNic = trim((string) ($payment['student_nic'] ?? ''));
                        ?>
                            <tr>
                                <td><span class="pay-id">#<?php echo $e($payment['pays_id'] ?? ''); ?></span></td>
                                <td>
                                    <div class="pay-student">
                                        <span class="sid"><?php echo $e($payment['student_reg_no'] ?? $payment['student_id'] ?? ''); ?></span>
                                        <span class="sname"><?php echo $e($payment['student_fullname'] ?? '—'); ?></span>
                                        <?php if ($studentNic !== ''): ?>
                                            <span class="snic">NIC <?php echo $e($studentNic); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><span class="pay-date"><?php echo $e($dateLabel); ?></span></td>
                                <td class="text-end"><span class="pay-amount">Rs. <?php echo number_format($rowTotal, 2); ?></span></td>
                                <td><span class="pay-type"><?php echo $e($payment['payment_type'] ?? '—'); ?></span></td>
                                <td>
                                    <div class="pay-reason" title="<?php echo $e($payment['payment_reason'] ?? ''); ?>">
                                        <?php echo $e(($payment['payment_reason'] ?? '') !== '' ? $payment['payment_reason'] : '—'); ?>
                                    </div>
                                </td>
                                <td><span class="pay-method <?php echo $e($methodClass); ?>"><?php echo $e($methodLabel); ?></span></td>
                                <td class="text-end">
                                    <div class="pay-row-actions">
                                        <a href="<?php echo APP_URL; ?>/payments/receipt?id=<?php echo (int) ($payment['pays_id'] ?? 0); ?>&amp;print=1"
                                           class="pay-icon-btn" target="_blank" rel="noopener" title="Print receipt">
                                            <i class="fas fa-print" aria-hidden="true"></i>
                                        </a>
                                        <?php if ($can_manage_payments): ?>
                                        <a href="<?php echo APP_URL; ?>/payments/edit?id=<?php echo rawurlencode((string) ($payment['pays_id'] ?? '')); ?>"
                                           class="pay-icon-btn" title="Edit">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <a href="<?php echo APP_URL; ?>/payments/delete?id=<?php echo rawurlencode((string) ($payment['pays_id'] ?? '')); ?>"
                                           class="pay-icon-btn danger" title="Delete"
                                           onclick="return confirm('Delete this payment?');">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $startPage = max(1, $currentPage - 2);
                $endPage = min($totalPages, $currentPage + 2);
                ?>
                <div class="pay-pager">
                    <div class="pay-meta-text">
                        Page <strong><?php echo $currentPage; ?></strong> of <strong><?php echo $totalPages; ?></strong>
                        · <?php echo $perPage; ?> per page
                    </div>
                    <nav aria-label="Payment pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <?php if ($currentPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $e($buildPageUrl($currentPage - 1)); ?>">
                                        <i class="fas fa-chevron-left" aria-hidden="true"></i> Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($startPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $e($buildPageUrl(1)); ?>">1</a>
                                </li>
                                <?php if ($startPage > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">…</span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo $e($buildPageUrl($i)); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">…</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $e($buildPageUrl($totalPages)); ?>"><?php echo $totalPages; ?></a>
                                </li>
                            <?php endif; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $e($buildPageUrl($currentPage + 1)); ?>">
                                        Next <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="pay-empty">
                <i class="fas fa-money-bill-wave" aria-hidden="true"></i>
                <p class="mb-3">No payments match these filters.</p>
                <?php if ($can_manage_payments): ?>
                <a href="<?php echo APP_URL; ?>/payments/create" class="pay-btn pay-btn-primary">
                    <i class="fas fa-plus" aria-hidden="true"></i>Add payment
                </a>
                <?php elseif ($hasFilters): ?>
                <a href="<?php echo APP_URL; ?>/payments" class="pay-btn pay-btn-ghost">Clear filters</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
