<style>
/* Modern CV Portfolio Design Styles */
.cv-portfolio-wrapper {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 1.25rem 0 2rem;
    max-width: 100%;
    overflow-x: hidden;
}

.cv-page {
    width: 100%;
    max-width: 1120px;
    margin-left: auto;
    margin-right: auto;
    padding-left: 1rem;
    padding-right: 1rem;
}

.cv-page-bar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-bottom: 1.25rem;
}

.student-main-content > .container-fluid {
    max-width: none;
    padding-left: 0;
    padding-right: 0;
}

.cv-header {
    background: linear-gradient(135deg, var(--primary-navy) 0%, var(--secondary-navy) 100%);
    color: white;
    padding: 2.5rem 0;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.cv-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 50%;
}

.cv-profile-section {
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    position: relative;
    margin-bottom: 2rem;
}

.cv-profile-header {
    background: linear-gradient(135deg, var(--primary-navy) 0%, var(--secondary-navy) 100%);
    padding: 3rem 2rem 2rem;
    text-align: center;
    position: relative;
}

.cv-avatar {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 5px solid white;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 4rem;
    color: white;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
    position: relative;
    z-index: 1;
}

.cv-profile-header h1 {
    color: white;
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    letter-spacing: 0.5px;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.cv-profile-header .cv-id {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1rem;
    font-weight: 400;
    letter-spacing: 1px;
    overflow-wrap: anywhere;
}

.cv-status-badge {
    display: inline-block;
    padding: 0.5rem 1.5rem;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    margin-top: 1rem;
    font-size: 0.875rem;
    font-weight: 600;
}

.cv-body {
    padding: 2rem;
}

.cv-section {
    margin-bottom: 2.5rem;
}

.cv-section-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-navy);
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 3px solid var(--primary-navy-light);
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    overflow-wrap: anywhere;
}

.cv-section-title i {
    font-size: 1.5rem;
    color: var(--primary-navy-light);
    flex-shrink: 0;
}

.cv-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
    gap: 1rem;
}

.cv-info-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 12px;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.cv-info-item:hover {
    background: #e9ecef;
    border-left-color: var(--primary-navy-light);
}

.cv-info-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--primary-navy-light) 0%, var(--primary-navy) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.125rem;
    flex-shrink: 0;
}

.cv-info-content {
    flex: 1;
    min-width: 0;
}

.cv-info-label {
    font-size: 0.75rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.cv-info-value {
    font-size: 0.9375rem;
    color: #212529;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.cv-info-value a {
    color: var(--primary-navy);
    text-decoration: none;
    transition: color 0.3s ease;
}

.cv-info-value a:hover {
    color: var(--primary-navy-light);
    text-decoration: underline;
}

.cv-card {
    background: white;
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    height: 100%;
    border: 1px solid #e9ecef;
}

.cv-card:hover {
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
}

.cv-timeline {
    position: relative;
    padding-left: 2rem;
}

.cv-timeline::before {
    content: '';
    position: absolute;
    left: 0.5rem;
    top: 0;
    bottom: 0;
    width: 2px;
    background: linear-gradient(to bottom, var(--primary-navy-light), var(--primary-navy));
}

.cv-timeline-item {
    position: relative;
    padding-bottom: 2rem;
}

.cv-timeline-item::before {
    content: '';
    position: absolute;
    left: -1.75rem;
    top: 0.25rem;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--primary-navy);
    border: 3px solid white;
    box-shadow: 0 0 0 3px var(--primary-navy-light);
}

.cv-timeline-content {
    background: #f8f9fa;
    padding: 1.25rem;
    border-radius: 12px;
    border-left: 4px solid var(--primary-navy-light);
}

.cv-timeline-title {
    font-weight: 700;
    color: var(--primary-navy);
    margin-bottom: 0.5rem;
    font-size: 1.125rem;
    overflow-wrap: anywhere;
}

.cv-timeline-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    font-size: 0.875rem;
    color: #6c757d;
    margin-bottom: 0.75rem;
}

.cv-timeline-description {
    font-size: 0.9375rem;
    color: #495057;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.cv-doc-list {
    margin-bottom: 0;
    padding-left: 1.15rem;
}

.cv-doc-list li {
    margin-bottom: 0.45rem;
    overflow-wrap: anywhere;
}

