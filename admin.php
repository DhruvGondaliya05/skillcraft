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

// Enforce Administrator access only
requireAdmin();

$pageTitle = "Admin Analytics";
$pdo = getDbConnection();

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
    <div class="card card-majestic p-4">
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
