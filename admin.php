<?php
/**
 * Privacy-Preserving Admin Analytics Dashboard - admin.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Strict Privacy Policy:
 * Displays ONLY aggregated platform trends and skill popularity.
 * ZERO access to individual user passwords, profiles, or private answers.
 */
require_once 'includes/auth.php';
require_once 'includes/trending.php';
require_once 'includes/gemini.php';

// Enforce Administrator access only
requireAdmin();

$pageTitle = "Admin Analytics";
$pdo = getDbConnection();
ensureTrendingSetup($pdo);

// Handle Human-in-the-Loop Trending Skills actions (Admin-only, global catalog flags)
$trendNotice = null;
$aiTrendResult = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['admin_action'] ?? '';

    if ($action === 'toggle_trending') {
        $targetSkillId = (int)($_POST['skill_id'] ?? 0);
        $newStatus = !empty($_POST['new_status']);
        if ($targetSkillId > 0 && setSkillTrendingStatus($pdo, $targetSkillId, $newStatus)) {
            $trendNotice = $newStatus
                ? 'Skill added to the Trending Spotlight successfully.'
                : 'Skill removed from the Trending Spotlight.';
        }
    } elseif ($action === 'suggest_trends') {
        $names = [];
        try {
            $names = $pdo->query("SELECT name FROM skills WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {}
        $aiTrendResult = getAiTrendSuggestions($names);
    }
}

$allCatalogSkills = getAllSkillsForAdmin($pdo);
$activeTrendingCount = 0;
foreach ($allCatalogSkills as $sk) {
    if (!empty($sk['is_trending'])) {
        $activeTrendingCount++;
    }
}

// 1. Platform Summary Metrics
$totalLearners = 0;
$activeJourneys = 0;
$totalCertificates = 0;
$avgQuizScore = 0;

try {
    // Total learners
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $totalLearners = (int)$stmt->fetchColumn();

    // Total active journeys
    $stmt = $pdo->query("SELECT COUNT(*) FROM user_skill_journeys WHERE status = 'active'");
    $activeJourneys = (int)$stmt->fetchColumn();

    // Total certificates
    $stmt = $pdo->query("SELECT COUNT(*) FROM certificates");
    $totalCertificates = (int)$stmt->fetchColumn();

    // Average quiz score
    $stmt = $pdo->query("SELECT ROUND(AVG(percentage), 1) FROM milestone_quiz_attempts");
    $avgQuizScore = (float)($stmt->fetchColumn() ?: 0);

    // 2. Most Chosen Skills (Aggregated)
    $stmt = $pdo->query("
        SELECT s.name AS skill_name, c.name AS category_name, COUNT(j.id) AS learner_count
        FROM skills s
        JOIN skill_categories c ON s.category_id = c.id
        LEFT JOIN user_skill_journeys j ON s.id = j.skill_id
        GROUP BY s.id, s.name, c.name
        ORDER BY learner_count DESC, s.name ASC
        LIMIT 6
    ");
    $popularSkills = $stmt->fetchAll();

    // 3. Category Distribution (Aggregated)
    $stmt = $pdo->query("
        SELECT c.name AS category_name, COUNT(j.id) AS total_enrollments
        FROM skill_categories c
        LEFT JOIN skills s ON c.id = s.category_id
        LEFT JOIN user_skill_journeys j ON s.id = j.skill_id
        GROUP BY c.id, c.name
        ORDER BY total_enrollments DESC
    ");
    $categoryDistribution = $stmt->fetchAll();

} catch (PDOException $e) {
    // Graceful fallback for metrics
    $popularSkills = [];
    $categoryDistribution = [];
}

// Prepare JSON data for Chart.js
$skillLabels = [];
$skillData = [];
foreach ($popularSkills as $skill) {
    $skillLabels[] = $skill['skill_name'];
    $skillData[] = (int)$skill['learner_count'];
}

$catLabels = [];
$catData = [];
foreach ($categoryDistribution as $cat) {
    $catLabels[] = $cat['category_name'];
    $catData[] = (int)$cat['total_enrollments'];
}

require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Header Banner (Majestic Admin Command Center) -->
    <div class="card card-majestic p-4 mb-4 border-0" style="background: radial-gradient(circle at top right, rgba(239, 68, 68, 0.12), transparent 55%), radial-gradient(circle at bottom left, rgba(99, 102, 241, 0.08), transparent 55%), var(--card-bg);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-danger text-white rounded-pill px-3 py-1">
                        <i class="fa-solid fa-shield-halved me-1"></i> Administrator Portal
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis border rounded-pill px-3 py-1">
                        <i class="fa-solid fa-lock me-1"></i> Privacy-Preserving Architecture
                    </span>
                </div>
                <h2 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Platform Intelligence & Analytics</h2>
                <p class="text-muted small mb-0">High-level macro insights into skill adoption, category distribution, and completion rates.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3" style="background: var(--border-color);">
                    <i class="fa-solid fa-user-shield text-danger fs-4"></i>
                    <div>
                        <span class="d-block fw-bold fs-6 lh-1"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                        <small class="text-muted" style="font-size: 0.72rem;">Platform Administrator</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Protection Callout -->
    <div class="card card-majestic p-3 p-md-4 mb-4 border-start border-4 border-info">
        <div class="d-flex align-items-start gap-3">
            <div class="icon-squircle icon-squircle-cyan flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem;">
                <i class="fa-solid fa-user-lock"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-1">Strict User Privacy Architecture Active</h6>
                <p class="small mb-0 text-muted">
                    Per SkillCraft platform security policies, this administrative interface displays strictly <strong>anonymized aggregate metrics</strong> (total enrollments, most selected skills, and overall completion percentages). 
                    <strong>Individual student passwords, personal profiles, and specific questionnaire answers are completely private and inaccessible.</strong>
                </p>
            </div>
        </div>
    </div>

    <!-- 4 Squircle KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Total Registered Learners -->
        <div class="col-6 col-lg-3">
            <div class="card card-majestic p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="icon-squircle icon-squircle-primary">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <span class="metric-pill-badge metric-pill-primary">
                        Learners
                    </span>
                </div>
                <span class="text-muted small d-block">Total Learners</span>
                <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo number_format($totalLearners); ?></h3>
                <small class="text-muted" style="font-size: 0.72rem;">Registered platform accounts</small>
            </div>
        </div>

        <!-- Card 2: Active Skill Tracks -->
        <div class="col-6 col-lg-3">
            <div class="card card-majestic p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="icon-squircle icon-squircle-cyan">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <span class="metric-pill-badge metric-pill-primary">
                        Active
                    </span>
                </div>
                <span class="text-muted small d-block">Active Journeys</span>
                <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo number_format($activeJourneys); ?></h3>
                <small class="text-muted" style="font-size: 0.72rem;">Currently in progress</small>
            </div>
        </div>

        <!-- Card 3: Certificates Issued -->
        <div class="col-6 col-lg-3">
            <div class="card card-majestic p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="icon-squircle icon-squircle-warning">
                        <i class="fa-solid fa-award"></i>
                    </div>
                    <span class="metric-pill-badge metric-pill-warning">
                        Passed
                    </span>
                </div>
                <span class="text-muted small d-block">Certificates Earned</span>
                <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo number_format($totalCertificates); ?></h3>
                <small class="text-muted" style="font-size: 0.72rem;">Completed 4 milestones</small>
            </div>
        </div>

        <!-- Card 4: Average Quiz Performance -->
        <div class="col-6 col-lg-3">
            <div class="card card-majestic p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="icon-squircle icon-squircle-success">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                    <span class="metric-pill-badge metric-pill-success">
                        Avg Score
                    </span>
                </div>
                <span class="text-muted small d-block">Avg Quiz Score</span>
                <h3 class="fw-bold mb-0" style="letter-spacing: -0.5px;"><?php echo $avgQuizScore; ?>%</h3>
                <small class="text-muted" style="font-size: 0.72rem;">Across all milestone tests</small>
            </div>
        </div>
    </div>

    <!-- Visual Charts Row -->
    <div class="row g-4 mb-4">
        <!-- Chart 1: Most Chosen Skills -->
        <div class="col-lg-7">
            <div class="card card-majestic p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-chart-column text-primary me-2"></i> Most Chosen Skills</h5>
                        <p class="text-muted small mb-0">Ranked by total learner journey selections</p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 small">
                        Top Tracks
                    </span>
                </div>
                <div style="position: relative; height: 280px;">
                    <canvas id="skillsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart 2: Category Distribution -->
        <div class="col-lg-5">
            <div class="card card-majestic p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-pie-chart text-success me-2"></i> Category Distribution</h5>
                        <p class="text-muted small mb-0">Learners grouped by domain</p>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small">
                        5 Domains
                    </span>
                </div>
                <div style="position: relative; height: 280px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Aggregated Table: Popular Skills Summary -->
    <div class="card card-majestic p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-ol text-warning me-2"></i> Skill Track Adoption Summary</h5>
                <p class="text-muted small mb-0">High-level enrollment counts by skill</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="table-light">
                        <th style="width: 80px;">Rank</th>
                        <th>Skill Track</th>
                        <th>Category</th>
                        <th class="text-center">Total Enrolled</th>
                        <th>Demand Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($popularSkills)): ?>
                        <?php foreach ($popularSkills as $index => $row): ?>
                            <tr>
                                <td>
                                    <span class="badge rounded-pill <?php echo $index === 0 ? 'bg-warning text-dark' : 'bg-light text-dark border'; ?>">
                                        #<?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['skill_name']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-2 py-1">
                                        <?php echo htmlspecialchars($row['category_name']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-primary"><?php echo (int)$row['learner_count']; ?></span> learners
                                </td>
                                <td>
                                    <?php 
                                    $count = (int)$row['learner_count'];
                                    if ($count >= 5) {
                                        echo '<span class="badge bg-success text-white rounded-pill px-3 py-1">Very High</span>';
                                    } elseif ($count >= 1) {
                                        echo '<span class="badge bg-primary text-white rounded-pill px-3 py-1">High</span>';
                                    } else {
                                        echo '<span class="badge bg-light text-muted border rounded-pill px-3 py-1">New</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                No skill enrollments recorded yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Human-in-the-Loop Trending Skills Manager (Admin Controlled) -->
    <div id="trending-manager" class="card card-majestic p-4 mt-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">
                    <i class="fa-solid fa-fire text-warning me-2"></i> Manage Trending Career Skills
                    <span class="badge bg-warning text-dark rounded-pill ms-2"><?php echo $activeTrendingCount; ?> Active</span>
                </h5>
                <p class="text-muted small mb-0">
                    Manually promote or remove skills from the Trending Spotlight (Human-in-the-Loop — zero unverified auto-overwrites).
                </p>
            </div>
            <form method="POST" action="admin.php#trending-manager">
                <input type="hidden" name="admin_action" value="suggest_trends">
                <button type="submit" class="btn btn-primary-custom btn-sm rounded-pill px-3 text-nowrap">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Suggest Trends with AI
                </button>
            </form>
        </div>

        <?php if ($trendNotice): ?>
            <div class="alert alert-success py-2 px-3 small mb-3">
                <i class="fa-solid fa-circle-check me-1"></i> <?php echo htmlspecialchars($trendNotice); ?>
            </div>
        <?php endif; ?>

        <?php if ($aiTrendResult): ?>
            <div class="p-3 rounded-4 mb-4 border" style="background: var(--bg-color); border-color: var(--border-color);">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <strong class="small text-primary">
                        <i class="fa-solid fa-robot me-1"></i> Read-Only AI Trend Suggestions (Review Before Updating Catalog)
                    </strong>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">
                        <?php echo ($aiTrendResult['source'] === 'ai_generated') ? 'Live Gemini AI' : 'Curated Fallback'; ?>
                    </span>
                </div>
                <div class="row g-2">
                    <?php foreach ($aiTrendResult['suggestions'] as $sug): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="p-2 px-3 rounded-3 border h-100 small" style="background: var(--card-bg); border-color: var(--border-color) !important;">
                                <strong class="d-block"><?php echo htmlspecialchars($sug['skill']); ?></strong>
                                <span class="badge bg-primary-subtle text-primary mb-1"><?php echo htmlspecialchars($sug['category']); ?></span>
                                <div class="text-muted" style="font-size: 0.76rem;"><strong>Includes:</strong> <?php echo htmlspecialchars($sug['included']); ?></div>
                                <div class="text-muted mt-1" style="font-size: 0.74rem;"><?php echo htmlspecialchars($sug['reason']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="sticky-top">
                    <tr class="table-light">
                        <th>Skill</th>
                        <th>Category</th>
                        <th>Included Sub-Skills</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allCatalogSkills as $sk): 
                        $isOn = !empty($sk['is_trending']);
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($sk['name']); ?></strong></td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">
                                    <?php echo htmlspecialchars($sk['category_name']); ?>
                                </span>
                            </td>
                            <td class="text-muted">
                                <?php echo !empty($sk['included_skills']) ? htmlspecialchars($sk['included_skills']) : '—'; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isOn): ?>
                                    <span class="badge bg-warning text-dark rounded-pill"><i class="fa-solid fa-fire me-1"></i> Trending</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border rounded-pill">Standard</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="admin.php#trending-manager" class="d-inline">
                                    <input type="hidden" name="admin_action" value="toggle_trending">
                                    <input type="hidden" name="skill_id" value="<?php echo (int)$sk['id']; ?>">
                                    <input type="hidden" name="new_status" value="<?php echo $isOn ? '0' : '1'; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $isOn ? 'btn-outline-danger' : 'btn-outline-primary'; ?> rounded-pill px-3">
                                        <?php echo $isOn ? 'Remove' : 'Mark Trending'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js Integration -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Most Chosen Skills Bar Chart
    const skillsCtx = document.getElementById('skillsChart');
    if (skillsCtx && typeof Chart !== 'undefined') {
        new Chart(skillsCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($skillLabels); ?>,
                datasets: [{
                    label: 'Enrolled Learners',
                    data: <?php echo json_encode($skillData); ?>,
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.85)',
                        'rgba(6, 182, 212, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(168, 85, 247, 0.85)',
                        'rgba(236, 72, 153, 0.85)'
                    ],
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 },
                        grid: { color: 'rgba(100, 116, 139, 0.12)' }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 10,
                        cornerRadius: 8
                    }
                }
            }
        });
    }

    // 2. Category Distribution Doughnut Chart
    const catCtx = document.getElementById('categoryChart');
    if (catCtx && typeof Chart !== 'undefined') {
        new Chart(catCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($catLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($catData); ?>,
                    backgroundColor: [
                        '#6366f1',
                        '#06b6d4',
                        '#10b981',
                        '#f59e0b',
                        '#ec4899'
                    ],
                    hoverOffset: 6,
                    borderWidth: 2,
                    borderColor: 'var(--card-bg)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 12, font: { size: 11, weight: '600' } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 10,
                        cornerRadius: 8
                    }
                }
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