.cv-badge {
    display: inline-block;
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.8125rem;
    font-weight: 600;
    max-width: 100%;
    overflow-wrap: anywhere;
    white-space: normal;
}

.cv-badge-primary {
    background: rgba(0, 31, 63, 0.1);
    color: var(--primary-navy);
}

.cv-badge-success {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.cv-badge-warning {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.cv-badge-info {
    background: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.cv-badge-secondary {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
}

.cv-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.cv-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.cv-btn-primary {
    background: linear-gradient(135deg, var(--primary-navy) 0%, var(--secondary-navy) 100%);
    color: white;
}

.cv-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 31, 63, 0.3);
    color: white;
}

.cv-btn-warning {
    background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
    color: #212529;
}

.cv-btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255, 193, 7, 0.3);
    color: #212529;
}

.cv-btn-outline {
    background: white;
    color: var(--primary-navy);
    border: 2px solid var(--primary-navy);
}

.cv-btn-outline:hover {
    background: var(--primary-navy);
    color: white;
    transform: translateY(-2px);
}

.cv-empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6c757d;
}

.cv-empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.cv-qual-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-bottom: 0.5rem;
}

.cv-qual-subjects {
    width: 100%;
    font-size: 0.8125rem;
    margin-top: 0.75rem;
}

.cv-qual-subjects th,
.cv-qual-subjects td {
    padding: 0.35rem 0.5rem;
    border-color: #e9ecef;
}

@media (hover: hover) and (pointer: fine) {
    .cv-info-item:hover {
        background: #e9ecef;
        border-left-color: var(--primary-navy-light);
        transform: translateX(5px);
    }

    .cv-card:hover {
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        transform: translateY(-5px);
    }
}

@media (max-width: 991.98px) {
    .cv-info-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .cv-portfolio-wrapper {
        padding: 0.5rem 0 1.25rem;
    }

    .cv-page {
        padding-left: 0.65rem;
        padding-right: 0.65rem;
    }

    .cv-page-bar {
        justify-content: stretch;
        margin-bottom: 0.85rem;
    }

    .cv-page-bar .cv-actions {
        width: 100%;
        flex-direction: column;
        gap: 0.6rem;
    }

    .cv-profile-section {
        border-radius: 14px;
        margin-bottom: 1rem;
    }

    .cv-profile-header {
        padding: 1.5rem 1rem 1.25rem;
    }

    .cv-avatar {
        width: 104px;
        height: 104px;
        font-size: 2.6rem;
        margin-bottom: 1rem;
    }

    .cv-profile-header h1 {
        font-size: 1.35rem;
    }

    .cv-profile-header .cv-id {
        font-size: 0.9rem;
        letter-spacing: 0.4px;
    }

    .cv-body,
    .cv-card {
        padding: 1rem;
    }

    .cv-card {
        border-radius: 14px;
    }

    .cv-section {
        margin-bottom: 1.5rem;
    }

    .cv-section-title {
        font-size: 1.05rem;
        margin-bottom: 0.9rem;
        gap: 0.5rem;
    }

    .cv-section-title i {
        font-size: 1.15rem;
    }

    .cv-info-item {
        padding: 0.75rem;
        gap: 0.75rem;
    }

    .cv-info-icon {
        width: 36px;
        height: 36px;
        font-size: 1rem;
    }

    .cv-timeline {
        padding-left: 1.15rem;
    }

    .cv-timeline-item::before {
        left: -1.35rem;
    }

    .cv-timeline-content {
        padding: 0.9rem;
    }

    .cv-empty-state {
        padding: 1.5rem 0.75rem;
    }

    .cv-btn {
        width: 100%;
        justify-content: center;
        padding: 0.7rem 1rem;
    }

    .cv-qual-subjects,
    .cv-card .table {
        font-size: 0.8125rem;
    }
}

@media (max-width: 400px) {
    .cv-avatar {
        width: 88px;
        height: 88px;
        border-width: 4px;
    }

    .cv-profile-header h1 {
        font-size: 1.2rem;
    }

    .cv-status-badge {
        padding: 0.4rem 0.9rem;
    }
}
</style>

