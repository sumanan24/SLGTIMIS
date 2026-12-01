<?php
/**
 * Student Dashboard Controller
 */

class StudentDashboardController extends Controller {
    
    public function index() {
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        // Check if user is a student - prevent non-students from accessing
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied. This dashboard is only available for students.';
            // Redirect to appropriate dashboard based on user type
            require_once BASE_PATH . '/models/UserModel.php';
            $userModel = new UserModel();
            if ($userModel->isHOD($_SESSION['user_id'])) {
                $this->redirect('hod/dashboard');
            } else {
                $this->redirect('dashboard');
            }
            return;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        $dashUserModel = new UserModel();
        if ($dashUserModel->mustChangePassword((int) $_SESSION['user_id'])) {
            $this->redirect('student/change-password');
            return;
        }

        $studentModel = $this->model('StudentModel');
        $studentModel->addStudentRulesAcknowledgedAtColumnIfNotExists();
        $attendanceModel = $this->model('AttendanceModel');
        $enrollmentModel = $this->model('StudentEnrollmentModel');
        $roomAllocationModel = $this->model('RoomAllocationModel');
        
        // Get current student
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $studentId = (new AdmissionRegistrationService())->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
        if ($studentId) {
            $_SESSION['user_name'] = $studentId;
        }
        $student = $studentId ? $studentModel->find($studentId) : null;
        
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('logout');
            return;
        }
        
        // Get current enrollment
        $currentEnrollment = $enrollmentModel->getCurrentEnrollment($studentId);

