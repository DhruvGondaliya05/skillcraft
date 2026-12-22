<?php
/**
 * Choose Skill Entry Gateway - choose-skill.php
 * SkillCraft - Personal Skill Development Platform
 *
 * Gives learners 3 clear starting paths:
 * 1. Diagnostic Skill Discovery Assessment
 * 2. Full Skill Catalog browsing
 * 3. Direct Trending Career Skills Spotlight (verified cross-domain tracks)
 */
require_once 'includes/auth.php';
require_once 'includes/trending.php';
requireLogin();

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$trendingSkills = getTrendingSkills($pdo, 6);
$hasActiveJourney = false;

try {
    $activeStmt = $pdo->prepare("SELECT id FROM user_skill_journeys WHERE user_id = :uid AND status = 'active' LIMIT 1");
    $activeStmt->execute([':uid' => $userId]);
    $hasActiveJourney = (bool)$activeStmt->fetchColumn();
} catch (PDOException $e) {
    $hasActiveJourney = false;
}

$pageTitle = "Choose Skill Path";
require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="text-center mb-5">
        <span class="badge badge-status badge-current mb-2">Skill Selection Gateway</span>
        <h2 class="fw-bold">How Would You Like to Pick Your Skill?</h2>
        <p class="text-muted">Select an entry option below or explore current trending career tracks across different fields.</p>
    </div>

    <div class="row g-4 justify-content-center mb-5">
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

    <!-- Option 3 / Spotlight: Trending Career Skills Across Fields -->
    <?php if (!empty($trendingSkills)): ?>
        <div id="trending" class="pt-4 border-top" style="border-color: var(--border-color) !important;">
            <div class="text-center mb-4">
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 mb-2">
                    <i class="fa-solid fa-fire text-warning me-1"></i> Trending Across Fields
                </span>
                <h3 class="fw-bold mb-2">Recommended Trending Career Tracks</h3>
                <p class="text-muted small max-w-700 mx-auto">
                    Curated, in-demand skills from Tech, AI, Design, Business, and Communication. Prerequisite skills (such as Python inside AI &amp; Machine Learning) are taught automatically inside each roadmap.
                </p>
            </div>

            <div class="row g-4 justify-content-center">
                <?php foreach ($trendingSkills as $skill): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-custom h-100 p-4 d-flex flex-column border-top border-4 border-warning shadow-sm">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <i class="fa-solid <?php echo htmlspecialchars($skill['category_icon']); ?> me-1"></i>
                                    <?php echo htmlspecialchars($skill['category_name']); ?>
                                </span>
                                <span class="badge bg-warning text-dark rounded-pill">
                                    <i class="fa-solid fa-fire me-1"></i> Trending
                                </span>
                            </div>

                            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($skill['name']); ?></h5>
                            <p class="text-muted small mb-3"><?php echo htmlspecialchars($skill['description']); ?></p>

                            <?php if (!empty($skill['included_skills'])): ?>
                                <div class="p-2 px-3 rounded-3 mb-3 mt-auto small" style="background: var(--bg-color); border: 1px solid var(--border-color);">
                                    <strong class="text-primary d-block" style="font-size: 0.72rem; letter-spacing: 0.3px;">
                                        <i class="fa-solid fa-layer-group me-1"></i> INCLUDED INSIDE
                                    </strong>
                                    <span class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($skill['included_skills']); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($hasActiveJourney): ?>
                                <a href="dashboard.php" class="btn btn-outline-custom w-100 py-2">
                                    <i class="fa-solid fa-gauge-high me-1"></i> Continue Active Track
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-primary-custom w-100 py-2"
                                        onclick="openTrendingModal(<?php echo (int)$skill['id']; ?>, '<?php echo htmlspecialchars(addslashes($skill['name'])); ?>')">
                                    <i class="fa-solid fa-rocket me-1"></i> Start This Track
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Starting Proficiency Modal (Reuses the exact same enrollment flow) -->
        <div class="modal fade" id="trendingProficiencyModal" tabindex="-1" aria-labelledby="trendingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content card-custom border-0 shadow">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" id="trendingModalLabel">
                            <i class="fa-solid fa-sliders text-primary me-2"></i> Select Starting Proficiency
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="enroll-skill.php" method="POST" onsubmit="if (typeof showAiSynthesizer === 'function') { showAiSynthesizer({ title: 'Synthesizing Your Skill Roadmap', icon: 'fa-solid fa-brain', steps: ['Enrolling in trending career track...', 'Calibrating milestones to proficiency tier...', 'Querying Google Gemini AI & attaching verified videos...', 'Structuring study units and tasks...', 'Finalizing your learning trajectory...'] }); }">
                        <input type="hidden" name="skill_id" id="trendingSkillId" value="">
                        <input type="hidden" name="source" value="manual">
                        <div class="modal-body pt-2">
                            <p class="text-muted small mb-3">
                                How familiar are you with <strong id="trendingSkillName" class="text-primary"></strong>?
                            </p>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer" style="border-color: var(--border-color) !important;">
                                    <input type="radio" name="current_level" value="Beginner" class="mt-1" checked>
                                    <div>
                                        <strong class="d-block text-success"><i class="fa-solid fa-seedling me-1"></i> Beginner</strong>
                                        <small class="text-muted">Start from scratch including prerequisite foundations.</small>
                                    </div>
                                </label>
                                <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer" style="border-color: var(--border-color) !important;">
                                    <input type="radio" name="current_level" value="Intermediate" class="mt-1">
                                    <div>
                                        <strong class="d-block text-warning"><i class="fa-solid fa-cubes me-1"></i> Intermediate</strong>
                                        <small class="text-muted">Focus on applied workflows, tools, and practical projects.</small>
                                    </div>
                                </label>
                                <label class="p-3 border rounded-3 d-flex align-items-start gap-3 cursor-pointer" style="border-color: var(--border-color) !important;">
                                    <input type="radio" name="current_level" value="Advanced" class="mt-1">
                                    <div>
                                        <strong class="d-block text-danger"><i class="fa-solid fa-bolt me-1"></i> Advanced</strong>
                                        <small class="text-muted">Focus on optimization, architecture, and real-world capstones.</small>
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
        function openTrendingModal(skillId, skillName) {
            document.getElementById('trendingSkillId').value = skillId;
            document.getElementById('trendingSkillName').textContent = skillName;
            const modal = new bootstrap.Modal(document.getElementById('trendingProficiencyModal'));
            modal.show();
        }
        </script>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
