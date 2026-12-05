<?php
declare(strict_types=1);

/**
 * Month report detail: same rows as the device dashboard (per employee per day with times),
 * for the calendar month range. Uses staff_attendance_dashboard_fetch_from_db().
 *
 * @return array{employees: array, grouped: array, dbError: string|null}
 */
function staff_attendance_month_report_fetch(string $reportMonth, string $employeeNo): array
{
    return staff_attendance_month_range_fetch($reportMonth, $reportMonth, $employeeNo);
}

/**
 * First and last day from a start month through an end month.
 * If the end is before the start, the two months are swapped.
 * The range is kept to 12 months.
 *
 * @return array{from: string, to: string, label: string, start: string, end: string}
 */
function staff_attendance_month_range_bounds(string $startMonth, string $endMonth): array
{
    require_once __DIR__ . '/../config.php';

    $tz = new DateTimeZone(defined('STAFF_TIMEZONE') ? STAFF_TIMEZONE : 'Asia/Colombo');
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startMonth . '-01', $tz);
    if ($start === false) {
        $start = new DateTimeImmutable('first day of this month', $tz);
    }
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $endMonth . '-01', $tz);
    if ($end === false) {
        $end = $start;
    }
    if ($end < $start) {
        $swap = $start;
        $start = $end;
        $end = $swap;
    }
    $maxEnd = $start->modify('+11 months');
    if ($end > $maxEnd) {
        $end = $maxEnd;
    }

    return [
        'from' => $start->format('Y-m-d'),
        'to' => $end->format('Y-m-t'),
        'label' => $start->format('Y-m') === $end->format('Y-m')
            ? $start->format('F Y')
            : $start->format('F Y') . ' – ' . $end->format('F Y'),
        'start' => $start->format('Y-m'),
        'end' => $end->format('Y-m'),
    ];
}

/**
 * Attendance rows from the start month through the end month.
 *
 * @return array{employees: array, grouped: array, dbError: string|null, from: string, to: string, label: string, start: string, end: string}
 */
function staff_attendance_month_range_fetch(string $startMonth, string $endMonth, string $employeeNo): array
{
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/dashboard_data.php';

    if ($startMonth === '' || !preg_match('/^\d{4}-\d{2}$/', $startMonth)) {
        return [
            'employees' => [],
            'grouped' => [],
            'dbError' => null,
            'from' => '',
            'to' => '',
            'label' => '',
            'start' => '',
            'end' => '',
        ];
    }
    if ($endMonth === '' || !preg_match('/^\d{4}-\d{2}$/', $endMonth)) {
        $endMonth = $startMonth;
    }

    $bounds = staff_attendance_month_range_bounds($startMonth, $endMonth);
    $data = staff_attendance_dashboard_fetch_from_db($bounds['from'], $bounds['to'], trim($employeeNo), true);
    $data['from'] = $bounds['from'];
    $data['to'] = $bounds['to'];
    $data['label'] = $bounds['label'];
    $data['start'] = $bounds['start'];
    $data['end'] = $bounds['end'];

    return $data;
}

function staff_attendance_month_report_is_weekend(string $ymd): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return false;
    }
    $n = (int) date('N', strtotime($ymd . ' 12:00:00'));

    return $n >= 6;
}

/**
 * @param array<int, array<string, mixed>> $grouped
 * @return array<int, array<string, mixed>>
 */
function staff_attendance_month_report_filter_days(array $grouped, string $daySplit): array
{
    if ($daySplit !== 'weekdays' && $daySplit !== 'weekends') {
        return $grouped;
    }
    $wantWeekend = $daySplit === 'weekends';
    $rows = [];
    foreach ($grouped as $row) {
        $isWeekend = staff_attendance_month_report_is_weekend((string) ($row['d'] ?? ''));
        if ($isWeekend === $wantWeekend) {
            $rows[] = $row;
        }
    }

    return $rows;
}

/**
 * Flat rows for the Excel report. Staff ID is the device employee number stored as staff_id.
 *
 * @param array<int, array<string, mixed>> $grouped
 * @return array<int, array{staff_id: string, staff_name: string, date: string, day: string, day_type: string, in: string, out: string, other: string}>
 */
