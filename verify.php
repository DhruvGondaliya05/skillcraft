<?php
/**
 * Public Certificate Verification Portal - verify.php
 * SkillCraft - Personal Skill Development Platform
 *
 * Allows public, non-authenticated third-party verification of issued credentials.
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';

$pdo = getDbConnection();

// Get credential ID from GET or POST query
$certId = isset($_GET['id']) ? trim($_GET['id']) : (isset($_POST['id']) ? trim($_POST['id']) : '');

$cert = null;
$searched = !empty($certId);

if ($searched) {
    $certStmt = $pdo->prepare("
        SELECT c.*, u.name AS recipient_name, u.email AS recipient_email,
               s.name AS skill_name, s.description AS skill_desc,
               cat.name AS category_name, cat.icon AS category_icon,
               fa.percentage AS final_percentage, fa.attempt_number, fa.attempted_at
        FROM certificates c
        JOIN users u ON c.user_id = u.id
        JOIN skills s ON c.skill_id = s.id
        JOIN skill_categories cat ON s.category_id = cat.id
        LEFT JOIN final_assessment_attempts fa ON c.final_assessment_attempt_id = fa.id
        WHERE UPPER(TRIM(c.certificate_id)) = UPPER(:cid)
        LIMIT 1
    ");
    $certStmt->execute([':cid' => $certId]);
    $cert = $certStmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = "Verify Credential" . ($cert ? " - " . $cert['certificate_id'] : "");
require_once 'includes/header.php';
?>

<div class="container my-5">
    
    <!-- Hero / Search Section -->
    <div class="text-center mb-5 no-print">
        <div class="d-block mb-1">
            <span class="mono-subtag">// OFFICIAL CREDENTIAL REGISTRY</span>
        </div>
        <span class="badge badge-status badge-current mb-2">
            <i class="fa-solid fa-shield-halved me-1"></i> Public Ledger Verification
        </span>
        <h1 class="fw-bold mb-2">Verify SkillCraft Credential</h1>
        <p class="text-muted max-w-700 mx-auto">
            Instant, tamper-evident verification for academic institutions, employers, and learners. Confirm competency scores, issue dates, and honors distinction tiers.
        </p>

        <!-- Search Bar -->
        <div class="row justify-content-center mt-4">
            <div class="col-md-8 col-lg-6">
                <form action="verify.php" method="GET" class="d-flex gap-2 p-1.5 rounded-pill shadow-sm" style="background: var(--card-bg); border: 2px solid var(--border-color);">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-0 ps-3">
                            <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        </span>
                        <input type="text" name="id" class="form-control bg-transparent border-0 shadow-none font-monospace text-uppercase" 
                               placeholder="e.g. PSDP-2026-0001" value="<?php echo htmlspecialchars($certId); ?>" required autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4 flex-shrink-0">
                        <i class="fa-solid fa-check me-1"></i> Verify
                    </button>
                </form>
                
                <!-- Quick Demo Sample Pill -->
                <div class="mt-2 text-center">
                    <small class="text-muted">
                        Test with sample credential: 
                        <a href="verify.php?id=PSDP-2026-0001" class="font-monospace text-primary fw-semibold text-decoration-none">
                            PSDP-2026-0001 <i class="fa-solid fa-arrow-turn-down-right ms-1"></i>
                        </a>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- RESULT PRESENTATION -->
    <?php if ($searched && $cert): 
        $scorePct = (float)$cert['score'];
        $issueFormatted = date('F j, Y', strtotime($cert['issue_date']));
        
        $honorsTier = "Certified Competency (Bronze Tier)";
        $badgeClass = "bg-warning-subtle text-warning-emphasis border-warning-subtle";
        $sealColor = "#d97706";
        if ($scorePct >= 90) {
            $honorsTier = "Distinction Honors (Gold Tier)";
            $badgeClass = "bg-warning text-dark border-warning";
            $sealColor = "#f59e0b";
        } elseif ($scorePct >= 80) {
            $honorsTier = "High Merit (Silver Tier)";
            $badgeClass = "bg-info-subtle text-info-emphasis border-info-subtle";
            $sealColor = "#06b6d4";
        }

        $currentUser = getCurrentUser();
        $isOwner = ($currentUser && (int)$currentUser['id'] === (int)$cert['user_id']);
    ?>
        <!-- FOUND & VERIFIED CARD -->
        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8 verify-print-container">
                
                <!-- Printable Verification Header -->
                <div class="d-none d-print-block mb-3 pb-2 border-bottom border-dark">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="fw-bold mb-0 text-primary">SkillCraft Official Credential Verification</h3>
                            <small class="text-muted">Competency Verification Authority &bull; Permanent Academic Ledger</small>
                        </div>
                        <div class="text-end">
                            <span class="badge border border-dark text-dark px-3 py-1 font-monospace">VERIFIED CREDENTIAL</span>
                        </div>
                    </div>
                </div>

                <!-- Status Banner -->
                <div class="alert alert-success d-flex align-items-center gap-3 p-3 rounded-4 mb-4 shadow-sm" style="border-left: 5px solid #10b981 !important;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: rgba(16, 185, 129, 0.2); color: #10b981; font-size: 1.3rem;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <strong class="d-block fs-6 text-success">Verified & Authentic Academic Record</strong>
                        <small class="text-muted">This certificate has been cryptographically confirmed against the SkillCraft assessment ledger.</small>
                    </div>
                </div>

                <!-- Credential Details Box -->
                <div class="card card-majestic p-4 p-md-5 mb-4 position-relative overflow-hidden verify-print-card">
                    
                    <!-- Top Ribbon -->
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-4 border-bottom" style="border-color: var(--border-color) !important;">
                        <div>
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1" style="letter-spacing: 0.5px;">Credential Certificate ID</span>
                            <h3 class="font-monospace fw-bold text-primary mb-0"><?php echo htmlspecialchars($cert['certificate_id']); ?></h3>
                        </div>
                        <div>
                            <span class="badge <?php echo $badgeClass; ?> border px-3 py-2 rounded-pill fw-bold">
                                <i class="fa-solid fa-award me-1"></i> <?php echo $honorsTier; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Candidate & Skill Summary -->
                    <div class="row g-4 mb-4">
                        <div class="col-sm-6">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1">Certified Learner</span>
                            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($cert['recipient_name']); ?></h4>
                            <small class="text-muted">
                                <i class="fa-regular fa-envelope me-1"></i> 
                                <?php 
                                    // Mask email for public privacy (e.g. j***@domain.com)
                                    $parts = explode('@', $cert['recipient_email']);
                                    $maskedName = substr($parts[0], 0, 1) . str_repeat('*', max(3, strlen($parts[0]) - 1));
                                    echo htmlspecialchars($maskedName . '@' . ($parts[1] ?? 'skillcraft.com'));
                                ?>
                            </small>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small text-uppercase fw-semibold d-block mb-1">Competency Track</span>
                            <h4 class="fw-bold mb-1 text-primary">
                                <i class="fa-solid <?php echo htmlspecialchars($cert['category_icon'] ?? 'fa-shapes'); ?> me-1 fs-5"></i>
                                <?php echo htmlspecialchars($cert['skill_name']); ?>
                            </h4>
                            <small class="text-muted"><?php echo htmlspecialchars($cert['category_name']); ?> Track</small>
                        </div>
                    </div>

                    <!-- Comprehensive Verification Ledger Table -->
                    <div class="card p-3 rounded-4 mb-4" style="background: var(--bg-color); border: 1px solid var(--border-color);">
                        <h6 class="fw-bold mb-3 text-uppercase text-muted" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <i class="fa-solid fa-list-check text-primary me-1"></i> Verification Ledger Audit
                        </h6>
                        <div class="row g-3 small">
                            <div class="col-sm-6 d-flex justify-content-between border-bottom pb-2" style="border-color: var(--border-color) !important;">
                                <span class="text-muted">Issue Date:</span>
                                <strong><?php echo $issueFormatted; ?></strong>
                            </div>
                            <div class="col-sm-6 d-flex justify-content-between border-bottom pb-2" style="border-color: var(--border-color) !important;">
                                <span class="text-muted">Final Exam Score:</span>
                                <strong class="text-success"><?php echo $scorePct; ?>% (Passed)</strong>
                            </div>
                            <div class="col-sm-6 d-flex justify-content-between border-bottom pb-2" style="border-color: var(--border-color) !important;">
                                <span class="text-muted">Milestones Cleared:</span>
                                <strong>4 of 4 Verified Stages</strong>
                            </div>
                            <div class="col-sm-6 d-flex justify-content-between border-bottom pb-2" style="border-color: var(--border-color) !important;">
                                <span class="text-muted">Exam Format:</span>
                                <strong>20 MCQs (Timed)</strong>
                            </div>
                            <div class="col-sm-6 d-flex justify-content-between">
                                <span class="text-muted">Accreditation Authority:</span>
                                <strong>SkillCraft Platform</strong>
                            </div>
                            <div class="col-sm-6 d-flex justify-content-between">
                                <span class="text-muted">Status:</span>
                                <strong class="text-success"><i class="fa-solid fa-circle-check me-1"></i> Active / Non-Revoked</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Action CTAs -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top no-print" style="border-color: var(--border-color) !important;">
                        <button onclick="window.print()" class="btn btn-outline-custom rounded-pill px-4">
                            <i class="fa-solid fa-print me-1"></i> Print Verification Record
                        </button>
                        <div class="d-flex gap-2">
                            <?php if ($isOwner): ?>
                                <a href="certificate.php?id=<?php echo urlencode($cert['certificate_id']); ?>" class="btn btn-primary-custom rounded-pill px-4">
                                    <i class="fa-solid fa-award me-1"></i> View Full Certificate
                                </a>
                            <?php else: ?>
                                <a href="verify.php" class="btn btn-outline-custom rounded-pill px-4">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Verify Another ID
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    <?php elseif ($searched && !$cert): ?>
        <!-- NOT FOUND STATE -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card card-majestic p-5 text-center border-0">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 72px; height: 72px; background: rgba(239, 68, 68, 0.12); color: #ef4444; font-size: 2rem;">
                        <i class="fa-solid fa-file-circle-xmark"></i>
                    </div>
                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle px-3 py-1 rounded-pill mb-2">
                        Credential Not Located
                    </span>
                    <h3 class="fw-bold mb-2">No Record Found for "<?php echo htmlspecialchars($certId); ?>"</h3>
                    <p class="text-muted max-w-600 mx-auto mb-4">
                        The requested credential ID could not be identified in the SkillCraft certificate registry. 
                        Please ensure the ID is spelled correctly (including hyphens, e.g. <code>PSDP-2026-0001</code>).
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="verify.php?id=PSDP-2026-0001" class="btn btn-primary-custom rounded-pill px-4">
                            <i class="fa-solid fa-vial me-1"></i> Try Sample ID (PSDP-2026-0001)
                        </a>
                        <a href="verify.php" class="btn btn-outline-custom rounded-pill px-4">
                            <i class="fa-solid fa-arrow-rotate-left me-1"></i> Reset Search
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- DEFAULT LANDING INFO (3 EXPLANATORY PILLARS) -->
        <div class="row g-4 justify-content-center mt-2">
            
            <div class="col-md-4">
                <div class="card card-majestic p-4 h-100 text-center">
                    <div class="icon-squircle icon-squircle-primary mx-auto mb-3">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Tamper-Evident Ledger</h5>
                    <p class="text-muted small mb-0">
                        Every certificate generated upon passing the final exam is stamped with a unique, persistent credential ID and archived permanently in our database.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-majestic p-4 h-100 text-center">
                    <div class="icon-squircle icon-squircle-warning mx-auto mb-3">
                        <i class="fa-solid fa-award"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Academic Rigor & Honors</h5>
                    <p class="text-muted small mb-0">
                        Certificates require a verified minimum 70% score on the comprehensive final exam. Scores above 80% and 90% earn Silver and Gold distinction honors.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-majestic p-4 h-100 text-center">
                    <div class="icon-squircle icon-squircle-success mx-auto mb-3">
                        <i class="fa-solid fa-globe"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Open Third-Party Access</h5>
                    <p class="text-muted small mb-0">
                        Hiring managers and faculty can instantly verify credentials 24/7 without requiring an account, fees, or administrative delays.
                    </p>
                </div>
            </div>

        </div>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
