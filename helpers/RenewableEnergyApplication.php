<?php
/**
 * Renewable Energy online application (NVQ Level 04 only).
 * Course catalogue is limited to Renewable Energy only.
 */
declare(strict_types=1);

class RenewableEnergyApplication {
    public const STREAM = 'renewable';
    public const DEPARTMENT_ID = 'EET';
    public const LEVEL = '04';

    /** @var list<string> */
    public const LEVELS = ['04'];

    /**
     * @return array<string, array{course_id: string, course_name: string, nvq_level: string, ojt: int, institute: int}>
     */
    public static function coursesByLevel(): array {
        return [
            '04' => [
                'course_id' => '5REG',
                'course_name' => 'Renewable Energy',
                'nvq_level' => '4',
                'ojt' => 12,
                'institute' => 24,
            ],
        ];
    }

    public static function isValidLevel(string $level): bool {
        return in_array($level, self::LEVELS, true);
    }

    /**
     * @return array{course_id: string, course_name: string, nvq_level: string, ojt: int, institute: int}|null
     */
    public static function courseForLevel(string $level): ?array {
        $map = self::coursesByLevel();
        return $map[$level] ?? null;
    }

    public static function courseNameForLevel(string $level): string {
        $row = self::courseForLevel($level);
        return $row ? (string) $row['course_name'] : '';
    }

    public static function isRenewableCourseName(string $stored): bool {
        $name = mb_strtolower(trim($stored), 'UTF-8');
        if ($name === '') {
            return false;
        }
        if (strpos($name, 'renewable energy') !== false) {
            return true;
        }
        foreach (self::coursesByLevel() as $row) {
            if (mb_strtolower((string) $row['course_name'], 'UTF-8') === $name) {
                return true;
            }
            if (strcasecmp((string) $row['course_id'], trim($stored)) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function rowIsRenewableApplication(array $row): bool {
        $c1 = trim((string) ($row['course_priority_1'] ?? ''));
        if ($c1 === '') {
            return true;
        }
        return self::isRenewableCourseName($c1);
    }

    public static function nvqCourseLevelForApplication(string $level): string {
        $row = self::courseForLevel($level);
        return $row ? (string) $row['nvq_level'] : '4';
    }

    /**
     * Prior NVQ qualification expected on the form for this application level.
     */
    public static function priorNvqLevel(string $level): string {
        return '3';
    }

    /**
     * Keep the Level 04 Renewable Energy catalogue row active.
     * Level 05 / 06 Renewable Energy rows created earlier are deactivated so they do not appear on other forms.
     */
    public static function ensureCoursesExist(): void {
        if (!defined('BASE_PATH')) {
            return;
        }
        require_once BASE_PATH . '/models/CourseModel.php';
        $model = new CourseModel();
        foreach (self::coursesByLevel() as $row) {
            $existing = $model->find($row['course_id']);
            if (is_array($existing) && !empty($existing['course_id'])) {
                if (($existing['course_status'] ?? '') !== CourseModel::STATUS_ACTIVE) {
                    $model->updateCourse($row['course_id'], ['course_status' => CourseModel::STATUS_ACTIVE]);
                }
                continue;
            }
            $model->createCourse([
                'course_id' => $row['course_id'],
                'course_name' => $row['course_name'],
                'course_nvq_level' => $row['nvq_level'],
                'course_ojt_duration' => $row['ojt'],
                'course_institute_training' => $row['institute'],
                'course_status' => CourseModel::STATUS_ACTIVE,
                'admission_path' => CourseModel::ADMISSION_PATH_ENTRANCE_AND_INTERVIEW,
                'department_id' => self::DEPARTMENT_ID,
            ]);
        }
        foreach (['5REN', '6REN'] as $unusedId) {
            $unused = $model->find($unusedId);
            if (is_array($unused) && !empty($unused['course_id']) && ($unused['course_status'] ?? '') === CourseModel::STATUS_ACTIVE) {
                $model->updateCourse($unusedId, ['course_status' => CourseModel::STATUS_DEACTIVATED]);
            }
        }
    }
}