function staff_attendance_month_report_export_rows(array $grouped): array
{
    require_once __DIR__ . '/../config.php';

    $rows = [];
    foreach (staff_attendance_month_report_sort_grouped($grouped) as $r) {
        $split = attendance_split_day_times((string) ($r['times_csv'] ?? ''));
        $d = (string) ($r['d'] ?? '');
        $weekend = staff_attendance_month_report_is_weekend($d);
        $other = $split['other'] !== [] ? implode(', ', $split['other']) : '';
        $rows[] = [
            'staff_id' => (string) ($r['employee_no'] ?? ''),
            'staff_name' => trim((string) ($r['staff_name'] ?? '')),
            'date' => $d,
            'day' => $d !== '' ? date('l', strtotime($d . ' 12:00:00')) : '',
            'day_type' => $weekend ? 'Weekend' : 'Weekday',
            'in' => (string) $split['in'],
            'out' => (string) $split['out'],
            'other' => $other,
        ];
    }

    return $rows;
}

/**
 * Sort grouped rows by staff name, employee no., then date (for “all employees” view and PDF sections).
 *
 * @param array<int, array<string, mixed>> $grouped
 * @return array<int, array<string, mixed>>
 */
function staff_attendance_month_report_sort_grouped(array $grouped): array
{
    $rows = $grouped;
    usort($rows, static function (array $a, array $b): int {
        $cmp = strcmp((string) ($a['staff_name'] ?? ''), (string) ($b['staff_name'] ?? ''));
        if ($cmp !== 0) {
            return $cmp;
        }
        $cmp = strcmp((string) ($a['employee_no'] ?? ''), (string) ($b['employee_no'] ?? ''));
        if ($cmp !== 0) {
            return $cmp;
        }

        return strcmp((string) ($a['d'] ?? ''), (string) ($b['d'] ?? ''));
    });

    return $rows;
}

/**
 * One PDF table row (no employee columns — name appears in section header).
 *
 * @param array<string, mixed> $r
 * @return array<string, string>
 */
function staff_attendance_month_report_row_for_pdf(array $r): array
{
    require_once __DIR__ . '/../config.php';

    $split = attendance_split_day_times((string) ($r['times_csv'] ?? ''));
    $d = (string) ($r['d'] ?? '');
    $dayLabel = $d !== '' ? date('l', strtotime($d . ' 12:00:00')) : '';
    $otherStr = $split['other'] !== [] ? implode(', ', $split['other']) : '—';

    return [
        'date' => $d,
        'day' => $dayLabel,
        'check_in' => $split['in'],
        'check_out' => $split['out'],
        'other' => $otherStr === '—' ? '' : $otherStr,
    ];
}

/**
 * Group rows into PDF sections: one section per employee (A4 portrait, one page per employee).
 *
 * @param array<int, array<string, mixed>> $grouped
 * @return array<int, array{employeeLabel: string, rows: array<int, array<string, string>>}>
 */
function staff_attendance_month_report_sections_from_grouped(array $grouped, string $labelSuffix = ''): array
{
    if ($grouped === []) {
        return [];
    }

    $sorted = staff_attendance_month_report_sort_grouped($grouped);
    $sections = [];
    $lastEno = null;

    foreach ($sorted as $r) {
        $eno = (string) ($r['employee_no'] ?? '');
        $sn = trim((string) ($r['staff_name'] ?? ''));
        $label = $sn !== '' ? $sn . ' (' . $eno . ')' : $eno;
        if ($labelSuffix !== '') {
            $label .= ' — ' . $labelSuffix;
        }

        if ($lastEno !== $eno) {
            $sections[] = [
                'employeeLabel' => $label,
                'rows' => [],
            ];
            $lastEno = $eno;
        }

        $sections[count($sections) - 1]['rows'][] = staff_attendance_month_report_row_for_pdf($r);
    }

    return $sections;
}

/**
 * Display month label and employee filter line for report header / PDF.
 *
 * @param array<int, array<string, mixed>> $employees
 * @return array{monthDisplay: string, employeeFilterLabel: string}
 */
function staff_attendance_month_report_header_meta(string $reportMonth, string $employeeNo, array $employees): array
{
    $monthDisplay = '';
    if ($reportMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
        $monthDisplay = date('F Y', strtotime($reportMonth . '-01'));
    }

    $employeeFilterLabel = 'All employees';
    $employeeNo = trim($employeeNo);
    if ($employeeNo !== '') {
        $found = false;
        foreach ($employees as $em) {
            if ((string) ($em['employee_no'] ?? '') === $employeeNo) {
                $sn = trim((string) ($em['staff_name'] ?? ''));
                $employeeFilterLabel = $sn !== '' ? $sn . ' (' . $employeeNo . ')' : $employeeNo;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $employeeFilterLabel = $employeeNo;
        }
    }

    return [
        'monthDisplay' => $monthDisplay,
        'employeeFilterLabel' => $employeeFilterLabel,
    ];
}
