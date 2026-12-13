<?php
/**
 * Attendance Model
 */

class AttendanceModel extends Model {
    protected $table = 'attendance';
    
    protected function getPrimaryKey() {
        return 'attendance_id';
    }
    
    /**
     * Students for a class attendance sheet.
     * Only Active students whose enrolment for this course and year is Following.
     * A group, when chosen, must be an active group of that same course and year,
     * and the student must still be an active member of it.
     */
    public function getStudentsForAttendance($filters = []) {
        $sql = "SELECT DISTINCT s.student_id,
                TRIM(s.student_fullname) AS student_fullname,
                TRIM(s.student_ininame) AS student_ininame,
                TRIM(s.student_nic) AS student_nic,
                TRIM(s.student_phone) AS student_phone,
                COALESCE(NULLIF(TRIM(s.student_fullname), ''), NULLIF(TRIM(s.student_ininame), ''), s.student_id) AS export_name,
                se.course_id, se.course_mode, TRIM(c.course_name) AS course_name, d.department_name
                FROM `student` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                INNER JOIN `department` d ON c.department_id = d.department_id";
        
        if (!empty($filters['group_id'])) {
            $sql .= " INNER JOIN `group_students` gs ON s.student_id = gs.student_id AND gs.status = 'active'
                      INNER JOIN `groups` g ON g.id = gs.group_id AND g.status = 'active'
                          AND g.course_id = se.course_id AND g.academic_year = se.academic_year";
        }
        
        $sql .= " WHERE se.student_enroll_status = 'Following'
                  AND s.student_status = 'Active'";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['department_id'])) {
            $sql .= " AND d.department_id = ?";
            $params[] = $filters['department_id'];
            $types .= 's';
        }
        
        if (!empty($filters['course_id'])) {
            $sql .= " AND c.course_id = ?";
            $params[] = $filters['course_id'];
            $types .= 's';
        }
        
