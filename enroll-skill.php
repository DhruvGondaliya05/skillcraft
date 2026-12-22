<?php
/**
 * Skill Enrollment Processor - enroll-skill.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Securely enrolls a user into an active skill journey with their chosen
 * starting proficiency level, strictly enforcing the rule of one active journey at a time.
 */
require_once 'includes/auth.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: choose-skill.php');
    exit;
}

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$skillId = (int)($_POST['skill_id'] ?? 0);
$source = in_array($_POST['source'] ?? '', ['assessment', 'manual']) ? $_POST['source'] : 'manual';
$currentLevel = in_array($_POST['current_level'] ?? '', ['Beginner', 'Intermediate', 'Advanced']) ? $_POST['current_level'] : 'Beginner';

if ($skillId <= 0) {
    setFlashMessage('error', 'Invalid skill selected. Please choose a valid skill from our catalog.');
    header('Location: choose-skill.php');
    exit;
}

try {
    // Ensure trending columns (`included_skills`) exist safely
    require_once 'includes/trending.php';
    ensureTrendingSetup($pdo);

    // 1. Verify that the skill exists and retrieve category context
    $skillStmt = $pdo->prepare("
        SELECT s.id, s.name, s.included_skills, c.name AS category_name 
        FROM skills s 
        JOIN skill_categories c ON s.category_id = c.id 
        WHERE s.id = :sid AND s.is_active = 1 
        LIMIT 1
    ");
    $skillStmt->execute([':sid' => $skillId]);
    $skill = $skillStmt->fetch();

    if (!$skill) {
        setFlashMessage('error', 'The requested skill is not available.');
        header('Location: choose-skill.php');
        exit;
    }

    // 2. Strictly enforce: One active skill journey per user at a time
    $activeCheck = $pdo->prepare("
        SELECT j.id, s.name AS skill_name 
        FROM user_skill_journeys j 
        JOIN skills s ON j.skill_id = s.id 
        WHERE j.user_id = :uid AND j.status = 'active' 
        LIMIT 1
    ");
    $activeCheck->execute([':uid' => $userId]);
    $existing = $activeCheck->fetch();

    if ($existing) {
        setFlashMessage('warning', 'You already have an active skill track (' . htmlspecialchars($existing['skill_name']) . '). Complete it or certify before starting a new one.');
        header('Location: dashboard.php');
        exit;
    }

    // 3. Insert new active journey with starting proficiency level
    $insertStmt = $pdo->prepare("
        INSERT INTO user_skill_journeys (user_id, skill_id, source, current_level, status, selected_at)
        VALUES (:uid, :sid, :source, :level, 'active', NOW())
    ");
    $insertStmt->execute([
        ':uid'    => $userId,
        ':sid'    => $skillId,
        ':source' => $source,
        ':level'  => $currentLevel
    ]);
    $journeyId = (int)$pdo->lastInsertId();

    // 4. Generate and persist individualized 4-milestone roadmap (Phase 4 Gemini Integration)
    require_once 'includes/gemini.php';
    $roadmapData = generateAiRoadmap($skill['name'], $skill['category_name'], $currentLevel, $skillId, $pdo, $skill['included_skills'] ?? '');
    $saveResult = saveRoadmapToDatabase($pdo, $journeyId, $roadmapData, $skillId);

    // 5. Log initial momentum activity
    try {
        $actStmt = $pdo->prepare("
            INSERT INTO learning_activity (user_id, activity_type, related_id, activity_date)
            VALUES (:uid, 'journey_started', :jid, CURRENT_DATE)
            ON DUPLICATE KEY UPDATE related_id = VALUES(related_id)
        ");
        $actStmt->execute([':uid' => $userId, ':jid' => $journeyId]);
    } catch (PDOException $e) {}

    // 6. Provide clear confirmation based on generation source
    if (($saveResult['generation_status'] ?? '') === 'ai_generated') {
        setFlashMessage('success', 'Enrolled in ' . htmlspecialchars($skill['name']) . '! Google Gemini AI has generated your personalized 4-stage roadmap.');
    } else {
        setFlashMessage('success', 'Enrolled in ' . htmlspecialchars($skill['name']) . '! Your structured 4-stage learning roadmap has been initialized.');
    }

    header('Location: dashboard.php?tab=roadmap');
    exit;

} catch (PDOException $e) {
    setFlashMessage('error', 'A database error occurred while initiating your journey. Please try again.');
    header('Location: choose-skill.php');
    exit;
}
