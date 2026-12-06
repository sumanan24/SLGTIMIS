<?php
/**
 * Group Controller
 */

class GroupController extends Controller {
    
    /**
     * Check if user has group access (HOD, IN1–IN3, ADM, assigned department heads)
     * Department-scoped users only see their own department; ADM/Admin see all.
     */
    private function checkGroupAccess() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
            return false;
        }
        
        require_once BASE_PATH . '/models/UserModel.php';
        $userModel = new UserModel();
        $userRole = $userModel->getUserRole($_SESSION['user_id']);
        $isAdmin = $userModel->isAdmin($_SESSION['user_id']);
        
        $allowedRoles = ['HOD', 'IN1', 'IN2', 'IN3', 'ADM'];
        $hasAccess = in_array($userRole, $allowedRoles, true)
            || $isAdmin
            || $userModel->isAssignedDepartmentHead((int) $_SESSION['user_id']);
        
        if (!$hasAccess) {
            $_SESSION['error'] = 'Access denied. Only HOD, instructors, ADM, or assigned department heads can manage groups.';
            $this->redirect('dashboard');
            return false;
        }

        // Department-scoped users need a department; otherwise they would see every department
        if (!$this->requireDepartmentAssigned('dashboard')) {
            return false;
        }
        
        return true;
    }
    
    /**
     * List all groups
     */
    public function index() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        $groupModel = $this->model('GroupModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        $studentModel = $this->model('StudentModel');
        $userDepartmentId = $this->getUserDepartment();
        $lockDepartment = $userDepartmentId !== null && $userDepartmentId !== '';

        $departmentId = $lockDepartment ? (string) $userDepartmentId : trim((string) $this->get('department_id', ''));
        $courseId = trim((string) $this->get('course_id', ''));
        $academicYear = trim((string) $this->get('academic_year', ''));
        $status = trim((string) $this->get('status', ''));
        $search = trim((string) $this->get('q', ''));
        if (!preg_match('/^\d{4}\/\d{4}$/', $academicYear)) {
            $academicYear = '';
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }
        if (strlen($search) > 80) {
            $search = function_exists('mb_substr') ? mb_substr($search, 0, 80) : substr($search, 0, 80);
        }

        $groups = $groupModel->getAllWithDetails(
            $departmentId !== '' ? $departmentId : null,
            $courseId !== '' ? $courseId : null,
            [
                'academic_year' => $academicYear,
                'status' => $status,
                'search' => $search,
            ]
        );

        if ($lockDepartment) {
            $dept = $departmentModel->getById($userDepartmentId);
            $departments = $dept ? [$dept] : [];
        } else {
            $departments = $departmentModel->getAll();
        }
        $courseFilters = $departmentId !== '' ? ['department_id' => $departmentId] : [];
        $courses = $courseModel->getCoursesWithDepartment($courseFilters);
        
        $data = [
            'title' => 'Student Groups',
            'page' => 'groups',
            'groups' => $groups,
            'departments' => $departments,
            'courses' => $courses,
            'academicYears' => $studentModel->getAcademicYears(),
            'lockDepartment' => $lockDepartment,
            'filters' => [
                'department_id' => $departmentId,
                'course_id' => $courseId,
                'academic_year' => $academicYear,
                'status' => $status,
                'q' => $search,
            ],
            'message' => $_SESSION['message'] ?? null,
            'error' => $_SESSION['error'] ?? null
        ];
        
        unset($_SESSION['message'], $_SESSION['error']);
        return $this->view('groups/index', $data);
    }
    
    /**
     * Create new group
     */
    public function create() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        $studentModel = $this->model('StudentModel');
        $groupModel = $this->model('GroupModel');
        
        $departmentId = $this->getUserDepartment();
        
        // Get departments (only user's department for HOD/IN1/IN2/IN3, all for ADM)
        if ($departmentId) {
            $dept = $departmentModel->getById($departmentId);
            $departments = $dept ? [$dept] : [];
        } else {
            $departments = $departmentModel->getAll();
        }
        
        // Get academic years
        $academicYears = $studentModel->getAcademicYears();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($this->post('name', ''));
            $courseId = trim($this->post('course_id', ''));
            $academicYear = trim($this->post('academic_year', ''));
            $status = trim($this->post('status', 'active'));
            $courseVersion = (int) $this->post('course_version', 0);
            
            $createReturnQs = '';
            if ($courseId !== '') {
                $createReturnQs = '?course_id=' . urlencode($courseId) . '&course_version=' . urlencode((string) $courseVersion);
            }

            // Validation
            if (empty($name)) {
                $_SESSION['error'] = 'Group name is required.';
                $this->redirect('groups/create' . $createReturnQs);
                return;
            }
            
            if (empty($courseId)) {
                $_SESSION['error'] = 'Course is required.';
                $this->redirect('groups/create');
                return;
            }
            
            if (empty($academicYear)) {
                $_SESSION['error'] = 'Academic year is required.';
                $this->redirect('groups/create' . $createReturnQs);
                return;
            }

            $allowedVersions = $this->versionNumbersForCourse($courseModel, $courseId);
            if (!in_array($courseVersion, $allowedVersions, true)) {
                $_SESSION['error'] = 'Select a valid course version.';
                $this->redirect('groups/create' . $createReturnQs);
                return;
            }
            
            // Verify course belongs to user's department (if not ADM)
            if ($departmentId) {
                $course = $courseModel->getById($courseId);
                if (!$course || $course['department_id'] !== $departmentId) {
                    $_SESSION['error'] = 'Access denied. You can only create groups for courses in your department.';
                    $this->redirect('groups');
                    return;
                }
            }
            
            // Group code, batch, and instructor are left empty at create time.
            $groupData = [
                'name' => $name,
                'course_id' => $courseId,
                'course_version' => $courseVersion,
                'academic_year' => $academicYear,
                'status' => $status === 'inactive' ? 'inactive' : 'active',
                'created_by' => $_SESSION['user_name'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $groupId = $groupModel->createGroup($groupData);
            
            if ($groupId) {
                $_SESSION['message'] = 'Group created successfully.';
                $this->redirect('groups/show?id=' . $groupId);
            } else {
                $_SESSION['error'] = 'Failed to create group.';
                $this->redirect('groups/create' . $createReturnQs);
            }
        } else {
            $preCourseId = trim((string) $this->get('course_id', ''));
            $preVersionRaw = $this->get('course_version', '');
            $preVersion = $preVersionRaw === '' ? null : (int) $preVersionRaw;
            $preDepartmentId = '';
            $preCourseName = '';
            if ($preCourseId !== '') {
                $preCourse = $courseModel->getById($preCourseId);
                if ($preCourse) {
                    $preDepartmentId = (string) ($preCourse['department_id'] ?? '');
                    $preCourseName = (string) ($preCourse['course_name'] ?? $preCourseId);
                    // Department-scoped users may only prefill their own department courses
                    if ($departmentId && $preDepartmentId !== (string) $departmentId) {
                        $preCourseId = '';
                        $preVersion = null;
                        $preDepartmentId = '';
                        $preCourseName = '';
                    }
                } else {
                    $preCourseId = '';
                    $preVersion = null;
                }
            }

            $data = [
                'title' => 'Create Group',
                'page' => 'groups',
                'departments' => $departments,
                'academicYears' => $academicYears,
                'courses' => [],
                'preCourseId' => $preCourseId,
                'preCourseName' => $preCourseName,
                'preDepartmentId' => $preDepartmentId,
                'preVersion' => $preVersion,
                'error' => $_SESSION['error'] ?? null
            ];
            unset($_SESSION['error']);
            return $this->view('groups/create', $data);
        }
    }
    
    /**
     * View group details and students
     */
    public function show() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Group ID is required.';
            $this->redirect('groups');
            return;
        }
        
        $groupModel = $this->model('GroupModel');
        $group = $groupModel->getByIdWithDetails($id);
        
        if (!$group) {
            $_SESSION['error'] = 'Group not found.';
            $this->redirect('groups');
            return;
        }
        
        // Check if user can access this group (department check)
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($id, $departmentId)) {
            $_SESSION['error'] = 'Access denied. You can only view groups from your department.';
            $this->redirect('groups');
            return;
        }
        
        // Get students in the group
        $students = $groupModel->getGroupStudents($id);
        
        // Get available students for adding
        $availableStudents = [];
        if (!empty($group['course_id']) && !empty($group['academic_year'])) {
            $availableStudents = $groupModel->getAvailableStudents(
                $group['course_id'],
                $group['academic_year'],
                $id,
                isset($group['course_version']) ? (int) $group['course_version'] : 0
            );
        }
        
        if (empty($_SESSION['group_csrf'])) {
            $_SESSION['group_csrf'] = bin2hex(random_bytes(16));
        }
        $instructorName = '';
        if (!empty($group['instructor_staff_id'])) {
            $staffRow = $this->model('StaffModel')->find($group['instructor_staff_id']);
            $instructorName = $staffRow['staff_name'] ?? (string) $group['instructor_staff_id'];
        }

        $data = [
            'title' => 'Group: ' . $group['name'],
            'page' => 'groups',
            'group' => $group,
            'students' => $students,
            'availableStudents' => $availableStudents,
            'history' => $groupModel->getHistoryForGroup($id, 100),
            'transferTargets' => $groupModel->getTransferTargets($id),
            'instructorName' => $instructorName,
            'groupCsrf' => $_SESSION['group_csrf'],
            'message' => $_SESSION['message'] ?? null,
            'error' => $_SESSION['error'] ?? null
        ];
        
        unset($_SESSION['message'], $_SESSION['error']);
        return $this->view('groups/view', $data);
    }
    
    /**
     * Set every active student in one group to Following, Internship, or Completed.
     */
    public function setEnrollmentStatus() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('groups');
            return;
        }
        $id = (int) $this->post('id', 0);
        $postedStatus = trim((string) $this->post('status', ''));
        $status = in_array($postedStatus, ['Following', 'Internship', 'Completed'], true) ? $postedStatus : '';
        $back = $this->post('return', '') === 'show' ? 'groups/show?id=' . $id : $this->groupsListReturnUrl();
        if ($status === '') {
            $_SESSION['error'] = 'Choose Following, Internship, or Completed.';
            $this->redirect($back);
            return;
        }
        if ($id <= 0) {
            $_SESSION['error'] = 'Choose a group first.';
            $this->redirect('groups');
            return;
        }
        $groupModel = $this->model('GroupModel');
        if (!$groupModel->canAccessGroup($id, $this->getUserDepartment())) {
            $_SESSION['error'] = 'Access denied. You can only update groups from your department.';
            $this->redirect('groups');
            return;
        }
        $members = count($groupModel->getGroupStudents($id));
        if ($members === 0) {
            $_SESSION['error'] = 'This group has no students to update.';
            $this->redirect($back);
            return;
        }
        $updated = $groupModel->setGroupEnrollmentStatus($id, $status);
        if ($updated > 0) {
            $_SESSION['message'] = $updated . ' student' . ($updated === 1 ? '' : 's') . ' set to ' . $status . '.';
        } else {
            $_SESSION['message'] = 'Students in this group are already ' . $status . '.';
        }
        $this->redirect($back);
    }

    /**
     * Keep the groups list filters after an enrolment update.
     */
    private function groupsListReturnUrl(): string
    {
        $query = [];
        $departmentId = trim((string) $this->post('filter_department_id', ''));
        $courseId = trim((string) $this->post('filter_course_id', ''));
        $academicYear = trim((string) $this->post('filter_academic_year', ''));
        $status = trim((string) $this->post('filter_group_status', ''));
        $search = trim((string) $this->post('filter_q', ''));
        if ($departmentId !== '') {
            $query['department_id'] = $departmentId;
        }
        if ($courseId !== '') {
            $query['course_id'] = $courseId;
        }
        if (preg_match('/^\d{4}\/\d{4}$/', $academicYear)) {
            $query['academic_year'] = $academicYear;
        }
        if ($status === 'active' || $status === 'inactive') {
            $query['status'] = $status;
        }
        if ($search !== '') {
            $query['q'] = function_exists('mb_substr') ? mb_substr($search, 0, 80) : substr($search, 0, 80);
        }

        return $query === [] ? 'groups' : 'groups?' . http_build_query($query);
    }

    /**
     * Add or update one class on this group's weekly timetable.
     */
    public function saveTimetable() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('groups');
            return;
        }
        $groupId = (int) $this->post('group_id', 0);
        $back = 'groups/timetable?id=' . $groupId;
        $groupModel = $this->model('GroupModel');
        $group = $groupId > 0 ? $groupModel->getByIdWithDetails($groupId) : null;
        if (!$group || !$groupModel->canAccessGroup($groupId, $this->getUserDepartment())) {
            $_SESSION['error'] = 'Access denied. You can only update groups from your department.';
            $this->redirect('groups');
            return;
        }

        $timetable = $this->timetableModel();
        $days = GroupTimetableModel::dayNames();
        $periods = GroupTimetableModel::periods();
        $day = (int) $this->post('weekday', 0);
        $period = trim((string) $this->post('period', ''));
        $moduleId = trim((string) $this->post('module_id', ''));
        $subject = trim((string) $this->post('subject', ''));
        $staffId = trim((string) $this->post('staff_id', ''));
        $room = trim((string) $this->post('classroom', ''));
        $startDate = $this->isoDate($this->post('start_date', ''));
        $endDate = $this->isoDate($this->post('end_date', ''));
        $slotId = (int) $this->post('slot_id', 0);

        if (!isset($days[$day]) || !isset($periods[$period]) || $startDate === '' || $endDate === '' || $startDate > $endDate) {
            $_SESSION['error'] = 'Choose the day, period, and a finish date that is not before the start date.';
            $this->redirect($back);
            return;
        }
        if (strlen($subject) > 120) {
            $subject = substr($subject, 0, 120);
        }
        if (strlen($room) > 64) {
            $room = substr($room, 0, 64);
        }

        $context = $this->timetableContext($group);
        $allowedModules = [];
        foreach ($context['modules'] as $module) {
            $allowedModules[(string) $module['module_id']] = (string) ($module['module_name'] ?? $module['module_id']);
        }
        if ($moduleId !== '' && !isset($allowedModules[$moduleId])) {
            $_SESSION['error'] = 'Choose a module from this course.';
            $this->redirect($back);
            return;
        }
        if ($moduleId === '' && $subject === '') {
            $_SESSION['error'] = 'Type the class name, or choose a module.';
            $this->redirect($back);
            return;
        }
        $allowedStaff = [];
        foreach ($context['staff'] as $staff) {
            $allowedStaff[(string) $staff['staff_id']] = (string) ($staff['staff_name'] ?? $staff['staff_id']);
        }
        if ($staffId === '' || !isset($allowedStaff[$staffId])) {
            $_SESSION['error'] = 'Choose a lecturer from this department.';
            $this->redirect($back);
            return;
        }

        if ($slotId > 0 && !$timetable->findSlot($slotId, $groupId)) {
            $_SESSION['error'] = 'That class is no longer on this timetable.';
            $this->redirect($back);
            return;
        }
        $sessionType = trim((string) $this->post('session_type', 'Theory'));
        $sessionType = $sessionType === 'Practical' ? 'Practical' : 'Theory';
        $venueType = trim((string) $this->post('venue_type', ''));
        if ($venueType !== '' && !isset(GroupTimetableModel::venueTypes()[$venueType])) {
            $venueType = '';
        }
        $customStart = trim((string) $this->post('start_time', ''));
        $customEnd = trim((string) $this->post('end_time', ''));
        $startTime = '';
        $endTime = '';
        if ($customStart !== '' || $customEnd !== '') {
            require_once BASE_PATH . '/helpers/AttendanceRules.php';
            $startTime = AttendanceRules::hms($customStart);
            $endTime = AttendanceRules::hms($customEnd);
            if ($startTime === '' || $endTime === '' || $startTime >= $endTime) {
                $_SESSION['error'] = 'Enter both a start time and an end time, with the end after the start.';
                $this->redirect($back);
                return;
            }
        }

        $proposed = [
            'group_id' => $groupId,
            'weekday' => $day,
            'period' => $period,
            'module_id' => $moduleId !== '' ? $moduleId : null,
            'subject' => $subject !== '' ? $subject : null,
            'staff_id' => $staffId,
            'classroom' => $room !== '' ? $room : null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'session_type' => $sessionType,
            'venue_type' => $venueType,
        ];
        $conflicts = $timetable->findConflicts($proposed, $slotId);
        if ($conflicts) {
            $_SESSION['error'] = 'Timetable conflict: ' . implode(' ', $conflicts);
            $this->redirect($back);
            return;
        }

        $saved = $timetable->saveSlot($proposed, $slotId);
        if (!$saved) {
            $_SESSION['error'] = 'The class could not be saved.';
            $this->redirect($back);
            return;
        }
        $_SESSION['message'] = $slotId > 0 ? 'Class updated.' : 'Class added to the timetable.';
        $this->redirect($back);
    }

    /**
     * Publish all draft classes of a group (or move one class back to draft). Published classes drive
     * class attendance, the instructor diary and the student timetable.
     */
    public function publishTimetable() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('groups');
            return;
        }
        $groupId = (int) $this->post('group_id', 0);
        $groupModel = $this->model('GroupModel');
        $back = 'groups/timetable?id=' . $groupId;
        if ($groupId <= 0 || !$groupModel->canAccessGroup($groupId, $this->getUserDepartment())) {
            $_SESSION['error'] = 'Access denied. You can only update groups from your department.';
            $this->redirect('groups');
            return;
        }
        $timetable = $this->timetableModel();
        $slotId = (int) $this->post('slot_id', 0);
        if ($this->post('action', 'publish') === 'unpublish' && $slotId > 0) {
            if ($timetable->unpublishSlot($slotId, $groupId)) {
                $_SESSION['message'] = 'Class moved back to draft.';
            } else {
                $_SESSION['error'] = 'That class is no longer on this timetable.';
            }
            $this->redirect($back);
            return;
        }
        // Re-validate every draft class before it goes live.
        $problems = [];
        foreach ($timetable->listByGroup($groupId) as $slot) {
            if (($slot['publish_status'] ?? 'published') === 'published') {
                continue;
            }
            $found = $timetable->findConflicts($slot, (int) $slot['timetable_id']);
            if ($found) {
                $problems[] = implode(' ', $found);
            }
        }
        if ($problems) {
            $_SESSION['error'] = 'Resolve these conflicts before publishing: ' . implode(' | ', array_slice($problems, 0, 3));
            $this->redirect($back);
            return;
        }
        $count = $timetable->publishGroup($groupId, (string) ($_SESSION['user_name'] ?? ''));
        $_SESSION['message'] = $count > 0
            ? $count . ' class' . ($count === 1 ? '' : 'es') . ' published.'
            : 'There are no draft classes to publish.';
        $this->redirect($back);
    }

    /**
     * Remove one class from this group's timetable.
     */
    public function deleteTimetable() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('groups');
            return;
        }
        $groupId = (int) $this->post('group_id', 0);
        $slotId = (int) $this->post('slot_id', 0);
        $groupModel = $this->model('GroupModel');
        if ($groupId <= 0 || !$groupModel->canAccessGroup($groupId, $this->getUserDepartment())) {
            $_SESSION['error'] = 'Access denied. You can only update groups from your department.';
            $this->redirect('groups');
            return;
        }
        if ($this->timetableModel()->deleteSlot($slotId, $groupId)) {
            $_SESSION['message'] = 'Class removed from the timetable.';
        } else {
            $_SESSION['error'] = 'That class is no longer on this timetable.';
        }
        $this->redirect('groups/timetable?id=' . $groupId);
    }

    /**
     * Weekly class timetable for one group.
     */
    public function timetable() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        $id = (int) $this->get('id', 0);
        if ($id <= 0) {
            $_SESSION['error'] = 'Group ID is required.';
            $this->redirect('groups');
            return;
        }
        $groupModel = $this->model('GroupModel');
        $group = $groupModel->getByIdWithDetails($id);
        if (!$group) {
            $_SESSION['error'] = 'Group not found.';
            $this->redirect('groups');
            return;
        }
        if (!$groupModel->canAccessGroup($id, $this->getUserDepartment())) {
            $_SESSION['error'] = 'Access denied. You can only view groups from your department.';
            $this->redirect('groups');
            return;
        }
        $timetable = $this->timetableContext($group);
        $data = [
            'title' => 'Timetable: ' . $group['name'],
            'page' => 'groups',
            'group' => $group,
            'timetableSlots' => $timetable['slots'],
            'timetableModules' => $timetable['modules'],
            'timetableStaff' => $timetable['staff'],
            'message' => $_SESSION['message'] ?? null,
            'error' => $_SESSION['error'] ?? null,
        ];
        unset($_SESSION['message'], $_SESSION['error']);
        return $this->view('groups/timetable_page', $data);
    }

    /**
     * @return array{slots: array, modules: array, staff: array}
     */
    private function timetableContext(array $group) {
        $moduleModel = $this->model('ModuleModel');
        $modules = $moduleModel->getAllWithCourseFiltered([
            'course_id' => (string) ($group['course_id'] ?? ''),
            'course_version' => (int) ($group['course_version'] ?? 0),
        ]);
        $staff = $this->timetableModel()->listStaff((string) ($group['department_id'] ?? ''));
        return [
            'slots' => $this->timetableModel()->listByGroup((int) ($group['id'] ?? 0)),
            'modules' => $modules,
            'staff' => $staff,
        ];
    }

    private function timetableModel() {
        require_once BASE_PATH . '/models/GroupTimetableModel.php';
        return new GroupTimetableModel();
    }

    private function isoDate($value) {
        $value = trim((string) $value);
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            return '';
        }
        return $value;
    }

    /**
     * Edit group
     */
    public function edit() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Group ID is required.';
            $this->redirect('groups');
            return;
        }
        
        $groupModel = $this->model('GroupModel');
        $departmentModel = $this->model('DepartmentModel');
        $courseModel = $this->model('CourseModel');
        $studentModel = $this->model('StudentModel');
        
        $group = $groupModel->getByIdWithDetails($id);
        
        if (!$group) {
            $_SESSION['error'] = 'Group not found.';
            $this->redirect('groups');
            return;
        }
        
        // Check if user can access this group
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($id, $departmentId)) {
            $_SESSION['error'] = 'Access denied. You can only edit groups from your department.';
            $this->redirect('groups');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($this->post('name', ''));
            $status = trim($this->post('status', 'active'));
            $courseVersion = (int) $this->post('course_version', 0);
            $academicYear = trim($this->post('academic_year', ''));
            
            // Validation
            if (empty($name)) {
                $_SESSION['error'] = 'Group name is required.';
                $this->redirect('groups/edit?id=' . urlencode($id));
                return;
            }

            $allowedVersions = $this->versionNumbersForCourse($courseModel, (string) ($group['course_id'] ?? ''), $courseVersion);
            if (!in_array($courseVersion, $allowedVersions, true)) {
                $_SESSION['error'] = 'Select a valid course version.';
                $this->redirect('groups/edit?id=' . urlencode($id));
                return;
            }

            $allowedYears = $studentModel->getAcademicYears();
            $currentYear = trim((string) ($group['academic_year'] ?? ''));
            if ($currentYear !== '' && !in_array($currentYear, $allowedYears, true)) {
                $allowedYears[] = $currentYear;
            }
            if ($academicYear === '' || !preg_match('/^\d{4}\/\d{4}$/', $academicYear) || !in_array($academicYear, $allowedYears, true)) {
                $_SESSION['error'] = 'Select a valid academic year.';
                $this->redirect('groups/edit?id=' . urlencode($id));
                return;
            }
            
            // Group code, batch, and instructor stay as they already are.
            $groupData = [
                'name' => $name,
                'status' => $status === 'inactive' ? 'inactive' : 'active',
                'course_version' => $courseVersion,
                'academic_year' => $academicYear,
            ];
            
            $result = $groupModel->updateGroup($id, $groupData);
            
            if ($result) {
                $_SESSION['message'] = 'Group updated successfully.';
                $this->redirect('groups/show?id=' . $id);
            } else {
                $_SESSION['error'] = 'Failed to update group.';
                $this->redirect('groups/edit?id=' . urlencode($id));
            }
        } else {
            // Get departments
            $departmentId = $this->getUserDepartment();
            if ($departmentId) {
                $dept = $departmentModel->getById($departmentId);
                $departments = $dept ? [$dept] : [];
            } else {
                $departments = $departmentModel->getAll();
            }
            
            $academicYears = $studentModel->getAcademicYears();
            
            // Get courses for the group's department
            $courses = [];
            if (!empty($group['department_id'])) {
                $courses = $courseModel->getCoursesWithDepartment(['department_id' => $group['department_id']]);
            }
            
            $versions = $this->versionNumbersForCourse(
                $courseModel,
                (string) ($group['course_id'] ?? ''),
                isset($group['course_version']) ? (int) $group['course_version'] : 0
            );

            $data = [
                'title' => 'Edit Group',
                'page' => 'groups',
                'group' => $group,
                'departments' => $departments,
                'courses' => $courses,
                'academicYears' => $academicYears,
                'versions' => $versions,
                'error' => $_SESSION['error'] ?? null
            ];
            unset($_SESSION['error']);
            return $this->view('groups/edit', $data);
        }
    }
    
    /**
     * Delete group
     */
    public function delete() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        $id = $this->get('id', '');
        if (empty($id)) {
            $_SESSION['error'] = 'Group ID is required.';
            $this->redirect('groups');
            return;
        }
        
        $groupModel = $this->model('GroupModel');
        $group = $groupModel->getByIdWithDetails($id);
        
        if (!$group) {
            $_SESSION['error'] = 'Group not found.';
            $this->redirect('groups');
            return;
        }
        
        // Check if user can access this group
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($id, $departmentId)) {
            $_SESSION['error'] = 'Access denied. You can only delete groups from your department.';
            $this->redirect('groups');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $groupModel->deleteGroup($id);
            
            if ($result) {
                $_SESSION['message'] = 'Group deleted successfully.';
            } else {
                $_SESSION['error'] = 'Failed to delete group.';
            }
            
            $this->redirect('groups');
        } else {
            $data = [
                'title' => 'Delete Group',
                'page' => 'groups',
                'group' => $group
            ];
            return $this->view('groups/delete', $data);
        }
    }
    
    /**
     * Add students to group (AJAX)
     */
    public function addStudents() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Invalid request method'], 405);
        }
        
        $groupId = $this->post('group_id', '');
        $studentIds = $this->post('student_ids', []);
        
        if ($groupId === '' || $groupId === null) {
            $this->json(['success' => false, 'error' => 'Group ID is required'], 400);
        }
        
        if (empty($studentIds) || !is_array($studentIds)) {
            $this->json(['success' => false, 'error' => 'Please select at least one student'], 400);
        }
        
        $groupModel = $this->model('GroupModel');
        
        // Check if user can access this group
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($groupId, $departmentId)) {
            $this->json(['success' => false, 'error' => 'Access denied'], 403);
        }
        
        $result = $groupModel->addStudentsToGroup($groupId, $studentIds, (string) ($_SESSION['user_name'] ?? ''));
        
        if ($result) {
            $this->json(['success' => true, 'message' => 'Students added successfully']);
        }
        $this->json(['success' => false, 'error' => 'Failed to add students'], 500);
    }
    
    /**
     * Remove student from group (AJAX)
     */
    public function removeStudent() {
        // Check authentication and access
        if (!$this->checkGroupAccess()) {
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Invalid request method'], 405);
        }
        
        $groupId = $this->post('group_id', '');
        $studentId = $this->post('student_id', '');
        
        if ($groupId === '' || $groupId === null || $studentId === '' || $studentId === null) {
            $this->json(['success' => false, 'error' => 'Group ID and Student ID are required'], 400);
        }
        
        $groupModel = $this->model('GroupModel');
        
        // Check if user can access this group
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($groupId, $departmentId)) {
            $this->json(['success' => false, 'error' => 'Access denied'], 403);
        }
        
        $result = $groupModel->removeStudentFromGroup($groupId, $studentId, (string) ($_SESSION['user_name'] ?? ''));
        
        if ($result) {
            $this->json(['success' => true, 'message' => 'Student removed successfully']);
        }
        $this->json(['success' => false, 'error' => 'Failed to remove student'], 500);
    }

    /**
     * Transfer one student to another group of the same department (POST, CSRF protected).
     */
    public function transfer() {
        if (!$this->checkGroupAccess()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('groups');
            return;
        }
        $fromId = (int) $this->post('from_group_id', 0);
        $toId = (int) $this->post('to_group_id', 0);
        $studentId = trim((string) $this->post('student_id', ''));
        $remarks = trim((string) $this->post('remarks', ''));
        $back = 'groups/show?id=' . $fromId;

        if (!hash_equals((string) ($_SESSION['group_csrf'] ?? ''), (string) $this->post('csrf_token', ''))) {
            $_SESSION['error'] = 'Your session expired. Please try again.';
            $this->redirect($back);
            return;
        }
        if ($fromId <= 0 || $toId <= 0 || $studentId === '') {
            $_SESSION['error'] = 'Select the student and the target group.';
            $this->redirect($back);
            return;
        }
        $groupModel = $this->model('GroupModel');
        $departmentId = $this->getUserDepartment();
        if (!$groupModel->canAccessGroup($fromId, $departmentId) || !$groupModel->canAccessGroup($toId, $departmentId)) {
            $_SESSION['error'] = 'Access denied. You can only transfer students between groups of your department.';
            $this->redirect('groups');
            return;
        }
        $error = $groupModel->transferStudent($studentId, $fromId, $toId, (string) ($_SESSION['user_name'] ?? ''), $remarks);
        if ($error === null) {
            if (function_exists('logActivity')) {
                logActivity('group_transfer', 'Student ' . $studentId . ' moved from group #' . $fromId . ' to #' . $toId);
            }
            $_SESSION['message'] = 'Student ' . $studentId . ' transferred successfully.';
        } else {
            $_SESSION['error'] = $error;
        }
        $this->redirect($back);
    }

    /**
     * Get courses by department (AJAX)
     */
    public function getCoursesByDepartment() {
        header('Content-Type: application/json');
        if (!$this->checkGroupAccess()) {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }

        $departmentId = trim((string) $this->get('department_id', ''));
        if ($departmentId === '') {
            echo json_encode(['success' => true, 'courses' => []]);
            exit;
        }

        // Department-restricted roles can only query their own department
        $userDept = $this->getUserDepartment();
        if ($userDept && $departmentId !== $userDept) {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }

        $courseModel = $this->model('CourseModel');
        $courses = $courseModel->getCoursesWithDepartment(['department_id' => $departmentId]);

        // Return lean payload (id + name) for dropdown
        $out = [];
        foreach ($courses as $c) {
            $cid = (string) ($c['course_id'] ?? '');
            $out[] = [
                'course_id' => $cid,
                'course_name' => (string) ($c['course_name'] ?? $c['course_id'] ?? ''),
                'versions' => $this->versionNumbersForCourse($courseModel, $cid),
            ];
        }
        echo json_encode(['success' => true, 'courses' => $out]);
        exit;
    }
    
    /**
     * Get available students by course and academic year (AJAX)
     */
    public function getAvailableStudents() {
        if (!isset($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        
        $courseId = $this->get('course_id', '');
        $academicYear = $this->get('academic_year', '');
        $groupId = $this->get('group_id', '');
        
        if (empty($courseId) || empty($academicYear)) {
            $this->json(['success' => true, 'students' => []]);
        }
        
        $groupModel = $this->model('GroupModel');
        $courseVersion = null;
        if ($groupId !== '' && $groupId !== null) {
            $group = $groupModel->getByIdWithDetails($groupId);
            if ($group) {
                $courseVersion = isset($group['course_version']) ? (int) $group['course_version'] : 0;
            }
        }
        $students = $groupModel->getAvailableStudents($courseId, $academicYear, $groupId ?: null, $courseVersion);
        
        $this->json(['success' => true, 'students' => $students]);
    }

    /**
     * Version numbers for a course dropdown (always includes 0 = default).
     *
     * @return list<int>
     */
    private function versionNumbersForCourse($courseModel, $courseId, $includeVersion = null) {
        $versions = [0];
        if ($courseId !== '') {
            foreach ($courseModel->getVersionsForCourse($courseId) as $row) {
                $versions[] = (int) ($row['version_no'] ?? 0);
            }
        }
        if ($includeVersion !== null) {
            $versions[] = (int) $includeVersion;
        }
        $versions = array_values(array_unique($versions));
        sort($versions, SORT_NUMERIC);
        return $versions;
    }
}

