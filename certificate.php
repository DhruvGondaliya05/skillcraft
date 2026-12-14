<?php
/**
 * Authentic Printable Certificate of Completion - certificate.php
 * SkillCraft - Personal Skill Development Platform (Phase 6)
 */
require_once 'includes/auth.php';
requireLogin();

$pdo = getDbConnection();
$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];

// Retrieve Certificate ID from query string
$certId = isset($_GET['id']) ? trim($_GET['id']) : '';

// If no certificate ID provided, locate the user's latest certificate
if (empty($certId)) {
    $latestStmt = $pdo->prepare("SELECT certificate_id FROM certificates WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
    $latestStmt->execute([':uid' => $userId]);
    $latest = $latestStmt->fetch(PDO::FETCH_ASSOC);
    if ($latest) {
        $certId = $latest['certificate_id'];
    }
}

// Fetch authentic certificate record from database
$cert = null;
if (!empty($certId)) {
    $certStmt = $pdo->prepare("
        SELECT c.*, u.name AS recipient_name, u.email AS recipient_email,
               s.name AS skill_name, s.description AS skill_desc,
               cat.name AS category_name, cat.icon AS category_icon,
               fa.percentage AS final_percentage, fa.attempt_number
        FROM certificates c
        JOIN users u ON c.user_id = u.id
        JOIN skills s ON c.skill_id = s.id
        JOIN skill_categories cat ON s.category_id = cat.id
        LEFT JOIN final_assessment_attempts fa ON c.final_assessment_attempt_id = fa.id
        WHERE c.certificate_id = :cid
        LIMIT 1
    ");
    $certStmt->execute([':cid' => $certId]);
    $cert = $certStmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = "Certificate of Completion" . ($cert ? " - " . $cert['certificate_id'] : "");
require_once 'includes/header.php';
?>

<div class="container my-5">
    <?php if ($cert): 
        $scorePct = (float)$cert['score'];
        $issueFormatted = date('F j, Y', strtotime($cert['issue_date']));
        
        $honorsTier = "Certified Competency (Bronze)";
        $sealGradient = "linear-gradient(135deg, #d97706, #b45309)";
        if ($scorePct >= 90) {
            $honorsTier = "Distinction Honors (Gold Tier)";
            $sealGradient = "linear-gradient(135deg, #f59e0b, #d97706)";
        } elseif ($scorePct >= 80) {
            $honorsTier = "High Merit (Silver Tier)";
            $sealGradient = "linear-gradient(135deg, #06b6d4, #0284c7)";
        }
    ?>
        <!-- Action Bar (Hidden during Print) -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
            <div class="d-flex align-items-center gap-2">
                <a href="achievements.php" class="btn btn-outline-custom btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Achievements
                </a>
                <a href="dashboard.php" class="btn btn-outline-custom btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="verify.php?id=<?php echo urlencode($cert['certificate_id']); ?>" target="_blank" class="btn btn-outline-custom btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-shield-halved me-1 text-success"></i> Public Verification Portal
                </a>
                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2 rounded-pill">
                    <i class="fa-solid fa-circle-check me-1"></i> Digitally Verified
                </span>
                <button onclick="window.print()" class="btn btn-primary-custom btn-sm rounded-pill px-4 shadow-sm">
                    <i class="fa-solid fa-print me-1"></i> Print / Save as PDF
                </button>
            </div>
        </div>

        <!-- Printable Certificate Canvas Area -->
        <div class="printable-area">
            <div class="certificate-container position-relative overflow-hidden">
                
                <!-- Watermark Background -->
                <div class="certificate-watermark">SKILLCRAFT</div>

                <!-- Platform Header & Crest -->
                <div class="mb-4">
                    <div class="text-uppercase tracking-wider fw-bold text-primary mb-1" style="font-size: 1.15rem; letter-spacing: 2px;">
                        <i class="fa-solid fa-shapes me-2"></i> SkillCraft
                    </div>
                    <small class="text-muted text-uppercase fw-semibold d-block" style="letter-spacing: 1.5px; font-size: 0.78rem;">
                        Personal Skill Development Platform &bull; Competency Verification Authority
                    </small>
                    <h1 class="certificate-title mt-3 mb-1">Certificate of Completion</h1>
                    <div class="d-inline-flex align-items-center gap-2 mt-1">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill small fw-bold">
                            <i class="fa-solid fa-award me-1"></i> <?php echo htmlspecialchars($honorsTier); ?>
                        </span>
                    </div>
                </div>

                <p class="text-muted fs-6 mb-3">This verified diploma is proudly awarded to</p>

                <!-- Recipient Learner Name -->
                <h2 class="fw-bold recipient-name display-5 mb-3 border-bottom border-2 border-primary d-inline-block pb-2 px-5" style="color: #0f172a !important;">
                    <?php echo htmlspecialchars($cert['recipient_name']); ?>
                </h2>

                <p class="text-muted fs-6 mt-3 mb-4 max-w-600 mx-auto" style="line-height: 1.7;">
                    for demonstrating verified competency, completing all 4 structured milestone stages, 
                    and successfully passing the comprehensive final assessment for
                </p>

                <!-- Certified Skill Track Name -->
                <div class="mb-4">
                    <span class="text-muted small text-uppercase fw-bold d-block mb-1" style="letter-spacing: 1px;">
                        <i class="fa-solid <?php echo htmlspecialchars($cert['category_icon'] ?? 'fa-shapes'); ?> text-primary me-1"></i>
                        <?php echo htmlspecialchars($cert['category_name']); ?>
                    </span>
                    <h3 class="fw-bold text-primary mb-1 display-6" style="font-size: 2.1rem;">
                        <?php echo htmlspecialchars($cert['skill_name']); ?>
                    </h3>
                </div>

                <!-- Golden/Cyan Seal Badge -->
                <div class="certificate-seal" style="background: <?php echo $sealGradient; ?>;">
                    <i class="fa-solid fa-award"></i>
                </div>

                <!-- Detailed Audit Row -->
                <div class="row justify-content-center mt-4 pt-3 border-top g-4" style="border-color: #cbd5e1 !important;">
                    <div class="col-4">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Credential ID</small>
                        <a href="verify.php?id=<?php echo urlencode($cert['certificate_id']); ?>" target="_blank" class="font-monospace fs-6 text-decoration-none fw-bold" style="color: #0f172a !important;" title="Click to verify online">
                            <?php echo htmlspecialchars($cert['certificate_id']); ?> <i class="fa-solid fa-arrow-up-right-from-square small text-primary" style="font-size: 0.7rem;"></i>
                        </a>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Date of Issue</small>
                        <strong class="fs-6" style="color: #0f172a !important;"><?php echo $issueFormatted; ?></strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Verified Score</small>
                        <strong class="fs-6 text-success"><?php echo $scorePct; ?>% (Passed)</strong>
                    </div>
                </div>

                <!-- Legal / Academic Verification Statement -->
                <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center" style="border-color: #f1f5f9 !important;">
                    <small class="text-muted fst-italic" style="font-size: 0.76rem;">
                        Verified by the SkillCraft Automated Assessment Engine &bull; Valid permanent academic record &bull; Document PSDP-VERIFIED
                    </small>
                    <small class="text-muted" style="font-size: 0.76rem;">
                        Online Registry: <a href="verify.php?id=<?php echo urlencode($cert['certificate_id']); ?>" target="_blank" class="fw-semibold text-primary">verify.php?id=<?php echo htmlspecialchars($cert['certificate_id']); ?></a>
                    </small>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- EMPTY / NOT FOUND STATE -->
        <div class="row justify-content-center my-5">
            <div class="col-md-8 text-center">
                <div class="card card-custom p-5">
                    <div class="card-icon-box mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2.2rem; background: rgba(239, 68, 68, 0.12); color: #ef4444;">
                        <i class="fa-solid fa-file-circle-xmark"></i>
                    </div>
                    <h3 class="fw-bold mb-2">Certificate Not Found</h3>
                    <p class="text-muted mb-4">
                        The requested credential <strong><?php echo htmlspecialchars($certId); ?></strong> could not be located in the verification ledger.
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="achievements.php" class="btn btn-primary-custom px-4 py-2">
                            <i class="fa-solid fa-award me-2"></i> View My Achievements
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-custom px-4 py-2">
                            <i class="fa-solid fa-gauge-high me-2"></i> Return to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
