<?php
/**
 * Choose Skill Entry Gateway - choose-skill.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';
requireLogin();

$pageTitle = "Choose Skill Path";
require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="text-center mb-5">
        <span class="badge badge-status badge-current mb-2">Skill Selection Gateway</span>
        <h2 class="fw-bold">How Would You Like to Pick Your Skill?</h2>
        <p class="text-muted">Select an entry option below to start your new skill development journey.</p>
    </div>

    <div class="row g-4 justify-content-center">
        <!-- Option 1: Discover a Skill -->
        <div class="col-md-5">
            <div class="card card-custom h-100 p-4 p-md-5 text-center">
                <div class="card-icon-box mx-auto mb-3">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <h4 class="fw-bold mb-2">Option 1: Discover a Skill</h4>
                <p class="text-muted small mb-4">
                    Answer a short category assessment to evaluate your current knowledge and receive tailored skill recommendations with room for development.
                </p>
                <div class="mt-auto">
                    <a href="discover-skill.php" class="btn btn-primary-custom w-100 py-2">
                        <i class="fa-solid fa-list-check me-2"></i> Start Knowledge Assessment
                    </a>
                </div>
            </div>
        </div>

        <!-- Option 2: Select a Skill Manually -->
        <div class="col-md-5">
            <div class="card card-custom h-100 p-4 p-md-5 text-center">
                <div class="card-icon-box mx-auto mb-3" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">
                    <i class="fa-solid fa-border-all"></i>
                </div>
                <h4 class="fw-bold mb-2">Option 2: Select Skill Manually</h4>
                <p class="text-muted small mb-4">
                    Browse our full catalog of skills across all categories and directly select what you want to learn without taking a questionnaire.
                </p>
                <div class="mt-auto">
                    <a href="manual-select.php" class="btn btn-outline-custom w-100 py-2">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Browse Skill Catalog
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
