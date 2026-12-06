<style>
    .groups-list .group-actions-cell { min-width: 34rem; }
    .groups-list .group-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: nowrap;
    }
    .groups-list .group-status-btns,
    .groups-list .group-icon-btns {
        display: inline-flex;
        align-items: stretch;
    }
    .groups-list .group-status-btns form { margin: 0; display: flex; }
    .groups-list .group-status-btns .btn {
        border-radius: 0;
        min-width: 6.6rem;
        white-space: nowrap;
        font-weight: 600;
    }
    .groups-list .group-status-btns form:first-child .btn { border-top-left-radius: 0.375rem; border-bottom-left-radius: 0.375rem; }
    .groups-list .group-status-btns form:last-child .btn { border-top-right-radius: 0.375rem; border-bottom-right-radius: 0.375rem; }
    .groups-list .group-status-btns form + form .btn { margin-left: -1px; }
    .groups-list .group-icon-btns .btn {
        width: 2.05rem;
        height: 2.05rem;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0;
    }
    .groups-list .group-icon-btns .btn:first-child { border-top-left-radius: 0.375rem; border-bottom-left-radius: 0.375rem; }
    .groups-list .group-icon-btns .btn:last-child { border-top-right-radius: 0.375rem; border-bottom-right-radius: 0.375rem; }
    .groups-list .group-icon-btns .btn + .btn { margin-left: -1px; }
    @media (max-width: 991.98px) {
        .groups-list .group-actions-cell { min-width: 0; }
        .groups-list .group-actions { flex-wrap: wrap; justify-content: flex-start; }
    }