        $currentGroup = null;
        try {
            $db = Database::getInstance();
            $gStmt = $db->prepare("SELECT g.`name`, g.`academic_year`, g.`course_id`
                FROM `group_students` gs
                INNER JOIN `groups` g ON g.`id` = gs.`group_id`
                WHERE gs.`student_id` = ? AND gs.`status` = 'active'
                ORDER BY gs.`enrolled_at` DESC LIMIT 1");
            if ($gStmt) {
                $gStmt->bind_param('s', $studentId);
                $gStmt->execute();
                $currentGroup = $gStmt->get_result()->fetch_assoc() ?: null;
            }
        } catch (Throwable $e) {
            $currentGroup = null;
        }
        
        // Get hostel allocation
        $hostelAllocation = $roomAllocationModel->getActiveByStudentId($studentId);
        
        // Get active roommates (other active allocations in same room)
        $roommates = [];
        if (!empty($hostelAllocation) && !empty($hostelAllocation['room_id'])) {
            $roomAllocations = $roomAllocationModel->getByRoomId($hostelAllocation['room_id'], ['status' => 'active']);
            if (!empty($roomAllocations)) {
                foreach ($roomAllocations as $a) {
                    if (!empty($a['student_id']) && $a['student_id'] !== $studentId) {
                        $roommates[] = $a;
                    }
                }
            }
        }
        
        // Attendance: fingerprint (In–Out > 7h) + manual marks for current month
        $currentMonth = date('Y-m');
        require_once BASE_PATH . '/helpers/StudentAttendanceCalendarHelper.php';
        $attPack = StudentAttendanceCalendarHelper::buildMonth((string) $studentId, $currentMonth, $attendanceModel);
        $attendanceDayMap = $attPack['day_map'];
        $stats = $attPack['stats'];
        $totalDays = (int) ($stats['totalDays'] ?? 0);
        $presentDays = (int) ($stats['presentDays'] ?? 0);
        $absentDays = (int) ($stats['absentDays'] ?? 0);
        $holidayDays = (int) ($stats['holidayDays'] ?? 0);
        $attendancePercentage = (float) ($stats['attendancePercentage'] ?? 0);

        // Legacy int map for any older view bits (1/0/-1)
        $attendanceRecords = [];
        foreach ($attendanceDayMap as $date => $cell) {
            $st = $cell['status'] ?? null;
            if ($st === 'present') {
                $attendanceRecords[$date] = 1;
            } elseif ($st === 'absent') {
                $attendanceRecords[$date] = 0;
            } elseif ($st === 'holiday') {
                $attendanceRecords[$date] = -1;
            }
        }
        $recentAttendance = array_slice($attendanceRecords, -10, 10, true);

        $nosync = (string) ($_GET['nosync'] ?? '') === '1';
        $lastPortalSync = (int) ($_SESSION['student_portal_last_quick_sync'] ?? 0);
        $autoQuickSync = !$nosync && ($lastPortalSync === 0 || (time() - $lastPortalSync) >= 300);
        
        // Get payment info
        $recentPayments = [];
        $busSeasonPayments = [];
        try {
            // Generic/hostel/other payments from finance system
            $paymentModel = $this->model('PaymentModel');
            $recentPayments = $paymentModel->getPaymentsByStudent($studentId, 1, 5);
        } catch (Exception $e) {
            // Ignore and leave empty
        }
        
        try {
            // Bus season payments (season ticket collections)
            $busSeasonModel = $this->model('BusSeasonRequestModel');
            $busSeasonModel->ensureTableStructure();
            $busSeasonPayments = $busSeasonModel->getAllPaymentsByStudentId($studentId);
        } catch (Exception $e) {
            // Ignore and leave empty
        }
        
        // Check if student has accepted code of conduct
        $hasAcceptedConduct = !empty($student['student_conduct_accepted_at']);
        
        $data = [
            'title' => 'Student Dashboard',
            'page' => 'student-dashboard',
            'student' => $student,
            'currentEnrollment' => $currentEnrollment,
            'currentGroup' => $currentGroup,
            'hostelAllocation' => $hostelAllocation,
            'roommates' => $roommates,
            'attendanceRecords' => $attendanceRecords,
            'attendanceDayMap' => $attendanceDayMap,
            'totalDays' => $totalDays,
            'presentDays' => $presentDays,
            'absentDays' => $absentDays,
            'holidayDays' => $holidayDays,
            'attendancePercentage' => $attendancePercentage,
            'currentMonth' => $currentMonth,
            'recentAttendance' => $recentAttendance,
            'recentPayments' => $recentPayments,
            'busSeasonPayments' => $busSeasonPayments,
            'hasAcceptedConduct' => $hasAcceptedConduct,
            'studentNotices' => array_slice($this->studentHandbook()['notices'] ?? [], 0, 3),
            'autoQuickSync' => $autoQuickSync,
            'quickSyncUrl' => rtrim(APP_URL, '/') . '/student/attendance/quick-sync',
            'canAccessForms' => $this->studentCanAccessForms((string) $studentId),
            'rulesAcknowledgedAt' => $this->rulesAcknowledgedAt($student),
            'rulesOpened' => $this->rulesOpenedKeys(),
            'rulesDocuments' => $this->rulesDocumentsForView(),
        ];
        
        return $this->view('student/dashboard', $data);
    }

