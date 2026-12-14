<?php
/**
 * Achievements & Certifications Gallery - achievements.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';

// Enforce login
requireLogin();

// If admin visits achievements, redirect to admin analytics
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pageTitle = "Achievements & Certifications";
$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$userCertificates = [];

try {
    $certStmt = $pdo->prepare("
        SELECT c.*, s.name AS skill_name, s.description AS skill_desc, cat.name AS category_name, cat.icon AS category_icon
        FROM certificates c
        JOIN skills s ON c.skill_id = s.id
        JOIN skill_categories cat ON s.category_id = cat.id
        WHERE c.user_id = :uid
        ORDER BY c.issue_date DESC
    ");
    $certStmt->execute([':uid' => $userId]);
    $userCertificates = $certStmt->fetchAll();
} catch (PDOException $e) {
    $userCertificates = [];
}

$hasCertificates = !empty($userCertificates);
$achievementCount = count($userCertificates);

require_once 'includes/header.php';
?>

<div class="container my-5">
    <!-- Header Banner -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center card-custom p-4 mb-5">
        <div>
            <span class="badge badge-status badge-completed mb-2"><i class="fa-solid fa-award me-1"></i> Verified Portfolio</span>
            <h2 class="fw-bold mb-1">Your Earned Achievements</h2>
            <p class="text-muted small mb-0">Official platform-issued certificates verifying successful completion of skill roadmaps and final assessments.</p>
        </div>
        <div class="mt-3 mt-md-0">
            <span class="badge bg-primary text-white fs-6 px-3 py-2 rounded-pill">
                <i class="fa-solid fa-certificate me-1"></i> <?php echo $achievementCount; ?> <?php echo $achievementCount === 1 ? 'Achievement' : 'Achievements'; ?> Unlocked
            </span>
        </div>
    </div>

    <?php if ($hasCertificates): ?>
        <!-- ==================================================================== -->
        <!-- ACHIEVEMENTS GALLERY GRID                                           -->
        <!-- ==================================================================== -->
        <div class="row g-4">
            <?php foreach ($userCertificates as $cert): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-custom p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="card-icon-box" style="width: 48px; height: 48px; font-size: 1.3rem; background: var(--primary-light); color: var(--primary);">
                                <i class="fa-solid <?php echo htmlspecialchars($cert['category_icon'] ?? 'fa-award'); ?>"></i>
                            </div>
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1">
                                <i class="fa-solid fa-check me-1"></i> Verified
                            </span>
                        </div>

                        <div class="mb-3">
                            <div class="text-uppercase text-muted small fw-semibold tracking-wide mb-1">
                                <?php echo htmlspecialchars($cert['category_name']); ?>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($cert['skill_name']); ?></h4>
                            <small class="text-muted"><?php echo htmlspecialchars($cert['skill_desc'] ?? 'Competency verified through final assessment'); ?></small>
                        </div>

                        <div class="p-3 rounded-3 my-3" style="background: var(--border-color);">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Credential ID:</span>
                                <strong class="font-monospace"><?php echo htmlspecialchars($cert['certificate_id']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Issued Date:</span>
                                <strong><?php echo date('M d, Y', strtotime($cert['issue_date'])); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Final Score:</span>
                                <strong class="text-success"><?php echo (float)$cert['score']; ?>%</strong>
                            </div>
                        </div>

                        <div class="mt-auto pt-2">
                            <a href="certificate.php?id=<?php echo urlencode($cert['certificate_id']); ?>&skill=<?php echo urlencode($cert['skill_name']); ?>" 
                               class="btn btn-primary-custom w-100 py-2">
                                <i class="fa-solid fa-eye me-2"></i> Preview & Print
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- ==================================================================== -->
        <!-- EMPTY STATE (WHEN NO ACHIEVEMENTS ARE EARNED YET)                   -->
        <!-- ==================================================================== -->
        <div class="row justify-content-center my-5">
            <div class="col-md-8 text-center">
                <div class="card card-custom p-5">
                    <div class="card-icon-box mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2.2rem; background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="fa-solid fa-award"></i>
                    </div>
                    <h3 class="fw-bold mb-2">No Achievements Unlocked Yet</h3>
                    <p class="text-muted mb-4">
                        Complete your active skill roadmap milestones and pass the final competency assessment to earn your first verified certificate of completion.
                    </p>
                    <div>
                        <a href="dashboard.php" class="btn btn-primary-custom btn-lg px-4">
                            <i class="fa-solid fa-arrow-right me-2"></i> Go to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
