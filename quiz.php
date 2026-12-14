<?php
/**
 * Milestone Quiz Page - quiz.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Phase 5: Interactive Milestone Quiz & Progression Engine
 * - Dynamic 10-question evaluation powered by Google Gemini 3.1 Flash Lite with local fallback
 * - Smart database caching in milestone_quiz_questions (0ms repeat visits)
 * - Strict server-side grading (Passing threshold: 70%, 7/10 correct)
 * - Automatic milestone unlocking (marks current complete, unlocks next milestone)
 * - Comprehensive question-by-question review with AI explanations on pass/fail
 * - Unlimited retries with attempt history tracking
 */

require_once 'includes/auth.php';
require_once 'includes/gemini.php';

// Enforce login
requireLogin();

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$milestoneId = (int)($_GET['milestone'] ?? $_POST['milestone_id'] ?? 0);

// If no milestone ID provided, resolve the user's active journey current milestone
if ($milestoneId <= 0) {
    $findStmt = $pdo->prepare("
        SELECT rm.id 
        FROM user_skill_journeys j
        JOIN roadmaps r ON r.user_skill_journey_id = j.id
        JOIN roadmap_milestones rm ON rm.roadmap_id = r.id
        WHERE j.user_id = :uid AND j.status = 'active'
        ORDER BY r.id DESC, CASE WHEN rm.status = 'current' THEN 1 WHEN rm.status = 'completed' THEN 2 ELSE 3 END, rm.sequence_no ASC
        LIMIT 1
    ");
    $findStmt->execute([':uid' => $userId]);
    $milestoneId = (int)$findStmt->fetchColumn();
}

if ($milestoneId <= 0) {
    setFlashMessage('warning', 'Please select a skill to begin learning and taking quizzes.');
    header('Location: dashboard.php');
    exit;
}

// Fetch milestone details and verify user ownership
$mStmt = $pdo->prepare("
    SELECT rm.*, r.title AS roadmap_title, r.id AS roadmap_id, s.name AS skill_name, s.id AS skill_id,
           c.name AS category_name, j.current_level, j.id AS journey_id, mt.id AS template_id
    FROM roadmap_milestones rm
    JOIN roadmaps r ON rm.roadmap_id = r.id
    JOIN user_skill_journeys j ON r.user_skill_journey_id = j.id
    JOIN skills s ON j.skill_id = s.id
    JOIN skill_categories c ON s.category_id = c.id
    JOIN milestone_templates mt ON rm.milestone_template_id = mt.id
    WHERE rm.id = :mid AND j.user_id = :uid
    LIMIT 1
");
$mStmt->execute([':mid' => $milestoneId, ':uid' => $userId]);
$milestone = $mStmt->fetch(PDO::FETCH_ASSOC);

if (!$milestone) {
    setFlashMessage('error', 'Milestone not found or access denied.');
    header('Location: dashboard.php?tab=roadmap');
    exit;
}

// Guard: Milestone must not be locked
if ($milestone['status'] === 'locked') {
    $prevSeq = max(1, (int)$milestone['sequence_no'] - 1);
    setFlashMessage('warning', "Milestone {$milestone['sequence_no']} is locked. Please pass Milestone {$prevSeq} quiz (&ge; 70%) to unlock this stage.");
    header('Location: dashboard.php?tab=roadmap');
    exit;
}

// Fetch or generate the 10 questions for this milestone template
$questions = generateMilestoneQuizQuestions(
    $milestone['skill_name'],
    $milestone['category_name'],
    $milestone['title'],
    $milestone['goal'],
    $milestone['current_level'],
    $milestone['template_id'],
    $pdo
);

$totalQuestions = count($questions);
$showResult = false;
$resultData = null;

// ============================================================================
// HANDLE QUIZ SUBMISSION (POST)
// ============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['submit_quiz'])) {
    // 1. Calculate attempt number for this milestone
    $attCountStmt = $pdo->prepare("
        SELECT COUNT(*) FROM milestone_quiz_attempts 
        WHERE user_id = :uid AND roadmap_milestone_id = :mid
    ");
    $attCountStmt->execute([':uid' => $userId, ':mid' => $milestoneId]);
    $attemptNumber = (int)$attCountStmt->fetchColumn() + 1;

    // 2. Evaluate submitted answers against correct answer keys
    $score = 0;
    $answersBreakdown = [];

    foreach ($questions as $q) {
        $qid = (int)$q['id'];
        $submittedAns = strtoupper(trim($_POST['q_' . $qid] ?? ''));
        $correctAns = strtoupper(trim($q['correct_answer']));
        $isCorrect = (!empty($submittedAns) && $submittedAns === $correctAns) ? 1 : 0;

        if ($isCorrect) {
            $score++;
        }

        $answersBreakdown[] = [
            'question_id'     => $qid,
            'question_text'   => $q['question_text'],
            'selected_answer' => $submittedAns,
            'correct_answer'  => $correctAns,
            'is_correct'      => $isCorrect,
            'option_a'        => $q['option_a'],
            'option_b'        => $q['option_b'],
            'option_c'        => $q['option_c'],
            'option_d'        => $q['option_d'],
            'explanation'     => $q['explanation']
        ];
    }

    $percentage = ($totalQuestions > 0) ? round(($score / $totalQuestions) * 100, 1) : 0;
    $passed = ($percentage >= 70.0) ? 1 : 0;

    // 3. Persist attempt record
    $insAttemptStmt = $pdo->prepare("
        INSERT INTO milestone_quiz_attempts (user_id, roadmap_milestone_id, score, percentage, passed, attempt_number, attempted_at)
        VALUES (:uid, :mid, :score, :pct, :passed, :att_no, NOW())
    ");
    $insAttemptStmt->execute([
        ':uid'     => $userId,
        ':mid'     => $milestoneId,
        ':score'   => $score,
        ':pct'     => $percentage,
        ':passed'  => $passed,
        ':att_no'  => $attemptNumber
    ]);
    $attemptId = (int)$pdo->lastInsertId();

    // 4. Persist question-by-question breakdown
    $insAnsStmt = $pdo->prepare("
        INSERT INTO milestone_quiz_answers (attempt_id, question_id, selected_answer, is_correct)
        VALUES (:aid, :qid, :ans, :is_corr)
    ");
    foreach ($answersBreakdown as $ansItem) {
        $insAnsStmt->execute([
            ':aid'     => $attemptId,
            ':qid'     => $ansItem['question_id'],
            ':ans'     => !empty($ansItem['selected_answer']) ? $ansItem['selected_answer'] : 'A',
            ':is_corr' => $ansItem['is_correct']
        ]);
    }

    // 5. Automated Progression Engine: Unlock next milestone on PASS
    $nextMilestone = null;
    $isTrackComplete = false;

    if ($passed) {
        // Mark current milestone as completed
        $updMsStmt = $pdo->prepare("
            UPDATE roadmap_milestones 
            SET status = 'completed', completed_at = NOW() 
            WHERE id = :mid
        ");
        $updMsStmt->execute([':mid' => $milestoneId]);

        // Automatically unlock the next sequential milestone
        $nextSeq = (int)$milestone['sequence_no'] + 1;
        $unlockStmt = $pdo->prepare("
            UPDATE roadmap_milestones 
            SET status = 'current' 
            WHERE roadmap_id = :rid AND sequence_no = :nseq AND status = 'locked'
        ");
        $unlockStmt->execute([
            ':rid'  => $milestone['roadmap_id'],
            ':nseq' => $nextSeq
        ]);

        // Check if there is a next milestone
        $nextMsStmt = $pdo->prepare("
            SELECT id, sequence_no, title 
            FROM roadmap_milestones 
            WHERE roadmap_id = :rid AND sequence_no = :nseq 
            LIMIT 1
        ");
        $nextMsStmt->execute([
            ':rid'  => $milestone['roadmap_id'],
            ':nseq' => $nextSeq
        ]);
        $nextMilestone = $nextMsStmt->fetch(PDO::FETCH_ASSOC);

        // Check if all 4 milestones are now completed
        $checkAllStmt = $pdo->prepare("
            SELECT COUNT(*) FROM roadmap_milestones 
            WHERE roadmap_id = :rid AND status != 'completed'
        ");
        $checkAllStmt->execute([':rid' => $milestone['roadmap_id']]);
        if ((int)$checkAllStmt->fetchColumn() === 0) {
            $isTrackComplete = true;
            $pdo->prepare("UPDATE roadmaps SET completed_at = NOW() WHERE id = :rid")
                ->execute([':rid' => $milestone['roadmap_id']]);
        }
    }

    // Log daily learning activity for streak (both passing and test attempts build momentum)
    try {
        $activityType = $passed ? 'milestone_quiz_passed' : 'milestone_quiz_attempted';
        $actStmt = $pdo->prepare("
            INSERT INTO learning_activity (user_id, activity_type, related_id, activity_date)
            VALUES (:uid, :atype, :mid, CURRENT_DATE)
            ON DUPLICATE KEY UPDATE activity_type = VALUES(activity_type), related_id = VALUES(related_id)
        ");
        $actStmt->execute([':uid' => $userId, ':atype' => $activityType, ':mid' => $milestoneId]);
    } catch (PDOException $e) {}

    $showResult = true;
    $resultData = [
        'score'            => $score,
        'total'            => $totalQuestions,
        'percentage'       => $percentage,
        'passed'           => $passed,
        'attempt_number'   => $attemptNumber,
        'next_milestone'   => $nextMilestone,
        'is_complete'      => $isTrackComplete,
        'answers'          => $answersBreakdown
    ];
}

$pageTitle = "Milestone " . $milestone['sequence_no'] . " Quiz: " . $milestone['title'];
require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Breadcrumb Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="dashboard.php?tab=roadmap" class="text-decoration-none text-primary">
                        <i class="fa-solid fa-map-location-dot me-1"></i> Roadmap
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="milestone.php?id=<?php echo $milestone['id']; ?>" class="text-decoration-none text-primary">
                        Milestone <?php echo (int)$milestone['sequence_no']; ?> Workspace
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Knowledge Check</li>
            </ol>
        </nav>
        <a href="milestone.php?id=<?php echo $milestone['id']; ?>" class="btn btn-outline-custom btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Workspace
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9">

            <?php if ($showResult && $resultData): ?>
                <!-- ============================================================ -->
                <!-- RESULT STATE: QUIZ EVALUATION (PASSED OR FAILED)            -->
                <!-- ============================================================ -->
                <?php if ($resultData['passed']): ?>
                    <!-- PASS STATE (>= 70%) -->
                    <div class="card card-custom p-4 p-md-5 text-center mb-4 border-top border-4 border-success shadow-sm">
                        <div class="card-icon-box mx-auto mb-3" style="background: rgba(16, 185, 129, 0.15); color: #10b981; width: 76px; height: 76px; font-size: 2.2rem; border-radius: 50%;">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <span class="badge bg-success text-white px-3 py-1 rounded-pill fs-6 mb-2">
                            ✓ Milestone Assessment Passed!
                        </span>
                        <h2 class="fw-bold mb-1">Score: <?php echo round($resultData['percentage']); ?>% (<?php echo $resultData['score']; ?> / <?php echo $resultData['total']; ?> Correct)</h2>
                        <p class="text-muted fs-6 max-w-700 mx-auto mb-4">
                            Congratulations! You successfully surpassed the 70% passing threshold for <strong>Milestone <?php echo (int)$milestone['sequence_no']; ?></strong>. Your competency is officially recorded.
                        </p>

                        <!-- Unlocking Announcement Card -->
                        <div class="p-3 rounded-3 mb-4 text-start max-w-700 mx-auto" style="background: var(--border-color);">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fa-solid fa-lock-open text-success fs-3"></i>
                                <div>
                                    <?php if ($resultData['is_complete']): ?>
                                        <strong class="d-block text-success">All 4 Milestones Cleared!</strong>
                                        <span class="text-muted small">You have completed all 4 stages of this skill. The comprehensive Final Certification Assessment is now unlocked!</span>
                                    <?php elseif (!empty($resultData['next_milestone'])): ?>
                                        <strong class="d-block text-success">Milestone <?php echo $resultData['next_milestone']['sequence_no']; ?> Unlocked!</strong>
                                        <span class="text-muted small">"<?php echo htmlspecialchars($resultData['next_milestone']['title']); ?>" is now available in your learning workspace.</span>
                                    <?php else: ?>
                                        <strong class="d-block text-success">Progress Saved!</strong>
                                        <span class="text-muted small">Your dashboard analytics and completion metrics have been updated.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- CTA Actions -->
                        <div class="d-flex flex-wrap justify-content-center gap-3">
                            <a href="dashboard.php?tab=roadmap" class="btn btn-outline-custom">
                                <i class="fa-solid fa-map me-1"></i> View Roadmap
                            </a>
                            <?php if ($resultData['is_complete']): ?>
                                <a href="final-assessment.php" class="btn btn-success btn-lg px-4">
                                    <i class="fa-solid fa-award me-2"></i> Final Certification Exam &rarr;
                                </a>
                            <?php elseif (!empty($resultData['next_milestone'])): ?>
                                <a href="milestone.php?id=<?php echo $resultData['next_milestone']['id']; ?>" class="btn btn-primary-custom btn-lg px-4">
                                    Continue to Milestone <?php echo $resultData['next_milestone']['sequence_no']; ?> &rarr;
                                </a>
                            <?php else: ?>
                                <a href="milestone.php?id=<?php echo $milestoneId; ?>" class="btn btn-primary-custom btn-lg px-4">
                                    Return to Workspace &rarr;
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- FAIL STATE (< 70%) -->
                    <div class="card card-custom p-4 p-md-5 text-center mb-4 border-top border-4 border-danger shadow-sm">
                        <div class="card-icon-box mx-auto mb-3" style="background: rgba(239, 68, 68, 0.15); color: #ef4444; width: 76px; height: 76px; font-size: 2.2rem; border-radius: 50%;">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>
                        <span class="badge bg-danger text-white px-3 py-1 rounded-pill fs-6 mb-2">
                            Quiz Not Cleared
                        </span>
                        <h2 class="fw-bold mb-1">Score: <?php echo round($resultData['percentage']); ?>% (<?php echo $resultData['score']; ?> / <?php echo $resultData['total']; ?> Correct)</h2>
                        <p class="text-muted fs-6 max-w-700 mx-auto mb-4">
                            You scored <?php echo round($resultData['percentage']); ?>%. A score of <strong>70% (at least 7 out of 10)</strong> is required to pass and unlock Milestone <?php echo min(4, (int)$milestone['sequence_no'] + 1); ?>.
                        </p>

                        <div class="p-3 rounded-3 mb-4 text-start max-w-700 mx-auto" style="background: var(--border-color);">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fa-solid fa-lightbulb text-warning fs-3"></i>
                                <div>
                                    <strong class="d-block text-warning-emphasis">No Worries! Retries are Unlimited</strong>
                                    <span class="text-muted small">Review the question-by-question explanations below, revisit the video tutorials in your study room, and take the quiz again when ready.</span>
                                </div>
                            </div>
                        </div>

                        <!-- CTA Actions -->
                        <div class="d-flex flex-wrap justify-content-center gap-3">
                            <a href="milestone.php?id=<?php echo $milestoneId; ?>" class="btn btn-outline-custom">
                                <i class="fa-solid fa-chalkboard-user me-1"></i> Review Study Room Materials
                            </a>
                            <a href="quiz.php?milestone=<?php echo $milestoneId; ?>" class="btn btn-primary-custom btn-lg px-4">
                                <i class="fa-solid fa-rotate-right me-2"></i> Retake Quiz Now
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- QUESTION-BY-QUESTION REVIEW ACCORDION / LIST -->
                <div class="card card-custom p-4 mb-4">
                    <h4 class="fw-bold mb-3">
                        <i class="fa-solid fa-list-check text-primary me-2"></i> Detailed Assessment Breakdown
                    </h4>
                    <p class="text-muted small mb-4">Review all 10 questions to understand the correct answers and concepts:</p>

                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($resultData['answers'] as $idx => $ans): 
                            $isCorr = $ans['is_correct'];
                        ?>
                            <div class="p-3 rounded-3 border <?php echo $isCorr ? 'border-success-subtle' : 'border-danger-subtle'; ?>" 
                                 style="background: <?php echo $isCorr ? 'rgba(16, 185, 129, 0.04)' : 'rgba(239, 68, 68, 0.04)'; ?>;">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h6 class="fw-bold mb-0">
                                        <?php echo ($idx + 1) . '. ' . htmlspecialchars($ans['question_text']); ?>
                                    </h6>
                                    <?php if ($isCorr): ?>
                                        <span class="badge bg-success text-white flex-shrink-0">
                                            <i class="fa-solid fa-check me-1"></i> Correct (+10%)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger text-white flex-shrink-0">
                                            <i class="fa-solid fa-xmark me-1"></i> Incorrect (0%)
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="row g-2 mb-2 small">
                                    <?php 
                                    $opts = [
                                        'A' => $ans['option_a'],
                                        'B' => $ans['option_b'],
                                        'C' => $ans['option_c'],
                                        'D' => $ans['option_d']
                                    ];
                                    foreach ($opts as $optKey => $optVal): 
                                        $isThisCorrect = ($optKey === $ans['correct_answer']);
                                        $isThisSelected = ($optKey === $ans['selected_answer']);
                                        $optBadge = '';
                                        if ($isThisCorrect) {
                                            $optClass = 'text-success fw-bold';
                                            $optBadge = '<span class="badge bg-success ms-1">Correct Answer</span>';
                                        } elseif ($isThisSelected && !$isCorr) {
                                            $optClass = 'text-danger text-decoration-line-through';
                                            $optBadge = '<span class="badge bg-danger ms-1">Your Selection</span>';
                                        } else {
                                            $optClass = 'text-muted';
                                        }
                                    ?>
                                        <div class="col-md-6">
                                            <div class="p-2 rounded bg-white border <?php echo $optClass; ?>">
                                                <strong><?php echo $optKey; ?>)</strong> <?php echo htmlspecialchars($optVal); ?>
                                                <?php echo $optBadge; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <?php if (!empty($ans['explanation'])): ?>
                                    <div class="p-2 rounded bg-light border small text-muted">
                                        <i class="fa-solid fa-lightbulb text-warning me-1"></i>
                                        <strong>Concept Explanation:</strong> <?php echo htmlspecialchars($ans['explanation']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- ============================================================ -->
                <!-- DEFAULT STATE: TAKE 10-QUESTION QUIZ FORM                    -->
                <!-- ============================================================ -->
                <div class="card card-custom p-4 p-md-5 mb-4">
                    <!-- Quiz Header -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom" style="border-color: var(--border-color) !important;">
                        <div>
                            <span class="badge bg-primary text-white rounded-pill px-3 py-1 mb-2">
                                Stage <?php echo (int)$milestone['sequence_no']; ?> Evaluation
                            </span>
                            <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($milestone['title']); ?></h3>
                            <p class="text-muted small mb-0">
                                Skill: <strong><?php echo htmlspecialchars($milestone['skill_name']); ?></strong> (<?php echo htmlspecialchars($milestone['current_level'] ?? 'Beginner'); ?>)
                            </p>
                        </div>
                        <div class="text-end mt-2 mt-md-0">
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 fw-semibold d-block mb-1">
                                <i class="fa-solid fa-trophy me-1"></i> Passing Score: 70% (7/10)
                            </span>
                            <span class="text-muted small d-block mb-1">10 Questions • Untimed</span>
                            <?php if (function_exists('isDemoAccount') && isDemoAccount()): ?>
                                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 py-1 mt-1" onclick="demoAutoFillQuiz()">
                                    <i class="fa-solid fa-bolt me-1"></i> Demo Auto-Fill
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Guidance Info -->
                    <div class="alert alert-info border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-3" style="background: rgba(99, 102, 241, 0.08); border-left: 4px solid var(--primary-color) !important;">
                        <i class="fa-solid fa-circle-info text-primary fs-4 flex-shrink-0"></i>
                        <div class="small">
                            Answer all 10 questions below. You need at least <strong>7 correct answers (70%)</strong> to pass and unlock Milestone <?php echo min(4, (int)$milestone['sequence_no'] + 1); ?>. If you don't pass on your first try, you can retake the quiz anytime without penalty!
                        </div>
                    </div>

                    <form action="quiz.php?milestone=<?php echo $milestoneId; ?>" method="POST" id="milestoneQuizForm" onsubmit="if (typeof showAiSynthesizer === 'function') { showAiSynthesizer({ title: 'Evaluating Milestone Quiz', icon: 'fa-solid fa-list-check', steps: ['Collecting submitted answers...', 'Cross-referencing verified solution keys...', 'Calculating milestone competency score...', 'Evaluating progression threshold (70%)...'] }); }">
                        <input type="hidden" name="milestone_id" value="<?php echo $milestoneId; ?>">

                        <?php foreach ($questions as $qIdx => $q): 
                            $qNum = $qIdx + 1;
                            $qid = (int)$q['id'];
                        ?>
                            <div class="card card-custom p-4 mb-4 border question-card" id="qcard_<?php echo $qid; ?>" style="border-color: var(--border-color) !important;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-1 rounded-pill">
                                        Question <?php echo $qNum; ?> of <?php echo $totalQuestions; ?>
                                    </span>
                                    <span class="badge rounded-pill bg-light text-muted border small answered-indicator d-none" id="ans_ind_<?php echo $qid; ?>">
                                        <i class="fa-solid fa-check text-success me-1"></i> Answered
                                    </span>
                                </div>

                                <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($q['question_text']); ?></h5>

                                <div class="d-flex flex-column gap-2">
                                    <!-- Option A -->
                                    <label class="p-3 border rounded-3 d-flex align-items-center gap-3 cursor-pointer option-tile" style="border-color: var(--border-color) !important; cursor: pointer;">
                                        <input class="form-check-input flex-shrink-0 mt-0 quiz-radio" type="radio" name="q_<?php echo $qid; ?>" value="A" required onchange="markAnswered(<?php echo $qid; ?>)">
                                        <span class="fw-semibold text-muted">A)</span>
                                        <span class="flex-grow-1"><?php echo htmlspecialchars($q['option_a']); ?></span>
                                    </label>

                                    <!-- Option B -->
                                    <label class="p-3 border rounded-3 d-flex align-items-center gap-3 cursor-pointer option-tile" style="border-color: var(--border-color) !important; cursor: pointer;">
                                        <input class="form-check-input flex-shrink-0 mt-0 quiz-radio" type="radio" name="q_<?php echo $qid; ?>" value="B" required onchange="markAnswered(<?php echo $qid; ?>)">
                                        <span class="fw-semibold text-muted">B)</span>
                                        <span class="flex-grow-1"><?php echo htmlspecialchars($q['option_b']); ?></span>
                                    </label>

                                    <!-- Option C -->
                                    <label class="p-3 border rounded-3 d-flex align-items-center gap-3 cursor-pointer option-tile" style="border-color: var(--border-color) !important; cursor: pointer;">
                                        <input class="form-check-input flex-shrink-0 mt-0 quiz-radio" type="radio" name="q_<?php echo $qid; ?>" value="C" required onchange="markAnswered(<?php echo $qid; ?>)">
                                        <span class="fw-semibold text-muted">C)</span>
                                        <span class="flex-grow-1"><?php echo htmlspecialchars($q['option_c']); ?></span>
                                    </label>

                                    <!-- Option D -->
                                    <label class="p-3 border rounded-3 d-flex align-items-center gap-3 cursor-pointer option-tile" style="border-color: var(--border-color) !important; cursor: pointer;">
                                        <input class="form-check-input flex-shrink-0 mt-0 quiz-radio" type="radio" name="q_<?php echo $qid; ?>" value="D" required onchange="markAnswered(<?php echo $qid; ?>)">
                                        <span class="fw-semibold text-muted">D)</span>
                                        <span class="flex-grow-1"><?php echo htmlspecialchars($q['option_d']); ?></span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Submit Bar -->
                        <div class="card card-custom p-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                            <div>
                                <span id="answeredCounterText" class="fw-semibold text-muted">0 of <?php echo $totalQuestions; ?> questions selected</span>
                                <div class="progress mt-1" style="height: 6px; width: 180px;">
                                    <div id="answeredProgressBar" class="progress-bar bg-primary" style="width: 0%;"></div>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="milestone.php?id=<?php echo $milestoneId; ?>" class="btn btn-outline-custom">Cancel</a>
                                <button type="submit" name="submit_quiz" class="btn btn-primary-custom btn-lg px-4 fw-bold">
                                    <i class="fa-solid fa-paper-plane me-2"></i> Submit Quiz for Grading
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function markAnswered(qid) {
    const indicator = document.getElementById('ans_ind_' + qid);
    if (indicator) {
        indicator.classList.remove('d-none');
    }
    updateAnswerCounter();
}

function updateAnswerCounter() {
    const form = document.getElementById('milestoneQuizForm');
    if (!form) return;

    const totalQuestions = <?php echo (int)$totalQuestions; ?>;
    const answeredNames = new Set();
    const radios = form.querySelectorAll('input[type="radio"]:checked');
    radios.forEach(r => answeredNames.add(r.name));

    const count = answeredNames.size;
    const pct = totalQuestions > 0 ? Math.round((count / totalQuestions) * 100) : 0;

    const counterText = document.getElementById('answeredCounterText');
    const progressBar = document.getElementById('answeredProgressBar');

    if (counterText) {
        counterText.textContent = count + ' of ' + totalQuestions + ' questions selected (' + pct + '%)';
    }
    if (progressBar) {
        progressBar.style.width = pct + '%';
    }
}

<?php if (function_exists('isDemoAccount') && isDemoAccount()): 
    $demoAnsMap = [];
    foreach ($questions as $q) {
        $demoAnsMap[$q['id']] = $q['correct_answer'];
    }
?>
function demoAutoFillQuiz() {
    const answers = <?php echo json_encode($demoAnsMap); ?>;
    for (const [qid, cor] of Object.entries(answers)) {
        const rad = document.querySelector(`input[name="q_${qid}"][value="${cor}"]`);
        if (rad) {
            rad.checked = true;
            markAnswered(qid);
        }
    }
}
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>
