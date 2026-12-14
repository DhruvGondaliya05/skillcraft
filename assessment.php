<?php
/**
 * Assessment Questionnaire - assessment.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';
requireLogin();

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

    $categoryId = (int)($_GET['category_id'] ?? $_GET['category'] ?? 1);

    // Fetch category
    $catStmt = $pdo->prepare("SELECT * FROM skill_categories WHERE id = :cid LIMIT 1");
    $catStmt->execute([':cid' => $categoryId]);
    $category = $catStmt->fetch();
    if (!$category) {
        header('Location: discover-skill.php');
        exit;
    }

    // Fetch questions for this category
    $qStmt = $pdo->prepare("
        SELECT q.*, s.name AS skill_name 
        FROM assessment_questions q
        JOIN skills s ON q.skill_id = s.id
        WHERE q.category_id = :cid
        ORDER BY q.id ASC
    ");
    $qStmt->execute([':cid' => $categoryId]);
    $questions = $qStmt->fetchAll();

    if (empty($questions)) {
        setFlashMessage('info', 'No assessment questions found for this category yet.');
        header('Location: discover-skill.php');
        exit;
    }

} catch (PDOException $e) {
    header('Location: discover-skill.php');
    exit;
}

$pageTitle = "Assessment - " . $category['name'];
require_once 'includes/header.php';
?>

<div class="container my-5">
    <!-- Header -->
    <div class="text-center mb-5">
        <span class="badge badge-status badge-current mb-2">Step 2 of 3: Knowledge Evaluation</span>
        <h2 class="fw-bold"><?php echo htmlspecialchars($category['name']); ?> Assessment</h2>
        <p class="text-muted max-w-700 mx-auto">
            Rate your current familiarity with each core topic below (Scale: 1 = Don't know this, 5 = Strong mastery).
            Our diagnostic algorithm will calculate your greatest room for growth and recommend the best skill tracks.
        </p>
        <?php if (function_exists('isDemoAccount') && isDemoAccount()): ?>
            <div class="mt-3">
                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 shadow-sm" onclick="demoAutoRate()">
                    <i class="fa-solid fa-bolt me-1"></i> Demo Auto-Rate
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Questionnaire Container -->
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <form action="assessment-result.php" method="POST" id="assessmentForm" onsubmit="if (typeof showAiSynthesizer === 'function') { showAiSynthesizer({ title: 'Evaluating Diagnostic Assessment', icon: 'fa-solid fa-wand-magic-sparkles', steps: ['Evaluating domain aptitude ratings...', 'Calculating Skill Gap Index (SGI)...', 'Identifying prioritized growth tracks...', 'Generating personalized skill recommendations...'] }); }">
                <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">

                <?php foreach ($questions as $index => $q): ?>
                    <div class="card card-custom p-4 mb-4 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge w-auto fw-semibold" style="background: var(--primary-light); color: var(--primary);">
                                <i class="fa-solid fa-crosshairs me-1"></i> <?php echo htmlspecialchars($q['skill_name']); ?> Focus
                            </span>
                            <span class="text-muted small">Question <?php echo $index + 1; ?> of <?php echo count($questions); ?></span>
                        </div>

                        <h5 class="fw-bold mb-3" style="color: var(--text-main);">
                            <?php echo ($index + 1) . '. ' . htmlspecialchars($q['question_text']); ?>
                        </h5>

                        <div class="row g-2 rating-row" data-qid="<?php echo $q['id']; ?>">
                            <div class="col">
                                <div class="rating-option" onclick="selectRating(this, 'q_<?php echo $q['id']; ?>', 1)">
                                    <strong>1</strong><br><small>Don't know</small>
                                </div>
                            </div>
                            <div class="col">
                                <div class="rating-option" onclick="selectRating(this, 'q_<?php echo $q['id']; ?>', 2)">
                                    <strong>2</strong><br><small>A little</small>
                                </div>
                            </div>
                            <div class="col">
                                <div class="rating-option selected" onclick="selectRating(this, 'q_<?php echo $q['id']; ?>', 3)">
                                    <strong>3</strong><br><small>Basic</small>
                                </div>
                            </div>
                            <div class="col">
                                <div class="rating-option" onclick="selectRating(this, 'q_<?php echo $q['id']; ?>', 4)">
                                    <strong>4</strong><br><small>Good</small>
                                </div>
                            </div>
                            <div class="col">
                                <div class="rating-option" onclick="selectRating(this, 'q_<?php echo $q['id']; ?>', 5)">
                                    <strong>5</strong><br><small>Strong</small>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="answers[<?php echo $q['id']; ?>]" id="q_<?php echo $q['id']; ?>" value="3">
                    </div>
                <?php endforeach; ?>

                <!-- Actions -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
                    <a href="discover-skill.php" class="btn btn-outline-custom">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Categories
                    </a>
                    <button type="submit" class="btn btn-primary-custom btn-lg px-5">
                        <i class="fa-solid fa-chart-line me-2"></i> Submit & View Recommendations
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function selectRating(element, hiddenInputId, value) {
    const parentRow = element.closest('.rating-row');
    parentRow.querySelectorAll('.rating-option').forEach(opt => {
        opt.classList.remove('selected');
    });
    element.classList.add('selected');
    document.getElementById(hiddenInputId).value = value;
}

function demoAutoRate() {
    document.querySelectorAll('.card.card-custom').forEach((card, idx) => {
        const targetRating = (idx % 3) + 1; // 1, 2, 3 to produce varied skill gaps
        const opts = card.querySelectorAll('.rating-option');
        if (opts && opts[targetRating - 1]) {
            opts[targetRating - 1].click();
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
