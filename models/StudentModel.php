<?php
/**
 * Student Model
 */

class StudentModel extends Model {
    protected $table = 'student';
    
    /** Last SQL error message when an update fails (for display to user) */
    protected $lastSqlError = '';
    
    protected function getPrimaryKey() {
        return 'student_id';
    }
    
    /**
     * Get last SQL error from update operations (student table, updateStudentId, updateStudentImage).
     */
    public function getLastSqlError() {
        return $this->lastSqlError;
    }
    
    /**
     * Override find to ensure student_profile_img column exists
     */
    public function find($id) {
        // Ensure student_profile_img column exists
        $this->addStudentProfileImgColumnIfNotExists();
        $this->addStudentConductAcceptedAtColumnIfNotExists();
        
        return parent::find($id);
    }
    
    /**
     * Get students with pagination and filters
     */
    /**
     * Filter by code-of-conduct acceptance (student_conduct_accepted_at).
     * Values: accepted | pending (also yes/no aliases).
     *
     * @param array<string, mixed> $filters
     * @param list<string> $conditions
     */
    private function appendConductAcceptedFilter(array $filters, array &$conditions): void {
        $raw = strtolower(trim((string) ($filters['conduct_accepted'] ?? ($filters['code_of_conduct'] ?? ''))));
        if ($raw === '') {
            return;
        }
        $this->addStudentConductAcceptedAtColumnIfNotExists();
        if (in_array($raw, ['accepted', 'yes', '1', 'accepted_yes'], true)) {
            $conditions[] = "s.`student_conduct_accepted_at` IS NOT NULL
                AND CAST(s.`student_conduct_accepted_at` AS CHAR) NOT IN ('', '0000-00-00 00:00:00', '0000-00-00')";
            return;
        }
        if (in_array($raw, ['pending', 'not_accepted', 'no', '0', 'unaccepted'], true)) {
            $conditions[] = "(s.`student_conduct_accepted_at` IS NULL
                OR CAST(s.`student_conduct_accepted_at` AS CHAR) IN ('', '0000-00-00 00:00:00', '0000-00-00'))";
        }
    }

    /**
     * A student has paid the registration fee when a receipt exists for that charge.
     * The payment type is stored as "Regstration" and also matches a correctly spelled name.
     */
    private function registrationFeePaidSql(): string {
        return "EXISTS (
            SELECT 1 FROM `pays` regpay
            WHERE regpay.`student_id` = s.`student_id`
              AND IFNULL(regpay.`pays_amount`, 0) > 0
              AND IFNULL(regpay.`approved`, 1) <> 0
              AND (
                LOWER(TRIM(regpay.`payment_reason`)) IN ('regstration', 'registration', 'registration fee', 'regstration fee')
                OR LOWER(TRIM(regpay.`payment_reason`)) LIKE '%regist%'
              )
        )";
    }

    private function normalizeFilterDate($value): string {
        $value = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }

    /**
     * Inclusive registration-date range on student_enroll.student_enroll_date.
     * Either bound can be used alone.
     *
     * @param array<string, mixed> $filters
     * @param list<string> $conditions
     * @param list<mixed> $params
     */
    private function appendRegistrationDateFilter(array $filters, array &$conditions, array &$params, string &$types): void {
        $from = $this->normalizeFilterDate($filters['registered_from'] ?? '');
        $to = $this->normalizeFilterDate($filters['registered_to'] ?? '');
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from !== '') {
            $conditions[] = "se.`student_enroll_date` >= ?";
            $params[] = $from;
            $types .= 's';
        }
        if ($to !== '') {
            $conditions[] = "se.`student_enroll_date` <= ?";
            $params[] = $to;
            $types .= 's';
        }
    }

    /**
     * One registration date per student, matching the same enrolment and date range as the list.
     *
     * @param array<string, mixed> $filters
     */
    private function registrationDateSelect(array $filters): string {
        $from = $this->normalizeFilterDate($filters['registered_from'] ?? '');
        $to = $this->normalizeFilterDate($filters['registered_to'] ?? '');
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $sql = "(SELECT MAX(se_reg.`student_enroll_date`) FROM `student_enroll` se_reg WHERE se_reg.`student_id` = s.`student_id`";
        $enrollStatus = trim((string) ($filters['enroll_status'] ?? ''));
        if (in_array($enrollStatus, ['Following', 'Internship', 'Completed'], true)) {
            $sql .= " AND se_reg.`student_enroll_status` = '" . $enrollStatus . "'";
        } elseif (!empty($filters['current_enrollment'])) {
            $sql .= " AND se_reg.`student_enroll_status` IN ('Following', 'Internship', 'Completed')";
        }
        if ($from !== '') {
            $sql .= " AND se_reg.`student_enroll_date` >= '{$from}'";
        }
        if ($to !== '') {
            $sql .= " AND se_reg.`student_enroll_date` <= '{$to}'";
        }
        return $sql . ') AS registration_date';
    }

    private function appendRegistrationFeeFilter(array $filters, array &$conditions): void {
        $fee = strtolower(trim((string) ($filters['registration_fee'] ?? '')));
        if ($fee === 'paid') {
            $conditions[] = $this->registrationFeePaidSql();
        } elseif (in_array($fee, ['unpaid', 'not_paid', 'pending'], true)) {
            $conditions[] = 'NOT ' . $this->registrationFeePaidSql();
        }
    }

    /**
     * Filter by student.allowance_eligible (1 = eligible).
     */
    private function appendAllowanceEligibilityFilter(array $filters, array &$conditions): void {
        $value = strtolower(trim((string) ($filters['allowance_eligible'] ?? '')));
        if (in_array($value, ['eligible', 'yes', '1'], true)) {
            $conditions[] = "s.`allowance_eligible` = 1";
        } elseif (in_array($value, ['not_eligible', 'ineligible', 'no', '0'], true)) {
            $conditions[] = "(s.`allowance_eligible` IS NULL OR s.`allowance_eligible` = 0)";
        }
    }

    public function getStudents($page = 1, $perPage = 20, $filters = []) {
        // Ensure student_profile_img column exists
        $this->addStudentProfileImgColumnIfNotExists();
        $this->addStudentConductAcceptedAtColumnIfNotExists();
        
        $offset = ($page - 1) * $perPage;
        
        // Optional: newest academic year first (filters['order_academic_year_desc']). The sort
        // value is selected so it is valid with DISTINCT, and it is one value per student,
        // so it never creates duplicate rows. Other callers keep the student ID order.
        $orderByYear = !empty($filters['order_academic_year_desc']);
        // enrollment_status via subquery so callers without a student_enroll join
        // (e.g. payments student dropdown) do not reference missing alias `se`.
        $sql = "SELECT DISTINCT s.*, " . $this->registrationDateSelect($filters)
            . ", (SELECT se_es.`student_enroll_status`
                  FROM `student_enroll` se_es
                  WHERE se_es.`student_id` = s.`student_id`
                  ORDER BY se_es.`academic_year` DESC
                  LIMIT 1) AS enrollment_status"
            . ($orderByYear
                ? ", (SELECT MAX(se_sort.`academic_year`) FROM `student_enroll` se_sort
                      WHERE se_sort.`student_id` = s.`student_id`) AS sort_academic_year"
                : '')
            . " FROM `{$this->table}` s";
        $joins = [];
        $conditions = [];
        $params = [];
        $types = '';

        // Current register is Following + Internship, the same population as the dashboard total.
        $currentEnrollment = !empty($filters['current_enrollment']);

        $hasRegistrationDate = $this->normalizeFilterDate($filters['registered_from'] ?? '') !== ''
            || $this->normalizeFilterDate($filters['registered_to'] ?? '') !== '';

        // Join with student_enroll if filtering by course, academic_year, course_mode, group, registration date, or current enrolment
        if ($currentEnrollment || $hasRegistrationDate || !empty($filters['course_id']) || !empty($filters['academic_year']) || !empty($filters['course_mode']) || !empty($filters['group_id']) || in_array(trim((string) ($filters['enroll_status'] ?? '')), ['Following', 'Internship', 'Completed'], true)) {
            $joins[] = "LEFT JOIN `student_enroll` se ON s.student_id = se.student_id";
        }
        
        // Join with group_students when filtering by group
        if (!empty($filters['group_id'])) {
            $joins[] = "INNER JOIN `group_students` gs ON s.student_id = gs.student_id AND gs.status = 'active'";
        }
        
        $nvqLevels = self::normalizeNvqLevelFilters($filters['nvq_levels'] ?? ($filters['nvq_level'] ?? []));
        $provinces = self::normalizeProvinceFilters($filters['provinces'] ?? ($filters['province'] ?? []));

        // Join with course if filtering by course, department, or NVQ level
        if (!empty($filters['course_id']) || !empty($filters['department_id']) || $nvqLevels !== []) {
            if (!in_array("LEFT JOIN `student_enroll` se ON s.student_id = se.student_id", $joins)) {
                $joins[] = "LEFT JOIN `student_enroll` se ON s.student_id = se.student_id";
            }
            $joins[] = "LEFT JOIN `course` c ON se.course_id = c.course_id";
        }
        
        // Join with department if filtering by department
        if (!empty($filters['department_id'])) {
            if (!in_array("LEFT JOIN `student_enroll` se ON s.student_id = se.student_id", $joins)) {
                $joins[] = "LEFT JOIN `student_enroll` se ON s.student_id = se.student_id";
            }
            if (!in_array("LEFT JOIN `course` c ON se.course_id = c.course_id", $joins)) {
                $joins[] = "LEFT JOIN `course` c ON se.course_id = c.course_id";
            }
            $joins[] = "LEFT JOIN `department` d ON c.department_id = d.department_id";
        }
        
        if (!empty($joins)) {
            $sql .= " " . implode(" ", $joins);
        }
        
        // Search filter
        if (!empty($filters['search'])) {
            $search = '%' . $this->db->escape($filters['search']) . '%';
            $conditions[] = "(s.student_fullname LIKE ? OR s.student_id LIKE ? OR s.student_email LIKE ? OR s.student_nic LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'ssss';
        }
        
        // Status filter
        if (!empty($filters['status'])) {
            $conditions[] = "s.student_status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        // District filter
        if (!empty($filters['district'])) {
            $conditions[] = "s.student_district = ?";
            $params[] = $filters['district'];
            $types .= 's';
        }
        
        // Gender filter
        if (!empty($filters['gender'])) {
            $conditions[] = "s.student_gender = ?";
            $params[] = $filters['gender'];
            $types .= 's';
        }

        // Language filter (stored in student_nationality: Sinhala / Tamil / English / other)
        $language = strtolower(trim((string) ($filters['language'] ?? ($filters['student_nationality'] ?? ''))));
        if ($language === 'tamil') {
            $conditions[] = "LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) LIKE '%tamil%'";
        } elseif ($language === 'sinhala') {
            $conditions[] = "(LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) LIKE '%sinhala%' OR LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) = 'sinhalese')";
        } elseif ($language === 'english') {
            $conditions[] = "LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) = ?";
            $params[] = $language;
            $types .= 's';
        } elseif (in_array($language, ['empty', 'blank', 'none'], true)) {
            $conditions[] = "TRIM(IFNULL(s.`student_nationality`, '')) = ''";
        } elseif ($language === 'other' || $language === 'others') {
            $conditions[] = "(TRIM(IFNULL(s.`student_nationality`, '')) = '' OR LOWER(TRIM(s.`student_nationality`)) NOT IN ('sinhala', 'tamil', 'english'))";
        }
        
        // Department filter
        if (!empty($filters['department_id'])) {
            $conditions[] = "c.department_id = ?";
            $params[] = $filters['department_id'];
            $types .= 's';
        }
        
        // Course filter
        if (!empty($filters['course_id'])) {
            $conditions[] = "se.course_id = ?";
            $params[] = $filters['course_id'];
            $types .= 's';
        }
        
        // Academic year filter
        if (!empty($filters['academic_year'])) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $filters['academic_year'];
            $types .= 's';
        }

        // Default list = Following + Internship + Completed.
        // enroll_status can narrow to one of those three.
        $enrollStatus = trim((string) ($filters['enroll_status'] ?? ''));
        if (!in_array($enrollStatus, ['Following', 'Internship', 'Completed'], true)) {
            $enrollStatus = '';
        }
        if ($enrollStatus !== '') {
            $conditions[] = "se.student_enroll_status = ?";
            $params[] = $enrollStatus;
            $types .= 's';
        } elseif ($currentEnrollment) {
            $conditions[] = "se.student_enroll_status IN ('Following', 'Internship', 'Completed')";
        }

        // NVQ level filter (Level 04 / 05). Matches both "4"/"04" style values in course.
        if ($nvqLevels !== []) {
            $placeholders = implode(',', array_fill(0, count($nvqLevels), '?'));
            $conditions[] = "TRIM(LEADING '0' FROM TRIM(CAST(c.`course_nvq_level` AS CHAR))) IN ($placeholders)";
            foreach ($nvqLevels as $lvl) {
                $params[] = $lvl;
                $types .= 's';
            }
        }

        // Province multi-select (student_provice). Treats "Northern" and "Northern Province" as the same.
        if ($provinces !== []) {
            $placeholders = implode(',', array_fill(0, count($provinces), '?'));
            $conditions[] = "LOWER(TRIM(REPLACE(REPLACE(IFNULL(s.`student_provice`, ''), ' Province', ''), ' province', ''))) IN ($placeholders)";
            foreach ($provinces as $province) {
                $params[] = $province;
                $types .= 's';
            }
        }
        
        // Course mode filter
        if (!empty($filters['course_mode'])) {
            // Normalize course_mode: 'Full Time' -> 'Full', 'Part Time' -> 'Part'
            $courseMode = $filters['course_mode'];
            $courseModeUpper = strtoupper(trim($courseMode));
            if ($courseModeUpper === 'FULL TIME' || $courseModeUpper === 'FULL') {
                $courseMode = 'Full';
            } elseif ($courseModeUpper === 'PART TIME' || $courseModeUpper === 'PART') {
                $courseMode = 'Part';
            }
            // Use case-insensitive comparison for course_mode
            $conditions[] = "LOWER(TRIM(se.`course_mode`)) = LOWER(TRIM(?))";
            $params[] = $courseMode;
            $types .= 's';
        }
        
        // Group filter
        if (!empty($filters['group_id'])) {
            $conditions[] = "gs.group_id = ?";
            $params[] = $filters['group_id'];
            $types .= 'i';
        }

        $this->appendConductAcceptedFilter($filters, $conditions);
        $this->appendRegistrationFeeFilter($filters, $conditions);
        $this->appendAllowanceEligibilityFilter($filters, $conditions);
        $this->appendRegistrationDateFilter($filters, $conditions, $params, $types);
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= ($orderByYear ? " ORDER BY sort_academic_year DESC, s.student_id ASC" : " ORDER BY s.student_id ASC")
            . " LIMIT $perPage OFFSET $offset";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                unset($row['sort_academic_year']);
                $data[] = $row;
            }
        }
        
        return $data;
    }

    /**
     * Active students for the payment counter search.
     * Matches student ID, name, or NIC, and includes the current enrollment.
     */
    public function searchForPaymentCounter($term, $limit = 12) {
        $term = trim((string) $term);
        $limit = max(1, min(20, (int) $limit));
        if ($term === '') {
            return [];
        }
        $this->addStudentProfileImgColumnIfNotExists();

        $like = '%' . $term . '%';
        $sql = "SELECT s.student_id, s.student_fullname, s.student_nic, s.student_profile_img,
                       c.course_name, d.department_name, se.academic_year
                FROM `{$this->table}` s
                LEFT JOIN `student_enroll` se
                    ON s.student_id = se.student_id AND se.student_enroll_status = 'Following'
                LEFT JOIN `course` c ON se.course_id = c.course_id
                LEFT JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_status = 'Active'
                  AND (s.student_id LIKE ? OR s.student_fullname LIKE ? OR s.student_nic LIKE ?)
                ORDER BY s.student_fullname ASC, se.academic_year DESC
                LIMIT 40";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sss', $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $id = (string) $row['student_id'];
                if (isset($rows[$id])) {
                    continue;
                }
                $rows[$id] = $row;
                if (count($rows) >= $limit) {
                    break;
                }
            }
        }

        return array_values($rows);
    }

    /**
     * Find students by registration number or NIC for the profile-photo desk.
     */
    public function searchByNicOrRegistration($term, $limit = 12) {
        $term = trim((string) $term);
        $limit = max(1, min(20, (int) $limit));
        if ($term === '') {
            return [];
        }
        $this->addStudentProfileImgColumnIfNotExists();

        $like = '%' . $term . '%';
        $compact = '%' . preg_replace('/[\s\/-]+/', '', $term) . '%';
        $sql = "SELECT s.student_id, s.student_fullname, s.student_nic, s.student_profile_img,
                       c.course_name, d.department_name, se.academic_year
                FROM `{$this->table}` s
                LEFT JOIN `student_enroll` se
                    ON s.student_id = se.student_id AND se.student_enroll_status IN ('Following', 'Internship')
                LEFT JOIN `course` c ON se.course_id = c.course_id
                LEFT JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_id LIKE ?
                   OR s.student_nic LIKE ?
                   OR REPLACE(REPLACE(REPLACE(s.student_nic, ' ', ''), '-', ''), '/', '') LIKE ?
                ORDER BY s.student_fullname ASC, se.academic_year DESC
                LIMIT 40";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('sss', $like, $like, $compact);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $id = (string) $row['student_id'];
                if (isset($rows[$id])) {
                    continue;
                }
                $rows[$id] = $row;
                if (count($rows) >= $limit) {
                    break;
                }
            }
        }

        return array_values($rows);
    }
    
    /**
     * Count distinct Following and Internship students.
     * Dropout, Completed, and Long Absent are excluded.
     * student_status is applied only when that filter is set.
     */
    public function getTotalStudents($filters = []) {
        $this->addStudentConductAcceptedAtColumnIfNotExists();
        $sql = "SELECT COUNT(DISTINCT s.student_id) as total FROM `{$this->table}` s";
        $joins = [];
        $conditions = [];
        $params = [];
        $types = '';
        
        // Default count = Following + Internship + Completed.
        // enroll_status can narrow to one of those three.
        $joins[] = "INNER JOIN `student_enroll` se ON s.student_id = se.student_id";
        $enrollStatus = trim((string) ($filters['enroll_status'] ?? ''));
        if (in_array($enrollStatus, ['Following', 'Internship', 'Completed'], true)) {
            $conditions[] = "se.student_enroll_status = ?";
            $params[] = $enrollStatus;
            $types .= 's';
        } else {
            $conditions[] = "se.student_enroll_status IN ('Following', 'Internship', 'Completed')";
        }
        
        $nvqLevels = self::normalizeNvqLevelFilters($filters['nvq_levels'] ?? ($filters['nvq_level'] ?? []));
        $provinces = self::normalizeProvinceFilters($filters['provinces'] ?? ($filters['province'] ?? []));

        // Join with course if filtering by course, department, or NVQ level
        $needsCourseJoin = !empty($filters['course_id']) || !empty($filters['department_id']) || $nvqLevels !== [];
        $needsDeptJoin = !empty($filters['department_id']);
        
        if ($needsCourseJoin) {
            $joins[] = "LEFT JOIN `course` c ON se.course_id = c.course_id";
        }
        
        if ($needsDeptJoin) {
            $joins[] = "LEFT JOIN `department` d ON c.department_id = d.department_id";
        }
        
        if (!empty($filters['group_id'])) {
            $joins[] = "INNER JOIN `group_students` gs ON s.student_id = gs.student_id AND gs.status = 'active'";
        }
        
        // Add joins to SQL
        if (!empty($joins)) {
            $sql .= " " . implode(" ", $joins);
        }
        
        // Search filter
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $conditions[] = "(s.student_fullname LIKE ? OR s.student_id LIKE ? OR s.student_email LIKE ? OR s.student_nic LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'ssss';
        }
        
        // Status filter (for student_status, not enrollment status)
        if (!empty($filters['status'])) {
            $conditions[] = "s.student_status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        // District filter
        if (!empty($filters['district'])) {
            $conditions[] = "s.student_district = ?";
            $params[] = $filters['district'];
            $types .= 's';
        }
        
        // Gender filter
        if (!empty($filters['gender'])) {
            $conditions[] = "s.student_gender = ?";
            $params[] = $filters['gender'];
            $types .= 's';
        }

        // Language filter (stored in student_nationality: Sinhala / Tamil / English / other)
        $language = strtolower(trim((string) ($filters['language'] ?? ($filters['student_nationality'] ?? ''))));
        if ($language === 'tamil') {
            $conditions[] = "LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) LIKE '%tamil%'";
        } elseif ($language === 'sinhala') {
            $conditions[] = "(LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) LIKE '%sinhala%' OR LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) = 'sinhalese')";
        } elseif ($language === 'english') {
            $conditions[] = "LOWER(TRIM(IFNULL(s.`student_nationality`, ''))) = ?";
            $params[] = $language;
            $types .= 's';
        } elseif (in_array($language, ['empty', 'blank', 'none'], true)) {
            $conditions[] = "TRIM(IFNULL(s.`student_nationality`, '')) = ''";
        } elseif ($language === 'other' || $language === 'others') {
            $conditions[] = "(TRIM(IFNULL(s.`student_nationality`, '')) = '' OR LOWER(TRIM(s.`student_nationality`)) NOT IN ('sinhala', 'tamil', 'english'))";
        }
        
        // Department filter
        if (!empty($filters['department_id'])) {
            $conditions[] = "c.department_id = ?";
            $params[] = $filters['department_id'];
            $types .= 's';
        }
        
        // Course filter
        if (!empty($filters['course_id'])) {
            $conditions[] = "se.course_id = ?";
            $params[] = $filters['course_id'];
            $types .= 's';
        }
        
        // Academic year filter
        if (!empty($filters['academic_year'])) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $filters['academic_year'];
            $types .= 's';
        }

        if ($nvqLevels !== []) {
            $placeholders = implode(',', array_fill(0, count($nvqLevels), '?'));
            $conditions[] = "TRIM(LEADING '0' FROM TRIM(CAST(c.`course_nvq_level` AS CHAR))) IN ($placeholders)";
            foreach ($nvqLevels as $lvl) {
                $params[] = $lvl;
                $types .= 's';
            }
        }

        if ($provinces !== []) {
            $placeholders = implode(',', array_fill(0, count($provinces), '?'));
            $conditions[] = "LOWER(TRIM(REPLACE(REPLACE(IFNULL(s.`student_provice`, ''), ' Province', ''), ' province', ''))) IN ($placeholders)";
            foreach ($provinces as $province) {
                $params[] = $province;
                $types .= 's';
            }
        }
        
        // Course mode filter
        if (!empty($filters['course_mode'])) {
            // Normalize course_mode: 'Full Time' -> 'Full', 'Part Time' -> 'Part'
            // Also handle if already 'Full' or 'Part'
            $courseMode = trim($filters['course_mode']);
            $courseModeUpper = strtoupper($courseMode);
            if ($courseModeUpper === 'FULL TIME' || $courseModeUpper === 'FULL') {
                $courseMode = 'Full';
            } elseif ($courseModeUpper === 'PART TIME' || $courseModeUpper === 'PART') {
                $courseMode = 'Part';
            }
            // Ensure we have a valid course_mode value
            if (in_array($courseMode, ['Full', 'Part'])) {
                // Use case-insensitive comparison for course_mode with backticks
                $conditions[] = "LOWER(TRIM(se.`course_mode`)) = LOWER(TRIM(?))";
                $params[] = $courseMode;
                $types .= 's';
            }
        }
        
        // Group filter
        if (!empty($filters['group_id'])) {
            $conditions[] = "gs.group_id = ?";
            $params[] = $filters['group_id'];
            $types .= 'i';
        }

        $this->appendConductAcceptedFilter($filters, $conditions);
        $this->appendRegistrationFeeFilter($filters, $conditions);
        $this->appendAllowanceEligibilityFilter($filters, $conditions);
        $this->appendRegistrationDateFilter($filters, $conditions, $params, $types);
        
        // Add WHERE clause with all conditions
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    /**
     * Count distinct students in an academic year by enrolment status.
     */
    public function getStudentsByEnrollStatus($academicYear = null, $departmentId = null) {
        $statuses = ['Following', 'Internship', 'Completed', 'Long Absent', 'Dropout'];
        $counts = array_fill_keys($statuses, 0);
        $sql = "SELECT se.`student_enroll_status` AS status, COUNT(DISTINCT s.`student_id`) AS total
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.`student_id` = se.`student_id`";
        $where = [
            "s.`student_status` = 'Active'",
            "se.`student_enroll_status` IS NOT NULL",
            "se.`student_enroll_status` <> ''",
        ];
        $types = '';
        $params = [];
        if (!empty($departmentId)) {
            $sql .= " INNER JOIN `course` c ON c.`course_id` = se.`course_id`";
            $where[] = "c.`department_id` = ?";
            $types .= 's';
            $params[] = $departmentId;
        }
        if (!empty($academicYear)) {
            $where[] = "se.`academic_year` = ?";
            $types .= 's';
            $params[] = $academicYear;
        }
        $sql .= " WHERE " . implode(' AND ', $where) . " GROUP BY se.`student_enroll_status`";
        if ($types !== '') {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $status = (string) ($row['status'] ?? '');
                if (!isset($counts[$status])) {
                    $counts[$status] = 0;
                }
                $counts[$status] = (int) $row['total'];
            }
        }
        return $counts;
    }
    
    /**
     * Get unique academic years for filter dropdown
     */
    public function findByNic(string $nic): ?array {
        $nic = strtoupper(preg_replace('/\s+/', '', trim($nic)) ?? '');
        if ($nic === '') {
            return null;
        }
        // Normalize both sides to utf8mb4_unicode_ci so mixed table/connection
        // collations cannot hide an existing NIC during admission registration.
        $sql = "SELECT * FROM `{$this->table}`
                WHERE UPPER(TRIM(CONVERT(`student_nic` USING utf8mb4))) COLLATE utf8mb4_unicode_ci
                    = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            error_log('StudentModel::findByNic prepare: ' . ($this->db->getConnection()->error ?? ''));
            return null;
        }
        $stmt->bind_param('s', $nic);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array {
        $email = trim($email);
        if ($email === '') {
            return null;
        }
        $sql = "SELECT * FROM `{$this->table}`
                WHERE LOWER(TRIM(CONVERT(`student_email` USING utf8mb4))) COLLATE utf8mb4_unicode_ci
                    = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $emailLower = strtolower($email);
        $stmt->bind_param('s', $emailLower);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    public function getAcademicYears() {
        $sql = "SELECT DISTINCT `academic_year` FROM `academic` WHERE `academic_year` IS NOT NULL AND `academic_year` != '' ORDER BY `academic_year` DESC";
        $result = $this->db->query($sql);
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row['academic_year'];
            }
        }
        
        return $data;
    }
    
    /**
     * Get unique districts for filter dropdown
     */
    public function getDistricts() {
        $sql = "SELECT DISTINCT `student_district` FROM `{$this->table}` WHERE `student_district` IS NOT NULL AND `student_district` != '' ORDER BY `student_district` ASC";
        $result = $this->db->query($sql);
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row['student_district'];
            }
        }
        
        return $data;
    }

    /**
     * Normalize NVQ level filters to digit form without leading zeros: ['4','5'].
     * Accepts '04', '4', 'Level 04', etc.
     *
     * @param mixed $raw
     * @return list<string>
     */
    public static function normalizeNvqLevelFilters($raw): array {
        if (!is_array($raw)) {
            $raw = trim((string) $raw) === '' ? [] : [trim((string) $raw)];
        }
        $out = [];
        foreach ($raw as $item) {
            if (!preg_match('/([0-9]{1,2})/', (string) $item, $m)) {
                continue;
            }
            $n = (string) ((int) $m[1]);
            if ($n === '0') {
                continue;
            }
            $out[$n] = $n;
        }
        return array_values($out);
    }

    /**
     * Normalize province filters to lowercase names without a trailing "province".
     *
     * @param mixed $raw
     * @return list<string>
     */
    public static function normalizeProvinceFilters($raw): array {
        if (!is_array($raw)) {
            $raw = trim((string) $raw) === '' ? [] : [trim((string) $raw)];
        }
        $out = [];
        foreach ($raw as $item) {
            $name = strtolower(trim((string) $item));
            if ($name === '') {
                continue;
            }
            $name = preg_replace('/\s+province$/i', '', $name) ?? $name;
            $name = trim($name);
            if ($name === '' || $name === 'all') {
                continue;
            }
            $out[$name] = $name;
        }
        return array_values($out);
    }
    
    /**
     * Get recent students without duplicates (only active students with status 'Active' AND enrollment 'Following')
     * Ensures each student_id appears only once
     */
    public function getRecentStudents($limit = 5) {
        // Get only active students (status 'Active' AND enrollment 'Following')
        $sql = "SELECT DISTINCT s.`student_id`, s.`student_fullname`, s.`student_email`, s.`student_status` 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                WHERE s.student_status = 'Active'
                AND se.student_enroll_status = 'Following'
                GROUP BY s.`student_id`
                ORDER BY s.`student_id` ASC 
                LIMIT " . (int)$limit;
        
        $result = $this->db->query($sql);
        $data = [];
        $seenIds = []; // Additional safeguard
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $studentId = $row['student_id'] ?? null;
                // Double check to prevent duplicates
                if ($studentId && !in_array($studentId, $seenIds)) {
                    $data[] = $row;
                    $seenIds[] = $studentId;
                }
            }
        }
        
        return $data;
    }
    
    /**
     * Create new student
     * Override to handle NULL values properly (especially student_email)
     * Generate a default email if student_email is NULL to avoid trigger errors
     */
    public function createStudent($data) {
        $this->lastSqlError = '';
        // Generate a default email if student_email is NULL or empty
        // This is needed because database triggers may create user accounts that require email
        if (empty($data['student_email']) && !empty($data['student_id'])) {
            // Generate email: student_id@slgtimis.local (or use student_id as email)
            $data['student_email'] = $data['student_id'] . '@slgtimis.local';
        }
        
        // Separate NULL values from regular values
        $columns = [];
        $placeholders = [];
        $types = '';
        $values = [];
        
        foreach ($data as $column => $value) {
            $columns[] = "`$column`";
            if ($value === null) {
                $placeholders[] = 'NULL';
                // Don't add to values array for NULL
            } else {
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $value;
            }
        }
        
        $columnsStr = implode(', ', $columns);
        $placeholdersStr = implode(', ', $placeholders);
        
        $sql = "INSERT INTO `{$this->table}` ($columnsStr) VALUES ($placeholdersStr)";
        try {
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                $this->lastSqlError = $this->db->getConnection()->error ?: 'Prepare failed (student insert)';
                error_log("SQL Error in createStudent: " . $this->lastSqlError . " | SQL: " . $sql);
                return false;
            }

            if (!empty($values)) {
                $stmt->bind_param($types, ...$values);
            }

            if ($stmt->execute()) {
                // For string primary keys (student_id), return the student_id instead of lastInsertId()
                // lastInsertId() works for auto-increment integer keys, not string keys
                if (isset($data['student_id'])) {
                    return $data['student_id'];
                }
                // Fallback to lastInsertId() for integer keys
                return $this->db->lastInsertId();
            }

            $this->lastSqlError = $stmt->error ?: 'Execute failed (student insert)';
            error_log("SQL Execute Error in createStudent: " . $this->lastSqlError . " | SQL: " . $sql);
            return false;
        } catch (Throwable $e) {
            $this->lastSqlError = $e->getMessage();
            error_log("SQL Exception in createStudent: " . $this->lastSqlError . " | SQL: " . $sql);
            return false;
        }
    }
    
    /**
     * Update student. On failure, use getLastSqlError() for the MySQL error message.
     */
    public function updateStudent($id, $data) {
        $this->lastSqlError = '';
        $err = null;
        $result = $this->update($id, $data, $err);
        if (!$result && $err !== null) {
            $this->lastSqlError = $err;
        }
        return $result;
    }

    /**
     * Fields a first-login student must confirm before using the portal.
     *
     * @return list<string>
     */
    public function portalProfileRequiredFields(): array
    {
        return [
            'student_title',
            'student_fullname',
            'student_ininame',
            'student_gender',
            'student_civil',
            'student_email',
            'student_dob',
            'student_phone',
            'student_address',
            'student_zip',
            'student_provice',
            'student_district',
            'student_divisions',
            'student_nationality',
            'student_religion',
            'student_whatsapp',
            'student_em_name',
            'student_em_relation',
            'student_em_address',
            'student_em_phone',
        ];
    }

    /**
     * True when personal or parent/guardian details are still missing.
     *
     * @param array<string, mixed>|null $student
     */
    public function isPortalProfileIncomplete(?array $student): bool
    {
        if (!$student) {
            return true;
        }
        foreach ($this->portalProfileRequiredFields() as $field) {
            $value = trim((string) ($student[$field] ?? ''));
            if ($value === '' || $value === '0') {
                return true;
            }
        }
        $email = strtolower(trim((string) ($student['student_email'] ?? '')));
        if ($email !== '' && substr($email, -15) === '@slgtimis.local') {
            return true;
        }
        return false;
    }
    
    /**
     * Update student ID (registration number)
     * This requires updating the student_id in multiple tables
     */
    public function updateStudentId($oldId, $newId) {
        $this->lastSqlError = '';
        // Start transaction
        $this->db->begin_transaction();
        
        try {
            // Update student table
            $sql1 = "UPDATE `{$this->table}` SET `student_id` = ? WHERE `student_id` = ?";
            $stmt1 = $this->db->prepare($sql1);
            if (!$stmt1) {
                $this->lastSqlError = $this->db->getConnection()->error ?? 'Prepare failed (student table)';
                $this->db->rollback();
                return false;
            }
            $stmt1->bind_param("ss", $newId, $oldId);
            $result1 = $stmt1->execute();
            
            if (!$result1) {
                $this->lastSqlError = 'student table: ' . ($stmt1->error ?? 'Execute failed');
                $this->db->rollback();
                return false;
            }
            
            // Update student_enroll table
            $sql2 = "UPDATE `student_enroll` SET `student_id` = ? WHERE `student_id` = ?";
            $stmt2 = $this->db->prepare($sql2);
            if (!$stmt2) {
                $this->lastSqlError = $this->db->getConnection()->error ?? 'Prepare failed (student_enroll table)';
                $this->db->rollback();
                return false;
            }
            $stmt2->bind_param("ss", $newId, $oldId);
            $result2 = $stmt2->execute();
            
            if (!$result2) {
                $this->lastSqlError = 'student_enroll table: ' . ($stmt2->error ?? 'Execute failed');
                $this->db->rollback();
                return false;
            }
            
            // Update attendance and group_students tables (no FK, must update explicitly)
            $tablesWithStudentId = ['attendance', 'group_students'];
            foreach ($tablesWithStudentId as $tbl) {
                $check = $this->db->query("SHOW TABLES LIKE '{$tbl}'");
                if ($check && $check->num_rows > 0) {
                    $sqlT = "UPDATE `{$tbl}` SET `student_id` = ? WHERE `student_id` = ?";
                    $stmtT = $this->db->prepare($sqlT);
                    if ($stmtT) {
                        $stmtT->bind_param("ss", $newId, $oldId);
                        $stmtT->execute();
                        $stmtT->close();
                    }
                }
            }
            
            // Update user table (student login username = student_id)
            $checkUser = $this->db->query("SHOW TABLES LIKE 'user'");
            if ($checkUser && $checkUser->num_rows > 0) {
                $sqlUser = "UPDATE `user` SET `user_name` = ? WHERE `user_table` = 'student' AND `user_name` = ?";
                $stmtUser = $this->db->prepare($sqlUser);
                if ($stmtUser) {
                    $stmtUser->bind_param("ss", $newId, $oldId);
                    $stmtUser->execute();
                    $stmtUser->close();
                }
            }
            
            // Update login_attempts so failed-attempt history follows the account
            $checkLoginAttempts = $this->db->query("SHOW TABLES LIKE 'login_attempts'");
            if ($checkLoginAttempts && $checkLoginAttempts->num_rows > 0) {
                $sqlLa = "UPDATE `login_attempts` SET `username` = ? WHERE `username` = ?";
                $stmtLa = $this->db->prepare($sqlLa);
                if ($stmtLa) {
                    $stmtLa->bind_param("ss", $newId, $oldId);
                    $stmtLa->execute();
                    $stmtLa->close();
                }
            }
            
            // Commit transaction
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->lastSqlError = $e->getMessage();
            $this->db->rollback();
            return false;
        }
    }
    
    /**
     * Sync user_active with student_status for student login accounts.
     * When student_status is Active, set user_active=1; otherwise user_active=0.
     */
    public function syncUserActiveWithStudentStatus($studentId) {
        $student = $this->find($studentId);
        if (!$student || !isset($student['student_status'])) {
            return false;
        }
        $isActive = (strtoupper(trim($student['student_status'])) === 'ACTIVE');
        $userActive = $isActive ? 1 : 0;
        
        $check = $this->db->query("SHOW TABLES LIKE 'user'");
        if (!$check || $check->num_rows === 0) {
            return false;
        }
        $nic = strtoupper(trim((string) ($student['student_nic'] ?? '')));
        $sql = "UPDATE `user` SET `user_active` = ? WHERE `user_table` = 'student' AND (`user_name` = ? OR `user_name` = ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("iss", $userActive, $studentId, $nic);
        $result = $stmt->execute();
        $stmt->close();
        if ($result) {
            try {
                require_once BASE_PATH . '/helpers/SisLdap.php';
                $names = [];
                $lookup = $this->db->prepare("SELECT `user_name` FROM `user` WHERE `user_table` = 'student' AND (`user_name` = ? OR `user_name` = ?)");
                if ($lookup) {
                    $lookup->bind_param('ss', $studentId, $nic);
                    $lookup->execute();
                    $found = $lookup->get_result();
                    if ($found) {
                        while ($nameRow = $found->fetch_assoc()) {
                            $name = trim((string) ($nameRow['user_name'] ?? ''));
                            if ($name !== '') {
                                $names[$name] = true;
                            }
                        }
                    }
                    $lookup->close();
                }
                foreach (array_keys($names) as $name) {
                    SisLdap::syncActiveState($name, $userActive === 1);
                }
            } catch (Throwable $e) {
                error_log('Student LDAP status sync failed: ' . $e->getMessage());
            }
        }
        return $result;
    }

    /**
     * Ensure student_status_history exists (lifecycle schema).
     */
    public function ensureStatusHistoryTable(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `student_status_history` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `student_id` varchar(20) NOT NULL,
                `old_status` varchar(20) DEFAULT NULL,
                `new_status` varchar(20) NOT NULL,
                `reason` varchar(255) DEFAULT NULL,
                `changed_by` varchar(50) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_status_student` (`student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /**
     * Record a student / enrollment status change for the edit page history.
     */
    public function logStatusChange(string $studentId, string $oldStatus, string $newStatus, string $reason = '', string $changedBy = ''): bool {
        $this->ensureStatusHistoryTable();
        $oldStatus = trim($oldStatus);
        $newStatus = trim($newStatus);
        if ($newStatus === '' || strcasecmp($oldStatus, $newStatus) === 0) {
            return false;
        }
        $sql = "INSERT INTO `student_status_history`
                (`student_id`, `old_status`, `new_status`, `reason`, `changed_by`)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $reason = mb_substr(trim($reason), 0, 255);
        $changedBy = mb_substr(trim($changedBy), 0, 50);
        $stmt->bind_param('sssss', $studentId, $oldStatus, $newStatus, $reason, $changedBy);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }

    /**
     * Recent status-change rows for a student (newest first).
     *
     * @return list<array<string,mixed>>
     */
    public function getStatusHistory(string $studentId, int $limit = 20): array {
        $this->ensureStatusHistoryTable();
        $limit = max(1, min(100, $limit));
        $sql = "SELECT `id`, `student_id`, `old_status`, `new_status`, `reason`, `changed_by`, `created_at`
                FROM `student_status_history`
                WHERE `student_id` = ?
                ORDER BY `id` DESC
                LIMIT {$limit}";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($result && ($row = $result->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
    
    /**
     * Delete student
     * Deletes related records first to avoid foreign key constraint errors
     */
    public function deleteStudent($id) {
        $conn = $this->db->getConnection();
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // List of tables that reference student_id (delete in order to respect FK constraints)
            $tablesToDelete = [
                'assessments_marks',
                'feedback_done',
                'student_qualification',
                'attendance',
                'group_students',
                'onpeak_request',
                'onpeak_delete_details',
                'bus_season_request',
                'manage_final_place',
                'room_allocation',
                'student_enroll' // Delete student_enroll last as it has FK constraint
            ];
            
            // Delete from each table
            foreach ($tablesToDelete as $table) {
                $check = $conn->query("SHOW TABLES LIKE '{$table}'");
                if ($check && $check->num_rows > 0) {
                    $idColumn = 'student_id';
                    $checkColumn = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE 'student_id'");
                    if (!$checkColumn || $checkColumn->num_rows === 0) {
                        $checkQual = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE 'qualification_student_id'");
                        if ($checkQual && $checkQual->num_rows > 0) {
                            $idColumn = 'qualification_student_id';
                        } else {
                            continue;
                        }
                    }
                    $sql = "DELETE FROM `{$table}` WHERE `{$idColumn}` = ?";
                    $stmt = $conn->prepare($sql);
                    if ($stmt) {
                        $stmt->bind_param("s", $id);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
            
            // Delete login attempts first (before user deletion)
            $checkLoginAttempts = $conn->query("SHOW TABLES LIKE 'login_attempts'");
            if ($checkLoginAttempts && $checkLoginAttempts->num_rows > 0) {
                $sqlLa = "DELETE FROM `login_attempts` WHERE `username` = ?";
                $stmtLa = $conn->prepare($sqlLa);
                if ($stmtLa) {
                    $stmtLa->bind_param("s", $id);
                    if (!$stmtLa->execute()) {
                        throw new Exception("Failed to delete login attempts: " . $stmtLa->error);
                    }
                    $stmtLa->close();
                }
            }
            
            // Delete user account (must be deleted before student record)
            $checkUser = $conn->query("SHOW TABLES LIKE 'user'");
            if ($checkUser && $checkUser->num_rows > 0) {
                $sqlUser = "DELETE FROM `user` WHERE `user_table` = 'student' AND `user_name` = ?";
                $stmtUser = $conn->prepare($sqlUser);
                if (!$stmtUser) {
                    throw new Exception("Failed to prepare user delete statement: " . $conn->error);
                }
                $stmtUser->bind_param("s", $id);
                if (!$stmtUser->execute()) {
                    throw new Exception("Failed to delete user account: " . $stmtUser->error);
                }
                $stmtUser->close();
            }
            
            // Finally, delete the student record
            $sql = "DELETE FROM `{$this->table}` WHERE `{$this->getPrimaryKey()}` = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Failed to prepare delete statement: " . $conn->error);
            }
            $stmt->bind_param("s", $id);
            $result = $stmt->execute();
            $stmt->close();
            
            if (!$result) {
                throw new Exception("Failed to delete student: " . $conn->error);
            }
            
            // Commit transaction
            $conn->commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            error_log("Error deleting student {$id}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Active students for a payment student dropdown (id, name, NIC).
     * The current payment student is included even when no longer active.
     *
     * @return list<array{student_id: string, student_fullname: string, student_nic: string, student_status: string}>
     */
    public function listForPaymentSelect(string $includeStudentId = ''): array {
        $sql = "SELECT `student_id`, `student_fullname`, `student_nic`, `student_status`
                FROM `{$this->table}`
                WHERE `student_status` = 'Active'";
        $params = [];
        $types = '';
        $includeStudentId = trim($includeStudentId);
        if ($includeStudentId !== '') {
            $sql .= " OR `student_id` = ?";
            $params[] = $includeStudentId;
            $types = 's';
        }
        $sql .= " ORDER BY `student_id` ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }
        $result = $stmt->get_result();
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = [
                    'student_id' => (string) ($row['student_id'] ?? ''),
                    'student_fullname' => (string) ($row['student_fullname'] ?? ''),
                    'student_nic' => (string) ($row['student_nic'] ?? ''),
                    'student_status' => (string) ($row['student_status'] ?? ''),
                ];
            }
        }
        $stmt->close();

        return $rows;
    }

    /**
     * Check if student exists
     */
    public function exists($id) {
        $student = $this->find($id);
        return $student !== null;
    }
    
    /**
     * Get last registration number for a course, academic year, and course mode
     * Note: Database stores course_mode as enum('Part','Full'), so we normalize the input
     */
    public function getLastRegistrationNumber($courseId, $academicYear, $courseMode = null) {
        $sql = "SELECT s.`student_id` 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.`student_id` = se.`student_id`
                WHERE se.`course_id` = ? AND se.`academic_year` = ?";
        
        $params = [$courseId, $academicYear];
        $types = "ss";
        
        // Filter by course mode if provided
        // Normalize course_mode to match database enum: 'Full Time' -> 'Full', 'Part Time' -> 'Part'
        if (!empty($courseMode)) {
            $normalizedCourseMode = $courseMode;
            // Handle various input formats (case-insensitive)
            $courseModeUpper = strtoupper(trim($courseMode));
            if ($courseModeUpper === 'FULL TIME' || $courseModeUpper === 'FULL') {
                $normalizedCourseMode = 'Full';
            } elseif ($courseModeUpper === 'PART TIME' || $courseModeUpper === 'PART') {
                $normalizedCourseMode = 'Part';
            }
            // Use case-insensitive comparison for course_mode with proper backticks
            $sql .= " AND LOWER(TRIM(se.`course_mode`)) = LOWER(TRIM(?))";
            $params[] = $normalizedCourseMode;
            $types .= "s";
        }
        
        // Order by student_id DESC to get the latest/highest student ID, limit 1
        $sql .= " ORDER BY s.`student_id` DESC LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            error_log("SQL Error in getLastRegistrationNumber: " . $this->db->error);
            return null;
        }
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $lastStudentId = $row['student_id'];
            error_log("Last Student ID found: " . $lastStudentId . " for course: " . $courseId . ", year: " . $academicYear . ", mode: " . $courseMode);
            return $lastStudentId;
        }
        
        error_log("No last Student ID found for course: " . $courseId . ", year: " . $academicYear . ", mode: " . $courseMode);
        return null;
    }
    
    /**
     * Get next available registration number that doesn't exist yet
     * This method finds the last ID, increments it, and keeps checking until it finds an available ID
     */
    public function getNextAvailableRegistrationNumber($courseId, $academicYear, $courseMode = null) {
        // Normalize course mode
        $normalizedCourseMode = $courseMode ?: 'Full Time';
        
        // First, try to get the last registration number
        $lastRegNumber = $this->getLastRegistrationNumber($courseId, $academicYear, $normalizedCourseMode);
        
        // If no last registration number found, use generateNextRegistrationNumber to create first one
        if (!$lastRegNumber) {
            $generatedId = $this->generateNextRegistrationNumber($courseId, $academicYear, $normalizedCourseMode);
            if ($generatedId && !$this->exists($generatedId)) {
                error_log("Generated first Student ID: " . $generatedId . " for course: " . $courseId . ", year: " . $academicYear . ", mode: " . $normalizedCourseMode);
                return $generatedId;
            }
            return $generatedId;
        }
        
        // Use generateNextRegistrationNumber to properly parse and increment the ID
        // This handles all format variations correctly
        $nextId = $this->generateNextRegistrationNumber($courseId, $academicYear, $normalizedCourseMode);
        
        if (!$nextId) {
            error_log("Failed to generate next Student ID for course: " . $courseId . ", year: " . $academicYear . ", mode: " . $normalizedCourseMode);
            return null;
        }
        
        // Check if the generated ID already exists, and if so, keep incrementing
        $maxAttempts = 1000;
        $attempt = 0;
        $currentId = $nextId;
        
        while ($attempt < $maxAttempts && $this->exists($currentId)) {
            // Extract the number part and increment
            // Try to find the last sequence of digits (could be 3, 4, or more digits)
            if (preg_match('/(\d+)$/', $currentId, $matches)) {
                $lastNumber = intval($matches[1]);
                $baseId = preg_replace('/\d+$/', '', $currentId);
                $digits = strlen($matches[1]); // Preserve the number of digits
                $nextNumber = $lastNumber + 1;
                $nextNumberStr = str_pad($nextNumber, $digits, '0', STR_PAD_LEFT);
                $currentId = $baseId . $nextNumberStr;
            } else {
                // Fallback: just append a number
                $currentId = $nextId . '_' . ($attempt + 1);
            }
            $attempt++;
        }
        
        if ($attempt >= $maxAttempts) {
            error_log("Warning: Could not find available ID after " . $maxAttempts . " attempts. Returning: " . $currentId);
        } else {
            error_log("Next available Student ID: " . $currentId . " for course: " . $courseId . ", year: " . $academicYear . ", mode: " . $normalizedCourseMode);
        }
        
        return $currentId;
    }
    
    /**
     * Generate next registration number based on course, academic year, and course mode
     * Format: 
     * - Full Time: YYYY/DEPARTMENT_CODE/COURSE_CODE_NNN (e.g., 2025/COT/5CT001)
     * - Part Time: YYYY/DEPARTMENT_CODE/COURSE_CODE/PT_NNN (e.g., 2025/COT/5CT/PT001)
     */
    public function generateNextRegistrationNumber($courseId, $academicYear, $courseMode = 'Full Time') {
        $lastRegNumber = $this->getLastRegistrationNumber($courseId, $academicYear, $courseMode);
        
        // Check if Part Time (only PT students have mode in ID)
        $isPartTime = ($courseMode === 'Part Time');
        
        // course.course_id is the programme code in this database (there is no course_code column).
        $sql = "SELECT c.`course_id`, c.`department_id`, d.`department_id` as dept_code
                FROM `course` c
                LEFT JOIN `department` d ON c.`department_id` = d.`department_id`
                WHERE c.`course_id` = ?";
        $stmt = $this->db->prepare($sql);
        $course = null;
        if ($stmt) {
            $stmt->bind_param("s", $courseId);
            $stmt->execute();
            $result = $stmt->get_result();
            $course = $result ? $result->fetch_assoc() : null;
            $stmt->close();
        } else {
            error_log('generateNextRegistrationNumber prepare failed: ' . ($this->db->getConnection()->error ?? ''));
        }
        
        if (!$course) {
            $courseCode = strtoupper((string) $courseId);
            $departmentCode = 'GEN';
        } else {
            $courseCode = strtoupper((string) ($course['course_id'] ?: $courseId));
            $departmentCode = !empty($course['department_id']) ? $course['department_id'] : 'GEN';
        }
        
        $year = explode('/', $academicYear)[0] ?: date('Y');
        
        if (!$lastRegNumber) {
            // No previous registration number, generate first one
            if ($isPartTime) {
                // Part Time: YYYY/DEPARTMENT_CODE/COURSE_CODE/PT001
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT001';
            } else {
                // Full Time: YYYY/DEPARTMENT_CODE/COURSE_CODE001
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '001';
            }
        }
        
        // Parse the last registration number and increment
        // Handle multiple formats for backward compatibility:
        // - New format Part Time: YYYY/DEPARTMENT_CODE/COURSE_CODE/PT_NNN (e.g., 2025/COT/5CT/PT001)
        // - New format Full Time: YYYY/DEPARTMENT_CODE/COURSE_CODE_NNN (e.g., 2025/COT/5CT001)
        // - Old format: YYYY/COURSECODE/NNN (e.g., 2024/ABC/001)
        // - Old format: YYYY_COURSECODE_NNN (e.g., 2024_ABC_001)
        // - Old format with mode: YYYY_COURSECODE_MODE_NNN (e.g., 2024_ABC_FT_001)
        
        $parts = [];
        if (strpos($lastRegNumber, '/') !== false) {
            $parts = explode('/', $lastRegNumber);
        } else {
            $parts = explode('_', $lastRegNumber);
        }
        
        // First, detect the format of the last registration number
        // Check if format is new format Part Time (4 parts: YYYY/DEPARTMENT_CODE/COURSE_CODE/PT_NNN)
        if (count($parts) >= 4) {
            $year = $parts[0];
            $deptCode = $parts[1];
            $lastCourseCode = $parts[2];
            
            // Check if last part contains PT and number (e.g., PT001)
            $lastPart = $parts[3];
            preg_match('/^PT(\d+)$/i', $lastPart, $ptMatches);
            
            if (!empty($ptMatches)) {
                // Format: YYYY/DEPARTMENT_CODE/COURSE_CODE/PT_NNN
                $number = intval($ptMatches[1]);
                $digits = strlen($ptMatches[1]); // Preserve original number of digits
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                
                if ($isPartTime) {
                    // Generating Part Time, increment PT number
                    return $year . '/' . $deptCode . '/' . strtoupper($courseCode) . '/PT' . $nextNumber;
                } else {
                    // Generating Full Time, start new sequence
                    return $year . '/' . $deptCode . '/' . strtoupper($courseCode) . '001';
                }
            }
        }
        
        // Check if format is new format Full Time (3 parts: YYYY/DEPARTMENT_CODE/COURSE_CODE_NNN)
        // Last part should contain course code and number together (e.g., 5CT001)
        if (count($parts) >= 3) {
            $year = $parts[0];
            $deptCode = $parts[1];
            $lastPart = $parts[2];
            
            // Check if last part contains both course code and number (e.g., 5CT001)
            preg_match('/^([A-Za-z]+)(\d+)$/', $lastPart, $matches);
            
            if (!empty($matches)) {
                // Format: YYYY/DEPARTMENT_CODE/COURSE_CODE_NNN
                $lastCourseCode = $matches[1];
                $number = intval($matches[2]);
                $digits = strlen($matches[2]); // Preserve original number of digits
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                
                if (!$isPartTime) {
                    // Generating Full Time, increment number
                    return $year . '/' . $deptCode . '/' . strtoupper($courseCode) . $nextNumber;
                } else {
                    // Generating Part Time, start new PT sequence
                    return $year . '/' . $deptCode . '/' . strtoupper($courseCode) . '/PT001';
                }
            }
        }
        
        // Check if format is old format with mode in underscores (4 parts: YYYY_COURSECODE_MODE_NNN)
        if (count($parts) >= 4) {
            $year = $parts[0];
            $oldCourseCode = $parts[1];
            $oldMode = strtoupper($parts[2]);
            $number = intval($parts[3]);
            
            // Convert old format to new format
            // Preserve original number of digits from the last part
            $digits = strlen($parts[3]);
            if ($isPartTime && ($oldMode === 'PT' || $oldMode === 'PART')) {
                // Part Time: convert to YYYY/DEPARTMENT_CODE/COURSE_CODE/PT_NNN
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT' . $nextNumber;
            } elseif (!$isPartTime && ($oldMode === 'FT' || $oldMode === 'FULL' || empty($oldMode))) {
                // Full Time: convert to YYYY/DEPARTMENT_CODE/COURSE_CODE_NNN
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . $nextNumber;
            } else {
                // Different mode, start from 001
                if ($isPartTime) {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT001';
                } else {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '001';
                }
            }
        }
        
        // Check if format is old format without mode (3 parts: YYYY/COURSECODE/NNN or YYYY_COURSECODE_NNN)
        if (count($parts) >= 3) {
            $year = $parts[0];
            $deptOrCourseCode = $parts[1];
            $lastPart = $parts[2];
            
            // Check if last part is just a number
            if (is_numeric($lastPart)) {
                $number = intval($lastPart);
                $digits = strlen($lastPart); // Preserve original number of digits
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                
                if ($isPartTime) {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT' . $nextNumber;
                } else {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . $nextNumber;
                }
            }
            
            // Check if last part contains course code and number (e.g., 5CT006)
            preg_match('/^([A-Za-z]+)(\d+)$/', $lastPart, $matches);
            if (!empty($matches)) {
                $number = intval($matches[2]);
                $digits = strlen($matches[2]); // Preserve original number of digits
                $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
                
                if ($isPartTime) {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT' . $nextNumber;
                } else {
                    return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . $nextNumber;
                }
            }
        }
        
        // If format doesn't match, try to extract number from end
        preg_match('/(\d+)$/', $lastRegNumber, $matches);
        if (!empty($matches[1])) {
            $number = intval($matches[1]);
            $digits = strlen($matches[1]); // Preserve original number of digits
            $nextNumber = str_pad($number + 1, $digits, '0', STR_PAD_LEFT);
            // Extract prefix and normalize
            $prefix = substr($lastRegNumber, 0, -strlen($matches[1]));
            // Normalize separator to slash (handle both _ and /)
            $prefix = str_replace('_', '/', $prefix);
            // Remove mode abbreviations if present
            $prefix = preg_replace('/\/(FT|PT)\/?$/', '', $prefix);
            // Remove trailing separator if present
            $prefix = rtrim($prefix, '/');
            // Extract year if present, otherwise use current year
            $prefixParts = explode('/', $prefix);
            $year = !empty($prefixParts[0]) && is_numeric($prefixParts[0]) ? $prefixParts[0] : date('Y');
            
            if ($isPartTime) {
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT' . $nextNumber;
            } else {
                return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . $nextNumber;
            }
        }
        
        // Fallback: use current format
        $normalized = str_replace('_', '/', $lastRegNumber);
        if ($isPartTime) {
            return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '/PT001';
        } else {
            return $year . '/' . strtoupper($departmentCode) . '/' . strtoupper($courseCode) . '001';
        }
    }
    
    /**
     * Get students count by NVQ Level (only active students with status 'Following')
     */
    public function getStudentsByNVQLevel($academicYear = null) {
        $sql = "SELECT c.course_nvq_level, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                WHERE s.student_status = 'Active'
                AND se.student_enroll_status = 'Following' 
                AND c.course_nvq_level IN ('04', '05', '06') 
                AND c.course_nvq_level IS NOT NULL";
        
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " GROUP BY c.course_nvq_level ORDER BY c.course_nvq_level";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[$row['course_nvq_level']] = (int)$row['count'];
            }
        }
        
        return $data;
    }
    
    /**
     * Get course enrollment counts by department with gender breakdown and course mode
     * Only active students with status 'Active' AND enrollment status 'Following'
     */
    public function getCourseEnrollmentByDepartment($academicYear = null) {
        $sql = "SELECT 
                    d.department_id,
                    d.department_name,
                    c.course_id,
                    c.course_name,
                    c.course_nvq_level,
                    se.course_mode,
                    s.student_gender,
                    COUNT(DISTINCT s.student_id) as enrollment_count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                INNER JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_status = 'Active'
                AND se.student_enroll_status = 'Following' 
                AND d.department_id IS NOT NULL
                AND c.course_id IS NOT NULL";
        
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " GROUP BY d.department_id, d.department_name, c.course_id, c.course_name, c.course_nvq_level, se.course_mode, s.student_gender 
                  ORDER BY d.department_name, c.course_nvq_level, c.course_name, se.course_mode";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $deptId = $row['department_id'];
                $deptName = $row['department_name'];
                $courseId = $row['course_id'];
                $courseMode = $row['course_mode'] ?? 'Full';
                $nvqLevel = $row['course_nvq_level'];
                $gender = $row['student_gender'] ?? 'Unknown';
                $count = (int)$row['enrollment_count'];
                
                if (!isset($data[$deptId])) {
                    $data[$deptId] = [
                        'department_id' => $deptId,
                        'department_name' => $deptName,
                        'total_enrollment' => 0,
                        'nvq_levels' => []
                    ];
                }
                
                // Group by NVQ Level
                if (!isset($data[$deptId]['nvq_levels'][$nvqLevel])) {
                    $data[$deptId]['nvq_levels'][$nvqLevel] = [];
                }
                
                // Find or create course entry (group by course_id and course_mode)
                $courseFound = false;
                foreach ($data[$deptId]['nvq_levels'][$nvqLevel] as &$course) {
                    if ($course['course_id'] === $courseId && $course['course_mode'] === $courseMode) {
                        // Update gender counts
                        if ($gender === 'Female') {
                            $course['female_count'] = ($course['female_count'] ?? 0) + $count;
                        } elseif ($gender === 'Male') {
                            $course['male_count'] = ($course['male_count'] ?? 0) + $count;
                        }
                        $course['total_count'] = ($course['total_count'] ?? 0) + $count;
                        $courseFound = true;
                        break;
                    }
                }
                
                if (!$courseFound) {
                    $courseData = [
                        'course_id' => $courseId,
                        'course_name' => $row['course_name'],
                        'course_nvq_level' => $nvqLevel,
                        'course_mode' => $courseMode,
                        'female_count' => ($gender === 'Female') ? $count : 0,
                        'male_count' => ($gender === 'Male') ? $count : 0,
                        'total_count' => $count
                    ];
                    $data[$deptId]['nvq_levels'][$nvqLevel][] = $courseData;
                }
                
                $data[$deptId]['total_enrollment'] += $count;
            }
        }
        
        // Sort NVQ levels and courses within each level
        foreach ($data as &$dept) {
            ksort($dept['nvq_levels']);
            foreach ($dept['nvq_levels'] as &$courses) {
                usort($courses, function($a, $b) {
                    return strcmp($a['course_name'], $b['course_name']);
                });
            }
        }
        
        return $data;
    }
    
    /**
     * Get students count by NVQ Level and Department (only active students with status 'Following')
     */
    public function getStudentsByNVQLevelAndDepartment($academicYear = null) {
        $sql = "SELECT 
                    d.department_id,
                    d.department_name,
                    c.course_nvq_level,
                    COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                INNER JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_status = 'Active'
                AND se.student_enroll_status = 'Following' 
                AND c.course_nvq_level IN ('04', '05', '06') 
                AND c.course_nvq_level IS NOT NULL
                AND d.department_id IS NOT NULL";
        
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " GROUP BY d.department_id, d.department_name, c.course_nvq_level 
                  ORDER BY d.department_name, c.course_nvq_level";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $deptId = $row['department_id'];
                $deptName = $row['department_name'];
                $nvqLevel = $row['course_nvq_level'];
                
                if (!isset($data[$deptId])) {
                    $data[$deptId] = [
                        'department_id' => $deptId,
                        'department_name' => $deptName,
                        'levels' => []
                    ];
                }
                
                $data[$deptId]['levels'][$nvqLevel] = (int)$row['count'];
            }
        }
        
        return $data;
    }
    
    /**
     * Get students count by Religion (only active students with status 'Following')
     * Only returns the 4 main religions: Buddhism, Hinduism, Islam, Christianity
     */
    public function getStudentsByReligion($academicYear = null) {
        // Define the 4 main religions (case-insensitive matching)
        $mainReligions = ['Buddhism', 'Hinduism', 'Islam', 'Christianity'];
        
        $sql = "SELECT s.student_religion, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id";
        
        $conditions = [
            "s.student_status = 'Active'",
            "se.student_enroll_status = 'Following'",
            "s.student_religion IS NOT NULL AND s.student_religion != ''"
        ];
        $params = [];
        $types = '';
        
        // Filter to only include the 4 main religions (case-insensitive)
        $religionConditions = [];
        foreach ($mainReligions as $religion) {
            $religionConditions[] = "LOWER(TRIM(s.student_religion)) = LOWER(TRIM(?))";
            $params[] = $religion;
            $types .= 's';
        }
        
        if (!empty($religionConditions)) {
            $conditions[] = "(" . implode(' OR ', $religionConditions) . ")";
        }
        
        if (!empty($academicYear)) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " WHERE " . implode(' AND ', $conditions);
        $sql .= " GROUP BY s.student_religion ORDER BY count DESC";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $religion = trim($row['student_religion']);
                // Normalize religion name to match one of the 4 main religions
                $normalizedReligion = $this->normalizeReligionName($religion);
                if ($normalizedReligion) {
                    // If this religion already exists in data, add to it (in case of case variations)
                    if (isset($data[$normalizedReligion])) {
                        $data[$normalizedReligion] += (int)$row['count'];
                    } else {
                        $data[$normalizedReligion] = (int)$row['count'];
                    }
                }
            }
        }
        
        // Ensure all 4 main religions are in the result (with 0 count if no students)
        $finalData = [];
        foreach ($mainReligions as $religion) {
            $finalData[$religion] = $data[$religion] ?? 0;
        }
        
        // Sort by count descending
        arsort($finalData);
        
        return $finalData;
    }
    
    /**
     * Normalize religion name to one of the 4 main religions
     */
    private function normalizeReligionName($religion) {
        $religion = trim($religion);
        $religionLower = strtolower($religion);
        
        // Map variations to main religions
        $religionMap = [
            'buddhism' => 'Buddhism',
            'buddhist' => 'Buddhism',
            'hinduism' => 'Hinduism',
            'hindu' => 'Hinduism',
            'islam' => 'Islam',
            'muslim' => 'Islam',
            'islamic' => 'Islam',
            'christianity' => 'Christianity',
            'christian' => 'Christianity',
            'catholic' => 'Christianity',
            'protestant' => 'Christianity'
        ];
        
        if (isset($religionMap[$religionLower])) {
            return $religionMap[$religionLower];
        }
        
        // If exact match with main religions
        $mainReligions = ['Buddhism', 'Hinduism', 'Islam', 'Christianity'];
        foreach ($mainReligions as $mainReligion) {
            if (strtolower($mainReligion) === $religionLower) {
                return $mainReligion;
            }
        }
        
        return null;
    }
    
    /**
     * Get students count by Gender (only active students with status 'Following')
     */
    public function getStudentsByGender($academicYear = null) {
        $sql = "SELECT s.student_gender, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id";
        
        $conditions = [
            "s.student_status = 'Active'",
            "se.student_enroll_status = 'Following'",
            "s.student_gender IS NOT NULL AND s.student_gender != ''"
        ];
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " WHERE " . implode(' AND ', $conditions);
        $sql .= " GROUP BY s.student_gender ORDER BY s.student_gender";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[$row['student_gender']] = (int)$row['count'];
            }
        }
        
        return $data;
    }
    
    /**
     * Get students count by Department (only active students with status 'Following')
     */
    public function getStudentsByDepartment($academicYear = null) {
        $sql = "SELECT d.department_id, d.department_name, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                INNER JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_status = 'Active'
                AND se.student_enroll_status = 'Following' 
                AND d.department_id IS NOT NULL";
        
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " GROUP BY d.department_id, d.department_name ORDER BY count DESC";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'id' => $row['department_id'],
                    'name' => $row['department_name'],
                    'count' => (int)$row['count']
                ];
            }
        }
        
        return $data;
    }
    
    /**
     * Get students count by District (only active students with status 'Following')
     */
    public function getStudentsByDistrict($academicYear = null) {
        $sql = "SELECT s.student_district, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id";
        
        $conditions = [
            "s.student_status = 'Active'",
            "se.student_enroll_status = 'Following'",
            "s.student_district IS NOT NULL AND s.student_district != ''"
        ];
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " WHERE " . implode(' AND ', $conditions);
        $sql .= " GROUP BY s.student_district ORDER BY count DESC LIMIT 10";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[$row['student_district']] = (int)$row['count'];
            }
        }
        
        return $data;
    }
    
    /**
     * Get students count by Province (only active students with status 'Following')
     */
    public function getStudentsByProvince($academicYear = null) {
        $sql = "SELECT s.student_provice as province, COUNT(DISTINCT s.student_id) as count 
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id";
        
        $conditions = [
            "s.student_status = 'Active'",
            "se.student_enroll_status = 'Following'",
            "s.student_provice IS NOT NULL AND s.student_provice != ''"
        ];
        $params = [];
        $types = '';
        
        if (!empty($academicYear)) {
            $conditions[] = "se.academic_year = ?";
            $params[] = $academicYear;
            $types .= 's';
        }
        
        $sql .= " WHERE " . implode(' AND ', $conditions);
        $sql .= " GROUP BY s.student_provice ORDER BY count DESC";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[$row['province']] = (int)$row['count'];
            }
        }
        
        return $data;
    }
    
    /**
     * Update student profile image path
     * Database stores path relative to assets folder (e.g., "img/Student_profile/filename.jpg")
     */
    public function updateStudentImage($studentId, $imagePath) {
        // First check if student_profile_img column exists, if not, add it
        $this->addStudentProfileImgColumnIfNotExists();
        
        // Normalize the path - ensure it's relative to assets folder
        $imagePath = ltrim($imagePath, '/');
        if (strpos($imagePath, 'assets/') === 0) {
            $imagePath = substr($imagePath, 7); // Remove 'assets/' prefix
        }
        
        $sql = "UPDATE `{$this->table}` SET `student_profile_img` = ? WHERE `student_id` = ?";
        $stmt = $this->db->prepare($sql);
        
        if (!$stmt) {
            $this->lastSqlError = $this->db->getConnection()->error ?? 'Prepare failed (profile image)';
            return false;
        }
        
        $stmt->bind_param("ss", $imagePath, $studentId);
        $result = $stmt->execute();
        if (!$result) {
            $this->lastSqlError = $stmt->error ?? 'Execute failed (profile image)';
        }
        $stmt->close();
        
        return $result;
    }
    
    /**
     * Add student_documents_pdf column to student table if it doesn't exist
     */
    public function addStudentDocumentsPdfColumnIfNotExists() {
        try {
            // Check if student_documents_pdf field exists
            $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'student_documents_pdf'";
            $result = $this->db->query($checkSql);
            
            if ($result->num_rows == 0) {
                // Add student_documents_pdf field
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `student_documents_pdf` VARCHAR(255) DEFAULT NULL COMMENT 'Compressed PDF documents filename (student_id.pdf)' AFTER `student_profile_img`";
                $this->db->query($sql);
            }
        } catch (Exception $e) {
            // Column might already exist or other error
            // Silently continue
        }
    }

    /**
     * Upgrade legacy latin1 student/course tables to utf8mb4 so Sinhala/Tamil
     * values can be saved (avoids MySQL error 3988 on prepared inserts).
     * Safe to call repeatedly; no-op when already utf8mb4.
     *
     * @throws RuntimeException when conversion is required but fails
     */
    public function ensureUtf8mb4TextColumns(bool $throwOnFailure = false): void {
        static $done = false;
        if ($done) {
            return;
        }

        try {
            if (!$this->tableHasNonUtf8mb4Columns('student')) {
                $done = true;
                return;
            }

            // Full CONVERT is required on production (sis.slgti.ac.lk) where the
            // schema is still latin1_swedish_ci while the app connects as utf8mb4.
            $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
            foreach (['academic', 'department', 'course', 'student', 'student_enroll', 'staff', 'user'] as $table) {
                if (!$this->tableExists($table)) {
                    continue;
                }
                if (!$this->tableHasNonUtf8mb4Columns($table)) {
                    continue;
                }
                $ok = $this->db->query(
                    "ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );
                if ($ok === false) {
                    $err = $this->db->getConnection()->error ?: ('CONVERT failed for ' . $table);
                    throw new RuntimeException($err);
                }
            }
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');

            // Fallback: patch registration columns if CONVERT left any latin1 text fields.
            if ($this->tableHasNonUtf8mb4Columns('student')) {
                $this->modifyStudentTextColumnsToUtf8mb4();
            }

            if ($this->tableHasNonUtf8mb4Columns('student')) {
                throw new RuntimeException(
                    'The student table is still not utf8mb4. Run database/migrations/2026_11_15_utf8mb4_student_core.sql on this database.'
                );
            }
            $done = true;
        } catch (Throwable $e) {
            try {
                $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
            } catch (Throwable $ignored) {
            }
            error_log('StudentModel::ensureUtf8mb4TextColumns: ' . $e->getMessage());
            if ($throwOnFailure) {
                throw new RuntimeException(
                    'Could not convert student tables to utf8mb4 (needed for Sinhala/Tamil text): ' . $e->getMessage(),
                    0,
                    $e instanceof Exception ? $e : null
                );
            }
        }
    }

    private function tableExists(string $table): bool {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
        if ($table === '') {
            return false;
        }
        $result = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape($table) . "'");
        return $result && $result->num_rows > 0;
    }

    private function tableHasNonUtf8mb4Columns(string $table): bool {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
        if ($table === '') {
            return false;
        }
        $sql = "SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = '{$table}'
                  AND CHARACTER_SET_NAME IS NOT NULL
                  AND CHARACTER_SET_NAME <> 'utf8mb4'
                LIMIT 1";
        $result = $this->db->query($sql);
        return $result && $result->num_rows > 0;
    }

    private function modifyStudentTextColumnsToUtf8mb4(): void {
        $columns = [
            'student_title' => 'VARCHAR(5) NULL',
            'student_fullname' => 'VARCHAR(255) NOT NULL',
            'student_ininame' => 'VARCHAR(255) NULL',
            'student_gender' => 'VARCHAR(10) NULL',
            'student_civil' => 'VARCHAR(10) NULL',
            'student_email' => 'VARCHAR(254) NOT NULL',
            'student_nic' => 'VARCHAR(20) NOT NULL',
            'student_dob' => 'VARCHAR(10) NULL',
            'student_address' => 'VARCHAR(255) NULL',
            'student_district' => 'VARCHAR(20) NULL',
            'student_divisions' => 'VARCHAR(50) NULL',
            'student_provice' => 'VARCHAR(100) NULL',
            'student_blood' => 'VARCHAR(5) NULL',
            'student_em_name' => 'VARCHAR(255) NULL',
            'student_em_address' => 'VARCHAR(255) NULL',
            'student_em_relation' => 'VARCHAR(20) NULL',
            'student_status' => 'VARCHAR(15) NULL',
            'student_nationality' => 'VARCHAR(50) NULL',
            'student_whatsapp' => 'VARCHAR(20) NULL',
            'student_religion' => 'VARCHAR(20) NULL',
            'student_documents_pdf' => 'VARCHAR(255) NULL',
        ];

        foreach ($columns as $name => $definition) {
            $check = $this->db->query(
                "SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'student'
                   AND COLUMN_NAME = '" . $this->db->escape($name) . "'
                 LIMIT 1"
            );
            $row = $check ? $check->fetch_assoc() : null;
            $charset = strtolower((string) ($row['CHARACTER_SET_NAME'] ?? ''));
            if ($charset === '' || $charset === 'utf8mb4') {
                continue;
            }
            $this->db->query(
                "ALTER TABLE `{$this->table}` MODIFY COLUMN `{$name}` {$definition}
                 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
        }
    }
    
    /**
     * Add student_conduct_accepted_at column to student table if it doesn't exist
     */
    public function addStudentConductAcceptedAtColumnIfNotExists() {
        try {
            $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'student_conduct_accepted_at'";
            $result = $this->db->query($checkSql);
            
            if ($result && $result->num_rows == 0) {
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `student_conduct_accepted_at` DATETIME DEFAULT NULL COMMENT 'Code of conduct accepted at' AFTER `bank_frontsheet_path`";
                $this->db->query($sql);
            }
        } catch (Exception $e) {
            // Column may already exist or AFTER column missing — retry without position
            try {
                $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'student_conduct_accepted_at'";
                $result = $this->db->query($checkSql);
                if ($result && $result->num_rows == 0) {
                    $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `student_conduct_accepted_at` DATETIME DEFAULT NULL COMMENT 'Code of conduct accepted at'";
                    $this->db->query($sql);
                }
            } catch (Exception $e2) {
                // Silently continue
            }
        }
    }
    
    /**
     * One acknowledgement timestamp per student for the rules and guidelines PDFs.
     */
    public function addStudentRulesAcknowledgedAtColumnIfNotExists() {
        try {
            $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'student_rules_acknowledged_at'";
            $result = $this->db->query($checkSql);
            if ($result && $result->num_rows == 0) {
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `student_rules_acknowledged_at` DATETIME DEFAULT NULL COMMENT 'Student rules and guidelines acknowledged at'";
                $this->db->query($sql);
            }
        } catch (Exception $e) {
            // Column may already exist.
        }
    }

    /**
     * Add allowance_eligible_date column to student table if it doesn't exist
     */
    public function addAllowanceEligibleDateColumnIfNotExists() {
        try {
            // Check if allowance_eligible_date field exists
            $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'allowance_eligible_date'";
            $result = $this->db->query($checkSql);
            
            if ($result->num_rows == 0) {
                // Add allowance_eligible_date field
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `allowance_eligible_date` DATE DEFAULT NULL COMMENT 'Date from which student becomes eligible for allowance' AFTER `allowance_eligible`";
                $this->db->query($sql);
            }
        } catch (Exception $e) {
            // Column might already exist or other error
            // Silently continue
        }
    }
    
    /**
     * Add student_profile_img column to student table if it doesn't exist
     * Also migrates data from file_path column if it exists
     */
    public function addStudentProfileImgColumnIfNotExists() {
        try {
            // Check if student_profile_img field exists
            $checkSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'student_profile_img'";
            $result = $this->db->query($checkSql);
            
            if ($result->num_rows == 0) {
                // Add student_profile_img field
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `student_profile_img` VARCHAR(255) DEFAULT NULL COMMENT 'Profile image path relative to assets folder' AFTER `student_status`";
                $this->db->query($sql);
                
                // Migrate data from file_path if it exists
                $checkFilePathSql = "SHOW COLUMNS FROM `{$this->table}` LIKE 'file_path'";
                $filePathResult = $this->db->query($checkFilePathSql);
                if ($filePathResult->num_rows > 0) {
                    // Migrate existing data
                    $migrateSql = "UPDATE `{$this->table}` SET `student_profile_img` = `file_path` WHERE `file_path` IS NOT NULL AND `file_path` != ''";
                    $this->db->query($migrateSql);
                }
            }
        } catch (Exception $e) {
            // Column might already exist or other error
            // Silently continue
        }
    }
    
    /**
     * Canonical + legacy folders under assets/img where student photos may live.
     * (Legacy typo "Studnet" and accidental "Studnet_profile1" are kept on purpose.)
     *
     * @return list<string>
     */
    public static function profileImageDirectories(): array {
        return [
            'img/Studnet_profile',
            'img/Studnet_profile1',
            'img/student_profile',
            'img/Student_profile',
        ];
    }

    /**
     * Sri Lanka ID / passport photo size (35×45 mm @ ~600 dpi).
     */
    public const ID_PHOTO_WIDTH = 826;
    public const ID_PHOTO_HEIGHT = 1062;

    /**
     * Ensure the canonical upload folder exists.
     */
    public function ensureProfileImageDirectory(): string {
        $dir = BASE_PATH . '/assets/img/Studnet_profile';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Center-crop / resize an image file to official ID photo size (35×45 mm).
     * Saves as JPEG. Returns the final absolute path (may change extension to .jpg).
     */
    public function normalizeToIdPhotoSize(string $absolutePath): ?string {
        if (!is_file($absolutePath) || !function_exists('imagecreatetruecolor')) {
            return is_file($absolutePath) ? $absolutePath : null;
        }

        $info = @getimagesize($absolutePath);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            return $absolutePath;
        }

        $srcW = (int) $info[0];
        $srcH = (int) $info[1];
        $type = (int) ($info[2] ?? 0);
        $src = null;
        if ($type === IMAGETYPE_JPEG) {
            $src = @imagecreatefromjpeg($absolutePath);
        } elseif ($type === IMAGETYPE_PNG) {
            $src = @imagecreatefrompng($absolutePath);
        } elseif ($type === IMAGETYPE_GIF) {
            $src = @imagecreatefromgif($absolutePath);
        } elseif (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $src = @imagecreatefromwebp($absolutePath);
        }
        if (!$src) {
            return $absolutePath;
        }

        $dstW = self::ID_PHOTO_WIDTH;
        $dstH = self::ID_PHOTO_HEIGHT;
        $srcAspect = $srcW / max(1, $srcH);
        $dstAspect = $dstW / max(1, $dstH);

        if ($srcAspect > $dstAspect) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $dstAspect);
            $srcX = (int) max(0, round(($srcW - $cropW) / 2));
            $srcY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $dstAspect);
            $srcX = 0;
            $srcY = (int) max(0, round(($srcH - $cropH) / 2));
        }
        $cropW = max(1, min($cropW, $srcW - $srcX));
        $cropH = max(1, min($cropH, $srcH - $srcY));

        $dst = imagecreatetruecolor($dstW, $dstH);
        if (!$dst) {
            imagedestroy($src);
            return $absolutePath;
        }
        $white = imagecolorallocate($dst, 137, 207, 240);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $white);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $dstW, $dstH, $cropW, $cropH);
        imagedestroy($src);

        $dir = dirname($absolutePath);
        $base = pathinfo($absolutePath, PATHINFO_FILENAME);
        $jpgPath = $dir . DIRECTORY_SEPARATOR . $base . '.jpg';
        $ok = imagejpeg($dst, $jpgPath, 92);
        imagedestroy($dst);
        if (!$ok) {
            return $absolutePath;
        }
        if (realpath($jpgPath) !== realpath($absolutePath) && is_file($absolutePath)) {
            @unlink($absolutePath);
        }
        return $jpgPath;
    }

    /**
     * Get profile image URL for a student, or null when no readable file exists.
     */
    public function getProfileImagePath($student) {
        $relative = $this->resolveProfileImageRelativePath($student);
        if ($relative === null) {
            return null;
        }
        return APP_URL . '/assets/' . str_replace('\\', '/', $relative);
    }

    /**
     * Absolute filesystem path to the student profile photo, or null.
     *
     * @param array<string,mixed>|null $student
     */
    public function getProfileImageAbsolutePath($student): ?string {
        $relative = $this->resolveProfileImageRelativePath($student);
        if ($relative === null) {
            return null;
        }
        $full = realpath(BASE_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        return ($full !== false && is_file($full)) ? $full : null;
    }

    /**
     * Relative path under assets/ (e.g. img/Studnet_profile/file.jpg), or null if missing.
     * Accepts bare filenames, legacy folder names, and assets/-prefixed values.
     *
     * @param array<string,mixed>|null $student
     */
    public function resolveProfileImageRelativePath($student): ?string {
        $this->addStudentProfileImgColumnIfNotExists();
        if (!is_array($student)) {
            return null;
        }

        $raw = trim((string) ($student['student_profile_img'] ?? $student['file_path'] ?? ''));
        $studentId = trim((string) ($student['student_id'] ?? ''));
        $candidates = [];

        if ($raw !== '') {
            $path = str_replace('\\', '/', $raw);
            // Strip scheme/host if a full URL was stored.
            if (preg_match('#^https?://#i', $path)) {
                $path = (string) (parse_url($path, PHP_URL_PATH) ?? '');
            }
            $path = ltrim($path, '/');
            if (strpos($path, 'assets/') === 0) {
                $path = substr($path, 7);
            }
            // Ignore known placeholder that is not a real photo.
            if ($path === 'img/user.jpg' || $path === 'user.jpg') {
                $path = '';
            }

            if ($path !== '') {
                $candidates[] = $path;
                $base = basename($path);
                if ($base !== '' && $base !== $path) {
                    $candidates[] = $base;
                }
                // Normalize known folder aliases to the basename for directory search.
                foreach (self::profileImageDirectories() as $dir) {
                    $prefix = $dir . '/';
                    if (stripos($path, $prefix) === 0) {
                        $candidates[] = $prefix . basename($path);
                    } else {
                        $candidates[] = $prefix . basename($path);
                    }
                }
            }
        }

        // Fallback: derive common import filenames from student_id (2025/AUT/4AM001 → 2025_AUT_4AM001.jpg).
        if ($studentId !== '') {
            $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $studentId) ?: '';
            if ($safe !== '') {
                foreach (['.jpg', '.jpeg', '.png', '.gif', '.JPG', '.JPEG', '.PNG'] as $ext) {
                    $candidates[] = $safe . $ext;
                    foreach (self::profileImageDirectories() as $dir) {
                        $candidates[] = $dir . '/' . $safe . $ext;
                    }
                }
            }
        }

        $seen = [];
        foreach ($candidates as $rel) {
            $rel = ltrim(str_replace('\\', '/', (string) $rel), '/');
            if ($rel === '' || isset($seen[$rel])) {
                continue;
            }
            $seen[$rel] = true;

            // Bare filename: probe each known profile directory.
            if (strpos($rel, '/') === false) {
                foreach (self::profileImageDirectories() as $dir) {
                    $try = $dir . '/' . $rel;
                    if ($this->profileImageFileExists($try)) {
                        return $try;
                    }
                }
                // Also allow assets/img/<file> (legacy).
                $try = 'img/' . $rel;
                if ($this->profileImageFileExists($try)) {
                    return $try;
                }
                continue;
            }

            if ($this->profileImageFileExists($rel)) {
                return $rel;
            }

            // If path used a wrong profile folder name, retry basename in known dirs.
            $base = basename($rel);
            if ($base !== '' && stripos($rel, 'img/') === 0) {
                foreach (self::profileImageDirectories() as $dir) {
                    $try = $dir . '/' . $base;
                    if ($this->profileImageFileExists($try)) {
                        return $try;
                    }
                }
            }
        }

        return null;
    }

    private function profileImageFileExists(string $relativeUnderAssets): bool {
        $relativeUnderAssets = ltrim(str_replace('\\', '/', $relativeUnderAssets), '/');
        if ($relativeUnderAssets === '' || strpos($relativeUnderAssets, '..') !== false) {
            return false;
        }
        $full = BASE_PATH . '/assets/' . $relativeUnderAssets;
        return is_file($full);
    }

    /**
     * Build international digits for https://wa.me/{digits} — prefers WhatsApp field, then phone.
     * Handles common Sri Lanka formats (0XXXXXXXXX, 9-digit mobile).
     *
     * @param array<string, mixed> $student Row including student_whatsapp / student_phone
     */
    public static function digitsForWhatsAppMe(array $student): ?string {
        $prefer = trim((string) ($student['student_whatsapp'] ?? ''));
        $fallback = trim((string) ($student['student_phone'] ?? ''));
        $raw = $prefer !== '' ? $prefer : $fallback;
        $d = preg_replace('/\D+/', '', $raw);
        if ($d === '') {
            return null;
        }
        if (strlen($d) >= 11 && strlen($d) <= 15) {
            return $d;
        }
        if (strlen($d) === 10 && isset($d[0]) && $d[0] === '0') {
            return '94' . substr($d, 1);
        }
        if (strlen($d) === 9) {
            return '94' . $d;
        }
        if (strlen($d) >= 10 && strlen($d) <= 15) {
            return $d;
        }

        return null;
    }

    /**
     * Active Following / Internship students with no attendance for more than $months calendar months.
     * A punch before the counting start is ignored. 2026/2027 is counted only from 18 November 2026.
     *
     * @return list<array<string,mixed>>
     */
    public function findContinuouslyAbsent(string $departmentId = '', int $months = 2, string $academicYear = '', string $courseMode = ''): array
    {
        $months = max(1, min(12, $months));
        $check = $this->db->query("SHOW TABLES LIKE 'student_attendance'");
        $hasAttendance = $check && $check->num_rows > 0;
        $attendanceJoin = $hasAttendance
            ? "LEFT JOIN (
                    SELECT `student_id`,
                           MAX(`attendance_date`) AS last_attendance,
                           COUNT(DISTINCT `attendance_date`) AS present_days,
                           COUNT(DISTINCT CASE WHEN `attendance_date` >= '2026-11-18' THEN `attendance_date` END) AS present_days_intake
                    FROM `student_attendance`
                    WHERE `student_id` <> ''
                    GROUP BY `student_id`
               ) sa ON BINARY sa.`student_id` = BINARY s.`student_id`"
            : '';
        $attendanceSelect = $hasAttendance
            ? 'sa.last_attendance, sa.present_days, sa.present_days_intake'
            : 'NULL AS last_attendance, 0 AS present_days, 0 AS present_days_intake';

        $sql = "SELECT s.`student_id`, s.`student_fullname`, s.`student_nic`, s.`student_phone`,
                       d.`department_id`, d.`department_name`, c.`course_name`,
                       se.`course_id`, se.`academic_year`, se.`course_mode`,
                       se.`student_enroll_date`, se.`student_enroll_status`,
                       {$attendanceSelect}
                FROM `{$this->table}` s
                INNER JOIN `student_enroll` se ON BINARY se.`student_id` = BINARY s.`student_id`
                    AND se.`student_enroll_status` IN ('Following', 'Internship')
                INNER JOIN `course` c ON c.`course_id` = se.`course_id`
                INNER JOIN `department` d ON d.`department_id` = c.`department_id`
                {$attendanceJoin}
                WHERE s.`student_status` = 'Active'";
        $params = [];
        $types = '';
        if ($departmentId !== '') {
            $sql .= ' AND d.`department_id` = ?';
            $params[] = $departmentId;
            $types .= 's';
        }
        if ($academicYear !== '') {
            $sql .= ' AND se.`academic_year` = ?';
            $params[] = $academicYear;
            $types .= 's';
        }
        $mode = strtoupper(trim($courseMode));
        if ($mode === 'FULL TIME' || $mode === 'FULL') {
            $courseMode = 'Full';
        } elseif ($mode === 'PART TIME' || $mode === 'PART') {
            $courseMode = 'Part';
        } else {
            $courseMode = '';
        }
        if ($courseMode !== '') {
            $sql .= ' AND LOWER(TRIM(se.`course_mode`)) = LOWER(TRIM(?))';
            $params[] = $courseMode;
            $types .= 's';
        }
        $sql .= ' ORDER BY d.`department_name`, s.`student_fullname`';

        if ($params) {
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
            $stmt = null;
        }
        if (!$result) {
            if ($stmt) {
                $stmt->close();
            }
            return [];
        }

        $best = [];
        while ($row = $result->fetch_assoc()) {
            $id = (string) ($row['student_id'] ?? '');
            if ($id === '') {
                continue;
            }
            $enrollDate = (string) ($row['student_enroll_date'] ?? '');
            $current = (string) ($best[$id]['student_enroll_date'] ?? '');
            if (!isset($best[$id]) || $enrollDate > $current) {
                $best[$id] = $row;
            }
        }
        if ($stmt) {
            $stmt->close();
        }

        require_once BASE_PATH . '/helpers/AttendanceRules.php';
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo'));
        $todayYmd = $today->format('Y-m-d');
        $cutoff = $today->modify('-' . $months . ' months')->format('Y-m-d');
        $floor = AttendanceRules::INTAKE_2026_ATTENDANCE_FROM;
        $recordStart = '';
        if ($hasAttendance) {
            $span = $this->db->query("SELECT MIN(`attendance_date`) AS first_day FROM `student_attendance` WHERE `student_id` <> ''");
            $spanRow = $span ? $span->fetch_assoc() : null;
            $recordStart = trim((string) ($spanRow['first_day'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $recordStart)) {
                $recordStart = '';
            }
        }
        if ($recordStart === '' || $recordStart >= $cutoff) {
            return [];
        }

        $out = [];
        foreach ($best as $row) {
            $year = trim((string) ($row['academic_year'] ?? ''));
            $enrollDate = trim((string) ($row['student_enroll_date'] ?? ''));
            $validEnroll = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $enrollDate) && $enrollDate !== '0000-00-00';
            if ($year === '2026/2027') {
                $countFrom = ($validEnroll && $enrollDate > $floor) ? $enrollDate : $floor;
            } else {
                $countFrom = $validEnroll ? $enrollDate : '';
            }

            $last = trim((string) ($row['last_attendance'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $last)) {
                $last = '';
            }
            if ($last !== '' && $countFrom !== '' && $last < $countFrom) {
                $last = '';
            }

            $observedFrom = $countFrom;
            if ($recordStart !== '' && ($observedFrom === '' || $observedFrom < $recordStart)) {
                $observedFrom = $recordStart;
            }

            if ($last !== '') {
                if ($last >= $cutoff) {
                    continue;
                }
                $absentSince = (new DateTimeImmutable($last))->modify('+1 day')->format('Y-m-d');
            } else {
                if ($observedFrom === '' || $observedFrom >= $cutoff || $observedFrom > $todayYmd) {
                    continue;
                }
                $absentSince = $observedFrom;
            }

            $since = DateTimeImmutable::createFromFormat('!Y-m-d', $absentSince, new DateTimeZone('Asia/Colombo'));
            $days = $since ? (int) $today->diff($since)->days : 0;
            if ($last === '') {
                $presentDays = 0;
            } elseif ($year === '2026/2027') {
                $presentDays = (int) ($row['present_days_intake'] ?? 0);
            } else {
                $presentDays = (int) ($row['present_days'] ?? 0);
            }
            $row['last_attendance'] = $last;
            $row['present_days'] = $presentDays;
            $row['present_dates'] = [];
            $row['count_from'] = $countFrom;
            $row['absent_since'] = $absentSince;
            $row['absent_days'] = $days;
            $out[] = $row;
        }

        if ($hasAttendance) {
            $this->attachLongAbsentPresentDates($out, $todayYmd);
        }

        usort($out, function ($a, $b) {
            $dept = strcmp((string) $a['department_name'], (string) $b['department_name']);
            if ($dept !== 0) {
                return $dept;
            }
            $days = ((int) $b['absent_days']) <=> ((int) $a['absent_days']);
            if ($days !== 0) {
                return $days;
            }
            return strcmp((string) $a['student_fullname'], (string) $b['student_fullname']);
        });
        return $out;
    }

    /**
     * Fill present_dates for rows that have a counted punch, then set present_days to that list.
     *
     * @param list<array<string,mixed>> $rows
     */
    private function attachLongAbsentPresentDates(array &$rows, string $todayYmd): void
    {
        $wanted = [];
        foreach ($rows as $index => $row) {
            if ((int) ($row['present_days'] ?? 0) > 0 && trim((string) ($row['student_id'] ?? '')) !== '') {
                $wanted[(string) $row['student_id']] = $index;
            }
        }
        if ($wanted === []) {
            return;
        }

        $byStudent = [];
        foreach (array_chunk(array_keys($wanted), 150) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT `student_id`, `attendance_date`
                    FROM `student_attendance`
                    WHERE `student_id` IN ({$placeholders})
                    GROUP BY `student_id`, `attendance_date`
                    ORDER BY `attendance_date`";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return;
            }
            $types = str_repeat('s', count($chunk));
            $stmt->bind_param($types, ...$chunk);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($result && ($dateRow = $result->fetch_assoc())) {
                $id = (string) ($dateRow['student_id'] ?? '');
                $date = (string) ($dateRow['attendance_date'] ?? '');
                if ($id !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $byStudent[$id][] = $date;
                }
            }
            $stmt->close();
        }

        foreach ($wanted as $id => $index) {
            $from = (string) ($rows[$index]['count_from'] ?? '');
            $dates = [];
            foreach ($byStudent[$id] ?? [] as $date) {
                if ($date > $todayYmd) {
                    continue;
                }
                if ($from !== '' && $date < $from) {
                    continue;
                }
                $dates[] = $date;
            }
            $rows[$index]['present_dates'] = $dates;
            $rows[$index]['present_days'] = count($dates);
            if ($dates !== []) {
                $rows[$index]['last_attendance'] = $dates[count($dates) - 1];
            }
        }
    }

    /**
     * Set student Inactive and the current enrolment to Long Absent. Rolls back if either update fails.
     */
    public function inactivateForLongAbsence(string $studentId, string $courseId, string $academicYear, string $oldEnrollStatus, string $changedBy): bool
    {
        $studentId = trim($studentId);
        $courseId = trim($courseId);
        $academicYear = trim($academicYear);
        if ($studentId === '' || $courseId === '' || $academicYear === '') {
            return false;
        }

        require_once BASE_PATH . '/models/StudentEnrollmentModel.php';
        (new StudentEnrollmentModel())->ensureEnrollStatusValues();

        $this->db->begin_transaction();
        $status = 'Inactive';
        $studentSql = "UPDATE `{$this->table}` SET `student_status` = ?
                       WHERE `student_id` = ? AND `student_status` = 'Active'";
        $studentStmt = $this->db->prepare($studentSql);
        if (!$studentStmt) {
            $this->db->rollback();
            return false;
        }
        $studentStmt->bind_param('ss', $status, $studentId);
        $studentOk = $studentStmt->execute() && $studentStmt->affected_rows === 1;
        $studentStmt->close();
        if (!$studentOk) {
            $this->db->rollback();
            return false;
        }

        $enrollStatus = 'Long Absent';
        $enrollSql = "UPDATE `student_enroll` SET `student_enroll_status` = ?
                      WHERE `student_id` = ? AND `course_id` = ? AND `academic_year` = ?
                        AND `student_enroll_status` IN ('Following', 'Internship')";
        $enrollStmt = $this->db->prepare($enrollSql);
        if (!$enrollStmt) {
            $this->db->rollback();
            return false;
        }
        $enrollStmt->bind_param('ssss', $enrollStatus, $studentId, $courseId, $academicYear);
        $enrollOk = $enrollStmt->execute() && $enrollStmt->affected_rows >= 1;
        $enrollStmt->close();
        if (!$enrollOk) {
            $this->db->rollback();
            return false;
        }
        $this->db->commit();

        $this->syncUserActiveWithStudentStatus($studentId);
        $by = trim($changedBy) !== '' ? $changedBy : 'staff';
        $reason = 'Continuously absent for more than 2 months';
        $this->logStatusChange($studentId, 'Active', 'Inactive', $reason, $by);
        $prior = trim($oldEnrollStatus) !== '' ? $oldEnrollStatus : 'Following';
        $this->logStatusChange($studentId, $prior, 'Long Absent', $reason, $by);
        return true;
    }
}

