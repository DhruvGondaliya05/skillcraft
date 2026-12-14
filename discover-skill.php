<?php
/**
 * Discover Skill - Category Selection - discover-skill.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';
requireLogin();

$pageTitle = "Discover Skill - Select Category";
$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];

// Check if user already has an active skill journey
try {
    $activeStmt = $pdo->prepare("
        SELECT j.id, s.name AS skill_name 
        FROM user_skill_journeys j 
        JOIN skills s ON j.skill_id = s.id 
        WHERE j.user_id = :uid AND j.status = 'active' 
        LIMIT 1
    ");
    $activeStmt->execute([':uid' => $userId]);
    $activeJourney = $activeStmt->fetch();
    if ($activeJourney) {
        setFlashMessage('warning', 'You already have an active skill track (' . $activeJourney['skill_name'] . '). Complete it or certify before starting a new one.');
        header('Location: dashboard.php');
        exit;
    }

    // Fetch categories with skill count
    $catStmt = $pdo->query("
        SELECT c.*, COUNT(s.id) AS total_skills
        FROM skill_categories c
        LEFT JOIN skills s ON c.id = s.category_id
        GROUP BY c.id, c.name, c.description, c.icon
        ORDER BY c.id ASC
    ");
    $categories = $catStmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <!-- Header -->
    <div class="text-center mb-5">
        <span class="badge badge-status badge-current mb-2">Step 1 of 3: Domain Selection</span>
        <h2 class="fw-bold">Select a Skill Category</h2>
        <p class="text-muted">Choose a career domain to evaluate your current familiarity and discover tailored skill focus recommendations.</p>
    </div>

    <!-- Category Grid -->
    <div class="row g-4 justify-content-center">
        <?php foreach ($categories as $cat): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 p-4 text-center d-flex flex-column">
                    <div class="card-icon-box mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.6rem; background: var(--primary-light); color: var(--primary);">
                        <i class="fa-solid <?php echo htmlspecialchars($cat['icon'] ?? 'fa-folder'); ?>"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($cat['name']); ?></h5>
                    <p class="text-muted small mb-4">
                        <?php echo htmlspecialchars($cat['description']); ?>
                    </p>
                    <div class="mt-auto pt-2 border-top" style="border-color: var(--border-color) !important;">
                        <div class="d-flex justify-content-between align-items-center mb-3 text-muted small">
                            <span><i class="fa-solid fa-shapes me-1"></i> <?php echo (int)$cat['total_skills']; ?> Skills in Domain</span>
                            <span><i class="fa-regular fa-clock me-1"></i> ~2 min test</span>
                        </div>
                        <a href="assessment.php?category_id=<?php echo (int)$cat['id']; ?>" class="btn btn-outline-custom w-100 py-2">
                            Start Evaluation <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Alternative Path Callout -->
    <div class="card card-custom p-4 mt-5 text-center bg-light">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="text-md-start">
                <h6 class="fw-bold mb-1"><i class="fa-solid fa-compass text-primary me-2"></i> Already know exactly what you want to learn?</h6>
                <p class="text-muted small mb-0">Skip the discovery questionnaire and explore our entire catalog directly.</p>
            </div>
            <a href="manual-select.php" class="btn btn-primary-custom px-4">
                Browse Full Skill Catalog <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
