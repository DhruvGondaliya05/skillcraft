<?php
/**
 * Drop Active Skill Track Processor - drop-skill.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Allows a learner to safely remove their current active skill track
 * so they can choose and enroll in a new skill without restriction.
 */
require_once 'includes/auth.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];

try {
    // 1. Locate current active journey for this user
    $stmt = $pdo->prepare("
        SELECT j.id, s.name AS skill_name
        FROM user_skill_journeys j
        JOIN skills s ON j.skill_id = s.id
        WHERE j.user_id = :uid AND j.status = 'active'
        LIMIT 1
    ");
    $stmt->execute([':uid' => $userId]);
    $activeJourney = $stmt->fetch();

    if (!$activeJourney) {
        setFlashMessage('warning', 'You do not have an active skill track to remove.');
        header('Location: dashboard.php');
        exit;
    }

    $journeyId = (int)$activeJourney['id'];
    $skillName = $activeJourney['skill_name'];

    // 2. Delete active journey (foreign keys cascade to roadmaps, milestones, and resources)
    $delStmt = $pdo->prepare("DELETE FROM user_skill_journeys WHERE id = :jid AND user_id = :uid");
    $delStmt->execute([':jid' => $journeyId, ':uid' => $userId]);

    setFlashMessage('success', 'Removed "' . htmlspecialchars($skillName) . '" from your learning tracks. You can now choose a new skill!');
    header('Location: choose-skill.php');
    exit;

} catch (PDOException $e) {
    setFlashMessage('error', 'A database error occurred while removing your skill track. Please try again.');
    header('Location: dashboard.php');
    exit;
}
