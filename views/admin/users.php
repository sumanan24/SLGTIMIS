<div class="container-fluid px-3 px-md-4 py-3 py-md-4">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-users-cog me-2"></i>User Management</h4>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?php echo APP_URL; ?>/admin/backup-db" class="btn btn-light btn-sm fw-bold">
                    <i class="fas fa-download me-1 text-primary"></i> SQL to PC
                </a>
                <a href="<?php echo APP_URL; ?>/admin/backup-files" class="btn btn-outline-light btn-sm fw-bold" download>
                    <i class="fas fa-file-archive me-1"></i> Files ZIP to PC
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (isset($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($lockedCount)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong><?php echo $lockedCount; ?></strong> account(s) are currently locked.
                </div>
            <?php endif; ?>

            <div class="alert alert-info py-2 mb-4">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Backup to your PC or laptop:</strong> click <strong>SQL to PC</strong> or <strong>Files ZIP to PC</strong> above.
                Your browser will save the file to your <strong>Downloads</strong> folder (e.g. <code>backup_sisslgti_….sql</code> or <code>files_backup_….zip</code>).
            </div>
            
            <!-- Filters Section -->
            <div class="card mb-4 border-0" style="background-color: #f8f9fa;">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="fas fa-filter me-2"></i>Filters</h5>
                    <form method="GET" action="<?php echo APP_URL; ?>/admin/users" id="filterForm">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>" 
                                       placeholder="Username, Email, or ID">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="username_type" class="form-label">Student username</label>
                                <select class="form-select" id="username_type" name="username_type">
                                    <option value="">All</option>
                                    <option value="nic" <?php echo (isset($filters['username_type']) && $filters['username_type'] === 'nic') ? 'selected' : ''; ?>>NIC</option>
                                    <option value="reg" <?php echo (isset($filters['username_type']) && $filters['username_type'] === 'reg') ? 'selected' : ''; ?>>Registration number</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label for="academic_year" class="form-label">Academic year</label>
                                <select class="form-select" id="academic_year" name="academic_year">
                                    <option value="">All</option>
                                    <?php foreach (($academicYears ?? []) as $year): ?>
                                        <option value="<?php echo htmlspecialchars($year); ?>" <?php echo (isset($filters['academic_year']) && $filters['academic_year'] === $year) ? 'selected' : ''; ?>><?php echo htmlspecialchars($year); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All</option>
                                    <option value="1" <?php echo (isset($filters['status']) && $filters['status'] == '1') ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo (isset($filters['status']) && $filters['status'] == '0') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <label for="lock_status" class="form-label">Lock Status</label>
                                <select class="form-select" id="lock_status" name="lock_status">
                                    <option value="">All</option>
                                    <option value="locked" <?php echo (isset($filters['lock_status']) && $filters['lock_status'] == 'locked') ? 'selected' : ''; ?>>Locked</option>
                                    <option value="unlocked" <?php echo (isset($filters['lock_status']) && $filters['lock_status'] == 'unlocked') ? 'selected' : ''; ?>>Unlocked</option>
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <label for="has_login" class="form-label">Has Logged In</label>
                                <select class="form-select" id="has_login" name="has_login">
                                    <option value="">All</option>
                                    <option value="yes" <?php echo (isset($filters['has_login']) && $filters['has_login'] == 'yes') ? 'selected' : ''; ?>>Yes</option>
                                    <option value="no" <?php echo (isset($filters['has_login']) && $filters['has_login'] == 'no') ? 'selected' : ''; ?>>No</option>
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <label for="order_by" class="form-label">Sort By</label>
                                <select class="form-select" id="order_by" name="order_by">
                                    <option value="user_name" <?php echo (isset($filters['order_by']) && $filters['order_by'] == 'user_name') ? 'selected' : ''; ?>>Username</option>
                                    <option value="user_id" <?php echo (isset($filters['order_by']) && $filters['order_by'] == 'user_id') ? 'selected' : ''; ?>>User ID</option>
                                    <option value="user_last_login_timestamp" <?php echo (isset($filters['order_by']) && $filters['order_by'] == 'user_last_login_timestamp') ? 'selected' : ''; ?>>Last Login</option>
                                    <option value="locked_at" <?php echo (isset($filters['order_by']) && $filters['order_by'] == 'locked_at') ? 'selected' : ''; ?>>Locked At</option>
                                </select>
                            </div>
                            
                            <div class="col-md-1">
                                <label for="order_dir" class="form-label">Order</label>
                                <select class="form-select" id="order_dir" name="order_dir">
                                    <option value="ASC" <?php echo (isset($filters['order_dir']) && $filters['order_dir'] == 'ASC') ? 'selected' : ''; ?>>ASC</option>
                                    <option value="DESC" <?php echo (isset($filters['order_dir']) && $filters['order_dir'] == 'DESC') ? 'selected' : ''; ?>>DESC</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Apply Filters
                                </button>
                                <a href="<?php echo APP_URL; ?>/admin/users" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                                <?php if (!empty($filters)): ?>
                                    <span class="badge bg-info ms-2">
                                        <?php echo count($users); ?> of <?php echo $totalUsers ?? count($users); ?> users shown
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-info ms-2">
                                        Total: <?php echo $totalUsers ?? count($users); ?> users
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <button type="button" class="btn btn-primary" id="changeSelectedNicBtn" disabled>
                    <i class="fas fa-id-card me-1"></i>Change selected to NIC
                </button>
                <span class="text-muted small" id="nicPickCount">Select registration-number logins, then change them to the NIC shown. Passwords stay the same.</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width:2.5rem;"><input type="checkbox" class="form-check-input" id="nicPickAll" title="Select all that can change to NIC"></th>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>NIC</th>
                            <th>Username type</th>
                            <th>Academic year</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Lock Status</th>
                            <th>Lock Reason</th>
                            <th>Locked At</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="13" class="text-center text-muted">No users found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <?php
                                $rowNic = strtoupper(trim((string) ($user['student_nic'] ?? '')));
                                $canUseNic = ($user['username_kind'] ?? '') === 'reg'
                                    && $rowNic !== ''
                                    && strcasecmp($rowNic, (string) $user['user_name']) !== 0;
                                ?>
                                <tr>
                                    <td>
                                        <?php if ($canUseNic): ?>
                                            <input type="checkbox" class="form-check-input nic-pick" value="<?php echo (int) $user['user_id']; ?>" data-username="<?php echo htmlspecialchars($user['user_name']); ?>" data-nic="<?php echo htmlspecialchars($rowNic); ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($user['user_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(trim((string) ($user['student_nic'] ?? '')) !== '' ? $user['student_nic'] : '—'); ?></td>
                                    <td>
                                        <?php if (($user['username_kind'] ?? '') === 'nic'): ?>
                                            <span class="badge bg-primary">NIC</span>
                                        <?php elseif (($user['username_kind'] ?? '') === 'reg'): ?>
                                            <span class="badge bg-info text-dark">Registration no.</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(($user['academic_year'] ?? '') !== '' ? $user['academic_year'] : '—'); ?></td>
                                    <td><?php echo htmlspecialchars($user['user_email'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($user['user_active'] == 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['account_locked']) && $user['account_locked'] == 1): ?>
                                            <span class="badge bg-danger">Locked</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Unlocked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['lock_reason'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if (!empty($user['locked_at'])): ?>
                                            <?php echo date('Y-m-d H:i:s', strtotime($user['locked_at'])); ?>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['user_last_login_timestamp'])): ?>
                                            <?php echo date('Y-m-d H:i:s', $user['user_last_login_timestamp']); ?>
                                        <?php else: ?>
                                            Never
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['account_locked']) && $user['account_locked'] == 1): ?>
                                            <button class="btn btn-sm btn-success unlock-btn" data-user-id="<?php echo $user['user_id']; ?>" data-username="<?php echo htmlspecialchars($user['user_name']); ?>">
                                                <i class="fas fa-unlock me-1"></i>Unlock
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-primary reset-password-btn" data-user-id="<?php echo $user['user_id']; ?>" data-username="<?php echo htmlspecialchars($user['user_name']); ?>">
                                            <i class="fas fa-key me-1"></i>Change Password
                                        </button>
                                        <?php if ($canUseNic): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary change-nic-btn mt-1" data-user-id="<?php echo (int) $user['user_id']; ?>" data-username="<?php echo htmlspecialchars($user['user_name']); ?>" data-nic="<?php echo htmlspecialchars($rowNic); ?>">
                                                <i class="fas fa-id-card me-1"></i>Change to NIC
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Unlock Account Modal -->
<div class="modal fade" id="unlockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unlock Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to unlock the account for <strong id="unlockUsername"></strong>?</p>
                <p class="text-muted small">This will allow the user to log in again.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmUnlock">Unlock Account</button>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resetPasswordForm">
                <div class="modal-body">
                    <p>Set a new password for <strong id="resetPasswordUsername"></strong>. The same password is saved for SIS login and LDAP (eduroam).</p>
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New password</label>
                        <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
                    </div>
                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">Confirm password</label>
                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Type the same password again">
                    </div>
                    <input type="hidden" id="resetUserId" name="user_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentUserId = null;
    
    // Unlock Account
    const unlockModal = new bootstrap.Modal(document.getElementById('unlockModal'));
    document.querySelectorAll('.unlock-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentUserId = this.dataset.userId;
            document.getElementById('unlockUsername').textContent = this.dataset.username;
            unlockModal.show();
        });
    });
    
    document.getElementById('confirmUnlock').addEventListener('click', function() {
        if (!currentUserId) return;
        
        fetch('<?php echo APP_URL; ?>/admin/unlock-account', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'user_id=' + encodeURIComponent(currentUserId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Account unlocked successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while unlocking the account.');
        });
    });
    
    // Reset Password
    const resetPasswordModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
    document.querySelectorAll('.reset-password-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentUserId = this.dataset.userId;
            document.getElementById('resetUserId').value = currentUserId;
            document.getElementById('resetPasswordUsername').textContent = this.dataset.username;
            document.getElementById('resetPasswordForm').reset();
            resetPasswordModal.show();
        });
    });
    
    const nicPickAll = document.getElementById('nicPickAll');
    const nicPickCount = document.getElementById('nicPickCount');
    const changeSelectedNicBtn = document.getElementById('changeSelectedNicBtn');
    const nicPicks = () => Array.from(document.querySelectorAll('.nic-pick'));
    function refreshNicPick() {
        const boxes = nicPicks();
        const chosen = boxes.filter(box => box.checked);
        if (changeSelectedNicBtn) changeSelectedNicBtn.disabled = chosen.length === 0;
        if (nicPickCount) {
            nicPickCount.textContent = chosen.length
                ? chosen.length + ' selected. Passwords stay the same.'
                : 'Select registration-number logins, then change them to the NIC shown. Passwords stay the same.';
        }
        if (nicPickAll) nicPickAll.checked = boxes.length > 0 && chosen.length === boxes.length;
    }
    nicPicks().forEach(box => box.addEventListener('change', refreshNicPick));
    if (nicPickAll) {
        nicPickAll.addEventListener('change', function() {
            nicPicks().forEach(box => { box.checked = nicPickAll.checked; });
            refreshNicPick();
        });
    }
    if (changeSelectedNicBtn) {
        changeSelectedNicBtn.addEventListener('click', function() {
            const chosen = nicPicks().filter(box => box.checked);
            if (!chosen.length) return;
            const preview = chosen.slice(0, 8).map(box => box.dataset.username + ' → ' + box.dataset.nic).join('\n');
            const more = chosen.length > 8 ? '\n…and ' + (chosen.length - 8) + ' more' : '';
            if (!confirm('Change ' + chosen.length + ' username' + (chosen.length === 1 ? '' : 's') + ' to NIC?\n\n' + preview + more + '\n\nPasswords stay the same.')) return;
            const body = chosen.map(box => 'user_ids[]=' + encodeURIComponent(box.value)).join('&');
            changeSelectedNicBtn.disabled = true;
            fetch('<?php echo APP_URL; ?>/admin/change-usernames-nic', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body
            })
            .then(response => response.json())
            .then(data => {
                const skipped = Array.isArray(data.skipped) && data.skipped.length ? '\n\nNot changed:\n' + data.skipped.join('\n') : '';
                alert((data.message || 'Done.') + skipped);
                if (data.updated > 0) location.reload();
                else refreshNicPick();
            })
            .catch(() => {
                alert('An error occurred while changing the usernames.');
                refreshNicPick();
            });
        });
    }

    document.querySelectorAll('.change-nic-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const username = this.dataset.username || '';
            const nic = this.dataset.nic || '';
            const userId = this.dataset.userId || '';
            const ok = confirm('Change this login to the NIC?\n\nUsername: ' + username + '\nNIC: ' + nic + '\n\nThe password stays the same.');
            if (!ok) return;
            fetch('<?php echo APP_URL; ?>/admin/change-username-nic', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(userId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message || 'Username was not changed.');
                }
            })
            .catch(() => alert('An error occurred while changing the username.'));
        });
    });

    document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (newPassword !== confirmPassword) {
            alert('Passwords do not match!');
            return;
        }
        
        if (newPassword.length < 6) {
            alert('Password must be at least 6 characters long!');
            return;
        }
        
        fetch('<?php echo APP_URL; ?>/admin/reset-password', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'user_id=' + encodeURIComponent(currentUserId) + '&new_password=' + encodeURIComponent(newPassword)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Password saved for SIS and LDAP (eduroam).');
                resetPasswordModal.hide();
                document.getElementById('resetPasswordForm').reset();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while resetting the password.');
        });
    });
});
</script>


