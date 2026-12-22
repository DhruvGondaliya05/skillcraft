<?php
/**
 * Manual Skill Selection - manual-select.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Enables direct catalog browsing of all 22+ skills across 5 categories
 * with instant client-side search, category filtering, and proficiency level selection.
 */
require_once 'includes/auth.php';
require_once 'includes/trending.php';
requireLogin();

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$initialFilter = (isset($_GET['filter']) && $_GET['filter'] === 'trending') ? 'trending' : 'all';
$trendingCount = 0;

// Check if user already has an active skill journey
try {
    ensureTrendingSetup($pdo);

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

    // Fetch all categories
    $categories = $pdo->query("SELECT * FROM skill_categories ORDER BY id ASC")->fetchAll();

    // Fetch all skills (trending skills listed first)
    $skillStmt = $pdo->query("
        SELECT s.*, c.name AS category_name, c.icon AS category_icon
        FROM skills s
        JOIN skill_categories c ON s.category_id = c.id
        WHERE s.is_active = 1
        ORDER BY s.is_trending DESC, c.id ASC, s.name ASC
    ");
    $skills = $skillStmt->fetchAll();

    foreach ($skills as $s) {
        if (!empty($s['is_trending'])) {
            $trendingCount++;
        }
    }

} catch (PDOException $e) {
    $categories = [];
    $skills = [];
}

$pageTitle = "Explore Skill Catalog";
require_once 'includes/header.php';
?>

<div class="container my-5">
    <!-- Header -->
    <div class="text-center mb-4">
        <span class="badge badge-status badge-current mb-2">Direct Selection Catalog</span>
        <h2 class="fw-bold">Explore Our Complete Skill Catalog</h2>
        <p class="text-muted max-w-700 mx-auto">
            Browse all <?php echo count($skills); ?> curated skills across <?php echo count($categories); ?> core domains, including trending cross-domain career tracks.
        </p>
    </div>

    <!-- Search & Filter Controls -->
    <div class="row justify-content-center mb-4">
        <div class="col-md-8 col-lg-6">
            <div class="input-group shadow-sm rounded-3">
                <span class="input-group-text border-end-0 ps-3"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" class="form-control border-start-0 py-2" id="skillSearchInput" 
                       placeholder="Search skills (e.g. Python, Figma, Public Speaking)..." onkeyup="filterSkillCatalog()">
                <button class="btn btn-outline-custom" type="button" onclick="clearSearch()"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="category-filter-pills-tray d-flex justify-content-center flex-wrap gap-2 mb-4">
        <button class="btn btn-sm <?php echo $initialFilter === 'all' ? 'btn-primary-custom active' : 'btn-outline-custom'; ?> category-filter-btn" data-category="all" onclick="filterByCategory('all', this)">
            All Skills (<?php echo count($skills); ?>)
        </button>
        <?php if ($trendingCount > 0): ?>
            <button class="btn btn-sm <?php echo $initialFilter === 'trending' ? 'btn-primary-custom active' : 'btn-outline-custom'; ?> category-filter-btn" data-category="trending" onclick="filterByCategory('trending', this)">
                <i class="fa-solid fa-fire text-warning me-1"></i> Trending (<?php echo $trendingCount; ?>)
            </button>
        <?php endif; ?>
        <?php foreach ($categories as $cat): ?>
            <button class="btn btn-sm btn-outline-custom category-filter-btn" data-category="<?php echo (int)$cat['id']; ?>" onclick="filterByCategory(<?php echo (int)$cat['id']; ?>, this)">
                <i class="fa-solid <?php echo htmlspecialchars($cat['icon']); ?> me-1"></i> <?php echo htmlspecialchars($cat['name']); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Skill Grid -->
    <div class="row g-4" id="skillGrid">
        <?php foreach ($skills as $skill): 
            $isTrending = !empty($skill['is_trending']);
        ?>
            <div class="col-md-6 col-lg-4 skill-card-col" 
                 data-skill-name="<?php echo strtolower(htmlspecialchars($skill['name'])); ?>"
                 data-category-id="<?php echo (int)$skill['category_id']; ?>"
                 data-trending="<?php echo $isTrending ? '1' : '0'; ?>"
                 data-skill-desc="<?php echo strtolower(htmlspecialchars($skill['description'] . ' ' . ($skill['included_skills'] ?? ''))); ?>">
                <div class="card card-custom h-100 p-4 d-flex flex-column shadow-sm <?php echo $isTrending ? 'border-top border-4 border-warning' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                            <i class="fa-solid <?php echo htmlspecialchars($skill['category_icon']); ?> me-1"></i> <?php echo htmlspecialchars($skill['category_name']); ?>
                        </span>
                        <div class="d-flex gap-1 align-items-center">
                            <?php if ($isTrending): ?>
                                <span class="badge bg-warning text-dark rounded-pill">
                                    <i class="fa-solid fa-fire me-1"></i> Trending
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                <?php echo htmlspecialchars($skill['difficulty']); ?>
                            </span>
                        </div>
                    </div>

                    <h4 class="fw-bold mb-2"><?php echo htmlspecialchars($skill['name']); ?></h4>
                    <p class="text-muted small mb-3">
                        <?php echo htmlspecialchars($skill['description']); ?>
                    </p>

                    <?php if (!empty($skill['included_skills'])): ?>
                        <div class="p-2 px-3 rounded-3 mb-3 mt-auto small" style="background: var(--bg-color); border: 1px solid var(--border-color);">
                            <strong class="text-primary d-block" style="font-size: 0.7rem;">
                                <i class="fa-solid fa-layer-group me-1"></i> INCLUDED INSIDE
                            </strong>
                            <span class="text-muted" style="font-size: 0.78rem;"><?php echo htmlspecialchars($skill['included_skills']); ?></span>
                        </div>
                    <?php endif; ?>

                    <button type="button" class="btn btn-primary-custom w-100 mt-auto py-2"
                            onclick="openProficiencyModal(<?php echo (int)$skill['id']; ?>, '<?php echo htmlspecialchars(addslashes($skill['name'])); ?>')">
                        <i class="fa-solid fa-plus-circle me-1"></i> Select Skill
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Empty Results Message (Hidden by default) -->
    <div id="noResultsMsg" class="text-center py-5 d-none">
        <div class="card card-custom p-5 mx-auto max-w-500">
            <i class="fa-solid fa-face-meh fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold mb-1">No Matching Skills Found</h5>
            <p class="text-muted small mb-3">Try adjusting your search query or switching to "All Skills".</p>
            <button class="btn btn-outline-custom btn-sm mx-auto" onclick="resetFilters()">Reset All Filters</button>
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
                <input type="hidden" name="source" value="manual">

                <div class="modal-body pt-2">
                    <p class="text-muted small mb-3">
                        How much prior experience do you have with <strong id="modalSkillNameText" class="text-primary"></strong>?
                        This will calibrate the depth, tasks, and recommended resources in your roadmap.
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
let activeCategoryFilter = '<?php echo $initialFilter; ?>';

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

function filterByCategory(catId, btnEl) {
    activeCategoryFilter = catId.toString();
    document.querySelectorAll('.category-filter-btn').forEach(btn => {
        btn.classList.remove('btn-primary-custom', 'active');
        btn.classList.add('btn-outline-custom');
    });
    btnEl.classList.remove('btn-outline-custom');
    btnEl.classList.add('btn-primary-custom', 'active');
    filterSkillCatalog();
}

function filterSkillCatalog() {
    const query = document.getElementById('skillSearchInput').value.trim().toLowerCase();
    const cards = document.querySelectorAll('.skill-card-col');
    let visibleCount = 0;

    cards.forEach(card => {
        const name = card.getAttribute('data-skill-name');
        const desc = card.getAttribute('data-skill-desc');
        const catId = card.getAttribute('data-category-id');
        const isTrending = card.getAttribute('data-trending') === '1';

        const matchesCategory = (
            activeCategoryFilter === 'all' ||
            (activeCategoryFilter === 'trending' && isTrending) ||
            catId === activeCategoryFilter
        );
        const matchesQuery = (query === '' || name.includes(query) || desc.includes(query));

        if (matchesCategory && matchesQuery) {
            card.classList.remove('d-none');
            visibleCount++;
        } else {
            card.classList.add('d-none');
        }
    });

    const noResultsMsg = document.getElementById('noResultsMsg');
    if (visibleCount === 0) {
        noResultsMsg.classList.remove('d-none');
    } else {
        noResultsMsg.classList.add('d-none');
    }
}

function clearSearch() {
    document.getElementById('skillSearchInput').value = '';
    filterSkillCatalog();
}

function resetFilters() {
    document.getElementById('skillSearchInput').value = '';
    const allBtn = document.querySelector('.category-filter-btn[data-category="all"]');
    if (allBtn) {
        filterByCategory('all', allBtn);
    }
}

// Apply initial URL filter (e.g. manual-select.php?filter=trending)
document.addEventListener('DOMContentLoaded', filterSkillCatalog);
</script>

<?php require_once 'includes/footer.php'; ?>