<div class="cv-portfolio-wrapper">
    <div class="container-fluid cv-page">
        <!-- Header Actions -->
        <?php if (!isset($page) || $page !== 'student-profile'): ?>
        <div class="cv-page-bar">
            <div class="cv-actions">
                <?php if (isset($canEdit) && $canEdit): ?>
                <a href="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-primary">
                    <i class="fas fa-edit"></i>Edit Profile
                </a>
                <?php endif; ?>
                <?php if (!empty($_SESSION['user_id']) && ($_SESSION['user_table'] ?? '') !== 'student' && class_exists('AccessControl') && AccessControl::can((int) $_SESSION['user_id'], 'lifecycle', 'view')): ?>
                <a href="<?php echo APP_URL; ?>/lifecycle/profile?id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-outline">
                    <i class="fas fa-route"></i>Lifecycle record
                </a>
                <?php endif; ?>
                <a href="<?php echo APP_URL; ?>/student/documents-pdf?id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-outline" target="_blank" rel="noopener">
                    <i class="fas fa-file-pdf"></i>View Student Documents PDF
                </a>
                <a href="<?php echo APP_URL; ?>/students" class="cv-btn cv-btn-outline">
                    <i class="fas fa-arrow-left"></i>Back
                </a>
            </div>
        </div>
        <?php else: ?>
        <!-- Student Profile Actions -->
        <div class="cv-page-bar">
            <div class="cv-actions">
                <a href="<?php echo APP_URL; ?>/student/profile/edit" class="cv-btn cv-btn-primary">
                    <i class="fas fa-edit"></i>Edit My Profile
                </a>
                <a href="<?php echo APP_URL; ?>/student/dashboard" class="cv-btn cv-btn-outline">
                    <i class="fas fa-arrow-left"></i>Back to Dashboard
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Profile Section -->
        <div class="cv-profile-section">
            <div class="cv-profile-header">
                <?php
                require_once BASE_PATH . '/models/StudentModel.php';
                $studentModelHelper = new StudentModel();
                $profileImageUrl = $studentModelHelper->getProfileImagePath($student);
                ?>
                <div class="cv-avatar">
                    <?php if ($profileImageUrl): ?>
                        <img src="<?php echo htmlspecialchars($profileImageUrl); ?>" 
                             alt="<?php echo htmlspecialchars($student['student_fullname']); ?>" 
                             style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <h1><?php echo htmlspecialchars($student['student_fullname']); ?></h1>
                <div class="cv-id"><?php echo htmlspecialchars($student['student_id']); ?></div>
                <div class="cv-status-badge">
                    <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                    <?php echo htmlspecialchars($student['student_status'] ?? 'Active'); ?>
                </div>
            </div>
            
            <div class="cv-body">
                <div class="row g-4">
                    <!-- Personal Information -->
                    <div class="col-lg-6">
                        <div class="cv-section">
                            <h3 class="cv-section-title">
                                <i class="fas fa-user"></i>
                                Personal Information
                            </h3>
                            <div class="cv-info-grid">
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-id-card"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">NIC Number</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_nic'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-venus-mars"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Gender</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_gender'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-birthday-cake"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Date of Birth</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_dob'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <?php if (!isset($page) || $page !== 'student-profile'): ?>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-heartbeat"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Blood Group</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_blood'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-globe"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Nationality</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_nationality'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-pray"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Religion</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_religion'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="col-lg-6">
                        <div class="cv-section">
                            <h3 class="cv-section-title">
                                <i class="fas fa-address-book"></i>
                                Contact Information
                            </h3>
                            <div class="cv-info-grid">
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-envelope"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Email</div>
                                        <div class="cv-info-value">
                                            <a href="mailto:<?php echo htmlspecialchars($student['student_email']); ?>">
                                                <?php echo htmlspecialchars($student['student_email']); ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-phone"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Phone</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_phone'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fab fa-whatsapp"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">WhatsApp</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_whatsapp'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Address</div>
                                        <div class="cv-info-value">
                                            <?php 
                                            $address = [];
                                            if (!empty($student['student_address'])) $address[] = $student['student_address'];
                                            if (!empty($student['student_district'])) $address[] = $student['student_district'];
                                            if (!empty($student['student_provice'])) $address[] = $student['student_provice'];
                                            echo htmlspecialchars(implode(', ', $address) ?: 'N/A');
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 class="cv-section-title mt-4" style="font-size: 1rem;">
                                <i class="fas fa-exclamation-triangle"></i>
                                Emergency Contact
                            </h4>
                            <div class="cv-info-grid">
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-user-shield"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Name</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_em_name'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-link"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Relation</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_em_relation'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-phone-alt"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Emergency Phone</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($student['student_em_phone'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Education qualifications -->
        <?php
        $qualifications = is_array($qualifications ?? null) ? $qualifications : [];
        ?>
        <div class="cv-card mb-4">
            <h3 class="cv-section-title">
                <i class="fas fa-certificate"></i>
                Education qualifications
            </h3>
            <?php if ($qualifications === []): ?>
                <p class="text-muted mb-0">No O/L, A/L or NVQ results were found on the linked admission application yet.</p>
            <?php else: ?>
                <div class="cv-timeline">
                    <?php foreach ($qualifications as $qual): ?>
                        <?php
                        $subjects = is_array($qual['subjects_list'] ?? null) ? $qual['subjects_list'] : [];
                        ?>
                        <div class="cv-timeline-item">
                            <div class="cv-timeline-content">
                                <div class="cv-timeline-title"><?php echo htmlspecialchars((string) ($qual['title'] ?? $qual['type_label'] ?? '')); ?></div>
                                <div class="cv-qual-meta cv-timeline-meta">
                                    <span class="cv-badge cv-badge-primary"><?php echo htmlspecialchars((string) ($qual['type_label'] ?? '')); ?></span>
                                    <?php if (!empty($qual['year_completed'])): ?>
                                        <span class="cv-badge cv-badge-info"><?php echo htmlspecialchars((string) $qual['year_completed']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($qual['stream'])): ?>
                                        <span class="cv-badge cv-badge-secondary"><?php echo htmlspecialchars((string) $qual['stream']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="cv-timeline-description">
                                    <?php if (!empty($qual['institute'])): ?>
                                        <p class="mb-1"><strong>Institute:</strong> <?php echo htmlspecialchars((string) $qual['institute']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($qual['index_number'])): ?>
                                        <p class="mb-1"><strong>Index number:</strong> <?php echo htmlspecialchars((string) $qual['index_number']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($qual['result'])): ?>
                                        <p class="mb-1"><strong>Result:</strong> <?php echo htmlspecialchars((string) $qual['result']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($qual['notes'])): ?>
                                        <p class="mb-1"><strong>Notes:</strong> <?php echo htmlspecialchars((string) $qual['notes']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($subjects !== []): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm cv-qual-subjects mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Subject</th>
                                                        <th>Result</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <?php foreach ($subjects as $subject): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars((string) ($subject['name'] ?? '')); ?></td>
                                                        <td><?php echo htmlspecialchars((string) ($subject['result'] ?? '')); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- SLGTI Enrollment Section -->
        <?php if (!empty($currentEnrollment) || !empty($enrollments)): ?>
        <div class="cv-card mb-4">
            <h3 class="cv-section-title">
                <i class="fas fa-graduation-cap"></i>
                SLGTI enrollment
            </h3>
            
            <?php if (!empty($currentEnrollment)): ?>
            <div class="cv-timeline">
                <div class="cv-timeline-item">
                    <div class="cv-timeline-content">
                        <div class="cv-timeline-title"><?php echo htmlspecialchars($currentEnrollment['course_name'] ?? 'N/A'); ?></div>
                        <div class="cv-timeline-meta">
                            <span class="cv-badge cv-badge-primary"><?php echo htmlspecialchars($currentEnrollment['department_name'] ?? 'N/A'); ?></span>
                            <span class="cv-badge cv-badge-info"><?php echo htmlspecialchars($currentEnrollment['academic_year'] ?? 'N/A'); ?></span>
                            <span class="cv-badge cv-badge-<?php echo $currentEnrollment['student_enroll_status'] === 'Following' ? 'success' : 'warning'; ?>">
                                <?php echo htmlspecialchars($currentEnrollment['student_enroll_status'] ?? 'N/A'); ?>
                            </span>
                        </div>
                        <div class="cv-timeline-description">
                            <p><strong>Mode:</strong> <?php echo htmlspecialchars($currentEnrollment['course_mode'] ?? 'Full Time'); ?></p>
                            <p><strong>Enrollment Date:</strong> <?php echo htmlspecialchars($currentEnrollment['student_enroll_date'] ?? 'N/A'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (count($enrollments) > 1): ?>
            <div class="mt-4">
                <h4 style="font-size: 1rem; font-weight: 600; color: var(--primary-navy); margin-bottom: 1rem;">
                    <i class="fas fa-history me-2"></i>Enrollment History
                </h4>
                <div class="cv-timeline">
                    <?php foreach (array_slice($enrollments, 1, 5) as $enroll): ?>
                    <div class="cv-timeline-item">
                        <div class="cv-timeline-content">
                            <div class="cv-timeline-title"><?php echo htmlspecialchars($enroll['course_name'] ?? 'N/A'); ?></div>
                            <div class="cv-timeline-meta">
                                <span class="cv-badge cv-badge-primary"><?php echo htmlspecialchars($enroll['academic_year'] ?? 'N/A'); ?></span>
                                <span class="cv-badge cv-badge-secondary"><?php echo htmlspecialchars($enroll['student_enroll_status'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php
        $admissionDocuments = is_array($admissionDocuments ?? null) ? $admissionDocuments : [];
        $isOwnProfile = isset($page) && $page === 'student-profile';
        $docStudentId = (string) ($student['student_id'] ?? '');
        ?>
        <div class="cv-card mb-4">
            <h3 class="cv-section-title">
                <i class="fas fa-folder-open"></i>
                Admission documents
            </h3>
            <?php if ($admissionDocuments === []): ?>
                <p class="text-muted mb-2">No admission documents are linked to this student yet.</p>
            <?php else: ?>
                <ul class="cv-doc-list">
                    <?php foreach ($admissionDocuments as $doc): ?>
                        <li>
                            <?php echo htmlspecialchars((string) ($doc['label'] ?? '')); ?>
                            <?php if (!empty($doc['available'])): ?>
                                <?php
                                $fileUrl = $isOwnProfile
                                    ? APP_URL . '/student/document?col=' . urlencode((string) $doc['column'])
                                    : APP_URL . '/students/document?id=' . urlencode($docStudentId) . '&col=' . urlencode((string) $doc['column']);
                                ?>
                                — <a href="<?php echo htmlspecialchars($fileUrl); ?>" target="_blank" rel="noopener">Open original</a>
                            <?php else: ?>
                                <span class="text-muted">— not uploaded</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if (!$isOwnProfile): ?>
            <a href="<?php echo htmlspecialchars(APP_URL . '/student/documents-pdf?id=' . urlencode($docStudentId)); ?>" class="cv-btn cv-btn-outline" target="_blank" rel="noopener">
                <i class="fas fa-file-pdf"></i> View Student Documents PDF
            </a>
            <?php endif; ?>
        </div>

        <!-- Additional Information Row -->
        <div class="row g-4">
            <!-- Hostel Information - Visible to FIN, ACC, HOD, IN1, IN2, IN3, SAO, ADM, DIR, REG -->
            <div class="col-lg-6">
                <div class="cv-card">
                    <h3 class="cv-section-title">
                        <i class="fas fa-bed"></i>
                        Hostel Allocation Information
                    </h3>
                    <?php if ($hasHostel && !empty($hostelAllocation)): ?>
                        <!-- Current Hostel Allocation -->
                        <div class="mb-3">
                            <h4 style="font-size: 0.9rem; font-weight: 600; color: var(--primary-navy); margin-bottom: 1rem;">
                                <i class="fas fa-check-circle text-success me-2"></i>Current Allocation
                            </h4>
                            <div class="cv-info-grid">
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-building"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Hostel</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($hostelAllocation['hostel_name'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-layer-group"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Block</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($hostelAllocation['block_name'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-door-open"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Room Number</div>
                                        <div class="cv-info-value">
                                            <span class="cv-badge cv-badge-info">
                                                <?php echo htmlspecialchars($hostelAllocation['room_no'] ?? 'N/A'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-bed"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Bed</div>
                                        <div class="cv-info-value">
                                            <span class="cv-badge cv-badge-info">
                                                <?php echo htmlspecialchars(trim((string) ($hostelAllocation['bed_code'] ?? '')) !== '' ? $hostelAllocation['bed_code'] : 'N/A'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-calendar-check"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Allocated Date</div>
                                        <div class="cv-info-value"><?php echo htmlspecialchars($hostelAllocation['allocated_at'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                                <div class="cv-info-item">
                                    <div class="cv-info-icon"><i class="fas fa-check-circle"></i></div>
                                    <div class="cv-info-content">
                                        <div class="cv-info-label">Status</div>
                                        <div class="cv-info-value">
                                            <span class="cv-badge cv-badge-success">
                                                <?php echo ucfirst($hostelAllocation['status'] ?? 'Active'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hostel Allocation History -->
                        <?php if (!empty($hostelHistory) && count($hostelHistory) > 1): ?>
                        <div class="mt-4 pt-3 border-top">
                            <h4 style="font-size: 0.9rem; font-weight: 600; color: var(--primary-navy); margin-bottom: 1rem;">
                                <i class="fas fa-history me-2"></i>Allocation History
                            </h4>
                            <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                <table class="table table-sm table-hover">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Hostel</th>
                                            <th>Room</th>
                                            <th>Bed</th>
                                            <th>Allocated</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($hostelHistory, 0, 5) as $history): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($history['hostel_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($history['room_no'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars(trim((string) ($history['bed_code'] ?? '')) !== '' ? $history['bed_code'] : '—'); ?></td>
                                            <td><?php echo htmlspecialchars($history['allocated_at'] ?? 'N/A'); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo ($history['status'] ?? '') === 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($history['status'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="cv-empty-state">
                            <i class="fas fa-bed"></i>
                            <p>Student is not allocated to any hostel.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bank & Eligibility Information -->
            <div class="col-lg-6">
                <div class="cv-card">
                    <h3 class="cv-section-title">
                        <i class="fas fa-university"></i>
                        Financial & Eligibility
                    </h3>
                    <div class="cv-info-grid">
                        <div class="cv-info-item">
                            <div class="cv-info-icon"><i class="fas fa-landmark"></i></div>
                            <div class="cv-info-content">
                                <div class="cv-info-label">Bank Name</div>
                                <div class="cv-info-value"><?php echo htmlspecialchars($student['bank_name'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        <div class="cv-info-item">
                            <div class="cv-info-icon"><i class="fas fa-credit-card"></i></div>
                            <div class="cv-info-content">
                                <div class="cv-info-label">Account Number</div>
                                <div class="cv-info-value"><?php echo htmlspecialchars($student['bank_account_no'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        <div class="cv-info-item">
                            <div class="cv-info-icon"><i class="fas fa-code-branch"></i></div>
                            <div class="cv-info-content">
                                <div class="cv-info-label">Branch</div>
                                <div class="cv-info-value"><?php echo htmlspecialchars($student['bank_branch'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        <div class="cv-info-item">
                            <div class="cv-info-icon"><i class="fas fa-money-check-alt"></i></div>
                            <div class="cv-info-content">
                                <div class="cv-info-label">Allowance Eligible</div>
                                <div class="cv-info-value">
                                    <span class="cv-badge cv-badge-<?php echo ($student['allowance_eligible'] ?? 0) ? 'success' : 'secondary'; ?>">
                                        <?php echo ($student['allowance_eligible'] ?? 0) ? 'Yes' : 'No'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="cv-info-item">
                            <div class="cv-info-icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="cv-info-content">
                                <div class="cv-info-label">Financial eligibility date</div>
                                <div class="cv-info-value">
                                    <?php
                                    $finEligDate = $student['allowance_eligible_date'] ?? null;
                                    echo !empty($finEligDate)
                                        ? htmlspecialchars(date('M d, Y', strtotime((string) $finEligDate)))
                                        : 'Not set';
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Information Section -->
        <?php if (isset($payments) && !empty($payments)): ?>
        <div class="cv-card mt-4">
            <h3 class="cv-section-title">
                <i class="fas fa-money-bill-wave"></i>
                Payment Information
            </h3>
            
            <!-- Payment Statistics -->
            <?php if (isset($paymentStats)): ?>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="cv-info-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-left: none;">
                        <div class="cv-info-icon" style="background: rgba(255, 255, 255, 0.2);">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="cv-info-content">
                            <div class="cv-info-label" style="color: rgba(255, 255, 255, 0.8);">Total Payments</div>
                            <div class="cv-info-value" style="color: white; font-size: 1.25rem; font-weight: 700;">
                                <?php echo number_format($paymentStats['total'] ?? 0); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cv-info-item" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border-left: none;">
                        <div class="cv-info-icon" style="background: rgba(255, 255, 255, 0.2);">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="cv-info-content">
                            <div class="cv-info-label" style="color: rgba(255, 255, 255, 0.8);">Approved Amount</div>
                            <div class="cv-info-value" style="color: white; font-size: 1.25rem; font-weight: 700;">
                                Rs. <?php echo number_format($paymentStats['approvedAmount'] ?? 0, 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cv-info-item" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: #212529; border-left: none;">
                        <div class="cv-info-icon" style="background: rgba(0, 0, 0, 0.1);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="cv-info-content">
                            <div class="cv-info-label" style="color: rgba(0, 0, 0, 0.7);">Pending Amount</div>
                            <div class="cv-info-value" style="color: #212529; font-size: 1.25rem; font-weight: 700;">
                                Rs. <?php echo number_format($paymentStats['pendingAmount'] ?? 0, 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cv-info-item" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border-left: none;">
                        <div class="cv-info-icon" style="background: rgba(255, 255, 255, 0.2);">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="cv-info-content">
                            <div class="cv-info-label" style="color: rgba(255, 255, 255, 0.8);">Total Amount</div>
                            <div class="cv-info-value" style="color: white; font-size: 1.25rem; font-weight: 700;">
                                Rs. <?php echo number_format($paymentStats['totalAmount'] ?? 0, 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Payment History Table -->
            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table class="table table-hover align-middle">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th style="font-weight: 600;">Payment ID</th>
                            <th style="font-weight: 600;">Date</th>
                            <th style="font-weight: 600;">Amount</th>
                            <th style="font-weight: 600;">Type</th>
                            <th style="font-weight: 600;">Reason</th>
                            <th style="font-weight: 600;">Method</th>
                            <th style="font-weight: 600;">Status</th>
                            <th style="font-weight: 600;">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td>
                                <span class="fw-semibold text-primary">#<?php echo htmlspecialchars($payment['pays_id'] ?? 'N/A'); ?></span>
                            </td>
                            <td>
                                <?php echo !empty($payment['pays_date']) ? date('M d, Y', strtotime($payment['pays_date'])) : 'N/A'; ?>
                            </td>
                            <td>
                                <span class="fw-bold text-success">Rs. <?php echo number_format($payment['pays_amount'] ?? 0, 2); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($payment['payment_type'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_reason'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_method'] ?? 'N/A'); ?></td>
                            <td>
                                <?php
                                $statusClass = 'bg-warning text-dark';
                                $statusText = 'Pending';
                                if (!empty($payment['approved']) && $payment['approved'] == 1) {
                                    $statusClass = 'bg-success';
                                    $statusText = 'Approved';
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted" style="max-width: 200px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($payment['pays_note'] ?? ''); ?>">
                                    <?php echo htmlspecialchars($payment['pays_note'] ?? '-'); ?>
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif (isset($payments) && empty($payments)): ?>
        <div class="cv-card mt-4">
            <h3 class="cv-section-title">
                <i class="fas fa-money-bill-wave"></i>
                Payment Information
            </h3>
            <div class="cv-empty-state">
                <i class="fas fa-money-bill-wave"></i>
                <p>No payment records found for this student.</p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!isset($page) || $page !== 'student-profile'): ?>
        <!-- Actions Section -->
        <div class="cv-card mt-4">
            <h3 class="cv-section-title">
                <i class="fas fa-cogs"></i>
                Quick Actions
            </h3>
            <div class="cv-actions">
                <?php if (!empty($isADM)): ?>
                <a href="<?php echo APP_URL; ?>/students/id-card?student_id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-outline">
                    <i class="fas fa-id-card"></i>Student ID Card
                </a>
                <?php endif; ?>
                <?php if (isset($canEdit) && $canEdit): ?>
                <a href="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-primary">
                    <i class="fas fa-edit"></i>Edit Profile
                </a>
                <a href="<?php echo APP_URL; ?>/students/reset-password?id=<?php echo urlencode($student['student_id']); ?>" class="cv-btn cv-btn-warning" onclick="return confirm('Are you sure you want to reset the password for <?php echo htmlspecialchars($student['student_fullname']); ?>? This will set the password to their NIC number.');">
                    <i class="fas fa-key"></i>Reset Password
                </a>
                <?php endif; ?>
                <a href="<?php echo APP_URL; ?>/students" class="cv-btn cv-btn-outline">
                    <i class="fas fa-arrow-left"></i>Back to List
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