</style>
<div class="container-fluid px-4 py-3 groups-list">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="mb-0 fw-bold"><i class="fas fa-users me-2"></i>Student Groups</h5>
                <a href="<?php echo APP_URL; ?>/groups/create" class="btn btn-light btn-sm mt-2 mt-md-0">
                    <i class="fas fa-plus me-1"></i>Create New Group
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (isset($message)): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?php echo htmlspecialchars($message); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php
            $filters = $filters ?? [];
            $selectedDepartment = (string) ($filters['department_id'] ?? '');
            $selectedCourse = (string) ($filters['course_id'] ?? '');
            $selectedYear = (string) ($filters['academic_year'] ?? '');
            $selectedStatus = (string) ($filters['status'] ?? '');
            $search = (string) ($filters['q'] ?? '');
            $lockDepartment = !empty($lockDepartment);
            $filtersOn = $selectedCourse !== '' || $selectedYear !== '' || $selectedStatus !== '' || $search !== '' || (!$lockDepartment && $selectedDepartment !== '');
            ?>
            <form method="get" action="<?php echo APP_URL; ?>/groups" class="row g-3 align-items-end mb-4" id="groupFilterForm">
                <?php if (!$lockDepartment): ?>
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="department_id" class="form-label fw-semibold mb-1">Department</label>
                    <select class="form-select" id="department_id" name="department_id">
                        <option value="">All departments</option>
                        <?php foreach (($departments ?? []) as $dept): ?>
                            <?php $did = (string) ($dept['department_id'] ?? ''); ?>
                            <option value="<?php echo htmlspecialchars($did); ?>" <?php echo $selectedDepartment === $did ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['department_name'] ?? $did); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="course_id" class="form-label fw-semibold mb-1">Course</label>
                    <select class="form-select" id="course_id" name="course_id">
                        <option value="">All courses</option>
                        <?php foreach (($courses ?? []) as $course): ?>
                            <?php $cid = (string) ($course['course_id'] ?? ''); ?>
                            <option value="<?php echo htmlspecialchars($cid); ?>" <?php echo $selectedCourse === $cid ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(trim((string) ($course['course_name'] ?? $cid)) . ' (' . $cid . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="academic_year" class="form-label fw-semibold mb-1">Academic year</label>
                    <select class="form-select" id="academic_year" name="academic_year">
                        <option value="">All years</option>
                        <?php foreach (($academicYears ?? []) as $year): ?>
                            <option value="<?php echo htmlspecialchars((string) $year); ?>" <?php echo $selectedYear === (string) $year ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars((string) $year); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="status" class="form-label fw-semibold mb-1">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All</option>
                        <option value="active" <?php echo $selectedStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $selectedStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-xl-2">
                    <label for="q" class="form-label fw-semibold mb-1">Group name</label>
                    <input type="search" class="form-control" id="q" name="q" maxlength="80"
                           value="<?php echo htmlspecialchars($search); ?>" placeholder="Search">
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                    <?php if ($filtersOn): ?>
                    <a href="<?php echo APP_URL; ?>/groups" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                    <span class="text-muted small align-self-center"><?php echo count($groups ?? []); ?> groups</span>
                </div>
            </form>
            
            <?php if (!empty($groups)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="fw-bold">Group Name</th>
                                <th class="fw-bold">Course</th>
                                <th class="fw-bold">Version</th>
                                <th class="fw-bold">Department</th>
                                <th class="fw-bold">Academic Year</th>
                                <th class="fw-bold text-center">Students</th>
                                <th class="fw-bold">Status</th>
                                <th class="fw-bold">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($groups as $group): ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold"><?php echo htmlspecialchars($group['name']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($group['course_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(GroupModel::versionLabel($group['course_version'] ?? 0)); ?></td>
                                    <td><?php echo htmlspecialchars($group['department_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($group['academic_year'] ?? 'N/A'); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-info rounded-pill px-3">
                                            <?php echo htmlspecialchars($group['student_count'] ?? 0); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $memberCount = (int) ($group['student_count'] ?? 0);
                                        $followingCount = (int) ($group['following_count'] ?? 0);
                                        $internshipCount = (int) ($group['internship_count'] ?? 0);
                                        $completedCount = (int) ($group['completed_count'] ?? 0);
                                        ?>
                                        <?php if ($memberCount > 0 && $completedCount === $memberCount): ?>
                                            <span class="badge bg-primary rounded-pill px-3">Completed</span>
                                        <?php elseif ($memberCount > 0 && $internshipCount === $memberCount): ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3">Internship</span>
                                        <?php elseif ($memberCount > 0 && $followingCount === $memberCount): ?>
                                            <span class="badge bg-success rounded-pill px-3">Following</span>
                                        <?php elseif ($internshipCount > 0 || $completedCount > 0): ?>
                                            <span class="badge bg-secondary rounded-pill px-3"><?php echo $followingCount; ?> / <?php echo $internshipCount; ?> / <?php echo $completedCount; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-<?php echo ($group['status'] === 'active') ? 'success' : 'secondary'; ?> rounded-pill px-3">
                                                <?php echo htmlspecialchars(ucfirst($group['status'] ?? 'active')); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="group-actions-cell">
                                        <div class="group-actions">
                                            <?php if ($memberCount > 0): ?>
                                                <div class="group-status-btns">
                                                <?php
                                                $statusButtons = [
                                                    'Following' => ['btn-outline-success', $followingCount === $memberCount],
                                                    'Internship' => ['btn-outline-warning', $internshipCount === $memberCount],
                                                    'Completed' => ['btn-outline-primary', $completedCount === $memberCount],
                                                ];
                                                foreach ($statusButtons as $enrollStatus => $buttonMeta):
                                                    $already = $buttonMeta[1];
                                                ?>
                                            <form method="post" action="<?php echo APP_URL; ?>/groups/enrollment-status" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Set every student in ' . $group['name'] . ' to ' . $enrollStatus . '?'), ENT_QUOTES, 'UTF-8'); ?>);">
                                                <input type="hidden" name="id" value="<?php echo (int) $group['id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($enrollStatus); ?>">
                                                <input type="hidden" name="filter_department_id" value="<?php echo htmlspecialchars($selectedDepartment); ?>">
                                                <input type="hidden" name="filter_course_id" value="<?php echo htmlspecialchars($selectedCourse); ?>">
                                                <input type="hidden" name="filter_academic_year" value="<?php echo htmlspecialchars($selectedYear); ?>">
                                                <input type="hidden" name="filter_group_status" value="<?php echo htmlspecialchars($selectedStatus); ?>">
                                                <input type="hidden" name="filter_q" value="<?php echo htmlspecialchars($search); ?>">
                                                <button type="submit" class="btn <?php echo $already ? 'btn-secondary' : $buttonMeta[0]; ?> btn-sm" <?php echo $already ? 'disabled' : ''; ?> title="Set enrolment to <?php echo htmlspecialchars($enrollStatus); ?>">
                                                    <?php echo htmlspecialchars($enrollStatus); ?>
                                                </button>
                                            </form>
                                                <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="group-icon-btns">
                                            <a href="<?php echo APP_URL; ?>/groups/show?id=<?php echo urlencode($group['id']); ?>"
                                               class="btn btn-outline-primary btn-sm"
                                               title="View Group">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/groups/timetable?id=<?php echo urlencode($group['id']); ?>"
                                               class="btn btn-outline-primary btn-sm"
                                               title="Timetable">
                                                <i class="fas fa-calendar-alt"></i>
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/groups/edit?id=<?php echo urlencode($group['id']); ?>"
                                               class="btn btn-outline-primary btn-sm"
                                               title="Edit Group">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/groups/delete?id=<?php echo urlencode($group['id']); ?>"
                                               class="btn btn-outline-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete this group? This will also remove all students from the group.');"
                                               title="Delete Group">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <?php if (!empty($filtersOn)): ?>
                        <p class="text-muted mb-3">No groups match these filters.</p>
                        <a href="<?php echo APP_URL; ?>/groups" class="btn btn-outline-secondary">Reset filters</a>
                    <?php else: ?>
                        <p class="text-muted mb-3">No groups found.</p>
                        <a href="<?php echo APP_URL; ?>/groups/create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Create one now
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var departmentSelect = document.getElementById('department_id');
    var courseSelect = document.getElementById('course_id');
    if (!departmentSelect || !courseSelect) return;
    var currentCourse = courseSelect.value;
    departmentSelect.addEventListener('change', function () {
        var departmentId = departmentSelect.value;
        courseSelect.innerHTML = '<option value="">All courses</option>';
        if (!departmentId) return;
        fetch('<?php echo APP_URL; ?>/groups/get-courses-by-department?department_id=' + encodeURIComponent(departmentId), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data || !data.success || !Array.isArray(data.courses)) return;
                data.courses.forEach(function (course) {
                    var option = document.createElement('option');
                    option.value = course.course_id;
                    option.textContent = course.course_name + ' (' + course.course_id + ')';
                    if (course.course_id === currentCourse) option.selected = true;
                    courseSelect.appendChild(option);
                });
            })
            .catch(function () {});
    });
});
</script>

