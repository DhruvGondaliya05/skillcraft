<?php
/**
 * Landing Page - index.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Beautifully structured landing page with centered hero highlights,
 * core platform capabilities, guided 6-step workflow, and a 5-domain
 * category-wise curriculum showcase featuring all 50 skills.
 */
$pageTitle = "Home";
require_once 'includes/db.php';
require_once 'includes/header.php';

// Fetch categories and all active skills from MySQL
$pdo = getDBConnection();
$categories = [];
$skillsByCategory = [];
$allSkills = [];
$trendingSkills = [];

if ($pdo) {
    try {
        // Safely ensure trending columns & 5 starter trending skills exist
        require_once 'includes/trending.php';
        $trendingSkills = getTrendingSkills($pdo, 6);

        // Fetch all 5 categories
        $catStmt = $pdo->query("SELECT * FROM skill_categories ORDER BY id ASC");
        $categories = $catStmt->fetchAll();

        // Fetch all active skills
        $skillStmt = $pdo->query("
            SELECT s.*, c.name AS category_name, c.icon AS category_icon
            FROM skills s
            JOIN skill_categories c ON s.category_id = c.id
            WHERE s.is_active = 1
            ORDER BY c.id ASC, s.id ASC
        ");
        $allSkills = $skillStmt->fetchAll();

        // Group skills by category ID
        foreach ($allSkills as $skill) {
            $skillsByCategory[$skill['category_id']][] = $skill;
        }
    } catch (PDOException $e) {
        error_log("Landing Page DB Query Error: " . $e->getMessage());
    }
}
?>

<!-- =========================================================================
     1. HERO SECTION
     ========================================================================= -->
<div class="hero-section text-center mb-5">
    <div class="container">
        <!-- Centered Floating Badge -->
        <div class="d-flex justify-content-center">
            <span class="hero-badge">
                <i class="fa-solid fa-bolt-lightning me-1 text-warning"></i> Intelligent Skill Acquisition Engine
            </span>
        </div>
        <div class="d-block text-center mb-1">
            <span class="mono-subtag" style="color: #94a3b8 !important;">// ACCELERATE YOUR MASTERY</span>
        </div>
        
        <!-- Centered Title with Gradient Accent -->
        <h1 class="hero-title mt-2 mb-3">
            Master High-Value Skills with <span class="hero-gradient-text">Structured Intelligence</span>
        </h1>
        
        <!-- Centered Subtitle -->
        <p class="hero-subtitle text-center mx-auto">
            SkillCraft bridges the gap between self-learning and verified mastery. Discover in-demand skills, follow adaptive AI roadmaps, validate comprehension with milestone quizzes, and earn verifiable certificates.
        </p>
        
        <!-- Centered Action Buttons -->
        <div class="d-flex justify-content-center gap-3 mt-4 flex-wrap">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin.php" class="btn btn-primary-custom btn-lg">
                        <i class="fa-solid fa-chart-line me-2"></i> Admin Analytics
                    </a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-primary-custom btn-lg">
                        <i class="fa-solid fa-gauge-high me-2"></i> Open Dashboard
                    </a>
                    <a href="#curriculum" class="btn btn-outline-light btn-lg rounded-3 px-4">
                        <i class="fa-solid fa-graduation-cap me-2"></i> Explore Curriculum
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary-custom btn-lg">
                    <i class="fa-solid fa-rocket me-2"></i> Get Started Free
                </a>
                <a href="#curriculum" class="btn btn-outline-light btn-lg rounded-3 px-4">
                    <i class="fa-solid fa-compass me-2"></i> Browse <?php echo count($allSkills); ?> Skills
                </a>
            <?php endif; ?>
        </div>

        <!-- Centered Highlights Strip (4 Metric Badges) -->
        <div class="row g-3 justify-content-center mt-5 pt-2 max-w-900 mx-auto">
            <div class="col-6 col-md-3">
                <div class="hero-stat-card">
                    <i class="fa-solid fa-folder-tree text-primary fs-3 mb-2"></i>
                    <div class="fw-bold fs-5 text-white"><?php echo count($categories); ?> Domains</div>
                    <small class="text-white-50">Career Pathways</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hero-stat-card">
                    <i class="fa-solid fa-award text-warning fs-3 mb-2"></i>
                    <div class="fw-bold fs-5 text-white"><?php echo count($allSkills); ?> Skills</div>
                    <small class="text-white-50">With Trending Tracks</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hero-stat-card">
                    <i class="fa-solid fa-brain text-info fs-3 mb-2"></i>
                    <div class="fw-bold fs-5 text-white">AI Roadmaps</div>
                    <small class="text-white-50">Gemini Powered</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hero-stat-card">
                    <i class="fa-solid fa-certificate text-success fs-3 mb-2"></i>
                    <div class="fw-bold fs-5 text-white">Verified Certs</div>
                    <small class="text-white-50">Printable & Proven</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     2. CORE PLATFORM CAPABILITIES
     ========================================================================= -->
<div class="container mb-5 py-4">
    <div class="text-center mb-5">
        <div class="d-block mb-1">
            <span class="mono-subtag">// CORE CAPABILITIES</span>
        </div>
        <span class="badge badge-status badge-current mb-2">Adaptive Framework</span>
        <h2 class="fw-bold">How SkillCraft Accelerates Your Growth</h2>
        <p class="text-muted max-w-700 mx-auto">A systematic 6-phase framework engineered to take you from beginner to verified mastery.</p>
    </div>

    <div class="row g-4">
        <!-- Feature 1 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-compass"></i>
                </div>
                <h5 class="fw-bold mb-2">1. Intelligent Skill Discovery</h5>
                <p class="text-muted small mb-0">
                    Pinpoint your knowledge gaps with adaptive Likert questionnaires and receive mathematically ranked skill recommendations.
                </p>
            </div>
        </div>

        <!-- Feature 2 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-brain"></i>
                </div>
                <h5 class="fw-bold mb-2">2. AI-Crafted Roadmaps</h5>
                <p class="text-muted small mb-0">
                    Harness Google Gemini AI to generate customized learning milestones, actionable tasks, and high-impact study materials.
                </p>
            </div>
        </div>

        <!-- Feature 3 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <h5 class="fw-bold mb-2">3. Milestone Learning</h5>
                <p class="text-muted small mb-0">
                    Break complex skills into digestible, bite-sized stages with curated articles, videos, and documentation.
                </p>
            </div>
        </div>

        <!-- Feature 4 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-circle-question"></i>
                </div>
                <h5 class="fw-bold mb-2">4. Milestone Quizzes & Retries</h5>
                <p class="text-muted small mb-0">
                    Validate comprehension with database-driven MCQ evaluations. Score 70% or higher to unlock subsequent stages.
                </p>
            </div>
        </div>

        <!-- Feature 5 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h5 class="fw-bold mb-2">5. Live Progress & Streaks</h5>
                <p class="text-muted small mb-0">
                    Track your daily momentum, completion percentages, and milestone velocity with visual performance analytics.
                </p>
            </div>
        </div>

        <!-- Feature 6 -->
        <div class="col-md-4">
            <div class="card card-custom h-100 p-4">
                <div class="card-icon-box">
                    <i class="fa-solid fa-award"></i>
                </div>
                <h5 class="fw-bold mb-2">6. Verified Certification</h5>
                <p class="text-muted small mb-0">
                    Conquer the comprehensive final assessment to generate an authentic, printable Certificate of Completion.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     3. THE GUIDED 6-STEP JOURNEY (WORKFLOW)
     ========================================================================= -->
<div class="py-5 border-top border-bottom mb-5" style="background: var(--card-bg);">
    <div class="container">
        <div class="text-center mb-5">
            <div class="d-block mb-1">
                <span class="mono-subtag">// LEARNING PIPELINE</span>
            </div>
            <span class="badge badge-status badge-current mb-2">Guided Pathway</span>
            <h2 class="fw-bold">The Guided 6-Step Journey</h2>
            <p class="text-muted max-w-700 mx-auto">An intentional, frictionless learning pipeline to guarantee measurable outcomes.</p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- Step 1 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">1</div>
                    <i class="fa-solid fa-compass text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Pick Skill</h6>
                    <small class="text-muted">Discover or Select</small>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">2</div>
                    <i class="fa-solid fa-route text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">AI Roadmap</h6>
                    <small class="text-muted">Adaptive Plan</small>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">3</div>
                    <i class="fa-solid fa-list-check text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Milestones</h6>
                    <small class="text-muted">Structured Tasks</small>
                </div>
            </div>

            <!-- Step 4 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">4</div>
                    <i class="fa-solid fa-circle-question text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">MCQ Quizzes</h6>
                    <small class="text-muted">70% Pass Mark</small>
                </div>
            </div>

            <!-- Step 5 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">5</div>
                    <i class="fa-solid fa-graduation-cap text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Final Exam</h6>
                    <small class="text-muted">Comprehensive Test</small>
                </div>
            </div>

            <!-- Step 6 -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="workflow-step-card">
                    <div class="workflow-step-number">6</div>
                    <i class="fa-solid fa-certificate text-primary fs-4 mb-2"></i>
                    <h6 class="fw-bold mb-1">Certificate</h6>
                    <small class="text-muted">Earn & Print</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     3B. TRENDING CAREER SKILLS ACROSS FIELDS (CURATED SPOTLIGHT)
     ========================================================================= -->
<?php if (!empty($trendingSkills)): ?>
<div id="trending" class="container my-5 py-2">
    <div class="text-center mb-4">
        <div class="d-block mb-1">
            <span class="mono-subtag">// IN-DEMAND CROSS-DOMAIN PATHS</span>
        </div>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 mb-2">
            <i class="fa-solid fa-fire text-warning me-1"></i> Trending Right Now
        </span>
        <h2 class="fw-bold">Current Trending Skills Across Fields</h2>
        <p class="text-muted max-w-700 mx-auto">
            Not sure what the industry is hiring for? Pick from curated high-demand career tracks across Tech, AI, Design, Business, and Communication—each bundling essential prerequisites inside its roadmap.
        </p>
    </div>

    <div class="row g-4 justify-content-center">
        <?php foreach ($trendingSkills as $trend): ?>
            <?php $trendLink = isset($_SESSION['user_id']) ? 'manual-select.php?filter=trending' : 'login.php?msg=login_required'; ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 p-4 d-flex flex-column border-top border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                            <i class="fa-solid <?php echo htmlspecialchars($trend['category_icon']); ?> me-1"></i>
                            <?php echo htmlspecialchars($trend['category_name']); ?>
                        </span>
                        <span class="badge bg-warning text-dark rounded-pill">
                            <i class="fa-solid fa-fire me-1"></i> Trending
                        </span>
                    </div>

                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($trend['name']); ?></h5>
                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($trend['description']); ?></p>

                    <?php if (!empty($trend['included_skills'])): ?>
                        <div class="p-2 px-3 rounded-3 mb-3 mt-auto small" style="background: var(--bg-color); border: 1px solid var(--border-color);">
                            <strong class="text-primary d-block" style="font-size: 0.72rem; letter-spacing: 0.3px;">
                                <i class="fa-solid fa-layer-group me-1"></i> INCLUDED INSIDE ROADMAP
                            </strong>
                            <span class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($trend['included_skills']); ?></span>
                        </div>
                    <?php endif; ?>

                    <a href="<?php echo $trendLink; ?>" class="btn btn-primary-custom btn-sm w-100 py-2">
                        Explore This Track <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================================
     4. CATEGORY-WISE SKILLS SHOWCASE (5 DOMAINS)
     ========================================================================= -->
<div id="curriculum" class="container my-5 py-3">
    <div class="text-center mb-5">
        <div class="d-block mb-1">
            <span class="mono-subtag">// <?php echo count($categories); ?> CAREER DOMAINS • <?php echo count($allSkills); ?> CURATED SKILLS</span>
        </div>
        <span class="badge badge-status badge-current mb-2">
            <i class="fa-solid fa-graduation-cap me-1"></i> Comprehensive Curriculum
        </span>
        <h2 class="fw-bold">Explore All <?php echo count($allSkills); ?> Skills by Category</h2>
        <p class="text-muted max-w-700 mx-auto">
            Browse our complete directory of <?php echo count($allSkills); ?> curated skills across <?php echo count($categories); ?> core career domains. Every track features structured milestones, quizzes, and verifiable certification.
        </p>
    </div>

    <!-- 5 Category Domain Cards -->
    <div class="d-flex flex-column gap-4">
        <?php foreach ($categories as $cat): ?>
            <?php $catSkills = $skillsByCategory[$cat['id']] ?? []; ?>
            <div class="domain-curriculum-card">
                <!-- Domain Header -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-3 border-bottom" style="border-color: var(--border-color) !important;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="domain-icon-box">
                            <i class="fa-solid <?php echo htmlspecialchars($cat['icon']); ?>"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($cat['name']); ?></h4>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                                    <?php echo count($catSkills); ?> Skills
                                </span>
                            </div>
                            <small class="text-muted"><?php echo htmlspecialchars($cat['description']); ?></small>
                        </div>
                    </div>
                    <div>
                        <a href="discover-skill.php?category_id=<?php echo $cat['id']; ?>" class="btn btn-primary-custom btn-sm text-nowrap">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Diagnose Gaps
                        </a>
                    </div>
                </div>

                <!-- 10 Skills Chip Grid -->
                <div class="row g-2 g-md-3">
                    <?php foreach ($catSkills as $skill): ?>
                        <?php 
                            $diff = htmlspecialchars($skill['difficulty']);
                            $diffDotClass = ($diff === 'Beginner') ? 'diff-beginner' : 
                                            (($diff === 'Intermediate') ? 'diff-intermediate' : 'diff-all-levels');
                            $link = isset($_SESSION['user_id']) ? 'manual-select.php' : 'login.php?msg=login_required';
                        ?>
                        <div class="col-sm-6 col-md-4 col-lg-3 col-xl-2-4">
                            <a href="<?php echo $link; ?>" class="skill-chip-item" title="<?php echo htmlspecialchars($skill['description']); ?>">
                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                    <span class="skill-diff-dot <?php echo $diffDotClass; ?>" title="<?php echo $diff; ?>"></span>
                                    <span class="text-truncate fw-semibold" style="font-size: 0.88rem;"><?php echo htmlspecialchars($skill['name']); ?></span>
                                </div>
                                <i class="fa-solid fa-chevron-right text-muted small opacity-50"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Bottom Diagnostic Callout Box -->
    <div class="card card-custom mt-5 p-4 p-md-5 text-center">
        <div class="max-w-700 mx-auto">
            <span class="badge badge-status badge-current mb-2"><i class="fa-solid fa-compass me-1"></i> Intelligent Matching</span>
            <h4 class="fw-bold mb-2">Unsure Which Skill Offers Maximum Value?</h4>
            <p class="text-muted small mb-4">
                Instead of guessing, take our 2-minute diagnostic questionnaire. Our algorithm calculates your Skill Gap Index to pinpoint exactly which tracks offer you the highest room for development.
            </p>
            <a href="discover-skill.php" class="btn btn-primary-custom px-4 py-2">
                <i class="fa-solid fa-wand-magic-sparkles me-2"></i> Start Skill Discovery Assessment
            </a>
        </div>
    </div>
</div>

<!-- =========================================================================
     5. FREQUENTLY ASKED QUESTIONS (FAQ)
     ========================================================================= -->
<div class="container my-5 py-2" id="faq">
    <div class="text-center mb-5">
        <div class="d-block mb-1">
            <span class="mono-subtag">// EVERYTHING YOU NEED TO KNOW</span>
        </div>
        <span class="badge badge-status badge-current mb-2">
            <i class="fa-solid fa-circle-question me-1"></i> Frequently Asked Questions
        </span>
        <h2 class="fw-bold">Got Questions? We Have Answers.</h2>
        <p class="text-muted max-w-700 mx-auto">
            Explore how SkillCraft structures intelligent curriculum tracks, milestone evaluations, and verifiable credentials.
        </p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="accordion faq-accordion" id="skillCraftFaq">
                
                <!-- FAQ 1 -->
                <div class="accordion-item faq-item mb-3">
                    <h2 class="accordion-header" id="faqHeading1">
                        <button class="accordion-button collapsed faq-btn" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse1" aria-expanded="false" aria-controls="faqCollapse1">
                            <span class="faq-icon-pill me-3"><i class="fa-solid fa-brain"></i></span>
                            <span class="fw-bold fs-6">How does SkillCraft structure my personalized roadmap?</span>
                        </button>
                    </h2>
                    <div id="faqCollapse1" class="accordion-collapse collapse" aria-labelledby="faqHeading1" data-bs-parent="#skillCraftFaq">
                        <div class="accordion-body faq-body">
                            SkillCraft evaluates your baseline knowledge through an adaptive diagnostic questionnaire and uses the Google Gemini AI engine to synthesize a structured 4-stage sequential roadmap (Core Fundamentals &rarr; Applied Workflows &rarr; Advanced Modularity &rarr; Capstone Project) tailored strictly to your proficiency tier (Beginner, Intermediate, or Advanced).
                        </div>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="accordion-item faq-item mb-3">
                    <h2 class="accordion-header" id="faqHeading2">
                        <button class="accordion-button collapsed faq-btn" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse2" aria-expanded="false" aria-controls="faqCollapse2">
                            <span class="faq-icon-pill me-3"><i class="fa-solid fa-compass"></i></span>
                            <span class="fw-bold fs-6">Can I choose a skill directly without taking the diagnostic assessment?</span>
                        </button>
                    </h2>
                    <div id="faqCollapse2" class="accordion-collapse collapse" aria-labelledby="faqHeading2" data-bs-parent="#skillCraftFaq">
                        <div class="accordion-body faq-body">
                            Yes! SkillCraft supports two distinct pathways: the <strong>Guided AI Discovery route</strong> (which evaluates your skill gaps first) and the <strong>Direct Selection Catalog</strong>, where you can browse and enroll directly into any of the 50 accredited skills across 5 career domains.
                        </div>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="accordion-item faq-item mb-3">
                    <h2 class="accordion-header" id="faqHeading3">
                        <button class="accordion-button collapsed faq-btn" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse3" aria-expanded="false" aria-controls="faqCollapse3">
                            <span class="faq-icon-pill me-3"><i class="fa-solid fa-shield-halved"></i></span>
                            <span class="fw-bold fs-6">How do milestone progression gates and quizzes work?</span>
                        </button>
                    </h2>
                    <div id="faqCollapse3" class="accordion-collapse collapse" aria-labelledby="faqHeading3" data-bs-parent="#skillCraftFaq">
                        <div class="accordion-body faq-body">
                            Each milestone features an actionable task checklist and curated study materials. To maintain academic rigor and unlock subsequent stages, you must pass a 5-question milestone evaluation quiz with a score of at least <strong>70%</strong>. You can retake quizzes at any time with instant conceptual feedback and explanations.
                        </div>
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="accordion-item faq-item mb-3">
                    <h2 class="accordion-header" id="faqHeading4">
                        <button class="accordion-button collapsed faq-btn" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse4" aria-expanded="false" aria-controls="faqCollapse4">
                            <span class="faq-icon-pill me-3"><i class="fa-solid fa-award"></i></span>
                            <span class="fw-bold fs-6">What are the requirements to earn a verified Certificate of Completion?</span>
                        </button>
                    </h2>
                    <div id="faqCollapse4" class="accordion-collapse collapse" aria-labelledby="faqHeading4" data-bs-parent="#skillCraftFaq">
                        <div class="accordion-body faq-body">
                            Once you complete all 4 milestone quizzes in your track, the Final Competency Assessment unlocks. Scoring 70% or higher on this comprehensive capstone exam awards an authentic platform Certificate of Completion featuring distinction honors tiers (Gold &ge; 90%, Silver &ge; 80%, Bronze &ge; 70%) and a unique verification ID verified via our public registry.
                        </div>
                    </div>
                </div>

                <!-- FAQ 5 -->
                <div class="accordion-item faq-item mb-3">
                    <h2 class="accordion-header" id="faqHeading5">
                        <button class="accordion-button collapsed faq-btn" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse5" aria-expanded="false" aria-controls="faqCollapse5">
                            <span class="faq-icon-pill me-3"><i class="fa-solid fa-fire"></i></span>
                            <span class="fw-bold fs-6">Can I track learning velocity and daily momentum?</span>
                        </button>
                    </h2>
                    <div id="faqCollapse5" class="accordion-collapse collapse" aria-labelledby="faqHeading5" data-bs-parent="#skillCraftFaq">
                        <div class="accordion-body faq-body">
                            Absolutely. Your personal dashboard provides real-time learning telemetry, including a 7-day active streak tracker, quiz scoring trends, milestone velocity metrics, and comprehensive competency analytics.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     6. PRE-FOOTER CALL TO ACTION BANNER
     ========================================================================= -->
<div class="container mb-5 pb-3">
    <div class="cta-banner-custom text-center">
        <div class="d-block mb-2">
            <span class="mono-subtag" style="color: #cbd5e1 !important;">// START YOUR JOURNEY TODAY</span>
        </div>
        <h2 class="fw-bold mb-3" style="color: #ffffff !important;">Ready to Elevate Your Skill Set?</h2>
        <p class="max-w-700 mx-auto mb-4 fs-5" style="color: #cbd5e1 !important;">
            Join SkillCraft today. Experience guided, measurable learning with intelligent skill gap matching, structured roadmaps, and verifiable certifications.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-primary-custom btn-lg">
                    <i class="fa-solid fa-gauge-high me-2"></i> Continue to Dashboard
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary-custom btn-lg">
                    <i class="fa-solid fa-user-plus me-2"></i> Create Free Account
                </a>
                <a href="login.php" class="btn btn-outline-light btn-lg rounded-3 px-4">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
