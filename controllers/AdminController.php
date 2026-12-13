<?php
/**
 * Admin Controller
 * Handles admin-only security features: unlocking accounts, resetting passwords, viewing activity logs
 */

class AdminController extends Controller {
    
    /**
     * Check if current user is admin
     */
    private function checkAdmin() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        
        if (!$userModel->isAdmin($_SESSION['user_id'])) {
            $_SESSION['error'] = 'Access denied. Admin privileges required.';
            $this->redirect('dashboard');
            return false;
        }
        
        return true;
    }
    
    /**
     * User Management - List all users with lock status and filters
     */
    public function users() {
        if (!$this->checkAdmin()) {
            return;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();
        
        try {
            // Get filter parameters
            $filters = [
                'search' => $this->get('search', ''),
                'status' => $this->get('status', ''),
                'lock_status' => $this->get('lock_status', ''),
                'has_login' => $this->get('has_login', ''),
                'username_type' => $this->get('username_type', ''),
                'academic_year' => $this->get('academic_year', ''),
                'order_by' => $this->get('order_by', 'user_name'),
                'order_dir' => $this->get('order_dir', 'ASC')
            ];
            
            // Remove empty filters
            $filters = array_filter($filters, function($value) {
                return $value !== '';
            });
            
            $users = $userModel->getAllUsersWithLockStatus($filters);
            $lockedCount = count($userModel->getLockedAccounts());
            $totalUsers = count($userModel->getAllUsersWithLockStatus([])); // Get total without filters
            require_once BASE_PATH . '/models/StudentModel.php';
            $studentModel = new StudentModel();
            
            $data = [
                'title' => 'User Management',
                'page' => 'admin-users',
                'users' => $users,
                'lockedCount' => $lockedCount,
                'totalUsers' => $totalUsers,
                'academicYears' => $studentModel->getAcademicYears(),
                'filters' => $filters,
                'message' => $_SESSION['message'] ?? null,
                'error' => $_SESSION['error'] ?? null
            ];
            
            unset($_SESSION['message'], $_SESSION['error']);
            return $this->view('admin/users', $data);
        } catch (Exception $e) {
            $data = [
                'title' => 'User Management',
                'error' => 'Error loading users: ' . $e->getMessage()
            ];
            return $this->view('admin/users', $data);
        }
    }
    
    /**
     * Unlock user account (AJAX)
     */
    public function unlockAccount() {
        if (!$this->checkAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }
        
        $userId = $this->post('user_id');
        
        if (empty($userId)) {
            $this->json(['success' => false, 'message' => 'User ID is required'], 400);
            return;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        require_once BASE_PATH . '/models/LoginAttemptModel.php';
        
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();
        $loginAttemptModel = new LoginAttemptModel();
        
        try {
            $user = $userModel->find($userId);
            
            if (!$user) {
                $this->json(['success' => false, 'message' => 'User not found'], 404);
                return;
            }
            
            // Unlock account
            $result = $userModel->unlockAccount($userId, $_SESSION['user_id']);
            
            if ($result) {
                // Clear failed login attempts
                $loginAttemptModel->clearFailedAttempts($user['user_name']);
                
                // Log the action
                $activityLogger->log(
                    'account_unlocked',
                    "Account unlocked by admin",
                    'success',
                    $userId,
                    $user['user_name']
                );
                
                $this->json([
                    'success' => true,
                    'message' => 'Account unlocked successfully'
                ]);
            } else {
                $this->json(['success' => false, 'message' => 'Failed to unlock account'], 500);
            }
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
    
    /**
     * Reset user password (AJAX). Also writes the plain password to LDAP for eduroam.
     */
    public function resetPassword() {
        if (!$this->checkAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }
        
        $userId = (int) $this->post('user_id');
        $mode = strtolower(trim((string) $this->post('mode', 'custom')));
        $newPassword = (string) $this->post('new_password', '');
        
        if ($userId <= 0) {
            $this->json(['success' => false, 'message' => 'User ID is required'], 400);
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();
        
        try {
            $user = $userModel->find($userId);
            
            if (!$user) {
                $this->json(['success' => false, 'message' => 'User not found'], 404);
                return;
            }

            $username = trim((string) ($user['user_name'] ?? ''));
            $userTable = (string) ($user['user_table'] ?? '');

            if ($mode === 'nic') {
                if ($userTable !== 'student') {
                    $this->json(['success' => false, 'message' => 'NIC reset is only for student accounts'], 400);
                    return;
                }
                $newPassword = $this->studentNicForUser($user);
                if ($newPassword === '') {
                    $this->json(['success' => false, 'message' => 'Student NIC was not found'], 400);
                    return;
                }
            } elseif ($mode === 'generate') {
                $newPassword = $this->generateWifiPassword();
            }

            if ($newPassword === '') {
                $this->json(['success' => false, 'message' => 'User ID and new password are required'], 400);
                return;
            }
            
            // Validate password strength (minimum 6 characters)
            if (strlen($newPassword) < 6) {
                $this->json(['success' => false, 'message' => 'Password must be at least 6 characters long'], 400);
                return;
            }
            
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $result = $userModel->resetPassword($userId, $passwordHash, $_SESSION['user_id']);
            
            if ($result) {
                require_once BASE_PATH . '/helpers/SisLdap.php';
                $ldap = SisLdap::syncPasswordForUserId($userId, $newPassword);
                $activityLogger->log(
                    'password_reset',
                    $ldap['ok']
                        ? 'Password reset by admin and written to LDAP'
                        : 'Password reset by admin. LDAP was not updated: ' . $ldap['message'],
                    $ldap['ok'] ? 'success' : 'warning',
                    $userId,
                    $username
                );

                $message = $ldap['ok']
                    ? 'Password saved for SIS and LDAP (eduroam). Username: ' . $username
                    : 'Password saved for SIS. LDAP was not updated: ' . $ldap['message'];
                $this->json([
                    'success' => true,
                    'message' => $message,
                    'ldap_ok' => $ldap['ok'],
                    'wifi_username' => $username,
                    'wifi_password' => $newPassword,
                    'network' => 'eduroam',
                ]);
            } else {
                $this->json(['success' => false, 'message' => 'Failed to reset password'], 500);
            }
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Change a student login from the registration number to the NIC.
     * The password is left as it is.
     */
    public function changeUsernameToNic() {
        if (!$this->checkAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }

        $userId = (int) $this->post('user_id');
        if ($userId <= 0) {
            $this->json(['success' => false, 'message' => 'User ID is required'], 400);
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();

        try {
            $result = $this->applyUsernameToNic($userModel, $activityLogger, $userId);
            $this->json([
                'success' => $result['ok'],
                'message' => $result['message'],
                'username' => $result['username'] ?? '',
            ], $result['ok'] ? 200 : 400);
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Change several student logins from registration number to NIC.
     */
    public function changeUsernamesToNic() {
        if (!$this->checkAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }

        $rawIds = $this->post('user_ids', []);
        if (!is_array($rawIds)) {
            $rawIds = [$rawIds];
        }
        $ids = [];
        foreach ($rawIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if ($ids === []) {
            $this->json(['success' => false, 'message' => 'Select at least one student'], 400);
            return;
        }
        if (count($ids) > 500) {
            $this->json(['success' => false, 'message' => 'Select 500 students or fewer at a time'], 400);
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();

        $updated = 0;
        $skipped = [];
        foreach ($ids as $userId) {
            $result = $this->applyUsernameToNic($userModel, $activityLogger, $userId);
            if ($result['ok']) {
                $updated++;
                continue;
            }
            $skipped[] = ($result['username'] !== '' ? $result['username'] . ': ' : '') . $result['message'];
        }

        $message = $updated . ' username' . ($updated === 1 ? '' : 's') . ' changed to NIC.';
        if ($skipped !== []) {
            $message .= ' ' . count($skipped) . ' not changed.';
        }
        $this->json([
            'success' => $updated > 0,
            'message' => $message,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);
    }

    /**
     * @return array{ok:bool,message:string,username:string}
     */
    private function applyUsernameToNic($userModel, $activityLogger, int $userId): array {
        $user = $userModel->find($userId);
        if (!$user || (string) ($user['user_table'] ?? '') !== 'student') {
            return ['ok' => false, 'message' => 'Student account was not found', 'username' => ''];
        }

        $current = trim((string) ($user['user_name'] ?? ''));
        $nic = strtoupper($this->studentNicForUser($user));
        if ($nic === '') {
            return ['ok' => false, 'message' => 'This student has no NIC', 'username' => $current];
        }
        if (!preg_match('/^(\d{9}[VX]|\d{12})$/', $nic)) {
            return ['ok' => false, 'message' => 'NIC ' . $nic . ' is not a valid 12-digit or 9-digit V/X number', 'username' => $current];
        }
        if (strcasecmp($current, $nic) === 0) {
            return ['ok' => false, 'message' => 'Username is already the NIC', 'username' => $current];
        }

        $taken = $userModel->findByUsername($nic);
        if ($taken && (int) $taken['user_id'] !== $userId) {
            return ['ok' => false, 'message' => 'NIC ' . $nic . ' is already used as a username', 'username' => $current];
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE `user` SET `user_name` = ? WHERE `user_id` = ? AND `user_table` = 'student'");
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Could not update the username', 'username' => $current];
        }
        $stmt->bind_param('si', $nic, $userId);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        if (!$ok) {
            return ['ok' => false, 'message' => 'Username was not changed', 'username' => $current];
        }

        $activityLogger->log(
            'username_changed',
            'Student username changed from ' . $current . ' to NIC ' . $nic,
            'success',
            $userId,
            $nic
        );
        return ['ok' => true, 'message' => 'Username changed to ' . $nic, 'username' => $nic];
    }

    /** @param array<string,mixed> $user */
    private function studentNicForUser(array $user): string
    {
        $username = trim((string) ($user['user_name'] ?? ''));
        if ($username === '') {
            return '';
        }
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT `student_nic` FROM `student`
             WHERE `student_id` = ? OR `student_nic` = ?
             LIMIT 1"
        );
        if (!$stmt) {
            return '';
        }
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return trim((string) ($row['student_nic'] ?? ''));
    }

    private function generateWifiPassword(int $length = 10): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }
    
    /**
     * Locked Accounts - View only locked accounts
     */
    public function lockedAccounts() {
        if (!$this->checkAdmin()) {
            return;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/ActivityLogger.php';
        
        $userModel = new UserModel();
        $activityLogger = new ActivityLogger();
        
        try {
            // Get filter parameters
            $search = $this->get('search', '');
            $status = $this->get('status', '');
            $hasLogin = $this->get('has_login', '');
            $orderBy = $this->get('order_by', 'locked_at');
            $orderDir = $this->get('order_dir', 'DESC');
            
            // Build filters - always filter for locked accounts
            $filters = [
                'lock_status' => 'locked',
                'order_by' => $orderBy,
                'order_dir' => $orderDir
            ];
            
            // Add optional filters
            if (!empty($search)) {
                $filters['search'] = $search;
            }
            if (!empty($status)) {
                $filters['status'] = $status;
            }
            if (!empty($hasLogin)) {
                $filters['has_login'] = $hasLogin;
            }
            
            $users = $userModel->getAllUsersWithLockStatus($filters);
            $lockedCount = count($userModel->getLockedAccounts());
            
            $data = [
                'title' => 'Locked Accounts',
                'page' => 'admin-locked-accounts',
                'users' => $users,
                'lockedCount' => $lockedCount,
                'filters' => $filters,
                'message' => $_SESSION['message'] ?? null,
                'error' => $_SESSION['error'] ?? null
            ];
            
            unset($_SESSION['message'], $_SESSION['error']);
            return $this->view('admin/locked-accounts', $data);
        } catch (Exception $e) {
            // Keep page usable even if query fails
            $search = $this->get('search', '');
            $status = $this->get('status', '');
            $hasLogin = $this->get('has_login', '');
            $orderBy = $this->get('order_by', 'locked_at');
            $orderDir = $this->get('order_dir', 'DESC');
            
            $filters = [
                'lock_status' => 'locked',
                'order_by' => $orderBy,
                'order_dir' => $orderDir
            ];
            if (!empty($search)) {
                $filters['search'] = $search;
            }
            if ($status !== '') {
                $filters['status'] = $status;
            }
            if (!empty($hasLogin)) {
                $filters['has_login'] = $hasLogin;
            }
            
            $data = [
                'title' => 'Locked Accounts',
                'page' => 'admin-locked-accounts',
                'users' => [],
                'lockedCount' => 0,
                'filters' => $filters,
                'message' => $_SESSION['message'] ?? null,
                'error' => 'Error loading locked accounts: ' . $e->getMessage()
            ];
            unset($_SESSION['message'], $_SESSION['error']);
            return $this->view('admin/locked-accounts', $data);
        }
    }
    
    /**
     * Activity Logs - View all activity logs
     */
    public function activityLogs() {
        if (!$this->checkAdmin()) {
            return;
        }
        
        require_once BASE_PATH . '/core/ActivityLogger.php';
        
        $activityLogger = new ActivityLogger();
        
        try {
            $page = (int)($this->get('page', 1));
            $perPage = 50;
            
            // Get filters
            $filters = [
                'username' => $this->get('username', ''),
                'activity_type' => $this->get('activity_type', ''),
                'status' => $this->get('status', ''),
                'date_from' => $this->get('date_from', ''),
                'date_to' => $this->get('date_to', '')
            ];
            
            // Remove empty filters
            $filters = array_filter($filters, function($value) {
                return $value !== '';
            });
            
            $logs = $activityLogger->getLogs($filters, $page, $perPage);
            $totalLogs = $activityLogger->getLogsCount($filters);
            $totalPages = ceil($totalLogs / $perPage);
            $activityTypes = $activityLogger->getActivityTypes();
            
            $data = [
                'title' => 'Activity Logs',
                'page' => 'admin-activity-logs',
                'logs' => $logs,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalLogs' => $totalLogs,
                'filters' => $filters,
                'activityTypes' => $activityTypes
            ];
            
            return $this->view('admin/activity-logs', $data);
        } catch (Exception $e) {
            $data = [
                'title' => 'Activity Logs',
                'error' => 'Error loading activity logs: ' . $e->getMessage()
            ];
            return $this->view('admin/activity-logs', $data);
        }
    }

    /**
     * Database Backup - Download full SQL file including data, triggers, routines, views, and events.
     */
    public function backupDb() {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            require_once BASE_PATH . '/helpers/BackupHelper.php';

            // A full dump is tens of MB: allow time/memory and stream it from a temp file.
            @set_time_limit(0);
            @ini_set('memory_limit', '512M');

            $dbName = DB_NAME;
            $filePath = BackupHelper::tryMysqldumpToFile($dbName);
            if ($filePath === null) {
                // mysqldump unavailable: build the dump in PHP, then sanitise and stream it from a file.
                $conn = Database::getInstance()->getConnection();
                $sql = BackupHelper::sanitizeSqlForImport(BackupHelper::generateSqlDump($conn, $dbName));
                $filePath = tempnam(sys_get_temp_dir(), 'slgti_dump_');
                if ($filePath === false || file_put_contents($filePath, $sql) === false) {
                    throw new RuntimeException('Could not write the temporary backup file.');
                }
                unset($sql);
            }

            require_once BASE_PATH . '/core/ActivityLogger.php';
            $activityLogger = new ActivityLogger();
            $activityLogger->log('database_backup', 'Full database backup downloaded by admin', 'success');

            $filename = 'backup_' . $dbName . '_' . date('Y-m-d_H-i-s') . '.sql';
            BackupHelper::streamFileDownloadAndExit($filePath, $filename, 'application/sql');
        } catch (Exception $e) {
            $_SESSION['error'] = 'Backup failed: ' . $e->getMessage();
            $this->redirect('admin/users');
        }
    }

    /**
     * File Backup - Download uploads and assets folders as a zip archive.
     */
    public function backupFiles() {
        if (!$this->checkAdmin()) {
            return;
        }

        try {
            require_once BASE_PATH . '/helpers/BackupHelper.php';

            $filename = 'files_backup_' . DB_NAME . '_' . date('Y-m-d_H-i-s') . '.zip';

            require_once BASE_PATH . '/core/ActivityLogger.php';
            $activityLogger = new ActivityLogger();
            $activityLogger->log('files_backup', 'File backup zip downloaded by admin', 'success');

            BackupHelper::streamFoldersZip(BackupHelper::defaultFileBackupDirs(), $filename);
        } catch (Exception $e) {
            $_SESSION['error'] = 'File backup failed: ' . $e->getMessage();
            $this->redirect('admin/users');
        }
    }

    /**
     * ADM / Admin: view sent SMS (local + Mobitel sync) and inbound replies.
     */
    public function smsMessages() {
        if (!$this->checkAdminOrADM()) {
            return;
        }

        require_once BASE_PATH . '/core/EnvLoader.php';
        EnvLoader::load();
        require_once BASE_PATH . '/services/MobitelSmsService.php';
        require_once BASE_PATH . '/models/SmsLogModel.php';

        if (empty($_SESSION['sms_messages_csrf'])) {
            $_SESSION['sms_messages_csrf'] = bin2hex(random_bytes(32));
        }

        $tab = strtolower(trim((string) $this->get('tab', 'sent')));
        if (!in_array($tab, ['sent', 'replies'], true)) {
            $tab = 'sent';
        }
        $search = trim((string) $this->get('q', ''));
        $page = max(1, (int) $this->get('page', 1));
        $message = $_SESSION['message'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['message'], $_SESSION['error']);

        $sms = new MobitelSmsService();
        $log = new SmsLogModel();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sent = (string) $this->post('csrf_token', '');
            $known = (string) ($_SESSION['sms_messages_csrf'] ?? '');
            if ($sent === '' || !hash_equals($known, $sent)) {
                $_SESSION['error'] = 'The form expired. Please try again.';
            } else {
                $_SESSION['sms_messages_csrf'] = bin2hex(random_bytes(32));
                $action = (string) $this->post('action', '');
                if ($action === 'sync_sent') {
                    $start = trim((string) $this->post('start_date', date('Y-m-d', strtotime('-7 days'))));
                    $end = trim((string) $this->post('end_date', date('Y-m-d')));
                    $res = $sms->syncSentReports($start, $end);
                    if (!empty($res['ok'])) {
                        $_SESSION['message'] = 'Synced ' . (int) $res['imported'] . ' sent message(s) from Mobitel (' . $start . ' to ' . $end . ').';
                    } else {
                        $_SESSION['error'] = 'Could not sync sent messages: ' . (string) ($res['error'] ?? 'unknown error');
                    }
                    $this->redirect('admin/sms-messages?tab=sent');
                    return;
                }
                if ($action === 'sync_replies') {
                    $res = $sms->syncInboxReplies();
                    if (!empty($res['ok'])) {
                        $_SESSION['message'] = 'Synced ' . (int) $res['imported'] . ' reply message(s) from Mobitel.';
                    } else {
                        $_SESSION['error'] = 'Could not sync replies: ' . (string) ($res['error'] ?? 'unknown error');
                    }
                    $this->redirect('admin/sms-messages?tab=replies');
                    return;
                }
            }
            $this->redirect('admin/sms-messages?tab=' . urlencode($tab));
            return;
        }

        $list = $tab === 'replies'
            ? $log->listInbox($page, 50, $search)
            : $log->listOutbox($page, 50, $search);

        return $this->view('admin/sms-messages', [
            'title' => 'SMS messages',
            'page' => 'admin-sms-messages',
            'tab' => $tab,
            'search' => $search,
            'currentPage' => $page,
            'total' => (int) ($list['total'] ?? 0),
            'totalPages' => max(1, (int) ceil(((int) ($list['total'] ?? 0)) / 50)),
            'rows' => $list['rows'] ?? [],
            'csrf_token' => (string) $_SESSION['sms_messages_csrf'],
            'message' => $message,
            'error' => $error,
            'hasLongNumber' => trim((string) (class_exists('EnvLoader', false) ? EnvLoader::get('MOBITEL_SMS_LONG_NUMBER', '') : '')) !== '',
            'hasShortCode' => trim((string) (class_exists('EnvLoader', false) ? EnvLoader::get('MOBITEL_SMS_SHORTCODE', '') : '')) !== '',
            'alias' => trim((string) (class_exists('EnvLoader', false) ? EnvLoader::get('MOBITEL_SMS_ALIAS', '') : '')),
        ]);
    }

    /**
     * Admin-only Mobitel gateway check. Credentials stay on the server.
     */
    public function smsGateway() {
        if (!$this->checkAdmin()) {
            return;
        }

        if (empty($_SESSION['sms_test_csrf'])) {
            $_SESSION['sms_test_csrf'] = bin2hex(random_bytes(32));
        }

        require_once BASE_PATH . '/services/MobitelSmsService.php';
        $sms = new MobitelSmsService();
        $results = $sms->configurationStatus();
        $lastCode = trim((string) ($_SESSION['sms_gateway_last_code'] ?? ''));
        if ($lastCode !== '') {
            $results[] = [
                'name' => 'Last SMS response code',
                'ok' => $lastCode === '200',
                'detail' => $lastCode,
            ];
        }
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sent = (string) $this->post('csrf_token', '');
            $known = (string) $_SESSION['sms_test_csrf'];
            if ($sent === '' || !hash_equals($known, $sent)) {
                $error = 'The form expired. Please try again.';
            } else {
                $_SESSION['sms_test_csrf'] = bin2hex(random_bytes(32));
                $mobile = trim((string) $this->post('test_mobile', ''));
                $send = $this->post('send_test', '') === '1';
                try {
                    $sms->setLogContext('gateway_test', (string) ($_SESSION['user_name'] ?? 'admin'));
                    $results = $sms->runAdminTests($mobile, $send);
                    foreach ($results as $row) {
                        if (($row['name'] ?? '') === 'Last SMS response code') {
                            $_SESSION['sms_gateway_last_code'] = (string) ($row['detail'] ?? '');
                        }
                    }
                } catch (Throwable $e) {
                    $error = 'The gateway test could not be completed.';
                    error_log('[MobitelSMS] admin test failed: ' . $e->getMessage());
                }
            }
        }

        return $this->view('admin/sms-gateway', [
            'title' => 'SMS gateway test',
            'page' => 'admin-sms-gateway',
            'csrf_token' => (string) $_SESSION['sms_test_csrf'],
            'results' => $results,
            'error' => $error,
        ]);
    }

    /**
     * Active SIS accounts and their EDUROAM LDAP status.
     */
    public function ldapSync() {
        if (!$this->checkAdmin()) {
            return;
        }
        require_once BASE_PATH . '/helpers/SisLdap.php';

        $message = $_SESSION['message'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['message'], $_SESSION['error']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string) $this->post('action', 'missing');
            if ($action === 'retry') {
                $result = SisLdapSync::processQueue();
                $_SESSION['message'] = $result['done'] . ' queued LDAP change(s) completed. ' . $result['failed'] . ' still waiting.';
            } elseif ($action === 'dry-run') {
                $report = SisLdapSync::dryRun();
                $_SESSION['message'] = 'Dry-run only. SIS accounts: ' . (int) $report['sis_accounts']
                    . '. Matched: ' . ($report['matched'] === null ? 'LDAP unavailable' : (string) $report['matched'])
                    . '. Missing from LDAP: ' . ($report['missing_ldap'] === null ? 'LDAP unavailable' : (string) $report['missing_ldap'])
                    . '. Duplicate usernames: ' . count($report['duplicate_usernames'])
                    . '. No LDAP passwords or entries were changed.';
            } elseif ($action === 'attributes') {
                $result = SisLdapSync::syncAttributes();
                if (($result['errors'] ?? 0) > 0 && ($result['updated'] ?? 0) === 0) {
                    $_SESSION['error'] = (string) $result['message'];
                } else {
                    $_SESSION['message'] = (string) $result['message'];
                }
            } elseif ($action === 'states') {
                $result = SisLdapSync::reconcileStates();
                if (($result['errors'] ?? 0) > 0 && ($result['changed'] ?? 0) === 0) {
                    $_SESSION['error'] = (string) $result['message'];
                } else {
                    $_SESSION['message'] = (string) $result['message'];
                }
            } elseif ($action === 'passwords') {
                $override = (string) $this->post('override', '') === '1';
                $result = SisLdap::syncStudentPasswords($override);
                if (($result['errors'] ?? 0) > 0 && ($result['set'] ?? 0) === 0) {
                    $_SESSION['error'] = (string) $result['message'];
                } else {
                    $_SESSION['message'] = (string) $result['message'];
                }
            } else {
                $result = SisLdap::addMissingAccounts();
                if (($result['errors'] ?? 0) > 0 && ($result['added'] ?? 0) === 0 && ($result['present'] ?? 0) === 0) {
                    $_SESSION['error'] = (string) ($result['message'] ?? 'LDAP sync failed.');
                } else {
                    $_SESSION['message'] = (string) ($result['message'] ?? 'Sync finished.');
                }
            }
            $keep = array_filter([
                'q' => (string) $this->get('q', ''),
                'type' => (string) $this->get('type', ''),
                'department' => (string) $this->get('department', ''),
                'status' => (string) $this->get('status', ''),
                'page' => (string) $this->get('page', ''),
            ], static function ($v) {
                return $v !== '';
            });
            $this->redirect('admin/ldap-sync' . ($keep === [] ? '' : '?' . http_build_query($keep)));
            return;
        }

        $filters = [
            'q' => trim((string) $this->get('q', '')),
            'type' => strtolower(trim((string) $this->get('type', ''))),
            'department' => trim((string) $this->get('department', '')),
            'status' => strtolower(trim((string) $this->get('status', ''))),
        ];
        $page = max(1, (int) $this->get('page', 1));
        $monitor = SisLdap::monitor($filters, $page);

        return $this->view('admin/ldap-sync', [
            'title' => 'EDUROAM LDAP sync',
            'page' => 'admin-ldap-sync',
            'filters' => $filters,
            'rows' => $monitor['rows'],
            'counts' => $monitor['counts'],
            'departments' => $monitor['departments'],
            'pageNo' => $monitor['page'],
            'pages' => $monitor['pages'],
            'filtered' => $monitor['filtered'],
            'ldapError' => $monitor['ldap_error'],
            'ldapConfig' => $monitor['ldap_config'] ?? SisLdap::configStatus(),
            'queue' => SisLdapSync::dashboard(),
            'connectionTests' => SisLdap::connectionTests(),
            'message' => $message,
            'error' => $error,
        ]);
    }

    /**
     * Read one LDAP password for the admin list.
     * A hashed password is shown only when it still matches the student NIC.
     */
    public function ldapPasswordView() {
        if (!$this->checkAdmin()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }
        $userId = (int) $this->post('user_id');
        if ($userId <= 0) {
            $this->json(['success' => false, 'message' => 'User ID is required'], 400);
            return;
        }
        require_once BASE_PATH . '/helpers/SisLdap.php';
        $result = SisLdap::inspectPassword($userId);
        if (empty($result['ok'])) {
            $this->json(['success' => false, 'message' => (string) ($result['message'] ?? 'LDAP password could not be read')], 400);
            return;
        }
        require_once BASE_PATH . '/core/ActivityLogger.php';
        (new ActivityLogger())->log(
            'ldap_password_view',
            'Viewed LDAP password status for ' . (string) ($result['username'] ?? ''),
            'success'
        );
        $this->json([
            'success' => true,
            'username' => (string) ($result['username'] ?? ''),
            'password' => (string) ($result['password'] ?? ''),
            'message' => (string) ($result['message'] ?? ''),
            'network' => 'eduroam',
        ]);
    }

    /**
     * Create a missing LDAP account and set the Wi-Fi password to the student NIC.
     * SIS login is set to the same password.
     */
    public function ldapCreateUser() {
        if (!$this->checkAdmin()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method'], 405);
            return;
        }
        $userId = (int) $this->post('user_id');
        if ($userId <= 0) {
            $this->json(['success' => false, 'message' => 'User ID is required'], 400);
            return;
        }
        require_once BASE_PATH . '/helpers/SisLdap.php';
        require_once BASE_PATH . '/models/UserModel.php';
        $result = SisLdap::createDirectoryUser($userId);
        if (empty($result['ok'])) {
            $this->json(['success' => false, 'message' => (string) ($result['message'] ?? 'LDAP user was not created')], 400);
            return;
        }
        $plain = (string) ($result['password'] ?? '');
        $hash = $plain !== '' ? password_hash($plain, PASSWORD_DEFAULT) : false;
        if ($hash === false || !(new UserModel())->resetPassword($userId, $hash, $_SESSION['user_id'] ?? null)) {
            $this->json([
                'success' => false,
                'message' => 'LDAP user was created, but the SIS password could not be saved.',
            ], 500);
            return;
        }
        require_once BASE_PATH . '/core/ActivityLogger.php';
        (new ActivityLogger())->log(
            'ldap_user_created',
            'Created LDAP user and set Wi-Fi password for ' . (string) ($result['username'] ?? ''),
            'success',
            $userId,
            (string) ($result['username'] ?? '')
        );
        $this->json([
            'success' => true,
            'message' => 'LDAP user created. Wi-Fi and SIS password set to the NIC.',
            'ldap_ok' => true,
            'wifi_username' => (string) ($result['username'] ?? ''),
            'wifi_password' => $plain,
            'network' => 'eduroam',
        ]);
    }
}

