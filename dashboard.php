<?php
/**
 * Unified Learning Dashboard - dashboard.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';

// Enforce login
requireLogin();

// If admin visits dashboard, route them to their analytics panel
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pageTitle = "Dashboard";
$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];
$userName = $currentUser['name'];

// Check if this specific user has an active skill journey
$pdo = getDbConnection();
$hasActiveSkill = false;
$activeJourney = null;
$roadmap = null;
$milestones = [];
$milestoneResources = [];
$currentMilestone = null;
$nextMilestone = null;
$completedCount = 0;
$totalMilestones = 4;
$completionPercent = 0;
$averageScore = 0;
$quizAttempts = [];
$streakDays = 1;

try {
    $journeyStmt = $pdo->prepare("
        SELECT j.*, s.name AS skill_name, s.difficulty AS skill_difficulty, c.name AS category_name
        FROM user_skill_journeys j
        JOIN skills s ON j.skill_id = s.id
        JOIN skill_categories c ON s.category_id = c.id
        WHERE j.user_id = :uid AND j.status = 'active'
        LIMIT 1
    ");
    $journeyStmt->execute([':uid' => $userId]);
    $activeJourney = $journeyStmt->fetch();

    if ($activeJourney) {
        $hasActiveSkill = true;

        // Fetch roadmap metadata
        $rmStmt = $pdo->prepare("
            SELECT * FROM roadmaps 
            WHERE user_skill_journey_id = :jid 
            ORDER BY id DESC LIMIT 1
        ");
        $rmStmt->execute([':jid' => $activeJourney['id']]);
        $roadmap = $rmStmt->fetch();

        // Self-healing: If journey exists without roadmap, generate one now
        if (!$roadmap) {
            require_once 'includes/gemini.php';
            $roadmapData = generateAiRoadmap($activeJourney['skill_name'], $activeJourney['category_name'], $activeJourney['current_level'], $activeJourney['skill_id'], $pdo);
            saveRoadmapToDatabase($pdo, $activeJourney['id'], $roadmapData, $activeJourney['skill_id']);

            $rmStmt->execute([':jid' => $activeJourney['id']]);
            $roadmap = $rmStmt->fetch();
        }

        if ($roadmap) {
            $msStmt = $pdo->prepare("
                SELECT rm.*
                FROM roadmap_milestones rm
                WHERE rm.roadmap_id = :rid
                ORDER BY rm.sequence_no ASC
            ");
            $msStmt->execute([':rid' => $roadmap['id']]);
            $milestones = $msStmt->fetchAll(PDO::FETCH_ASSOC);

            // Map user's latest quiz attempt for each milestone
            try {
                $qaMapStmt = $pdo->prepare("
                    SELECT roadmap_milestone_id, score, percentage, passed
                    FROM milestone_quiz_attempts
                    WHERE user_id = :uid
                    ORDER BY id ASC
                ");
                $qaMapStmt->execute([':uid' => $userId]);
                $userAttempts = $qaMapStmt->fetchAll(PDO::FETCH_ASSOC);
                $latestAttempts = [];
                foreach ($userAttempts as $att) {
                    $latestAttempts[$att['roadmap_milestone_id']] = $att;
                }

                foreach ($milestones as &$m) {
                    if (isset($latestAttempts[$m['id']])) {
                        $m['latest_score'] = $latestAttempts[$m['id']]['score'];
                        $m['latest_percentage'] = $latestAttempts[$m['id']]['percentage'];
                        $m['latest_passed'] = $latestAttempts[$m['id']]['passed'];
                    } else {
                        $m['latest_score'] = null;
                        $m['latest_percentage'] = null;
                        $m['latest_passed'] = null;
                    }
                }
                unset($m);
            } catch (PDOException $e) {}

            $totalMilestones = count($milestones) > 0 ? count($milestones) : 4;
            foreach ($milestones as $m) {
                if ($m['status'] === 'completed') {
                    $completedCount++;
                } elseif ($m['status'] === 'current' && !$currentMilestone) {
                    $currentMilestone = $m;
                } elseif ($m['status'] === 'locked' && !$nextMilestone && $currentMilestone) {
                    $nextMilestone = $m;
                }
            }

            // Fallback for current milestone if none explicitly marked current
            if (!$currentMilestone && !empty($milestones)) {
                if ($completedCount === $totalMilestones) {
                    $currentMilestone = end($milestones);
                } else {
                    $currentMilestone = $milestones[0];
                }
            }

            $completionPercent = ($totalMilestones > 0) ? round(($completedCount / $totalMilestones) * 100) : 0;

            // Fetch resources for all milestones of this roadmap
            $milestoneIds = array_column($milestones, 'id');
            if (!empty($milestoneIds)) {
                $inQuery = implode(',', array_map('intval', $milestoneIds));
                $resStmt = $pdo->query("SELECT * FROM roadmap_resources WHERE roadmap_milestone_id IN ($inQuery)");
                if ($resStmt) {
                    while ($rRow = $resStmt->fetch(PDO::FETCH_ASSOC)) {
                        $milestoneResources[$rRow['roadmap_milestone_id']][] = $rRow;
                    }
                }
            }
        }

        // Fetch recent quiz attempts for user
        $qaStmt = $pdo->prepare("
            SELECT qa.*, rm.title AS milestone_title, rm.sequence_no
            FROM milestone_quiz_attempts qa
            JOIN roadmap_milestones rm ON qa.roadmap_milestone_id = rm.id
            WHERE qa.user_id = :uid
            ORDER BY qa.attempted_at DESC
            LIMIT 5
        ");
        $qaStmt->execute([':uid' => $userId]);
        $quizAttempts = $qaStmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate average quiz score
        $avgStmt = $pdo->prepare("
            SELECT AVG(percentage) as avg_score 
            FROM milestone_quiz_attempts 
            WHERE user_id = :uid
        ");
        $avgStmt->execute([':uid' => $userId]);
        $avgRow = $avgStmt->fetch(PDO::FETCH_ASSOC);
        $averageScore = (!empty($avgRow['avg_score'])) ? round((float)$avgRow['avg_score'], 1) : 0;

        // Calculate active streak days
        $streakStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT activity_date) as streak 
            FROM learning_activity 
            WHERE user_id = :uid AND activity_date >= CURRENT_DATE - INTERVAL 7 DAY
        ");
        $streakStmt->execute([':uid' => $userId]);
        $streakRow = $streakStmt->fetch(PDO::FETCH_ASSOC);
        $streakDays = max(1, (int)($streakRow['streak'] ?? 1));
    }
} catch (PDOException $e) {
    $hasActiveSkill = false;
}

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'overview'; // 'overview', 'roadmap', 'progress'

require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Flash Notifications -->
    <?php if ($flashSuccess = getFlashMessage('success')): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> <?php echo htmlspecialchars($flashSuccess); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashWarning = getFlashMessage('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo htmlspecialchars($flashWarning); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Welcome Header Banner (Skill Studio AI Inspired) -->
    <div class="card card-majestic dashboard-welcome-banner p-4 mb-4 border-0" style="background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.12), transparent 55%), radial-gradient(circle at bottom left, rgba(6, 182, 212, 0.08), transparent 55%), var(--card-bg);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1">
                        <i class="fa-solid fa-shapes me-1"></i> Unified Learning Hub
                    </span>
                    <?php if ($hasActiveSkill): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                            <i class="fa-solid fa-bolt me-1"></i> <?php echo htmlspecialchars($activeJourney['skill_name']); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Welcome back, <?php echo htmlspecialchars($userName); ?>!</h2>
                <p class="text-muted small mb-0">Here's your real-time learning telemetry, active roadmaps, and competency analytics.</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($hasActiveSkill): ?>
                    <div class="d-none d-lg-flex align-items-center gap-2 px-3 py-2 rounded-3 me-2" style="background: var(--border-color);">
                        <i class="fa-solid fa-fire text-warning fs-4"></i>
                        <div>
                            <span class="d-block fw-bold fs-6 lh-1"><?php echo $streakDays; ?> Days</span>
                            <small class="text-muted" style="font-size: 0.72rem;">Active Momentum</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#dropSkillModal">
                        <i class="fa-solid fa-trash-can me-1"></i> Drop Track
                    </button>
                <?php else: ?>
                    <a href="choose-skill.php" class="btn btn-primary-custom btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-plus me-1"></i> Choose Skill
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($hasActiveSkill): 
        // Compute SVG circle stroke offset for 86px ring (radius 38, circumference 238.76)
        $ringCircumference = 238.76;
        $ringOffset = $ringCircumference - ($ringCircumference * ($completionPercent / 100));
        
        // Days of week array for 7-day streak bubbles (Image 2)
        $daysOfWeek = [
            1 => ['label' => 'M', 'full' => 'Mon'],
            2 => ['label' => 'T', 'full' => 'Tue'],
            3 => ['label' => 'W', 'full' => 'Wed'],
            4 => ['label' => 'T', 'full' => 'Thu'],
            5 => ['label' => 'F', 'full' => 'Fri'],
            6 => ['label' => 'S', 'full' => 'Sat'],
            7 => ['label' => 'S', 'full' => 'Sun'],
        ];
        $currentIsoDay = (int)date('N'); // 1 = Mon .. 7 = Sun
    ?>
        <!-- ==================================================================== -->
        <!-- UNIFIED LEARNING HUB NAVIGATION TABS                                -->
        <!-- ==================================================================== -->
        <div class="card card-majestic dashboard-tab-container p-2 mb-4 border-0">
            <ul class="nav nav-pills nav-fill gap-2" id="dashboardTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold rounded-pill py-2 <?php echo ($activeTab === 'overview') ? 'active' : ''; ?>" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview-pane" type="button" role="tab">
                        <i class="fa-solid fa-gauge-high me-2"></i> Track Overview
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold rounded-pill py-2 <?php echo ($activeTab === 'roadmap') ? 'active' : ''; ?>" id="roadmap-tab" data-bs-toggle="tab" data-bs-target="#roadmap-pane" type="button" role="tab">
                        <i class="fa-solid fa-map-location-dot me-2"></i> Interactive Roadmap
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold rounded-pill py-2 <?php echo ($activeTab === 'progress') ? 'active' : ''; ?>" id="progress-tab" data-bs-toggle="tab" data-bs-target="#progress-pane" type="button" role="tab">
                        <i class="fa-solid fa-chart-line me-2"></i> Progress & Analytics
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="dashboardTabContent">
            
            <!-- ================================================================ -->
            <!-- TAB 1: OVERVIEW PANE (Dribbble LMS Reference 1 & 2)              -->
            <!-- ================================================================ -->
            <div class="tab-pane fade <?php echo ($activeTab === 'overview') ? 'show active' : ''; ?>" id="overview-pane" role="tabpanel">
                <div class="row g-4 mb-4">
                    
                    <!-- Left Column: Learner Profile Hero Card & Active Mission -->
                    <div class="col-lg-7">
                        <!-- Dribbble Style Hero Profile Card -->
                        <div class="card-hero-profile mb-4">
                            <div class="d-flex flex-column flex-sm-row align-items-center gap-3 mb-4 text-center text-sm-start position-relative" style="z-index: 2;">
                                <!-- Circular Avatar Ring with Live SVG Progress -->
                                <div class="avatar-ring-wrapper">
                                    <svg class="avatar-ring-svg" viewBox="0 0 86 86">
                                        <circle class="avatar-ring-bg" cx="43" cy="43" r="38"></circle>
                                        <circle class="avatar-ring-progress" cx="43" cy="43" r="38" 
                                                stroke-dasharray="<?php echo $ringCircumference; ?>" 
                                                stroke-dashoffset="<?php echo $ringOffset; ?>"></circle>
                                    </svg>
                                    <div class="avatar-inner-box">
                                        <i class="fa-regular fa-user"></i>
                                    </div>
                                </div>
                                
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2 mb-1">
                                        <h3 class="fw-bold mb-0 text-white"><?php echo htmlspecialchars($userName); ?></h3>
                                        <span class="badge rounded-pill" style="background: rgba(255, 255, 255, 0.22); color: #fff; font-size: 0.75rem;">
                                            <i class="fa-solid fa-circle-check text-warning me-1"></i> Active Scholar
                                        </span>
                                    </div>
                                    <p class="mb-0 text-white-50 small">
                                        Track: <strong class="text-white"><?php echo htmlspecialchars($activeJourney['skill_name']); ?></strong> • <?php echo htmlspecialchars($activeJourney['category_name'] ?? 'General'); ?>
                                    </p>
                                </div>
                            </div>

                            <!-- 3 Glass Metric Pills (Image 1 Signature) -->
                            <div class="row g-2 position-relative" style="z-index: 2;">
                                <div class="col-4">
                                    <div class="glass-stat-pill">
                                        <span class="d-block small text-white-50" style="font-size: 0.72rem;">Track Completion</span>
                                        <strong class="fs-4 text-white d-block"><?php echo $completionPercent; ?>%</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="glass-stat-pill">
                                        <span class="d-block small text-white-50" style="font-size: 0.72rem;">Stages Cleared</span>
                                        <strong class="fs-4 text-white d-block"><?php echo $completedCount; ?> / <?php echo $totalMilestones; ?></strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="glass-stat-pill">
                                        <span class="d-block small text-white-50" style="font-size: 0.72rem;">Current Level</span>
                                        <strong class="fs-5 text-white d-block text-truncate" title="<?php echo htmlspecialchars($activeJourney['current_level'] ?? 'Beginner'); ?>">
                                            <?php echo htmlspecialchars($activeJourney['current_level'] ?? 'Beginner'); ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Active Mission Workspace Resume Card -->
                        <div class="card card-majestic p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <span class="text-primary fw-bold small text-uppercase" style="letter-spacing: 0.5px;">Current Learning Goal</span>
                                    <h4 class="fw-bold mb-1">
                                        <?php if ($currentMilestone): ?>
                                            Stage <?php echo (int)$currentMilestone['sequence_no']; ?>: <?php echo htmlspecialchars($currentMilestone['title']); ?>
                                        <?php else: ?>
                                            All Milestones Complete!
                                        <?php endif; ?>
                                    </h4>
                                </div>
                                <?php if ($completedCount >= $totalMilestones): ?>
                                    <span class="badge badge-status badge-completed"><i class="fa-solid fa-check-double me-1"></i> Qualified</span>
                                <?php else: ?>
                                    <span class="badge badge-status badge-current"><i class="fa-solid fa-spinner fa-spin me-1"></i> In Progress</span>
                                <?php endif; ?>
                            </div>

                            <p class="text-muted small mb-4">
                                <?php echo htmlspecialchars($currentMilestone['goal'] ?? ($currentMilestone['description'] ?? 'Review learning resources and prepare for the evaluation quiz.')); ?>
                            </p>

                            <!-- Mini Stepper Bar -->
                            <div class="mb-4">
                                <div class="d-flex justify-content-between text-muted small mb-2">
                                    <span>Milestones Roadmap Stepper</span>
                                    <span class="fw-semibold text-primary"><?php echo $completedCount; ?> of <?php echo $totalMilestones; ?> Cleared (<?php echo $completionPercent; ?>%)</span>
                                </div>
                                <div class="progress progress-custom">
                                    <div class="progress-bar progress-bar-custom" role="progressbar" style="width: <?php echo $completionPercent; ?>%"></div>
                                </div>
                            </div>

                            <!-- Action CTAs -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top" style="border-color: var(--border-color) !important;">
                                <button class="btn btn-outline-custom btn-sm rounded-pill" onclick="switchDashboardTab('roadmap')">
                                    <i class="fa-solid fa-map me-1"></i> View Interactive Roadmap
                                </button>
                                <?php if ($currentMilestone && $completedCount < $totalMilestones): ?>
                                    <a href="milestone.php?id=<?php echo $currentMilestone['id']; ?>" class="btn btn-primary-custom rounded-pill px-4">
                                        <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Enter Milestone Workspace &rarr;
                                    </a>
                                <?php elseif ($completedCount >= $totalMilestones): ?>
                                    <a href="final-assessment.php" class="btn btn-success rounded-pill px-4">
                                        <i class="fa-solid fa-award me-2"></i> Take Final Certification Exam
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: 4 Squircle KPI Cards (Image 2 & 3 Signature) -->
                    <div class="col-lg-5">
                        <div class="row g-3 mb-4">
                            
                            <!-- KPI Card 1: Average Quiz Score -->
                            <div class="col-6 col-md-6">
                                <div class="card card-majestic p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="icon-squircle icon-squircle-primary">
                                            <i class="fa-solid fa-graduation-cap"></i>
                                        </div>
                                        <?php if ($averageScore >= 70): ?>
                                            <span class="metric-pill-badge metric-pill-success">
                                                <i class="fa-solid fa-arrow-trend-up"></i> Passing
                                            </span>
                                        <?php else: ?>
                                            <span class="metric-pill-badge metric-pill-primary">
                                                <i class="fa-solid fa-circle-info"></i> Target ≥70%
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-muted small d-block">Avg Quiz Score</span>
                                    <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;">
                                        <?php echo $averageScore > 0 ? $averageScore . '%' : 'N/A'; ?>
                                    </h3>
                                    <small class="text-muted" style="font-size: 0.72rem;">Verified by AI assessment</small>
                                </div>
                            </div>

                            <!-- KPI Card 2: Weekly Momentum Streak with 7-Day Bubbles -->
                            <div class="col-6 col-md-6">
                                <div class="card card-majestic p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="icon-squircle icon-squircle-warning">
                                            <i class="fa-solid fa-fire"></i>
                                        </div>
                                        <span class="metric-pill-badge metric-pill-warning">
                                            <i class="fa-solid fa-bolt"></i> Active
                                        </span>
                                    </div>
                                    <span class="text-muted small d-block">Momentum Streak</span>
                                    <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">
                                        <?php echo $streakDays; ?> <span class="fs-6 fw-normal text-muted">Days</span>
                                    </h3>
                                    
                                    <!-- 7-Day Streak Bubbles Row (Dribbble Image 2) -->
                                    <div class="streak-bubble-row">
                                        <?php foreach ($daysOfWeek as $isoIndex => $dayMeta): 
                                             $isActive = ($isoIndex <= $currentIsoDay && ($currentIsoDay - $isoIndex) < $streakDays);
                                             $isToday = ($isoIndex === $currentIsoDay);
                                        ?>
                                            <div class="streak-bubble <?php echo $isActive ? 'active' : ''; ?> <?php echo $isToday ? 'today' : ''; ?>" 
                                                 title="<?php echo $dayMeta['full'] . ($isActive ? ' - Active' : ''); ?>">
                                                <?php if ($isActive && !$isToday): ?>
                                                    <i class="fa-solid fa-check" style="font-size: 0.65rem;"></i>
                                                <?php else: ?>
                                                    <?php echo $dayMeta['label']; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- KPI Card 3: Milestone Velocity -->
                            <div class="col-6 col-md-6">
                                <div class="card card-majestic p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="icon-squircle icon-squircle-cyan">
                                            <i class="fa-solid fa-list-check"></i>
                                        </div>
                                        <span class="metric-pill-badge metric-pill-primary">
                                            Stage <?php echo min(4, $completedCount + 1); ?> / 4
                                        </span>
                                    </div>
                                    <span class="text-muted small d-block">Milestones Done</span>
                                    <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;">
                                        <?php echo $completedCount; ?> of <?php echo $totalMilestones; ?>
                                    </h3>
                                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo $totalMilestones - $completedCount; ?> stages remaining</small>
                                </div>
                            </div>

                            <!-- KPI Card 4: Track Competency & Badges -->
                            <div class="col-6 col-md-6">
                                <div class="card card-majestic p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="icon-squircle icon-squircle-purple">
                                            <i class="fa-solid fa-award"></i>
                                        </div>
                                        <a href="achievements.php" class="metric-pill-badge metric-pill-primary text-decoration-none">
                                            Badges &rarr;
                                        </a>
                                    </div>
                                    <span class="text-muted small d-block">Track Competency</span>
                                    <h3 class="fw-bold mb-0 fs-5" style="letter-spacing: -0.5px;">
                                        <?php 
                                        if ($completedCount >= $totalMilestones) {
                                            echo 'Mastery Certified';
                                        } elseif ($completedCount >= 2) {
                                            echo 'Practitioner';
                                        } elseif ($completedCount >= 1) {
                                            echo 'Apprentice';
                                        } else {
                                            echo 'Novice Explorer';
                                        }
                                        ?>
                                    </h3>
                                    <small class="text-muted" style="font-size: 0.72rem;">
                                        <?php echo ($completedCount >= $totalMilestones) ? 'Final certification unlocked' : 'SkillCraft Verified Standard'; ?>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Milestone Navigation Strip -->
                        <div class="card card-majestic p-3">
                            <span class="text-muted small fw-bold text-uppercase d-block mb-2" style="font-size: 0.72rem; letter-spacing: 0.5px;">Track Milestones Quick Jump</span>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($milestones as $mItem): 
                                    $mSeq = (int)$mItem['sequence_no'];
                                    $mIsDone = ($mItem['status'] === 'completed');
                                    $mIsCurr = ($mItem['status'] === 'current');
                                    $mIsLock = ($mItem['status'] === 'locked');
                                ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3" style="background: var(--bg-color);">
                                        <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                            <span class="badge rounded-circle d-flex align-items-center justify-content-center" 
                                                  style="width: 26px; height: 26px; <?php echo $mIsDone ? 'background: var(--success); color: #fff;' : ($mIsCurr ? 'background: var(--primary); color: #fff;' : 'background: var(--border-color); color: var(--text-muted);'); ?>">
                                                <?php echo $mIsDone ? '<i class="fa-solid fa-check" style="font-size: 0.7rem;"></i>' : $mSeq; ?>
                                            </span>
                                            <span class="small fw-semibold text-truncate <?php echo $mIsCurr ? 'text-primary' : ''; ?>">
                                                <?php echo htmlspecialchars($mItem['title']); ?>
                                            </span>
                                        </div>
                                        <div>
                                            <?php if (!$mIsLock): ?>
                                                <a href="milestone.php?id=<?php echo $mItem['id']; ?>" class="btn btn-outline-custom btn-sm py-0 px-2 rounded-pill" style="font-size: 0.75rem;">
                                                    Open
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-muted rounded-pill" style="font-size: 0.7rem;">
                                                    <i class="fa-solid fa-lock"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- ================================================================ -->
            <!-- TAB 2: INTERACTIVE ROADMAP PANE (Tech-Tree Redesign)             -->
            <!-- ================================================================ -->
            <div class="tab-pane fade <?php echo ($activeTab === 'roadmap') ? 'show active' : ''; ?>" id="roadmap-pane" role="tabpanel">
                
                <!-- Printable Roadmap Study Sheet Header (Visible Only When Printing / PDF Export) -->
                <div class="roadmap-study-sheet-header d-none d-print-block">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h2 class="fw-bold mb-0 text-primary">SkillCraft Curriculum Study Guide</h2>
                            <small class="text-muted">Personal Skill Development Platform &bull; Structured Learning Checklist</small>
                        </div>
                        <div class="text-end">
                            <span class="badge border border-dark text-dark px-3 py-1 font-monospace">OFFICIAL STUDENT STUDY GUIDE</span>
                        </div>
                    </div>
                    <div class="p-3 rounded mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="row g-2 small">
                            <div class="col-6"><strong>Student:</strong> <?php echo htmlspecialchars($userName); ?> (<?php echo htmlspecialchars($userEmail); ?>)</div>
                            <div class="col-6"><strong>Skill Track:</strong> <?php echo htmlspecialchars($activeJourney['skill_name']); ?> (<?php echo htmlspecialchars($activeJourney['current_level'] ?? 'Beginner'); ?>)</div>
                            <div class="col-6"><strong>Curriculum Track ID:</strong> #RDMP-<?php echo (int)($roadmap['id'] ?? 0); ?></div>
                            <div class="col-6"><strong>Export Date:</strong> <?php echo date('F j, Y'); ?></div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Milestone Tech-Tree Spine Column -->
                    <div class="col-lg-8 roadmap-print-col">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
                            <div>
                                <h3 class="fw-bold mb-1">
                                    <i class="fa-solid fa-map-location-dot text-primary me-2"></i>
                                    <?php echo htmlspecialchars($roadmap['title'] ?? ($activeJourney['skill_name'] . ' Roadmap')); ?>
                                </h3>
                                <p class="text-muted small mb-0">
                                    <?php echo htmlspecialchars($roadmap['overview'] ?? 'Structured 4-stage guided progression.'); ?>
                                </p>
                            </div>
                            <div class="d-flex flex-wrap gap-2 align-items-center no-print">
                                <?php if (($roadmap['generation_status'] ?? '') === 'ai_generated'): ?>
                                    <span class="badge rounded-pill px-3 py-2 text-white" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Google Gemini AI
                                    </span>
                                <?php else: ?>
                                    <span class="badge rounded-pill px-3 py-2 bg-secondary text-white">
                                        <i class="fa-solid fa-shield-halved me-1"></i> Verified Curriculum
                                    </span>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-custom btn-sm rounded-pill px-3 py-1.5 shadow-sm" onclick="exportStudyGuide()" title="Export structured Study Guide as PDF or Print">
                                    <i class="fa-solid fa-file-pdf text-danger me-1"></i> Export Study Guide (PDF)
                                </button>
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2" title="AI recommendations may vary. External video links are optional study aids.">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Resources Optional / Can Skip
                                </span>
                            </div>
                        </div>

                        <!-- Guidance Banner Explaining the Workspace Flow -->
                        <div class="card card-majestic p-3 p-md-4 mb-4 border-start border-4 border-primary no-print">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-squircle icon-squircle-primary flex-shrink-0">
                                    <i class="fa-solid fa-chalkboard-user"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-1">How This Interactive Roadmap Operates</h6>
                                    <p class="text-muted small mb-0">
                                        Click <strong class="text-primary">"Enter Milestone Workspace"</strong> on any unlocked stage to access its dedicated classroom with actionable checklist items, verified video masterclasses, and knowledge tests. <span class="text-warning-emphasis fw-semibold"><i class="fa-solid fa-circle-info ms-1 me-1"></i> Video resources are optional study aids and can be skipped if you use other learning materials.</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Majestic Tech-Tree Connected Timeline -->
                        <div class="tech-tree-wrapper">
                            <div class="tech-tree-spine"></div>
                            
                            <?php foreach ($milestones as $m): 
                                $seq = (int)$m['sequence_no'];
                                $isCompleted = ($m['status'] === 'completed');
                                $isCurrent = ($m['status'] === 'current');
                                $isLocked = ($m['status'] === 'locked');
                                
                                $tasks = [];
                                if (!empty($m['learning_tasks'])) {
                                    $decoded = json_decode($m['learning_tasks'], true);
                                    if (is_array($decoded)) {
                                        $tasks = $decoded;
                                    } else {
                                        $tasks = array_filter(array_map('trim', explode(';', $m['learning_tasks'])));
                                    }
                                }
                                $taskCount = count($tasks) > 0 ? count($tasks) : 3;
                                
                                $resList = $milestoneResources[$m['id']] ?? [];
                                $videoCount = 0;
                                $docCount = 0;
                                foreach ($resList as $rItem) {
                                    if (strtolower($rItem['resource_type'] ?? '') === 'video' || (function_exists('extractYoutubeId') && extractYoutubeId($rItem['url'] ?? ''))) {
                                        $videoCount++;
                                    } else {
                                        $docCount++;
                                    }
                                }
                                if ($videoCount === 0) $videoCount = 2; // guaranteed in workspace
                                if ($docCount === 0) $docCount = 2;
                            ?>
                                <div class="tech-tree-node">
                                    <!-- Node Marker Dot on Tech Tree Spine -->
                                    <div class="tech-tree-marker <?php echo $isCompleted ? 'completed' : ($isCurrent ? 'current' : ''); ?>">
                                        <?php if ($isCompleted): ?>
                                            <i class="fa-solid fa-check"></i>
                                        <?php elseif ($isLocked): ?>
                                            <i class="fa-solid fa-lock" style="font-size: 0.85rem;"></i>
                                        <?php else: ?>
                                            <?php echo $seq; ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Majestic Milestone Card -->
                                    <div class="card card-majestic milestone-majestic-card p-4 <?php echo $isCompleted ? 'state-completed' : ($isCurrent ? 'state-current' : 'state-locked'); ?>">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <?php if ($isCompleted): ?>
                                                    <span class="badge badge-status badge-completed mb-1">
                                                        <i class="fa-solid fa-circle-check me-1"></i> Stage <?php echo $seq; ?> Cleared
                                                    </span>
                                                <?php elseif ($isCurrent): ?>
                                                    <span class="badge badge-status badge-current mb-1">
                                                        <i class="fa-solid fa-circle-play fa-fade me-1"></i> Stage <?php echo $seq; ?> Active Workspace
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-status badge-locked mb-1">
                                                        <i class="fa-solid fa-lock me-1"></i> Stage <?php echo $seq; ?> Locked
                                                    </span>
                                                <?php endif; ?>
                                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($m['title']); ?></h5>
                                            </div>
                                            <div>
                                                <?php if ($isCompleted): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-semibold rounded-pill">
                                                        Quiz Passed (<?php echo round($m['latest_percentage'] ?? 100); ?>%)
                                                    </span>
                                                <?php elseif ($isCurrent): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 fw-semibold rounded-pill">
                                                        In Progress
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-muted px-2 py-1 rounded-pill">
                                                        Prerequisite Required
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <p class="text-muted small mb-3">
                                            <?php echo htmlspecialchars($m['goal'] ?: $m['description']); ?>
                                        </p>

                                        <!-- Milestone Content Summary Badges -->
                                        <div class="d-flex flex-wrap gap-2 align-items-center mb-4">
                                            <span class="badge rounded-pill bg-light text-dark border px-3 py-1 small">
                                                <i class="fa-solid fa-list-check text-primary me-1"></i> <?php echo $taskCount; ?> Actionable Tasks
                                            </span>
                                            <span class="badge rounded-pill bg-light text-dark border px-3 py-1 small">
                                                <i class="fa-brands fa-youtube text-danger me-1"></i> <?php echo $videoCount; ?>+ Video Masterclasses
                                            </span>
                                            <span class="badge rounded-pill bg-light text-dark border px-3 py-1 small">
                                                <i class="fa-solid fa-book-bookmark text-info me-1"></i> <?php echo $docCount; ?> Reading Guides
                                            </span>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2 no-print" style="border-color: var(--border-color) !important;">
                                            <?php if ($isCompleted): ?>
                                                <span class="text-success small fw-semibold">
                                                    <i class="fa-solid fa-award me-1"></i> Competency Achieved
                                                </span>
                                                <a href="milestone.php?id=<?php echo $m['id']; ?>" class="btn btn-outline-custom btn-sm rounded-pill px-3">
                                                    <i class="fa-solid fa-book-open-reader me-1"></i> Review Workspace &rarr;
                                                </a>
                                            <?php elseif ($isCurrent): ?>
                                                <span class="text-muted small">
                                                    <i class="fa-solid fa-arrow-turn-up text-primary me-1"></i> Next: complete tasks & pass quiz (&ge; 70%)
                                                </span>
                                                <a href="milestone.php?id=<?php echo $m['id']; ?>" class="btn btn-primary-custom rounded-pill px-4 py-2 fw-semibold">
                                                    <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Enter Milestone Workspace &rarr;
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">
                                                    Pass Milestone <?php echo $seq - 1; ?> quiz to unlock this workspace
                                                </span>
                                                <button class="btn btn-secondary btn-sm rounded-pill px-3" disabled>
                                                    <i class="fa-solid fa-lock me-1"></i> Locked
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Right Column: Final Assessment Readiness -->
                    <div class="col-lg-4 no-print">
                        <div class="card card-majestic p-4 sticky-top" style="top: 90px;">
                            <h5 class="fw-bold mb-3"><i class="fa-solid fa-award text-warning me-2"></i> Certification Readiness</h5>
                            
                            <div class="progress progress-custom mb-2">
                                <div class="progress-bar progress-bar-custom" style="width: <?php echo $completionPercent; ?>%;"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-4">
                                <span>Track Progress: <?php echo $completionPercent; ?>%</span>
                                <span><?php echo $completedCount; ?> / <?php echo $totalMilestones; ?> Milestones</span>
                            </div>

                            <?php if ($completedCount >= $totalMilestones): ?>
                                <div class="alert alert-success small mb-4 rounded-3">
                                    <i class="fa-solid fa-circle-check me-1"></i> All 4 milestones completed! You are fully qualified to take the comprehensive Final Assessment exam.
                                </div>
                                <a href="final-assessment.php" class="btn btn-primary-custom w-100 py-2 rounded-pill">
                                    <i class="fa-solid fa-award me-2"></i> Start Final Assessment
                                </a>
                            <?php else: ?>
                                <div class="alert alert-warning small mb-4 rounded-3">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Complete all 4 milestone quizzes with &ge; 70% to unlock the SkillCraft verified final assessment.
                                </div>
                                <button class="btn btn-outline-secondary w-100 py-2 rounded-pill" disabled>
                                    <i class="fa-solid fa-lock me-2"></i> Final Assessment Locked
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================================================================ -->
            <!-- TAB 3: PROGRESS & ANALYTICS PANE (Dribbble 1 & 2 Inspired)       -->
            <!-- ================================================================ -->
            <div class="tab-pane fade <?php echo ($activeTab === 'progress') ? 'show active' : ''; ?>" id="progress-pane" role="tabpanel">
                <!-- Top Metric Strip -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card card-majestic p-3 text-center">
                            <div class="icon-squircle icon-squircle-primary mx-auto mb-2">
                                <i class="fa-solid fa-chart-pie"></i>
                            </div>
                            <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo $completionPercent; ?>%</h3>
                            <small class="text-muted fw-semibold">Overall Completion</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-majestic p-3 text-center">
                            <div class="icon-squircle icon-squircle-cyan mx-auto mb-2">
                                <i class="fa-solid fa-check-double"></i>
                            </div>
                            <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo $completedCount; ?> / <?php echo $totalMilestones; ?></h3>
                            <small class="text-muted fw-semibold">Milestones Cleared</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-majestic p-3 text-center">
                            <div class="icon-squircle icon-squircle-warning mx-auto mb-2">
                                <i class="fa-solid fa-fire"></i>
                            </div>
                            <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo $streakDays; ?> Days</h3>
                            <small class="text-muted fw-semibold">Momentum Streak</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-majestic p-3 text-center">
                            <div class="icon-squircle icon-squircle-success mx-auto mb-2">
                                <i class="fa-solid fa-star"></i>
                            </div>
                            <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo $averageScore > 0 ? $averageScore . '%' : 'N/A'; ?></h3>
                            <small class="text-muted fw-semibold">Average Quiz Score</small>
                        </div>
                    </div>
                </div>

                <!-- Spline Wave Chart (Image 2) & Competency Radar Chart (Image 1) -->
                <div class="row g-4 mb-4">
                    <!-- Smooth Spline Wave Chart -->
                    <div class="col-lg-7">
                        <div class="card card-majestic p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0">
                                        <i class="fa-solid fa-chart-line text-primary me-2"></i> Milestone Quiz Score Progression
                                    </h5>
                                    <small class="text-muted">Smooth bezier trajectory across curriculum milestones</small>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 small">
                                    Passing Bar: 70%
                                </span>
                            </div>
                            <div style="height: 290px; position: relative;">
                                <canvas id="dashboardQuizSplineChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Dribbble Radar Competency Chart (Oliver Cranston Image 1) -->
                    <div class="col-lg-5">
                        <div class="card card-majestic p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0">
                                        <i class="fa-solid fa-hexagon-nodes text-primary me-2"></i> Competency Radar
                                    </h5>
                                    <small class="text-muted">Domain mastery across 4 pillars</small>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small">
                                    Dynamic AI
                                </span>
                            </div>
                            <div style="height: 290px; position: relative;">
                                <canvas id="dashboardCompetencyRadarChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quiz Attempts History Table -->
                <div class="card card-majestic p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">
                            <i class="fa-solid fa-history text-primary me-2"></i> Recent Quiz Assessment History
                        </h5>
                        <small class="text-muted">Recorded milestone quiz submissions</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Milestone Stage</th>
                                    <th>Score Percentage</th>
                                    <th>Status Result</th>
                                    <th>Date Attempted</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($quizAttempts)): ?>
                                    <?php foreach ($quizAttempts as $qa): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-primary">Stage <?php echo (int)$qa['sequence_no']; ?>:</strong> 
                                                <?php echo htmlspecialchars($qa['milestone_title']); ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="fw-bold <?php echo ($qa['percentage'] >= 70) ? 'text-success' : 'text-danger'; ?>">
                                                        <?php echo round($qa['percentage']); ?>%
                                                    </span>
                                                    <div class="progress progress-custom flex-grow-1 d-none d-sm-block" style="width: 80px; height: 6px;">
                                                        <div class="progress-bar <?php echo ($qa['percentage'] >= 70) ? 'bg-success' : 'bg-danger'; ?>" style="width: <?php echo min(100, round($qa['percentage'])); ?>%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($qa['passed'])): ?>
                                                    <span class="badge bg-success text-white rounded-pill px-3 py-1">
                                                        <i class="fa-solid fa-check me-1"></i> Passed
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger text-white rounded-pill px-3 py-1">
                                                        <i class="fa-solid fa-xmark me-1"></i> Retake Needed
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y • h:i A', strtotime($qa['attempted_at'])); ?></small></td>
                                            <td>
                                                <a href="quiz.php?milestone=<?php echo $qa['roadmap_milestone_id']; ?>" class="btn btn-outline-custom btn-sm rounded-pill px-3">
                                                    Retake Quiz
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">
                                            <i class="fa-solid fa-clipboard-question fs-2 d-block mb-3 text-muted opacity-50"></i>
                                            <p class="mb-2 fw-semibold">No quiz attempts recorded yet.</p>
                                            <p class="small text-muted mb-3">Begin your journey by opening Milestone 1 and completing its knowledge check.</p>
                                            <?php if ($currentMilestone): ?>
                                                <a href="milestone.php?id=<?php echo $currentMilestone['id']; ?>" class="btn btn-primary-custom btn-sm rounded-pill px-4">
                                                    Open Milestone <?php echo $currentMilestone['sequence_no']; ?> Workspace
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    <?php else: ?>
        <!-- ==================================================================== -->
        <!-- CASE 2: USER HAS NO ACTIVE SKILL (CLEAN EMPTY STATE)               -->
        <!-- ==================================================================== -->
        <div class="row justify-content-center my-5">
            <div class="col-md-8 text-center">
                <div class="card card-majestic p-5 border-0">
                    <div class="icon-squircle icon-squircle-primary mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2.2rem;">
                        <i class="fa-solid fa-compass-drafting"></i>
                    </div>
                    <h3 class="fw-bold mb-2">No Active Skill Journey</h3>
                    <p class="text-muted mb-4">
                        You have not started a skill track yet. Evaluate your knowledge via discovery or choose a skill directly from our catalog.
                    </p>
                    <div>
                        <a href="choose-skill.php" class="btn btn-primary-custom btn-lg px-4 rounded-pill">
                            <i class="fa-solid fa-plus-circle me-2"></i> Choose a Skill Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Helper to switch tabs dynamically
function switchDashboardTab(tabId) {
    const triggerEl = document.querySelector('#' + tabId + '-tab');
    if (triggerEl) {
        const tab = new bootstrap.Tab(triggerEl);
        tab.show();
        window.scrollTo({ top: 120, behavior: 'smooth' });
    }
}

// Export structured Roadmap Study Guide as PDF / Print
function exportStudyGuide() {
    switchDashboardTab('roadmap');
    setTimeout(function() {
        window.print();
    }, 300);
}

// Initialize Charts (Spline Wave & Radar)
document.addEventListener('DOMContentLoaded', function() {
    let splineChart = null;
    let radarChart = null;

    function initAnalyticsCharts() {
        // 1. Spline Wave Chart (Image 2)
        const splineCanvas = document.getElementById('dashboardQuizSplineChart');
        if (splineCanvas && !splineChart) {
            const ctxSpline = splineCanvas.getContext('2d');
            const splineGradient = ctxSpline.createLinearGradient(0, 0, 0, 280);
            splineGradient.addColorStop(0, 'rgba(99, 102, 241, 0.45)');
            splineGradient.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

            const labels = <?php 
                $labels = [];
                foreach ($milestones as $m) {
                    $labels[] = 'Stage ' . $m['sequence_no'];
                }
                echo json_encode($labels ?: ['Stage 1', 'Stage 2', 'Stage 3', 'Stage 4']); 
            ?>;
            
            const scores = <?php 
                $scores = [];
                foreach ($milestones as $m) {
                    $scores[] = isset($m['latest_percentage']) ? (float)$m['latest_percentage'] : 0;
                }
                echo json_encode($scores ?: [0, 0, 0, 0]); 
            ?>;

            splineChart = new Chart(ctxSpline, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Milestone Score (%)',
                        data: scores,
                        borderColor: '#6366f1',
                        borderWidth: 3.5,
                        backgroundColor: splineGradient,
                        fill: true,
                        tension: 0.42, // Smooth Spline Wave curve
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#6366f1',
                        pointBorderWidth: 3,
                        pointRadius: 6,
                        pointHoverRadius: 9
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(context) {
                                    return 'Score: ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                stepSize: 25,
                                callback: function(val) { return val + '%'; }
                            },
                            grid: {
                                color: 'rgba(100, 116, 139, 0.12)'
                            }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Competency Radar Chart (Oliver Cranston Image 1)
        const radarCanvas = document.getElementById('dashboardCompetencyRadarChart');
        if (radarCanvas && !radarChart) {
            const ctxRadar = radarCanvas.getContext('2d');
            const radarLabels = ['Fundamentals', 'Applied Workflow', 'Architecture', 'Capstone'];
            
            const radarData = <?php 
                $rScores = [];
                foreach ($milestones as $m) {
                    if (!empty($m['latest_passed'])) {
                        $rScores[] = max(70, round($m['latest_percentage'] ?? 100));
                    } elseif ($m['status'] === 'current') {
                        $rScores[] = isset($m['latest_percentage']) ? max(25, round($m['latest_percentage'])) : 40;
                    } else {
                        $rScores[] = 15;
                    }
                }
                while (count($rScores) < 4) { $rScores[] = 15; }
                echo json_encode($rScores);
            ?>;

            radarChart = new Chart(ctxRadar, {
                type: 'radar',
                data: {
                    labels: radarLabels,
                    datasets: [{
                        label: 'Competency Level (%)',
                        data: radarData,
                        backgroundColor: 'rgba(6, 182, 212, 0.22)',
                        borderColor: '#06b6d4',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#06b6d4',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        r: {
                            angleLines: { color: 'rgba(100, 116, 139, 0.2)' },
                            grid: { color: 'rgba(100, 116, 139, 0.15)' },
                            pointLabels: {
                                font: { size: 11, weight: '600' },
                                color: '#64748b'
                            },
                            suggestedMin: 0,
                            suggestedMax: 100,
                            ticks: { display: false }
                        }
                    }
                }
            });
        }
    }

    // Initialize charts on page load if progress tab is active
    initAnalyticsCharts();

    // Re-render when switching to the Progress tab
    const progressTabBtn = document.getElementById('progress-tab');
    if (progressTabBtn) {
        progressTabBtn.addEventListener('shown.bs.tab', function() {
            initAnalyticsCharts();
            if (splineChart) splineChart.resize();
            if (radarChart) radarChart.resize();
        });
    }
});
</script>

<?php if ($hasActiveSkill): ?>
<!-- Drop Skill Track Confirmation Modal -->
<div class="modal fade" id="dropSkillModal" tabindex="-1" aria-labelledby="dropSkillModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="dropSkillModalLabel">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> Remove Active Skill Track
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <p class="mb-2">Are you sure you want to stop learning <strong><?php echo htmlspecialchars($activeJourney['skill_name']); ?></strong>?</p>
                <div class="alert alert-warning small mb-0">
                    <i class="fa-solid fa-info-circle me-1"></i> This will safely remove this track and its generated roadmap from your active workspace so you can choose and start another skill.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep Learning</button>
                <form action="drop-skill.php" method="POST" class="d-inline">
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fa-solid fa-trash-can me-1"></i> Yes, Remove Track
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
