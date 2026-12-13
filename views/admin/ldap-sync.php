<?php
$e = static function ($v): string {
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
};
$filters = is_array($filters ?? null) ? $filters : [];
$rows = is_array($rows ?? null) ? $rows : [];
$counts = is_array($counts ?? null) ? $counts : ['match' => 0, 'waiting' => 0, 'missing' => 0, 'total' => 0];
$departments = is_array($departments ?? null) ? $departments : [];
$pageNo = (int) ($pageNo ?? 1);
$pages = (int) ($pages ?? 1);
$filtered = (int) ($filtered ?? 0);
$q = static function (array $extra) use ($filters): string {
    return http_build_query(array_filter(array_merge([
        'q' => (string) ($filters['q'] ?? ''),
        'type' => (string) ($filters['type'] ?? ''),
        'department' => (string) ($filters['department'] ?? ''),
        'status' => (string) ($filters['status'] ?? ''),
    ], $extra), static function ($v) {
        return $v !== '' && $v !== null;
    }));
};
$statusLabel = [
    'match' => 'Directory password set',
    'waiting' => 'No directory password',
    'missing' => 'Missing from LDAP',
    'unavailable' => 'LDAP unavailable',
];
$eduroamHelpUrl = rtrim(APP_URL, '/') . '/eduroam';
?>
<style>
.ldap-page { --ldap-navy:#0b2545; --ldap-ink:#1e293b; --ldap-muted:#64748b; --ldap-line:#dbe4f0; --ldap-soft:#f5f8fd; --ldap-accent:#1d4ed8; --ldap-ok:#166534; --ldap-warn:#92400e; --ldap-danger:#b91c1c; color:var(--ldap-ink); }
.ldap-wifi-box { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:1rem; align-items:stretch; background:linear-gradient(135deg,#f5f8fd 0%,#eef4fb 100%); border:1px solid var(--ldap-line); border-radius:.75rem; padding:1rem 1.1rem; margin-bottom:1rem; }
.ldap-wifi-box h5 { margin:0 0 .45rem; font-size:.98rem; font-weight:700; color:var(--ldap-navy); display:flex; align-items:center; gap:.45rem; }
.ldap-wifi-box p, .ldap-wifi-box li { margin:0; font-size:.82rem; color:#475569; line-height:1.45; }
.ldap-wifi-box ul { margin:.4rem 0 0; padding-left:1.1rem; }
.ldap-wifi-spec { display:grid; gap:.45rem; align-content:start; }
.ldap-wifi-spec .spec { display:grid; grid-template-columns:7.5rem minmax(0,1fr); gap:.5rem; align-items:center; background:#fff; border:1px solid var(--ldap-line); border-radius:.5rem; padding:.45rem .65rem; }
.ldap-wifi-spec .spec span { font-size:.72rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--ldap-muted); }
.ldap-wifi-spec .spec code, .ldap-wifi-spec .spec strong { font-size:.84rem; color:var(--ldap-navy); word-break:break-all; }
.ldap-table { width:100%; border-collapse:separate; border-spacing:0; margin:0; font-size:.86rem; }
.ldap-table thead th { background:var(--ldap-navy); color:#fff; font-size:.68rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:.7rem .8rem; white-space:nowrap; border:0; vertical-align:middle; }
.ldap-table tbody td { padding:.7rem .8rem; border-bottom:1px solid #eef2f7; vertical-align:middle; }
.ldap-table tbody tr:hover td { background:#f8fbff; }
.ldap-user { display:flex; flex-direction:column; gap:.15rem; min-width:10rem; }
.ldap-user .name { font-weight:650; color:var(--ldap-ink); line-height:1.25; }
.ldap-user .meta { font-size:.75rem; color:var(--ldap-muted); }
.ldap-cred { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; min-width:11rem; }
.ldap-cred code { display:inline-block; max-width:16rem; padding:.28rem .5rem; background:var(--ldap-soft); border:1px solid var(--ldap-line); border-radius:.4rem; font-size:.8rem; color:var(--ldap-accent); user-select:all; word-break:break-all; }
.ldap-copy { border:1px solid var(--ldap-line); background:#fff; color:var(--ldap-navy); border-radius:.35rem; font-size:.72rem; font-weight:650; padding:.2rem .45rem; line-height:1.2; }
.ldap-copy:hover { background:var(--ldap-soft); }
.ldap-pass-cell { min-width:14rem; max-width:18rem; }
.ldap-pass-hint { display:flex; flex-direction:column; gap:.25rem; font-size:.78rem; color:var(--ldap-muted); line-height:1.35; }
.ldap-pass-hint .pill { display:inline-flex; align-items:center; width:fit-content; gap:.3rem; padding:.18rem .5rem; border-radius:.35rem; font-size:.72rem; font-weight:700; }
.ldap-pass-hint .pill.ok { background:#dcfce7; color:var(--ldap-ok); }
.ldap-pass-hint .pill.warn { background:#fef3c7; color:var(--ldap-warn); }
.ldap-pass-hint .pill.danger { background:#fee2e2; color:var(--ldap-danger); }
.ldap-pass-hint .nic { font-size:.75rem; }
.ldap-pass-hint .nic code { font-size:.75rem; background:#fff7ed; border:1px solid #fed7aa; border-radius:.3rem; padding:.1rem .35rem; }
.ldap-status { display:inline-flex; align-items:center; padding:.2rem .5rem; border-radius:.35rem; font-size:.72rem; font-weight:700; background:#eef2f7; color:#334155; white-space:nowrap; }
.ldap-status.match { background:#dcfce7; color:var(--ldap-ok); }
.ldap-status.waiting { background:#fef3c7; color:var(--ldap-warn); }
.ldap-status.missing { background:#fee2e2; color:var(--ldap-danger); }
.ldap-actions { text-align:right; white-space:nowrap; display:flex; justify-content:flex-end; gap:.4rem; }
.ldap-btn-change { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; min-height:2rem; padding:.35rem .75rem; border:0; border-radius:.45rem; background:var(--ldap-navy); color:#fff; font-size:.78rem; font-weight:650; }
.ldap-btn-change:hover { background:#163a66; color:#fff; }
.ldap-btn-view { display:inline-flex; align-items:center; justify-content:center; gap:.35rem; min-height:2rem; padding:.35rem .7rem; border:1px solid var(--ldap-line); border-radius:.45rem; background:#fff; color:var(--ldap-navy); font-size:.78rem; font-weight:650; }
.ldap-btn-view:hover { background:var(--ldap-soft); color:var(--ldap-navy); }
.ldap-sync-pass { display:flex; align-items:center; gap:.55rem; border:1px solid var(--ldap-line); border-radius:.45rem; background:#fff; padding:.2rem .45rem .2rem .65rem; }
.ldap-sync-pass label { display:flex; align-items:center; gap:.35rem; margin:0; font-size:.75rem; color:var(--ldap-ink); white-space:nowrap; }
.ldap-modal .modal-content { border:1px solid var(--ldap-line); border-radius:.8rem; overflow:hidden; }
.ldap-modal .modal-header { background:var(--ldap-navy); color:#fff; border-bottom:0; padding:.9rem 1.1rem; align-items:center; }
.ldap-modal .modal-title { font-size:1rem; font-weight:700; display:flex; align-items:center; gap:.45rem; margin:0; }
.ldap-modal .modal-header .btn-close { filter:invert(1); opacity:.85; }
.ldap-modal .modal-body { padding:1.1rem; }
.ldap-modal .modal-footer { border-top:1px solid #eef2f7; padding:.85rem 1.1rem; background:#fafbfc; gap:.5rem; }
.ldap-account-card { display:grid; grid-template-columns:2.5rem minmax(0,1fr); gap:.75rem; align-items:center; background:var(--ldap-soft); border:1px solid var(--ldap-line); border-radius:.65rem; padding:.75rem .85rem; margin-bottom:1rem; }
.ldap-account-card .ico { width:2.5rem; height:2.5rem; border-radius:.55rem; background:#fff; border:1px solid var(--ldap-line); color:var(--ldap-navy); display:inline-flex; align-items:center; justify-content:center; }
.ldap-account-card .who { font-weight:700; color:var(--ldap-navy); word-break:break-all; }
.ldap-account-card .sub { font-size:.78rem; color:var(--ldap-muted); margin-top:.1rem; }
.ldap-mode-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.5rem; margin-bottom:1rem; }
.ldap-mode { position:relative; margin:0; }
.ldap-mode input { position:absolute; opacity:0; pointer-events:none; }
.ldap-mode span { display:flex; flex-direction:column; align-items:flex-start; justify-content:center; gap:.15rem; min-height:4.1rem; padding:.65rem .7rem; border:1px solid var(--ldap-line); border-radius:.55rem; background:#fff; cursor:pointer; transition:border-color .15s ease, background .15s ease, box-shadow .15s ease; }
.ldap-mode span strong { font-size:.8rem; color:var(--ldap-navy); }
.ldap-mode span small { font-size:.72rem; color:var(--ldap-muted); line-height:1.3; }
.ldap-mode input:checked + span { border-color:var(--ldap-accent); background:#eff6ff; box-shadow:0 0 0 .15rem rgba(29,78,216,.12); }
.ldap-mode input:focus-visible + span { outline:2px solid #93b4e0; outline-offset:2px; }
.ldap-mode input:disabled + span { opacity:.45; cursor:not-allowed; }
.ldap-field label { display:block; font-size:.72rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--ldap-muted); margin-bottom:.35rem; }
.ldap-field .form-control { min-height:2.45rem; border-color:#cfd9e6; border-radius:.5rem; font-size:.92rem; font-family:ui-monospace,Menlo,Consolas,monospace; }
.ldap-field .form-control:focus { border-color:#93b4e0; box-shadow:0 0 0 .2rem rgba(29,78,216,.12); }
.ldap-field .hint { margin-top:.35rem; font-size:.76rem; color:var(--ldap-muted); }
.ldap-note { display:none; margin-top:.85rem; padding:.65rem .75rem; border-radius:.5rem; background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; font-size:.8rem; line-height:1.4; }
.ldap-note.is-on { display:block; }
.ldap-cred-out { display:grid; gap:.55rem; background:var(--ldap-navy); color:#fff; border-radius:.65rem; padding:1rem; }
.ldap-cred-out .row-cred { display:grid; grid-template-columns:6.5rem minmax(0,1fr); gap:.6rem; align-items:center; }
.ldap-cred-out .lbl { color:#93c5fd; font-size:.7rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.ldap-cred-out .val { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.92rem; word-break:break-all; }
.ldap-cred-actions { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; }
@media (max-width:900px) {
    .ldap-wifi-box { grid-template-columns:1fr; }
    .ldap-wifi-spec .spec { grid-template-columns:1fr; gap:.2rem; }
    .ldap-mode-grid { grid-template-columns:1fr; }
    .ldap-cred-out .row-cred { grid-template-columns:1fr; gap:.15rem; }
}
</style>
<div class="container-fluid px-3 px-lg-4 py-3 ldap-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1 fw-bold">eduroam / LDAP identity</h4>
            <p class="text-muted small mb-0">When someone changes a password in SIS, that password is written to LDAP and replaces the directory password. <strong>Sync passwords</strong> writes each student’s NIC into LDAP. Tick <strong>Override existing LDAP passwords</strong> to replace a password that is already stored. <strong>View password</strong> shows it when LDAP stores clear text or when it still matches the NIC. A changed password stored as a hash cannot be read back.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="post" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>">
                <input type="hidden" name="action" value="missing">
                <button type="submit" class="btn btn-primary btn-sm">Sync missing accounts</button>
            </form>
            <form method="post" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>">
                <input type="hidden" name="action" value="retry">
                <button type="submit" class="btn btn-outline-primary btn-sm">Retry queue</button>
            </form>
            <form method="post" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>">
                <input type="hidden" name="action" value="dry-run">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Dry-run report</button>
            </form>
            <form method="post" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>">
                <input type="hidden" name="action" value="states">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Sync account status</button>
            </form>
            <form method="post" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>">
                <input type="hidden" name="action" value="attributes">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Sync names</button>
            </form>
            <form method="post" class="ldap-sync-pass" action="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo])); ?>" onsubmit="return confirmLdapPasswordSync(this);">
                <input type="hidden" name="action" value="passwords">
                <label for="ldapOverridePasswords">
                    <input type="checkbox" id="ldapOverridePasswords" name="override" value="1">
                    Override existing LDAP passwords
                </label>
                <button type="submit" class="btn btn-outline-danger btn-sm">Sync passwords</button>
            </form>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success py-2"><?php echo $e($message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2"><?php echo $e($error); ?></div>
    <?php endif; ?>
    <?php
    $ldapConfig = is_array($ldapConfig ?? null) ? $ldapConfig : [];
    $bindReady = !empty($ldapConfig['bind_ready']);
    ?>
    <?php if (!$bindReady): ?>
        <div class="alert alert-warning py-2">
            LDAP is not configured on this server yet. Add <code>LDAP_HOST</code>, <code>LDAP_BIND_DN</code> and <code>LDAP_BIND_PASSWORD</code> to <code>.env</code>.
            Current target: <code><?php echo $e(($ldapConfig['host'] ?? '127.0.0.1') . ':' . (string) ($ldapConfig['port'] ?? 389)); ?></code>.
            SIS accounts on this page were not changed.
        </div>
    <?php elseif (!empty($ldapError)): ?>
        <div class="alert alert-warning py-2">LDAP could not be read. <?php echo $e($ldapError); ?> SIS password changes still succeed and the LDAP error is written to the log.</div>
    <?php endif; ?>

    <?php $connectionTests = is_array($connectionTests ?? null) ? $connectionTests : []; ?>
    <?php if ($connectionTests !== []): ?>
        <div class="border rounded mb-3">
            <div class="px-3 py-2 small fw-semibold border-bottom">Server connections</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Service</th>
                            <th>Target</th>
                            <th>Result</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($connectionTests as $test): ?>
                            <tr>
                                <td><?php echo $e($test['name'] ?? ''); ?></td>
                                <td><code><?php echo $e($test['target'] ?? ''); ?></code></td>
                                <td><?php echo !empty($test['ok']) ? 'Connected' : 'Not connected'; ?></td>
                                <td><?php echo $e($test['detail'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php
    $activeSis = (int) ($counts['total'] ?? 0);
    $withPassword = (int) ($counts['match'] ?? 0);
    $noPassword = (int) ($counts['waiting'] ?? 0);
    $missingLdap = (int) ($counts['missing'] ?? 0);
    $inLdap = max(0, $activeSis - $missingLdap);
    ?>
    <div class="row g-2 mb-2">
        <div class="col-6 col-md-3"><div class="border rounded p-2"><div class="small text-muted">Active SIS</div><strong><?php echo $activeSis; ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2"><div class="small text-muted">Same accounts in LDAP</div><strong><?php echo $inLdap; ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2"><div class="small text-muted">Directory password set</div><strong><?php echo $withPassword; ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2"><div class="small text-muted">No directory password</div><strong><?php echo $noPassword; ?></strong></div></div>
    </div>
    <p class="small text-muted mb-3"><?php echo $withPassword; ?> + <?php echo $noPassword; ?> = <?php echo $activeSis; ?> active SIS accounts. <?php echo $missingLdap; ?> are missing from LDAP. Sync passwords uses the student NIC, not the SIS password hash. SIS login passwords are not changed by that sync.</p>
    <?php $queue = is_array($queue ?? null) ? $queue : ['pending' => 0, 'failed' => 0, 'done' => 0, 'recent' => []]; ?>
    <div class="row g-2 mb-3">
        <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Retry queue</div><strong><?php echo (int) ($queue['pending'] ?? 0); ?></strong></div></div>
        <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Failed retries</div><strong><?php echo (int) ($queue['failed'] ?? 0); ?></strong></div></div>
        <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Completed queue</div><strong><?php echo (int) ($queue['done'] ?? 0); ?></strong></div></div>
    </div>
    <?php if (!empty($queue['recent'])): ?>
        <div class="border rounded mb-3">
            <div class="px-2 py-1 small fw-semibold border-bottom">Recent sync log</div>
            <ul class="list-unstyled mb-0 small">
                <?php foreach ($queue['recent'] as $log): ?>
                    <li class="px-2 py-1 border-bottom">
                        <code><?php echo $e($log['username'] ?? ''); ?></code>
                        <?php echo $e($log['action'] ?? ''); ?>
                        · <?php echo $e($log['result'] ?? ''); ?>
                        <?php if (($log['message'] ?? '') !== ''): ?>
                            · <?php echo $e($log['message']); ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="ldap-wifi-box">
        <div>
            <h5><i class="fas fa-wifi" aria-hidden="true"></i>eduroam Wi‑Fi</h5>
            <p>Use the same SIS password for Wi‑Fi after it is synced to LDAP. Change a password manually from the list below when a user needs a new one.</p>
            <ul>
                <li>Do not add <code>@slgti.ac.lk</code> to the username</li>
                <li>Students’ first password is usually the NIC</li>
                <li>Method: EAP-TTLS + PAP — <a href="<?php echo $e($eduroamHelpUrl); ?>" target="_blank" rel="noopener">setup guide</a></li>
            </ul>
        </div>
        <div class="ldap-wifi-spec">
            <div class="spec"><span>Network</span><code>eduroam</code></div>
            <div class="spec"><span>Username</span><strong>SIS username (exact)</strong></div>
            <div class="spec"><span>Password</span><strong>SIS / LDAP password</strong></div>
        </div>
    </div>

    <form method="get" action="<?php echo APP_URL; ?>/admin/ldap-sync" class="row g-2 align-items-end mb-3">
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="q">User</label>
            <input class="form-control form-control-sm" id="q" name="q" value="<?php echo $e($filters['q'] ?? ''); ?>" placeholder="Username or name">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="type">Type</label>
            <select class="form-select form-select-sm" id="type" name="type">
                <option value="">Student or staff</option>
                <option value="student" <?php echo ($filters['type'] ?? '') === 'student' ? 'selected' : ''; ?>>Student</option>
                <option value="staff" <?php echo ($filters['type'] ?? '') === 'staff' ? 'selected' : ''; ?>>Staff</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="department">Department</label>
            <select class="form-select form-select-sm" id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?php echo $e($department); ?>" <?php echo ($filters['department'] ?? '') === $department ? 'selected' : ''; ?>><?php echo $e($department); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="status">Sync status</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">All</option>
                <option value="match" <?php echo ($filters['status'] ?? '') === 'match' ? 'selected' : ''; ?>>Directory password set</option>
                <option value="waiting" <?php echo ($filters['status'] ?? '') === 'waiting' ? 'selected' : ''; ?>>No directory password</option>
                <option value="missing" <?php echo ($filters['status'] ?? '') === 'missing' ? 'selected' : ''; ?>>Missing</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo APP_URL; ?>/admin/ldap-sync">Clear</a>
        </div>
    </form>

    <div class="table-responsive border rounded" style="border-color:var(--ldap-line) !important;">
        <table class="ldap-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>eduroam username</th>
                    <th>Wi‑Fi password</th>
                    <th>LDAP status</th>
                    <th class="text-end">Password</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No accounts match these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row):
                        $wifiUser = (string) ($row['wifi_username'] ?? $row['username'] ?? '');
                        $initial = trim((string) ($row['initial_password'] ?? ''));
                        $type = (string) ($row['type'] ?? '');
                        $status = (string) ($row['status'] ?? '');
                        $dept = trim((string) ($row['department'] ?? ''));
                    ?>
                        <tr>
                            <td>
                                <div class="ldap-user">
                                    <span class="name"><?php echo $e($row['name'] ?? ''); ?></span>
                                    <span class="meta"><?php echo $e(ucfirst($type)); ?><?php echo $dept !== '' ? ' · ' . $e($dept) : ''; ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="ldap-cred">
                                    <code title="Copy into the eduroam username field"><?php echo $e($wifiUser); ?></code>
                                    <button type="button" class="ldap-copy" data-copy="<?php echo $e($wifiUser); ?>" title="Copy username">Copy</button>
                                </div>
                            </td>
                            <td class="ldap-pass-cell">
                                <div class="ldap-pass-hint">
                                    <?php if ($status === 'match'): ?>
                                        <span class="pill ok">Directory password set</span>
                                        <span>Same as SIS login. Cannot be shown — change manually below.</span>
                                    <?php elseif ($status === 'waiting'): ?>
                                        <span class="pill warn">No directory password</span>
                                        <span>Change password manually to enable eduroam.</span>
                                        <?php if ($type === 'student' && $initial !== ''): ?>
                                            <span class="nic">First password hint (NIC): <code><?php echo $e($initial); ?></code></span>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'missing'): ?>
                                        <span class="pill danger">Missing from LDAP</span>
                                        <span>Create the LDAP user. The Wi-Fi password is set to the NIC.</span>
                                    <?php else: ?>
                                        <span class="pill warn">LDAP unavailable</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="ldap-status <?php echo $e($status); ?>"><?php echo $e($statusLabel[$status] ?? $status); ?></span>
                            </td>
                            <td class="ldap-actions">
                                <?php if ($status === 'missing' && $type === 'student' && $initial !== ''): ?>
                                    <button type="button"
                                        class="ldap-btn-change ldap-create-btn"
                                        data-user-id="<?php echo (int) ($row['user_id'] ?? 0); ?>"
                                        data-username="<?php echo $e($wifiUser); ?>"
                                        data-nic="<?php echo $e($initial); ?>"
                                        title="Create the LDAP user and set the Wi-Fi password to the NIC">
                                        <i class="fas fa-user-plus" aria-hidden="true"></i>Create LDAP user
                                    </button>
                                <?php endif; ?>
                                <button type="button"
                                    class="ldap-btn-view ldap-view-btn"
                                    data-user-id="<?php echo (int) ($row['user_id'] ?? 0); ?>"
                                    data-username="<?php echo $e($wifiUser); ?>"
                                    title="View the LDAP password">
                                    <i class="fas fa-eye" aria-hidden="true"></i>View password
                                </button>
                                <button type="button"
                                    class="ldap-btn-change ldap-reset-btn"
                                    data-user-id="<?php echo (int) ($row['user_id'] ?? 0); ?>"
                                    data-username="<?php echo $e($wifiUser); ?>"
                                    data-name="<?php echo $e($row['name'] ?? ''); ?>"
                                    data-type="<?php echo $e($type); ?>"
                                    data-nic="<?php echo $e($initial); ?>"
                                    title="Change eduroam Wi‑Fi password manually">
                                    <i class="fas fa-key" aria-hidden="true"></i>Change password
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
        <span><?php echo $filtered; ?> shown · page <?php echo $pageNo; ?> of <?php echo $pages; ?> · 40 per page</span>
        <span>
            <?php if ($pageNo > 1): ?>
                <a href="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo - 1])); ?>">Previous</a>
            <?php endif; ?>
            <?php if ($pageNo < $pages): ?>
                <a class="ms-2" href="<?php echo APP_URL; ?>/admin/ldap-sync?<?php echo $e($q(['page' => $pageNo + 1])); ?>">Next</a>
            <?php endif; ?>
        </span>
    </div>
</div>

<div class="modal fade ldap-modal" id="ldapResetModal" tabindex="-1" aria-labelledby="ldapResetModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ldapResetModalLabel"><i class="fas fa-wifi" aria-hidden="true"></i>Change eduroam password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ldapResetForm" autocomplete="off">
                <div class="modal-body">
                    <div class="ldap-account-card">
                        <div class="ico"><i class="fas fa-user" aria-hidden="true"></i></div>
                        <div>
                            <div class="who" id="ldapResetName">—</div>
                            <div class="sub">Username: <strong id="ldapResetUsername"></strong> · saves to SIS + eduroam</div>
                        </div>
                    </div>

                    <div class="ldap-mode-grid" role="radiogroup" aria-label="Password change option">
                        <label class="ldap-mode">
                            <input type="radio" name="ldap_mode" value="custom" checked>
                            <span><strong>Manual</strong><small>Type a new password</small></span>
                        </label>
                        <label class="ldap-mode">
                            <input type="radio" name="ldap_mode" value="generate">
                            <span><strong>Generate</strong><small>Random 10 characters</small></span>
                        </label>
                        <label class="ldap-mode" id="ldapResetNicLabel">
                            <input type="radio" name="ldap_mode" value="nic" id="ldapResetNicOption">
                            <span><strong>NIC</strong><small>Student first password</small></span>
                        </label>
                    </div>

                    <div class="ldap-field" id="ldapCustomPasswordWrap">
                        <label for="ldapNewPassword">New Wi‑Fi password</label>
                        <input type="text" class="form-control" id="ldapNewPassword" name="new_password" minlength="6" autocomplete="new-password" placeholder="Enter password (min. 6 characters)">
                        <div class="hint">Enter the password manually. It will be shown once after saving so you can give it to the user.</div>
                    </div>
                    <div class="ldap-note" id="ldapNicHint" role="status"></div>
                    <input type="hidden" id="ldapResetUserId" name="user_id" value="">
                    <input type="hidden" id="ldapResetMode" name="mode" value="custom">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="ldapResetSubmit"><i class="fas fa-key me-1" aria-hidden="true"></i>Save &amp; show password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade ldap-modal" id="ldapCredModal" tabindex="-1" aria-labelledby="ldapCredModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#166534;">
                <h5 class="modal-title" id="ldapCredModalLabel"><i class="fas fa-check-circle" aria-hidden="true"></i>eduroam details ready</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3" id="ldapCredNote">Give these details to the user now. The password cannot be read from LDAP later.</p>
                <div class="ldap-cred-out" id="ldapCredBox">
                    <div class="row-cred"><span class="lbl">Network</span><span class="val" id="ldapCredNetwork">eduroam</span></div>
                    <div class="row-cred"><span class="lbl">Username</span><span class="val" id="ldapCredUser"></span></div>
                    <div class="row-cred"><span class="lbl">Password</span><span class="val" id="ldapCredPass"></span></div>
                </div>
                <div class="ldap-cred-actions">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="ldapCopyCreds"><i class="fas fa-copy me-1" aria-hidden="true"></i>Copy all</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success btn-sm" data-bs-dismiss="modal" onclick="location.reload()">Done</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade ldap-modal" id="ldapViewModal" tabindex="-1" aria-labelledby="ldapViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ldapViewModalLabel"><i class="fas fa-eye" aria-hidden="true"></i>LDAP password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3" id="ldapViewNote">Reading the directory…</p>
                <div class="ldap-cred-out" id="ldapViewBox">
                    <div class="row-cred"><span class="lbl">Network</span><span class="val">eduroam</span></div>
                    <div class="row-cred"><span class="lbl">Username</span><span class="val" id="ldapViewUser"></span></div>
                    <div class="row-cred"><span class="lbl">Password</span><span class="val" id="ldapViewPass"></span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmLdapPasswordSync(form) {
    var box = form.querySelector('input[name="override"]');
    var override = box && box.checked;
    var text = override
        ? 'Replace every student LDAP password with that student\'s NIC? Passwords already stored in LDAP will be overwritten. Staff accounts are skipped. SIS login passwords stay as they are.'
        : 'Write each student\'s NIC into LDAP only where no directory password is stored? Existing LDAP passwords stay as they are. Staff accounts are skipped.';
    return confirm(text);
}
function startLdapPasswordActions() {
    if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return;
    }
    const resetModalEl = document.getElementById('ldapResetModal');
    const credModalEl = document.getElementById('ldapCredModal');
    if (!resetModalEl || !credModalEl) return;

    const resetModal = new bootstrap.Modal(resetModalEl);
    const credModal = new bootstrap.Modal(credModalEl);
    const modeHidden = document.getElementById('ldapResetMode');
    const customWrap = document.getElementById('ldapCustomPasswordWrap');
    const nicOption = document.getElementById('ldapResetNicOption');
    const nicLabel = document.getElementById('ldapResetNicLabel');
    const nicHint = document.getElementById('ldapNicHint');
    const passwordInput = document.getElementById('ldapNewPassword');
    const modeRadios = resetModalEl.querySelectorAll('input[name="ldap_mode"]');
    let currentNic = '';

    function selectedMode() {
        const checked = resetModalEl.querySelector('input[name="ldap_mode"]:checked');
        return checked ? checked.value : 'custom';
    }

    function syncModeUi() {
        const mode = selectedMode();
        modeHidden.value = mode;
        customWrap.style.display = mode === 'custom' ? '' : 'none';
        passwordInput.required = mode === 'custom';
        nicHint.classList.remove('is-on');
        nicHint.textContent = '';
        if (mode === 'nic' && currentNic) {
            nicHint.textContent = 'Password will be changed to NIC: ' + currentNic;
            nicHint.classList.add('is-on');
        } else if (mode === 'generate') {
            nicHint.textContent = 'A random 10-character password will be created and shown once.';
            nicHint.classList.add('is-on');
        }
    }

    modeRadios.forEach(function (radio) {
        radio.addEventListener('change', syncModeUi);
    });

    document.querySelectorAll('.ldap-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = this.getAttribute('data-copy') || '';
            if (!text) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    btn.textContent = 'Copied';
                    setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
                });
            }
        });
    });

    document.querySelectorAll('.ldap-reset-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('ldapResetUserId').value = this.dataset.userId || '';
            document.getElementById('ldapResetUsername').textContent = this.dataset.username || '';
            document.getElementById('ldapResetName').textContent = this.dataset.name || this.dataset.username || '—';
            currentNic = this.dataset.nic || '';
            const isStudent = (this.dataset.type || '') === 'student' && currentNic !== '';
            nicOption.disabled = !isStudent;
            nicLabel.style.display = isStudent ? '' : 'none';
            const customRadio = resetModalEl.querySelector('input[name="ldap_mode"][value="custom"]');
            if (customRadio) customRadio.checked = true;
            passwordInput.value = '';
            syncModeUi();
            resetModal.show();
            setTimeout(function () { if (customWrap.style.display !== 'none') passwordInput.focus(); }, 250);
        });
    });

    document.getElementById('ldapResetForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const userId = document.getElementById('ldapResetUserId').value;
        const mode = selectedMode();
        const body = new URLSearchParams();
        body.set('user_id', userId);
        body.set('mode', mode);
        if (mode === 'custom') {
            const pw = passwordInput.value || '';
            if (pw.length < 6) {
                alert('Password must be at least 6 characters.');
                passwordInput.focus();
                return;
            }
            body.set('new_password', pw);
        }

        const submitBtn = document.getElementById('ldapResetSubmit');
        submitBtn.disabled = true;
        fetch('<?php echo APP_URL; ?>/admin/reset-password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
        .then(function (r) { return r.text(); })
        .then(function (text) {
            try {
                return JSON.parse(text);
            } catch (err) {
                throw new Error('Password change did not return a result. Reload the page and try again.');
            }
        })
        .then(function (data) {
            submitBtn.disabled = false;
            if (!data.success) {
                alert(data.message || 'Password change failed');
                return;
            }
            resetModal.hide();
            const note = document.getElementById('ldapCredNote');
            if (note) {
                note.textContent = data.ldap_ok === false
                    ? (data.message || 'Password saved for SIS. LDAP was not updated.')
                    : 'Saved for SIS and LDAP. Give these details to the user now. The password cannot be read from LDAP later.';
            }
            document.getElementById('ldapCredNetwork').textContent = data.network || 'eduroam';
            document.getElementById('ldapCredUser').textContent = data.wifi_username || '';
            document.getElementById('ldapCredPass').textContent = data.wifi_password || '';
            credModal.show();
        })
        .catch(function (err) {
            submitBtn.disabled = false;
            alert(err && err.message ? err.message : 'Could not change the password. Check the network and try again.');
        });
    });

    document.querySelectorAll('.ldap-create-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const username = this.dataset.username || '';
            const nic = this.dataset.nic || '';
            if (!confirm('Create LDAP user ' + username + ' and set the Wi-Fi password to the NIC' + (nic ? ' (' + nic + ')' : '') + '? SIS login will use the same password.')) {
                return;
            }
            const body = new URLSearchParams();
            body.set('user_id', this.dataset.userId || '');
            btn.disabled = true;
            fetch('<?php echo APP_URL; ?>/admin/ldap-create-user', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            })
            .then(function (r) { return r.text(); })
            .then(function (text) {
                try {
                    return JSON.parse(text);
                } catch (err) {
                    throw new Error('Create LDAP user did not return a result. Reload the page and try again.');
                }
            })
            .then(function (data) {
                btn.disabled = false;
                if (!data.success) {
                    alert(data.message || 'LDAP user was not created');
                    return;
                }
                const note = document.getElementById('ldapCredNote');
                if (note) {
                    note.textContent = data.message || 'LDAP user created. Wi-Fi and SIS password set to the NIC.';
                }
                document.getElementById('ldapCredNetwork').textContent = data.network || 'eduroam';
                document.getElementById('ldapCredUser').textContent = data.wifi_username || username;
                document.getElementById('ldapCredPass').textContent = data.wifi_password || nic;
                credModal.show();
            })
            .catch(function (err) {
                btn.disabled = false;
                alert(err && err.message ? err.message : 'Could not create the LDAP user.');
            });
        });
    });

    const viewModalEl = document.getElementById('ldapViewModal');
    const viewModal = viewModalEl ? new bootstrap.Modal(viewModalEl) : null;
    document.querySelectorAll('.ldap-view-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!viewModal) return;
            const username = this.dataset.username || '';
            const note = document.getElementById('ldapViewNote');
            const pass = document.getElementById('ldapViewPass');
            document.getElementById('ldapViewUser').textContent = username;
            pass.textContent = '…';
            note.textContent = 'Reading the directory…';
            viewModal.show();
            const body = new URLSearchParams();
            body.set('user_id', this.dataset.userId || '');
            fetch('<?php echo APP_URL; ?>/admin/ldap-password-view', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            })
            .then(function (r) { return r.text(); })
            .then(function (text) {
                try {
                    return JSON.parse(text);
                } catch (err) {
                    throw new Error('View password did not return a result. Reload the page and try again.');
                }
            })
            .then(function (data) {
                if (!data.success) {
                    pass.textContent = '—';
                    note.textContent = data.message || 'LDAP password could not be read.';
                    return;
                }
                document.getElementById('ldapViewUser').textContent = data.username || username;
                if (data.password) {
                    pass.textContent = data.password;
                    note.textContent = data.message || 'Password read from LDAP.';
                } else {
                    pass.textContent = 'Cannot be shown';
                    note.textContent = data.message || 'The LDAP password is a hash and cannot be read.';
                }
            })
            .catch(function (err) {
                pass.textContent = '—';
                note.textContent = err && err.message ? err.message : 'Could not read the LDAP password. Check the network and try again.';
            });
        });
    });

    document.getElementById('ldapCopyCreds').addEventListener('click', function () {
        const text = [
            'Network: ' + (document.getElementById('ldapCredNetwork').textContent || 'eduroam'),
            'Username: ' + (document.getElementById('ldapCredUser').textContent || ''),
            'Password: ' + (document.getElementById('ldapCredPass').textContent || '')
        ].join('\n');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text);
            this.innerHTML = '<i class="fas fa-check me-1" aria-hidden="true"></i>Copied';
            const btn = this;
            setTimeout(function () { btn.innerHTML = '<i class="fas fa-copy me-1" aria-hidden="true"></i>Copy all'; }, 1200);
        }
    });
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startLdapPasswordActions);
} else {
    startLdapPasswordActions();
}
</script>
