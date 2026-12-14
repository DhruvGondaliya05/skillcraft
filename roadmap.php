<?php
/**
 * Roadmap Redirect - roadmap.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Redirects to the consolidated Dashboard Interactive Roadmap tab
 */
$skillParam = isset($_GET['skill']) ? '&skill=' . urlencode($_GET['skill']) : '';
header("Location: dashboard.php?tab=roadmap" . $skillParam);
exit;