    /**
     * Student portal: pull today's punches from the 3 readers only
     * (172.16.0.29, .28, .27) — not MAIN. Chunk 0..2.
     */
    public function quickSyncToday() {
        if (!$this->requireStudentAccess()) {
            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $jsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        $respond = static function (array $payload, int $code = 200) use ($jsonFlags): void {
            // Must exit: index.php treats a null return as HTTP 500 HTML and corrupts JSON.
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            http_response_code($code);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            $out = json_encode($payload, $jsonFlags);
            echo $out !== false ? $out : '{"success":false,"ok":false,"done":true,"message":"JSON encode failed"}';
            exit;
        };

        $last = (int) ($_SESSION['student_portal_last_quick_sync'] ?? 0);
        $chunk = (int) ($this->get('chunk', $this->post('chunk', 0)));
        $chunk = max(0, min(2, $chunk));
        // Soft throttle: at most one full run every 45s (chunk 0 starts a run)
        if ($chunk === 0 && $last > 0 && (time() - $last) < 45) {
            $respond([
                'success' => true,
                'ok' => true,
                'done' => true,
                'chunk' => 0,
                'next_chunk' => 0,
                'total' => 3,
                'skipped' => true,
                'message' => 'Synced recently — calendar already up to date',
                'summary' => 'Synced recently — calendar already up to date',
            ]);
        }

        @set_time_limit(40);
        try {
            require_once BASE_PATH . '/core/StudentDeviceAttendanceSyncService.php';
            $svc = new StudentDeviceAttendanceSyncService();
            // Short timeout so offline readers fail fast (LAN devices should answer quickly).
            $row = $svc->syncTodayReadersChunk($chunk, 12);

            if ($chunk === 0) {
                $_SESSION['student_portal_quick_run'] = [
                    'started_at' => date('Y-m-d H:i:s'),
                    'saved' => 0,
                    'retrieved' => 0,
                    'online' => 0,
                ];
            }
            $run = $_SESSION['student_portal_quick_run'] ?? [
                'started_at' => date('Y-m-d H:i:s'),
                'saved' => 0,
                'retrieved' => 0,
                'online' => 0,
            ];
            if (empty($row['skipped'])) {
                $run['saved'] += (int) ($row['saved'] ?? 0);
                $run['retrieved'] += (int) ($row['records_retrieved'] ?? 0);
                if (!empty($row['ok'])) {
                    $run['online']++;
                }
            }
            $_SESSION['student_portal_quick_run'] = $run;

            if (!empty($row['done'])) {
                $_SESSION['student_portal_last_quick_sync'] = time();
                $row['run'] = $run;
                $online = (int) $run['online'];
                if ($online === 0) {
                    $row['summary'] = 'No readers reachable (.29 / .28 / .27). Check LAN connection to fingerprint devices.';
                } else {
                    $row['summary'] = sprintf(
                        'Today sync done — %d/3 reader(s) OK (.29/.28/.27), retrieved %d, saved %d',
                        $online,
                        (int) $run['retrieved'],
                        (int) $run['saved']
                    );
                }
            }

            $respond(['success' => true] + $row);
        } catch (Throwable $e) {
            error_log('[student quick-sync] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $respond([
                'success' => false,
                'ok' => false,
                'done' => true,
                'message' => 'Quick sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Forms available to logged-in students (PDF filled from student profile).
     * Restricted to academic year 2026/2027 enrollments only.
     */
    public function forms() {
        if (!$this->requireStudentAccess()) {
            return;
        }

        $studentId = $this->resolvePortalStudentId();
        if ($studentId === '' || !$this->studentCanAccessForms($studentId)) {
            $_SESSION['error'] = 'Forms are only available for academic year 2026/2027 students.';
            $this->redirect('student/dashboard');
            return;
        }

        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('student/dashboard');
            return;
        }

        require_once BASE_PATH . '/helpers/CallingLetterPdfHelper.php';
        $isNorthern = CallingLetterPdfHelper::isNorthernProvince((string) ($student['student_provice'] ?? ''));
        $dl = rtrim(APP_URL, '/') . '/student/forms/download?form=';

        // Family Income for all; Northern → Bus Season; other provinces → Hostel.
        // Student Confirmation Letter is hidden from this page.
        $forms = [
            [
                'key' => 'family-income',
                'title' => 'Family Income Confirmation',
                'icon' => 'fa-file-signature',
                'action_label' => 'Download PDF',
                'url' => $dl . 'family-income',
            ],
        ];
        if ($isNorthern) {
            $forms[] = [
                'key' => 'bus-season-request',
                'title' => 'Bus Season Request Form',
                'icon' => 'fa-bus',
                'action_label' => 'Download PDF',
                'url' => $dl . 'bus-season-request',
            ];
        } else {
            $forms[] = [
                'key' => 'hostel-request',
                'title' => 'Hostel Request Form',
                'icon' => 'fa-bed',
                'action_label' => 'Download PDF',
                'url' => $dl . 'hostel-request',
            ];
        }

        return $this->view('student/forms', [
            'title' => 'Forms',
            'page' => 'student-forms',
            'forms' => $forms,
        ]);
    }

    /**
     * Download application form PDF filled from the logged-in student record.
     * Restricted to academic year 2026/2027 enrollments only.
     */
    public function downloadForm() {
        if (!$this->requireStudentAccess()) {
            return;
        }

        $studentId = $this->resolvePortalStudentId();
        if ($studentId === '' || !$this->studentCanAccessForms($studentId)) {
            $_SESSION['error'] = 'Forms are only available for academic year 2026/2027 students.';
            $this->redirect('student/dashboard');
            return;
        }

        $form = strtolower(trim((string) $this->get('form', '')));
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('student/forms');
            return;
        }

        require_once BASE_PATH . '/helpers/CallingLetterPdfHelper.php';
        $isNorthern = CallingLetterPdfHelper::isNorthernProvince((string) ($student['student_provice'] ?? ''));
        $sharedForms = [
            'family-income',
        ];
        $provinceForm = $isNorthern ? 'bus-season-request' : 'hostel-request';
        $allowed = array_merge($sharedForms, [$provinceForm]);
        if (!in_array($form, $allowed, true)) {
            $this->redirect('student/forms');
            return;
        }

        $enrollment = null;
        try {
            $enrollmentModel = $this->model('StudentEnrollmentModel');
            $enrollment = $enrollmentModel->getCurrentEnrollment($studentId)
                ?: $enrollmentModel->getLatestEnrollment($studentId);
        } catch (Throwable $e) {
            $enrollment = null;
        }
        if ($enrollment === false) {
            $enrollment = null;
        }

        $confirmationForms = [
            'student-confirmation',
            'confirmation',
            'confirmation-letter',
            'calling-letter',
            'student-application',
            'application',
        ];
        if (in_array($form, $confirmationForms, true)) {
            $this->streamStudentConfirmationLetter($student, is_array($enrollment) ? $enrollment : null);
            return;
        }

        require_once BASE_PATH . '/helpers/StudentSampleFormsPdfHelper.php';
        $application = StudentSampleFormsPdfHelper::findApplicationForStudent($student);

        if ($form === 'family-income') {
            StudentSampleFormsPdfHelper::streamFamilyIncomeForm(true, $student, $enrollment, $application);
            return;
        }

        if ($form === 'hostel-request') {
            $allocation = null;
            try {
                $roomAllocationModel = $this->model('RoomAllocationModel');
                $row = $roomAllocationModel->getActiveByStudentId($studentId);
                $allocation = is_array($row) ? $row : null;
            } catch (Throwable $e) {
                $allocation = null;
            }
            StudentSampleFormsPdfHelper::streamHostelRequestForm(true, $student, $enrollment, $application, $allocation);
            return;
        }

        if ($form === 'bus-season-request') {
            $latest = null;
            try {
                $busSeasonModel = $this->model('BusSeasonRequestModel');
                $rows = $busSeasonModel->getByStudentId($studentId);
                if (is_array($rows) && isset($rows[0]) && is_array($rows[0])) {
                    $latest = $rows[0];
                }
            } catch (Throwable $e) {
                $latest = null;
            }
            StudentSampleFormsPdfHelper::streamBusSeasonRequestForm(true, $student, $enrollment, $application, $latest);
            return;
        }

        $this->redirect('student/forms');
    }

    public function notices() {
        if (!$this->requireStudentAccess()) {
            return;
        }
        $handbook = $this->studentHandbook();
        return $this->view('student/notices', [
            'title' => 'SLGTI notices and rules',
            'page' => 'student-notices',
            'notices' => $handbook['notices'] ?? [],
            'codeOfConduct' => $handbook['code_of_conduct'] ?? [],
            'commonRules' => $handbook['common_rules'] ?? [],
        ]);
    }

    private function studentHandbook(): array {
        $file = BASE_PATH . '/config/slgti_student_notices.php';
        if (!is_file($file)) {
            return ['notices' => [], 'code_of_conduct' => [], 'common_rules' => []];
        }
        $data = require $file;
        return is_array($data) ? $data : ['notices' => [], 'code_of_conduct' => [], 'common_rules' => []];
    }

    /**
     * Stream the official confirmation letter for the logged-in student.
     * Template is chosen from NVQ level (04/05) and province (Northern / Other).
     *
     * @param array<string,mixed> $student
     * @param array<string,mixed>|null $enrollment
     */
    private function streamStudentConfirmationLetter(array $student, ?array $enrollment): void {
        require_once BASE_PATH . '/helpers/CallingLetterPdfHelper.php';

        $clean = static function ($v): string {
            return trim(preg_replace('/\s+/u', ' ', (string) ($v ?? '')) ?? '');
        };

        $nvqRaw = (string) ($enrollment['course_nvq_level'] ?? '');
        $province = (string) ($student['student_provice'] ?? '');
        $templateKey = CallingLetterPdfHelper::resolveTemplateKeyForStudent($nvqRaw, $province);
        if ($templateKey === null) {
            $_SESSION['error'] = 'Confirmation letter is available for NVQ Level 04 and 05 students only. Your course level could not be matched.';
            $this->redirect('student/forms');
            return;
        }

        if (!is_file(CallingLetterPdfHelper::templatePath($templateKey))) {
            $_SESSION['error'] = 'Confirmation letter template is missing for ' . CallingLetterPdfHelper::labelForTemplate($templateKey) . '.';
            $this->redirect('student/forms');
            return;
        }

        $name = $clean($student['student_fullname'] ?? '');
        $name = preg_replace('/^(Mr|Ms|Mrs|Miss|Dr)\.?\s+/iu', '', $name) ?? $name;
        $name = $clean($name);

        $addressLines = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($student['student_address'] ?? '')) as $part) {
            $part = $clean($part);
            if ($part !== '') {
                $addressLines[] = $part;
            }
        }
        $district = $clean($student['student_district'] ?? '');
        $zip = $clean($student['student_zip'] ?? '');
        $tail = trim($district . ($zip !== '' ? ' ' . $zip : ''));
        if ($tail !== '') {
            $addressLines[] = $tail;
        }
        if (count($addressLines) > 2) {
            $addressLines = [
                $addressLines[0],
                implode(', ', array_slice($addressLines, 1)),
            ];
        }

        $nvqLevel = CallingLetterPdfHelper::nvqLevelForTemplate($templateKey);
        $row = [
            'name' => $name,
            'address_lines' => $addressLines,
            'department' => $clean($enrollment['department_name'] ?? ''),
            'course' => $clean($enrollment['course_name'] ?? ''),
            'nvq_level' => $nvqLevel,
        ];

        $studentIdSafe = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($student['student_id'] ?? 'student'));
        $filename = 'confirmation_letter_' . strtoupper($templateKey) . '_' . $studentIdSafe . '.pdf';

