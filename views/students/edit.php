<div class="container-fluid px-3 px-md-4 py-3 student-edit-page">
    <style>
        /* Ensure only active tab content is visible on this page */
        #studentTabsContent > .tab-pane {
            display: none;
            padding-top: 1rem;
        }
        #studentTabsContent > .tab-pane.active,
        #studentTabsContent > .tab-pane.show.active {
            display: block;
        }
        .student-edit-page .edit-student-header {
            gap: 0.5rem;
        }
        .student-edit-page .edit-student-header h5 {
            min-width: 0;
            word-break: break-word;
        }

        /* Consistent form alignment across tabs */
        .student-edit-page .form-label {
            display: block;
            margin-bottom: 0.35rem;
            line-height: 1.25;
        }
        .student-edit-page .form-text {
            margin-top: 0.3rem;
            line-height: 1.35;
        }
        .student-edit-page .form-control,
        .student-edit-page .form-select {
            min-height: 38px;
        }
        .student-edit-page .row.g-3 > [class*="col-"] {
            display: flex;
            flex-direction: column;
        }
        .student-edit-page .edit-actions {
            align-items: center;
        }
        .student-edit-page .stu-status-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            align-items: center;
        }
        .student-edit-page .stu-enroll-card .card-body {
            padding: 1rem 1.1rem;
        }
        .student-edit-page .stu-enroll-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem 1rem;
            align-items: start;
        }
        .student-edit-page .stu-enroll-grid .stu-field-full {
            grid-column: 1 / -1;
        }
        .student-edit-page .stu-enroll-grid .input-group {
            flex-wrap: nowrap;
        }
        .student-edit-page .stu-history-table {
            margin-bottom: 0;
        }
        .student-edit-page .stu-history-table th,
        .student-edit-page .stu-history-table td {
            vertical-align: middle;
            padding: 0.45rem 0.6rem;
        }
        .student-edit-page .nav-tabs .nav-link {
            white-space: nowrap;
        }
        .student-edit-page .field-note {
            font-weight: 500;
            color: #6c757d;
            font-size: 0.75rem;
        }
        .student-edit-page .edit-section-title {
            font-size: 0.95rem;
            margin-bottom: 0.85rem;
        }

        @media (max-width: 768px) {
            .student-edit-page {
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            .student-edit-page .card {
                padding: 0;
                margin-bottom: 0.75rem;
            }
            .student-edit-page .card-header {
                margin-bottom: 0;
                padding: 0.75rem;
            }
            .student-edit-page .card-body {
                padding: 0.75rem;
            }
            .student-edit-page .edit-student-header {
                flex-wrap: wrap;
                align-items: flex-start !important;
            }
            .student-edit-page .edit-student-header h5 {
                font-size: 1rem;
                line-height: 1.35;
            }
            .student-edit-page .nav-tabs {
                flex-wrap: nowrap;
            }
            .student-edit-page .nav-tabs .nav-link {
                font-size: 0.82rem;
                white-space: nowrap;
                padding: 0.45rem 0.65rem;
            }
            .student-edit-page .form-control,
            .student-edit-page .form-select,
            .student-edit-page .input-group,
            .student-edit-page textarea {
                width: 100%;
                max-width: 100%;
            }
            .student-edit-page .edit-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .student-edit-page .edit-actions .btn {
                width: 100%;
            }
            .student-edit-page .stu-enroll-grid {
                grid-template-columns: 1fr;
            }
            .student-edit-page .stu-enroll-grid .input-group {
                flex-wrap: wrap;
            }
            .student-edit-page .stu-enroll-grid .input-group > .form-control {
                flex: 1 1 100%;
                width: 100%;
            }
            .student-edit-page .stu-enroll-grid .input-group > .btn {
                width: 100%;
                margin-top: 0.4rem;
            }
        }

        /* Profile image + webcam capture */
        .profile-photo-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            margin-left: auto;
            margin-right: auto;
        }
        .profile-photo-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Sri Lanka ID / passport photo frame: 35×45 mm (7:9) */
        #webcamPanel {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }
        .profile-cam-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }
        .profile-cam-frame {
            position: relative;
            width: min(260px, 100%);
            max-width: 100%;
            aspect-ratio: 35 / 45;
            height: auto;
            overflow: hidden;
            border-radius: 10px;
            background: #111827;
            border: 1px solid #dee2e6;
            margin-left: auto;
            margin-right: auto;
            box-sizing: border-box;
            -webkit-user-select: none;
            user-select: none;
            touch-action: manipulation;
        }
        .profile-cam-frame video {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            pointer-events: none;
            object-fit: cover;
        }
        .profile-cam-frame canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }
        .profile-cam-guide {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 2;
        }
        .profile-cam-guide::before {
            content: '';
            position: absolute;
            left: 12%;
            right: 12%;
            top: 10%;
            height: 58%;
            border: 2px dashed rgba(15, 23, 42, 0.45);
            border-radius: 50% 50% 45% 45%;
            box-sizing: border-box;
        }
        .profile-cam-size-hint {
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 0.5rem;
            text-align: center;
            width: 100%;
            max-width: 320px;
            line-height: 1.35;
            padding: 0 0.25rem;
        }
        .profile-cam-actions,
        .profile-cam-zoom,
        .profile-cam-open {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        @media (max-width: 768px) {
            .profile-photo-circle {
                width: 120px;
                height: 120px;
            }
            .profile-cam-frame {
                width: min(72vw, 280px);
                max-width: min(72vw, 280px);
            }
            .profile-cam-size-hint {
                font-size: 0.78rem;
                max-width: min(92vw, 320px);
            }
            .profile-cam-open,
            .profile-cam-actions,
            .profile-cam-zoom {
                width: 100%;
            }
            .profile-cam-open .btn,
            .profile-cam-actions .btn {
                flex: 1 1 calc(50% - 0.5rem);
                min-height: 42px;
                font-size: 0.875rem;
            }
            .profile-cam-actions #btnCaptureWebcam {
                flex: 1 1 100%;
            }
            .profile-cam-zoom {
                justify-content: center;
            }
            .profile-cam-zoom .btn {
                min-width: 44px;
                min-height: 42px;
            }
            #imagePreview img {
                max-width: 110px !important;
                max-height: 142px !important;
            }
        }

        @media (max-width: 400px) {
            .profile-cam-frame {
                width: min(78vw, 240px);
                max-width: min(78vw, 240px);
            }
            .profile-cam-open .btn,
            .profile-cam-actions .btn {
                flex: 1 1 100%;
            }
        }

        @media (orientation: landscape) and (max-height: 500px) {
            .profile-cam-frame {
                width: min(34vh, 180px);
                max-width: min(34vh, 180px);
            }
        }
    </style>
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center edit-student-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-edit me-2"></i>Edit Student: <?php echo htmlspecialchars($student['student_id']); ?></h5>
                        <a href="<?php echo APP_URL; ?>/students/view?id=<?php echo urlencode($student['student_id']); ?>" class="btn btn-light btn-sm">
                            <i class="fas fa-eye me-1"></i>View
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <div><?php echo htmlspecialchars($error); ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($message)): ?>
                        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <div><?php echo htmlspecialchars($message); ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tabs Navigation -->
                    <?php 
                    $activeTab = $_SESSION['active_tab'] ?? ($_GET['tab'] ?? 'personal');
                    if (!in_array($activeTab, ['personal', 'enrollment', 'bank', 'eligibility'], true)) {
                        $activeTab = 'personal';
                    }
                    unset($_SESSION['active_tab']);
                    ?>
                    <ul class="nav nav-tabs flex-nowrap overflow-auto mb-3 pb-1" id="studentTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'personal' ? 'active' : ''; ?>" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal" type="button" role="tab">
                                <i class="fas fa-user me-1"></i>Personal Information
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'enrollment' ? 'active' : ''; ?>" id="enrollment-tab" data-bs-toggle="tab" data-bs-target="#enrollment" type="button" role="tab">
                                <i class="fas fa-graduation-cap me-1"></i>Enrollment Information
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'bank' ? 'active' : ''; ?>" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bank" type="button" role="tab">
                                <i class="fas fa-university me-1"></i>Bank Details
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'eligibility' ? 'active' : ''; ?>" id="eligibility-tab" data-bs-toggle="tab" data-bs-target="#eligibility" type="button" role="tab">
                                <i class="fas fa-money-check-alt me-1"></i>Allowance Eligibility
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="studentTabsContent">
                        <!-- Personal Information Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'personal' ? 'show active' : ''; ?>" id="personal" role="tabpanel">
                            <form method="POST" action="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>" enctype="multipart/form-data">
                                <input type="hidden" name="update_section" value="personal">
                                
                                <!-- Profile Image Section -->
                                <div class="card mb-4 border">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0 fw-bold"><i class="fas fa-image me-2"></i>Profile Image</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-4 text-center mb-3 mb-md-0">
                                                <?php
                                                require_once BASE_PATH . '/models/StudentModel.php';
                                                $studentModelHelper = new StudentModel();
                                                $profileImageUrl = $studentModelHelper->getProfileImagePath($student);
                                                ?>
                                                <div class="position-relative d-inline-block">
                                                    <div class="profile-photo-circle">
                                                        <?php if ($profileImageUrl): ?>
                                                            <img src="<?php echo htmlspecialchars($profileImageUrl); ?>" 
                                                                 alt="<?php echo htmlspecialchars($student['student_fullname']); ?>" 
                                                                 id="currentProfileImage">
                                                        <?php else: ?>
                                                            <i class="fas fa-user fa-4x text-muted" id="currentProfileImageIcon"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($profileImageUrl && !empty($canUpdateProfileImage)): ?>
                                                        <button type="button" class="btn btn-sm btn-danger position-absolute"
                                                                style="top: 0; right: 0; border-radius: 50%; width: 30px; height: 30px; padding: 0;"
                                                                onclick="confirmRemoveImage()" title="Remove photo">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="mt-2" id="profileImageCaption">
                                                    <?php if ($profileImageUrl): ?>
                                                        <small class="text-muted">Current Image</small>
                                                    <?php else: ?>
                                                        <small class="text-muted">No Image</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <?php if (!empty($canUpdateProfileImage)): ?>
                                                <div class="mb-3">
                                                    <label for="profile_image" class="form-label fw-semibold">Upload New Profile Image</label>
                                                    <input type="file" class="form-control" id="profile_image" name="profile_image" 
                                                           accept="image/jpeg,image/jpg,image/png,image/gif" onchange="previewImage(this)">
                                                    <div class="form-text">JPG, PNG, GIF · max 5MB · 35×45 mm</div>
                                                </div>
                                                <div class="mb-3 d-flex flex-wrap gap-2 align-items-center profile-cam-open">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnOpenWebcam" data-facing="user">
                                                        <i class="fas fa-user me-1"></i>Front camera
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnOpenBackCamera" data-facing="environment">
                                                        <i class="fas fa-camera me-1"></i>Back camera
                                                    </button>
                                                    <?php if ($profileImageUrl): ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm" id="btnRemoveProfileImage"
                                                            onclick="confirmRemoveImage()">
                                                        <i class="fas fa-trash-alt me-1"></i>Remove photo
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                                <div id="webcamPanel" class="mb-3" style="display: none;">
                                                    <div class="profile-cam-wrap">
                                                        <div class="profile-cam-frame" id="profileCamFrame">
                                                            <video id="profileWebcam" autoplay playsinline muted></video>
                                                            <canvas id="profileCamPreview"></canvas>
                                                            <div class="profile-cam-guide" aria-hidden="true"></div>
                                                        </div>
                                                        <div class="profile-cam-size-hint">ID photo size: <strong>35 × 45 mm</strong> (portrait). Keep the face inside the oval.</div>
                                                    </div>
                                                    <canvas id="profileWebcamCanvas" hidden></canvas>
                                                    <div class="mt-2 profile-cam-zoom">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnZoomOut" title="Zoom out">
                                                            <i class="fas fa-search-minus"></i>
                                                        </button>
                                                        <span class="small fw-semibold" id="zoomLabel">100%</span>
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnZoomIn" title="Zoom in">
                                                            <i class="fas fa-search-plus"></i>
                                                        </button>
                                                    </div>
                                                    <div class="mt-2 profile-cam-actions">
                                                        <button type="button" class="btn btn-primary btn-sm" id="btnCaptureWebcam">
                                                            <i class="fas fa-camera me-1"></i>Capture and update
                                                        </button>
                                                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnSwitchCamera">
                                                            <i class="fas fa-sync-alt me-1"></i>Switch camera
                                                        </button>
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCancelWebcam">Cancel</button>
                                                    </div>
                                                </div>
                                                <div id="profileImageStatus" class="small mb-2" style="display: none;"></div>
                                                <div id="imagePreview" class="mb-3" style="display: none;">
                                                    <img id="previewImg" src="" alt="Preview" style="max-width: 120px; max-height: 155px; aspect-ratio: 35/45; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6;">
                                                    <div class="mt-2">
                                                        <small class="text-info"><i class="fas fa-info-circle me-1"></i>Image Preview</small>
                                                    </div>
                                                </div>
                                                <input type="hidden" name="remove_profile_image" id="remove_profile_image" value="0">
                                                <?php else: ?>
                                                <p class="text-muted mb-0 small">SAO / ADM only</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-light border py-2 px-3 mb-3">
                                    Only <strong>full name</strong>, <strong>email</strong>, and <strong>NIC</strong> are required.
                                    Leave every other field blank if you do not have it.
                                </div>
                                <h6 class="fw-bold edit-section-title">Identity</h6>
                                <div class="row">
                                    <div class="col-12 col-md-6 mb-3">
                                        <label for="student_id" class="form-label fw-semibold">Student ID</label>
                                        <input type="text" class="form-control" id="student_id" 
                                               value="<?php echo htmlspecialchars($student['student_id']); ?>" 
                                               disabled>
                                    </div>
                                    
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_title" class="form-label fw-semibold">Title</label>
                                        <select class="form-select" id="student_title" name="student_title">
                                            <option value="">Select</option>
                                            <option value="Mr." <?php echo ($student['student_title'] ?? '') === 'Mr.' ? 'selected' : ''; ?>>Mr.</option>
                                            <option value="Mrs." <?php echo ($student['student_title'] ?? '') === 'Mrs.' ? 'selected' : ''; ?>>Mrs.</option>
                                            <option value="Miss" <?php echo ($student['student_title'] ?? '') === 'Miss' ? 'selected' : ''; ?>>Miss</option>
                                            <option value="Ms." <?php echo ($student['student_title'] ?? '') === 'Ms.' ? 'selected' : ''; ?>>Ms.</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_gender" class="form-label fw-semibold">Gender</label>
                                        <select class="form-select" id="student_gender" name="student_gender">
                                            <option value="">Select</option>
                                            <option value="Male" <?php echo ($student['student_gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo ($student['student_gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6 mb-3">
                                        <label for="student_fullname" class="form-label fw-semibold">
                                            Full Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="student_fullname" name="student_fullname" 
                                               value="<?php echo htmlspecialchars($student['student_fullname']); ?>" 
                                               maxlength="255" required>
                                    </div>
                                    
                                    <div class="col-12 col-md-6 mb-3">
                                        <label for="student_ininame" class="form-label fw-semibold">Name with Initials</label>
                                        <input type="text" class="form-control" id="student_ininame" name="student_ininame" 
                                               value="<?php echo htmlspecialchars($student['student_ininame'] ?? ''); ?>" 
                                               maxlength="255">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6 mb-3">
                                        <label for="student_email" class="form-label fw-semibold">
                                            Email <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="student_email" name="student_email"
                                               value="<?php echo htmlspecialchars($student['student_email']); ?>"
                                               maxlength="254" required inputmode="email" autocomplete="email">
                                    </div>
                                    
                                    <div class="col-12 col-md-6 mb-3">
                                        <label for="student_nic" class="form-label fw-semibold">
                                            NIC <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="student_nic" name="student_nic" 
                                               value="<?php echo htmlspecialchars($student['student_nic']); ?>" 
                                               maxlength="12" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_dob" class="form-label fw-semibold">Date of Birth</label>
                                        <input type="date" class="form-control" id="student_dob" name="student_dob" 
                                               value="<?php echo htmlspecialchars($student['student_dob'] ?? ''); ?>">
                                    </div>
                                    
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_phone" class="form-label fw-semibold">Phone</label>
                                        <input type="text" class="form-control" id="student_phone" name="student_phone"
                                               value="<?php echo htmlspecialchars($student['student_phone'] ?? ''); ?>"
                                               maxlength="10" inputmode="numeric" placeholder="Optional">
                                    </div>
                                    
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_civil" class="form-label fw-semibold">Civil Status</label>
                                        <select class="form-select" id="student_civil" name="student_civil">
                                            <option value="">Select</option>
                                            <option value="Single" <?php echo ($student['student_civil'] ?? '') === 'Single' ? 'selected' : ''; ?>>Single</option>
                                            <option value="Married" <?php echo ($student['student_civil'] ?? '') === 'Married' ? 'selected' : ''; ?>>Married</option>
                                            <option value="Divorced" <?php echo ($student['student_civil'] ?? '') === 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                                        </select>
                                    </div>
                                </div>
                                        
                                <h6 class="fw-bold edit-section-title">Address <span class="field-note">optional</span></h6>
                                <div class="mb-3">
                                    <label for="student_address" class="form-label fw-semibold">Address</label>
                                    <textarea class="form-control" id="student_address" name="student_address" rows="2" maxlength="255"><?php echo htmlspecialchars($student['student_address'] ?? ''); ?></textarea>
                                </div>
                                        
                                <div class="row">
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_zip" class="form-label fw-semibold">ZIP Code</label>
                                        <input type="text" class="form-control" id="student_zip" name="student_zip"
                                               value="<?php echo htmlspecialchars($student['student_zip'] ?? ''); ?>"
                                               maxlength="10" inputmode="numeric" placeholder="Optional">
                                    </div>
                                    
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_provice" class="form-label fw-semibold">Province <span class="field-note">optional</span></label>
                                        <select class="form-select" id="student_provice" name="student_provice">
                                            <option value="">Select Province</option>
                                            <option value="Western Province" <?php echo ($student['student_provice'] ?? '') === 'Western Province' ? 'selected' : ''; ?>>Western Province</option>
                                            <option value="Central Province" <?php echo ($student['student_provice'] ?? '') === 'Central Province' ? 'selected' : ''; ?>>Central Province</option>
                                            <option value="Southern Province" <?php echo ($student['student_provice'] ?? '') === 'Southern Province' ? 'selected' : ''; ?>>Southern Province</option>
                                            <option value="Northern Province" <?php echo ($student['student_provice'] ?? '') === 'Northern Province' ? 'selected' : ''; ?>>Northern Province</option>
                                            <option value="Eastern Province" <?php echo ($student['student_provice'] ?? '') === 'Eastern Province' ? 'selected' : ''; ?>>Eastern Province</option>
                                            <option value="North Western Province" <?php echo ($student['student_provice'] ?? '') === 'North Western Province' ? 'selected' : ''; ?>>North Western Province</option>
                                            <option value="North Central Province" <?php echo ($student['student_provice'] ?? '') === 'North Central Province' ? 'selected' : ''; ?>>North Central Province</option>
                                            <option value="Uva Province" <?php echo ($student['student_provice'] ?? '') === 'Uva Province' ? 'selected' : ''; ?>>Uva Province</option>
                                            <option value="Sabaragamuwa Province" <?php echo ($student['student_provice'] ?? '') === 'Sabaragamuwa Province' ? 'selected' : ''; ?>>Sabaragamuwa Province</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_district" class="form-label fw-semibold">District <span class="field-note">optional</span></label>
                                        <select class="form-select" id="student_district" name="student_district">
                                            <option value="">Select District</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-3 mb-3">
                                        <label for="student_divisions" class="form-label fw-semibold">Divisions</label>
                                        <input type="text" class="form-control" id="student_divisions" name="student_divisions" 
                                               value="<?php echo htmlspecialchars($student['student_divisions'] ?? ''); ?>" 
                                               maxlength="50">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold edit-section-title">Other details <span class="field-note">optional</span></h6>
                                <div class="row">
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_blood" class="form-label fw-semibold">Blood Group</label>
                                        <select class="form-select" id="student_blood" name="student_blood">
                                            <option value="">Select</option>
                                            <option value="A+" <?php echo ($student['student_blood'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                            <option value="A-" <?php echo ($student['student_blood'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                            <option value="B+" <?php echo ($student['student_blood'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                            <option value="B-" <?php echo ($student['student_blood'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                            <option value="AB+" <?php echo ($student['student_blood'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                            <option value="AB-" <?php echo ($student['student_blood'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                            <option value="O+" <?php echo ($student['student_blood'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                            <option value="O-" <?php echo ($student['student_blood'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_nationality" class="form-label fw-semibold">Language</label>
                                        <select class="form-select" id="student_nationality" name="student_nationality">
                                            <option value="">Select Language</option>
                                            <option value="Sinhala" <?php echo ($student['student_nationality'] ?? '') === 'Sinhala' ? 'selected' : ''; ?>>Sinhala</option>
                                            <option value="Tamil" <?php echo ($student['student_nationality'] ?? '') === 'Tamil' ? 'selected' : ''; ?>>Tamil</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-4 mb-3">
                                        <label for="student_religion" class="form-label fw-semibold">Religion</label>
                                        <select class="form-select" id="student_religion" name="student_religion">
                                            <option value="">Select Religion</option>
                                            <option value="Hinduism" <?php echo (isset($student['student_religion']) && $student['student_religion'] === 'Hinduism') ? 'selected' : ''; ?>>Hinduism</option>
                                            <option value="Buddhism" <?php echo (isset($student['student_religion']) && $student['student_religion'] === 'Buddhism') ? 'selected' : ''; ?>>Buddhism</option>
                                            <option value="Christianity" <?php echo (isset($student['student_religion']) && $student['student_religion'] === 'Christianity') ? 'selected' : ''; ?>>Christianity</option>
                                            <option value="Islam" <?php echo (isset($student['student_religion']) && $student['student_religion'] === 'Islam') ? 'selected' : ''; ?>>Islam</option>
                                        </select>
                                    </div>
                                </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="student_whatsapp" class="form-label fw-semibold">WhatsApp</label>
                                                <input type="text" class="form-control" id="student_whatsapp" name="student_whatsapp" 
                                                       value="<?php echo htmlspecialchars($student['student_whatsapp'] ?? ''); ?>" 
                                                       maxlength="20">
                                            </div>
                                        </div>
                                        
                                        <hr class="my-4">
                                        <h6 class="fw-bold edit-section-title">Emergency contact <span class="field-note">optional</span></h6>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="student_em_name" class="form-label fw-semibold">Emergency Contact Name</label>
                                                <input type="text" class="form-control" id="student_em_name" name="student_em_name" 
                                                       value="<?php echo htmlspecialchars($student['student_em_name'] ?? ''); ?>" 
                                                       maxlength="255">
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="student_em_relation" class="form-label fw-semibold">Relation</label>
                                                <input type="text" class="form-control" id="student_em_relation" name="student_em_relation" 
                                                       value="<?php echo htmlspecialchars($student['student_em_relation'] ?? ''); ?>" 
                                                       maxlength="20">
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="student_em_address" class="form-label fw-semibold">Emergency Address</label>
                                                <textarea class="form-control" id="student_em_address" name="student_em_address" rows="2" maxlength="255"><?php echo htmlspecialchars($student['student_em_address'] ?? ''); ?></textarea>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="student_em_phone" class="form-label fw-semibold">Emergency Phone</label>
                                                <input type="text" class="form-control" id="student_em_phone" name="student_em_phone"
                                                       value="<?php echo htmlspecialchars($student['student_em_phone'] ?? ''); ?>"
                                                       maxlength="10" inputmode="numeric" placeholder="Optional">
                                            </div>
                                        </div>
                                
                                <div class="d-flex gap-2 mt-4 edit-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save
                                    </button>
                                    <a href="<?php echo APP_URL; ?>/students/view?id=<?php echo urlencode($student['student_id']); ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>

                        <!-- Enrollment Information Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'enrollment' ? 'show active' : ''; ?>" id="enrollment" role="tabpanel">
                            <?php
                            $statusHistory = $statusHistory ?? [];
                            $studentStatusNow = trim((string) ($student['student_status'] ?? '—'));
                            $enrollStatusNow = trim((string) ($currentEnrollment['student_enroll_status'] ?? '—'));
                            $statusBadgeClass = static function (string $status): string {
                                $s = strtolower($status);
                                if (in_array($s, ['active', 'following'], true)) {
                                    return 'success';
                                }
                                if (in_array($s, ['graduated', 'completed', 'internship'], true)) {
                                    return 'primary';
                                }
                                if (in_array($s, ['inactive', 'dropout', 'long absent'], true)) {
                                    return 'warning';
                                }
                                return 'secondary';
                            };
                            ?>
                            <form method="POST" action="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>">
                                <input type="hidden" name="update_section" value="enrollment">

                                <div class="stu-status-badges mb-3">
                                    <span class="badge bg-<?php echo $statusBadgeClass($studentStatusNow); ?>">
                                        Student: <?php echo htmlspecialchars($studentStatusNow !== '' ? $studentStatusNow : '—'); ?>
                                    </span>
                                    <span class="badge bg-<?php echo $statusBadgeClass($enrollStatusNow); ?>">
                                        Enrollment: <?php echo htmlspecialchars($enrollStatusNow !== '' ? $enrollStatusNow : '—'); ?>
                                    </span>
                                </div>

                                <?php $canManageStudentStatus = !empty($canManageStudentStatus); ?>
                                <div class="card mb-3 border stu-enroll-card">
                                    <div class="card-header bg-light py-2">
                                        <h6 class="mb-0 fw-bold"><i class="fas fa-user-check me-2"></i>Student Status</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="stu-enroll-grid">
                                            <div>
                                                <label for="student_status" class="form-label fw-semibold">Student Status</label>
                                                <?php if ($canManageStudentStatus): ?>
                                                <select class="form-select" id="student_status" name="student_status">
                                                    <option value="Active" <?php echo ($student['student_status'] ?? '') === 'Active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="Inactive" <?php echo ($student['student_status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    <option value="Graduated" <?php echo ($student['student_status'] ?? '') === 'Graduated' ? 'selected' : ''; ?>>Graduated</option>
                                                </select>
                                                <?php else: ?>
                                                <input type="text" class="form-control" id="student_status_display"
                                                       value="<?php echo htmlspecialchars($student['student_status'] ?? 'Active'); ?>" readonly disabled>
                                                <input type="hidden" name="student_status" value="<?php echo htmlspecialchars($student['student_status'] ?? 'Active'); ?>">
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($canManageStudentStatus): ?>
                                            <div id="statusChangeReasonRow" style="display: none;">
                                                <label for="status_change_reason" class="form-label fw-semibold">Reason</label>
                                                <input type="text" class="form-control" id="status_change_reason" name="status_change_reason"
                                                       maxlength="255" placeholder="Optional">
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php
                                $canAddSecondEnrollment = !empty($canAddSecondEnrollment);
                                $enrollStatusNowRaw = (string) ($currentEnrollment['student_enroll_status'] ?? '');
                                $isCompletedEnrollment = ($enrollStatusNowRaw === 'Completed');
                                $lockCompletedCourseFields = $isCompletedEnrollment;
                                ?>
                                <?php if (!empty($currentEnrollment)): ?>
                                    <div class="card mb-3 border stu-enroll-card">
                                        <div class="card-header bg-light py-2">
                                            <h6 class="mb-0 fw-bold"><i class="fas fa-graduation-cap me-2"></i>Course &amp; Enrollment</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="stu-enroll-grid">
                                                <div>
                                                    <label for="course_id" class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="course_id" name="course_id" required
                                                            <?php echo $lockCompletedCourseFields ? 'disabled' : ''; ?>>
                                                        <option value="">Select Course</option>
                                                        <?php foreach ($courses as $course): ?>
                                                            <option value="<?php echo htmlspecialchars($course['course_id']); ?>"
                                                                    data-department="<?php echo htmlspecialchars($course['department_id'] ?? ''); ?>"
                                                                    <?php echo ($currentEnrollment['course_id'] ?? '') == $course['course_id'] ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($course['course_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <?php if ($lockCompletedCourseFields): ?>
                                                        <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($currentEnrollment['course_id'] ?? ''); ?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <label for="academic_year" class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="academic_year" name="academic_year" required
                                                            <?php echo $lockCompletedCourseFields ? 'disabled' : ''; ?>>
                                                        <option value="">Select Academic Year</option>
                                                        <?php foreach ($academicYears as $year): ?>
                                                            <option value="<?php echo htmlspecialchars($year); ?>"
                                                                    <?php echo ($currentEnrollment['academic_year'] ?? '') == $year ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($year); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <?php if ($lockCompletedCourseFields): ?>
                                                        <input type="hidden" name="academic_year" value="<?php echo htmlspecialchars($currentEnrollment['academic_year'] ?? ''); ?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="stu-field-full">
                                                    <label for="student_id_new" class="form-label fw-semibold">
                                                        Registration Number <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" id="student_id_new" name="student_id_new"
                                                               value="<?php echo htmlspecialchars($student['student_id']); ?>"
                                                               maxlength="50" required
                                                               <?php echo $lockCompletedCourseFields ? 'readonly' : ''; ?>>
                                                        <?php if (!$lockCompletedCourseFields): ?>
                                                        <button type="button" class="btn btn-outline-secondary" id="btnSuggestRegNumber" title="Suggest next number">
                                                            <i class="fas fa-magic"></i> Suggest
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label for="course_mode" class="form-label fw-semibold">Course Mode</label>
                                                    <select class="form-select" id="course_mode" name="course_mode"
                                                            <?php echo $lockCompletedCourseFields ? 'disabled' : ''; ?>>
                                                        <?php $mode = $currentEnrollment['course_mode'] ?? ''; ?>
                                                        <option value="Full" <?php echo in_array($mode, ['Full', 'Full Time']) ? 'selected' : ''; ?>>Full Time</option>
                                                        <option value="Part" <?php echo in_array($mode, ['Part', 'Part Time']) ? 'selected' : ''; ?>>Part Time</option>
                                                    </select>
                                                    <?php if ($lockCompletedCourseFields): ?>
                                                        <input type="hidden" name="course_mode" value="<?php echo htmlspecialchars(in_array($mode, ['Part', 'Part Time'], true) ? 'Part' : 'Full'); ?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <label for="student_enroll_status" class="form-label fw-semibold">Enrollment Status</label>
                                                    <select class="form-select" id="student_enroll_status" name="student_enroll_status">
                                                        <option value="Following" <?php echo $enrollStatusNowRaw === 'Following' ? 'selected' : ''; ?>>Following</option>
                                                        <option value="Dropout" <?php echo $enrollStatusNowRaw === 'Dropout' ? 'selected' : ''; ?>>Dropout</option>
                                                        <option value="Completed" <?php echo $enrollStatusNowRaw === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                        <option value="Long Absent" <?php echo $enrollStatusNowRaw === 'Long Absent' ? 'selected' : ''; ?>>Long Absent</option>
                                                        <option value="Internship" <?php echo $enrollStatusNowRaw === 'Internship' ? 'selected' : ''; ?>>Internship</option>
                                                    </select>
                                                </div>
                                                <div class="stu-field-full" id="enrollmentStatusReasonRow" style="display: none;">
                                                    <label for="enrollment_status_change_reason" class="form-label fw-semibold">Reason</label>
                                                    <input type="text" class="form-control" id="enrollment_status_change_reason" name="enrollment_status_change_reason"
                                                           maxlength="255" placeholder="Optional">
                                                </div>
                                            </div>
                                            <input type="hidden" name="enrollment_id" value="<?php echo htmlspecialchars($currentEnrollment['student_id'] ?? ''); ?>">
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning mb-3 py-2">
                                        <i class="fas fa-exclamation-triangle me-2"></i>No enrollment found.
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($statusHistory)): ?>
                                    <div class="card mb-3 border stu-enroll-card">
                                        <div class="card-header bg-light py-2">
                                            <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Status History</h6>
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered stu-history-table mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>When</th>
                                                            <th>From</th>
                                                            <th>To</th>
                                                            <th>Reason</th>
                                                            <th>By</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($statusHistory as $hist): ?>
                                                            <tr>
                                                                <td class="text-nowrap"><?php echo !empty($hist['created_at']) ? htmlspecialchars(date('d M Y, H:i', strtotime($hist['created_at']))) : '—'; ?></td>
                                                                <td><?php echo htmlspecialchars($hist['old_status'] ?? '—'); ?></td>
                                                                <td><?php echo htmlspecialchars($hist['new_status'] ?? '—'); ?></td>
                                                                <td><?php echo htmlspecialchars(($hist['reason'] ?? '') !== '' ? $hist['reason'] : '—'); ?></td>
                                                                <td><?php echo htmlspecialchars(($hist['changed_by'] ?? '') !== '' ? $hist['changed_by'] : '—'); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($enrollments)): ?>
                                    <div class="card mb-3 border stu-enroll-card">
                                        <div class="card-header bg-light py-2">
                                            <h6 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Enrollment History</h6>
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover stu-history-table mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Academic Year</th>
                                                            <th>Course</th>
                                                            <th>Department</th>
                                                            <th>Mode</th>
                                                            <th>Enroll Date</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($enrollments as $enroll): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($enroll['academic_year']); ?></td>
                                                                <td><?php echo htmlspecialchars($enroll['course_name'] ?? 'N/A'); ?></td>
                                                                <td><?php echo htmlspecialchars($enroll['department_name'] ?? 'N/A'); ?></td>
                                                                <td><?php echo htmlspecialchars($enroll['course_mode']); ?></td>
                                                                <td><?php echo htmlspecialchars($enroll['student_enroll_date']); ?></td>
                                                                <td>
                                                                    <span class="badge bg-<?php echo $enroll['student_enroll_status'] === 'Following' ? 'success' : 'warning'; ?> rounded-pill">
                                                                        <?php echo htmlspecialchars($enroll['student_enroll_status']); ?>
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="d-flex flex-wrap gap-2 mt-3 edit-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save
                                    </button>
                                    <a href="<?php echo APP_URL; ?>/students/view?id=<?php echo urlencode($student['student_id']); ?>" class="btn btn-outline-secondary">
                                        Cancel
                                    </a>
                                </div>
                            </form>

                            <?php if ($canAddSecondEnrollment): ?>
                            <form method="POST" action="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>" class="mt-3">
                                <input type="hidden" name="update_section" value="add_enrollment">
                                <div class="card mb-3 border stu-enroll-card">
                                    <div class="card-header bg-light py-2">
                                        <h6 class="mb-0 fw-bold"><i class="fas fa-plus-circle me-2"></i>Add Second Enrollment</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="stu-enroll-grid">
                                            <div>
                                                <label for="add_course_id" class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
                                                <select class="form-select" id="add_course_id" name="course_id" required>
                                                    <option value="">Select Course</option>
                                                    <?php foreach ($courses as $course): ?>
                                                        <option value="<?php echo htmlspecialchars($course['course_id']); ?>">
                                                            <?php echo htmlspecialchars($course['course_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="add_academic_year" class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                                                <select class="form-select" id="add_academic_year" name="academic_year" required>
                                                    <option value="">Select Academic Year</option>
                                                    <?php foreach ($academicYears as $year): ?>
                                                        <option value="<?php echo htmlspecialchars($year); ?>">
                                                            <?php echo htmlspecialchars($year); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="add_course_mode" class="form-label fw-semibold">Course Mode</label>
                                                <select class="form-select" id="add_course_mode" name="course_mode">
                                                    <option value="Full" selected>Full Time</option>
                                                    <option value="Part">Part Time</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 mt-3">
                                            <button type="submit" class="btn btn-primary"
                                                    onclick="return confirm('Add second enrollment?');">
                                                <i class="fas fa-plus me-1"></i>Add Enrollment
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Bank Details Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'bank' ? 'show active' : ''; ?>" id="bank" role="tabpanel">
                            <form method="POST" action="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>">
                                <input type="hidden" name="update_section" value="bank">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="bank_name" class="form-label fw-semibold">Bank Name</label>
                                        <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                               value="<?php echo htmlspecialchars($student['bank_name'] ?? ''); ?>" 
                                               maxlength="100">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="bank_account_no" class="form-label fw-semibold">Account Number</label>
                                        <input type="text" class="form-control" id="bank_account_no" name="bank_account_no" 
                                               value="<?php echo htmlspecialchars($student['bank_account_no'] ?? ''); ?>" 
                                               maxlength="50">
                                    </div>
                                    <div class="col-12">
                                        <label for="bank_branch" class="form-label fw-semibold">Branch</label>
                                        <input type="text" class="form-control" id="bank_branch" name="bank_branch" 
                                               value="<?php echo htmlspecialchars($student['bank_branch'] ?? ''); ?>" 
                                               maxlength="100">
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-4 edit-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save
                                    </button>
                                    <a href="<?php echo APP_URL; ?>/students/view?id=<?php echo urlencode($student['student_id']); ?>" class="btn btn-outline-secondary">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Allowance Eligibility Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'eligibility' ? 'show active' : ''; ?>" id="eligibility" role="tabpanel">
                            <form method="POST" action="<?php echo APP_URL; ?>/students/edit?id=<?php echo urlencode($student['student_id']); ?>">
                                <input type="hidden" name="update_section" value="eligibility">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="allowance_eligible" name="allowance_eligible" value="1"
                                                   <?php echo !empty($student['allowance_eligible']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label fw-semibold" for="allowance_eligible">
                                                Allowance eligible
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <label for="allowance_eligible_date" class="form-label fw-semibold">Eligible from</label>
                                        <input type="date" class="form-control" id="allowance_eligible_date" name="allowance_eligible_date" 
                                               value="<?php echo htmlspecialchars($student['allowance_eligible_date'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-4 edit-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save
                                    </button>
                                    <a href="<?php echo APP_URL; ?>/students/view?id=<?php echo urlencode($student['student_id']); ?>" class="btn btn-outline-secondary">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                            
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Profile Image Preview and Removal
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImg');
            const imagePreview = document.getElementById('imagePreview');
            if (previewImg && imagePreview) {
                previewImg.src = e.target.result;
                imagePreview.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function confirmRemoveImage() {
    if (!confirm('Remove this profile photo? Save to apply.')) {
        return;
    }
    const removeFlag = document.getElementById('remove_profile_image');
    if (removeFlag) {
        removeFlag.value = '1';
    }
    const currentImage = document.getElementById('currentProfileImage');
    const circle = document.querySelector('.profile-photo-circle');
    let currentIcon = document.getElementById('currentProfileImageIcon');
    const imagePreview = document.getElementById('imagePreview');
    const profileImageInput = document.getElementById('profile_image');
    const removeBtn = document.getElementById('btnRemoveProfileImage');
    const caption = document.getElementById('profileImageCaption');

    if (currentImage) {
        currentImage.remove();
    }
    if (!currentIcon && circle) {
        currentIcon = document.createElement('i');
        currentIcon.className = 'fas fa-user fa-4x text-muted';
        currentIcon.id = 'currentProfileImageIcon';
        circle.appendChild(currentIcon);
    } else if (currentIcon) {
        currentIcon.style.display = 'flex';
    }
    if (imagePreview) {
        imagePreview.style.display = 'none';
    }
    if (profileImageInput) {
        profileImageInput.value = '';
    }
    if (removeBtn) {
        removeBtn.style.display = 'none';
    }
    if (caption) {
        caption.innerHTML = '<small class="text-warning">Photo marked for removal — click Save</small>';
    }
    const cornerRemove = circle ? circle.parentElement.querySelector('button.btn-danger') : null;
    if (cornerRemove) {
        cornerRemove.style.display = 'none';
    }
}

// Reset remove flag if user selects a new image after clicking remove
document.addEventListener('DOMContentLoaded', function() {
    const profileImageInput = document.getElementById('profile_image');
    if (profileImageInput) {
        profileImageInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                // User selected a new image, don't remove the old one
                document.getElementById('remove_profile_image').value = '0';
            }
        });
    }

    function bindStatusReasonToggle(selectId, rowId, initialValue) {
        const select = document.getElementById(selectId);
        const row = document.getElementById(rowId);
        if (!select || !row) {
            return;
        }
        const original = initialValue || select.value;
        const sync = function () {
            row.style.display = select.value !== original ? '' : 'none';
        };
        select.addEventListener('change', sync);
        sync();
    }
    bindStatusReasonToggle(
        'student_status',
        'statusChangeReasonRow',
        <?php echo json_encode((string) ($student['student_status'] ?? 'Active')); ?>
    );
    bindStatusReasonToggle(
        'student_enroll_status',
        'enrollmentStatusReasonRow',
        <?php echo json_encode((string) ($currentEnrollment['student_enroll_status'] ?? 'Following')); ?>
    );

    const openWebcamBtn = document.getElementById('btnOpenWebcam');
    const openBackCameraBtn = document.getElementById('btnOpenBackCamera');
    const switchCameraBtn = document.getElementById('btnSwitchCamera');
    const webcamPanel = document.getElementById('webcamPanel');
    const webcamVideo = document.getElementById('profileWebcam');
    const webcamCanvas = document.getElementById('profileWebcamCanvas');
    const previewCanvas = document.getElementById('profileCamPreview');
    const captureBtn = document.getElementById('btnCaptureWebcam');
    const cancelWebcamBtn = document.getElementById('btnCancelWebcam');
    const zoomInBtn = document.getElementById('btnZoomIn');
    const zoomOutBtn = document.getElementById('btnZoomOut');
    const zoomLabel = document.getElementById('zoomLabel');
    let webcamStream = null;
    let facingMode = 'user';
    let cameraZoom = 1;
    // Sri Lanka ID / passport photo: 35×45 mm @ ~600 dpi
    const ID_PHOTO_W = 826;
    const ID_PHOTO_H = 1062;
    const ID_PREVIEW_W = 280;
    const ID_PREVIEW_H = 360;
    let previewTimer = null;

    function stopCameraTracks() {
        if (webcamStream) {
            webcamStream.getTracks().forEach(function (track) { track.stop(); });
            webcamStream = null;
        }
        if (webcamVideo) {
            webcamVideo.srcObject = null;
        }
    }

    function stopWebcam() {
        if (previewTimer) {
            clearInterval(previewTimer);
            previewTimer = null;
        }
        stopCameraTracks();
        if (webcamPanel) {
            webcamPanel.style.display = 'none';
        }
    }

    function showUpdatedProfile(url) {
        if (!url) {
            return;
        }
        const freshUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
        let img = document.getElementById('currentProfileImage');
        const icon = document.getElementById('currentProfileImageIcon');
        if (!img && icon) {
            img = document.createElement('img');
            img.id = 'currentProfileImage';
            img.alt = 'Profile image';
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            icon.parentNode.appendChild(img);
            icon.remove();
        }
        if (img) {
            img.src = freshUrl;
            img.style.display = 'block';
        }
        const caption = img && img.closest('.col-md-4') ? img.closest('.col-md-4').querySelector('small.text-muted') : null;
        if (caption) {
            caption.textContent = 'Current Image';
        }
    }

    function applyCameraView() {
        if (webcamVideo) {
            const mirror = facingMode === 'user' ? 'scaleX(-1) ' : '';
            webcamVideo.style.transform = mirror + 'scale(' + cameraZoom + ')';
            webcamVideo.style.transformOrigin = 'center center';
        }
        if (zoomLabel) {
            zoomLabel.textContent = Math.round(cameraZoom * 100) + '%';
        }
    }

    function paintPhoto(target, outW, outH) {
        if (!webcamVideo || !webcamVideo.videoWidth) {
            return false;
        }
        outW = Math.max(1, Math.round(outW || ID_PHOTO_W));
        outH = Math.max(1, Math.round(outH || ID_PHOTO_H));
        target.width = outW;
        target.height = outH;
        const ctx = target.getContext('2d');
        const vw = webcamVideo.videoWidth;
        const vh = webcamVideo.videoHeight;
        const canvasAspect = outW / outH;
        const videoAspect = vw / vh;
        // Cover-fit into 35×45 frame, then apply zoom.
        let drawW;
        let drawH;
        if (videoAspect > canvasAspect) {
            drawH = outH;
            drawW = outH * videoAspect;
        } else {
            drawW = outW;
            drawH = outW / videoAspect;
        }
        drawW *= cameraZoom;
        drawH *= cameraZoom;

        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, outW, outH);
        ctx.save();
        ctx.translate(outW / 2, outH / 2);
        if (facingMode === 'user') {
            ctx.scale(-1, 1);
        }
        ctx.drawImage(webcamVideo, -drawW / 2, -drawH / 2, drawW, drawH);
        ctx.restore();
        return true;
    }

    function startPreview() {
        if (previewTimer) {
            clearInterval(previewTimer);
        }
        previewTimer = setInterval(function () {
            if (previewCanvas) {
                paintPhoto(previewCanvas, ID_PREVIEW_W, ID_PREVIEW_H);
            }
        }, 80);
    }

    function openCamera(facing) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('This browser cannot use the camera.');
            return;
        }
        facingMode = facing === 'environment' ? 'environment' : 'user';
        stopCameraTracks();
        applyCameraView();
        const isMobileCam = window.matchMedia('(max-width: 768px)').matches;
        navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: facingMode },
                width: { ideal: isMobileCam ? 960 : 1280 },
                height: { ideal: isMobileCam ? 1280 : 720 }
            },
            audio: false
        })
            .then(function (stream) {
                webcamStream = stream;
                webcamVideo.srcObject = stream;
                webcamPanel.style.display = 'block';
                startPreview();
                return webcamVideo.play();
            })
            .catch(function () {
                const label = facingMode === 'environment' ? 'back camera' : 'webcam';
                alert('Could not open the ' + label + '. Allow camera access and try again.');
            });
    }

    if (webcamVideo && webcamPanel && webcamCanvas && profileImageInput) {
        if (openWebcamBtn) {
            openWebcamBtn.addEventListener('click', function () { openCamera('user'); });
        }
        if (openBackCameraBtn) {
            openBackCameraBtn.addEventListener('click', function () { openCamera('environment'); });
        }
        if (switchCameraBtn) {
            switchCameraBtn.addEventListener('click', function () {
                openCamera(facingMode === 'user' ? 'environment' : 'user');
            });
        }
        if (cancelWebcamBtn) {
            cancelWebcamBtn.addEventListener('click', stopWebcam);
        }
        if (zoomInBtn) {
            zoomInBtn.addEventListener('click', function () {
                cameraZoom = Math.min(3, Math.round((cameraZoom + 0.25) * 100) / 100);
                applyCameraView();
            });
        }
        if (zoomOutBtn) {
            zoomOutBtn.addEventListener('click', function () {
                cameraZoom = Math.max(1, Math.round((cameraZoom - 0.25) * 100) / 100);
                applyCameraView();
            });
        }

        if (captureBtn) {
            captureBtn.addEventListener('click', function () {
                if (!webcamVideo.videoWidth) {
                    return;
                }
                if (!paintPhoto(webcamCanvas, ID_PHOTO_W, ID_PHOTO_H)) {
                    return;
                }
                webcamCanvas.toBlob(function (blob) {
                    if (!blob) {
                        return;
                    }
                    const file = new File([blob], 'webcam-id-35x45.jpg', { type: 'image/jpeg' });
                    const status = document.getElementById('profileImageStatus');
                    const formData = new FormData();
                    formData.append('update_section', 'profile_image');
                    formData.append('profile_image', file);
                    captureBtn.disabled = true;
                    if (status) {
                        status.style.display = 'block';
                        status.className = 'small mb-2 text-muted';
                        status.textContent = 'Updating profile image...';
                    }
                    const form = profileImageInput.closest('form');
                    fetch(form ? form.getAttribute('action') : window.location.href, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            if (!data || !data.success) {
                                throw new Error((data && data.message) ? data.message : 'Failed to update the profile image.');
                            }
                            showUpdatedProfile(data.url);
                            if (status) {
                                status.className = 'small mb-2 text-success';
                                status.textContent = 'Profile image updated.';
                            }
                            profileImageInput.value = '';
                            stopWebcam();
                        })
                        .catch(function (error) {
                            if (status) {
                                status.className = 'small mb-2 text-danger';
                                status.textContent = error.message || 'Failed to update the profile image.';
                            }
                        })
                        .finally(function () {
                            captureBtn.disabled = false;
                        });
                }, 'image/jpeg', 0.92);
            });
        }
    }
});

// Sri Lanka Provinces and Districts mapping
const sriLankaDistricts = {
    'Western Province': ['Colombo', 'Gampaha', 'Kalutara'],
    'Central Province': ['Kandy', 'Matale', 'Nuwara Eliya'],
    'Southern Province': ['Galle', 'Matara', 'Hambantota'],
    'Northern Province': ['Jaffna', 'Kilinochchi', 'Mannar', 'Mullaitivu', 'Vavuniya'],
    'Eastern Province': ['Batticaloa', 'Ampara', 'Trincomalee'],
    'North Western Province': ['Kurunegala', 'Puttalam'],
    'North Central Province': ['Anuradhapura', 'Polonnaruwa'],
    'Uva Province': ['Badulla', 'Monaragala'],
    'Sabaragamuwa Province': ['Ratnapura', 'Kegalle']
};

// Function to load districts based on selected province
function loadDistricts(province, selectedDistrict = '') {
    const districtSelect = document.getElementById('student_district');
    if (!districtSelect) {
        console.error('District select element not found!');
        return;
    }
    
    districtSelect.innerHTML = '<option value="">Select District</option>';
    
    if (province && sriLankaDistricts[province]) {
        console.log('Loading districts for province:', province, 'Selected district:', selectedDistrict);
        const normalizedSelectedDistrict = selectedDistrict ? selectedDistrict.trim() : '';
        
        sriLankaDistricts[province].forEach(function(district) {
            const option = document.createElement('option');
            option.value = district;
            option.textContent = district;
            // Case-insensitive comparison for district matching
            if (normalizedSelectedDistrict && district.toLowerCase() === normalizedSelectedDistrict.toLowerCase()) {
                option.selected = true;
                console.log('Selected district matched:', district);
            }
            districtSelect.appendChild(option);
        });
        
        // If selected district wasn't found in the list, add it as an option
        if (normalizedSelectedDistrict && !sriLankaDistricts[province].some(d => d.toLowerCase() === normalizedSelectedDistrict.toLowerCase())) {
            const option = document.createElement('option');
            option.value = normalizedSelectedDistrict;
            option.textContent = normalizedSelectedDistrict;
            option.selected = true;
            districtSelect.appendChild(option);
            console.log('Added custom district:', normalizedSelectedDistrict);
        }
    } else {
        console.warn('No districts found for province:', province);
        // If province is selected but not in our list, still try to preserve the district value
        if (selectedDistrict && selectedDistrict.trim()) {
            const option = document.createElement('option');
            option.value = selectedDistrict.trim();
            option.textContent = selectedDistrict.trim();
            option.selected = true;
            districtSelect.appendChild(option);
        }
    }
}

// Initialize Bootstrap tabs using Bootstrap's Tab API
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('#studentTabs button[data-bs-toggle="tab"]');
    tabButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            // Use Bootstrap's Tab API
            const tab = new bootstrap.Tab(button);
            tab.show();
        });
    });
    
    // Initialize province and district on page load
    const provinceSelect = document.getElementById('student_provice');
    const districtSelect = document.getElementById('student_district');
    const currentProvince = provinceSelect ? provinceSelect.value : '';
    const currentDistrict = '<?php echo htmlspecialchars($student['student_district'] ?? ''); ?>';
    
    console.log('Initializing province/district:', { currentProvince, currentDistrict });
    
    // Load districts immediately if province is selected
    if (provinceSelect && currentProvince) {
        console.log('Loading districts for province:', currentProvince);
        loadDistricts(currentProvince, currentDistrict);
    } else if (provinceSelect) {
        // Even if no province selected, ensure district dropdown has placeholder
        if (districtSelect) {
            districtSelect.innerHTML = '<option value="">Select District</option>';
        }
    }
    
    // Handle province change
    if (provinceSelect) {
        provinceSelect.addEventListener('change', function() {
            console.log('Province changed to:', this.value);
            loadDistricts(this.value);
        });
    }
    
    // Also trigger on page load to ensure districts are loaded
    // Use setTimeout to ensure DOM is fully ready
    setTimeout(function() {
        if (provinceSelect && provinceSelect.value) {
            const province = provinceSelect.value;
            const district = currentDistrict;
            console.log('Delayed load districts:', { province, district });
            loadDistricts(province, district);
        }
    }, 100);
    
    // Enrollment tab: Auto-suggest next registration number when course/year selected
    const editCourseSelect = document.getElementById('course_id');
    const editAcademicYearSelect = document.getElementById('academic_year');
    const studentIdNewInput = document.getElementById('student_id_new');
    const btnSuggestRegNumber = document.getElementById('btnSuggestRegNumber');
    
    function suggestNextRegNumber() {
        const courseId = editCourseSelect ? editCourseSelect.value : '';
        const academicYear = editAcademicYearSelect ? editAcademicYearSelect.value : '';
        if (!courseId || !academicYear || !studentIdNewInput) return;
        
        fetch('<?php echo APP_URL; ?>/students/get-last-reg-number?course_id=' + encodeURIComponent(courseId) + '&academic_year=' + encodeURIComponent(academicYear))
            .then(response => response.json())
            .then(data => {
                if (data.success && data.nextRegNumber) {
                    studentIdNewInput.value = data.nextRegNumber;
                }
            })
            .catch(err => console.error('Error fetching next reg number:', err));
    }
    
    if (editCourseSelect && editAcademicYearSelect && studentIdNewInput) {
        editCourseSelect.addEventListener('change', suggestNextRegNumber);
        editAcademicYearSelect.addEventListener('change', suggestNextRegNumber);
        if (btnSuggestRegNumber) {
            btnSuggestRegNumber.addEventListener('click', suggestNextRegNumber);
        }
    }
});
</script>
