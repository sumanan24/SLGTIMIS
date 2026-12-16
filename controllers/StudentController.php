<?php
/**
 * Student Controller
 */

class StudentController extends Controller {
    private function requireAdmOrAdmin(string $redirect = 'students'): bool
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $role = $userModel->getUserRole($_SESSION['user_id']);
        $isADM = ($role === 'ADM');
        $isAdmin = $userModel->isAdmin($_SESSION['user_id']);
        if (!$isADM && !$isAdmin) {
            $_SESSION['error'] = 'Access denied. Only ADM users can access this page.';
            $this->redirect($redirect);
            return false;
        }
        return true;
    }

    /**
     * ADM / Admin / SAO may see Inactive & Graduated students and change Student Status.
     */
    private function isAdmOrSao(): bool
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $uid = (int) $_SESSION['user_id'];
        return $userModel->isAdminOrADM($uid) || $userModel->isSAO($uid);
    }

    /** Accept only a real Y-m-d date from the students filter. */
    private function filterDate($value): string
    {
        $value = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }

    private function isStudentActiveStatus($student): bool
    {
        if (!is_array($student)) {
            return false;
        }
        return strcasecmp(trim((string) ($student['student_status'] ?? '')), 'Active') === 0;
    }

    /**
     * Non-ADM/SAO users only work with Active students.
     */
    private function canViewStudentByStatus($student): bool
    {
        if ($this->isAdmOrSao()) {
            return true;
        }
        return $this->isStudentActiveStatus($student);
    }

    /**
     * Only Active students can be updated by regular staff; ADM/SAO can update any.
     */
    private function canUpdateStudentByStatus($student): bool
    {
        return $this->canViewStudentByStatus($student);
    }

    private function denyNonActiveStudentAccess(string $redirect = 'students'): void
    {
        $_SESSION['error'] = 'Only ADM and SAO can access inactive students.';
        $this->redirect($redirect);
    }

    private function containsNonEnglishChars($value) {
        if ($value === null) return false;
        $value = (string)$value;
        // Reject non-ASCII characters (Sinhala/Tamil etc.). Allow standard English ASCII.
        return (bool)preg_match('/[^\x00-\x7F]/', $value);
    }
    
    private function enforceEnglishOnly($data, $fieldNames, $tab = 'personal', $redirectPath = null) {
        foreach ($fieldNames as $field) {
            if (array_key_exists($field, $data) && $this->containsNonEnglishChars($data[$field])) {
                $_SESSION['error'] = 'Please fill all details in English only.';
                $_SESSION['active_tab'] = $tab;
                $this->redirect($redirectPath ?? 'student/profile/edit');
                return false;
            }
        }
        return true;
    }
    
    private function normalizeSriLankaNic($nic) {
        $nic = strtoupper(trim((string)$nic));
        // Remove common separators/spaces
        $nic = preg_replace('/\s+|-|_/', '', $nic);
        return $nic;
    }
    
    private function isValidSriLankaNic($nic) {
        $nic = $this->normalizeSriLankaNic($nic);
        // Old NIC: 9 digits + V/X, New NIC: 12 digits
        return (bool)preg_match('/^(\d{9}[VX]|\d{12})$/', $nic);
    }

    private function isValidStrongPassword($password) {
        $password = (string)$password;
        if (strlen($password) < 8) return false;
        // At least 1 uppercase, 1 lowercase, 1 digit
        return (bool)preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password);
    }

    /**
     * Optional institute WhatsApp shortcut (same config as online applications staff button).
     *
     * @return array{url: string, display: string}|null
     */
    private function staffWhatsAppShortcutFromConfig(): ?array {
        if (!defined('STAFF_ONLINE_APPLICATIONS_WHATSAPP_DIGITS')) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', (string) STAFF_ONLINE_APPLICATIONS_WHATSAPP_DIGITS);
        if ($digits === '' || strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }
        $display = strlen($digits) === 11 && substr($digits, 0, 2) === '94'
            ? '+94 ' . substr($digits, 2, 2) . ' ' . substr($digits, 4, 3) . ' ' . substr($digits, 7, 4)
            : '+' . $digits;

        return [
            'url' => 'https://wa.me/' . $digits,
            'display' => $display,
        ];
    }

    /**
     * Student change password (from student dashboard)
     */
    public function changeStudentPassword() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied.';
            $this->redirect('dashboard');
            return;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $mustChange = $userModel->mustChangePassword((int) $_SESSION['user_id']);
        $failRedirect = $mustChange ? 'student/change-password' : 'student/dashboard';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($mustChange) {
                return $this->view('student/force-change-password', [
                    'page' => 'student-change-password',
                    'title' => 'Change password',
                ]);
            }
            $this->redirect('student/dashboard');
            return;
        }

        $oldPassword = (string)$this->post('old_password', '');
        $newPassword = (string)$this->post('new_password', '');
        $confirmPassword = (string)$this->post('confirm_password', '');

        if (trim($oldPassword) === '' || trim($newPassword) === '' || trim($confirmPassword) === '') {
            $_SESSION['error'] = 'Old password, new password, and confirm password are required.';
            $this->redirect($failRedirect);
            return;
        }
        if ($newPassword !== $confirmPassword) {
            $_SESSION['error'] = 'New password and confirm password do not match.';
            $this->redirect($failRedirect);
            return;
        }
        if (!$this->isValidStrongPassword($newPassword)) {
            $_SESSION['error'] = 'Password must be at least 8 characters and include 1 capital letter, 1 small letter, and 1 number.';
            $this->redirect($failRedirect);
            return;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT `user_password_hash` FROM `user` WHERE `user_id` = ? AND `user_active` = 1");
            $stmt->bind_param('i', $_SESSION['user_id']);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res ? $res->fetch_assoc() : null;
            if (!$user || empty($user['user_password_hash'])) {
                $_SESSION['error'] = 'User account not properly configured. Please contact administrator.';
                $this->redirect($failRedirect);
                return;
            }

            $currentHash = (string)$user['user_password_hash'];
            $isSha256 = (strlen($currentHash) === 64 && ctype_xdigit($currentHash));
            $passwordVerified = false;
            if ($isSha256) {
                $hashedInput = hash('sha256', $oldPassword);
                $passwordVerified = hash_equals($currentHash, $hashedInput);
            } else {
                $passwordVerified = password_verify($oldPassword, $currentHash);
            }

            if (!$passwordVerified) {
                $_SESSION['error'] = 'Old password is incorrect.';
                $this->redirect($failRedirect);
                return;
            }

            // Save new password using password_hash (AuthController supports password_verify for non-SHA256 hashes)
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE `user` SET `user_password_hash` = ? WHERE `user_id` = ?");
            $update->bind_param('si', $newHash, $_SESSION['user_id']);
            $update->execute();
            $userModel->clearMustChangePassword((int) $_SESSION['user_id']);
            require_once BASE_PATH . '/helpers/SisLdap.php';
            SisLdap::syncPasswordForUserId((int) $_SESSION['user_id'], $newPassword);

            $_SESSION['message'] = 'Password changed successfully. Please complete your personal and parent details.';
            require_once BASE_PATH . '/helpers/StudentPortalGuard.php';
            $this->redirect(StudentPortalGuard::nextAfterPassword());
            return;
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error changing password. Please try again.';
            $this->redirect($failRedirect);
            return;
        }
    }

    public function studentDocumentsPdf() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $service = new AdmissionRegistrationService();
        $requested = trim((string) $this->get('id', ''));
        $studentId = '';

        if (($_SESSION['user_table'] ?? '') === 'student') {
            $studentId = $service->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
            if ($studentId && $requested !== '' && strcasecmp($requested, $studentId) !== 0) {
                $_SESSION['error'] = 'You can only download your own documents.';
                $this->redirect('student/dashboard');
                return;
            }
        } else {
            require_once BASE_PATH . '/models/UserModel.php';
            require_once BASE_PATH . '/core/AccessControl.php';
            $userModel = new UserModel();
            $uid = (int) $_SESSION['user_id'];
            $allowed = $userModel->canViewApplicationAdmissionSchedules($uid)
                || AccessControl::can($uid, 'students', 'view')
                || AccessControl::can($uid, 'students', 'download');
            if (!$allowed) {
                $_SESSION['error'] = 'You do not have permission to view student documents.';
                $this->redirect('dashboard');
                return;
            }
            $studentId = $requested;
            if (!$this->canAccessStudentRecord($studentId)) {
                $_SESSION['error'] = 'Access denied. You can only view students of your own department.';
                $this->redirect('students');
                return;
            }
        }

        if ($studentId === '') {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/dashboard' : 'students');
            return;
        }

        $application = $service->findApplicationForStudent($studentId);
        if (!$application) {
            $_SESSION['error'] = 'No admission documents are linked to this student.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }

        $skipped = [];
        try {
            $binary = $service->buildCombinedPdfBinary($application, $studentId, $skipped);
        } catch (RuntimeException $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }

        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $studentId) ?: 'documents';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="student-documents-' . $safe . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $binary;
        exit;
    }

    /**
     * ZIP backup for one student: profile photo + original admission documents + combined PDF.
     */
    public function studentDocumentsZip() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (!class_exists('ZipArchive')) {
            $_SESSION['error'] = 'ZIP download requires the PHP ZipArchive extension.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/dashboard' : 'students');
            return;
        }

        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $service = new AdmissionRegistrationService();
        $requested = trim((string) $this->get('id', ''));
        $studentId = '';
        $isStudent = (($_SESSION['user_table'] ?? '') === 'student');

        if ($isStudent) {
            $studentId = $service->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
            if ($studentId && $requested !== '' && strcasecmp($requested, $studentId) !== 0) {
                $_SESSION['error'] = 'You can only download your own documents.';
                $this->redirect('student/dashboard');
                return;
            }
        } else {
            require_once BASE_PATH . '/models/UserModel.php';
            require_once BASE_PATH . '/core/AccessControl.php';
            $userModel = new UserModel();
            $uid = (int) $_SESSION['user_id'];
            $allowed = $userModel->canViewApplicationAdmissionSchedules($uid)
                || AccessControl::can($uid, 'students', 'view')
                || AccessControl::can($uid, 'students', 'download');
            if (!$allowed) {
                $_SESSION['error'] = 'You do not have permission to download student documents.';
                $this->redirect('dashboard');
                return;
            }
            $studentId = $requested;
            if (!$this->canAccessStudentRecord($studentId)) {
                $_SESSION['error'] = 'Access denied. You can only view students of your own department.';
                $this->redirect('students');
                return;
            }
        }

        if ($studentId === '') {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect($isStudent ? 'student/dashboard' : 'students');
            return;
        }

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect($isStudent ? 'student/dashboard' : 'students');
            return;
        }

        $safeId = preg_replace('/[^A-Za-z0-9._-]+/', '_', $studentId) ?: 'student';
        $tmp = tempnam(sys_get_temp_dir(), 'stdoc_');
        if ($tmp === false) {
            $_SESSION['error'] = 'Could not create temporary zip file.';
            $this->redirect($isStudent ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }
        $zipPath = $tmp . '.zip';
        @unlink($tmp);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $_SESSION['error'] = 'Could not create zip archive.';
            $this->redirect($isStudent ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }

        $root = $safeId . '/';
        $included = [];
        $missing = [];

        // Profile photo
        $photoAbs = $studentModel->getProfileImageAbsolutePath($student);
        if ($photoAbs !== null) {
            $ext = strtolower(pathinfo($photoAbs, PATHINFO_EXTENSION) ?: 'jpg');
            $photoName = 'profile/profile_photo.' . $ext;
            if ($zip->addFile($photoAbs, $root . $photoName)) {
                $included[] = $photoName;
            }
        } else {
            $missing[] = 'Profile photo';
        }

        // Admission document originals
        $application = $service->findApplicationForStudent($studentId);
        $docIndex = 1;
        if ($application) {
            foreach ($service->applicationDocuments($application) as $doc) {
                $label = (string) ($doc['label'] ?? 'document');
                if (empty($doc['available']) || empty($doc['absolute'])) {
                    if (($doc['path'] ?? '') !== '') {
                        $missing[] = $label;
                    }
                    continue;
                }
                $abs = (string) $doc['absolute'];
                $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION) ?: 'bin');
                $slug = preg_replace('/[^A-Za-z0-9._-]+/', '_', $label) ?: 'document';
                $name = sprintf('documents/%02d_%s.%s', $docIndex, $slug, $ext);
                if ($zip->addFile($abs, $root . $name)) {
                    $included[] = $name;
                    $docIndex++;
                } else {
                    $missing[] = $label;
                }
            }
        } else {
            $missing[] = 'Admission application (not linked)';
        }

        // Stored combined PDF under uploads/student_documents/{id}.pdf
        $combinedStored = BASE_PATH . '/uploads/student_documents/' . $safeId . '.pdf';
        if (is_file($combinedStored)) {
            $name = 'documents/combined_documents.pdf';
            if ($zip->addFile($combinedStored, $root . $name)) {
                $included[] = $name;
            }
        } elseif ($application) {
            try {
                $skipped = [];
                $binary = $service->buildCombinedPdfBinary($application, $studentId, $skipped);
                if ($binary !== '') {
                    $name = 'documents/combined_documents.pdf';
                    $zip->addFromString($root . $name, $binary);
                    $included[] = $name;
                }
            } catch (Throwable $e) {
                $missing[] = 'Combined PDF (' . $e->getMessage() . ')';
            }
        }

        $readme = "SLGTI student documents backup\r\n"
            . 'Student ID: ' . $studentId . "\r\n"
            . 'Name: ' . trim((string) ($student['student_fullname'] ?? '')) . "\r\n"
            . 'Generated: ' . date('Y-m-d H:i:s') . "\r\n\r\n"
            . "Included (" . count($included) . "):\r\n- "
            . (count($included) ? implode("\r\n- ", $included) : '(none)') . "\r\n\r\n"
            . "Missing / unavailable (" . count($missing) . "):\r\n- "
            . (count($missing) ? implode("\r\n- ", $missing) : '(none)') . "\r\n";
        $zip->addFromString($root . 'README.txt', $readme);
        $zip->close();

        if (!is_file($zipPath) || filesize($zipPath) === 0) {
            @unlink($zipPath);
            $_SESSION['error'] = 'No documents or profile photo were available to zip.';
            $this->redirect($isStudent ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }

        $fn = 'student_documents_' . $safeId . '_' . date('Y-m-d') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $fn . '"');
        header('Content-Length: ' . (string) filesize($zipPath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }

    /**
     * Full backup ZIP: all admission uploads + combined student PDFs + profile photos.
     * Staff with students download permission / ADM / system admin.
     */
    public function documentsBackupZip() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if ((($_SESSION['user_table'] ?? '') === 'student')) {
            $_SESSION['error'] = 'Access denied.';
            $this->redirect('student/dashboard');
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/AccessControl.php';
        $uid = (int) $_SESSION['user_id'];
        $userModel = new UserModel();
        $allowed = $userModel->isAdmin($uid)
            || $userModel->isAdminOrADM($uid)
            || AccessControl::can($uid, 'students', 'download')
            || AccessControl::can($uid, 'students', 'view');
        if (!$allowed) {
            $_SESSION['error'] = 'You do not have permission to download the documents backup.';
            $this->redirect('dashboard');
            return;
        }

        try {
            require_once BASE_PATH . '/helpers/BackupHelper.php';
            $filename = 'student_documents_photos_backup_' . date('Y-m-d_H-i-s') . '.zip';
            require_once BASE_PATH . '/core/ActivityLogger.php';
            (new ActivityLogger())->log('student_docs_backup', 'Student documents & photos zip downloaded', 'success');
            BackupHelper::streamFoldersZip(BackupHelper::studentDocumentsBackupDirs(), $filename);
        } catch (Throwable $e) {
            $_SESSION['error'] = 'Documents backup failed: ' . $e->getMessage();
            $this->redirect('students');
        }
    }

    /**
     * First-login personal + parent/guardian details (required before the dashboard).
     */
    public function completeFirstLoginProfile() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied.';
            $this->redirect('dashboard');
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/helpers/StudentPortalGuard.php';
        $userModel = new UserModel();
        if ($userModel->mustChangePassword((int) $_SESSION['user_id'])) {
            $this->redirect('student/change-password');
            return;
        }

        $student = StudentPortalGuard::currentStudent();
        $studentModel = $this->model('StudentModel');
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('logout');
            return;
        }
        $studentId = (string) $student['student_id'];

        $formError = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'student_title' => trim((string) $this->post('student_title', '')),
                'student_fullname' => trim((string) $this->post('student_fullname', '')),
                'student_ininame' => trim((string) $this->post('student_ininame', '')),
                'student_gender' => trim((string) $this->post('student_gender', '')),
                'student_civil' => trim((string) $this->post('student_civil', '')),
                'student_email' => trim((string) $this->post('student_email', '')),
                'student_dob' => trim((string) $this->post('student_dob', '')),
                'student_phone' => preg_replace('/\D+/', '', (string) $this->post('student_phone', '')),
                'student_address' => trim((string) $this->post('student_address', '')),
                'student_zip' => preg_replace('/\D+/', '', (string) $this->post('student_zip', '')),
                'student_district' => trim((string) $this->post('student_district', '')),
                'student_divisions' => trim((string) $this->post('student_divisions', '')),
                'student_provice' => trim((string) $this->post('student_provice', '')),
                'student_em_name' => trim((string) $this->post('student_em_name', '')),
                'student_em_address' => trim((string) $this->post('student_em_address', '')),
                'student_em_phone' => preg_replace('/\D+/', '', (string) $this->post('student_em_phone', '')),
                'student_em_relation' => trim((string) $this->post('student_em_relation', '')),
                'student_nationality' => trim((string) $this->post('student_nationality', '')),
                'student_whatsapp' => preg_replace('/\D+/', '', (string) $this->post('student_whatsapp', '')),
                'student_religion' => trim((string) $this->post('student_religion', '')),
            ];
            $student = array_merge($student, $data);

            foreach ($data as $value) {
                if ($this->containsNonEnglishChars($value)) {
                    $formError = 'Please fill all details in English only.';
                    break;
                }
            }
            if ($formError === null) {
                foreach ($studentModel->portalProfileRequiredFields() as $field) {
                    $value = trim((string) ($data[$field] ?? ''));
                    if ($value === '' || $value === '0') {
                        $formError = 'Please fill all personal and parent / guardian details.';
                        break;
                    }
                }
            }
            if ($formError === null && !filter_var($data['student_email'], FILTER_VALIDATE_EMAIL)) {
                $formError = 'Please enter a valid email address.';
            }
            if ($formError === null && (strlen($data['student_phone']) < 9 || strlen($data['student_phone']) > 10)) {
                $formError = 'Please enter a valid phone number (9–10 digits).';
            }
            if ($formError === null && (strlen($data['student_em_phone']) < 9 || strlen($data['student_em_phone']) > 10)) {
                $formError = 'Please enter a valid parent / guardian phone number (9–10 digits).';
            }
            if ($formError === null && (strlen($data['student_whatsapp']) < 9 || strlen($data['student_whatsapp']) > 12)) {
                $formError = 'Please enter a valid WhatsApp number.';
            }

            if ($formError === null) {
                $result = $studentModel->updateStudent($studentId, $data);
                if (!$result) {
                    $sqlErr = $studentModel->getLastSqlError();
                    $formError = 'Could not save your details.' . ($sqlErr ? ' ' . $sqlErr : '');
                } else {
                    $_SESSION['message'] = 'Thank you. Your personal and parent details have been saved.';
                    $this->redirect('student/dashboard');
                    return;
                }
            }
        } elseif (!$studentModel->isPortalProfileIncomplete($student)) {
            $this->redirect('student/dashboard');
            return;
        }

        return $this->view('student/complete-profile', [
            'title' => 'Complete your details',
            'page' => 'student-complete-profile',
            'student' => $student,
            'error' => $formError,
        ]);
    }

    public function studentDocumentFile() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        require_once BASE_PATH . '/models/StudentApplicationModel.php';
        $service = new AdmissionRegistrationService();
        $column = trim((string) $this->get('col', ''));
        if (!in_array($column, StudentApplicationModel::DOCUMENT_PATH_COLUMNS, true)) {
            $_SESSION['error'] = 'Invalid document type.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/profile' : 'students');
            return;
        }

        $requested = trim((string) $this->get('id', ''));
        $studentId = '';
        if (($_SESSION['user_table'] ?? '') === 'student') {
            $studentId = $service->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
        } else {
            require_once BASE_PATH . '/models/UserModel.php';
            require_once BASE_PATH . '/core/AccessControl.php';
            $uid = (int) $_SESSION['user_id'];
            $userModel = new UserModel();
            $allowed = $userModel->canViewApplicationAdmissionSchedules($uid)
                || AccessControl::can($uid, 'students', 'view')
                || AccessControl::can($uid, 'students', 'download');
            if (!$allowed) {
                $_SESSION['error'] = 'You do not have permission to view student documents.';
                $this->redirect('dashboard');
                return;
            }
            $studentId = $requested;
            if (!$this->canAccessStudentRecord($studentId)) {
                $_SESSION['error'] = 'Access denied. You can only view students of your own department.';
                $this->redirect('students');
                return;
            }
        }
        if ($studentId === '') {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/dashboard' : 'students');
            return;
        }

        $application = $service->findApplicationForStudent($studentId);
        $rel = trim((string) ($application[$column] ?? ''));
        $abs = $rel !== '' ? $service->resolveUploadedFileAbsolutePath($rel) : null;
        if ($abs === null) {
            $_SESSION['error'] = 'That document is not available.';
            $this->redirect(($_SESSION['user_table'] ?? '') === 'student' ? 'student/profile' : ('students/view?id=' . urlencode($studentId)));
            return;
        }

        $mime = mime_content_type($abs) ?: 'application/octet-stream';
        $name = basename($abs);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $name) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . (string) filesize($abs));
        readfile($abs);
        exit;
    }

    private function admissionDocumentsForStudent(string $studentId): array {
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $service = new AdmissionRegistrationService();
        $application = $service->findApplicationForStudent($studentId);
        return $application ? $service->applicationDocuments($application) : [];
    }

    private function qualificationModel() {
        return $this->model('StudentQualificationModel');
    }

    private function qualificationsForStudent(string $studentId): array {
        return $this->qualificationModel()->listForStudent($studentId);
    }
    
    public function index() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }

        if (!$this->requireModule('students', 'view')) {
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        
        $page = $this->get('page', 1);
        
        // Get user's department if user is HOD, IN1, IN2, or IN3
        $userDepartmentId = $this->getUserDepartment();
        $isDepartmentRestricted = $this->isDepartmentRestricted();
        
        $provinceRaw = $this->get('provinces', []);
        if (!is_array($provinceRaw)) {
            $provinceRaw = trim((string) $provinceRaw) === '' ? [] : [trim((string) $provinceRaw)];
        }
        $provinceRaw = array_values(array_filter(array_map(
            static fn ($v) => trim((string) $v),
            $provinceRaw
        ), 'strlen'));

        $conductAccepted = strtolower(trim((string) $this->get('conduct_accepted', '')));
        if (!in_array($conductAccepted, ['accepted', 'pending'], true)) {
            $conductAccepted = '';
        }
        $language = strtolower(trim((string) $this->get('language', '')));
        if (!in_array($language, ['sinhala', 'tamil', 'english', 'empty'], true)) {
            $language = '';
        }
        $registrationFee = strtolower(trim((string) $this->get('registration_fee', '')));
        if (!in_array($registrationFee, ['paid', 'unpaid'], true)) {
            $registrationFee = '';
        }
        $allowanceEligible = strtolower(trim((string) $this->get('allowance_eligible', '')));
        if (!in_array($allowanceEligible, ['eligible', 'not_eligible'], true)) {
            $allowanceEligible = '';
        }
        $registeredFrom = $this->filterDate($this->get('registered_from', ''));
        $registeredTo = $this->filterDate($this->get('registered_to', ''));
        $enrollStatus = trim((string) $this->get('enroll_status', ''));
        if (!in_array($enrollStatus, ['Following', 'Internship', 'Completed'], true)) {
            $enrollStatus = '';
        }

        // Only ADM/SAO may browse Inactive / Graduated students.
        $canViewInactive = $this->isAdmOrSao();
        $requestedStatus = trim((string) $this->get('status', ''));
        if (!$canViewInactive) {
            $requestedStatus = 'Active';
        } elseif ($requestedStatus !== '' && !in_array($requestedStatus, ['Active', 'Inactive', 'Graduated'], true)) {
            $requestedStatus = '';
        }

        // HOD, IN1, IN2, IN3: locked to own department + Active; allow search and enrollment filters (year, course, mode, group); ignore district/gender
        if ($isDepartmentRestricted) {
            $filters = [
                'search' => $this->get('search', ''),
                'status' => 'Active',
                // No department on the account must never mean "all departments"
                'department_id' => $userDepartmentId ?: '__none__',
                'district' => '',
                'gender' => '',
                'course_id' => $this->get('course_id', ''),
                'academic_year' => $this->get('academic_year', ''),
                'course_mode' => $this->get('course_mode', ''),
                'group_id' => $this->get('group_id', ''),
                'provinces' => $provinceRaw,
                'conduct_accepted' => $conductAccepted,
                'language' => $language,
                'registration_fee' => $registrationFee,
                'allowance_eligible' => $allowanceEligible,
                'registered_from' => $registeredFrom,
                'registered_to' => $registeredTo,
                'enroll_status' => $enrollStatus,
                'current_enrollment' => true
            ];
        } else {
            $filters = [
                'search' => $this->get('search', ''),
                'status' => $requestedStatus !== '' ? $requestedStatus : ($canViewInactive ? '' : 'Active'),
                'district' => $this->get('district', ''),
                'gender' => $this->get('gender', ''),
                'department_id' => $userDepartmentId ? $userDepartmentId : $this->get('department_id', ''),
                'course_id' => $this->get('course_id', ''),
                'academic_year' => $this->get('academic_year', ''),
                'course_mode' => $this->get('course_mode', ''),
                'group_id' => $this->get('group_id', ''),
                'provinces' => $provinceRaw,
                'conduct_accepted' => $conductAccepted,
                'language' => $language,
                'registration_fee' => $registrationFee,
                'allowance_eligible' => $allowanceEligible,
                'registered_from' => $registeredFrom,
                'registered_to' => $registeredTo,
                'enroll_status' => $enrollStatus,
                'current_enrollment' => true
            ];
            // Safety: non-ADM/SAO always Active-only even if filter was tampered.
            if (!$canViewInactive) {
                $filters['status'] = 'Active';
            }
        }
        
        // Newest academic year first (kept out of $filters so it never leaks into links)
        $students = $studentModel->getStudents($page, 20, $filters + ['order_academic_year_desc' => true]);
        $total = $studentModel->getTotalStudents($filters);
        $totalPages = ceil($total / 20);
        $districts = $studentModel->getDistricts();
        $enrollStatusCounts = $studentModel->getStudentsByEnrollStatus(
            trim((string) ($filters['academic_year'] ?? '')) ?: null,
            $userDepartmentId ?: (trim((string) ($filters['department_id'] ?? '')) ?: null)
        );
        
        // For department-restricted users (HOD, IN1, IN2, IN3), only show their department
        if ($userDepartmentId) {
            $departments = [$departmentModel->getById($userDepartmentId)];
            $departments = array_filter($departments); // Remove null if department not found
        } elseif ($isDepartmentRestricted) {
            $departments = [];
        } else {
            $departments = $departmentModel->getAll();
        }
        
        // Filter courses by department if user is department-restricted
        if ($userDepartmentId) {
            $courses = $courseModel->getCoursesWithDepartment(['department_id' => $userDepartmentId]);
        } elseif ($isDepartmentRestricted) {
            $courses = [];
        } else {
            $courses = $courseModel->all('course_name ASC');
        }
        $academicYears = $studentModel->getAcademicYears();
        $groupYear = trim((string) ($filters['academic_year'] ?? ''));
        $groupDept = $userDepartmentId ? (string) $userDepartmentId : trim((string) ($filters['department_id'] ?? ''));
        $filterGroups = $groupYear !== ''
            ? $this->model('GroupModel')->listForStudentFilter($groupYear, $groupDept, trim((string) ($filters['course_id'] ?? '')))
            : [];
        $provinceMap = is_file(BASE_PATH . '/config/sl_provinces_districts.php')
            ? require BASE_PATH . '/config/sl_provinces_districts.php'
            : [];
        $provinces = is_array($provinceMap) ? array_keys($provinceMap) : [];
        
        // Check if user is ADM or SAO for export and edit features
        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/AccessControl.php';
        $userModel = new UserModel();
        $userRole = $userModel->getUserRole($_SESSION['user_id']);
        $isSAO = $userModel->isSAO($_SESSION['user_id']);
        $isADM = ($userRole === 'ADM');
        $isHOD = $this->isHOD();
        $canExport = $isADM || $isSAO || $isHOD;
        $uid = (int) $_SESSION['user_id'];
        $canEdit = AccessControl::can($uid, 'students', 'add')
            || AccessControl::can($uid, 'students', 'edit')
            || AccessControl::can($uid, 'students', 'delete');
        
        $data = [
            'title' => 'Students',
            'page' => 'students',
            'students' => $students,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'filters' => $filters,
            'districts' => $districts,
            'departments' => $departments,
            'courses' => $courses,
            'academicYears' => $academicYears,
            'filterGroups' => $filterGroups,
            'enrollStatusCounts' => $enrollStatusCounts,
            'provinces' => $provinces,
            'statuses' => $canViewInactive ? ['Active', 'Inactive', 'Graduated'] : ['Active'],
            'genders' => ['Male', 'Female'],
            'isHOD' => $isDepartmentRestricted,
            'canExport' => $canExport,
            'isADM' => $isADM,
            'isSAO' => $isSAO,
            'canViewInactive' => $canViewInactive,
            'canEdit' => $canEdit,
            'staff_whatsapp_header' => $this->staffWhatsAppShortcutFromConfig(),
            'message' => $_SESSION['message'] ?? null,
            'error' => $_SESSION['error'] ?? null
        ];
        
        unset($_SESSION['message'], $_SESSION['error']);
        return $this->view('students/index', $data);
    }
    
    /**
     * Groups for the student-list filter: the chosen academic year, optionally one department or course.
     */
    public function filterGroups() {
        if (!isset($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        $year = trim((string) $this->get('academic_year', ''));
        $departmentId = trim((string) $this->get('department_id', ''));
        $locked = $this->getUserDepartment();
        if ($locked) {
            $departmentId = (string) $locked;
        }
        $groups = $this->model('GroupModel')->listForStudentFilter(
            $year,
            $departmentId,
            trim((string) $this->get('course_id', ''))
        );
        $this->json(['success' => true, 'groups' => $groups]);
    }

    public function show() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (!$this->requireDepartmentAssigned('dashboard')) {
            return;
        }
        
        $id = $this->get('id', '');
        
        if (empty($id)) {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        // HOD / IN1-3 may only open students of their own department
        if (!$this->canAccessStudentRecord($id)) {
            $_SESSION['error'] = 'Access denied. You can only view students of your own department.';
            $this->redirect('students');
            return;
        }

        // Inactive / Graduated students: ADM and SAO only
        if (!$this->canViewStudentByStatus($student)) {
            $this->denyNonActiveStudentAccess();
            return;
        }
        
        // Get enrollment information
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollments = $enrollmentModel->getByStudentId($id);
        $currentEnrollment = $enrollmentModel->getCurrentEnrollment($id);
        if (empty($currentEnrollment)) {
            $latestEnrollment = $enrollmentModel->getLatestEnrollment($id);
            if (($latestEnrollment['student_enroll_status'] ?? '') === 'Internship') {
                $currentEnrollment = $latestEnrollment;
            }
        }
        
        // Get hostel information
        // Note: Hostel allocation information is visible to all authorized users including:
        // FIN, ACC, HOD, IN1, IN2, IN3, SAO, ADM, DIR, REG, and Admin
        $roomAllocationModel = $this->model('RoomAllocationModel');
        $hostelAllocation = $roomAllocationModel->getActiveByStudentId($id);
        
        // Get all allocations (history) for this student
        $filters = ['student_id' => $id];
        $hostelHistory = $roomAllocationModel->getAllocations(1, 100, $filters);
        $roomModel = $this->model('RoomModel');
        foreach ($hostelHistory as &$historyRow) {
            $historyBed = trim((string) ($historyRow['bed_no'] ?? ''));
            $historyRow['bed_code'] = $historyBed === '' ? '' : $roomModel->studentBedCode($historyRow, $historyBed);
        }
        unset($historyRow);
        
        // Get payment information
        // Note: Payment information is visible to all authorized users including:
        // FIN, ACC, HOD, IN1, IN2, IN3, SAO, ADM, DIR, REG, and Admin
        $paymentModel = $this->model('PaymentModel');
        $payments = $paymentModel->getByStudentId($id);
        
        // Calculate payment statistics
        $totalPayments = count($payments);
        $totalAmount = 0;
        $approvedAmount = 0;
        $pendingAmount = 0;
        foreach ($payments as $payment) {
            $amount = floatval($payment['pays_amount'] ?? 0);
            $totalAmount += $amount;
            if (!empty($payment['approved']) && $payment['approved'] == 1) {
                $approvedAmount += $amount;
            } else {
                $pendingAmount += $amount;
            }
        }
        
        // Check if user is SAO or ADM for edit/reset access
        require_once BASE_PATH . '/models/UserModel.php';
        require_once BASE_PATH . '/core/AccessControl.php';
        $userModel = new UserModel();
        $isADM = $userModel->isAdminOrADM((int) $_SESSION['user_id']);
        $canEditModule = AccessControl::can((int) $_SESSION['user_id'], 'students', 'edit');
        // Non-ADM/SAO may only edit Active students
        $canEdit = $canEditModule && $this->canUpdateStudentByStatus($student);
        
        $data = [
            'title' => 'Student Details',
            'page' => 'students',
            'student' => $student,
            'enrollments' => $enrollments,
            'currentEnrollment' => $currentEnrollment,
            'hostelAllocation' => $hostelAllocation,
            'hostelHistory' => $hostelHistory,
            'hasHostel' => !empty($hostelAllocation),
            'payments' => $payments,
            'paymentStats' => [
                'total' => $totalPayments,
                'totalAmount' => $totalAmount,
                'approvedAmount' => $approvedAmount,
                'pendingAmount' => $pendingAmount
            ],
            'canEdit' => $canEdit,
            'isADM' => $isADM,
            'canManageStudentStatus' => $this->isAdmOrSao(),
            'admissionDocuments' => $this->admissionDocumentsForStudent((string) $id),
            'qualifications' => $this->qualificationsForStudent((string) $id),
        ];
        
        return $this->view('students/view', $data);
    }
    
    /**
     * Show student's own profile (for student portal)
     */
    public function showStudentProfile() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Check if user is a student
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $this->redirect('dashboard');
            return;
        }
        
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $studentId = (new AdmissionRegistrationService())->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
        if ($studentId) {
            $_SESSION['user_name'] = $studentId;
        }
        $studentModel = $this->model('StudentModel');
        $student = $studentId ? $studentModel->find($studentId) : null;
        
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('logout');
            return;
        }
        
        // Get enrollment information
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollments = $enrollmentModel->getByStudentId($studentId);
        $currentEnrollment = $enrollmentModel->getCurrentEnrollment($studentId);
        
        // Get hostel information
        $hostelAllocation = null;
        try {
            $roomAllocationModel = $this->model('RoomAllocationModel');
            $hostelAllocation = $roomAllocationModel->getActiveByStudentId($studentId);
        } catch (Throwable $e) {
            // Hostel data is not required for profile editing to work.
            $hostelAllocation = null;
        }
        
        $data = [
            'title' => 'My Profile',
            'page' => 'student-profile',
            'student' => $student,
            'enrollments' => $enrollments,
            'currentEnrollment' => $currentEnrollment,
            'hostelAllocation' => $hostelAllocation,
            'hasHostel' => !empty($hostelAllocation),
            'admissionDocuments' => $this->admissionDocumentsForStudent((string) $studentId),
            'qualifications' => $this->qualificationsForStudent((string) $studentId),
        ];
        
        return $this->view('students/view', $data);
    }
    
    /**
     * Edit student's own profile (for student portal)
     * Students can edit personal information only (not bank details, photos, or enrollment).
     */
    public function editStudentProfile() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Check if user is a student
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied. Only students can edit their own profile.';
            $this->redirect('dashboard');
            return;
        }
        
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $studentId = (new AdmissionRegistrationService())->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
        if ($studentId) {
            $_SESSION['user_name'] = $studentId;
        }
        $studentModel = $this->model('StudentModel');
        $student = $studentId ? $studentModel->find($studentId) : null;
        
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('logout');
            return;
        }
        
        // Handle POST request for updates
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $bankAccount = preg_replace('/\s+/', '', trim($this->post('bank_account_no', '')));
            $bankBranch = trim($this->post('bank_branch', ''));
            if ($bankAccount !== '' && !preg_match('/^[0-9]{6,20}$/', $bankAccount)) {
                $_SESSION['error'] = 'Account number must be 6 to 20 digits, or left blank.';
                $this->redirect('student/profile/edit');
                return;
            }

            // Personal details, address, emergency contact, and bank details in one save.
            // Blood group is left unchanged.
            $data = [
                'student_title' => trim($this->post('student_title', '')),
                'student_fullname' => trim($this->post('student_fullname', '')),
                'student_ininame' => trim($this->post('student_ininame', '')),
                'student_gender' => trim($this->post('student_gender', '')),
                'student_civil' => trim($this->post('student_civil', '')),
                'student_email' => trim($this->post('student_email', '')),
                'student_nic' => trim($this->post('student_nic', '')),
                'student_dob' => trim($this->post('student_dob', '')),
                'student_phone' => trim($this->post('student_phone', '')),
                'student_address' => trim($this->post('student_address', '')),
                'student_zip' => trim($this->post('student_zip', '')),
                'student_district' => trim($this->post('student_district', '')),
                'student_divisions' => trim($this->post('student_divisions', '')),
                'student_provice' => trim($this->post('student_provice', '')),
                'student_em_name' => trim($this->post('student_em_name', '')),
                'student_em_address' => trim($this->post('student_em_address', '')),
                'student_em_phone' => trim($this->post('student_em_phone', '')),
                'student_em_relation' => trim($this->post('student_em_relation', '')),
                'student_nationality' => trim($this->post('student_nationality', '')),
                'student_whatsapp' => trim($this->post('student_whatsapp', '')),
                'student_religion' => trim($this->post('student_religion', '')),
                'bank_name' => "People's Bank",
                'bank_account_no' => $bankAccount,
                'bank_branch' => $bankBranch,
            ];

            if (!$this->enforceEnglishOnly($data, [
                'student_title',
                'student_fullname',
                'student_ininame',
                'student_civil',
                'student_email',
                'student_nic',
                'student_address',
                'student_district',
                'student_divisions',
                'student_provice',
                'student_em_name',
                'student_em_address',
                'student_em_relation',
                'student_nationality',
                'student_whatsapp',
                'student_religion',
                'bank_branch'
            ], 'personal')) {
                return;
            }

            $data['student_nic'] = $this->normalizeSriLankaNic($data['student_nic'] ?? '');
            if (empty($data['student_fullname']) || empty($data['student_email']) || empty($data['student_nic'])) {
                $_SESSION['error'] = 'Full Name, Email, and NIC are required.';
                $this->redirect('student/profile/edit');
                return;
            }

            if (!filter_var($data['student_email'], FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = 'Invalid email format.';
                $this->redirect('student/profile/edit');
                return;
            }

            if (!$this->isValidSriLankaNic($data['student_nic'])) {
                $_SESSION['error'] = 'Invalid NIC format. Use 12 digits (new NIC) or 9 digits + V/X (old NIC).';
                $this->redirect('student/profile/edit');
                return;
            }

            $result = $studentModel->updateStudent($studentId, $data);

            if ($result) {
                $_SESSION['message'] = 'Profile updated successfully.';
            } else {
                $sqlErr = $studentModel->getLastSqlError();
                $_SESSION['error'] = 'Failed to update profile.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
            }
            
            $this->redirect('student/profile/edit');
            return;
        }
        
        // GET request - show edit form
        unset($_SESSION['active_tab']);
        
        $data = [
            'title' => 'Edit My Profile',
            'page' => 'student-profile-edit',
            'student' => $student,
            'message' => $_SESSION['message'] ?? null,
            'error' => $_SESSION['error'] ?? null
        ];
        
        unset($_SESSION['message'], $_SESSION['error']);
        
        return $this->view('student/profile-edit', $data);
    }
    
    /**
     * Compress PDF file to target size (1MB or less)
     * Uses Ghostscript if available, otherwise tries alternative methods
     */
    private function compressPdf($inputPath, $outputPath, $maxSizeBytes) {
        // Check if Ghostscript is available (most reliable method)
        $gsCommand = $this->findGhostscriptCommand();
        
        if ($gsCommand) {
            // Use Ghostscript to compress PDF
            // /screen = 72 dpi (lowest quality, smallest size)
            // /ebook = 150 dpi (medium quality)
            // /printer = 300 dpi (high quality)
            // /prepress = 300 dpi (highest quality)
            
            $quality = '/screen'; // Start with lowest quality for maximum compression
            
            $command = escapeshellarg($gsCommand) . 
                ' -sDEVICE=pdfwrite' .
                ' -dCompatibilityLevel=1.4' .
                ' -dPDFSETTINGS=' . $quality .
                ' -dNOPAUSE' .
                ' -dQUIET' .
                ' -dBATCH' .
                ' -sOutputFile=' . escapeshellarg($outputPath) .
                ' ' . escapeshellarg($inputPath) . ' 2>&1';
            
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($outputPath)) {
                $fileSize = filesize($outputPath);
                
                // If still too large, try with even more aggressive compression
                if ($fileSize > $maxSizeBytes) {
                    // Try with additional compression options
                    $command = escapeshellarg($gsCommand) . 
                        ' -sDEVICE=pdfwrite' .
                        ' -dCompatibilityLevel=1.4' .
                        ' -dPDFSETTINGS=/screen' .
                        ' -dColorImageResolution=72' .
                        ' -dGrayImageResolution=72' .
                        ' -dMonoImageResolution=72' .
                        ' -dDownsampleColorImages=true' .
                        ' -dDownsampleGrayImages=true' .
                        ' -dDownsampleMonoImages=true' .
                        ' -dColorImageDownsampleThreshold=1.0' .
                        ' -dGrayImageDownsampleThreshold=1.0' .
                        ' -dMonoImageDownsampleThreshold=1.0' .
                        ' -dNOPAUSE' .
                        ' -dQUIET' .
                        ' -dBATCH' .
                        ' -sOutputFile=' . escapeshellarg($outputPath) .
                        ' ' . escapeshellarg($inputPath) . ' 2>&1';
                    
                    exec($command, $output, $returnCode);
                }
                
                if ($returnCode === 0 && file_exists($outputPath) && filesize($outputPath) <= $maxSizeBytes) {
                    return true;
                }
            }
        }
        
        // Fallback: If Ghostscript is not available or compression failed,
        // try using Imagick if available
        if (extension_loaded('imagick')) {
            try {
                $imagickClass = '\\Imagick';
                $imagick = new $imagickClass();
                $imagick->setResolution(72, 72);
                $imagick->readImage($inputPath);
                $imagick->setImageCompressionQuality(50);
                $imagick->writeImages($outputPath, true);
                $imagick->clear();
                $imagick->destroy();
                
                if (file_exists($outputPath) && filesize($outputPath) <= $maxSizeBytes) {
                    return true;
                }
            } catch (Exception $e) {
                // Imagick failed, continue to next method
            }
        }
        
        // Last resort: If file is already small enough, just copy it
        if (filesize($inputPath) <= $maxSizeBytes) {
            return copy($inputPath, $outputPath);
        }
        
        return false;
    }
    
    /**
     * Find Ghostscript command path
     */
    private function findGhostscriptCommand() {
        $possiblePaths = [
            'gs',
            '/usr/bin/gs',
            '/usr/local/bin/gs',
            'C:\\Program Files\\gs\\gs9.*\\bin\\gswin64c.exe',
            'C:\\Program Files\\gs\\gs9.*\\bin\\gswin32c.exe',
        ];
        
        foreach ($possiblePaths as $path) {
            if (strpos($path, '*') !== false) {
                // Handle wildcard paths (Windows)
                $pattern = str_replace('\\', '/', $path);
                $basePath = dirname($pattern);
                $filename = basename($pattern);
                
                if (is_dir($basePath)) {
                    $files = glob($basePath . '/' . $filename);
                    if (!empty($files)) {
                        $testPath = $files[0];
                        if ($this->testCommand($testPath)) {
                            return $testPath;
                        }
                    }
                }
            } else {
                if ($this->testCommand($path)) {
                    return $path;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Test if a command exists and works
     */
    private function testCommand($command) {
        $testCommand = escapeshellarg($command) . ' --version 2>&1';
        exec($testCommand, $output, $returnCode);
        return $returnCode === 0;
    }
    
    /**
     * Ensure directory exists and is writable, with automatic permission fixing
     */
    private function ensureDirectoryWritable($directory, $directoryName) {
        // Check if directory exists
        if (!is_dir($directory)) {
            // Try to create directory
            if (!@mkdir($directory, 0755, true)) {
                $parentDir = dirname($directory);
                $currentPerms = is_dir($parentDir) ? substr(sprintf('%o', fileperms($parentDir)), -4) : 'unknown';
                return [
                    'success' => false,
                    'message' => "Directory '$directoryName' does not exist and could not be created. " .
                                "Parent directory permissions: $currentPerms. " .
                                "Please run: mkdir -p $directory && chmod 755 $directory"
                ];
            }
        }
        
        // Check current permissions
        $currentPerms = substr(sprintf('%o', fileperms($directory)), -4);
        
        // Check if writable
        if (!is_writable($directory)) {
            // Try multiple permission levels
            $permissions = [0777, 0775, 0755, 0700];
            $fixed = false;
            
            foreach ($permissions as $perm) {
                if (@chmod($directory, $perm)) {
                    if (is_writable($directory)) {
                        $fixed = true;
                        break;
                    }
                }
            }
            
            if (!$fixed) {
                // Get owner info if possible
                $ownerInfo = '';
                if (function_exists('posix_getpwuid')) {
                    $stat = @stat($directory);
                    if ($stat) {
                        $owner = @posix_getpwuid($stat['uid']);
                        $group = @posix_getgrgid($stat['gid']);
                        $ownerInfo = " (Owner: " . ($owner['name'] ?? 'unknown') . ", Group: " . ($group['name'] ?? 'unknown') . ")";
                    }
                }
                
                $webServerUser = 'www-data'; // Default, common for Nginx
                if (function_exists('posix_geteuid')) {
                    $currentUid = posix_geteuid();
                    $currentUser = posix_getpwuid($currentUid);
                    if ($currentUser) {
                        $webServerUser = $currentUser['name'];
                    }
                }
                
                return [
                    'success' => false,
                    'message' => "Directory '$directoryName' is not writable. Current permissions: $currentPerms$ownerInfo. " .
                                "Please run: chmod 755 $directory " .
                                "or: chmod 775 $directory (if web server needs group write access). " .
                                "If using Nginx/PHP-FPM, you may also need: chown -R $webServerUser:$webServerUser $directory"
                ];
            }
        }
        
        return ['success' => true, 'message' => ''];
    }
    
    /**
     * Accept Code of Conduct (AJAX endpoint for students)
     */
    public function acceptConduct() {
        try {
            if (!isset($_SESSION['user_id'])) {
                $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            
            if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
                $this->json(['success' => false, 'error' => 'Access denied. Only students can accept the code of conduct.'], 403);
            }
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $studentId = $_SESSION['user_name'];
            $studentModel = $this->model('StudentModel');
            $studentModel->addStudentConductAcceptedAtColumnIfNotExists();
            $student = $studentModel->find($studentId);
            
            if (!$student) {
                $this->json(['success' => false, 'error' => 'Student record not found.'], 404);
            }
            
            if (!empty($student['student_conduct_accepted_at'])) {
                $this->json([
                    'success' => true,
                    'message' => 'Code of conduct already accepted.',
                    'accepted_at' => $student['student_conduct_accepted_at']
                ]);
            }
            
            $currentDateTime = date('Y-m-d H:i:s');
            $result = $studentModel->updateStudent($studentId, [
                'student_conduct_accepted_at' => $currentDateTime
            ]);
            
            if (!$result) {
                $sqlError = $studentModel->getLastSqlError();
                error_log('acceptConduct update failed for ' . $studentId . ': ' . $sqlError);
                $this->json([
                    'success' => false,
                    'error' => 'Failed to save acceptance. Please try again or contact the office.'
                ], 500);
            }
            
            try {
                require_once BASE_PATH . '/core/ActivityLogger.php';
                $activityLogger = new ActivityLogger();
                $activityLogger->log(
                    'student_conduct_accepted',
                    "Student {$studentId} accepted Code of Conduct",
                    'success',
                    $_SESSION['user_id'],
                    $studentId
                );
            } catch (Throwable $logEx) {
                error_log('acceptConduct activity log failed: ' . $logEx->getMessage());
            }
            
            $this->json([
                'success' => true,
                'message' => 'Code of conduct accepted successfully.',
                'accepted_at' => $currentDateTime
            ]);
        } catch (Throwable $e) {
            error_log('acceptConduct error: ' . $e->getMessage());
            $this->json(['success' => false, 'error' => 'An unexpected error occurred. Please try again.'], 500);
        }
    }
    
    public function create() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }

        if (!$this->requireModule('students', 'add')) {
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $studentModel = $this->model('StudentModel');
            
            // Build data array - only include fields that have values
            $data = [
                'student_id' => trim($this->post('student_id', '')),
                'student_fullname' => trim($this->post('student_fullname', '')),
                'student_nic' => trim($this->post('student_nic', '')),
                'student_status' => trim($this->post('student_status', 'Active'))
            ];
            
            // Add optional fields only if they have values (not empty strings)
            $optionalFields = [
                'student_title', 'student_gender', 'student_ininame', 'student_civil', 
                'student_dob', 'student_phone', 'student_address', 'student_zip', 
                'student_district', 'student_divisions', 'student_provice', 'student_blood', 
                'student_em_name', 'student_em_address', 'student_em_phone', 'student_em_relation'
            ];
            
            foreach ($optionalFields as $field) {
                $value = trim($this->post($field, ''));
                if ($value !== '') {
                    $data[$field] = $value;
                }
            }
            
            // Set student_email to NULL - will be auto-generated in createStudent if needed
            $data['student_email'] = null;
            
            // Get enrollment data first to validate
            $courseId = trim($this->post('course_id', ''));
            $academicYear = trim($this->post('academic_year', ''));
            $courseMode = trim($this->post('course_mode', 'Full Time'));
            $enrollStatus = trim($this->post('student_enroll_status', 'Following'));
            
            if (!empty($courseId)) {
                $courseModelCheck = $this->model('CourseModel');
                if (!$courseModelCheck->isActiveForStudents($courseId)) {
                    $_SESSION['error'] = 'Selected course is not open for enrollment. Only active courses can be used.';
                    $this->redirect('students/create');
                    return;
                }
            }
            
            // If enrollment is being created, Full Name and NIC are mandatory
            if (!empty($courseId) && !empty($academicYear)) {
                if (empty($data['student_fullname']) || empty($data['student_nic'])) {
                    $_SESSION['error'] = 'Full Name and NIC are required when creating enrollment.';
                    $this->redirect('students/create');
                    return;
                }
            }
            
            // Validation - Only Student ID, Full Name, and NIC are required.
            // The NIC is the sign-in username and the first password.
            $data['student_nic'] = $this->normalizeSriLankaNic($data['student_nic'] ?? '');
            if (empty($data['student_id']) || empty($data['student_fullname']) || empty($data['student_nic'])) {
                $_SESSION['error'] = 'Student ID, Full Name, and NIC are required.';
                $this->redirect('students/create');
                return;
            }
            if (!$this->isValidSriLankaNic($data['student_nic'])) {
                $_SESSION['error'] = 'Enter a valid NIC number. It is used as the username and the first password.';
                $this->redirect('students/create');
                return;
            }
            require_once BASE_PATH . '/models/UserModel.php';
            $loginUser = new UserModel();
            $nicTaken = $loginUser->findByUsername($data['student_nic']);
            if ($nicTaken) {
                $_SESSION['error'] = 'This NIC is already used as a username.';
                $this->redirect('students/create');
                return;
            }
            
            // Check if student ID already exists
            if ($studentModel->exists($data['student_id'])) {
                $_SESSION['error'] = 'Student ID already exists.';
                $this->redirect('students/create');
                return;
            }
            
            // Create student
            $result = $studentModel->createStudent($data);
            
            if ($result) {
                $loginReady = false;
                try {
                    $account = $loginUser->setNewStudentNicLogin(
                        $data['student_nic'],
                        $data['student_id'],
                        (string) ($data['student_email'] ?? '')
                    );
                    require_once BASE_PATH . '/helpers/SisLdap.php';
                    SisLdap::syncPasswordForUserId((int) $account['user_id'], $data['student_nic']);
                    $loginReady = true;
                } catch (Throwable $loginEx) {
                    error_log('Student NIC login setup failed: ' . $loginEx->getMessage());
                }

                // Log activity
                $this->logActivity(
                    'CREATE',
                    'student',
                    $data['student_id'],
                    "Student created: {$data['student_fullname']} ({$data['student_id']})",
                    null,
                    $data
                );
                
                // Create enrollment if course and academic year are provided
                if (!empty($courseId) && !empty($academicYear)) {
                    $enrollmentModel = $this->model('StudentEnrollmentModel');
                    // Convert course_mode to match database enum: 'Full Time' -> 'Full', 'Part Time' -> 'Part'
                    $enrollmentCourseMode = ($courseMode === 'Full Time') ? 'Full' : (($courseMode === 'Part Time') ? 'Part' : $courseMode);
                    $enrollmentData = [
                        'student_id' => $data['student_id'],
                        'course_id' => $courseId,
                        'academic_year' => $academicYear,
                        'course_mode' => $enrollmentCourseMode,
                        'student_enroll_status' => $enrollStatus,
                        'student_enroll_date' => date('Y-m-d'),
                        'student_enroll_exit_date' => date('Y-m-d', strtotime('+1 year'))
                    ];
                    
                    $enrollResult = $enrollmentModel->createEnrollment($enrollmentData);
                    if ($enrollResult) {
                        // Log enrollment creation
                        $this->logActivity(
                            'CREATE',
                            'student_enrollment',
                            $data['student_id'],
                            "Enrollment created for student {$data['student_id']} in course {$courseId} ({$academicYear})",
                            null,
                            $enrollmentData
                        );
                        
                        $_SESSION['message'] = 'Student and enrollment created successfully.';
                    } else {
                        $_SESSION['message'] = 'Student created successfully, but enrollment creation failed.';
                    }
                } else {
                    $_SESSION['message'] = 'Student created successfully.';
                }
                if ($loginReady) {
                    $_SESSION['message'] .= ' The student signs in with the NIC number as the username and the password.';
                } else {
                    $_SESSION['message'] .= ' The login could not be set to the NIC number. Reset the password from the student record.';
                }
                
                $this->redirect('students');
            } else {
                $_SESSION['error'] = 'Failed to create student.';
                $this->redirect('students/create');
            }
        } else {
            // Get courses, departments, and academic years for dropdowns
            $courseModel = $this->model('CourseModel');
            $departmentModel = $this->model('DepartmentModel');
            $academicYearModel = $this->model('StudentModel');
            
            // Only active courses are available for new student enrollment
            $courses = $courseModel->getCoursesWithDepartment(['active_only' => true]);
            $departments = $departmentModel->getAll();
            $academicYears = $academicYearModel->getAcademicYears();
            
            $data = [
                'title' => 'Create Student',
                'page' => 'students',
                'courses' => $courses,
                'departments' => $departments,
                'academicYears' => $academicYears,
                'error' => $_SESSION['error'] ?? null,
                'message' => $_SESSION['message'] ?? null
            ];
            unset($_SESSION['error'], $_SESSION['message']);
            return $this->view('students/create', $data);
        }
    }
    
    public function edit() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }

        if (!$this->requireModule('students', 'edit')) {
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        // HOD / IN1-3 may only edit students of their own department
        if (!$this->canAccessStudentRecord($id)) {
            $_SESSION['error'] = 'Access denied. You can only edit students of your own department.';
            $this->redirect('students');
            return;
        }

        // Inactive / Graduated: view & update restricted to ADM and SAO
        if (!$this->canViewStudentByStatus($student)) {
            $this->denyNonActiveStudentAccess();
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        $profileUserModel = new UserModel();
        $canUpdateProfileImage = $profileUserModel->canTakeStudentProfilePhoto((int) $_SESSION['user_id']);
        $canManageStudentStatus = $this->isAdmOrSao();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Non-ADM/SAO cannot update inactive / graduated students
            if (!$this->canUpdateStudentByStatus($student)) {
                $_SESSION['error'] = 'Access denied. Only ADM and SAO can update inactive students.';
                $this->redirect('students/edit?id=' . urlencode($id));
                return;
            }

            $updateSection = $this->post('update_section', '');
            $data = [];
            $validationRequired = false;
            
            // Handle updates based on section
            if ($updateSection === 'personal') {
                // Personal Information fields only
                $data = [
                    'student_title' => trim($this->post('student_title', '')),
                    'student_fullname' => trim($this->post('student_fullname', '')),
                    'student_ininame' => trim($this->post('student_ininame', '')),
                    'student_gender' => trim($this->post('student_gender', '')),
                    'student_civil' => trim($this->post('student_civil', '')),
                    'student_email' => trim($this->post('student_email', '')),
                    'student_nic' => trim($this->post('student_nic', '')),
                    'student_dob' => trim($this->post('student_dob', '')),
                    'student_phone' => trim($this->post('student_phone', '')),
                    'student_address' => trim($this->post('student_address', '')),
                    'student_zip' => trim($this->post('student_zip', '')),
                    'student_district' => trim($this->post('student_district', '')),
                    'student_divisions' => trim($this->post('student_divisions', '')),
                    'student_provice' => trim($this->post('student_provice', '')),
                    'student_blood' => trim($this->post('student_blood', '')),
                    'student_em_name' => trim($this->post('student_em_name', '')),
                    'student_em_address' => trim($this->post('student_em_address', '')),
                    'student_em_phone' => trim($this->post('student_em_phone', '')),
                    'student_em_relation' => trim($this->post('student_em_relation', '')),
                    'student_nationality' => trim($this->post('student_nationality', '')),
                    'student_whatsapp' => trim($this->post('student_whatsapp', '')),
                    'student_religion' => trim($this->post('student_religion', ''))
                ];
                $optionalPersonal = [
                    'student_title', 'student_ininame', 'student_gender', 'student_civil',
                    'student_dob', 'student_phone', 'student_address', 'student_zip',
                    'student_district', 'student_divisions', 'student_provice', 'student_blood',
                    'student_em_name', 'student_em_address', 'student_em_phone', 'student_em_relation',
                    'student_nationality', 'student_whatsapp', 'student_religion',
                ];
                foreach ($optionalPersonal as $field) {
                    if (array_key_exists($field, $data) && trim((string) $data[$field]) === '') {
                        $data[$field] = null;
                    }
                }
                foreach (['student_phone', 'student_em_phone'] as $phoneField) {
                    if ($data[$phoneField] === null) {
                        continue;
                    }
                    $digits = preg_replace('/\D+/', '', (string) $data[$phoneField]);
                    if ($digits === '') {
                        $data[$phoneField] = null;
                    } elseif (!preg_match('/^\d{9,10}$/', $digits)) {
                        $_SESSION['error'] = 'Phone numbers must be 9 or 10 digits, or left blank.';
                        $_SESSION['active_tab'] = 'personal';
                    } else {
                        $data[$phoneField] = $digits;
                    }
                }
                if ($data['student_zip'] !== null) {
                    $zipDigits = preg_replace('/\D+/', '', (string) $data['student_zip']);
                    if ($zipDigits === '') {
                        $data['student_zip'] = null;
                    } elseif (strlen($zipDigits) > 9) {
                        $_SESSION['error'] = 'ZIP code must be digits only, or left blank.';
                        $_SESSION['active_tab'] = 'personal';
                    } else {
                        $data['student_zip'] = $zipDigits;
                    }
                }
                $data['student_nic'] = $this->normalizeSriLankaNic($data['student_nic']);
                $validationRequired = true;
                $successMessage = 'Personal information updated successfully.';
                
                // Handle profile image upload/removal (SAO and ADM only)
                $removeImage = $this->post('remove_profile_image', '');
                $hasImageUpload = isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK;
                if (!$canUpdateProfileImage && ($removeImage === '1' || $hasImageUpload)) {
                    $_SESSION['error'] = 'Only SAO and ADM can update the profile image.';
                } elseif ($removeImage === '1') {
                    $oldAbsolute = $studentModel->getProfileImageAbsolutePath($student);
                    if ($oldAbsolute !== null) {
                        @unlink($oldAbsolute);
                    }
                    $studentModel->updateStudentImage($id, '');
                    $successMessage .= ' Profile image removed.';
                } elseif ($hasImageUpload) {
                    // Handle new image upload
                    $file = $_FILES['profile_image'];
                    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
                    
                    if (in_array($fileExtension, $allowedExtensions) && in_array($file['type'], $allowedMimeTypes)) {
                        $imageDirectory = $studentModel->ensureProfileImageDirectory();
                        if (!is_dir($imageDirectory)) {
                            $_SESSION['error'] = 'Could not create image directory. Please check folder permissions.';
                        }
                        
                        if (is_dir($imageDirectory)) {
                            $oldAbsolute = $studentModel->getProfileImageAbsolutePath($student);
                            if ($oldAbsolute !== null) {
                                @unlink($oldAbsolute);
                            }

                            // Generate unique filename
                            $safeStudentId = preg_replace('/[^a-zA-Z0-9._-]/', '_', $id);
                            $newFilename = $safeStudentId . '_' . time() . '.' . $fileExtension;
                            $targetPath = $imageDirectory . '/' . $newFilename;

                            // Move uploaded file
                            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                                $normalized = $studentModel->normalizeToIdPhotoSize($targetPath);
                                if ($normalized !== null && is_file($normalized)) {
                                    $newFilename = basename($normalized);
                                }
                                // Store path relative to assets: img/Studnet_profile/filename.jpg
                                $newImagePath = 'img/Studnet_profile/' . $newFilename;
                                $studentModel->updateStudentImage($id, $newImagePath);
                                $successMessage .= ' Profile image updated.';
                            } else {
                                $_SESSION['error'] = ($_SESSION['error'] ?? '') . ' Failed to upload profile image.';
                            }
                        }
                    } else {
                        $_SESSION['error'] = ($_SESSION['error'] ?? '') . ' Invalid image file. Please upload JPG, PNG, or GIF image.';
                    }
                }
                
            } elseif ($updateSection === 'bank') {
                $bankNameRaw = trim($this->post('bank_name', ''));
                $bankAccountNoRaw = trim($this->post('bank_account_no', ''));
                $bankBranchRaw = trim($this->post('bank_branch', ''));
                $data = [
                    'bank_name' => ($bankNameRaw !== '') ? $bankNameRaw : null,
                    'bank_account_no' => ($bankAccountNoRaw !== '') ? $bankAccountNoRaw : null,
                    'bank_branch' => ($bankBranchRaw !== '') ? $bankBranchRaw : null
                ];
                $successMessage = 'Bank details updated successfully.';
            } elseif ($updateSection === 'eligibility') {
                $studentModel->addAllowanceEligibleDateColumnIfNotExists();
                $eligible = $this->post('allowance_eligible', '') === '1' ? 1 : 0;
                $dateRaw = trim($this->post('allowance_eligible_date', ''));
                $eligibleDate = ($eligible && $dateRaw !== '') ? $dateRaw : null;
                $data = [
                    'allowance_eligible' => $eligible,
                    'allowance_eligible_date' => $eligibleDate
                ];
                $successMessage = 'Allowance eligibility updated successfully.';
            } elseif ($updateSection === 'add_enrollment') {
                // Second (or further) course — only after a prior enrollment is Completed
                $enrollmentModel = $this->model('StudentEnrollmentModel');
                $_SESSION['active_tab'] = 'enrollment';

                if (!$enrollmentModel->canAddAdditionalEnrollment($id)) {
                    if ($enrollmentModel->hasActiveEnrollment($id)) {
                        $_SESSION['error'] = 'Complete the current course before adding another enrollment.';
                    } elseif (!$enrollmentModel->hasCompletedEnrollment($id)) {
                        $_SESSION['error'] = 'First course must be Completed before adding a second enrollment.';
                    } else {
                        $_SESSION['error'] = 'Cannot add another enrollment.';
                    }
                } else {
                    $courseId = trim($this->post('course_id', ''));
                    $academicYear = trim($this->post('academic_year', ''));
                    $courseMode = trim($this->post('course_mode', 'Full'));
                    if ($courseMode === 'Full Time') $courseMode = 'Full';
                    if ($courseMode === 'Part Time') $courseMode = 'Part';
                    if (!in_array($courseMode, ['Full', 'Part'], true)) {
                        $courseMode = 'Full';
                    }

                    if ($courseId === '' || $academicYear === '') {
                        $_SESSION['error'] = 'Course and Academic Year are required.';
                    } else {
                        $courseModel = $this->model('CourseModel');
                        if (!$courseModel->exists($courseId)) {
                            $_SESSION['error'] = 'Invalid course selected.';
                        } elseif ($enrollmentModel->findEnrollment($id, $courseId, $academicYear)) {
                            $_SESSION['error'] = 'Enrollment already exists for that course and year.';
                        } else {
                            $enrollmentData = [
                                'student_id' => $id,
                                'course_id' => $courseId,
                                'academic_year' => $academicYear,
                                'course_mode' => $courseMode,
                                'student_enroll_status' => 'Following',
                                'student_enroll_date' => date('Y-m-d'),
                                'student_enroll_exit_date' => date('Y-m-d', strtotime('+1 year'))
                            ];
                            if ($enrollmentModel->createEnrollment($enrollmentData)) {
                                $this->logActivity(
                                    'CREATE',
                                    'student_enrollment',
                                    $id,
                                    "Additional enrollment created for student {$id}: {$courseId} ({$academicYear})",
                                    null,
                                    $enrollmentData
                                );
                                $studentModel->syncUserActiveWithStudentStatus($id);
                                $_SESSION['message'] = 'Second enrollment added.';
                            } else {
                                $sqlErr = $enrollmentModel->getLastSqlError();
                                $_SESSION['error'] = 'Failed to create enrollment.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                            }
                        }
                    }
                }

                $student = $studentModel->find($id);
                $updateSection = null;

            } elseif ($updateSection === 'enrollment') {
                // Enrollment update - handled separately
                $enrollmentModel = $this->model('StudentEnrollmentModel');
                $currentEnrollment = $enrollmentModel->getCurrentEnrollment($id);
                $editableEnrollment = $currentEnrollment ?: $enrollmentModel->getLatestEnrollment($id);
                
                $newStudentId = trim($this->post('student_id_new', ''));
                $courseId = trim($this->post('course_id', ''));
                $academicYear = trim($this->post('academic_year', ''));
                $courseMode = trim($this->post('course_mode', 'Full'));
                if ($courseMode === 'Full Time') $courseMode = 'Full';
                if ($courseMode === 'Part Time') $courseMode = 'Part';
                $enrollStatus = trim($this->post('student_enroll_status', 'Following'));
                // Student Status: ADM/SAO only (one privileged update path; others cannot change it)
                $studentStatus = '';
                if ($canManageStudentStatus) {
                    $studentStatus = trim($this->post('student_status', ''));
                    $allowedStudentStatuses = ['Active', 'Inactive', 'Graduated'];
                    if ($studentStatus !== '' && !in_array($studentStatus, $allowedStudentStatuses, true)) {
                        $studentStatus = '';
                    }
                } elseif (trim($this->post('student_status', '')) !== ''
                    && strcasecmp(trim($this->post('student_status', '')), (string) ($student['student_status'] ?? '')) !== 0) {
                    $_SESSION['error'] = 'Only ADM and SAO can update Student Status.';
                    $_SESSION['active_tab'] = 'enrollment';
                }

                // Validate course_id early to avoid FK constraint failures on student_enroll.course_id
                if (!empty($courseId)) {
                    $courseModel = $this->model('CourseModel');
                    if (!$courseModel->exists($courseId)) {
                        $_SESSION['error'] = 'Invalid course selected. Please choose a valid course.';
                        $_SESSION['active_tab'] = 'enrollment';
                    }
                }

                // Student status belongs on the Enrollment tab (controls portal login). ADM/SAO only.
                if (empty($_SESSION['error']) && $canManageStudentStatus && $studentStatus !== '') {
                    $oldStudentStatus = trim((string) ($student['student_status'] ?? ''));
                    if (strcasecmp($oldStudentStatus, $studentStatus) !== 0) {
                        if ($studentModel->updateStudent($id, ['student_status' => $studentStatus])) {
                            $studentModel->syncUserActiveWithStudentStatus($id);
                            $statusReason = trim((string) $this->post('status_change_reason', ''));
                            $changedBy = (string) ($_SESSION['user_name'] ?? $_SESSION['user_id'] ?? 'staff');
                            $studentModel->logStatusChange($id, $oldStudentStatus !== '' ? $oldStudentStatus : '—', $studentStatus, $statusReason, $changedBy);
                            $_SESSION['message'] = ($_SESSION['message'] ?? '') . ' Student status changed to ' . $studentStatus . '.';
                            $student = $studentModel->find($id) ?: $student;
                        } else {
                            $sqlErr = $studentModel->getLastSqlError();
                            $_SESSION['error'] = 'Failed to update student status.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                        }
                    }
                }
                
                // Update student_id (registration number) if changed
                if (!empty($newStudentId) && $newStudentId !== $id) {
                    // Check if new student_id already exists
                    if ($studentModel->exists($newStudentId)) {
                        $_SESSION['error'] = 'Registration number already exists. Please choose a different one.';
                    } else {
                        // Update student_id in student table
                        $updateIdResult = $studentModel->updateStudentId($id, $newStudentId);
                        if ($updateIdResult) {
                            $id = $newStudentId; // Update current ID for enrollment update
                            $_SESSION['message'] = 'Registration number updated successfully.';
                        } else {
                            $sqlErr = $studentModel->getLastSqlError();
                            $_SESSION['error'] = 'Failed to update registration number.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                        }
                    }
                }
                
                // Update enrollment if we have an enrollment record to update
                if (empty($_SESSION['error']) && !empty($editableEnrollment) && !empty($courseId) && !empty($academicYear)) {
                    $priorStatus = trim((string) ($editableEnrollment['student_enroll_status'] ?? ''));

                    // Completed / Graduated-path rows: keep course + year fixed (add second enrollment instead)
                    if ($priorStatus === 'Completed') {
                        $courseId = (string) ($editableEnrollment['course_id'] ?? $courseId);
                        $academicYear = (string) ($editableEnrollment['academic_year'] ?? $academicYear);
                        $courseMode = (string) ($editableEnrollment['course_mode'] ?? $courseMode);
                        if ($courseMode === 'Full Time') $courseMode = 'Full';
                        if ($courseMode === 'Part Time') $courseMode = 'Part';
                        // Only status may change on a completed record (e.g. correction); do not turn it into Following here for a new course
                        if ($enrollStatus === 'Following' && (
                            $courseId !== (string) ($editableEnrollment['course_id'] ?? '')
                            || $academicYear !== (string) ($editableEnrollment['academic_year'] ?? '')
                        )) {
                            $_SESSION['error'] = 'Use Add Second Enrollment for a new course.';
                            $_SESSION['active_tab'] = 'enrollment';
                        }
                    }

                    if (empty($_SESSION['error'])) {
                        $enrollmentData = [
                            'course_id' => $courseId,
                            'academic_year' => $academicYear,
                            'course_mode' => $courseMode,
                            'student_enroll_status' => $enrollStatus
                        ];
                        
                        // Use updateEnrollment for Following; updateEnrollmentByRecord for Dropout/Long Absent/Completed
                        if ($priorStatus === 'Following') {
                            $enrollResult = $enrollmentModel->updateEnrollment($id, $enrollmentData);
                        } else {
                            $enrollResult = $enrollmentModel->updateEnrollmentByRecord(
                                $id,
                                $editableEnrollment['course_id'],
                                $editableEnrollment['academic_year'],
                                $enrollmentData
                            );
                        }
                        if ($enrollResult) {
                            // Sync user_active with student_status (e.g. re-register: Active -> user_active=1)
                            $studentModel->syncUserActiveWithStudentStatus($id);
                            $oldEnrollStatus = $priorStatus;
                            if ($oldEnrollStatus !== '' && strcasecmp($oldEnrollStatus, $enrollStatus) !== 0) {
                                $statusReason = trim((string) $this->post('enrollment_status_change_reason', ''));
                                $changedBy = (string) ($_SESSION['user_name'] ?? $_SESSION['user_id'] ?? 'staff');
                                $studentModel->logStatusChange(
                                    $id,
                                    'Enrollment: ' . $oldEnrollStatus,
                                    'Enrollment: ' . $enrollStatus,
                                    $statusReason,
                                    $changedBy
                                );
                            }
                            $_SESSION['message'] = ($_SESSION['message'] ?? '') . ' Enrollment updated successfully.' . 
                                ($enrollStatus === 'Following' && $priorStatus !== 'Following' ? ' Student re-registered.' : '');
                        } else {
                            $sqlErr = $enrollmentModel->getLastSqlError();
                            $_SESSION['error'] = ($_SESSION['error'] ?? '') . ' Failed to update enrollment.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                        }
                    }
                } elseif (empty($_SESSION['error']) && empty($editableEnrollment)) {
                    // Student status can still be updated above without an enrollment record.
                    if (empty($_SESSION['message'])) {
                        $_SESSION['error'] = 'No enrollment found to update.';
                    }
                }
                
                // Refresh student data after update
                $student = $studentModel->find($id);
                $_SESSION['active_tab'] = 'enrollment';
                // Skip the normal update flow for enrollment
                $updateSection = null;
                
            } elseif ($updateSection === 'profile_image') {
                if (!$canUpdateProfileImage) {
                    $this->json(['success' => false, 'message' => 'Only SAO and ADM can update the profile image.'], 403);
                }
                $saved = $this->storeStudentProfileImage($studentModel, $student, $id);
                if (empty($saved['success'])) {
                    $this->json(['success' => false, 'message' => $saved['message'] ?? 'Failed to update the profile image.'], 400);
                }
                $this->logActivity(
                    'UPDATE',
                    'student_profile_image',
                    $id,
                    "Profile image updated for student {$id}",
                    null,
                    ['student_profile_img' => $saved['path'] ?? '']
                );
                $this->json([
                    'success' => true,
                    'message' => 'Profile image updated.',
                    'url' => $saved['url'] ?? ''
                ]);
            } else {
                $_SESSION['error'] = 'Invalid update section.';
                $_SESSION['active_tab'] = 'personal';
            }
            
            if ($updateSection === 'bank' && !empty($data)) {
                if (!$this->enforceEnglishOnly($data, ['bank_name', 'bank_account_no', 'bank_branch'], 'bank', 'students/edit?id=' . urlencode($id))) {
                    return;
                }
            }
            
            // Skip update if enrollment section (handled separately above)
            if ($updateSection === null) {
                // Enrollment update already handled, just refresh data
                $student = $studentModel->find($id);
                $_SESSION['active_tab'] = 'enrollment';
            }
            // Validation for personal information
            elseif ($validationRequired) {
                $emailValue = trim((string) ($data['student_email'] ?? ''));
                if (empty($data['student_fullname']) || $emailValue === '' || empty($data['student_nic'])) {
                    $_SESSION['error'] = 'Full Name, Email, and NIC are required. Other fields can be left blank.';
                } elseif (!$this->isValidSriLankaNic($data['student_nic'])) {
                    $_SESSION['error'] = 'Enter a valid NIC number, or keep the current one.';
                } elseif (!preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $emailValue)) {
                    $_SESSION['error'] = 'Enter an email address. Other fields can be left blank.';
                } elseif (!empty($_SESSION['error'])) {
                    // Phone or ZIP was not blank and was not a valid value.
                } else {
                    // Update student
                    // Get old values before update
                    $oldStudent = $studentModel->find($id);
                    $oldValues = $oldStudent ? array_intersect_key($oldStudent, $data) : null;
                    
                    $result = $studentModel->updateStudent($id, $data);
                    
                    if ($result) {
                        // Log activity
                        $studentName = isset($data['student_fullname']) ? $data['student_fullname'] : ($oldStudent['student_fullname'] ?? 'Unknown');
                        $this->logActivity(
                            'UPDATE',
                            'student',
                            $id,
                            "Student updated: {$studentName} ({$id}) - Section: {$updateSection}",
                            $oldValues,
                            $data
                        );
                        
                        // Log profile image update separately if changed
                        if (isset($removeImage) && $removeImage === '1') {
                            $oldImagePath = isset($oldStudent['student_profile_img']) ? $oldStudent['student_profile_img'] : (isset($oldStudent['file_path']) ? $oldStudent['file_path'] : '');
                            $this->logActivity(
                                'UPDATE',
                                'student_profile_image',
                                $id,
                                "Profile image removed for student {$id}",
                                ['student_profile_img' => $oldImagePath],
                                ['student_profile_img' => '']
                            );
                        }
                        
                        $_SESSION['message'] = $successMessage;
                        // Refresh student data after update
                        $student = $studentModel->find($id);
                        // Store active tab for redirect
                        $_SESSION['active_tab'] = $updateSection;
                    } else {
                        $sectionLabel = $updateSection === 'personal' ? 'Personal information' : (
                            $updateSection === 'bank' ? 'Bank details' : (
                                $updateSection === 'eligibility' ? 'Allowance eligibility' : $updateSection
                            )
                        );
                        $sqlErr = $studentModel->getLastSqlError();
                        $_SESSION['error'] = 'Failed to update ' . $sectionLabel . '.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                    }
                }
            } else {
                // Update student (only sections without field-level validation)
                if (!empty($data)) {
                    // Get old values before update
                    $oldStudent = $studentModel->find($id);
                    $oldValues = $oldStudent ? array_intersect_key($oldStudent, $data) : null;
                    
                    $result = $studentModel->updateStudent($id, $data);
                    
                    if ($result) {
                        // Log activity
                        $studentName = isset($data['student_fullname']) ? $data['student_fullname'] : ($oldStudent['student_fullname'] ?? 'Unknown');
                        $this->logActivity(
                            'UPDATE',
                            'student',
                            $id,
                            "Student updated: {$studentName} ({$id}) - Section: {$updateSection}",
                            $oldValues,
                            $data
                        );
                        
                        // Log profile image update separately if changed
                        if (isset($removeImage) && $removeImage === '1') {
                            $oldImagePath = isset($oldStudent['student_profile_img']) ? $oldStudent['student_profile_img'] : (isset($oldStudent['file_path']) ? $oldStudent['file_path'] : '');
                            $this->logActivity(
                                'UPDATE',
                                'student_profile_image',
                                $id,
                                "Profile image removed for student {$id}",
                                ['student_profile_img' => $oldImagePath],
                                ['student_profile_img' => '']
                            );
                        }
                        
                        $_SESSION['message'] = $successMessage;
                        // Refresh student data after update
                        $student = $studentModel->find($id);
                        // Store active tab for redirect
                        $_SESSION['active_tab'] = $updateSection;
                    } else {
                        $sectionLabel = $updateSection === 'personal' ? 'Personal information' : (
                            $updateSection === 'bank' ? 'Bank details' : (
                                $updateSection === 'eligibility' ? 'Allowance eligibility' : $updateSection
                            )
                        );
                        $sqlErr = $studentModel->getLastSqlError();
                        $_SESSION['error'] = 'Failed to update ' . $sectionLabel . '.' . ($sqlErr ? ' SQL error: ' . $sqlErr : '');
                    }
                }
            }
        }
        
        // Get enrollment information (for both GET and after POST)
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollments = $enrollmentModel->getByStudentId($id);
        $currentEnrollment = $enrollmentModel->getCurrentEnrollment($id);
        // For dropout/long absent: use latest enrollment so they can re-register (change status to Following)
        if (empty($currentEnrollment)) {
            $currentEnrollment = $enrollmentModel->getLatestEnrollment($id);
        }
        $canAddSecondEnrollment = $enrollmentModel->canAddAdditionalEnrollment($id);
        
        // Get hostel information
        $hostelAllocation = null;
        try {
            $roomAllocationModel = $this->model('RoomAllocationModel');
            $hostelAllocation = $roomAllocationModel->getActiveByStudentId($id);
        } catch (Throwable $e) {
            // Hostel data is not required for bank/eligibility updates to work.
            $hostelAllocation = null;
        }
        
        // Get courses and departments for enrollment
        $courseModel = $this->model('CourseModel');
        $departmentModel = $this->model('DepartmentModel');
        $academicYearModel = $this->model('StudentModel');
        
        $courses = $courseModel->all('course_name ASC');
        $departments = $departmentModel->getAll();
        $academicYears = $academicYearModel->getAcademicYears();
        
        $studentModel->addAllowanceEligibleDateColumnIfNotExists();
        $student = $studentModel->find($id);
        $statusHistory = $studentModel->getStatusHistory($id, 15);
        
        $data = [
            'title' => 'Edit Student',
            'page' => 'students',
            'student' => $student,
            'enrollments' => $enrollments,
            'currentEnrollment' => $currentEnrollment,
            'canAddSecondEnrollment' => $canAddSecondEnrollment,
            'hostelAllocation' => $hostelAllocation,
            'courses' => $courses,
            'departments' => $departments,
            'academicYears' => $academicYears,
            'statusHistory' => $statusHistory,
            'canUpdateProfileImage' => $canUpdateProfileImage,
            'canManageStudentStatus' => $canManageStudentStatus,
            'canViewInactive' => $canManageStudentStatus,
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null
        ];
        unset($_SESSION['error'], $_SESSION['message']);
        return $this->view('students/edit', $data);
    }

    /**
     * Save an uploaded profile photo. Used by the camera capture on the edit page.
     */
    private function storeStudentProfileImage($studentModel, $student, $id) {
        if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'No image was received.'];
        }

        $file = $_FILES['profile_image'];
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['success' => false, 'message' => 'Image must be 5MB or smaller.'];
        }

        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        if (!in_array($fileExtension, $allowedExtensions, true) || !in_array($file['type'], $allowedMimeTypes, true)) {
            return ['success' => false, 'message' => 'Please use a JPG, PNG, or GIF image.'];
        }

        $imageDirectory = $studentModel->ensureProfileImageDirectory();
        if (!is_dir($imageDirectory)) {
            return ['success' => false, 'message' => 'Could not create the image folder.'];
        }

        $oldAbsolute = $studentModel->getProfileImageAbsolutePath($student);
        if ($oldAbsolute !== null) {
            @unlink($oldAbsolute);
        }

        $safeStudentId = preg_replace('/[^a-zA-Z0-9._-]/', '_', $id);
        $newFilename = $safeStudentId . '_' . time() . '.' . $fileExtension;
        $targetPath = $imageDirectory . '/' . $newFilename;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'message' => 'Failed to save the profile image.'];
        }

        $normalized = $studentModel->normalizeToIdPhotoSize($targetPath);
        if ($normalized !== null && is_file($normalized)) {
            $targetPath = $normalized;
            $newFilename = basename($normalized);
        }

        $newImagePath = 'img/Studnet_profile/' . $newFilename;
        if (!$studentModel->updateStudentImage($id, $newImagePath)) {
            return ['success' => false, 'message' => 'Failed to save the profile image.'];
        }

        $updated = $studentModel->find($id);
        return [
            'success' => true,
            'path' => $newImagePath,
            'url' => $studentModel->getProfileImagePath($updated) ?: (APP_URL . '/assets/' . $newImagePath)
        ];
    }

    /**
     * Media team desk: search a student by NIC or registration number and take the profile photo.
     */
    public function profilePhoto() {
        if (!$this->requireProfilePhotoAccess(false)) {
            return;
        }

        $data = [
            'title' => 'Profile photo',
            'page' => 'student-profile-photo',
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null,
        ];
        unset($_SESSION['error'], $_SESSION['message']);

        return $this->view('students/profile_photo', $data);
    }

    public function profilePhotoSearch() {
        if (!$this->requireProfilePhotoAccess(true)) {
            return;
        }

        $term = trim((string) $this->get('q', ''));
        if (strlen($term) < 2) {
            $this->json(['students' => []]);
        }

        $studentModel = $this->model('StudentModel');
        $students = [];
        foreach ($studentModel->searchByNicOrRegistration($term, 12) as $row) {
            $students[] = [
                'student_id' => $row['student_id'],
                'student_fullname' => $row['student_fullname'] ?? '',
                'student_nic' => $row['student_nic'] ?? '',
                'course_name' => $row['course_name'] ?? '',
                'department_name' => $row['department_name'] ?? '',
                'academic_year' => $row['academic_year'] ?? '',
                'photo_url' => $studentModel->getProfileImagePath($row) ?: '',
            ];
        }

        $this->json(['students' => $students]);
    }

    public function profilePhotoSave() {
        if (!$this->requireProfilePhotoAccess(true)) {
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->json(['success' => false, 'message' => 'Use the photo form to save.'], 405);
        }

        $id = trim((string) $this->post('student_id', ''));
        if ($id === '') {
            $this->json(['success' => false, 'message' => 'Select a student first.'], 400);
        }

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($id);
        if (!$student) {
            $this->json(['success' => false, 'message' => 'Student not found.'], 404);
        }

        $saved = $this->storeStudentProfileImage($studentModel, $student, $id);
        if (empty($saved['success'])) {
            $this->json(['success' => false, 'message' => $saved['message'] ?? 'Failed to update the profile photo.'], 400);
        }

        $this->logActivity(
            'UPDATE',
            'student_profile_image',
            $id,
            "Profile photo updated for student {$id}",
            null,
            ['student_profile_img' => $saved['path'] ?? '']
        );
        $this->json([
            'success' => true,
            'message' => 'Profile photo updated.',
            'url' => $saved['url'] ?? '',
        ]);
    }

    /**
     * @return bool
     */
    private function requireProfilePhotoAccess($asJson) {
        if (!isset($_SESSION['user_id'])) {
            if ($asJson) {
                $this->json(['success' => false, 'students' => [], 'message' => 'Login required.'], 401);
            }
            $this->redirect('login');
            return false;
        }
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            if ($asJson) {
                $this->json(['success' => false, 'message' => 'Access denied.'], 403);
            }
            $_SESSION['error'] = 'Access denied.';
            $this->redirect('student/dashboard');
            return false;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        if (!$userModel->canTakeStudentProfilePhoto($_SESSION['user_id'])) {
            if ($asJson) {
                $this->json(['success' => false, 'students' => [], 'message' => 'Only the media team, SAO, or ADM can update profile photos.'], 403);
            }
            $_SESSION['error'] = 'Only the media team, SAO, or ADM can update profile photos.';
            $this->redirect('dashboard');
            return false;
        }

        return true;
    }
    
    public function delete() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }

        if (!$this->requireModule('students', 'delete')) {
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        if (!$this->canUpdateStudentByStatus($student)) {
            $this->denyNonActiveStudentAccess();
            return;
        }
        
        // Store old values for logging
        $oldValues = $student;
        
        // Get current filters from query parameters or referrer
        $currentFilters = [];
        $filterKeys = ['department_id', 'course_id', 'academic_year', 'status', 'search', 'district', 'gender', 'course_mode', 'group_id', 'page'];
        
        foreach ($filterKeys as $key) {
            $value = $this->get($key, '');
            if (!empty($value)) {
                $currentFilters[$key] = $value;
            }
        }
        
        // If no filters in URL, try to get from referrer
        if (empty($currentFilters) && !empty($_SERVER['HTTP_REFERER'])) {
            $referer = parse_url($_SERVER['HTTP_REFERER']);
            if (!empty($referer['query'])) {
                parse_str($referer['query'], $queryParams);
                foreach ($filterKeys as $key) {
                    if (!empty($queryParams[$key])) {
                        $currentFilters[$key] = $queryParams[$key];
                    }
                }
            }
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Delete student
            $result = $studentModel->deleteStudent($id);
            
            if ($result) {
                // Log activity
                $this->logActivity(
                    'DELETE',
                    'student',
                    $id,
                    "Student deleted: {$student['student_fullname']} ({$id})",
                    $oldValues,
                    null
                );
                
                $_SESSION['message'] = 'Student deleted successfully.';
            } else {
                $_SESSION['error'] = 'Failed to delete student.';
            }
            
            // Preserve filters from POST or current filters
            $redirectFilters = [];
            foreach ($filterKeys as $key) {
                $value = $this->post($key, '');
                if (empty($value) && isset($currentFilters[$key])) {
                    $value = $currentFilters[$key];
                }
                if (!empty($value)) {
                    $redirectFilters[$key] = $value;
                }
            }
            
            // Build redirect URL with filters
            $redirectUrl = 'students';
            if (!empty($redirectFilters)) {
                $redirectUrl .= '?' . http_build_query($redirectFilters);
            }
            
            $this->redirect($redirectUrl);
        } else {
            $data = [
                'title' => 'Delete Student',
                'page' => 'students',
                'student' => $student,
                'filters' => $currentFilters
            ];
            return $this->view('students/delete', $data);
        }
    }
    
    /**
     * View deleted students (ADM only)
     */
    public function deletedStudents() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $userRole = $userModel->getUserRole($_SESSION['user_id']);
        $isADM = ($userRole === 'ADM');
        $isAdmin = $userModel->isAdmin($_SESSION['user_id']);

        // Only ADM (and system admin) can access
        if (!$isADM && !$isAdmin) {
            $_SESSION['error'] = 'Access denied. Only ADM users can view deleted students.';
            $this->redirect('students');
            return;
        }

        require_once BASE_PATH . '/models/DeletedStudentModel.php';
        $deletedModel = new DeletedStudentModel();
        $deletedStudents = $deletedModel->all('deleted_at DESC');

        $data = [
            'title' => 'Deleted Students',
            'page' => 'admin-deleted-students',
            'deletedStudents' => $deletedStudents,
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null
        ];

        unset($_SESSION['error'], $_SESSION['message']);
        return $this->view('admin/deleted-students', $data);
    }

    /**
     * ADM: preview student ID card (front + back).
     * URL: /students/id-card?student_id=YYYY/DEP/CODE001
     */
    public function idCard()
    {
        if (!$this->requireAdmOrAdmin('students')) {
            return;
        }
        $studentId = trim((string) $this->get('student_id', ''));
        if ($studentId === '') {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }

        $style = $this->idCardReadStyleOptionsFromRequest();

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollment = $enrollmentModel->getCurrentEnrollment($studentId);
        if (!$enrollment) {
            $enrollment = $enrollmentModel->getLatestEnrollment($studentId);
        }

        $verifyUrl = APP_URL . '/search_student.php?mode=id&q=' . rawurlencode($studentId);

        $profileImageUrl = $studentModel->getProfileImagePath($student);
        $enrollDate = (string) ($enrollment['student_enroll_date'] ?? '');
        $enrollTs = $enrollDate !== '' ? strtotime($enrollDate) : false;
        if ($enrollTs === false) {
            $enrollTs = time();
        }
        $expiryTs = strtotime('+3 years', $enrollTs) ?: $enrollTs;

        $data = [
            'title' => 'Student ID Card',
            'page' => 'students',
            'student' => $student,
            'enrollment' => $enrollment,
            'profileImageUrl' => $profileImageUrl,
            'verifyUrl' => $verifyUrl,
            'enrollDateDmy' => date('d/m/Y', $enrollTs),
            'expiryDateDmy' => date('d/m/Y', $expiryTs),
            // Keep PDF route for compatibility, but UI uses JPG download
            'downloadUrl' => APP_URL . '/students/id-card-download?student_id=' . rawurlencode($studentId),
            'downloadZipUrl' => APP_URL . '/students/id-card-download-jpg?student_id=' . rawurlencode($studentId),
            'style' => $style,
            'jpgExportAvailable' => class_exists('Imagick') && class_exists('ZipArchive'),
            'jpgExportMissing' => [
                'imagick' => !class_exists('Imagick'),
                'zip' => !class_exists('ZipArchive'),
            ],
        ];

        return $this->view('students/id_card', $data);
    }

    /**
     * ADM: menu entry page to start printing an ID card.
     */
    public function idCardSelect()
    {
        if (!$this->requireAdmOrAdmin('students')) {
            return;
        }

        $data = [
            'title' => 'ID Card Print',
            'page' => 'students-id-card',
        ];

        return $this->view('students/id_card_select', $data);
    }

    /**
     * ADM: download ID card as a 2-page PDF (front then back), card-size.
     */
    public function idCardDownload(): void
    {
        if (!$this->requireAdmOrAdmin('students')) {
            return;
        }
        $studentId = trim((string) $this->get('student_id', ''));
        if ($studentId === '') {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }

        require_once BASE_PATH . '/helpers/ExamPdfHelper.php';
        if (!ExamPdfHelper::dompdfAvailable()) {
            $_SESSION['error'] = 'PDF engine not installed. Run: composer install.';
            $this->redirect('students');
            return;
        }

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollment = $enrollmentModel->getCurrentEnrollment($studentId);
        if (!$enrollment) {
            $enrollment = $enrollmentModel->getLatestEnrollment($studentId);
        }

        $style = $this->idCardReadStyleOptionsFromRequest();

        require_once BASE_PATH . '/helpers/StudentIdCardHelper.php';
        $verifyUrl = APP_URL . '/search_student.php?mode=id&q=' . rawurlencode($studentId);
        $qrDataUri = StudentIdCardHelper::qrPngDataUri($verifyUrl, 520, 0);

        $profileDataUri = null;
        $localProfile = StudentIdCardHelper::resolveStudentProfileLocalPath($student);
        if ($localProfile) {
            $profileDataUri = StudentIdCardHelper::imageFileToDataUri($localProfile);
        }

        $enrollDate = (string) ($enrollment['student_enroll_date'] ?? '');
        $enrollTs = $enrollDate !== '' ? strtotime($enrollDate) : false;
        if ($enrollTs === false) {
            $enrollTs = time();
        }
        $expiryTs = strtotime('+3 years', $enrollTs) ?: $enrollTs;

        $viewPath = BASE_PATH . '/views/students/pdf/id_card.php';
        if (!is_file($viewPath)) {
            $_SESSION['error'] = 'ID card PDF template missing.';
            $this->redirect('students');
            return;
        }

        $logo = StudentIdCardHelper::slgtiLogoDataUri();
        $crest = StudentIdCardHelper::crestDataUri();
        $sig = StudentIdCardHelper::principalSignatureDataUri();

        $e = static function ($v): string {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };

        $payload = [
            'student' => $student,
            'enrollment' => $enrollment,
            'verifyUrl' => $verifyUrl,
            'qrDataUri' => $qrDataUri,
            'profileDataUri' => $profileDataUri,
            'logoDataUri' => $logo,
            'crestDataUri' => $crest,
            'principalSigDataUri' => $sig,
            'enrollDateDmy' => date('d/m/Y', $enrollTs),
            'expiryDateDmy' => date('d/m/Y', $expiryTs),
            'e' => $e,
            'style' => $style,
        ];

        extract($payload, EXTR_SKIP);
        ob_start();
        include $viewPath;
        $inner = (string) ob_get_clean();

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Student ID Card</title></head><body>' . $inner . '</body></html>';

        // Card size: 85.6mm x 54mm in points (1mm = 72/25.4 pt)
        $mmToPt = 72 / 25.4;
        $w = 85.6 * $mmToPt;
        $h = 54.0 * $mmToPt;
        $paper = [0, 0, $w, $h];

        $fn = 'student_id_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $studentId) . '.pdf';
        ExamPdfHelper::streamHtml($html, $fn, $paper, 'portrait');
    }

    /**
     * ADM: download ID card as JPEGs (front + back) zipped.
     * Uses dompdf to render PDF bytes, then rasterizes via Imagick.
     */
    public function idCardDownloadZip(): void
    {
        if (!$this->requireAdmOrAdmin('students')) {
            return;
        }
        $studentId = trim((string) $this->get('student_id', ''));
        if ($studentId === '') {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }

        require_once BASE_PATH . '/helpers/ExamPdfHelper.php';
        if (!ExamPdfHelper::dompdfAvailable()) {
            $_SESSION['error'] = 'PDF engine not installed. Run: composer install.';
            $this->redirect('students');
            return;
        }

        if (!class_exists('Imagick')) {
            $_SESSION['error'] = 'JPEG export requires Imagick (PHP extension) + Ghostscript. Please enable Imagick on the server.';
            $this->redirect('students/id-card?student_id=' . rawurlencode($studentId));
            return;
        }
        if (!class_exists('ZipArchive')) {
            $_SESSION['error'] = 'ZIP export requires ZipArchive (PHP extension). Please enable it on the server.';
            $this->redirect('students/id-card?student_id=' . rawurlencode($studentId));
            return;
        }

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $enrollment = $enrollmentModel->getCurrentEnrollment($studentId);
        if (!$enrollment) {
            $enrollment = $enrollmentModel->getLatestEnrollment($studentId);
        }

        $style = $this->idCardReadStyleOptionsFromRequest();

        require_once BASE_PATH . '/helpers/StudentIdCardHelper.php';
        $verifyUrl = APP_URL . '/search_student.php?mode=id&q=' . rawurlencode($studentId);
        $qrDataUri = StudentIdCardHelper::qrPngDataUri($verifyUrl, 520, 0);

        $profileDataUri = null;
        $localProfile = StudentIdCardHelper::resolveStudentProfileLocalPath($student);
        if ($localProfile) {
            $profileDataUri = StudentIdCardHelper::imageFileToDataUri($localProfile);
        }

        $enrollDate = (string) ($enrollment['student_enroll_date'] ?? '');
        $enrollTs = $enrollDate !== '' ? strtotime($enrollDate) : false;
        if ($enrollTs === false) {
            $enrollTs = time();
        }
        $expiryTs = strtotime('+3 years', $enrollTs) ?: $enrollTs;

        $logo = StudentIdCardHelper::slgtiLogoDataUri();
        $crest = StudentIdCardHelper::crestDataUri();
        $sig = StudentIdCardHelper::principalSignatureDataUri();

        $e = static function ($v): string {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };

        $viewPath = BASE_PATH . '/views/students/pdf/id_card.php';
        $payload = [
            'student' => $student,
            'enrollment' => $enrollment,
            'verifyUrl' => $verifyUrl,
            'qrDataUri' => $qrDataUri,
            'profileDataUri' => $profileDataUri,
            'logoDataUri' => $logo,
            'crestDataUri' => $crest,
            'principalSigDataUri' => $sig,
            'enrollDateDmy' => date('d/m/Y', $enrollTs),
            'expiryDateDmy' => date('d/m/Y', $expiryTs),
            'e' => $e,
            'style' => $style,
        ];

        extract($payload, EXTR_SKIP);
        ob_start();
        include $viewPath;
        $inner = (string) ob_get_clean();
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Student ID Card</title></head><body>' . $inner . '</body></html>';

        $mmToPt = 72 / 25.4;
        $w = 85.6 * $mmToPt;
        $h = 54.0 * $mmToPt;
        $paper = [0, 0, $w, $h];

        $pdfBytes = ExamPdfHelper::renderPdfBytes($html, $paper, 'portrait');

        try {
            $im = new Imagick();
            $im->setResolution(300, 300);
            $im->readImageBlob($pdfBytes);
            $im->setImageFormat('jpeg');

            // Collect 2 pages (front/back)
            $jpgs = [];
            $maxPages = min(2, $im->getNumberImages());
            $im->setIteratorIndex(0);
            for ($i = 0; $i < $maxPages; $i++) {
                $im->setIteratorIndex($i);
                /** @var Imagick $frame */
                $frame = $im->getImage();
                $frame->setImageFormat('jpeg');
                $frame->setImageCompressionQuality(92);
                $jpgs[] = $frame->getImageBlob();
            }
            $im->clear();
            $im->destroy();

            if (count($jpgs) < 2) {
                throw new RuntimeException('Could not rasterize both pages.');
            }

            $zip = new ZipArchive();
            $tmp = tempnam(sys_get_temp_dir(), 'idzip');
            if ($tmp === false) {
                throw new RuntimeException('Could not create temporary zip file.');
            }
            // Ensure .zip extension
            $zipPath = $tmp . '.zip';
            @rename($tmp, $zipPath);

            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Could not create zip.');
            }

            $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $studentId) ?: 'student';
            $zip->addFromString($safe . '_front.jpg', $jpgs[0]);
            $zip->addFromString($safe . '_back.jpg', $jpgs[1]);
            $zip->close();

            $zipBytes = (string) file_get_contents($zipPath);
            @unlink($zipPath);

            $fn = 'student_id_' . $safe . '_jpg.zip';
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $fn . '"');
            header('Content-Length: ' . (string) strlen($zipBytes));
            header('Cache-Control: private, max-age=0');
            header('Pragma: public');
            echo $zipBytes;
            exit;
        } catch (Throwable $ex) {
            $_SESSION['error'] = 'JPEG export failed: ' . $ex->getMessage();
            $this->redirect('students/id-card?student_id=' . rawurlencode($studentId));
            return;
        }
    }

    /**
     * Read style options from query string, with safe bounds.
     *
     * @return array{name:int,label:int,value:int,qr:int,pad:int,gap:int,stack:int,bar:int,photo_w:int,photo_h:int}
     */
    private function idCardReadStyleOptionsFromRequest(): array
    {
        $name = (int) $this->get('name_fs', 20);
        $label = (int) $this->get('label_fs', 10);
        $value = (int) $this->get('value_fs', 15);
        $qr = (int) $this->get('qr_px', 176);

        // spacing controls (px on preview; converted in PDF template)
        $pad = (int) $this->get('pad_px', 16);     // card padding (x & y)
        $gap = (int) $this->get('gap_px', 12);     // photo-to-text gap
        $stack = (int) $this->get('stack_px', 3);  // spacing between rows
        $bar = (int) $this->get('bar_px', 14);     // bottom bar offset
        $photoW = (int) $this->get('photo_w_px', 124); // photo width
        $photoH = (int) $this->get('photo_h_px', 124); // photo height

        $name = max(14, min(26, $name));
        $label = max(8, min(14, $label));
        $value = max(10, min(18, $value));
        $qr = max(140, min(220, $qr));

        $pad = max(12, min(20, $pad));
        $gap = max(8, min(16, $gap));
        $stack = max(1, min(6, $stack));
        $bar = max(10, min(18, $bar));
        $photoW = max(90, min(150, $photoW));
        $photoH = max(90, min(150, $photoH));

        return [
            'name' => $name,
            'label' => $label,
            'value' => $value,
            'qr' => $qr,
            'pad' => $pad,
            'gap' => $gap,
            'stack' => $stack,
            'bar' => $bar,
            'photo_w' => $photoW,
            'photo_h' => $photoH,
        ];
    }
    
    public function resetPassword() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Student ID is required.';
            $this->redirect('students');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('students');
            return;
        }

        if (!$this->canUpdateStudentByStatus($student)) {
            $this->denyNonActiveStudentAccess();
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newPassword = $this->post('new_password', '');
            $confirmPassword = $this->post('confirm_password', '');
            
            if (empty($newPassword) || empty($confirmPassword)) {
                $_SESSION['error'] = 'Both password fields are required.';
                $this->redirect('students/reset-password?id=' . urlencode($id));
                return;
            }
            
            if ($newPassword !== $confirmPassword) {
                $_SESSION['error'] = 'Passwords do not match.';
                $this->redirect('students/reset-password?id=' . urlencode($id));
                return;
            }
            
            if (strlen($newPassword) < 6) {
                $_SESSION['error'] = 'Password must be at least 6 characters long.';
                $this->redirect('students/reset-password?id=' . urlencode($id));
                return;
            }
            
            // Update password in user table
            $db = Database::getInstance();
            $hashedPassword = hash('sha256', $newPassword);
            
            // Username may be the registration number or the NIC.
            $stmt = $db->prepare("SELECT u.user_id
                FROM `user` u
                INNER JOIN `student` s ON u.user_table = 'student'
                    AND (u.user_name = s.student_id OR u.user_name = s.student_nic)
                WHERE s.student_id = ?
                LIMIT 1");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if ($user) {
                $updateStmt = $db->prepare("UPDATE `user` SET user_password_hash = ? WHERE user_id = ?");
                $updateStmt->bind_param("si", $hashedPassword, $user['user_id']);
                $updateStmt->execute();
                require_once BASE_PATH . '/helpers/SisLdap.php';
                $ldap = SisLdap::syncPasswordForUserId((int) $user['user_id'], $newPassword);
                $_SESSION['message'] = $ldap['ok']
                    ? 'Password saved for SIS and LDAP (eduroam).'
                    : 'Password saved for SIS. LDAP was not updated: ' . $ldap['message'];
                $this->redirect('students/view?id=' . urlencode($id));
            } else {
                $_SESSION['error'] = 'User account not found for this student.';
                $this->redirect('students/view?id=' . urlencode($id));
            }
        } else {
            $data = [
                'title' => 'Reset Password',
                'page' => 'students',
                'student' => $student,
                'error' => $_SESSION['error'] ?? null
            ];
            unset($_SESSION['error']);
            return $this->view('students/reset-password', $data);
        }
    }
    
    /**
     * Get last registration number for a course, academic year, and course mode (AJAX endpoint)
     */
    public function getLastRegNumber() {
        // Set JSON header
        header('Content-Type: application/json');
        
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }
        
        $courseId = $this->get('course_id', '');
        $academicYear = $this->get('academic_year', '');
        $courseMode = $this->get('course_mode', 'Full Time');
        
        if (empty($courseId) || empty($academicYear)) {
            echo json_encode(['success' => false, 'error' => 'Course ID and Academic Year are required']);
            return;
        }
        
        try {
            $studentModel = $this->model('StudentModel');
            // Get next available registration number that doesn't exist yet
            $nextAvailableId = $studentModel->getNextAvailableRegistrationNumber($courseId, $academicYear, $courseMode);
            
            if ($nextAvailableId) {
                echo json_encode([
                    'success' => true,
                    'lastRegNumber' => $nextAvailableId // Actually returns next available ID
                ]);
            } else {
                // Try to generate a new ID using generateNextRegistrationNumber as fallback
                $generatedId = $studentModel->generateNextRegistrationNumber($courseId, $academicYear, $courseMode);
                if ($generatedId) {
                    echo json_encode([
                        'success' => true,
                        'lastRegNumber' => $generatedId
                    ]);
                } else {
                    // If still no ID found, return error
                    echo json_encode([
                        'success' => false,
                        'error' => 'Unable to generate student ID. Please enter student ID manually.'
                    ]);
                }
            }
        } catch (Exception $e) {
            error_log("Error in getLastRegNumber: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => 'Error fetching next available student ID: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Download sample Excel/CSV file for student import
     */
    public function downloadSampleExcel() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict HOD users
        if ($this->isHOD()) {
            $_SESSION['error'] = 'Access denied. Head of Department cannot create students.';
            $this->redirect('students');
            return;
        }
        
        // Set headers for CSV download (Excel compatible)
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="student_import_sample.csv"');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        // Add BOM for UTF-8 Excel compatibility
        echo "\xEF\xBB\xBF";
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Write headers
        fputcsv($output, ['student_id', 'fullname', 'NIC'], ',');
        
        // Write sample data rows
        fputcsv($output, ['2025/MET/5PT001', 'John Doe Perera', '199012345678'], ',');
        fputcsv($output, ['2025/MET/5PT002', 'Jane Smith Fernando', '199512345679'], ',');
        fputcsv($output, ['2025/MET/5PT003', 'Kamal Silva', '200012345680'], ',');
        fputcsv($output, ['2025/MET/5PT004', 'Samantha Kumari', '200112345681'], ',');
        fputcsv($output, ['2025/MET/5PT005', 'Amal Wijesinghe', '199812345682'], ',');
        
        fclose($output);
        exit;
    }
    
    /**
     * Import students from Excel/CSV file
     */
    public function importExcel() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }
        
        // Restrict HOD users
        if ($this->isHOD()) {
            $_SESSION['error'] = 'Access denied. Head of Department cannot create students.';
            $this->redirect('students');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Invalid request method.';
            $this->redirect('students/create');
            return;
        }
        
        // Get form data
        $departmentId = trim($this->post('department_id', ''));
        $courseId = trim($this->post('course_id', ''));
        $academicYear = trim($this->post('academic_year', ''));
        $courseMode = trim($this->post('course_mode', 'Full Time'));
        $enrollStatus = trim($this->post('student_enroll_status', 'Following'));
        
        // Validation
        if (empty($departmentId) || empty($courseId) || empty($academicYear)) {
            $_SESSION['error'] = 'Department, Course, and Academic Year are required.';
            $this->redirect('students/create');
            return;
        }
        
        // Check file upload
        if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Please select a valid Excel/CSV file to upload.';
            $this->redirect('students/create');
            return;
        }
        
        $file = $_FILES['excel_file'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = $file['type'];
        
        // Validate file type
        $allowedExtensions = ['csv', 'xlsx', 'xls'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            $_SESSION['error'] = 'Invalid file type. Please upload a CSV, XLSX, or XLS file.';
            $this->redirect('students/create');
            return;
        }
        
        // Validate file size (max 5MB)
        if ($fileSize > 5 * 1024 * 1024) {
            $_SESSION['error'] = 'File size exceeds 5MB limit.';
            $this->redirect('students/create');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $courseModel = $this->model('CourseModel');
        
        // Get course details for registration number generation
        $course = $courseModel->getById($courseId);
        if (!$course) {
            $_SESSION['error'] = 'Selected course not found.';
            $this->redirect('students/create');
            return;
        }
        
        // Parse file
        $students = [];
        $errors = [];
        $lineNumber = 0;
        
        try {
            if ($fileExtension === 'csv') {
                // Handle CSV file
                $handle = fopen($fileTmpName, 'r');
                if ($handle === false) {
                    throw new Exception('Could not open uploaded file.');
                }
                
                // Check for BOM first
                $first3Bytes = fread($handle, 3);
                $hasBOM = ($first3Bytes === "\xEF\xBB\xBF");
                
                if (!$hasBOM) {
                    // Not BOM, rewind to beginning
                    rewind($handle);
                }
                // If it was BOM, file pointer is already at position 3 (past BOM)
                
                // Read a line to detect delimiter
                $currentPos = ftell($handle);
                $firstLine = fgets($handle);
                if ($firstLine === false) {
                    fclose($handle);
                    throw new Exception('File is empty or could not be read. Please check the file format.');
                }
                
                // Detect delimiter (comma, semicolon, or tab)
                $delimiter = ',';
                $commaCount = substr_count($firstLine, ',');
                $semicolonCount = substr_count($firstLine, ';');
                $tabCount = substr_count($firstLine, "\t");
                
                if ($semicolonCount > $commaCount && $semicolonCount > $tabCount) {
                    $delimiter = ';';
                } elseif ($tabCount > $commaCount && $tabCount > $semicolonCount) {
                    $delimiter = "\t";
                } else {
                    $delimiter = ','; // Default to comma
                }
                
                // Rewind to start (or after BOM) and read header with fgetcsv
                fseek($handle, $currentPos);
                $header = fgetcsv($handle, 0, $delimiter); // 0 = no length limit
                $lineNumber++;
                
                if (!$header || empty($header) || count($header) < 3) {
                    fclose($handle);
                    $headerInfo = empty($header) ? 'none' : (count($header) . ' columns: ' . implode(', ', array_slice($header, 0, 5)));
                    throw new Exception('File header is invalid. Found: ' . $headerInfo . '. Expected: student_id, fullname, NIC (3 columns minimum)');
                }
                
                // Normalize header (trim whitespace, case-insensitive, remove BOM)
                $header = array_map(function($col) {
                    // Remove BOM if present
                    $col = str_replace("\xEF\xBB\xBF", '', $col);
                    // Remove any leading/trailing whitespace and newlines
                    $col = trim($col);
                    $col = str_replace(["\r", "\n"], '', $col);
                    return $col;
                }, $header);
                
                // Debug: Log found headers for troubleshooting
                $foundHeaders = implode(', ', $header);
                
                $headerMap = [];
                foreach ($header as $index => $col) {
                    $colNormalized = strtolower(trim($col));
                    // Remove any special characters/spaces for matching (keep only alphanumeric)
                    $colNormalizedClean = preg_replace('/[^a-z0-9]/', '', $colNormalized);
                    
                    // Match student_id column (flexible matching)
                    if (!isset($headerMap['student_id']) && (
                        stripos($colNormalized, 'student_id') !== false ||
                        stripos($colNormalized, 'student id') !== false ||
                        stripos($colNormalized, 'registration') !== false ||
                        $colNormalizedClean === 'studentid' ||
                        ($colNormalizedClean === 'id' && $index === 0) // If first column is just "id"
                    )) {
                        $headerMap['student_id'] = $index;
                    }
                    
                    // Match fullname column (flexible matching)
                    if (!isset($headerMap['fullname']) && (
                        stripos($colNormalized, 'fullname') !== false ||
                        stripos($colNormalized, 'full name') !== false ||
                        stripos($colNormalized, 'full_name') !== false ||
                        (stripos($colNormalized, 'name') !== false && stripos($colNormalized, 'student') === false && stripos($colNormalized, 'initial') === false) ||
                        $colNormalizedClean === 'fullname' ||
                        $colNormalizedClean === 'name'
                    )) {
                        $headerMap['fullname'] = $index;
                    }
                    
                    // Match NIC column (flexible matching)
                    if (!isset($headerMap['nic']) && (
                        stripos($colNormalized, 'nic') !== false ||
                        stripos($colNormalized, 'national id') !== false ||
                        stripos($colNormalized, 'national_id') !== false ||
                        stripos($colNormalized, 'national') !== false ||
                        $colNormalizedClean === 'nic' ||
                        $colNormalizedClean === 'nationalid' ||
                        $colNormalizedClean === 'nid'
                    )) {
                        $headerMap['nic'] = $index;
                    }
                }
                
                // Validate required columns
                $missingColumns = [];
                if (!isset($headerMap['student_id'])) {
                    $missingColumns[] = 'student_id (or Student ID, Registration Number)';
                }
                if (!isset($headerMap['fullname'])) {
                    $missingColumns[] = 'fullname (or Full Name, Name)';
                }
                if (!isset($headerMap['nic'])) {
                    $missingColumns[] = 'NIC (or National ID)';
                }
                
                if (!empty($missingColumns)) {
                    fclose($handle);
                    $errorMsg = 'Invalid file format. Missing required columns: ' . implode(', ', $missingColumns);
                    $errorMsg .= '<br><br><strong>Found headers in your file:</strong><br>' . htmlspecialchars($foundHeaders);
                    $errorMsg .= '<br><br><strong>Expected headers:</strong><br>student_id, fullname, NIC';
                    $_SESSION['error'] = $errorMsg;
                    $this->redirect('students/create');
                    return;
                }
                
                // Read data rows using detected delimiter
                $rowCount = 0;
                $maxColumnIndex = max($headerMap['student_id'], $headerMap['fullname'], $headerMap['nic']);
                
                while (($row = fgetcsv($handle, 0, $delimiter)) !== false) { // Use detected delimiter
                    $lineNumber++;
                    $rowCount++;
                    
                    // Skip if row is null or false (EOF)
                    if ($row === false || $row === null) {
                        break;
                    }
                    
                    // Remove BOM from first cell if present
                    if (!empty($row[0])) {
                        $row[0] = str_replace("\xEF\xBB\xBF", '', $row[0]);
                    }
                    
                    // Trim all values
                    $row = array_map(function($cell) {
                        return trim($cell);
                    }, $row);
                    
                    // Skip completely empty rows (all cells are empty)
                    $hasData = false;
                    foreach ($row as $cell) {
                        if (!empty($cell)) {
                            $hasData = true;
                            break;
                        }
                    }
                    if (!$hasData) {
                        continue;
                    }
                    
                    // Ensure row has enough columns
                    $rowColumnCount = count($row);
                    if ($rowColumnCount <= $maxColumnIndex) {
                        $errors[] = "Line $lineNumber: Row has insufficient columns. Expected at least " . ($maxColumnIndex + 1) . " columns but got " . $rowColumnCount . " (Row: " . implode(', ', array_slice($row, 0, 5)) . ")";
                        continue;
                    }
                    
                    // Get values from row using header map
                    $studentIdCol = $headerMap['student_id'];
                    $fullnameCol = $headerMap['fullname'];
                    $nicCol = $headerMap['nic'];
                    
                    $studentId = isset($row[$studentIdCol]) ? trim($row[$studentIdCol]) : '';
                    $fullname = isset($row[$fullnameCol]) ? trim($row[$fullnameCol]) : '';
                    $nic = isset($row[$nicCol]) ? trim($row[$nicCol]) : '';
                    
                    // Skip if all required fields are empty (empty row)
                    if (empty($studentId) && empty($fullname) && empty($nic)) {
                        $errors[] = "Line $lineNumber: All required fields are empty (Row: " . implode(', ', array_slice($row, 0, 3)) . ")";
                        continue;
                    }
                    
                    // Validate required fields
                    if (empty($studentId)) {
                        $errors[] = "Line $lineNumber: Student ID is required. Column index $studentIdCol was empty or missing";
                        continue;
                    }
                    
                    if (empty($fullname)) {
                        $errors[] = "Line $lineNumber: Fullname is required. Column index $fullnameCol was empty or missing";
                        continue;
                    }
                    
                    if (empty($nic)) {
                        $errors[] = "Line $lineNumber: NIC is required. Column index $nicCol was empty or missing";
                        continue;
                    }
                    
                    // Check if student_id already exists
                    if ($studentModel->exists($studentId)) {
                        $errors[] = "Line $lineNumber: Student ID '$studentId' already exists in the database";
                        continue;
                    }
                    
                    // Generate email if not provided (use student_id + domain)
                    $email = strtolower(str_replace(['/', ' ', '_'], ['', '', ''], $studentId)) . '@slgti.com';
                    
                    $students[] = [
                        'student_id' => $studentId,
                        'student_fullname' => $fullname,
                        'student_nic' => $nic,
                        'student_email' => $email
                    ];
                }
                
                fclose($handle);
                
                // Debug info if no students found
                if (empty($students)) {
                    if ($rowCount == 0) {
                        throw new Exception('No data rows found in CSV file. The file appears to only contain headers. Please ensure your file has data rows after the header row.');
                    } else {
                        // We read some rows but they were all invalid
                        $debugInfo = "Found $rowCount row(s) but none were valid. ";
                        if (!empty($errors)) {
                            $debugInfo .= "Errors: " . implode('; ', array_slice($errors, 0, 5));
                        }
                        throw new Exception($debugInfo);
                    }
                }
            } else {
                // Handle XLSX/XLS files
                // For XLSX/XLS, we'll try to read as CSV first (if saved as CSV)
                // Otherwise, instruct user to save as CSV
                // Note: Full Excel support requires PhpSpreadsheet library
                
                // Try to read as CSV (some Excel files can be read this way if they're simple)
                $handle = @fopen($fileTmpName, 'r');
                if ($handle === false) {
                    $_SESSION['error'] = 'Could not read file. Please save your Excel file as CSV format (File > Save As > CSV) and try again.';
                    $this->redirect('students/create');
                    return;
                }
                
                // For XLSX/XLS, show helpful error
                $_SESSION['error'] = 'Excel files (.xlsx/.xls) are not directly supported. Please save your Excel file as CSV format:<br>' .
                    '1. Open your Excel file<br>' .
                    '2. Go to File > Save As<br>' .
                    '3. Choose "CSV (Comma delimited) (*.csv)" format<br>' .
                    '4. Save and upload the CSV file';
                $this->redirect('students/create');
                return;
            }
            
            if (empty($students)) {
                $errorMsg = 'No valid student records found in the file.';
                if (!empty($errors)) {
                    $errorMsg .= '<br><br><strong>Parsing Errors:</strong><br>' . implode('<br>', array_slice($errors, 0, 20));
                    if (count($errors) > 20) {
                        $errorMsg .= '<br><em>(and ' . (count($errors) - 20) . ' more errors)</em>';
                    }
                } else {
                    $errorMsg .= '<br>Please check that:<br>';
                    $errorMsg .= '1. Your CSV file has headers: student_id, fullname, NIC<br>';
                    $errorMsg .= '2. Your CSV file has data rows after the header row<br>';
                    $errorMsg .= '3. The data rows are not empty<br>';
                    $errorMsg .= '4. The file format is correct (comma-separated values)';
                }
                $_SESSION['error'] = $errorMsg;
                $this->redirect('students/create');
                return;
            }
            
            // Import students
            $successCount = 0;
            $failCount = 0;
            $importErrors = [];
            
            // Get database connection once
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            foreach ($students as $index => $studentData) {
                try {
                    // Validate student_id length (max 20 characters)
                    if (strlen($studentData['student_id']) > 20) {
                        throw new Exception('Student ID exceeds maximum length of 20 characters');
                    }
                    
                    // Validate email format and ensure it's unique
                    $generatedEmail = $studentData['student_email'];
                    // Check if email already exists
                    $emailCheck = $conn->prepare("SELECT `student_id` FROM `student` WHERE `student_email` = ?");
                    $emailCheck->bind_param("s", $generatedEmail);
                    $emailCheck->execute();
                    $emailResult = $emailCheck->get_result();
                    if ($emailResult->num_rows > 0) {
                        // Email exists, generate a unique one
                        $counter = 1;
                        do {
                            $generatedEmail = strtolower(str_replace(['/', ' ', '_'], ['', '', ''], $studentData['student_id'])) . $counter . '@slgti.com';
                            $emailCheck->close();
                            $emailCheck = $conn->prepare("SELECT `student_id` FROM `student` WHERE `student_email` = ?");
                            $emailCheck->bind_param("s", $generatedEmail);
                            $emailCheck->execute();
                            $emailResult = $emailCheck->get_result();
                            $counter++;
                        } while ($emailResult->num_rows > 0 && $counter < 100);
                    }
                    $emailCheck->close();
                    
                    // Create student record with all required fields
                    // Extract initials from fullname if needed
                    $fullname = $studentData['student_fullname'];
                    $initials = '';
                    if (!empty($fullname)) {
                        $nameParts = explode(' ', trim($fullname));
                        if (count($nameParts) > 0) {
                            $initials = strtoupper(substr($nameParts[0], 0, 1));
                            if (count($nameParts) > 1) {
                                $initials .= '.' . strtoupper(substr($nameParts[count($nameParts) - 1], 0, 1));
                            }
                        }
                    }
                    
                    $studentRecord = [
                        'student_id' => substr($studentData['student_id'], 0, 20), // Ensure max length
                        'student_title' => '', // Required field - empty string
                        'student_fullname' => $fullname,
                        'student_ininame' => $initials ?: substr($fullname, 0, 255), // Required field - use initials or fullname (max 255)
                        'student_gender' => '', // Optional
                        'student_civil' => 'Single', // Required field - default value
                        'student_email' => substr($generatedEmail, 0, 254), // Required field - max 254 chars
                        'student_nic' => substr($studentData['student_nic'], 0, 12), // Required field - max 12 chars
                        'student_dob' => '', // Optional
                        'student_phone' => 0, // Required field (int) - default 0
                        'student_address' => '', // Required field - empty string
                        'student_zip' => 0, // Required field (int) - default 0
                        'student_district' => '', // Required field - empty string
                        'student_divisions' => '', // Required field - empty string
                        'student_provice' => '', // Required field - empty string
                        'student_blood' => '', // Required field - empty string
                        'student_em_name' => '', // Required field - empty string
                        'student_em_address' => '', // Required field - empty string
                        'student_em_phone' => 0, // Required field (int) - default 0
                        'student_em_relation' => '', // Required field - empty string
                        'student_status' => 'Active', // Required field
                        'allowance_eligible' => 0 // Required field - default 0
                    ];
                    
                    $columns = implode('`, `', array_keys($studentRecord));
                    $placeholders = implode(', ', array_fill(0, count($studentRecord), '?'));
                    
                    $sql = "INSERT INTO `student` (`$columns`) VALUES ($placeholders)";
                    $stmt = $conn->prepare($sql);
                    
                    if (!$stmt) {
                        throw new Exception('Failed to prepare statement: ' . $conn->error);
                    }
                    
                    // Build types string and values - handle integers correctly
                    $types = '';
                    $params = [];
                    foreach ($studentRecord as $key => $value) {
                        if (in_array($key, ['student_phone', 'student_zip', 'student_em_phone', 'allowance_eligible'])) {
                            $types .= 'i'; // Integer
                            $params[] = (int)$value;
                        } else {
                            $types .= 's'; // String
                            $params[] = (string)$value;
                        }
                    }
                    
                    // Bind parameters with proper references (bind_param requires references)
                    $refs = [];
                    $refs[] = &$types; // First parameter is the type string
                    foreach ($params as $key => $value) {
                        $refs[] = &$params[$key]; // Each subsequent parameter needs to be a reference
                    }
                    
                    call_user_func_array([$stmt, 'bind_param'], $refs);
                    
                    $studentCreated = $stmt->execute();
                    
                    if (!$studentCreated) {
                        $errorMsg = $stmt->error ?: $conn->error;
                        throw new Exception('Database error: ' . $errorMsg);
                    }
                    
                    $stmt->close();
                    
                    if ($studentCreated) {
                        // Create enrollment
                        // Convert course_mode to match enum: 'Full Time' -> 'Full', 'Part Time' -> 'Part'
                        $enrollmentCourseMode = ($courseMode === 'Full Time') ? 'Full' : (($courseMode === 'Part Time') ? 'Part' : $courseMode);
                        
                        $enrollmentData = [
                            'student_id' => $studentData['student_id'],
                            'course_id' => $courseId,
                            'academic_year' => $academicYear,
                            'course_mode' => $enrollmentCourseMode,
                            'student_enroll_status' => $enrollStatus,
                            'student_enroll_date' => date('Y-m-d'),
                            'student_enroll_exit_date' => date('Y-m-d', strtotime('+1 year'))
                        ];
                        
                        $enrollmentCreated = $enrollmentModel->createEnrollment($enrollmentData);
                        
                        if ($enrollmentCreated) {
                            $successCount++;
                        } else {
                            $failCount++;
                            // Get enrollment error if available
                            $enrollError = '';
                            if ($conn && $conn->error) {
                                $enrollError = " (DB: " . $conn->error . ")";
                            }
                            $importErrors[] = "Student '{$studentData['student_fullname']}' (ID: {$studentData['student_id']}) created but enrollment failed" . $enrollError;
                        }
                    } else {
                        $failCount++;
                        $importErrors[] = "Failed to create student '{$studentData['student_fullname']}'";
                    }
                } catch (Exception $e) {
                    $failCount++;
                    $errorMessage = $e->getMessage();
                    // Include more detailed error info if available
                    if ($conn && $conn->error) {
                        $errorMessage .= " (DB Error: " . $conn->error . ")";
                    }
                    $importErrors[] = "Error importing '{$studentData['student_fullname']}' (ID: {$studentData['student_id']}): " . $errorMessage;
                }
            }
            
            // Prepare result message
            $message = "Import completed. Successfully imported: $successCount student(s)";
            if ($failCount > 0) {
                $message .= ", Failed: $failCount student(s)";
            }
            if (!empty($errors)) {
                $message .= "<br>Errors: " . implode('; ', array_slice($errors, 0, 10));
                if (count($errors) > 10) {
                    $message .= ' (and ' . (count($errors) - 10) . ' more)';
                }
            }
            if (!empty($importErrors)) {
                $message .= "<br>Import Errors: " . implode('; ', array_slice($importErrors, 0, 10));
                if (count($importErrors) > 10) {
                    $message .= ' (and ' . (count($importErrors) - 10) . ' more)';
                }
            }
            
            if ($successCount > 0) {
                $_SESSION['message'] = $message;
            } else {
                $_SESSION['error'] = $message;
            }
            
            $this->redirect('students');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error processing file: ' . $e->getMessage();
            $this->redirect('students/create');
        }
    }
    
    /**
     * Import student profile images from directory
     * Shows existing images and allows selection
     */
    public function importImages() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }
        
        // Check if user is ADM or Admin
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $isAdminUser = $userModel->isAdmin($_SESSION['user_id']);
        $role = $userModel->getUserRole($_SESSION['user_id']);
        $isADM = ($role === 'ADM');
        
        // Allow ADM and Admin users only (restrict HOD and others)
        if (!$isAdminUser && !$isADM) {
            if ($this->isHOD()) {
                $_SESSION['error'] = 'Access denied. Head of Department cannot import images.';
            } else {
                $_SESSION['error'] = 'Access denied. Only Administrators (ADM) and Admin users can import images.';
            }
            $this->redirect('students');
            return;
        }
        
        // Handle POST request - process selected images
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processSelectedImages();
            return;
        }
        
        // GET request - show image selection interface
        $studentModel = $this->model('StudentModel');
        $studentModel->ensureProfileImageDirectory();

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $existingImages = [];
        $seenFiles = [];
        $scannedDirs = [];

        foreach (StudentModel::profileImageDirectories() as $imagePathPrefix) {
            $targetDir = BASE_PATH . '/assets/' . $imagePathPrefix;
            if (!is_dir($targetDir)) {
                continue;
            }
            $scannedDirs[] = $imagePathPrefix;
            $files = scandir($targetDir) ?: [];

            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $filePath = $targetDir . '/' . $file;
                $dedupeKey = strtolower($imagePathPrefix . '/' . $file);
                if (!is_file($filePath) || isset($seenFiles[$dedupeKey])) {
                    continue;
                }
                $seenFiles[$dedupeKey] = true;

                $fileExtension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($fileExtension, $allowedExtensions, true)) {
                    continue;
                }

                $filenameWithoutExt = pathinfo($file, PATHINFO_FILENAME);
                $studentId = null;
                $studentName = null;
                $matchStatus = 'not_found';

                $potentialStudentIds = [
                    $filenameWithoutExt,
                    str_replace('_', '/', $filenameWithoutExt),
                    str_replace(['_', ' '], '', $filenameWithoutExt),
                ];

                foreach ($potentialStudentIds as $potentialId) {
                    $cleanId = trim($potentialId);
                    if ($studentModel->exists($cleanId)) {
                        $student = $studentModel->find($cleanId);
                        $studentId = $cleanId;
                        $studentName = $student['student_fullname'] ?? null;
                        $matchStatus = 'matched';
                        break;
                    }
                }

                if (!$studentId) {
                    $parts = explode('_', $filenameWithoutExt);
                    foreach ($parts as $part) {
                        if ($studentModel->exists(trim($part))) {
                            $student = $studentModel->find(trim($part));
                            $studentId = trim($part);
                            $studentName = $student['student_fullname'] ?? null;
                            $matchStatus = 'matched';
                            break;
                        }
                    }
                }

                $isImported = false;
                if ($studentId) {
                    $student = $studentModel->find($studentId);
                    if ($studentModel->resolveProfileImageRelativePath($student) !== null) {
                        $isImported = true;
                        $matchStatus = 'already_imported';
                    }
                }

                $existingImages[] = [
                    'filename' => $file,
                    'path' => $filePath,
                    'relative_path' => $imagePathPrefix . '/' . $file,
                    'url' => APP_URL . '/assets/' . $imagePathPrefix . '/' . rawurlencode($file),
                    'size' => filesize($filePath),
                    'student_id' => $studentId,
                    'student_name' => $studentName,
                    'match_status' => $matchStatus,
                    'is_imported' => $isImported
                ];
            }
        }

        $data = [
            'title' => 'Import Existing Student Images',
            'page' => 'admin-import-images',
            'targetDir' => !empty($scannedDirs) ? (BASE_PATH . '/assets/' . $scannedDirs[0]) : $studentModel->ensureProfileImageDirectory(),
            'imagePathPrefix' => $scannedDirs[0] ?? 'img/Studnet_profile',
            'scannedDirs' => $scannedDirs,
            'existingImages' => $existingImages,
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null
        ];
        
        unset($_SESSION['error'], $_SESSION['message']);
        return $this->view('students/import-images', $data);
    }
    
    /**
     * Process selected images for import
     */
    private function processSelectedImages() {
        $selectedFiles = $this->post('selected_files', []);
        
        if (empty($selectedFiles) || !is_array($selectedFiles)) {
            $_SESSION['error'] = 'Please select at least one image to import.';
            $this->redirect('students/import-images');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $studentModel->ensureProfileImageDirectory();

        $processed = 0;
        $skipped = 0;
        $errors = [];

        foreach ($selectedFiles as $filename) {
            // Accept either bare filename or relative path under assets (img/.../file.jpg)
            $raw = str_replace('\\', '/', (string) $filename);
            $raw = ltrim($raw, '/');
            if (strpos($raw, 'assets/') === 0) {
                $raw = substr($raw, 7);
            }

            $imagePath = null;
            $filePath = null;
            if (strpos($raw, '/') !== false) {
                $candidate = $raw;
                $full = BASE_PATH . '/assets/' . $candidate;
                if (is_file($full)) {
                    $imagePath = $candidate;
                    $filePath = $full;
                }
            }

            $baseName = basename($raw);
            if ($imagePath === null) {
                foreach (StudentModel::profileImageDirectories() as $prefix) {
                    $full = BASE_PATH . '/assets/' . $prefix . '/' . $baseName;
                    if (is_file($full)) {
                        $imagePath = $prefix . '/' . $baseName;
                        $filePath = $full;
                        break;
                    }
                }
            }

            if ($imagePath === null || $filePath === null) {
                $errors[] = "File not found: $baseName";
                $skipped++;
                continue;
            }

            $filenameWithoutExt = pathinfo($baseName, PATHINFO_FILENAME);
            $studentId = null;

            $potentialStudentIds = [
                $filenameWithoutExt,
                str_replace('_', '/', $filenameWithoutExt),
                str_replace(['_', ' '], '', $filenameWithoutExt),
            ];

            foreach ($potentialStudentIds as $potentialId) {
                $cleanId = trim($potentialId);
                if ($studentModel->exists($cleanId)) {
                    $studentId = $cleanId;
                    break;
                }
            }

            if (!$studentId) {
                $parts = explode('_', $filenameWithoutExt);
                foreach ($parts as $part) {
                    if ($studentModel->exists(trim($part))) {
                        $studentId = trim($part);
                        break;
                    }
                }
            }

            if (!$studentId) {
                $errors[] = "Could not match student ID for: $baseName";
                $skipped++;
                continue;
            }

            $updateResult = $studentModel->updateStudentImage($studentId, $imagePath);
            
            if ($updateResult) {
                $processed++;
            } else {
                $errors[] = "Failed to update student record for: $studentId (file: $filename)";
                $skipped++;
            }
        }
        
        // Prepare result message
        $message = "Image import completed. Successfully processed: $processed image(s)";
        if ($skipped > 0) {
            $message .= ", Skipped: $skipped file(s)";
        }
        if (!empty($errors)) {
            $message .= "<br><br><strong>Details:</strong><br>" . implode('<br>', array_slice($errors, 0, 20));
            if (count($errors) > 20) {
                $message .= '<br><em>(and ' . (count($errors) - 20) . ' more errors)</em>';
            }
        }
        
        if ($processed > 0) {
            $_SESSION['message'] = $message;
        } else {
            $_SESSION['error'] = $message;
        }
        
        $this->redirect('students/import-images');
    }
    
    /**
     * Show image upload interface
     */
    public function uploadImages() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Restrict student users - they should use the student portal
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }
        
        // Check if user is ADM or Admin
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $isAdminUser = $userModel->isAdmin($_SESSION['user_id']);
        $role = $userModel->getUserRole($_SESSION['user_id']);
        $isADM = ($role === 'ADM');
        
        // Allow ADM and Admin users only
        if (!$isAdminUser && !$isADM) {
            $_SESSION['error'] = 'Access denied. Only Administrators (ADM) and Admin users can upload images.';
            $this->redirect('students');
            return;
        }
        
        // Handle POST request for file upload
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processImageUploads();
            return;
        }
        
        // GET request - show upload form
        $studentModel = $this->model('StudentModel');
        
        $targetDir = $studentModel->ensureProfileImageDirectory();
        $imagePathPrefix = 'img/Studnet_profile';
        $dirExists = is_dir($targetDir);
        foreach (StudentModel::profileImageDirectories() as $prefix) {
            $candidate = BASE_PATH . '/assets/' . $prefix;
            if (is_dir($candidate)) {
                $targetDir = $candidate;
                $imagePathPrefix = $prefix;
                $dirExists = true;
                if ($prefix === 'img/Studnet_profile') {
                    break;
                }
            }
        }
        
        // Get PHP upload settings for display
        $phpSettings = [
            'max_file_uploads' => ini_get('max_file_uploads'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_execution_time' => ini_get('max_execution_time'),
            'memory_limit' => ini_get('memory_limit')
        ];
        
        $data = [
            'title' => 'Upload Student Profile Images',
            'page' => 'admin-import-images',
            'targetDir' => $targetDir,
            'imagePathPrefix' => $imagePathPrefix,
            'dirExists' => $dirExists,
            'phpSettings' => $phpSettings,
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null
        ];
        
        unset($_SESSION['error'], $_SESSION['message']);
        return $this->view('students/upload-images', $data);
    }
    
    /**
     * Process uploaded images
     */
    private function processImageUploads() {
        // Increase PHP limits for large uploads (300+ images)
        ini_set('max_file_uploads', '500');
        ini_set('post_max_size', '512M');
        ini_set('upload_max_filesize', '10M');
        ini_set('max_execution_time', '600'); // 10 minutes
        ini_set('memory_limit', '512M');
        
        // Check if files were uploaded
        if (!isset($_FILES['images'])) {
            $_SESSION['error'] = 'No files were uploaded. Please check your PHP upload settings and try again.';
            $this->redirect('students/upload-images');
            return;
        }
        
        // Check for various upload error conditions
        $uploadedFiles = $_FILES['images'];
        
        // Handle case where files array might be structured differently
        if (!is_array($uploadedFiles['error'])) {
            // Single file upload (wrap in array)
            if ($uploadedFiles['error'] === UPLOAD_ERR_NO_FILE) {
                $_SESSION['error'] = 'Please select at least one image file to upload.';
                $this->redirect('students/upload-images');
                return;
            }
            // Convert to array format for consistency
            $uploadedFiles = [
                'name' => [$uploadedFiles['name']],
                'type' => [$uploadedFiles['type']],
                'tmp_name' => [$uploadedFiles['tmp_name']],
                'error' => [$uploadedFiles['error']],
                'size' => [$uploadedFiles['size']]
            ];
        } else {
            // Check if any files were selected
            $hasFiles = false;
            foreach ($uploadedFiles['error'] as $error) {
                if ($error !== UPLOAD_ERR_NO_FILE) {
                    $hasFiles = true;
                    break;
                }
            }
            
            if (!$hasFiles) {
                $_SESSION['error'] = 'Please select at least one image file to upload.';
                $this->redirect('students/upload-images');
                return;
            }
        }
        
        $studentModel = $this->model('StudentModel');
        
        // Standardized directory: assets/img/Student_profile
        $imageDirectory = BASE_PATH . '/assets/img/Student_profile';
        
        // Create directory if it doesn't exist
        if (!is_dir($imageDirectory)) {
            if (!mkdir($imageDirectory, 0755, true)) {
                $_SESSION['error'] = 'Could not create image directory. Please check folder permissions.';
                $this->redirect('students/upload-images');
                return;
            }
        }
        
        $targetDir = $imageDirectory;
        $imagePathPrefix = 'img/Studnet_profile';
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        $maxFileSize = 10 * 1024 * 1024; // 10MB (increased for larger images)
        
        $fileCount = count($uploadedFiles['name']);
        
        $processed = 0;
        $skipped = 0;
        $errors = [];
        
        // Process each uploaded file
        for ($i = 0; $i < $fileCount; $i++) {
            // Check for upload errors
            if ($uploadedFiles['error'][$i] !== UPLOAD_ERR_OK) {
                $errorCode = $uploadedFiles['error'][$i];
                $errors[] = "File " . ($i + 1) . ": Upload error (code: $errorCode)";
                $skipped++;
                continue;
            }
            
            $tmpName = $uploadedFiles['tmp_name'][$i];
            $originalName = $uploadedFiles['name'][$i];
            $fileSize = $uploadedFiles['size'][$i];
            $fileType = $uploadedFiles['type'][$i];
            
            // Validate file size
            if ($fileSize > $maxFileSize) {
                $errors[] = "$originalName: File size exceeds 5MB limit";
                $skipped++;
                continue;
            }
            
            // Validate file extension
            $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($fileExtension, $allowedExtensions)) {
                $errors[] = "$originalName: Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed";
                $skipped++;
                continue;
            }
            
            // Validate MIME type
            if (!in_array($fileType, $allowedMimeTypes)) {
                $errors[] = "$originalName: Invalid file type detected";
                $skipped++;
                continue;
            }
            
            // Validate it's actually an image
            $imageInfo = @getimagesize($tmpName);
            if ($imageInfo === false) {
                $errors[] = "$originalName: File is not a valid image";
                $skipped++;
                continue;
            }
            
            // Extract student ID from filename
            $filenameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
            $studentId = null;
            $studentFound = false;
            
            // Try to match student ID patterns
            $potentialStudentIds = [
                $filenameWithoutExt,
                str_replace('_', '/', $filenameWithoutExt),
                str_replace(['_', ' '], '', $filenameWithoutExt),
            ];
            
            foreach ($potentialStudentIds as $potentialId) {
                $cleanId = trim($potentialId);
                if ($studentModel->exists($cleanId)) {
                    $studentId = $cleanId;
                    $studentFound = true;
                    break;
                }
            }
            
            if (!$studentFound) {
                // Try partial matching
                $parts = explode('_', $filenameWithoutExt);
                foreach ($parts as $part) {
                    if ($studentModel->exists(trim($part))) {
                        $studentId = trim($part);
                        $studentFound = true;
                        break;
                    }
                }
            }
            
            if (!$studentFound) {
                $errors[] = "$originalName: Could not match to any student ID";
                $skipped++;
                continue;
            }
            
            // Generate safe filename (use student_id as filename to avoid conflicts)
            $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $studentId) . '.' . $fileExtension;
            $targetPath = $targetDir . '/' . $safeFilename;
            
            // If file exists, append timestamp
            if (file_exists($targetPath)) {
                $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $studentId) . '_' . time() . '.' . $fileExtension;
                $targetPath = $targetDir . '/' . $safeFilename;
            }
            
            // Move uploaded file
            if (!move_uploaded_file($tmpName, $targetPath)) {
                $errors[] = "$originalName: Failed to save file";
                $skipped++;
                continue;
            }
            
            // Update student record with image path
            $imagePath = $imagePathPrefix . '/' . $safeFilename;
            $updateResult = $studentModel->updateStudentImage($studentId, $imagePath);
            
            if ($updateResult) {
                $processed++;
            } else {
                $errors[] = "$originalName: File uploaded but failed to update student record for: $studentId";
                // Delete the uploaded file since database update failed
                @unlink($targetPath);
                $skipped++;
            }
        }
        
        // Prepare result message
        $message = "Image upload completed. Successfully processed: $processed image(s)";
        if ($skipped > 0) {
            $message .= ", Skipped: $skipped file(s)";
        }
        if (!empty($errors)) {
            $message .= "<br><br><strong>Details:</strong><br>" . implode('<br>', array_slice($errors, 0, 20));
            if (count($errors) > 20) {
                $message .= '<br><em>(and ' . (count($errors) - 20) . ' more errors)</em>';
            }
        }
        
        if ($processed > 0) {
            $_SESSION['message'] = $message;
        } else {
            $_SESSION['error'] = $message;
        }
        
        $this->redirect('students/upload-images');
    }
    
    /**
     * Bulk SMS audience filters, always limited to the current register
     * (Following + Internship) and to the user's own department when restricted.
     *
     * @param array<string,mixed> $src GET or POST data
     * @return array<string,mixed>
     */
    private function bulkSmsFilters(array $src): array {
        $userDepartmentId = $this->getUserDepartment();
        $restricted = $this->isDepartmentRestricted();
        $canViewInactive = $this->isAdmOrSao();
        $language = strtolower(trim((string) ($src['language'] ?? '')));
        if (!in_array($language, ['sinhala', 'tamil', 'english', 'other', 'others'], true)) {
            $language = '';
        } elseif ($language === 'others') {
            $language = 'other';
        }
        $status = trim((string) ($src['status'] ?? ''));
        if ($restricted || !$canViewInactive) {
            $status = 'Active';
        } elseif ($status !== '' && !in_array($status, ['Active', 'Inactive', 'Graduated'], true)) {
            $status = 'Active';
        }
        $provinceMap = is_file(BASE_PATH . '/config/sl_provinces_districts.php')
            ? require BASE_PATH . '/config/sl_provinces_districts.php'
            : [];
        if (!is_array($provinceMap)) {
            $provinceMap = [];
        }
        $province = trim((string) ($src['province'] ?? ''));
        if ($province !== '' && !isset($provinceMap[$province])) {
            $province = '';
        }
        $district = trim((string) ($src['district'] ?? ''));
        $allowedDistricts = $province !== ''
            ? ($provinceMap[$province] ?? [])
            : array_merge(...array_values($provinceMap ?: [[]]));
        if ($district !== '' && !in_array($district, $allowedDistricts, true)) {
            $district = '';
        }
        return [
            'status' => $status,
            'department_id' => $restricted
                ? ($userDepartmentId ?: '__none__')
                : ($userDepartmentId ?: trim((string) ($src['department_id'] ?? ''))),
            'course_id' => trim((string) ($src['course_id'] ?? '')),
            'academic_year' => trim((string) ($src['academic_year'] ?? '')),
            'language' => $language,
            'province' => $province,
            'district' => $district,
            'current_enrollment' => true,
        ];
    }

    /** Query string that keeps the bulk SMS filters after a send or language update. */
    private function bulkSmsReturnQuery(array $filters, array $src): string
    {
        return http_build_query(array_filter([
            'academic_year' => $filters['academic_year'] ?? '',
            'department_id' => $src['department_id'] ?? '',
            'course_id' => $filters['course_id'] ?? '',
            'language' => $filters['language'] ?? '',
            'status' => $filters['status'] ?? '',
            'province' => $filters['province'] ?? '',
            'district' => $filters['district'] ?? '',
        ], 'strlen'));
    }

    /** First valid Sri Lankan mobile on the student record (phone, then WhatsApp), or null. */
    private function studentSmsNumber(array $student, MobitelSmsService $sms): ?string {
        foreach (['student_phone', 'student_whatsapp'] as $key) {
            $n = $sms->normalizeSriLankanMobile((string) ($student[$key] ?? ''));
            if ($n !== null) {
                return $n;
            }
        }
        return null;
    }

    /** Bulk SMS is for the same audience as the Excel export (ADM, SAO, HOD). */
    private function requireBulkSmsAccess(): bool {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $this->redirect('student/dashboard');
            return false;
        }
        if (!$this->requireModule('students', 'view')) {
            return false;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $uid = (int) $_SESSION['user_id'];
        if ($userModel->getUserRole($uid) !== 'ADM' && !$userModel->isSAO($uid) && !$this->isHOD()) {
            $_SESSION['error'] = 'Access denied. Only ADM, SAO, and HOD users can send bulk SMS.';
            $this->redirect('students');
            return false;
        }
        return true;
    }

    /**
     * Bulk SMS page: pick academic year / department, review students and phone
     * numbers, write one common message and send it.
     * URL: /students/bulk-sms
     */
    public function bulkSms() {
        if (!$this->requireBulkSmsAccess()) {
            return;
        }
        require_once BASE_PATH . '/services/MobitelSmsService.php';
        $sms = new MobitelSmsService();

        if (empty($_SESSION['bulk_sms_csrf'])) {
            $_SESSION['bulk_sms_csrf'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = trim((string) $this->post('action', ''));
            if ($action === 'update_language') {
                $this->bulkSmsUpdateLanguage();
                return;
            }
            $this->bulkSmsSend($sms);
            return;
        }

        $studentModel = $this->model('StudentModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        $userDepartmentId = $this->getUserDepartment();
        $restricted = $this->isDepartmentRestricted();

        $filters = $this->bulkSmsFilters($_GET);
        $rows = [];
        $withNumber = 0;
        if ($filters['academic_year'] !== '') {
            $students = $studentModel->getStudents(1, 100000, $filters);
            usort($students, static function ($a, $b) {
                return strcasecmp((string) ($a['student_id'] ?? ''), (string) ($b['student_id'] ?? ''));
            });
            foreach ($students as $s) {
                $number = $this->studentSmsNumber($s, $sms);
                if ($number !== null) {
                    $withNumber++;
                }
                $langRaw = trim((string) ($s['student_nationality'] ?? ''));
                $langKey = strtolower($langRaw);
                if ($langKey === 'sinhala') {
                    $langLabel = 'Sinhala';
                } elseif ($langKey === 'tamil') {
                    $langLabel = 'Tamil';
                } elseif ($langKey === 'english') {
                    $langLabel = 'English';
                } else {
                    $langLabel = $langRaw !== '' ? $langRaw : 'Other';
                }
                $rows[] = [
                    'student_id' => (string) ($s['student_id'] ?? ''),
                    'name' => trim((string) ($s['student_fullname'] ?? '')),
                    'status' => trim((string) ($s['student_status'] ?? '')),
                    'phone' => trim((string) ($s['student_phone'] ?? '')) !== ''
                        ? trim((string) $s['student_phone'])
                        : trim((string) ($s['student_whatsapp'] ?? '')),
                    'language' => $langLabel,
                    'language_value' => $langKey === 'sinhala' ? 'Sinhala'
                        : ($langKey === 'tamil' ? 'Tamil'
                        : ($langKey === 'english' ? 'English' : '')),
                    'valid' => $number !== null,
                ];
            }
        }

        if ($userDepartmentId) {
            $departments = array_filter([$departmentModel->getById($userDepartmentId)]);
            $courses = $courseModel->getCoursesWithDepartment(['department_id' => $userDepartmentId]);
        } elseif ($restricted) {
            $departments = [];
            $courses = [];
        } else {
            $departments = $departmentModel->getAll();
            $courses = $courseModel->all('course_name ASC');
        }

        $result = $_SESSION['bulk_sms_result'] ?? null;
        unset($_SESSION['bulk_sms_result']);

        $data = [
            'title' => 'Bulk SMS',
            'page' => 'students',
            'filters' => $filters,
            'rows' => $rows,
            'withNumber' => $withNumber,
            'departments' => $departments,
            'courses' => $courses,
            'academicYears' => $studentModel->getAcademicYears(),
            'provinceMap' => is_file(BASE_PATH . '/config/sl_provinces_districts.php')
                ? require BASE_PATH . '/config/sl_provinces_districts.php'
                : [],
            'isHOD' => $restricted,
            'canViewInactive' => $this->isAdmOrSao(),
            'statuses' => $this->isAdmOrSao() ? ['Active', 'Inactive', 'Graduated'] : ['Active'],
            'csrfToken' => (string) $_SESSION['bulk_sms_csrf'],
            'smsMissing' => $sms->missingSettings(),
            'result' => $result,
            'draft' => (string) ($_SESSION['bulk_sms_draft'] ?? ''),
            'draftNumbers' => (string) ($_SESSION['bulk_sms_numbers'] ?? ''),
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null,
        ];
        unset($_SESSION['error'], $_SESSION['message'], $_SESSION['bulk_sms_draft'], $_SESSION['bulk_sms_numbers']);
        return $this->view('students/bulk_sms', $data);
    }

    /**
     * Update student language (student_nationality) from Bulk SMS page.
     * URL: /students/bulk-sms/update-language
     */
    public function bulkSmsUpdateLanguage(): void {
        if (!$this->requireBulkSmsAccess()) {
            return;
        }

        $wantsJson = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || (string) $this->post('ajax', '') === '1';

        $filters = $this->bulkSmsFilters($_POST);
        $back = 'students/bulk-sms?' . $this->bulkSmsReturnQuery($filters, $_POST);

        $sent = (string) $this->post('csrf_token', '');
        if ($sent === '' || !hash_equals((string) ($_SESSION['bulk_sms_csrf'] ?? ''), $sent)) {
            if ($wantsJson) {
                $this->json(['success' => false, 'error' => 'Session expired. Refresh and try again.'], 403);
                return;
            }
            $_SESSION['error'] = 'Your session expired. Please try again.';
            $this->redirect($back);
            return;
        }

        $rawLang = trim((string) $this->post('new_language', $this->post('language_value', '')));
        $map = [
            'sinhala' => 'Sinhala',
            'tamil' => 'Tamil',
            'english' => 'English',
            '' => '',
            'other' => '',
            'others' => '',
        ];
        $key = strtolower($rawLang);
        if (!array_key_exists($key, $map) && !in_array($rawLang, ['Sinhala', 'Tamil', 'English'], true)) {
            if ($wantsJson) {
                $this->json(['success' => false, 'error' => 'Invalid language.'], 400);
                return;
            }
            $_SESSION['error'] = 'Choose Sinhala, Tamil, English, or clear (Other).';
            $this->redirect($back);
            return;
        }
        $newValue = $map[$key] ?? $rawLang;

        $ids = $this->post('student_ids', []);
        if (!is_array($ids)) {
            $ids = [];
        }
        $single = trim((string) $this->post('student_id', ''));
        if ($single !== '') {
            $ids[] = $single;
        }
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($v) => trim((string) $v),
            $ids
        ), 'strlen')));

        if ($ids === []) {
            if ($wantsJson) {
                $this->json(['success' => false, 'error' => 'Select at least one student.'], 400);
                return;
            }
            $_SESSION['error'] = 'Select at least one student to update language.';
            $this->redirect($back);
            return;
        }

        if ($filters['academic_year'] === '') {
            if ($wantsJson) {
                $this->json(['success' => false, 'error' => 'Academic year is required.'], 400);
                return;
            }
            $_SESSION['error'] = 'Select an academic year first.';
            $this->redirect($back);
            return;
        }

        // Scope: only students in the current filter set (ignore language filter so edits can move out of list)
        $scopeFilters = $filters;
        $scopeFilters['language'] = '';
        $allow = [];
        foreach ($this->model('StudentModel')->getStudents(1, 100000, $scopeFilters) as $s) {
            $sid = (string) ($s['student_id'] ?? '');
            if ($sid !== '') {
                $allow[$sid] = true;
            }
        }

        $studentModel = $this->model('StudentModel');
        $updated = 0;
        $skipped = 0;
        foreach ($ids as $id) {
            if (!isset($allow[$id])) {
                $skipped++;
                continue;
            }
            if ($studentModel->update($id, ['student_nationality' => $newValue])) {
                $updated++;
            } else {
                $skipped++;
            }
        }

        $label = $newValue !== '' ? $newValue : 'Other (cleared)';
        if ($wantsJson) {
            $this->json([
                'success' => $updated > 0,
                'updated' => $updated,
                'skipped' => $skipped,
                'language' => $label,
                'language_value' => $newValue,
            ]);
            return;
        }

        if ($updated > 0) {
            $_SESSION['message'] = 'Language updated to ' . $label . ' for ' . $updated . ' student(s).'
                . ($skipped > 0 ? ' (' . $skipped . ' skipped.)' : '');
            $_SESSION['bulk_sms_csrf'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['error'] = 'No student language was updated.';
        }
        $this->redirect($back);
    }

    private function bulkSmsSend(MobitelSmsService $sms): void {
        $filters = $this->bulkSmsFilters($_POST);
        $back = 'students/bulk-sms?' . $this->bulkSmsReturnQuery($filters, $_POST);

        $sent = (string) $this->post('csrf_token', '');
        if ($sent === '' || !hash_equals((string) $_SESSION['bulk_sms_csrf'], $sent)) {
            $_SESSION['error'] = 'Your session expired. Please try again.';
            $this->redirect($back);
            return;
        }

        $message = trim(str_replace("\r\n", "\n", (string) $this->post('message', '')));
        $_SESSION['bulk_sms_draft'] = $message;
        $_SESSION['bulk_sms_numbers'] = trim((string) $this->post('extra_numbers', ''));
        if ($message === '') {
            $_SESSION['error'] = 'Write the SMS message first.';
            $this->redirect($back);
            return;
        }
        if (mb_strlen($message, 'UTF-8') > 600) {
            $_SESSION['error'] = 'The message is too long (maximum 600 characters).';
            $this->redirect($back);
            return;
        }
        if ($sms->missingSettings() !== []) {
            $_SESSION['error'] = 'The SMS gateway is not configured on the server.';
            $this->redirect($back);
            return;
        }

        // Numbers typed by hand (comma, space or new-line separated).
        $numbers = [];
        $badTyped = [];
        foreach (preg_split('/[\s,;]+/', (string) $this->post('extra_numbers', ''), -1, PREG_SPLIT_NO_EMPTY) as $raw) {
            $n = $sms->normalizeSriLankanMobile($raw);
            if ($n === null) {
                $badTyped[] = $raw;
            } else {
                $numbers[$n] = $n;
            }
        }
        $typedCount = count($numbers);
        if ($badTyped !== []) {
            $_SESSION['error'] = 'Not a valid Sri Lankan mobile number: ' . implode(', ', array_slice($badTyped, 0, 5))
                . (count($badTyped) > 5 ? ' ...' : '') . '. Use a format like 0771234567. Nothing was sent.';
            $this->redirect($back);
            return;
        }

        // Ticked students. The filtered query is the allow-list, so posted IDs can never
        // go outside the user's own scope.
        $ids = $this->post('student_ids', []);
        $ids = is_array($ids) ? array_flip(array_map('strval', $ids)) : [];
        $skipped = 0;
        if ($ids !== []) {
            if ($filters['academic_year'] === '') {
                $_SESSION['error'] = 'Select an academic year.';
                $this->redirect($back);
                return;
            }
            $students = $this->model('StudentModel')->getStudents(1, 100000, $filters);
            foreach ($students as $s) {
                if (!isset($ids[(string) ($s['student_id'] ?? '')])) {
                    continue;
                }
                $n = $this->studentSmsNumber($s, $sms);
                if ($n === null) {
                    $skipped++;
                } else {
                    $numbers[$n] = $n;
                }
            }
        }
        if ($numbers === []) {
            $_SESSION['error'] = 'Tick at least one student with a mobile number, or type a number to send to.';
            $this->redirect($back);
            return;
        }

        // Release the session lock while the gateway works.
        $by = (string) ($_SESSION['user_name'] ?? $_SESSION['user_id']);
        $sms->setLogContext('bulk_sms', $by);
        session_write_close();
        $res = $sms->sendBulk(array_values($numbers), $message);
        error_log('[BulkSMS] by=' . $by . ' recipients=' . count($numbers) . ' typed=' . $typedCount . ' accepted=' . $res['accepted'] . ' failed=' . $res['failed']);
        @session_start();

        if ($res['accepted'] > 0) {
            unset($_SESSION['bulk_sms_draft'], $_SESSION['bulk_sms_numbers']);
        }
        $_SESSION['bulk_sms_result'] = [
            'accepted' => $res['accepted'],
            'failed' => $res['failed'],
            'skipped' => $skipped,
            'codes' => $res['codes'],
            'error' => $res['error'],
        ];
        $this->redirect($back);
    }

    /**
     * ADM / SAO / HOD gate for envelope + student name-list PDF downloads.
     */
    private function requireEnvelopeDownloadAccess(): bool {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        if (!$this->requireModule('students', 'view')) {
            return false;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $uid = (int) $_SESSION['user_id'];
        if ($userModel->getUserRole($uid) !== 'ADM' && !$userModel->isSAO($uid) && !$this->isHOD()) {
            $_SESSION['error'] = 'Access denied. Only ADM, SAO, and HOD users can download this PDF.';
            $this->redirect('students');
            return false;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('students');
            return false;
        }
        return true;
    }

    /**
     * Resolve students for envelope / name-list downloads from POST filters
     * (or optional student_ids[]). Returns null after redirect on failure.
     *
     * @return array{students:list<array>,filters:array}|null
     */
    private function resolveEnvelopeDownloadStudents(): ?array {
        $userDepartmentId = $this->getUserDepartment();
        $restricted = $this->isDepartmentRestricted();
        $nvqRaw = $this->post('nvq_levels', []);
        if (!is_array($nvqRaw)) {
            $nvqRaw = [];
        }
        $provinceRaw = $this->post('provinces', []);
        if (!is_array($provinceRaw)) {
            $provinceRaw = [];
        }
        $filters = [
            'status' => $restricted ? 'Active' : '',
            'department_id' => $restricted
                ? ($userDepartmentId ?: '__none__')
                : ($userDepartmentId ?: trim((string) $this->post('department_id', ''))),
            'course_id' => trim((string) $this->post('course_id', '')),
            'academic_year' => trim((string) $this->post('academic_year', '')),
            'group_id' => trim((string) $this->post('group_id', '')),
            'nvq_levels' => $nvqRaw,
            'provinces' => $provinceRaw,
            'current_enrollment' => true,
        ];

        $ids = $this->post('student_ids', []);
        $ids = is_array($ids)
            ? array_values(array_unique(array_filter(array_map('trim', array_map('strval', $ids)), 'strlen')))
            : [];

        if (empty($ids)) {
            if ($filters['academic_year'] === '') {
                $_SESSION['error'] = 'Select an academic year, or select students on the list first.';
                $this->redirect('students');
                return null;
            }
        } else {
            // Selected IDs win over form filters; department limit stays.
            $filters['course_id'] = '';
            $filters['academic_year'] = '';
            $filters['group_id'] = '';
            $filters['nvq_levels'] = [];
            $filters['provinces'] = [];
            if (!$restricted && !$userDepartmentId) {
                $filters['department_id'] = '';
            }
        }

        $studentModel = $this->model('StudentModel');
        $students = $studentModel->getStudents(1, 100000, $filters);
        if (!empty($ids)) {
            $wanted = array_flip($ids);
            $students = array_values(array_filter($students, static function ($s) use ($wanted) {
                return isset($wanted[(string) ($s['student_id'] ?? '')]);
            }));
        }
        if (empty($students)) {
            $_SESSION['error'] = 'No students found for the selected criteria.';
            $this->redirect('students');
            return null;
        }

        usort($students, static function ($a, $b) {
            $cmp = strcasecmp((string) ($a['department_name'] ?? ''), (string) ($b['department_name'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcasecmp((string) ($a['course_name'] ?? ''), (string) ($b['course_name'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcasecmp((string) ($a['student_id'] ?? ''), (string) ($b['student_id'] ?? ''));
        });

        return ['students' => $students, 'filters' => $filters];
    }

    /**
     * Download printable envelopes (PDF, one DL envelope per student) with the
     * student's name and postal address.
     *
     * POST: student_ids[] (selected rows; takes priority) or academic_year /
     * department_id / course_id / group_id (all current students in that selection).
     */
    public function envelopes(): void {
        if (!$this->requireEnvelopeDownloadAccess()) {
            return;
        }

        require_once BASE_PATH . '/helpers/ExamPdfHelper.php';
        if (!ExamPdfHelper::dompdfAvailable()) {
            $_SESSION['error'] = 'PDF engine not installed. Run: composer install.';
            $this->redirect('students');
            return;
        }
        ExamPdfHelper::prepareBulkPdfJob();

        $resolved = $this->resolveEnvelopeDownloadStudents();
        if ($resolved === null) {
            return;
        }
        $students = $resolved['students'];
        $filters = $resolved['filters'];

        $clean = static function ($v): string {
            return trim(preg_replace('/\s+/u', ' ', (string) ($v ?? '')));
        };
        $envelopes = [];
        foreach ($students as $s) {
            $name = trim($clean($s['student_title'] ?? '') . ' ' . $clean($s['student_fullname'] ?? ''));
            $lines = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) ($s['student_address'] ?? '')) as $part) {
                $part = $clean($part);
                if ($part !== '') {
                    $lines[] = $part;
                }
            }
            $district = $clean($s['student_district'] ?? '');
            $zip = $clean($s['student_zip'] ?? '');
            $last = trim($district . ($zip !== '' ? ' ' . $zip : ''));
            if ($last !== '') {
                $lines[] = $last;
            }
            $envelopes[] = ['name' => $name, 'lines' => $lines];
        }

        $viewPath = BASE_PATH . '/views/students/pdf/envelope.php';
        $headerFile = BASE_PATH . '/assets/img/envelope_header.png';
        if (!is_file($viewPath)) {
            $_SESSION['error'] = 'Envelope template missing.';
            $this->redirect('students');
            return;
        }

        $e = static function ($v): string {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };
        $headerImage = is_file($headerFile) ? str_replace('\\', '/', $headerFile) : '';

        // Site-wide DL long envelope: 220 × 110 mm (same as application-admission envelopes)
        require_once BASE_PATH . '/helpers/ApplicationAdmissionPdfHelper.php';
        $paper = ApplicationAdmissionPdfHelper::envelopePaperSize();
        $orientation = ApplicationAdmissionPdfHelper::ENVELOPE_ORIENTATION;

        $label = preg_replace('/[^A-Za-z0-9_-]+/', '_', $filters['academic_year'] !== '' ? $filters['academic_year'] : 'selected');
        $filename = 'student_envelopes_' . $label . '_' . date('Ymd_His') . '.pdf';

        $chunkSize = 25;
        $chunks = array_chunk($envelopes, $chunkSize);
        $renderChunk = function (array $batch) use ($viewPath, $headerImage, $e, $paper, $orientation): string {
            extract(['envelopes' => $batch, 'headerImage' => $headerImage, 'e' => $e], EXTR_SKIP);
            ob_start();
            include $viewPath;
            $inner = (string) ob_get_clean();
            $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Envelopes</title></head><body>' . $inner . '</body></html>';
            return ExamPdfHelper::renderPdfBytes($html, $paper, $orientation);
        };

        ExamPdfHelper::prepareBulkPdfJob();
        session_write_close();
        try {
            if (count($chunks) === 1) {
                $bytes = $renderChunk($chunks[0]);
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . strlen($bytes));
                echo $bytes;
                exit;
            }

            $pdfChunks = [];
            foreach ($chunks as $batch) {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(120);
                }
                $pdfChunks[] = $renderChunk($batch);
            }
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            ExamPdfHelper::streamMergedPdfBytes($pdfChunks, $filename);
        } catch (Throwable $ex) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['error'] = 'Could not build the envelope PDF: ' . $ex->getMessage();
            $this->redirect('students');
        }
    }

    /**
     * Bulk Calling Letter PDF (official L4 / L5 templates).
     * POST → /students/calling-letters
     * letter_format: l4_northern | l4_other | l5_northern | l5_other
     */
    public function callingLetters(): void {
        if (!$this->requireEnvelopeDownloadAccess()) {
            return;
        }

        require_once BASE_PATH . '/helpers/CallingLetterPdfHelper.php';

        $academicYear = trim((string) $this->post('academic_year', ''));
        if ($academicYear === '') {
            $_SESSION['error'] = 'Select an academic year for the calling letters.';
            $this->redirect('students');
            return;
        }

        // Prefer letter_format; fall back to legacy region=northern|other
        $formatRaw = (string) $this->post('letter_format', '');
        if ($formatRaw === '') {
            $formatRaw = (string) $this->post('region', 'l4_northern');
        }
        $format = CallingLetterPdfHelper::normalizeTemplateKey($formatRaw);
        $formatLabel = CallingLetterPdfHelper::labelForTemplate($format);
        $nvqLevel = CallingLetterPdfHelper::nvqLevelForTemplate($format);
        $nvqInt = (int) $nvqLevel;

        $userDepartmentId = $this->getUserDepartment();
        $restricted = $this->isDepartmentRestricted();
        $filters = [
            'status' => $restricted ? 'Active' : '',
            'department_id' => $restricted
                ? ($userDepartmentId ?: '__none__')
                : ($userDepartmentId ?: trim((string) $this->post('department_id', ''))),
            'course_id' => trim((string) $this->post('course_id', '')),
            'academic_year' => $academicYear,
            'nvq_levels' => [$nvqLevel],
        ];
        if (CallingLetterPdfHelper::isNorthernRegionTemplate($format)) {
            $filters['provinces'] = ['Northern'];
        }

        $studentModel = $this->model('StudentModel');
        $students = $studentModel->getStudents(1, 100000, $filters);
        if (CallingLetterPdfHelper::isOtherProvincesTemplate($format)) {
            $students = array_values(array_filter($students, static function ($s) {
                return !CallingLetterPdfHelper::isNorthernProvince($s['student_provice'] ?? '');
            }));
        }
        if (empty($students)) {
            $_SESSION['error'] = 'No ' . $formatLabel . ' students found for academic year ' . $academicYear . '.';
            $this->redirect('students');
            return;
        }

        usort($students, static function ($a, $b) {
            return strcasecmp((string) ($a['student_id'] ?? ''), (string) ($b['student_id'] ?? ''));
        });

        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $clean = static function ($v): string {
            return trim(preg_replace('/\s+/u', ' ', (string) ($v ?? '')));
        };

        $rows = [];
        foreach ($students as $s) {
            $enrollment = $enrollmentModel->getEnrollmentForAcademicYear((string) ($s['student_id'] ?? ''), $academicYear);
            if (!$enrollment) {
                $enrollment = $enrollmentModel->getLatestEnrollment($s['student_id'] ?? '') ?: [];
            }
            $nvq = (string) ($enrollment['course_nvq_level'] ?? $nvqLevel);
            $nvqNorm = preg_replace('/\D+/', '', $nvq);
            if ($nvqNorm !== '' && (int) $nvqNorm !== $nvqInt) {
                continue;
            }

            // Calling letter shows full name only — no Mr./Ms. title.
            $name = $clean($s['student_fullname'] ?? '');
            $name = preg_replace('/^(Mr|Ms|Mrs|Miss|Dr)\.?\s+/iu', '', $name) ?? $name;
            $name = $clean($name);

            $addressLines = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) ($s['student_address'] ?? '')) as $part) {
                $part = $clean($part);
                if ($part !== '') {
                    $addressLines[] = $part;
                }
            }
            $district = $clean($s['student_district'] ?? '');
            $zip = $clean($s['student_zip'] ?? '');
            $tail = trim($district . ($zip !== '' ? ' ' . $zip : ''));
            if ($tail !== '') {
                $addressLines[] = $tail;
            }
            // Keep two address lines for the template blanks
            if (count($addressLines) > 2) {
                $addressLines = [
                    $addressLines[0],
                    implode(', ', array_slice($addressLines, 1)),
                ];
            }

            $rows[] = [
                'name' => $name,
                'address_lines' => $addressLines,
                'department' => $clean($enrollment['department_name'] ?? ''),
                'course' => $clean($enrollment['course_name'] ?? ''),
                'nvq_level' => $nvqLevel,
            ];
        }

        if ($rows === []) {
            $_SESSION['error'] = 'No eligible ' . $formatLabel . ' students found for the calling letter.';
            $this->redirect('students');
            return;
        }

        if (!is_file(CallingLetterPdfHelper::templatePath($format))) {
            $_SESSION['error'] = 'Calling letter template PDF is missing for ' . $formatLabel . '.';
            $this->redirect('students');
            return;
        }

        $label = preg_replace('/[^A-Za-z0-9_-]+/', '_', $academicYear);
        $fileTag = strtoupper(str_replace('_', '_', $format));
        $filename = 'calling_letters_' . $fileTag . '_' . $label . '_' . date('Ymd_His') . '.pdf';

        session_write_close();
        try {
            $bytes = CallingLetterPdfHelper::buildPdfBytes($rows, null, $format);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        } catch (Throwable $ex) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['error'] = 'Could not build calling letters PDF: ' . $ex->getMessage();
            $this->redirect('students');
        }
    }

    /**
     * Download an A4 PDF student name list (same filters as envelopes).
     * POST → /students/name-list
     */
    public function studentNameList(): void {
        if (!$this->requireEnvelopeDownloadAccess()) {
            return;
        }

        require_once BASE_PATH . '/helpers/ExamPdfHelper.php';
        if (!ExamPdfHelper::dompdfAvailable()) {
            $_SESSION['error'] = 'PDF engine not installed. Run: composer install.';
            $this->redirect('students');
            return;
        }
        ExamPdfHelper::prepareBulkPdfJob();

        $resolved = $this->resolveEnvelopeDownloadStudents();
        if ($resolved === null) {
            return;
        }
        $students = $resolved['students'];
        $filters = $resolved['filters'];

        $clean = static function ($v): string {
            return trim(preg_replace('/\s+/u', ' ', (string) ($v ?? '')));
        };
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $rows = [];
        foreach ($students as $s) {
            $enrollment = $enrollmentModel->getCurrentEnrollment($s['student_id'] ?? '');
            $rows[] = [
                'student_id' => $clean($s['student_id'] ?? ''),
                'name' => trim($clean($s['student_title'] ?? '') . ' ' . $clean($s['student_fullname'] ?? '')),
                'department' => $clean($enrollment['department_name'] ?? ($s['department_name'] ?? '')),
                'course' => $clean($enrollment['course_name'] ?? ($s['course_name'] ?? '')),
                'academic_year' => $clean($enrollment['academic_year'] ?? ($s['academic_year'] ?? '')),
            ];
        }

        usort($rows, static function ($a, $b) {
            $cmp = strcasecmp((string) ($a['department'] ?? ''), (string) ($b['department'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcasecmp((string) ($a['course'] ?? ''), (string) ($b['course'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcasecmp((string) ($a['student_id'] ?? ''), (string) ($b['student_id'] ?? ''));
        });

        $viewPath = BASE_PATH . '/views/students/pdf/name_list.php';
        if (!is_file($viewPath)) {
            $_SESSION['error'] = 'Student name list template missing.';
            $this->redirect('students');
            return;
        }

        $meta = [
            'academic_year' => (string) ($filters['academic_year'] ?? ''),
            'department' => '',
            'course' => '',
            'generated_at' => date('Y-m-d H:i'),
            'total' => count($rows),
        ];
        if ($meta['academic_year'] === '' && !empty($rows[0]['academic_year'])) {
            $meta['academic_year'] = (string) $rows[0]['academic_year'];
        }
        if (!empty($filters['department_id'])) {
            foreach ($rows as $r) {
                if ($r['department'] !== '') {
                    $meta['department'] = $r['department'];
                    break;
                }
            }
        }
        if (!empty($filters['course_id'])) {
            foreach ($rows as $r) {
                if ($r['course'] !== '') {
                    $meta['course'] = $r['course'];
                    break;
                }
            }
        }

        $e = static function ($v): string {
            return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        };
        extract(['rows' => $rows, 'meta' => $meta, 'e' => $e], EXTR_SKIP);
        ob_start();
        include $viewPath;
        $inner = (string) ob_get_clean();
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Student Name List</title></head><body>' . $inner . '</body></html>';

        $label = preg_replace('/[^A-Za-z0-9_-]+/', '_', $meta['academic_year'] !== '' ? $meta['academic_year'] : 'selected');
        $filename = 'student_name_list_' . $label . '_' . date('Ymd_His') . '.pdf';

        session_write_close();
        try {
            $bytes = ExamPdfHelper::renderPdfBytes($html, 'A4', 'portrait');
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        } catch (Throwable $ex) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['error'] = 'Could not build the student name list PDF: ' . $ex->getMessage();
            $this->redirect('students');
        }
    }

    /**
     * Export students to Excel/CSV
     * Only accessible by ADM and SAO users
     */
    public function exportExcel() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Check if user is ADM, SAO, or HOD
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $userRole = $userModel->getUserRole($_SESSION['user_id']);
        $isSAO = $userModel->isSAO($_SESSION['user_id']);
        $isADM = ($userRole === 'ADM');
        $isHOD = $this->isHOD();
        
        if (!$isADM && !$isSAO && !$isHOD) {
            $_SESSION['error'] = 'Access denied. Only ADM, SAO, and HOD users can export students.';
            $this->redirect('students');
            return;
        }
        
        $studentModel = $this->model('StudentModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        
        // Get HOD's department if user is HOD (but they shouldn't reach here if HOD)
        $hodDepartmentId = $this->getHODDepartment();
        $isHOD = $this->isHOD();
        if ($isHOD && !$hodDepartmentId) {
            $_SESSION['error'] = 'Your account has no department assigned. Please contact the administrator.';
            $this->redirect('students');
            return;
        }
        
        // Get filters from GET or POST — Inactive/Graduated export only for ADM/SAO
        $exportCanViewInactive = $isADM || $isSAO;
        $exportStatus = $exportCanViewInactive
            ? $this->get('status', $this->post('status', ''))
            : 'Active';
        $filters = [
            'search' => $this->get('search', $this->post('search', '')),
            'status' => $exportStatus,
            'district' => $this->get('district', $this->post('district', '')),
            'gender' => $this->get('gender', $this->post('gender', '')),
            'department_id' => $hodDepartmentId ? $hodDepartmentId : $this->get('department_id', $this->post('department_id', '')),
            'course_id' => $this->get('course_id', $this->post('course_id', '')),
            'academic_year' => $this->get('academic_year', $this->post('academic_year', '')),
            'group_id' => $this->get('group_id', $this->post('group_id', '')),
            'language' => $this->get('language', $this->post('language', '')),
            'registration_fee' => $this->get('registration_fee', $this->post('registration_fee', '')),
            'allowance_eligible' => $this->get('allowance_eligible', $this->post('allowance_eligible', '')),
            'registered_from' => $this->filterDate($this->get('registered_from', $this->post('registered_from', ''))),
            'registered_to' => $this->filterDate($this->get('registered_to', $this->post('registered_to', ''))),
            'current_enrollment' => true
        ];
        if (!$exportCanViewInactive) {
            $filters['status'] = 'Active';
        }
        
        // Get selected columns from POST
        $selectedColumns = $this->post('columns', []);
        if (empty($selectedColumns) && isset($_GET['columns'])) {
            $selectedColumns = explode(',', $_GET['columns']);
        }
        
        // Default columns if none selected
        if (empty($selectedColumns)) {
            $selectedColumns = ['student_id', 'student_fullname', 'student_email', 'student_nic', 'student_gender', 'student_status'];
        }
        
        // Get all students without pagination for export
        $students = $studentModel->getStudents(1, 10000, $filters + ['order_academic_year_desc' => true]); // Get up to 10000 records
        
        // Define available columns with labels
        $availableColumns = [
            'student_id' => 'Student ID',
            'student_title' => 'Title',
            'student_fullname' => 'Full Name',
            'student_ininame' => 'Name with Initials',
            'student_gender' => 'Gender',
            'student_civil' => 'Civil Status',
            'student_email' => 'Email',
            'student_nic' => 'NIC',
            'student_dob' => 'Date of Birth',
            'student_phone' => 'Phone',
            'student_address' => 'Address',
            'student_zip' => 'ZIP Code',
            'student_district' => 'District',
            'student_divisions' => 'Divisions',
            'student_provice' => 'Province',
            'student_blood' => 'Blood Group',
            'student_em_name' => 'Emergency Contact Name',
            'student_em_address' => 'Emergency Contact Address',
            'student_em_phone' => 'Emergency Contact Phone',
            'student_em_relation' => 'Emergency Contact Relation',
            'student_status' => 'Status',
            'allowance_eligible' => 'Allowance Eligible',
            'course_name' => 'Course',
            'department_name' => 'Department',
            'academic_year' => 'Academic Year',
            'enrollment_status' => 'Enrollment Status'
        ];
        
        // Get enrollment data for students
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $studentsWithEnrollment = [];
        
        foreach ($students as $student) {
            $enrollment = $enrollmentModel->getCurrentEnrollment($student['student_id']);
            $student['course_name'] = $enrollment['course_name'] ?? '';
            $student['department_name'] = $enrollment['department_name'] ?? '';
            $student['academic_year'] = $enrollment['academic_year'] ?? '';
            $student['enrollment_status'] = $enrollment['student_enroll_status'] ?? '';
            $studentsWithEnrollment[] = $student;
        }
        
        $exportCount = count($studentsWithEnrollment);

        // Set headers for Excel download (CSV format for Excel compatibility)
        $filename = 'students_export_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        // Add BOM for UTF-8 Excel compatibility
        echo "\xEF\xBB\xBF";
        
        // Open output stream
        $output = fopen('php://output', 'w');

        fputcsv($output, ['SLGTI Students Export']);
        fputcsv($output, ['Student count', $exportCount]);
        fputcsv($output, ['Exported at', date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        
        // Write header row
        $headers = [];
        foreach ($selectedColumns as $col) {
            if (isset($availableColumns[$col])) {
                $headers[] = $availableColumns[$col];
            }
        }
        fputcsv($output, $headers);
        
        // Write data rows
        foreach ($studentsWithEnrollment as $student) {
            $row = [];
            foreach ($selectedColumns as $col) {
                if (isset($availableColumns[$col])) {
                    $value = $student[$col] ?? '';
                    // Format boolean values
                    if ($col === 'allowance_eligible') {
                        $value = $value ? 'Yes' : 'No';
                    }
                    // Format date values
                    if ($col === 'student_dob' && !empty($value)) {
                        $value = date('Y-m-d', strtotime($value));
                    }
                    $row[] = $value;
                }
            }
            fputcsv($output, $row);
        }

        fputcsv($output, []);
        fputcsv($output, ['Total students', $exportCount]);
        
        fclose($output);
        exit;
    }

    /**
     * Create missing finger IDs (Person ID) for filtered students and download
     * Hikvision person-import Excel (Person ID, Organization, Name, Gender, …).
     */
    public function exportFingerprintExcel() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }

        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $userRole = $userModel->getUserRole($_SESSION['user_id']);
        $isSAO = $userModel->isSAO($_SESSION['user_id']);
        $isADM = ($userRole === 'ADM');
        $isHOD = $this->isHOD();

        if (!$isADM && !$isSAO && !$isHOD) {
            $_SESSION['error'] = 'Access denied. Only ADM, SAO, and HOD users can export fingerprint Excel.';
            $this->redirect('students');
            return;
        }

        $hodDepartmentId = $this->getHODDepartment();
        if ($isHOD && !$hodDepartmentId) {
            $_SESSION['error'] = 'Your account has no department assigned. Please contact the administrator.';
            $this->redirect('students');
            return;
        }

        $exportCanViewInactive = $isADM || $isSAO;
        $exportStatus = $exportCanViewInactive
            ? $this->get('status', $this->post('status', ''))
            : 'Active';
        if ($exportStatus === '') {
            $exportStatus = 'Active';
        }

        $filters = [
            'search' => $this->get('search', $this->post('search', '')),
            'status' => $exportStatus,
            'district' => $this->get('district', $this->post('district', '')),
            'gender' => $this->get('gender', $this->post('gender', '')),
            'department_id' => $hodDepartmentId ? $hodDepartmentId : $this->get('department_id', $this->post('department_id', '')),
            'course_id' => $this->get('course_id', $this->post('course_id', '')),
            'academic_year' => $this->get('academic_year', $this->post('academic_year', '')),
            'group_id' => $this->get('group_id', $this->post('group_id', '')),
            'course_mode' => $this->get('course_mode', $this->post('course_mode', '')),
            'enroll_status' => $this->get('enroll_status', $this->post('enroll_status', '')),
            'language' => $this->get('language', $this->post('language', '')),
            'registration_fee' => $this->get('registration_fee', $this->post('registration_fee', '')),
            'allowance_eligible' => $this->get('allowance_eligible', $this->post('allowance_eligible', '')),
            'registered_from' => $this->filterDate($this->get('registered_from', $this->post('registered_from', ''))),
            'registered_to' => $this->filterDate($this->get('registered_to', $this->post('registered_to', ''))),
            'current_enrollment' => true,
            'order_academic_year_desc' => true,
        ];
        if (!$exportCanViewInactive) {
            $filters['status'] = 'Active';
        }

        @set_time_limit(180);
        $studentModel = $this->model('StudentModel');
        $students = $studentModel->getStudents(1, 20000, $filters);
        if ($students === []) {
            $_SESSION['error'] = 'No students found for the current filters.';
            $this->redirect('students');
            return;
        }

        require_once BASE_PATH . '/models/StudentDeviceAttendanceModel.php';
        $deviceModel = new StudentDeviceAttendanceModel();
        $built = $deviceModel->assignFingerIdsAndBuildHikvisionRows($students);
        $people = $built['rows'];
        if ($people === []) {
            $_SESSION['error'] = 'Could not create Person IDs for the selected students.';
            $this->redirect('students');
            return;
        }

        $headers = [
            'Person ID',
            'Organization',
            'Person Name',
            'Gender',
            'Contact',
            'Email',
            'Effective Time',
            'Expiry Time',
            'Card No.',
            'Room No.',
            'Floor No.',
        ];
        $rows = [];
        foreach ($people as $s) {
            $rows[] = [
                (string) ($s['person_id'] ?? ''),
                'SLGTI',
                (string) ($s['person_name'] ?? ''),
                (string) ($s['gender_code'] ?? ''),
                (string) ($s['contact'] ?? ''),
                (string) ($s['email'] ?? ''),
                '',
                '',
                '',
                '',
                '',
            ];
        }

        $baseName = 'student_fingerprint_person_ids_' . date('Y-m-d_His');
        require_once BASE_PATH . '/helpers/SimpleTableXlsx.php';
        SimpleTableXlsx::stream($baseName . '.xlsx', $headers, $rows, 'Students');
        exit;
    }

    /** Same audience as Excel / envelopes / bulk SMS (ADM, SAO, HOD). */
    private function requireIntakeChecklistAccess(): bool {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $this->redirect('student/dashboard');
            return false;
        }
        if (!$this->requireModule('students', 'view')) {
            return false;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $uid = (int) $_SESSION['user_id'];
        if ($userModel->getUserRole($uid) !== 'ADM' && !$userModel->isSAO($uid) && !$this->isHOD()) {
            $_SESSION['error'] = 'Access denied. Only ADM, SAO, and HOD users can download intake checklists.';
            $this->redirect('students');
            return false;
        }
        return true;
    }

    /**
     * Courses for the intake checklist department filter.
     * URL: /students/intake-checklist/courses?department_id=
     */
    public function intakeChecklistCourses() {
        if (!$this->requireIntakeChecklistAccess()) {
            return;
        }
        $departmentId = trim((string) $this->get('department_id', ''));
        $userDepartmentId = $this->getUserDepartment();
        if ($this->isDepartmentRestricted() || $userDepartmentId) {
            $departmentId = (string) $userDepartmentId;
        }
        $courses = [];
        if ($departmentId !== '' && $departmentId !== '__none__') {
            $courseModel = $this->model('CourseModel');
            foreach ($courseModel->getCoursesWithDepartment(['department_id' => $departmentId]) as $course) {
                $courses[] = [
                    'course_id' => (string) ($course['course_id'] ?? ''),
                    'course_name' => (string) ($course['course_name'] ?? ''),
                ];
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'courses' => $courses]);
        exit;
    }

    /**
     * Student Intake Checklist: filter by academic year / department, pick students,
     * download one A4 checklist page per selected student (bulk PDF).
     * URL: /students/intake-checklist
     */
    public function intakeChecklist() {
        if (!$this->requireIntakeChecklistAccess()) {
            return;
        }

        if (empty($_SESSION['intake_checklist_csrf'])) {
            $_SESSION['intake_checklist_csrf'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->intakeChecklistDownload();
            return;
        }

        $studentModel = $this->model('StudentModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        $userDepartmentId = $this->getUserDepartment();
        $restricted = $this->isDepartmentRestricted();

        $filters = $this->bulkSmsFilters($_GET);
        $filtersReady = $filters['academic_year'] !== ''
            && $filters['department_id'] !== ''
            && $filters['department_id'] !== '__none__';
        $rows = $filtersReady
            ? $this->intakeChecklistRows($filters)
            : [];
        $departmentStudentCount = count($rows);
        if ($filtersReady && trim((string) ($filters['course_id'] ?? '')) !== '') {
            $departmentFilters = $filters;
            $departmentFilters['course_id'] = '';
            $departmentStudentCount = count($this->intakeChecklistRows($departmentFilters));
        }

        $selectedDepartment = ($filters['department_id'] ?? '') !== '__none__'
            ? (string) ($filters['department_id'] ?? '')
            : '';
        if ($userDepartmentId) {
            $departments = array_filter([$departmentModel->getById($userDepartmentId)]);
            $courses = $courseModel->getCoursesWithDepartment(['department_id' => $userDepartmentId]);
        } elseif ($restricted) {
            $departments = [];
            $courses = [];
        } else {
            $departments = $departmentModel->getAll();
            $courses = $selectedDepartment !== ''
                ? $courseModel->getCoursesWithDepartment(['department_id' => $selectedDepartment])
                : [];
        }

        $data = [
            'title' => 'Student Intake Checklist',
            'page' => 'students',
            'filters' => $filters,
            'rows' => $rows,
            'departments' => $departments,
            'courses' => $courses,
            'academicYears' => $studentModel->getAcademicYears(),
            'isHOD' => $restricted,
            'filtersReady' => $filtersReady,
            'departmentStudentCount' => $departmentStudentCount,
            'csrfToken' => (string) $_SESSION['intake_checklist_csrf'],
            'error' => $_SESSION['error'] ?? null,
            'message' => $_SESSION['message'] ?? null,
        ];
        unset($_SESSION['error'], $_SESSION['message']);
        return $this->view('students/intake_checklist', $data);
    }

    /**
     * @param array{academic_year?:string,department_id?:string,course_id?:string,status?:string,current_enrollment?:bool} $filters
     * @return list<array<string,mixed>>
     */
    private function intakeChecklistRows(array $filters): array {
        $year = trim((string) ($filters['academic_year'] ?? ''));
        if ($year === '') {
            return [];
        }

        require_once BASE_PATH . '/models/StudentRegistrationChecklistModel.php';

        $db = Database::getInstance();
        $sql = "SELECT DISTINCT s.`student_id`, s.`student_title`, s.`student_fullname`, s.`student_ininame`,
                       s.`student_nic`, s.`student_phone`, s.`student_whatsapp`, s.`student_address`, s.`student_provice`,
                       se.`academic_year`, c.`course_name`, c.`course_nvq_level`, d.`department_name`
                FROM `student` s
                INNER JOIN `student_enroll` se ON se.`student_id` = s.`student_id`
                LEFT JOIN `course` c ON c.`course_id` = se.`course_id`
                LEFT JOIN `department` d ON d.`department_id` = c.`department_id`
                WHERE se.`academic_year` = ?
                  AND se.`student_enroll_status` IN ('Following', 'Internship')";
        $types = 's';
        $params = [$year];

        $dept = trim((string) ($filters['department_id'] ?? ''));
        if ($dept !== '' && $dept !== '__none__') {
            $sql .= ' AND c.`department_id` = ?';
            $types .= 's';
            $params[] = $dept;
        } elseif ($dept === '__none__') {
            $sql .= ' AND 1 = 0';
        }

        $course = trim((string) ($filters['course_id'] ?? ''));
        if ($course !== '') {
            $sql .= ' AND se.`course_id` = ?';
            $types .= 's';
            $params[] = $course;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $sql .= ' AND s.`student_status` = ?';
            $types .= 's';
            $params[] = $status;
        }

        $sql .= ' ORDER BY s.`student_id` ASC';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        $seen = [];
        while ($result && ($r = $result->fetch_assoc())) {
            $sid = trim((string) ($r['student_id'] ?? ''));
            if ($sid === '' || isset($seen[$sid])) {
                continue;
            }
            $seen[$sid] = true;
            $title = trim((string) ($r['student_title'] ?? ''));
            $fullname = trim((string) ($r['student_fullname'] ?? ''));
            $name = trim($title . ' ' . $fullname);
            $phone = trim((string) ($r['student_whatsapp'] ?? ''));
            if ($phone === '') {
                $phone = trim((string) ($r['student_phone'] ?? ''));
            }
            $province = trim((string) ($r['student_provice'] ?? ''));
            $feeInfo = StudentRegistrationChecklistModel::calculateFee(
                $province,
                (string) ($r['course_nvq_level'] ?? '')
            );
            $rows[] = [
                'student_id' => $sid,
                'name' => $name,
                'nic' => trim((string) ($r['student_nic'] ?? '')),
                'phone' => $phone,
                'address' => trim((string) ($r['student_address'] ?? '')),
                'province' => $province,
                'department' => trim((string) ($r['department_name'] ?? '')),
                'course' => trim((string) ($r['course_name'] ?? '')),
                'nvq' => $feeInfo['nvq'],
                'is_northern' => $feeInfo['is_northern'],
                'applicable_fee' => $feeInfo['applicable_fee'],
                'fee_category' => $feeInfo['category'],
                'academic_year' => trim((string) ($r['academic_year'] ?? $year)),
                'series_no' => '',
                'token' => '',
            ];
        }
        $stmt->close();

        $series = $this->intakeChecklistSeriesMap($year);
        foreach ($rows as &$row) {
            $n = $series[(string) $row['student_id']] ?? 0;
            $row['series_no'] = $n > 0 ? str_pad((string) $n, 4, '0', STR_PAD_LEFT) : '';
        }
        unset($row);
        return $rows;
    }

    /**
     * Stable series number for the academic year, ordered by registration number.
     * The same number is printed on the attendance sheet and the checklist letter.
     *
     * @return array<string,int>
     */
    private function intakeChecklistSeriesMap(string $year): array {
        $db = Database::getInstance();
        $sql = "SELECT DISTINCT s.`student_id`
                FROM `student` s
                INNER JOIN `student_enroll` se ON se.`student_id` = s.`student_id`
                WHERE se.`academic_year` = ?
                  AND se.`student_enroll_status` IN ('Following', 'Internship')
                ORDER BY s.`student_id` ASC";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $year);
        $stmt->execute();
        $result = $stmt->get_result();
        $map = [];
        $n = 0;
        while ($result && ($r = $result->fetch_assoc())) {
            $sid = trim((string) ($r['student_id'] ?? ''));
            if ($sid === '' || isset($map[$sid])) {
                continue;
            }
            $n++;
            $map[$sid] = $n;
        }
        $stmt->close();
        return $map;
    }

    private function intakeChecklistDownload(): void {
        $filters = $this->bulkSmsFilters($_POST);
        $back = 'students/intake-checklist?' . http_build_query(array_filter([
            'academic_year' => $filters['academic_year'],
            'department_id' => $_POST['department_id'] ?? '',
            'course_id' => $filters['course_id'],
        ], 'strlen'));

        $sent = (string) $this->post('csrf_token', '');
        if ($sent === '' || !hash_equals((string) ($_SESSION['intake_checklist_csrf'] ?? ''), $sent)) {
            $_SESSION['error'] = 'Your session expired. Please try again.';
            $this->redirect($back);
            return;
        }

        if ($filters['academic_year'] === '') {
            $_SESSION['error'] = 'Select an academic year first.';
            $this->redirect($back);
            return;
        }
        if ($filters['department_id'] === '' || $filters['department_id'] === '__none__') {
            $_SESSION['error'] = 'Select a department before downloading.';
            $this->redirect($back);
            return;
        }
        if ((string) $this->post('document', 'checklist') === 'attendance') {
            $filters['course_id'] = '';
        }

        $allowRows = $this->intakeChecklistRows($filters);
        if ($allowRows === []) {
            $_SESSION['error'] = 'No matching students found for the selected criteria.';
            $this->redirect($back);
            return;
        }

        $downloadAll = (string) $this->post('download_all', '') === '1';
        $ids = $this->post('student_ids', []);
        $ids = is_array($ids)
            ? array_values(array_unique(array_filter(array_map('trim', array_map('strval', $ids)), 'strlen')))
            : [];

        $allow = [];
        foreach ($allowRows as $row) {
            $allow[(string) $row['student_id']] = $row;
        }

        $selected = [];
        if ($downloadAll) {
            // Bulk by academic year / filters: every matching student
            $selected = array_values($allow);
        } else {
            if ($ids === []) {
                $_SESSION['error'] = 'Select at least one student, or use Download all PDF.';
                $this->redirect($back);
                return;
            }
            foreach ($ids as $id) {
                if (isset($allow[$id])) {
                    $selected[] = $allow[$id];
                }
            }
        }
        if ($selected === []) {
            $_SESSION['error'] = 'No matching students found for the selected criteria.';
            $this->redirect($back);
            return;
        }

        require_once BASE_PATH . '/helpers/ExamPdfHelper.php';
        require_once BASE_PATH . '/helpers/ComplaintLetterPdfHelper.php';
        if (!ExamPdfHelper::dompdfAvailable()) {
            $_SESSION['error'] = 'PDF engine not installed. Run: composer install.';
            $this->redirect($back);
            return;
        }

        $logoSrc = ComplaintLetterPdfHelper::logoDataUri();
        $institute = ComplaintLetterPdfHelper::institutePostFrom();
        $document = (string) $this->post('document', 'checklist');
        $isAttendance = $document === 'attendance';
        $isSticker = $document === 'sticker' || $document === 'barcode';
        $label = preg_replace('/[^A-Za-z0-9_-]+/', '_', $filters['academic_year']) ?: 'intake';
        if ($isSticker) {
            usort($selected, static function (array $a, array $b): int {
                $bySeries = ((int) ($a['series_no'] ?? 0)) <=> ((int) ($b['series_no'] ?? 0));
                if ($bySeries !== 0) {
                    return $bySeries;
                }
                return strcmp((string) ($a['student_id'] ?? ''), (string) ($b['student_id'] ?? ''));
            });
            ExamPdfHelper::prepareBulkPdfJob();
            session_write_close();
            try {
                ExamPdfHelper::streamRollStickersPdf(
                    $selected,
                    1,
                    'student_reg_stickers_' . $label . '_' . date('Ymd_His') . '.pdf'
                );
            } catch (Throwable $e) {
                error_log('StudentController::intakeChecklistDownload stickers: ' . $e->getMessage());
                @session_start();
                $_SESSION['error'] = 'Could not generate the registration stickers. Please try again.';
                $this->redirect($back);
            }
            return;
        }
        if ($isAttendance) {
            $viewFile = 'intake_attendance.php';
        } else {
            $viewFile = 'intake_checklist.php';
        }
        $viewPath = BASE_PATH . '/views/students/pdf/' . $viewFile;
        if (!is_file($viewPath)) {
            $_SESSION['error'] = 'Intake document template missing.';
            $this->redirect($back);
            return;
        }

        if ($isAttendance) {
            $filePrefix = 'student_intake_attendance_';
        } else {
            $filePrefix = 'student_intake_checklist_';
        }
        $filename = $filePrefix . $label . '_' . date('Ymd_His') . '.pdf';

        $renderOne = static function (array $student) use ($viewPath, $logoSrc, $institute): string {
            extract([
                'student' => $student,
                'logoSrc' => $logoSrc,
                'institute' => $institute,
            ], EXTR_SKIP);
            ob_start();
            include $viewPath;
            return (string) ob_get_clean();
        };

        ExamPdfHelper::prepareBulkPdfJob();
        session_write_close();
        try {
            if ($isAttendance) {
                extract([
                    'students' => $selected,
                    'logoSrc' => $logoSrc,
                    'institute' => $institute,
                ], EXTR_SKIP);
                ob_start();
                include $viewPath;
                $html = (string) ob_get_clean();
                $pdf = ExamPdfHelper::renderPdfBytes($html, 'A4', 'portrait');
                $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $filename) ?: 'intake_attendance.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $safe . '"');
                header('Content-Length: ' . strlen($pdf));
                echo $pdf;
                exit;
            }

            $pdfChunks = [];
            foreach (array_chunk($selected, 20) as $batch) {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(180);
                }
                foreach ($batch as $row) {
                    $html = $renderOne($row);
                    $pdfChunks[] = ExamPdfHelper::renderPdfBytes($html, 'A4', 'portrait');
                    unset($html);
                }
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            }
            if (count($pdfChunks) === 1) {
                $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $filename) ?: 'intake_checklist.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $safe . '"');
                header('Content-Length: ' . strlen($pdfChunks[0]));
                echo $pdfChunks[0];
                exit;
            }
            ExamPdfHelper::streamMergedPdfBytes($pdfChunks, $filename);
        } catch (Throwable $e) {
            @session_start();
            $_SESSION['error'] = 'Could not generate the intake checklist PDF. Please try again.';
            $this->redirect($back);
            return;
        }
        exit;
    }

    /**
     * ADM, SAO, system admin, and the Director may mark long-absent students inactive.
     */
    private function canBulkInactiveStudents(): bool
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        if ($this->isAdmOrSao()) {
            return true;
        }
        require_once BASE_PATH . '/models/UserModel.php';
        return (new UserModel())->getUserRole((int) $_SESSION['user_id']) === 'DIR';
    }

    /**
     * Department lock for HOD / instructors. Empty string means all departments.
     */
    private function longAbsentDepartmentScope(): string
    {
        if (!$this->isDepartmentRestricted()) {
            return '';
        }
        $dept = $this->getUserDepartment();
        return $dept ? (string) $dept : '__none__';
    }

    /** Accept only an academic year such as 2026/2027. */
    private function longAbsentAcademicYear(string $value): string
    {
        $value = trim($value);
        return preg_match('/^\d{4}\/\d{4}$/', $value) ? $value : '';
    }

    /** Accept Full time or Part time. Stored values are Full and Part. */
    private function longAbsentCourseMode(string $value): string
    {
        $value = strtoupper(trim($value));
        if ($value === 'FULL' || $value === 'FULL TIME') {
            return 'Full';
        }
        if ($value === 'PART' || $value === 'PART TIME') {
            return 'Part';
        }
        return '';
    }

    private function longAbsentBackUrl(string $departmentId, string $academicYear, string $courseMode = ''): string
    {
        $query = [];
        if ($departmentId !== '' && $departmentId !== '__none__') {
            $query['department_id'] = $departmentId;
        }
        if ($academicYear !== '') {
            $query['academic_year'] = $academicYear;
        }
        if ($courseMode !== '') {
            $query['course_mode'] = $courseMode;
        }
        $url = 'students/long-absent';
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    /**
     * Students continuously absent for more than 2 months, grouped by department.
     */
    public function longAbsent()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $_SESSION['error'] = 'Access denied. Students cannot access this page.';
            $this->redirect('student/dashboard');
            return;
        }
        if (!$this->requireModule('students', 'view')) {
            return;
        }

        $locked = $this->longAbsentDepartmentScope();
        $requested = trim((string) $this->get('department_id', ''));
        $departmentId = $locked !== '' ? $locked : $requested;
        $academicYear = $this->longAbsentAcademicYear((string) $this->get('academic_year', ''));
        $courseMode = $this->longAbsentCourseMode((string) $this->get('course_mode', ''));
        $studentModel = $this->model('StudentModel');
        if ($departmentId === '__none__') {
            $rows = [];
        } else {
            $rows = $studentModel->findContinuouslyAbsent($departmentId, 2, $academicYear, $courseMode);
        }

        $groups = [];
        foreach ($rows as $row) {
            $key = (string) ($row['department_id'] ?? '');
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'department_id' => $key,
                    'department_name' => (string) ($row['department_name'] ?? 'Department'),
                    'rows' => [],
                ];
            }
            $groups[$key]['rows'][] = $row;
        }

        if (empty($_SESSION['long_absent_csrf'])) {
            $_SESSION['long_absent_csrf'] = bin2hex(random_bytes(16));
        }

        $departments = [];
        if ($locked === '') {
            $departments = $this->model('DepartmentModel')->getAll();
        }

        return $this->view('students/long-absent', [
            'title' => 'Long absent students',
            'page' => 'students-long-absent',
            'groups' => array_values($groups),
            'totalStudents' => count($rows),
            'departments' => $departments,
            'academicYears' => $studentModel->getAcademicYears(),
            'departmentId' => $departmentId === '__none__' ? '' : $departmentId,
            'academicYear' => $academicYear,
            'courseMode' => $courseMode,
            'departmentLocked' => $locked !== '',
            'canBulkInactive' => $this->canBulkInactiveStudents(),
            'csrfToken' => (string) $_SESSION['long_absent_csrf'],
        ]);
    }

    /**
     * Mark the selected long-absent students Inactive and set enrolment to Long Absent.
     */
    public function bulkInactiveLongAbsent()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (isset($_SESSION['user_table']) && $_SESSION['user_table'] === 'student') {
            $this->redirect('student/dashboard');
            return;
        }
        if (!$this->requireModule('students', 'view')) {
            return;
        }
        $locked = $this->longAbsentDepartmentScope();
        $departmentId = $locked !== '' ? $locked : trim((string) $this->post('department_id', ''));
        $academicYear = $this->longAbsentAcademicYear((string) $this->post('academic_year', ''));
        $courseMode = $this->longAbsentCourseMode((string) $this->post('course_mode', ''));
        $back = $this->longAbsentBackUrl($departmentId, $academicYear, $courseMode);

        if (!$this->canBulkInactiveStudents()) {
            $_SESSION['error'] = 'Only ADM, SAO, and the Director can mark these students inactive.';
            $this->redirect($back);
            return;
        }

        $sent = (string) $this->post('csrf_token', '');
        $known = (string) ($_SESSION['long_absent_csrf'] ?? '');
        $_SESSION['long_absent_csrf'] = bin2hex(random_bytes(16));
        if ($known === '' || !hash_equals($known, $sent)) {
            $_SESSION['error'] = 'The page expired. Open the list again and choose the students.';
            $this->redirect($back);
            return;
        }

        $posted = $this->post('student_ids', []);
        if (!is_array($posted)) {
            $posted = [];
        }
        $wanted = [];
        foreach ($posted as $id) {
            $id = trim((string) $id);
            if ($id !== '' && strlen($id) <= 50) {
                $wanted[$id] = true;
            }
            if (count($wanted) >= 400) {
                break;
            }
        }
        if ($wanted === []) {
            $_SESSION['error'] = 'Select at least one student.';
            $this->redirect($back);
            return;
        }

        $studentModel = $this->model('StudentModel');
        $rows = $departmentId === '__none__' ? [] : $studentModel->findContinuouslyAbsent($departmentId, 2, $academicYear, $courseMode);
        $eligible = [];
        foreach ($rows as $row) {
            $eligible[(string) $row['student_id']] = $row;
        }

        $changedBy = (string) ($_SESSION['user_name'] ?? $_SESSION['user_id'] ?? 'staff');
        $done = 0;
        $skipped = 0;
        foreach (array_keys($wanted) as $id) {
            if (!isset($eligible[$id])) {
                $skipped++;
                continue;
            }
            $row = $eligible[$id];
            $ok = $studentModel->inactivateForLongAbsence(
                $id,
                (string) ($row['course_id'] ?? ''),
                (string) ($row['academic_year'] ?? ''),
                (string) ($row['student_enroll_status'] ?? 'Following'),
                $changedBy
            );
            if ($ok) {
                $done++;
            } else {
                $skipped++;
            }
        }

        if ($done > 0) {
            $_SESSION['message'] = $done . ' student' . ($done === 1 ? '' : 's') . ' marked inactive. Enrolment is now Long Absent, and they cannot sign in.';
            if ($skipped > 0) {
                $_SESSION['message'] .= ' ' . $skipped . ' could not be updated.';
            }
        } else {
            $_SESSION['error'] = 'No student was updated. The list may have changed. Refresh and try again.';
        }
        $this->redirect($back);
    }
}