        session_write_close();
        try {
            $bytes = CallingLetterPdfHelper::buildSingleStudentPdfBytes($row, $templateKey);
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
            $_SESSION['error'] = 'Could not build confirmation letter: ' . $ex->getMessage();
            $this->redirect('student/forms');
        }
    }

    /**
     * Official student rules PDFs. Keys are the only values accepted from the request.
     *
     * @return array<string, array{file: string, title: string, description: string}>
     */
    private function studentRulesDocuments(): array {
        return [
            'conduct' => [
                'file' => 'STUDENT CODE OF CONDUCT AND HONOR.pdf',
                'title' => 'Student Code of Conduct and Honor',
                'description' => 'Student behaviour, discipline and responsibilities.',
            ],
            'dormitory' => [
                'file' => 'STUDENT DORMITORY AGREEMENT.pdf',
                'title' => 'Student Dormitory Agreement',
                'description' => 'Hostel regulations and accommodation conditions.',
            ],
            'training' => [
                'file' => 'GUIDELINES FOR THE TRAINING.pdf',
                'title' => 'Guidelines for the Training',
                'description' => 'Training procedures and institutional guidelines.',
            ],
        ];
    }

    /**
     * @return list<array{key: string, file: string, title: string, description: string, available: bool}>
     */
    private function rulesDocumentsForView(): array {
        $out = [];
        foreach ($this->studentRulesDocuments() as $key => $doc) {
            $doc['key'] = $key;
            $doc['available'] = $this->rulesDocumentPath($key) !== null;
            $out[] = $doc;
        }
        return $out;
    }

    private function rulesDocumentPath(string $key): ?string {
        $docs = $this->studentRulesDocuments();
        if (!isset($docs[$key])) {
            return null;
        }
        $path = BASE_PATH . '/assets/document/' . $docs[$key]['file'];
        return is_file($path) ? $path : null;
    }

    /**
     * @param array<string, mixed> $student
     */
    private function rulesAcknowledgedAt(array $student): string {
        $at = trim((string) ($student['student_rules_acknowledged_at'] ?? ''));
        if ($at === '' || $at === '0000-00-00 00:00:00' || $at === '0000-00-00') {
            return '';
        }
        return $at;
    }

    /**
     * @return list<string>
     */
    private function rulesOpenedKeys(): array {
        $opened = $_SESSION['student_rules_opened'] ?? [];
        if (!is_array($opened)) {
            return [];
        }
        $keys = [];
        foreach (array_keys($this->studentRulesDocuments()) as $key) {
            if (!empty($opened[$key])) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    private function markRulesDocumentOpened(string $key): void {
        if (!isset($this->studentRulesDocuments()[$key])) {
            return;
        }
        if (!isset($_SESSION['student_rules_opened']) || !is_array($_SESSION['student_rules_opened'])) {
            $_SESSION['student_rules_opened'] = [];
        }
        $_SESSION['student_rules_opened'][$key] = date('Y-m-d H:i:s');
    }

    /**
     * Stream one rules PDF to the logged-in student. Direct file URLs are blocked.
     */
    public function rulesDocument() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        if (($_SESSION['user_table'] ?? '') !== 'student') {
            $_SESSION['error'] = 'Access denied. This section is only available for students.';
            $this->redirect('dashboard');
            return;
        }

        $key = trim((string) $this->get('doc', ''));
        $docs = $this->studentRulesDocuments();
        $path = $this->rulesDocumentPath($key);
        if (!isset($docs[$key]) || $path === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'This document is not available.';
            exit;
        }

        $this->markRulesDocumentOpened($key);
        session_write_close();
        $download = (string) $this->get('download', '') === '1';
        $filename = str_replace(['"', "\r", "\n"], '', $docs[$key]['file']);
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    /**
     * Record one acknowledgement for the logged-in student after all three PDFs were opened.
     */
    public function acknowledgeRules() {
        if (!isset($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        if (($_SESSION['user_table'] ?? '') !== 'student') {
            $this->json(['success' => false, 'error' => 'Access denied. Only students can acknowledge these guidelines.'], 403);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['success' => false, 'error' => 'Invalid request method'], 405);
        }
        if ((string) $this->post('confirmed', '') !== '1') {
            $this->json(['success' => false, 'error' => 'Confirm that you have read and understood the documents.'], 422);
        }

        $required = array_keys($this->studentRulesDocuments());
        $opened = $this->rulesOpenedKeys();
        $missing = array_values(array_diff($required, $opened));
        if ($missing !== []) {
            $this->json(['success' => false, 'error' => 'Open each document before acknowledging.'], 422);
        }

        $studentId = $this->resolvePortalStudentId();
        $studentModel = $this->model('StudentModel');
        $studentModel->addStudentRulesAcknowledgedAtColumnIfNotExists();
        $student = $studentId !== '' ? $studentModel->find($studentId) : null;
        if (!$student) {
            $this->json(['success' => false, 'error' => 'Student record not found.'], 404);
        }

        $existing = $this->rulesAcknowledgedAt($student);
        if ($existing !== '') {
            $this->json([
                'success' => true,
                'already' => true,
                'message' => 'You have already acknowledged the student rules and guidelines.',
                'acknowledged_at' => $existing,
            ]);
        }

        $now = date('Y-m-d H:i:s');
        $saved = $studentModel->updateStudent($studentId, [
            'student_rules_acknowledged_at' => $now,
        ]);
        if (!$saved) {
            error_log('acknowledgeRules failed for ' . $studentId . ': ' . $studentModel->getLastSqlError());
            $this->json(['success' => false, 'error' => 'Could not save your acknowledgement. Please try again.'], 500);
        }

        $this->json([
            'success' => true,
            'already' => false,
            'message' => 'Student rules and guidelines acknowledged.',
            'acknowledged_at' => $now,
        ]);
    }

    /**
     * @return bool
     */
    private function requireStudentAccess(): bool {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied. This section is only available for students.';
            require_once BASE_PATH . '/models/UserModel.php';
            $userModel = new UserModel();
            if ($userModel->isHOD($_SESSION['user_id'])) {
                $this->redirect('hod/dashboard');
            } else {
                $this->redirect('dashboard');
            }
            return false;
        }
        return true;
    }

    /** Academic year allowed to use student portal Forms. */
    private const FORMS_ALLOWED_ACADEMIC_YEAR = '2026/2027';

    private function resolvePortalStudentId(): string {
        require_once BASE_PATH . '/helpers/AdmissionRegistrationService.php';
        $studentId = (new AdmissionRegistrationService())->resolveStudentPortalId((string) ($_SESSION['user_name'] ?? ''));
        if ($studentId) {
            $_SESSION['user_name'] = $studentId;
        }
        return trim((string) ($studentId ?: ($_SESSION['user_name'] ?? '')));
    }

    /**
     * Forms are limited to students enrolled in academic year 2026/2027.
     */
    private function studentCanAccessForms(string $studentId): bool {
        $studentId = trim($studentId);
        if ($studentId === '') {
            return false;
        }
        try {
            $enrollmentModel = $this->model('StudentEnrollmentModel');
            $enrollment = $enrollmentModel->getCurrentEnrollment($studentId)
                ?: $enrollmentModel->getLatestEnrollment($studentId);
        } catch (Throwable $e) {
            return false;
        }
        if (!is_array($enrollment)) {
            return false;
        }
        return $this->normalizeAcademicYear((string) ($enrollment['academic_year'] ?? ''))
            === $this->normalizeAcademicYear(self::FORMS_ALLOWED_ACADEMIC_YEAR);
    }

    private function normalizeAcademicYear(string $year): string {
        $year = strtoupper(trim($year));
        $year = str_replace(['–', '—', '-', ' '], '/', $year);
        $year = preg_replace('#/+#', '/', $year) ?? $year;
        return trim($year, '/');
    }

    /**
     * Detailed payments page for students
     */
    public function payments() {
        // Same auth + role checks as index
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return;
        }
        
        if (!isset($_SESSION['user_table']) || $_SESSION['user_table'] !== 'student') {
            $_SESSION['error'] = 'Access denied. This section is only available for students.';
            require_once BASE_PATH . '/models/UserModel.php';
            $userModel = new UserModel();
            if ($userModel->isHOD($_SESSION['user_id'])) {
                $this->redirect('hod/dashboard');
            } else {
                $this->redirect('dashboard');
            }
            return;
        }
        
        $studentId = $_SESSION['user_name'];
        $studentModel = $this->model('StudentModel');
        $student = $studentModel->find($studentId);
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('logout');
            return;
        }
        
        // Load all payments
        $hostelAndOther = [];
        $busSeasonPayments = [];
        try {
            $paymentModel = $this->model('PaymentModel');
            $hostelAndOther = $paymentModel->getByStudentId($studentId);
        } catch (Exception $e) {
        }
        
        try {
            $busSeasonModel = $this->model('BusSeasonRequestModel');
            $busSeasonModel->ensureTableStructure();
            $busSeasonPayments = $busSeasonModel->getAllPaymentsByStudentId($studentId);
        } catch (Exception $e) {
        }
        
        $data = [
            'title' => 'My Payments',
            'page' => 'student-dashboard',
            'student' => $student,
            'hostelPayments' => $hostelAndOther,
            'busSeasonPayments' => $busSeasonPayments,
        ];
        
        return $this->view('student/payments', $data);
    }
}
