<?php
/**
 * Assessment Result Page - assessment-result.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Computes the Skill Gap index (5.0 - score) to find the skills with
 * the highest room for development and provides starting proficiency level selection.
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
} catch (PDOException $e) {}

$recommendations = [];
$categoryName = "Selected Category";

// Case 1: Form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_id'], $_POST['answers'])) {
    $categoryId = (int)$_POST['category_id'];
    $answers = (array)$_POST['answers'];

    try {
        // 1. Create Assessment Attempt
        $attemptStmt = $pdo->prepare("
            INSERT INTO assessment_attempts (user_id, category_id, started_at, completed_at, status)
            VALUES (:uid, :cid, NOW() - INTERVAL 2 MINUTE, NOW(), 'completed')
        ");
        $attemptStmt->execute([':uid' => $userId, ':cid' => $categoryId]);
        $attemptId = (int)$pdo->lastInsertId();

        // 2. Insert individual answers
        $ansStmt = $pdo->prepare("
            INSERT INTO assessment_answers (assessment_attempt_id, question_id, score_value)
            VALUES (:aid, :qid, :val)
        ");
        foreach ($answers as $qid => $val) {
            $val = max(1, min(5, (int)$val)); // enforce 1-5 bounds
            $ansStmt->execute([
                ':aid' => $attemptId,
                ':qid' => (int)$qid,
                ':val' => $val
            ]);
        }

        // 3. Calculate Skill Gap Index & Rank Top 3 Skills
        $rankStmt = $pdo->prepare("
            SELECT 
                q.skill_id, 
                s.name AS skill_name, 
                s.description AS skill_desc, 
                s.difficulty AS skill_difficulty,
                c.name AS category_name,
                ROUND(AVG(a.score_value), 1) AS avg_score,
                ROUND(5.0 - AVG(a.score_value), 1) AS skill_gap
            FROM assessment_answers a
            JOIN assessment_questions q ON a.question_id = q.id
            JOIN skills s ON q.skill_id = s.id
            JOIN skill_categories c ON s.category_id = c.id
            WHERE a.assessment_attempt_id = :aid
            GROUP BY q.skill_id, s.name, s.description, s.difficulty, c.name
            ORDER BY skill_gap DESC, avg_score ASC
            LIMIT 3
        ");
        $rankStmt->execute([':aid' => $attemptId]);
        $recommendations = $rankStmt->fetchAll();

        // 4. Save recommendations into skill_recommendations table
        $recInsertStmt = $pdo->prepare("
            INSERT INTO skill_recommendations (assessment_attempt_id, skill_id, score, recommendation_rank)
            VALUES (:aid, :sid, :score, :rank)
        ");
        foreach ($recommendations as $index => $rec) {
            $recInsertStmt->execute([
                ':aid'   => $attemptId,
                ':sid'   => $rec['skill_id'],
                ':score' => $rec['avg_score'],
                ':rank'  => $index + 1
            ]);
            if ($index === 0) {
                $categoryName = $rec['category_name'];
            }
        }

    } catch (PDOException $e) {
        $recommendations = [];
    }

} else {
    // Case 2: Accessed via GET - retrieve latest recommendations for this user
    try {
        $latestStmt = $pdo->prepare("
            SELECT r.recommendation_rank, r.score AS avg_score, s.id AS skill_id, s.name AS skill_name, s.description AS skill_desc, c.name AS category_name,
                   ROUND(5.0 - r.score, 1) AS skill_gap
            FROM skill_recommendations r
            JOIN assessment_attempts a ON r.assessment_attempt_id = a.id
            JOIN skills s ON r.skill_id = s.id
            JOIN skill_categories c ON s.category_id = c.id
            WHERE a.user_id = :uid
            ORDER BY a.completed_at DESC, r.recommendation_rank ASC
            LIMIT 3
        ");
        $latestStmt->execute([':uid' => $userId]);
        $recommendations = $latestStmt->fetchAll();

        if (!empty($recommendations)) {
            $categoryName = $recommendations[0]['category_name'];
        } else {
            header('Location: discover-skill.php');
            exit;
        }
    } catch (PDOException $e) {
        header('Location: discover-skill.php');
        exit;
    }
}

$pageTitle = "Assessment Recommendations";
require_once 'includes/header.php';
?>

<div class="container my-5">
    <!-- Header -->
    <div class="text-center mb-5">
        <span class="badge badge-status badge-completed mb-2"><i class="fa-solid fa-check me-1"></i> Step 3 of 3: Personalized Recommendations</span>
        <h2 class="fw-bold">Your Recommended Skill Focus</h2>
        <p class="text-muted max-w-700 mx-auto">
            Based on your <?php echo htmlspecialchars($categoryName); ?> assessment, our diagnostic algorithm identified the skills with your 
            <strong>highest room for development</strong>. Select a track and your starting level to initiate your roadmap.
        </p>
    </div>

    <!-- Recommendations Grid -->
    <div class="row g-4 justify-content-center mb-5">
        <?php foreach ($recommendations as $index => $rec): ?>
            <?php 
            $rank = $index + 1;
            $borderColor = $rank === 1 ? 'border-primary' : ($rank === 2 ? 'border-warning' : 'border-info');
            $badgeBg = $rank === 1 ? 'bg-primary' : ($rank === 2 ? 'bg-warning text-dark' : 'bg-info');
            $gapText = $rec['avg_score'] <= 2.0 ? 'High Growth Room' : ($rec['avg_score'] <= 3.5 ? 'Moderate Gap' : 'Advanced Extension');
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 p-4 border-top border-4 <?php echo $borderColor; ?> d-flex flex-column shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge <?php echo $badgeBg; ?> text-white fw-bold px-2 py-1">
                            Rank #<?php echo $rank; ?> Priority
                        </span>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border">
                            Current Score: <?php echo $rec['avg_score']; ?> / 5.0
                        </span>
                    </div>

                    <h4 class="fw-bold mb-2"><?php echo htmlspecialchars($rec['skill_name']); ?></h4>
                    <p class="text-muted small mb-3">
                        <?php echo htmlspecialchars($rec['skill_desc']); ?>
                    </p>

                    <!-- Diagnostic Insight -->
                    <div class="p-3 rounded-3 mb-4 mt-auto" style="background: var(--border-color);">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Diagnostic Insight:</span>
                            <strong class="text-primary"><?php echo $gapText; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Category:</span>
                            <span><?php echo htmlspecialchars($rec['category_name']); ?></span>
                        </div>
                    </div>

                    <!-- Button triggering proficiency modal -->
                    <button type="button" class="btn btn-primary-custom w-100 py-2" 
                            onclick="openProficiencyModal(<?php echo (int)$rec['skill_id']; ?>, '<?php echo htmlspecialchars(addslashes($rec['skill_name'])); ?>')">
                        <i class="fa-solid fa-play me-2"></i> Select This Skill
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- 3-Layer Safety Net Section (Faculty Proof) -->
    <div class="card card-custom p-4 text-center bg-light border">
        <h5 class="fw-bold mb-2"><i class="fa-solid fa-shield-halved text-primary me-2"></i> Didn't find what you were looking for?</h5>
        <p class="text-muted small mb-3 max-w-600 mx-auto">
            You are never locked into assessment suggestions. You can retake the evaluation in another category or directly explore our entire skill catalog.
        </p>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
            <a href="discover-skill.php" class="btn btn-outline-custom">
                <i class="fa-solid fa-arrow-rotate-left me-1"></i> Retake in Another Category
            </a>
            <a href="manual-select.php?filter=trending" class="btn btn-outline-custom">
                <i class="fa-solid fa-fire text-warning me-1"></i> Explore Trending Skills
            </a>
            <a href="manual-select.php" class="btn btn-primary-custom">
                <i class="fa-solid fa-book-open me-1"></i> Browse Full Skill Catalog
            </a>
        </div>
    </div>
</div>

<!-- Starting Proficiency Level Selection Modal -->
<div class="modal fade" id="proficiencyModal" tabindex="-1" aria-labelledby="proficiencyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="proficiencyModalLabel">
                    <i class="fa-solid fa-sliders text-primary me-2"></i> Select Starting Proficiency
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="enroll-skill.php" method="POST" onsubmit="if (typeof showAiSynthesizer === 'function') { showAiSynthesizer({ title: 'Synthesizing Your Skill Roadmap', icon: 'fa-solid fa-brain', steps: ['Enrolling in chosen competency track...', 'Calibrating milestones to proficiency tier...', 'Querying Google Gemini AI for customized masterclasses...', 'Structuring study units and tasks...', 'Finalizing your learning trajectory...'] }); }">
                <input type="hidden" name="skill_id" id="modalSkillId" value="">
                <input type="hidden" name="source" value="assessment">

                <div class="modal-body pt-2">
                    <p class="text-muted small mb-3">
                        How much prior experience do you have with <strong id="modalSkillNameText" class="text-primary"></strong>?
                        This will personalize the tone, depth, and tasks in your roadmap.
                    </p>

                    <div class="d-flex flex-column gap-2 mb-3">
                        <!-- Option 1: Beginner -->
                        <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer proficiency-option selected" style="border-color: var(--border-color) !important;">
                            <input type="radio" name="current_level" value="Beginner" class="mt-1" checked onchange="updateModalRadio(this)">
                            <div>
                                <strong class="d-block text-success"><i class="fa-solid fa-seedling me-1"></i> Beginner</strong>
                                <small class="text-muted">I am completely new. Teach me fundamentals, syntax, and basic concepts from scratch.</small>
                            </div>
                        </label>

                        <!-- Option 2: Intermediate -->
                        <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer proficiency-option" style="border-color: var(--border-color) !important;">
                            <input type="radio" name="current_level" value="Intermediate" class="mt-1" onchange="updateModalRadio(this)">
                            <div>
                                <strong class="d-block text-warning"><i class="fa-solid fa-cubes me-1"></i> Intermediate</strong>
                                <small class="text-muted">I know basic syntax. Focus on modular design, practical projects, and best practices.</small>
                            </div>
                        </label>

                        <!-- Option 3: Advanced -->
                        <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer proficiency-option" style="border-color: var(--border-color) !important;">
                            <input type="radio" name="current_level" value="Advanced" class="mt-1" onchange="updateModalRadio(this)">
                            <div>
                                <strong class="d-block text-danger"><i class="fa-solid fa-bolt me-1"></i> Advanced</strong>
                                <small class="text-muted">I have working knowledge. Focus on optimization, architecture, and complex challenges.</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="fa-solid fa-rocket me-1"></i> Start Learning Journey
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openProficiencyModal(skillId, skillName) {
    document.getElementById('modalSkillId').value = skillId;
    document.getElementById('modalSkillNameText').textContent = skillName;
    const modal = new bootstrap.Modal(document.getElementById('proficiencyModal'));
    modal.show();
}

function updateModalRadio(radioEl) {
    document.querySelectorAll('.proficiency-option').forEach(el => el.classList.remove('selected', 'bg-light'));
    radioEl.closest('.proficiency-option').classList.add('selected', 'bg-light');
}
</script>

<?php require_once 'includes/footer.php'; ?>
