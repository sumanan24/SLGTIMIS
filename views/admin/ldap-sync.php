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
.ldap-wifi-box { background:#f5f8fd; border:1px solid #dbe4f0; border-radius:.65rem; padding:.85rem 1rem; margin-bottom:1rem; }
.ldap-wifi-box h5 { margin:0 0 .35rem; font-size:.95rem; font-weight:700; color:#0b2545; }
.ldap-wifi-box p, .ldap-wifi-box li { margin:0; font-size:.82rem; color:#475569; }
.ldap-wifi-box ul { margin:.35rem 0 0; padding-left:1.1rem; }
.ldap-cred code { font-size:.8rem; user-select:all; }
.ldap-pass-hint { font-size:.78rem; color:#64748b; }
.ldap-cred-out { background:#0b2545; color:#fff; border-radius:.55rem; padding:.85rem 1rem; font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.86rem; }
.ldap-cred-out .lbl { color:#93c5fd; font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; display:block; margin-bottom:.15rem; }
.ldap-cred-out .row-cred { margin-bottom:.55rem; }
.ldap-cred-out .row-cred:last-child { margin-bottom:0; }
</style>
<div class="container-fluid px-3 px-lg-4 py-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1 fw-bold">eduroam / LDAP identity</h4>
            <p class="text-muted small mb-0">When someone changes a password in SIS, that password is written to LDAP. Moodle and RADIUS (eduroam Wi‑Fi) then use the directory. Stored passwords cannot be read back — use Reset to set a new one and show it once.</p>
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
    <p class="small text-muted mb-3"><?php echo $withPassword; ?> + <?php echo $noPassword; ?> = <?php echo $activeSis; ?> active SIS accounts. <?php echo $missingLdap; ?> are missing from LDAP. SIS records were not changed. A password already stored only as a SIS hash cannot be copied into LDAP.</p>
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
        <h5><i class="fas fa-wifi me-1"></i>eduroam Wi‑Fi credentials</h5>
        <ul>
            <li><strong>Network:</strong> <code>eduroam</code></li>
            <li><strong>Username:</strong> SIS username exactly (keep slashes; do <em>not</em> add <code>@slgti.ac.lk</code>)</li>
            <li><strong>Password:</strong> same as the SIS login password after it is synced to LDAP</li>
            <li><strong>Students (first login):</strong> username and first password are usually the NIC until they change it</li>
            <li><strong>Method:</strong> EAP-TTLS + PAP — see <a href="<?php echo $e($eduroamHelpUrl); ?>" target="_blank" rel="noopener">setup guide</a></li>
        </ul>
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

    <div class="table-responsive border rounded">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>eduroam username</th>
                    <th>Wi‑Fi password</th>
                    <th>Department</th>
                    <th>Type</th>
                    <th>LDAP status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No accounts match these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row):
                        $wifiUser = (string) ($row['wifi_username'] ?? $row['username'] ?? '');
                        $initial = trim((string) ($row['initial_password'] ?? ''));
                        $type = (string) ($row['type'] ?? '');
                        $status = (string) ($row['status'] ?? '');
                    ?>
                        <tr>
                            <td><?php echo $e($row['name'] ?? ''); ?></td>
                            <td class="ldap-cred">
                                <code title="Copy into the eduroam username field"><?php echo $e($wifiUser); ?></code>
                                <button type="button" class="btn btn-link btn-sm p-0 ms-1 ldap-copy" data-copy="<?php echo $e($wifiUser); ?>" title="Copy username">Copy</button>
                            </td>
                            <td>
                                <?php if ($status === 'match'): ?>
                                    <span class="ldap-pass-hint">Set in directory · same as SIS login<br>(value cannot be shown — reset to issue a new one)</span>
                                <?php elseif ($status === 'waiting'): ?>
                                    <span class="ldap-pass-hint text-warning">No directory password yet — reset to enable Wi‑Fi</span>
                                    <?php if ($type === 'student' && $initial !== ''): ?>
                                        <div class="small mt-1">First password hint (NIC): <code><?php echo $e($initial); ?></code></div>
                                    <?php endif; ?>
                                <?php elseif ($status === 'missing'): ?>
                                    <span class="ldap-pass-hint text-danger">Account missing from LDAP — sync missing, then reset password</span>
                                <?php else: ?>
                                    <span class="ldap-pass-hint">LDAP unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $e(($row['department'] ?? '') !== '' ? $row['department'] : '—'); ?></td>
                            <td><?php echo $e(ucfirst($type)); ?></td>
                            <td><?php echo $e($statusLabel[$status] ?? $status); ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary ldap-reset-btn"
                                    data-user-id="<?php echo (int) ($row['user_id'] ?? 0); ?>"
                                    data-username="<?php echo $e($wifiUser); ?>"
                                    data-type="<?php echo $e($type); ?>"
                                    data-nic="<?php echo $e($initial); ?>">
                                    Reset password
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

<div class="modal fade" id="ldapResetModal" tabindex="-1" aria-labelledby="ldapResetModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ldapResetModalLabel">Reset eduroam / SIS password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ldapResetForm">
                <div class="modal-body">
                    <p class="small mb-3">Sets the same new password for <strong id="ldapResetUsername"></strong> in SIS and LDAP (eduroam Wi‑Fi).</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="ldapResetMode">How to set password</label>
                        <select class="form-select form-select-sm" id="ldapResetMode" name="mode">
                            <option value="custom">Enter a custom password</option>
                            <option value="generate">Generate a random password</option>
                            <option value="nic" id="ldapResetNicOption">Reset to student NIC</option>
                        </select>
                    </div>
                    <div class="mb-3" id="ldapCustomPasswordWrap">
                        <label class="form-label small fw-semibold" for="ldapNewPassword">New password</label>
                        <input type="text" class="form-control form-control-sm" id="ldapNewPassword" name="new_password" minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
                        <div class="form-text">Shown in plain text so you can tell the user. They should change it after connecting.</div>
                    </div>
                    <div class="alert alert-warning py-2 small mb-0" id="ldapNicHint" style="display:none;"></div>
                    <input type="hidden" id="ldapResetUserId" name="user_id" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="ldapResetSubmit">Reset &amp; show password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ldapCredModal" tabindex="-1" aria-labelledby="ldapCredModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="ldapCredModalLabel">Give these eduroam details to the user</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">This password is shown only now. It cannot be read from LDAP later.</p>
                <div class="ldap-cred-out" id="ldapCredBox">
                    <div class="row-cred"><span class="lbl">Network</span><span id="ldapCredNetwork">eduroam</span></div>
                    <div class="row-cred"><span class="lbl">Username</span><span id="ldapCredUser"></span></div>
                    <div class="row-cred"><span class="lbl">Password</span><span id="ldapCredPass"></span></div>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm mt-3" id="ldapCopyCreds">Copy all</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success btn-sm" data-bs-dismiss="modal" onclick="location.reload()">Done</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const resetModalEl = document.getElementById('ldapResetModal');
    const credModalEl = document.getElementById('ldapCredModal');
    if (!resetModalEl || !credModalEl) return;

    const resetModal = new bootstrap.Modal(resetModalEl);
    const credModal = new bootstrap.Modal(credModalEl);
    const modeSelect = document.getElementById('ldapResetMode');
    const customWrap = document.getElementById('ldapCustomPasswordWrap');
    const nicOption = document.getElementById('ldapResetNicOption');
    const nicHint = document.getElementById('ldapNicHint');
    const passwordInput = document.getElementById('ldapNewPassword');
    let currentNic = '';

    function syncModeUi() {
        const mode = modeSelect.value;
        customWrap.style.display = mode === 'custom' ? '' : 'none';
        passwordInput.required = mode === 'custom';
        if (mode === 'nic' && currentNic) {
            nicHint.style.display = '';
            nicHint.textContent = 'Password will be reset to NIC: ' + currentNic;
        } else if (mode === 'generate') {
            nicHint.style.display = '';
            nicHint.textContent = 'A random 10-character password will be created and shown once.';
        } else {
            nicHint.style.display = 'none';
        }
    }
    modeSelect.addEventListener('change', syncModeUi);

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
            currentNic = this.dataset.nic || '';
            const isStudent = (this.dataset.type || '') === 'student' && currentNic !== '';
            nicOption.disabled = !isStudent;
            nicOption.hidden = !isStudent;
            modeSelect.value = 'custom';
            passwordInput.value = '';
            syncModeUi();
            resetModal.show();
        });
    });

    document.getElementById('ldapResetForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const userId = document.getElementById('ldapResetUserId').value;
        const mode = modeSelect.value;
        const body = new URLSearchParams();
        body.set('user_id', userId);
        body.set('mode', mode);
        if (mode === 'custom') {
            const pw = passwordInput.value || '';
            if (pw.length < 6) {
                alert('Password must be at least 6 characters.');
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
        .then(function (r) { return r.json(); })
        .then(function (data) {
            submitBtn.disabled = false;
            if (!data.success) {
                alert(data.message || 'Reset failed');
                return;
            }
            resetModal.hide();
            document.getElementById('ldapCredNetwork').textContent = data.network || 'eduroam';
            document.getElementById('ldapCredUser').textContent = data.wifi_username || '';
            document.getElementById('ldapCredPass').textContent = data.wifi_password || '';
            credModal.show();
        })
        .catch(function () {
            submitBtn.disabled = false;
            alert('Could not reset the password. Check the network and try again.');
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
            this.textContent = 'Copied';
            const btn = this;
            setTimeout(function () { btn.textContent = 'Copy all'; }, 1200);
        }
    });
})();
</script>
