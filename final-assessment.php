<?php
/**
 * Comprehensive Final Assessment & Certification Engine - final-assessment.php
 * SkillCraft - Personal Skill Development Platform (Phase 6)
 */
require_once 'includes/auth.php';
requireLogin();

// Administrators visit admin analytics
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pageTitle = "Final Certification Assessment";
$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];
$userName = $currentUser['name'];
$userEmail = $currentUser['email'];

$pdo = getDbConnection();

// 1. Fetch user's active skill journey
$journeyStmt = $pdo->prepare("
    SELECT j.*, s.name AS skill_name, s.id AS skill_id, s.description AS skill_desc,
           c.name AS category_name, c.icon AS category_icon
    FROM user_skill_journeys j
    JOIN skills s ON j.skill_id = s.id
    JOIN skill_categories c ON s.category_id = c.id
    WHERE j.user_id = :uid AND j.status = 'active'
    LIMIT 1
");
$journeyStmt->execute([':uid' => $userId]);
$activeJourney = $journeyStmt->fetch(PDO::FETCH_ASSOC);

// If no active journey, check if user has already completed a journey or has certificates
if (!$activeJourney) {
    $certCheck = $pdo->prepare("SELECT certificate_id FROM certificates WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
    $certCheck->execute([':uid' => $userId]);
    $lastCert = $certCheck->fetch(PDO::FETCH_ASSOC);

    if ($lastCert) {
        setFlashMessage('success', 'You have already completed your certification exam! You can view your credentials or enroll in a new skill.');
        header('Location: achievements.php');
        exit;
    }

    setFlashMessage('warning', 'Please enroll in a skill track and complete its 4 milestones to unlock the final assessment.');
    header('Location: dashboard.php');
    exit;
}

// 2. Fetch active roadmap and milestones to enforce strict eligibility
$rmStmt = $pdo->prepare("
    SELECT r.id, r.title AS roadmap_title
    FROM roadmaps r
    WHERE r.user_skill_journey_id = :jid
    ORDER BY r.id DESC LIMIT 1
");
$rmStmt->execute([':jid' => $activeJourney['id']]);
$roadmap = $rmStmt->fetch(PDO::FETCH_ASSOC);

if (!$roadmap) {
    setFlashMessage('warning', 'Roadmap not initialized for this journey.');
    header('Location: dashboard.php');
    exit;
}

$msStmt = $pdo->prepare("
    SELECT id, sequence_no, title, goal, status 
    FROM roadmap_milestones 
    WHERE roadmap_id = :rid 
    ORDER BY sequence_no ASC
");
$msStmt->execute([':rid' => $roadmap['id']]);
$milestones = $msStmt->fetchAll(PDO::FETCH_ASSOC);

$totalMilestones = count($milestones);
$completedCount = 0;
foreach ($milestones as $m) {
    if ($m['status'] === 'completed') {
        $completedCount++;
    }
}

// STRICT ELIGIBILITY GUARD: All 4 milestones must be completed
if ($completedCount < 4 || $completedCount < $totalMilestones) {
    setFlashMessage('warning', "You must complete all 4 milestone quizzes (currently {$completedCount} of {$totalMilestones} completed) to unlock the Final Certification Exam.");
    header('Location: dashboard.php?tab=roadmap');
    exit;
}

// 3. Load or generate 20 comprehensive capstone questions via Gemini API / Smart Cache
require_once 'includes/gemini.php';
$questions = generateFinalAssessmentQuestions(
    (int)$activeJourney['skill_id'],
    $activeJourney['skill_name'],
    $activeJourney['category_name'],
    $activeJourney['current_level'] ?? 'Beginner',
    $milestones,
    $pdo
);

// Map milestone titles for domain labeling (5 questions per milestone domain)
$domainMap = [
    1 => $milestones[0]['title'] ?? "Stage 1: Core Fundamentals",
    2 => $milestones[1]['title'] ?? "Stage 2: Practical Workflows",
    3 => $milestones[2]['title'] ?? "Stage 3: Advanced Architecture",
    4 => $milestones[3]['title'] ?? "Stage 4: Capstone Scenarios & Best Practices"
];

// Determine view state: 'briefing', 'exam', or 'result'
$showResult = false;
$resultData = null;

// 4. Handle Final Assessment Exam Submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_exam') {
    $score = 0;
    $totalQuestions = count($questions);
    $domainScores = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    $domainTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    $answersBreakdown = [];

    foreach ($questions as $idx => $q) {
        $domainNo = min(4, (int)floor($idx / 5) + 1);
        $domainTotals[$domainNo]++;

        $qid = (int)$q['id'];
        $userChoice = isset($_POST['q_' . $qid]) ? strtoupper(trim($_POST['q_' . $qid])) : null;
        $correctChoice = strtoupper(trim($q['correct_answer']));
        $isCorrect = ($userChoice !== null && $userChoice === $correctChoice);

        if ($isCorrect) {
            $score++;
            $domainScores[$domainNo]++;
        }

        $answersBreakdown[] = [
            'question_number' => $idx + 1,
            'question_id'     => $qid,
            'question_text'   => $q['question_text'],
            'option_a'        => $q['option_a'],
            'option_b'        => $q['option_b'],
            'option_c'        => $q['option_c'],
            'option_d'        => $q['option_d'],
            'selected'        => $userChoice,
            'correct'         => $correctChoice,
            'is_correct'      => $isCorrect,
            'explanation'     => $q['explanation'],
            'domain_no'       => $domainNo,
            'domain_title'    => $domainMap[$domainNo]
        ];
    }

    $percentage = ($totalQuestions > 0) ? round(($score / $totalQuestions) * 100, 1) : 0;
    $passed = ($percentage >= 70.0); // 70% passing threshold (14/20)

    // Calculate attempt number
    $attCountStmt = $pdo->prepare("SELECT COUNT(*) FROM final_assessment_attempts WHERE user_id = :uid AND user_skill_journey_id = :jid");
    $attCountStmt->execute([':uid' => $userId, ':jid' => $activeJourney['id']]);
    $attemptNumber = (int)$attCountStmt->fetchColumn() + 1;

    // 5. Persist attempt in final_assessment_attempts table
    $insAtt = $pdo->prepare("
        INSERT INTO final_assessment_attempts (user_id, user_skill_journey_id, score, percentage, passed, attempt_number, attempted_at)
        VALUES (:uid, :jid, :score, :pct, :pass, :att, NOW())
    ");
    $insAtt->execute([
        ':uid'   => $userId,
        ':jid'   => $activeJourney['id'],
        ':score' => $score,
        ':pct'   => $percentage,
        ':pass'  => $passed ? 1 : 0,
        ':att'   => $attemptNumber
    ]);
    $attemptId = (int)$pdo->lastInsertId();

    // 6. Persist individual question answers
    $insAns = $pdo->prepare("
        INSERT INTO final_assessment_answers (attempt_id, question_id, selected_answer, is_correct)
        VALUES (:attId, :qid, :sel, :cor)
    ");
    foreach ($answersBreakdown as $ans) {
        $sel = in_array($ans['selected'], ['A', 'B', 'C', 'D']) ? $ans['selected'] : 'A';
        $insAns->execute([
            ':attId' => $attemptId,
            ':qid'   => $ans['question_id'],
            ':sel'   => $sel,
            ':cor'   => $ans['is_correct'] ? 1 : 0
        ]);
    }

    $issuedCertId = null;

    // 7. If Passed: Generate Official Certificate & Graduate Journey
    if ($passed) {
        // Compute unique Certificate ID (e.g., PSDP-2026-0002)
        $certCountStmt = $pdo->query("SELECT COUNT(*) FROM certificates");
        $certCount = (int)$certCountStmt->fetchColumn();
        $padNum = str_pad($certCount + 1, 4, '0', STR_PAD_LEFT);
        $candidateCertId = "PSDP-" . date('Y') . "-" . $padNum;

        // Ensure collision-free
        $chkUnique = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE certificate_id = :cid");
        $chkUnique->execute([':cid' => $candidateCertId]);
        if ((int)$chkUnique->fetchColumn() > 0) {
            $candidateCertId = "PSDP-" . date('Y') . "-" . str_pad($certCount + rand(2, 50), 4, '0', STR_PAD_LEFT);
        }

        $insCert = $pdo->prepare("
            INSERT INTO certificates (certificate_id, user_id, skill_id, user_skill_journey_id, final_assessment_attempt_id, score, issue_date)
            VALUES (:cid, :uid, :sid, :jid, :attId, :score, CURRENT_DATE)
        ");
        $insCert->execute([
            ':cid'   => $candidateCertId,
            ':uid'   => $userId,
            ':sid'   => $activeJourney['skill_id'],
            ':jid'   => $activeJourney['id'],
            ':attId' => $attemptId,
            ':score' => $percentage
        ]);
        $issuedCertId = $candidateCertId;

        // Mark journey as completed (Graduated!)
        $updJourney = $pdo->prepare("UPDATE user_skill_journeys SET status = 'completed', completed_at = NOW() WHERE id = :jid");
        $updJourney->execute([':jid' => $activeJourney['id']]);

        // Log daily learning activity for persistent streak
        try {
            $actStmt = $pdo->prepare("
                INSERT INTO learning_activity (user_id, activity_type, related_id, activity_date)
                VALUES (:uid, 'final_assessment_passed', :jid, CURRENT_DATE)
                ON DUPLICATE KEY UPDATE related_id = VALUES(related_id)
            ");
            $actStmt->execute([':uid' => $userId, ':jid' => $activeJourney['id']]);
        } catch (PDOException $e) {}
    }

    $showResult = true;
    $resultData = [
        'score'            => $score,
        'total'            => $totalQuestions,
        'percentage'       => $percentage,
        'passed'           => $passed,
        'attempt_number'   => $attemptNumber,
        'domain_scores'    => $domainScores,
        'domain_totals'    => $domainTotals,
        'domain_map'       => $domainMap,
        'answers'          => $answersBreakdown,
        'certificate_id'   => $issuedCertId
    ];
}

$examState = isset($_GET['state']) ? trim($_GET['state']) : 'briefing';
if ($showResult) {
    $examState = 'result';
}

require_once 'includes/header.php';
?>

<div class="container my-4 assessment-page-container">

    <!-- ==================================================================== -->
    <!-- STATE 1: POST-EXAM RESULTS SCREEN                                   -->
    <!-- ==================================================================== -->
    <?php if ($examState === 'result' && $resultData): ?>
        
        <?php if ($resultData['passed']): ?>
            <!-- PASSED STATE (CELEBRATORY CERTIFICATION GATE) -->
            <div class="card card-majestic p-4 p-md-5 text-center mb-4 border-0 position-relative overflow-hidden" 
                 style="background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.18), transparent 55%), radial-gradient(circle at bottom left, rgba(99, 102, 241, 0.12), transparent 55%), var(--card-bg);">
                
                <canvas id="confettiCanvas" style="position: absolute; top:0; left:0; width:100%; height:100%; pointer-events:none; z-index: 1;"></canvas>

                <div style="position: relative; z-index: 2;">
                    <!-- Trophy Squircle -->
                    <div class="icon-squircle icon-squircle-success mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2.2rem; border-radius: 22px;">
                        <i class="fa-solid fa-award"></i>
                    </div>

                    <?php
                    $honorsTier = "Certified Competency (Bronze)";
                    $badgeBg = "bg-warning-subtle text-warning-emphasis border border-warning-subtle";
                    if ($resultData['percentage'] >= 90) {
                        $honorsTier = "Distinction Honors (Gold Tier)";
                        $badgeBg = "bg-warning text-dark shadow-sm";
                    } elseif ($resultData['percentage'] >= 80) {
                        $honorsTier = "High Merit (Silver Tier)";
                        $badgeBg = "bg-info-subtle text-info-emphasis border border-info-subtle";
                    }
                    ?>

                    <div class="d-inline-flex align-items-center gap-2 mb-2">
                        <span class="badge <?php echo $badgeBg; ?> px-3 py-2 rounded-pill fs-6 fw-bold">
                            <i class="fa-solid fa-medal me-1"></i> <?php echo $honorsTier; ?>
                        </span>
                    </div>

                    <h1 class="display-6 fw-bold mb-2">Competency Verified & Certified!</h1>
                    <p class="text-muted lead max-w-600 mx-auto mb-4" style="font-size: 1.05rem;">
                        Congratulations, <strong><?php echo htmlspecialchars($userName); ?></strong>! You have successfully passed the comprehensive examination for 
                        <strong class="text-primary"><?php echo htmlspecialchars($activeJourney['skill_name']); ?></strong> with a verified final score of 
                        <strong class="text-success"><?php echo $resultData['score']; ?> / <?php echo $resultData['total']; ?> (<?php echo $resultData['percentage']; ?>%)</strong>.
                    </p>

                    <!-- Official Credential ID Pill -->
                    <div class="p-3 rounded-4 mb-4 mx-auto max-w-600 border" style="background: var(--bg-color); border-color: var(--border-color);">
                        <div class="row align-items-center g-2 text-center text-sm-start">
                            <div class="col-sm-6">
                                <span class="text-muted small d-block">Credential Certificate ID</span>
                                <strong class="fs-5 font-monospace text-primary"><?php echo htmlspecialchars($resultData['certificate_id']); ?></strong>
                            </div>
                            <div class="col-sm-6 text-sm-end">
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2 rounded-pill">
                                    <i class="fa-solid fa-circle-check me-1"></i> Authenticated in Ledger
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Milestone Domain Breakdown Strip -->
                    <div class="row g-3 mb-5 max-w-700 mx-auto">
                        <?php for ($d = 1; $d <= 4; $d++): 
                            $dScore = $resultData['domain_scores'][$d] ?? 0;
                            $dTotal = $resultData['domain_totals'][$d] ?? 5;
                            $dPct = ($dTotal > 0) ? round(($dScore / $dTotal) * 100) : 0;
                        ?>
                            <div class="col-6 col-md-3">
                                <div class="card p-3 rounded-4 h-100 text-center" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                                    <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">Domain <?php echo $d; ?></span>
                                    <h4 class="fw-bold mb-0 <?php echo $dPct >= 70 ? 'text-success' : 'text-warning'; ?>">
                                        <?php echo $dScore; ?>/<?php echo $dTotal; ?>
                                    </h4>
                                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo $dPct; ?>% accuracy</small>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <!-- Primary Action Buttons -->
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="certificate.php?id=<?php echo urlencode($resultData['certificate_id']); ?>" class="btn btn-primary-custom btn-lg px-4 py-3 rounded-pill shadow-sm">
                            <i class="fa-solid fa-award me-2"></i> View & Print Official Certificate
                        </a>
                        <a href="achievements.php" class="btn btn-outline-custom btn-lg px-4 py-3 rounded-pill">
                            <i class="fa-solid fa-layer-group me-2"></i> View in Achievements Portfolio
                        </a>
                        <a href="catalog.php" class="btn btn-outline-primary btn-lg px-4 py-3 rounded-pill">
                            <i class="fa-solid fa-compass me-2"></i> Enroll In Next Skill Track
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- FAILED STATE (ENCOURAGING MASTERY FEEDBACK & INSTANT RETAKE) -->
            <div class="card card-majestic p-4 p-md-5 mb-4 border-0">
                <div class="text-center mb-4">
                    <div class="icon-squircle icon-squircle-warning mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2rem;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </div>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1 rounded-pill mb-2">
                        Competency Threshold: 70% (14 / 20)
                    </span>
                    <h2 class="fw-bold mb-1">Score: <?php echo $resultData['score']; ?> of <?php echo $resultData['total']; ?> (<?php echo $resultData['percentage']; ?>%)</h2>
                    <p class="text-muted lead max-w-600 mx-auto" style="font-size: 1rem;">
                        You need at least <strong>70% (14 correct)</strong> to qualify for the verified SkillCraft certificate. 
                        Review your domain breakdown and question explanations below, then retake the exam when you are ready!
                    </p>
                    <div class="mt-3">
                        <a href="final-assessment.php?state=exam" class="btn btn-primary-custom btn-lg px-5 py-3 rounded-pill">
                            <i class="fa-solid fa-rotate me-2"></i> Retake Final Assessment
                        </a>
                    </div>
                </div>

                <!-- Domain Breakdown Summary -->
                <div class="card p-4 rounded-4 mb-4 border-0" style="background: var(--bg-color);">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-column text-primary me-2"></i> Performance by Milestone Domain</h5>
                    <div class="row g-3">
                        <?php for ($d = 1; $d <= 4; $d++): 
                            $dScore = $resultData['domain_scores'][$d] ?? 0;
                            $dTotal = $resultData['domain_totals'][$d] ?? 5;
                            $dPct = ($dTotal > 0) ? round(($dScore / $dTotal) * 100) : 0;
                            $dTitle = $resultData['domain_map'][$d] ?? "Domain {$d}";
                        ?>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-bold text-truncate me-2"><?php echo htmlspecialchars($dTitle); ?></span>
                                        <span class="badge <?php echo $dPct >= 70 ? 'bg-success' : 'bg-warning text-dark'; ?> rounded-pill">
                                            <?php echo $dScore; ?> / <?php echo $dTotal; ?> (<?php echo $dPct; ?>%)
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar <?php echo $dPct >= 70 ? 'bg-success' : 'bg-warning'; ?>" style="width: <?php echo $dPct; ?>%;"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Detailed Question-by-Question Review -->
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-list-check text-primary me-2"></i> Question Analysis & Explanations</h5>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($resultData['answers'] as $ans): ?>
                        <div class="card p-3 rounded-3 border" style="background: var(--card-bg); border-color: <?php echo $ans['is_correct'] ? 'rgba(16, 185, 129, 0.4)' : 'rgba(239, 68, 68, 0.35)'; ?> !important;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">
                                    Q<?php echo $ans['question_number']; ?> &bull; Domain <?php echo $ans['domain_no']; ?>
                                </span>
                                <?php if ($ans['is_correct']): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i> Correct (+1)
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">
                                        <i class="fa-solid fa-xmark me-1"></i> Incorrect
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h6 class="fw-bold mb-3"><?php echo htmlspecialchars($ans['question_text']); ?></h6>
                            
                            <div class="small mb-2">
                                <div>Your Answer: <strong class="<?php echo $ans['is_correct'] ? 'text-success' : 'text-danger'; ?>">Option <?php echo htmlspecialchars($ans['selected'] ?? 'None'); ?></strong></div>
                                <?php if (!$ans['is_correct']): ?>
                                    <div>Correct Answer: <strong class="text-success">Option <?php echo htmlspecialchars($ans['correct']); ?></strong></div>
                                <?php endif; ?>
                            </div>

                            <div class="p-2 rounded-2 small text-muted fst-italic" style="background: var(--bg-color);">
                                <i class="fa-solid fa-circle-info text-primary me-1"></i> <?php echo htmlspecialchars($ans['explanation']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center pt-2">
                    <a href="final-assessment.php?state=exam" class="btn btn-primary-custom btn-lg px-5 py-3 rounded-pill">
                        <i class="fa-solid fa-rotate me-2"></i> Retake Final Assessment
                    </a>
                </div>
            </div>
        <?php endif; ?>

    <!-- ==================================================================== -->
    <!-- STATE 2: THE FOCUSED EXAM HALL (ACTIVE 20-QUESTION EXAM)             -->
    <!-- ==================================================================== -->
    <?php elseif ($examState === 'exam'): ?>
        
        <!-- Distraction-Free Sticky Exam Header Ribbon -->
        <div class="exam-hall-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 sticky-top" style="top: 72px; z-index: 990;">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary text-white rounded-pill px-2.5 py-1">
                        <i class="fa-solid fa-graduation-cap me-1"></i> Official Certification Exam
                    </span>
                    <span class="small text-muted fw-semibold">
                        <?php echo htmlspecialchars($activeJourney['skill_name']); ?>
                    </span>
                </div>
                <div class="d-flex align-items-center gap-3 small text-muted">
                    <span id="examProgressText">Question <strong id="currentQuestionNum">1</strong> of 20</span>
                    <div class="progress" style="width: 140px; height: 6px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="examProgressBar" style="width: 5%;"></div>
                    </div>
                </div>
            </div>

            <!-- Live 25-Minute Countdown Clock -->
            <div class="d-flex align-items-center gap-2">
                <div class="exam-timer-pill" id="examTimerBadge" title="Time Remaining">
                    <i class="fa-regular fa-clock"></i>
                    <span id="examTimerDisplay">25:00</span>
                </div>
                <?php if (function_exists('isDemoAccount') && isDemoAccount()): ?>
                    <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 py-1.5" onclick="demoAutoFillFinalExam()" title="Auto-select all 20 correct answers">
                        <i class="fa-solid fa-bolt me-1"></i> Demo Auto-Fill (20/20)
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-primary-custom btn-sm rounded-pill px-3 py-1.5" onclick="openSubmitModal()">
                    <i class="fa-solid fa-flag-checkered me-1"></i> Submit Exam
                </button>
            </div>
        </div>

        <!-- Main Exam Workspace Layout (Question Area + Navigator Palette) -->
        <form id="finalExamForm" method="POST" action="final-assessment.php">
            <input type="hidden" name="action" value="submit_exam">

            <div class="row g-4">
                <!-- Left Column: Active Question View Container -->
                <div class="col-lg-8">
                    <?php foreach ($questions as $idx => $q): 
                        $qNum = $idx + 1;
                        $domainNo = min(4, (int)floor($idx / 5) + 1);
                        $domainTitle = $domainMap[$domainNo];
                    ?>
                        <div class="exam-question-card mb-4 question-block" id="qBlock_<?php echo $qNum; ?>" style="<?php echo ($qNum === 1) ? 'display: block;' : 'display: none;'; ?>">
                            <!-- Question Top Metadata -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <span class="exam-domain-badge">
                                    <i class="fa-solid fa-layer-group"></i> Domain <?php echo $domainNo; ?>: <?php echo htmlspecialchars($domainTitle); ?>
                                </span>
                                <button type="button" class="btn btn-outline-warning exam-flag-btn" id="flagBtn_<?php echo $qNum; ?>" onclick="toggleFlag(<?php echo $qNum; ?>)">
                                    <i class="fa-regular fa-bookmark me-1"></i> Flag for Review
                                </button>
                            </div>

                            <!-- Question Statement -->
                            <h4 class="fw-bold mb-4" style="line-height: 1.5; color: var(--text-color);">
                                <span class="text-primary me-2">Q<?php echo $qNum; ?>.</span>
                                <?php echo htmlspecialchars($q['question_text']); ?>
                            </h4>

                            <!-- 4 Option Cards (A, B, C, D) -->
                            <div class="d-flex flex-column gap-3 mb-4">
                                <?php 
                                $opts = [
                                    'A' => $q['option_a'],
                                    'B' => $q['option_b'],
                                    'C' => $q['option_c'],
                                    'D' => $q['option_d']
                                ];
                                foreach ($opts as $letter => $optText): 
                                    $inputId = "opt_{$q['id']}_{$letter}";
                                ?>
                                    <label class="exam-option-card" for="<?php echo $inputId; ?>" onclick="markAnswered(<?php echo $qNum; ?>, '<?php echo $letter; ?>')">
                                        <input type="radio" 
                                               class="form-check-input visually-hidden exam-radio" 
                                               name="q_<?php echo (int)$q['id']; ?>" 
                                               id="<?php echo $inputId; ?>" 
                                               value="<?php echo $letter; ?>">
                                        <div class="exam-opt-letter"><?php echo $letter; ?></div>
                                        <div class="flex-grow-1 fs-6" style="padding-top: 2px;">
                                            <?php echo htmlspecialchars($optText); ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <!-- Question Card Footer Navigation -->
                            <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: var(--border-color) !important;">
                                <?php if ($qNum > 1): ?>
                                    <button type="button" class="btn btn-outline-custom rounded-pill px-4" onclick="goToQuestion(<?php echo $qNum - 1; ?>)">
                                        <i class="fa-solid fa-arrow-left me-2"></i> Previous
                                    </button>
                                <?php else: ?>
                                    <div></div>
                                <?php endif; ?>

                                <?php if ($qNum < 20): ?>
                                    <button type="button" class="btn btn-primary-custom rounded-pill px-4" onclick="goToQuestion(<?php echo $qNum + 1; ?>)">
                                        Next <i class="fa-solid fa-arrow-right ms-2"></i>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-success rounded-pill px-4" onclick="openSubmitModal()">
                                        <i class="fa-solid fa-check-double me-2"></i> Review & Submit
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Right Column: Sticky Question Navigator Palette -->
                <div class="col-lg-4">
                    <div class="card card-majestic p-3 exam-palette-sticky">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold small text-uppercase tracking-wider">
                                <i class="fa-solid fa-table-cells text-primary me-1"></i> Question Navigator
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill" id="paletteAnsweredCount">
                                0 / 20 Answered
                            </span>
                        </div>

                        <!-- 4x5 Navigator Grid -->
                        <div class="exam-palette-grid mb-3">
                            <?php for ($i = 1; $i <= 20; $i++): ?>
                                <button type="button" 
                                        class="palette-btn <?php echo ($i === 1) ? 'current' : ''; ?>" 
                                        id="paletteBtn_<?php echo $i; ?>" 
                                        onclick="goToQuestion(<?php echo $i; ?>)">
                                    <?php echo $i; ?>
                                </button>
                            <?php endfor; ?>
                        </div>

                        <!-- Palette Legend -->
                        <div class="p-2.5 rounded-3 mb-3 small" style="background: var(--bg-color); font-size: 0.76rem;">
                            <div class="row g-2">
                                <div class="col-6 d-flex align-items-center gap-1.5">
                                    <span class="d-inline-block rounded-circle bg-success" style="width: 10px; height: 10px;"></span>
                                    <span class="text-muted">Answered</span>
                                </div>
                                <div class="col-6 d-flex align-items-center gap-1.5">
                                    <span class="d-inline-block rounded-circle bg-secondary" style="width: 10px; height: 10px;"></span>
                                    <span class="text-muted">Unanswered</span>
                                </div>
                                <div class="col-6 d-flex align-items-center gap-1.5">
                                    <span class="d-inline-block rounded-circle bg-warning" style="width: 10px; height: 10px;"></span>
                                    <span class="text-muted">Flagged (★)</span>
                                </div>
                                <div class="col-6 d-flex align-items-center gap-1.5">
                                    <span class="d-inline-block rounded-circle border border-primary" style="width: 10px; height: 10px;"></span>
                                    <span class="text-muted">Active View</span>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-primary-custom w-100 py-2.5 rounded-pill" onclick="openSubmitModal()">
                            <i class="fa-solid fa-paper-plane me-2"></i> Submit Examination
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Pre-Submission Confirmation Modal -->
        <div class="modal fade" id="submitConfirmModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 p-3" style="background: var(--card-bg);">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">
                            <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i> Confirm Final Submission
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body py-3">
                        <p class="text-muted mb-3">
                            You are about to submit your certification examination for official evaluation. Please review your progress:
                        </p>
                        <div class="p-3 rounded-3 mb-3" style="background: var(--bg-color);">
                            <div class="d-flex justify-content-between mb-1.5">
                                <span>Answered Questions:</span>
                                <strong class="text-success" id="modalAnsweredText">0 / 20</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1.5">
                                <span>Unanswered Questions:</span>
                                <strong class="text-danger" id="modalUnansweredText">20</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Flagged for Review:</span>
                                <strong class="text-warning" id="modalFlaggedText">0</strong>
                            </div>
                        </div>
                        <p class="small text-muted mb-0" id="modalWarningMessage"></p>
                    </div>
                    <div class="modal-footer border-0 pt-0 gap-2">
                        <button type="button" class="btn btn-outline-custom rounded-pill px-4" data-bs-dismiss="modal">
                            Back to Exam
                        </button>
                        <button type="button" class="btn btn-primary-custom rounded-pill px-4" onclick="if (typeof showAiSynthesizer === 'function') { showAiSynthesizer({ title: 'Evaluating Final Examination', icon: 'fa-solid fa-award', steps: ['Collecting candidate responses...', 'Scoring against verified answer keys...', 'Evaluating milestone domain proficiencies...', 'Verifying passing threshold (&ge; 70%) & credential ledger...'] }); } document.getElementById('finalExamForm').submit();">
                            Confirm & Submit
                        </button>
                    </div>
                </div>
            </div>
        </div>

    <!-- ==================================================================== -->
    <!-- ==================================================================== -->
    <!-- STATE 3: PRE-EXAM CANDIDATE LOBBY & INTEGRITY BRIEFING (DEFAULT)     -->
    <!-- ==================================================================== -->
    <?php else: ?>
        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">
                <div class="card card-majestic assessment-lobby-card p-4 p-md-5 border-0">
                    
                    <!-- Candidate Admit Header -->
                    <div class="text-center mb-4 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
                        <div class="icon-squircle icon-squircle-purple mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <span class="badge bg-primary text-white rounded-pill px-3 py-1.5 mb-2">
                            <i class="fa-solid fa-award me-1"></i> SkillCraft Certification Gate
                        </span>
                        <h2 class="fw-bold mb-1">Final Competency Assessment</h2>
                        <p class="text-muted">Comprehensive certification exam for <strong><?php echo htmlspecialchars($activeJourney['skill_name']); ?></strong></p>
                    </div>

                    <!-- Candidate Profile Card -->
                    <div class="candidate-profile-strip mb-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-sm-6">
                                <span class="text-muted small d-block mb-1"><i class="fa-solid fa-user-graduate me-1 text-primary"></i> Candidate Learner</span>
                                <strong class="fs-6 d-block"><?php echo htmlspecialchars($userName); ?></strong>
                                <small class="text-muted"><i class="fa-regular fa-envelope me-1"></i><?php echo htmlspecialchars($userEmail); ?></small>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted small d-block mb-1"><i class="fa-solid fa-route me-1 text-success"></i> Enrolled Track Status</span>
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1.5 rounded-pill mt-1">
                                    <i class="fa-solid fa-circle-check me-1"></i> 4 of 4 Milestones Verified
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Exam Structure Parameters -->
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-clipboard-check text-primary me-2"></i> Examination Parameters</h5>
                    <div class="row g-2 g-sm-3 mb-4">
                        <div class="col-4 col-sm-4">
                            <div class="exam-param-card h-100">
                                <div class="text-primary mb-2"><i class="fa-solid fa-list-ol fs-4"></i></div>
                                <h5 class="fw-bold mb-1">20 Questions</h5>
                                <small class="text-muted">5 per milestone</small>
                            </div>
                        </div>
                        <div class="col-4 col-sm-4">
                            <div class="exam-param-card h-100">
                                <div class="text-warning mb-2"><i class="fa-regular fa-clock fs-4"></i></div>
                                <h5 class="fw-bold mb-1">25 Minutes</h5>
                                <small class="text-muted">Timed examination</small>
                            </div>
                        </div>
                        <div class="col-4 col-sm-4">
                            <div class="exam-param-card h-100">
                                <div class="text-success mb-2"><i class="fa-solid fa-shield-halved fs-4"></i></div>
                                <h5 class="fw-bold mb-1">70% Pass Bar</h5>
                                <small class="text-muted">&ge; 14 / 20 correct</small>
                            </div>
                        </div>
                    </div>

                    <!-- Syllabus Distribution -->
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-book-bookmark text-primary me-2"></i> Comprehensive Syllabus Coverage</h5>
                    <div class="d-flex flex-column gap-2.5 mb-4">
                        <?php for ($d = 1; $d <= 4; $d++): ?>
                            <div class="syllabus-domain-item">
                                <span class="small fw-semibold d-flex align-items-center flex-wrap gap-2">
                                    <span class="badge bg-primary text-white rounded-pill px-2.5 py-1">Domain <?php echo $d; ?></span>
                                    <span style="color: var(--text-main);"><?php echo htmlspecialchars($domainMap[$d]); ?></span>
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-2.5 py-1">5 MCQs</span>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <!-- Academic Integrity Pledge -->
                    <div class="card assessment-pledge-box mb-4" id="pledgeContainer">
                        <div class="d-flex align-items-center justify-content-between mb-2.5">
                            <span class="small fw-bold text-uppercase text-primary tracking-wider d-flex align-items-center gap-1.5">
                                <i class="fa-solid fa-shield-halved"></i> Academic Integrity Pledge
                            </span>
                            <?php if (function_exists('isDemoAccount') && isDemoAccount()): ?>
                                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 py-1 fw-semibold" onclick="demoFastCheck()" title="Quick check for demo testing">
                                    <i class="fa-solid fa-bolt me-1"></i> Fast Check
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <div class="pt-0.5">
                                <input class="form-check-input assessment-pledge-check" type="checkbox" id="pledgeCheck" onchange="toggleEnterExamBtn(this)">
                            </div>
                            <label class="form-check-label small fw-semibold flex-grow-1" for="pledgeCheck" style="cursor: pointer; line-height: 1.6; color: var(--text-main);">
                                I certify that I will complete this final certification exam independently and without unauthorized aids. I understand that passing verifies my competency and issues an authentic platform Certificate of Completion.
                            </label>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="text-center pt-2">
                        <a href="final-assessment.php?state=exam" id="enterExamBtn" class="btn btn-primary-custom btn-lg px-5 py-3 rounded-pill disabled assessment-enter-cta shadow-sm" onclick="handleEnterExamClick(event)">
                            <i class="fa-solid fa-lock me-2 text-muted" id="enterExamLockIcon"></i>
                            <span id="enterExamBtnLabel">Acknowledge Pledge Above to Enter</span>
                        </a>
                        <div class="mt-3">
                            <a href="dashboard.php" class="text-muted small text-decoration-none">
                                <i class="fa-solid fa-arrow-left me-1"></i> Return to Dashboard
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- Interactive Client-side Scripting for Exam Engine -->
<script>
// Toggle Enter Exam button in Lobby
function toggleEnterExamBtn(checkbox) {
    const btn = document.getElementById('enterExamBtn');
    const container = document.getElementById('pledgeContainer');
    if (!btn) return;
    
    if (checkbox.checked) {
        btn.classList.remove('disabled');
        btn.innerHTML = '<i class="fa-solid fa-door-open me-2"></i> Enter Examination Hall <i class="fa-solid fa-arrow-right ms-2"></i>';
        if (container) {
            container.classList.add('pledge-verified');
            container.classList.remove('shake-highlight');
        }
    } else {
        btn.classList.add('disabled');
        btn.innerHTML = '<i class="fa-solid fa-lock me-2 text-muted" id="enterExamLockIcon"></i> <span id="enterExamBtnLabel">Acknowledge Pledge Above to Enter</span>';
        if (container) {
            container.classList.remove('pledge-verified');
        }
    }
}

function handleEnterExamClick(e) {
    const btn = document.getElementById('enterExamBtn');
    if (btn && btn.classList.contains('disabled')) {
        e.preventDefault();
        const container = document.getElementById('pledgeContainer');
        if (container) {
            container.classList.remove('shake-highlight');
            void container.offsetWidth; // trigger reflow
            container.classList.add('shake-highlight');
        }
        const chk = document.getElementById('pledgeCheck');
        if (chk) chk.focus();
    } else {
        if (typeof showAiSynthesizer === 'function') {
            showAiSynthesizer({
                title: 'Entering Examination Hall',
                icon: 'fa-solid fa-graduation-cap',
                steps: [
                    'Verifying candidate eligibility...',
                    'Generating 20-question randomized assessment...',
                    'Calibrating question distributions across 4 milestones...',
                    'Initializing timed examination environment...'
                ]
            });
        }
    }
}

function demoFastCheck() {
    const chk = document.getElementById('pledgeCheck');
    if (chk) {
        chk.checked = true;
        toggleEnterExamBtn(chk);
    }
}

<?php if ($examState === 'exam'): ?>
// -------------------------------------------------------------
// Exam Hall Engine: Timer, Navigation, Palette, and Submission
// -------------------------------------------------------------
let currentQuestion = 1;
const totalQuestions = 20;
let flaggedQuestions = new Set();
let answeredQuestions = new Set();

// 25-minute Countdown Timer (1500 seconds)
let timeRemaining = 25 * 60;
const timerDisplay = document.getElementById('examTimerDisplay');
const timerBadge = document.getElementById('examTimerBadge');

const examInterval = setInterval(function() {
    timeRemaining--;
    
    if (timeRemaining <= 0) {
        clearInterval(examInterval);
        alert("Time is up! Your examination is being submitted automatically.");
        document.getElementById('finalExamForm').submit();
        return;
    }

    const minutes = Math.floor(timeRemaining / 60);
    const seconds = timeRemaining % 60;
    const formatted = (minutes < 10 ? "0" : "") + minutes + ":" + (seconds < 10 ? "0" : "") + seconds;
    if (timerDisplay) {
        timerDisplay.textContent = formatted;
    }

    // Color states: Warning under 5 mins, Danger under 2 mins
    if (timerBadge) {
        if (timeRemaining <= 120) {
            timerBadge.className = 'exam-timer-pill timer-danger';
        } else if (timeRemaining <= 300) {
            timerBadge.className = 'exam-timer-pill timer-warning';
        }
    }
}, 1000);

// Navigate to specific question
function goToQuestion(qNum) {
    if (qNum < 1 || qNum > totalQuestions) return;

    // Hide current question block
    const curBlock = document.getElementById('qBlock_' + currentQuestion);
    if (curBlock) curBlock.style.display = 'none';

    // Remove active outline from old palette button
    const oldPBtn = document.getElementById('paletteBtn_' + currentQuestion);
    if (oldPBtn) oldPBtn.classList.remove('current');

    currentQuestion = qNum;

    // Show new question block
    const newBlock = document.getElementById('qBlock_' + currentQuestion);
    if (newBlock) newBlock.style.display = 'block';

    // Highlight new palette button
    const newPBtn = document.getElementById('paletteBtn_' + currentQuestion);
    if (newPBtn) newPBtn.classList.add('current');

    // Update progress ribbon text & bar
    const curNumSpan = document.getElementById('currentQuestionNum');
    if (curNumSpan) curNumSpan.textContent = currentQuestion;

    const bar = document.getElementById('examProgressBar');
    if (bar) {
        const pct = Math.round((currentQuestion / totalQuestions) * 100);
        bar.style.width = pct + '%';
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Mark question answered when radio is selected
function markAnswered(qNum, letter) {
    answeredQuestions.add(qNum);

    // Update option card visual selection
    const block = document.getElementById('qBlock_' + qNum);
    if (block) {
        block.querySelectorAll('.exam-option-card').forEach(card => card.classList.remove('selected'));
        const activeRadio = block.querySelector(`input[value="${letter}"]`);
        if (activeRadio) {
            activeRadio.checked = true;
            const parentLabel = activeRadio.closest('.exam-option-card');
            if (parentLabel) parentLabel.classList.add('selected');
        }
    }

    // Update palette button visual
    const pBtn = document.getElementById('paletteBtn_' + qNum);
    if (pBtn) {
        pBtn.classList.add('answered');
    }

    // Update summary text
    const summaryBadge = document.getElementById('paletteAnsweredCount');
    if (summaryBadge) {
        summaryBadge.textContent = `${answeredQuestions.size} / 20 Answered`;
    }
}

// Toggle flag for review
function toggleFlag(qNum) {
    const flagBtn = document.getElementById('flagBtn_' + qNum);
    const pBtn = document.getElementById('paletteBtn_' + qNum);

    if (flaggedQuestions.has(qNum)) {
        flaggedQuestions.delete(qNum);
        if (flagBtn) {
            flagBtn.classList.remove('flagged');
            flagBtn.innerHTML = '<i class="fa-regular fa-bookmark me-1"></i> Flag for Review';
        }
        if (pBtn) pBtn.classList.remove('flagged');
    } else {
        flaggedQuestions.add(qNum);
        if (flagBtn) {
            flagBtn.classList.add('flagged');
            flagBtn.innerHTML = '<i class="fa-solid fa-bookmark me-1"></i> Flagged';
        }
        if (pBtn) pBtn.classList.add('flagged');
    }
}

// Open Pre-submission review modal
function openSubmitModal() {
    const answeredCount = answeredQuestions.size;
    const unansweredCount = totalQuestions - answeredCount;
    const flaggedCount = flaggedQuestions.size;

    document.getElementById('modalAnsweredText').textContent = `${answeredCount} / 20`;
    document.getElementById('modalUnansweredText').textContent = `${unansweredCount}`;
    document.getElementById('modalFlaggedText').textContent = `${flaggedCount}`;

    const warningMsg = document.getElementById('modalWarningMessage');
    if (unansweredCount > 0) {
        warningMsg.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> You have <strong>${unansweredCount} unanswered</strong> questions. Unanswered questions will receive 0 points.`;
    } else {
        warningMsg.innerHTML = `<i class="fa-solid fa-circle-check text-success me-1"></i> All 20 questions answered. You are ready to submit!`;
    }

    const modal = new bootstrap.Modal(document.getElementById('submitConfirmModal'));
    modal.show();
}

<?php if (function_exists('isDemoAccount') && isDemoAccount()): 
    $finalDemoMap = [];
    foreach ($questions as $idx => $q) {
        $finalDemoMap[$idx + 1] = strtoupper(trim($q['correct_answer']));
    }
?>
function demoAutoFillFinalExam() {
    const answers = <?php echo json_encode($finalDemoMap); ?>;
    for (const [qNum, cor] of Object.entries(answers)) {
        markAnswered(parseInt(qNum), cor);
    }
}
<?php endif; ?>
<?php endif; ?>

<?php if ($showResult && $resultData && $resultData['passed']): ?>
// Confetti Canvas Animation on Passing
(function() {
    const canvas = document.getElementById('confettiCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = canvas.parentElement.offsetWidth;
    canvas.height = canvas.parentElement.offsetHeight;

    const pieces = [];
    const numberOfPieces = 75;
    const colors = ['#10b981', '#6366f1', '#06b6d4', '#f59e0b', '#ec4899'];

    for (let i = 0; i < numberOfPieces; i++) {
        pieces.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height - canvas.height,
            rotation: Math.random() * 360,
            size: Math.random() * 8 + 4,
            color: colors[Math.floor(Math.random() * colors.length)],
            speed: Math.random() * 3 + 2
        });
    }

    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach(p => {
            ctx.save();
            ctx.fillStyle = p.color;
            ctx.translate(p.x, p.y);
            ctx.rotate((p.rotation * Math.PI) / 180);
            ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size);
            ctx.restore();

            p.y += p.speed;
            p.rotation += 2;
            if (p.y > canvas.height) {
                p.y = -10;
                p.x = Math.random() * canvas.width;
            }
        });
        requestAnimationFrame(draw);
    }
    draw();
})();
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>