        if (!empty($filters['academic_year'])) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $filters['academic_year'];
            $types .= 's';
        }
        
        if (!empty($filters['group_id'])) {
            $sql .= " AND g.id = ?";
            $params[] = (int) $filters['group_id'];
            $types .= 'i';
        }
        
        $sql .= " ORDER BY s.student_id ASC";
        
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                error_log('AttendanceModel::getStudentsForAttendance prepare failed: ' . $this->db->getConnection()->error);
                return [];
            }
            $bind = [];
            $bind[] = &$types;
            foreach ($params as $k => $_v) {
                $bind[] = &$params[$k];
            }
            if (!call_user_func_array([$stmt, 'bind_param'], $bind)) {
                error_log('AttendanceModel::getStudentsForAttendance bind_param failed: ' . $stmt->error);
                return [];
            }
            if (!$stmt->execute()) {
                error_log('AttendanceModel::getStudentsForAttendance execute failed: ' . $stmt->error);
                return [];
            }
            $result = $stmt->get_result();
            if ($result === false) {
                error_log('AttendanceModel::getStudentsForAttendance get_result failed (mysqlnd required): ' . $stmt->error);
                return [];
            }
        } else {
            $result = $this->db->query($sql);
            if ($result === false) {
                error_log('AttendanceModel::getStudentsForAttendance query failed: ' . $this->db->getConnection()->error);
                return [];
            }
        }
        
        $data = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Normalise keys (some drivers / settings vary case) for views & exports.
                $norm = [];
                foreach ($row as $k => $v) {
                    $norm[is_string($k) ? strtolower($k) : $k] = $v;
                }
                $data[] = self::formatStudentDisplayNames($norm);
            }
        }
        
        return $data;
    }

    /**
     * Title-case student name fields for attendance screens and exports.
     */
    private static function formatStudentDisplayNames(array $row): array {
        require_once BASE_PATH . '/helpers/FormatHelper.php';

        foreach (['student_fullname', 'student_ininame', 'export_name'] as $field) {
            if (!empty($row[$field]) && is_string($row[$field])) {
                $row[$field] = FormatHelper::personName($row[$field]);
            }
        }

        return $row;
    }

    /**
     * Saved class-attendance marks for many students in one date range.
     * @return array<string, array<string, mixed>> [student_id => [Y-m-d => status]]
     */
    public function getAttendanceForStudents(array $studentIds, $startDate, $endDate): array {
        $studentIds = array_values(array_unique(array_filter(array_map('strval', $studentIds), 'strlen')));
        $map = [];
        if (empty($studentIds)) {
            return $map;
        }

        $conn = $this->db->getConnection();
        foreach (array_chunk($studentIds, 200) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT `student_id`, `date`, `attendance_status`
                    FROM `{$this->table}`
                    WHERE `student_id` IN ({$placeholders}) AND `date` >= ? AND `date` <= ?
                    ORDER BY `date` ASC";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                error_log('AttendanceModel::getAttendanceForStudents prepare failed: ' . $conn->error);
                continue;
            }
            $params = array_merge($chunk, [$startDate, $endDate]);
            $stmt->bind_param(str_repeat('s', count($params)), ...$params);
            if (!$stmt->execute()) {
                error_log('AttendanceModel::getAttendanceForStudents execute failed: ' . $stmt->error);
                $stmt->close();
                continue;
            }
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $map[(string) $row['student_id']][(string) $row['date']] = $row['attendance_status'];
                }
            }
            $stmt->close();
        }

        return $map;
    }
    
    /**
     * Get attendance for a student and date range
     */
    public function getAttendanceByStudentAndDateRange($studentId, $startDate, $endDate) {
        $sql = "SELECT `date`, `attendance_status` 
                FROM `{$this->table}` 
                WHERE `student_id` = ? AND `date` >= ? AND `date` <= ?
                ORDER BY `date` ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("sss", $studentId, $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[$row['date']] = $row['attendance_status'];
            }
        }
        
        return $data;
    }
    
    /**
     * Bulk update attendance using chunk method
     */
    public function bulkUpdateAttendance($attendanceData, $chunkSize = 100) {
        // Get the actual mysqli connection
        $conn = $this->db->getConnection();
        
        // Process in chunks to avoid memory issues
        $chunks = array_chunk($attendanceData, $chunkSize);
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($chunks as $chunk) {
            $conn->begin_transaction();
            
            try {
                foreach ($chunk as $record) {
                    $studentId = $record['student_id'];
                    $date = $record['date'];
                    $status = $record['attendance_status'];
                    $moduleName = $record['module_name'] ?? 'General';
                    $staffName = $record['staff_name'] ?? $_SESSION['user_name'] ?? 'System';
                    
                    // Check if record exists and get current status
                    $checkSql = "SELECT `attendance_id`, `attendance_status` FROM `{$this->table}` 
                                 WHERE `student_id` = ? AND `date` = ? AND `module_name` = ?";
                    $checkStmt = $conn->prepare($checkSql);
                    if (!$checkStmt) {
                        throw new Exception('Failed to prepare check statement: ' . $conn->error);
                    }
                    $checkStmt->bind_param("sss", $studentId, $date, $moduleName);
                    if (!$checkStmt->execute()) {
                        throw new Exception('Failed to execute check: ' . $checkStmt->error);
                    }
                    $existingRecord = $checkStmt->get_result()->fetch_assoc();
                    $checkStmt->close();
                    
                    // Skip updating if existing record is a holiday (-1) and new status is also -1
                    // This prevents unnecessary updates to holidays that are already set
                    if ($existingRecord && $existingRecord['attendance_status'] == -1 && $status == -1) {
                        // Holiday already exists, skip update to prevent timestamp changes
                        $successCount++;
                        continue;
                    }
                    
                    if ($existingRecord) {
                        // Update existing record (but not if it's already a holiday being set as holiday)
                        $updateSql = "UPDATE `{$this->table}` 
                                      SET `attendance_status` = ?, `staff_name` = ?
                                      WHERE `student_id` = ? AND `date` = ? AND `module_name` = ?";
                        $updateStmt = $conn->prepare($updateSql);
                        if (!$updateStmt) {
                            throw new Exception('Failed to prepare update statement: ' . $conn->error);
                        }
                        $updateStmt->bind_param("issss", $status, $staffName, $studentId, $date, $moduleName);
                        if (!$updateStmt->execute()) {
                            throw new Exception('Failed to execute update: ' . $updateStmt->error);
                        }
                        $updateStmt->close();
                    } else {
                        // Insert new record
                        $insertSql = "INSERT INTO `{$this->table}` 
                                      (`student_id`, `module_name`, `staff_name`, `attendance_status`, `date`) 
                                      VALUES (?, ?, ?, ?, ?)";
                        $insertStmt = $conn->prepare($insertSql);
                        if (!$insertStmt) {
                            throw new Exception('Failed to prepare insert statement: ' . $conn->error);
                        }
                        $insertStmt->bind_param("sssis", $studentId, $moduleName, $staffName, $status, $date);
                        if (!$insertStmt->execute()) {
                            throw new Exception('Failed to execute insert: ' . $insertStmt->error);
                        }
                        $insertStmt->close();
                    }
                    
                    $successCount++;
                }
                
                $conn->commit();
            } catch (Exception $e) {
                $conn->rollback();
                $errorCount += count($chunk);
                error_log('Attendance update error: ' . $e->getMessage());
                error_log('Stack trace: ' . $e->getTraceAsString());
                // Re-throw if it's a critical error (like database connection)
                if (strpos($e->getMessage(), 'Connection') !== false || 
                    strpos($e->getMessage(), 'database') !== false ||
                    strpos($e->getMessage(), 'SQL') !== false) {
                    throw $e;
                }
            }
        }
        
        return [
            'success' => $successCount,
            'errors' => $errorCount,
            'total' => count($attendanceData)
        ];
    }
    
    /**
     * Delete attendance records (for clearing/resetting)
     */
    public function deleteAttendanceByDateRange($studentIds, $startDate, $endDate) {
        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $sql = "DELETE FROM `{$this->table}` 
                WHERE `student_id` IN ($placeholders) AND `date` >= ? AND `date` <= ?";
        
        $stmt = $this->db->prepare($sql);
        $types = str_repeat('s', count($studentIds)) . 'ss';
        $params = array_merge($studentIds, [$startDate, $endDate]);
        
        $refs = [];
        foreach ($params as $key => $value) {
            $refs[$key] = &$params[$key];
        }
        
        call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $refs));
        
        return $stmt->execute();
    }
    
    /**
     * Get attendance report with day-by-day data for active students
     * Excludes weekends and holidays (-1 values)
     */
    public function getAttendanceReport($month, $filters = []) {
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));
        
        return $this->getAttendanceReportByDateRange($startDate, $endDate, $filters);
    }
    
    /**
     * Get attendance report with percentages for active students
     * Excludes weekends and holidays (-1 values)
     */
    public function getAttendanceReportByDateRange($startDate, $endDate, $filters = []) {
        $conn = $this->db->getConnection();
        
        // Build query for active students with bank details (allowance_eligible_date may not exist in all DBs)
        $sql = "SELECT DISTINCT 
                    s.student_id,
                    s.student_fullname,
                    s.student_nic,
                    s.bank_name,
                    s.bank_account_no,
                    s.bank_branch,
                    s.allowance_eligible,
                    s.allowance_eligible_date,
                    se.course_id,
                    c.course_name,
                    d.department_name,
                    se.academic_year
                FROM `student` s
                INNER JOIN `student_enroll` se ON s.student_id = se.student_id
                INNER JOIN `course` c ON se.course_id = c.course_id
                INNER JOIN `department` d ON c.department_id = d.department_id
                WHERE s.student_status = 'Active'";
        
        $params = [];
        $types = '';

        // Default: Following only. Finance payment / locked-month reports also include Internship
        // (cohorts often move to Internship after the attendance month).
        if (!empty($filters['include_internship'])) {
            $sql .= " AND se.student_enroll_status IN ('Following', 'Internship')";
        } else {
            $sql .= " AND se.student_enroll_status = 'Following'";
        }
        
        // Apply filters
        if (!empty($filters['department_id'])) {
            $sql .= " AND d.department_id = ?";
            $params[] = $filters['department_id'];
            $types .= 's';
        }
        
        if (!empty($filters['course_id'])) {
            $sql .= " AND c.course_id = ?";
            $params[] = $filters['course_id'];
            $types .= 's';
        }
        
        if (!empty($filters['academic_year'])) {
            $sql .= " AND se.academic_year = ?";
            $params[] = $filters['academic_year'];
            $types .= 's';
        }
        
        // Filter by allowance eligible if requested
        if (!empty($filters['eligible_only']) && $filters['eligible_only']) {
            $sql .= " AND s.allowance_eligible = 1";
        }
        
        // Attendance report: load only full-time students (course_mode = 'Full')
        $sql .= " AND se.course_mode = 'Full'";
        
        // Eligibility month: if set, student appears only from that calendar month onward; NULL skips this filter
        $sql .= " AND (s.allowance_eligible_date IS NULL OR DATE_FORMAT(s.allowance_eligible_date, '%Y-%m') <= DATE_FORMAT(?, '%Y-%m'))";
        $params[] = $startDate;
        $types .= 's';
        
        $sql .= " ORDER BY s.student_id ASC";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("AttendanceModel::getAttendanceReportByDateRange - Prepare failed: " . $conn->error);
            return [];
        }
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            error_log("AttendanceModel::getAttendanceReportByDateRange - Execute failed: " . $stmt->error);
            $stmt->close();
            return [];
        }
        $result = $stmt->get_result();
        
        $reportYm = substr($startDate, 0, 7);
        // From Jan 2026 onward: >=90% = 7500, >=75% = 6000; before Jan 2026: 5000 / 4000
        $allowanceTierHigh = ($reportYm >= '2026-01') ? 7500 : 5000;
        $allowanceTierMid = ($reportYm >= '2026-01') ? 6000 : 4000;
        
        // Attendance source: manual (default, marked by staff), finger (biometric device) or both (either counts)
        $source = $filters['source'] ?? 'manual';
        if (!in_array($source, ['manual', 'finger', 'both'], true)) {
            $source = 'manual';
        }
        $includeFinger = !empty($filters['include_finger']) || $source !== 'manual';

        $baseRows = [];
        while ($r = $result->fetch_assoc()) {
            $baseRows[] = $r;
        }

        $fingerMap = [];
        if ($includeFinger && !empty($baseRows)) {
            $fingerMap = $this->getFingerDayMap(array_column($baseRows, 'student_id'), $startDate, $endDate);
        }
        $today = date('Y-m-d');

        $students = [];
        foreach ($baseRows as $row) {
            $studentId = $row['student_id'];
            
            // Get attendance records for this student
            $attendanceSql = "SELECT `date`, `attendance_status` 
                            FROM `{$this->table}` 
                            WHERE `student_id` = ? AND `date` >= ? AND `date` <= ?
                            ORDER BY `date` ASC";
            $attendanceStmt = $conn->prepare($attendanceSql);
            if (!$attendanceStmt) {
                error_log("AttendanceModel::getAttendanceReportByDateRange - Attendance prepare failed: " . $conn->error);
                continue;
            }
            $attendanceStmt->bind_param("sss", $studentId, $startDate, $endDate);
            $attendanceStmt->execute();
            $attendanceResult = $attendanceStmt->get_result();
            
            $attendanceRecords = [];
            while ($attRow = $attendanceResult->fetch_assoc()) {
                $attendanceRecords[$attRow['date']] = $attRow['attendance_status'];
            }
            $attendanceStmt->close();
            
            // Get working days only (excluding weekends)
            $workingDaysList = $this->getWorkingDaysInRange($startDate, $endDate);
            $workingDays = count($workingDaysList);
            
            // Create day-by-day attendance array (only for working days)
            $dayByDayAttendance = [];
            $presentDays = 0;
            $holidayDays = 0;
            
            $fingerByDay = [];
            $fingerPresentDays = 0;
            $fingerLateDays = 0;

            foreach ($workingDaysList as $day) {
                $date = $day['date'];
                $status = $attendanceRecords[$date] ?? null;

                // Finger (device) status for this day: P present, L late/incomplete, '' no punch
                $fingerMark = '';
                if ($includeFinger) {
                    $fingerMark = $fingerMap[$studentId][$date] ?? '';
                    if ($fingerMark === 'P' && $status != -1) {
                        $fingerPresentDays++;
                    } elseif ($fingerMark === 'L' && $status != -1) {
                        $fingerLateDays++;
                    }
                    $fingerByDay[$date] = $fingerMark;
                }

                if ($status == -1) {
                    $holidayDays++;
                    $dayByDayAttendance[$date] = 'H'; // Holiday (always from the manual calendar)
                    continue;
                }

                if ($source === 'finger') {
                    if ($fingerMark === 'P') {
                        $presentDays++;
                        $dayByDayAttendance[$date] = 'P';
                    } elseif ($fingerMark === 'L') {
                        $dayByDayAttendance[$date] = 'L';
                    } else {
                        $dayByDayAttendance[$date] = ($date <= $today) ? 'A' : '';
                    }
                } elseif ($source === 'both') {
                    if ($status == 1 || $fingerMark === 'P') {
                        $presentDays++;
                        $dayByDayAttendance[$date] = 'P';
                    } elseif ($status === 0) {
                        $dayByDayAttendance[$date] = 'A';
                    } elseif ($fingerMark === 'L') {
                        $dayByDayAttendance[$date] = 'L';
                    } else {
                        $dayByDayAttendance[$date] = '';
                    }
                } else {
                    if ($status == 1) {
                        $presentDays++;
                        $dayByDayAttendance[$date] = 'P'; // Present
                    } elseif ($status === 0) {
                        $dayByDayAttendance[$date] = 'A'; // Absent
                    } else {
                        $dayByDayAttendance[$date] = ''; // Not marked
                    }
                }
            }
            
            // Calculate effective working days (excluding holidays)
            $effectiveWorkingDays = $workingDays - $holidayDays;
            
            // Calculate attendance percentage
            $attendancePercentage = 0;
            if ($effectiveWorkingDays > 0) {
                $attendancePercentage = ($presentDays / $effectiveWorkingDays) * 100;
            }
            
            // Calculate allowance based on percentage and eligibility month
            // Tiers by report month: from Jan 2026 — >=90% = 7500, >=75% = 6000; otherwise 5000 / 4000
            // Payment only when report month (YYYY-MM) is on or after allowance_eligible_date month; NULL date = no month gate
            $allowance = 0;
            $isEligibleForMonth = false;
            
            if (!empty($row['allowance_eligible']) && $row['allowance_eligible'] == 1) {
                if (!empty($row['allowance_eligible_date'])) {
                    $eligibleYm = substr($row['allowance_eligible_date'], 0, 7);
                    if ($reportYm >= $eligibleYm) {
                        $isEligibleForMonth = true;
                    }
                } else {
                    $isEligibleForMonth = true;
                }
            }
            
            // Calculate allowance only if eligible for this month
            if ($isEligibleForMonth) {
                if ($attendancePercentage >= 90) {
                    $allowance = $allowanceTierHigh;
                } elseif ($attendancePercentage >= 75) {
                    $allowance = $allowanceTierMid;
                }
            }
            
            $row['present_days'] = $presentDays;
            $row['holiday_days'] = $holidayDays;
            $row['working_days'] = $workingDays;
            $row['effective_working_days'] = $effectiveWorkingDays;
            $row['attendance_percentage'] = round($attendancePercentage, 2);
            $row['allowance'] = $allowance;
            $row['day_by_day'] = $dayByDayAttendance;
            $row['all_days'] = $workingDaysList;
            $row['finger_by_day'] = $fingerByDay;
            $row['finger_present_days'] = $fingerPresentDays;
            $row['finger_late_days'] = $fingerLateDays;
            $row['finger_percentage'] = ($effectiveWorkingDays > 0)
                ? round(($fingerPresentDays / $effectiveWorkingDays) * 100, 2)
                : 0;
            $row['attendance_source'] = $source;
            
            $students[] = self::formatStudentDisplayNames($row);
        }
        
        $stmt->close();
        
        return $students;
    }

    /**
     * Finger (biometric device) attendance per student per day.
     * Present ('P') when In is 7:00–9:00 and Out is 15:30–17:00;
     * a punch in only one window = incomplete ('L'); no window punch = no entry.
     *
     * @param array $studentIds
     * @return array<string, array<string, string>> [student_id => [Y-m-d => 'P'|'L']]
     */
    public function getFingerDayMap(array $studentIds, $startDate, $endDate): array {
        $studentIds = array_values(array_unique(array_filter(array_map('strval', $studentIds), 'strlen')));
        if (empty($studentIds)) {
            return [];
        }

        $conn = $this->db->getConnection();
        $exists = $conn->query("SHOW TABLES LIKE 'student_attendance'");
        if (!$exists || $exists->num_rows === 0) {
            return [];
        }

        require_once BASE_PATH . '/models/StudentDeviceAttendanceModel.php';

        $map = [];
        foreach (array_chunk($studentIds, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT `student_id`, `attendance_date`,
                           GROUP_CONCAT(`attendance_time` ORDER BY `attendance_time` ASC SEPARATOR ',') AS times_csv
                    FROM `student_attendance`
                    WHERE `student_id` IN ({$placeholders}) AND `attendance_date` >= ? AND `attendance_date` <= ?
                    GROUP BY `student_id`, `attendance_date`";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                error_log('AttendanceModel::getFingerDayMap - Prepare failed: ' . $conn->error);
                continue;
            }
            $params = array_merge($chunk, [$startDate, $endDate]);
            $stmt->bind_param(str_repeat('s', count($params)), ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $split = StudentDeviceAttendanceModel::splitDayTimes(explode(',', (string) $r['times_csv']));
                $class = StudentDeviceAttendanceModel::classifyDayStatus($split['in'], $split['out'], $split['others']);
                $map[$r['student_id']][$r['attendance_date']] = ($class['status'] === 'present') ? 'P' : 'L';
            }
            $stmt->close();
        }

        return $map;
    }
    
    /**
     * Count working days (excluding weekends) between two dates
     */
    private function countWorkingDays($startDate, $endDate) {
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        
        $workingDays = 0;
        $current = clone $start;
        
        while ($current < $end) {
            $dayOfWeek = (int)$current->format('w'); // 0 = Sunday, 6 = Saturday
            if ($dayOfWeek != 0 && $dayOfWeek != 6) {
                $workingDays++;
            }
            $current->modify('+1 day');
        }
        
        return $workingDays;
    }
    
    /**
     * Get all working days (excluding weekends) in a date range
     */
    private function getWorkingDaysInRange($startDate, $endDate) {
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        
        $days = [];
        $current = clone $start;
        
        while ($current < $end) {
            $dayOfWeek = (int)$current->format('w'); // 0 = Sunday, 6 = Saturday
            if ($dayOfWeek != 0 && $dayOfWeek != 6) {
                $days[] = [
                    'date' => $current->format('Y-m-d'),
                    'day' => $current->format('d'),
                    'day_name' => $current->format('D')
                ];
            }
            $current->modify('+1 day');
        }
        
        return $days;
    }
    
    /**
     * Get all days in a date range (including weekends)
     */
    private function getAllDaysInRange($startDate, $endDate) {
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        
        $days = [];
        $current = clone $start;
        
        while ($current < $end) {
            $dayOfWeek = (int)$current->format('w'); // 0 = Sunday, 6 = Saturday
            $days[] = [
                'date' => $current->format('Y-m-d'),
                'day' => $current->format('d'),
                'day_name' => $current->format('D'),
                'is_weekend' => ($dayOfWeek == 0 || $dayOfWeek == 6)
            ];
            $current->modify('+1 day');
        }
        
        return $days;
    }
}

