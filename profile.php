<?php
/**
 * User Profile Page - profile.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';

// Enforce login
requireLogin();

// If admin visits profile, redirect to admin analytics
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pageTitle = "My Profile";
$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];
$pdo = getDbConnection();

// Fetch user data
$stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = :uid LIMIT 1");
$stmt->execute([':uid' => $userId]);
$user = $stmt->fetch() ?: $currentUser;

// Fetch active skill track
$activeJourney = null;
try {
    $journeyStmt = $pdo->prepare("
        SELECT j.*, s.name AS skill_name, c.name AS category_name
        FROM user_skill_journeys j
        JOIN skills s ON j.skill_id = s.id
        JOIN skill_categories c ON s.category_id = c.id
        WHERE j.user_id = :uid AND j.status = 'active'
        LIMIT 1
    ");
    $journeyStmt->execute([':uid' => $userId]);
    $activeJourney = $journeyStmt->fetch();
} catch (PDOException $e) {}

// Fetch user certificates
$certificates = [];
try {
    $certStmt = $pdo->prepare("
        SELECT c.*, s.name AS skill_name
        FROM certificates c
        JOIN skills s ON c.skill_id = s.id
        WHERE c.user_id = :uid
        ORDER BY c.issue_date DESC
    ");
    $certStmt->execute([':uid' => $userId]);
    $certificates = $certStmt->fetchAll();
} catch (PDOException $e) {}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Profile Overview Card -->
            <div class="card card-custom p-4 p-md-5 mb-4 text-center">
                <div class="card-icon-box mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2.2rem; background: var(--primary-light); color: var(--primary);">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <h2 class="fw-bold mb-1"><?php echo htmlspecialchars($user['name']); ?></h2>
                <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>

                <div class="d-flex justify-content-center gap-2 mb-2">
                    <span class="badge bg-primary text-white px-3 py-2">
                        <i class="fa-solid fa-graduation-cap me-1"></i> Learner
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-2">
                        <i class="fa-regular fa-calendar me-1"></i> Member Since <?php echo date('M Y', strtotime($user['created_at'] ?? 'now')); ?>
                    </span>
                </div>
            </div>

            <!-- Active Journey & Certificates Grid -->
            <div class="row g-4">
                <!-- Active Track -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100 d-flex flex-column">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-compass text-primary me-2"></i> Current Track</h5>
                        <?php if ($activeJourney): ?>
                            <strong class="fs-5"><?php echo htmlspecialchars($activeJourney['skill_name']); ?></strong>
                            <p class="text-muted small mb-3">Domain: <?php echo htmlspecialchars($activeJourney['category_name']); ?></p>
                            <a href="dashboard.php" class="btn btn-outline-custom btn-sm w-100 mt-auto">
                                <i class="fa-solid fa-gauge-high me-1"></i> Go to Dashboard
                            </a>
                        <?php else: ?>
                            <p class="text-muted small mb-3">No active skill journey currently in progress.</p>
                            <a href="choose-skill.php" class="btn btn-primary-custom btn-sm w-100 mt-auto">
                                <i class="fa-solid fa-plus me-1"></i> Choose a Skill
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Earned Certificates -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="fa-solid fa-award text-success me-2"></i> Earned Certificates</h5>
                            <span class="badge bg-success text-white"><?php echo count($certificates); ?></span>
                        </div>

                        <?php if (!empty($certificates)): ?>
                            <div class="mb-3">
                                <?php foreach (array_slice($certificates, 0, 2) as $cert): ?>
                                    <div class="border rounded p-2 d-flex align-items-center justify-content-between mb-2" style="border-color: var(--border-color) !important;">
                                        <div>
                                            <strong class="d-block small"><?php echo htmlspecialchars($cert['skill_name']); ?></strong>
                                            <small class="text-muted font-monospace"><?php echo htmlspecialchars($cert['certificate_id']); ?></small>
                                        </div>
                                        <a href="certificate.php?id=<?php echo urlencode($cert['certificate_id']); ?>&skill=<?php echo urlencode($cert['skill_name']); ?>" 
                                           class="btn btn-sm btn-outline-custom">View</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <a href="achievements.php" class="btn btn-outline-custom btn-sm w-100 mt-auto">
                                <i class="fa-solid fa-trophy me-1"></i> View All Achievements
                            </a>
                        <?php else: ?>
                            <p class="text-muted small mb-3">You haven't earned any certificates yet. Complete a skill roadmap to unlock verified credentials.</p>
                            <a href="dashboard.php" class="btn btn-outline-custom btn-sm w-100 mt-auto">
                                <i class="fa-solid fa-arrow-right me-1"></i> View Progress
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
