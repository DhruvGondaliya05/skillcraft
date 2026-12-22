<?php
/**
 * Trending Skills Helper - includes/trending.php
 * SkillCraft - Personal Skill Development Platform
 *
 * Keeps all Trending Skills logic in one simple, easy-to-read file:
 * 1. Safely adds the 2 new columns (`is_trending`, `included_skills`) if missing.
 * 2. Seeds the 5 cross-domain trending skills + milestone templates if missing.
 * 3. Provides simple helper functions to fetch or toggle trending status.
 */

/**
 * Step 1: Return the default 5 curated cross-domain trending skills.
 * Keeping them in one clean array makes the code easy to read and update.
 */
function getDefaultTrendingSkillDefinitions(): array {
    return [
        [
            'id' => 51,
            'category_id' => 1, // Technical & Programming
            'name' => 'AI & Machine Learning',
            'description' => 'End-to-end AI & ML pathway starting from Python fundamentals, data analysis with NumPy and Pandas, ML models, and neural network basics.',
            'difficulty' => 'Intermediate',
            'included_skills' => 'Python Basics, NumPy & Pandas, Scikit-Learn, Neural Networks',
            'milestones' => [
                [5, 1, 'Python Foundations for AI & Data', 'Build essential Python programming basics tailored for data science and AI workflows.', 'Learn Python syntax, variables, loops, functions, and libraries setup needed before training machine learning models.'],
                [6, 2, 'Data Analysis with NumPy & Pandas', 'Clean, transform, and analyze real-world datasets using arrays and DataFrames.', 'Master NumPy array math, Pandas CSV reading, filtering, grouping, handling missing values, and quick exploratory analysis.'],
                [7, 3, 'Machine Learning with Scikit-Learn', 'Train, evaluate, and compare classic supervised and unsupervised ML models.', 'Understand train-test splits, regression, classification, decision trees, accuracy metrics, and overfitting prevention.'],
                [8, 4, 'Neural Networks & AI Capstone', 'Grasp how neural networks learn and complete an end-to-end AI project.', 'Explore neurons, gradient descent, backpropagation intuition, model evaluation, and build a portfolio-ready ML capstone.'],
            ],
        ],
        [
            'id' => 52,
            'category_id' => 5, // Productivity & Career
            'name' => 'Prompt Engineering & AI Workflows',
            'description' => 'Master structured prompting, LLM reasoning techniques, and practical AI automation useful across technical and non-technical careers.',
            'difficulty' => 'Beginner',
            'included_skills' => 'LLM Basics, Structured Prompting, Chain-of-Thought, AI Automation',
            'milestones' => [
                [9, 1, 'How LLMs Work & Prompt Basics', 'Understand large language model fundamentals and write clear baseline prompts.', 'Learn tokens, context windows, hallucinations, and clear instruction framing for reliable AI responses.'],
                [10, 2, 'Structured Prompt Frameworks', 'Apply repeatable prompt patterns for consistent, high-quality outputs.', 'Practice role prompting, delimiters, few-shot examples, output formatting (JSON/tables), and iterative refinement.'],
                [11, 3, 'Advanced Reasoning & Evaluation', 'Guide AI models through multi-step tasks and critically verify answers.', 'Master chain-of-thought prompting, decomposition, edge-case checks, fact verification, and prompt testing workflows.'],
                [12, 4, 'AI Productivity & Workflow Capstone', 'Automate real study, writing, coding, and research workflows responsibly.', 'Design a reusable prompt library and build a practical AI-assisted workflow tailored to your chosen career field.'],
            ],
        ],
        [
            'id' => 53,
            'category_id' => 2, // Design & Creative
            'name' => 'AI-Assisted UI/UX Prototyping',
            'description' => 'Design modern interfaces faster with UX wireframing, Figma design systems, reusable components, and interactive prototyping workflows.',
            'difficulty' => 'Intermediate',
            'included_skills' => 'UX Wireframing, Figma Systems, Design Tokens, Interactive Prototyping',
            'milestones' => [
                [13, 1, 'UX Foundations & Figma Setup', 'Learn core UI/UX principles and navigate the Figma design workspace.', 'Understand visual hierarchy, contrast, usability basics, frames, shapes, alignment grids, and essential shortcuts.'],
                [14, 2, 'Wireframing & Layout Workflows', 'Translate user problems into clear wireframes and responsive layouts.', 'Build low-to-high-fidelity wireframes, user flows, responsive grids, and structured page mockups efficiently.'],
                [15, 3, 'Design Systems & Reusable UI', 'Create scalable component libraries with consistent colors and typography.', 'Organize color styles, text scales, reusable components, variants, and collaborative design system standards.'],
                [16, 4, 'Interactive Prototyping & Handoff', 'Build clickable prototypes and prepare clean specs for development.', 'Connect screens with interactive transitions, test usability flows, polish portfolio screens, and prepare developer handoff.'],
            ],
        ],
        [
            'id' => 54,
            'category_id' => 4, // Business & Management
            'name' => 'Business Intelligence & Power BI',
            'description' => 'Turn raw business data into executive KPI dashboards using Power Query cleaning, table relationships, DAX formulas, and data visuals.',
            'difficulty' => 'Beginner',
            'included_skills' => 'Power Query, Data Modeling, DAX Basics, KPI Dashboards',
            'milestones' => [
                [17, 1, 'Power BI Basics & Data Loading', 'Set up Power BI Desktop and connect spreadsheets and business datasets.', 'Explore the Power BI interface, import Excel/CSV data, understand reports vs. dashboards, and build starter visuals.'],
                [18, 2, 'Data Cleaning & Data Modeling', 'Transform messy raw tables into clean, connected star-schema models.', 'Use Power Query to filter, split, merge, and fix data types, then create clean table relationships.'],
                [19, 3, 'DAX Formulas & Key Metrics', 'Calculate meaningful KPIs and business measures using DAX expressions.', 'Understand calculated columns vs. measures, core aggregations, filter context, and dynamic business metrics.'],
                [20, 4, 'Executive Dashboards & Capstone', 'Design interactive, decision-ready dashboards and present data insights.', 'Combine slicers, KPI cards, drill-through visuals, and clean layout hierarchy in an end-to-end BI project.'],
            ],
        ],
        [
            'id' => 55,
            'category_id' => 3, // Communication & Language
            'name' => 'Digital Storytelling & Content Strategy',
            'description' => 'Craft persuasive digital stories, audience-first content plans, engaging video scripts, and confident presentations across platforms.',
            'difficulty' => 'All Levels',
            'included_skills' => 'Story Arcs, Video Scripting, Audience Strategy, Persuasive Speaking',
            'milestones' => [
                [21, 1, 'Storytelling Foundations & Audience', 'Understand why stories hold attention and define a clear target audience.', 'Learn story hooks, emotional resonance, core message clarity, and framing ideas around real audience needs.'],
                [22, 2, 'Content Strategy & Scripting', 'Plan structured content ideas and write clear, engaging scripts.', 'Develop content pillars, simple problem-solution arcs, retention-focused intros, and conversational scripts.'],
                [23, 3, 'Delivery, Voice & Visual Impact', 'Present stories clearly through confident speaking and clean visuals.', 'Improve vocal pacing, body language, slide simplicity, and visual cues so audiences stay engaged throughout.'],
                [24, 4, 'Persuasive Campaigns & Portfolio', 'Synthesize strategy and storytelling into a cohesive presentation or pitch.', 'Deliver a compelling end-to-end talk, pitch deck, or content series ready for interviews, clients, or online portfolios.'],
            ],
        ],
    ];
}

/**
 * Step 2: Safely upgrade an existing database without losing any user data.
 * Adds `is_trending` and `included_skills` columns if missing, and inserts
 * the 5 starter trending skills only if they are not already present.
 */
function ensureTrendingSetup(?PDO $pdo): void {
    static $alreadyChecked = false;
    if ($alreadyChecked || !$pdo) {
        return;
    }
    $alreadyChecked = true;

    try {
        // 1. Check and add `is_trending` column if missing
        $col1 = $pdo->query("SHOW COLUMNS FROM `skills` LIKE 'is_trending'")->fetch();
        if (!$col1) {
            $pdo->exec("ALTER TABLE `skills` ADD COLUMN `is_trending` TINYINT(1) NOT NULL DEFAULT 0 AFTER `difficulty`");
        }

        // 2. Check and add `included_skills` column if missing
        $col2 = $pdo->query("SHOW COLUMNS FROM `skills` LIKE 'included_skills'")->fetch();
        if (!$col2) {
            $pdo->exec("ALTER TABLE `skills` ADD COLUMN `included_skills` VARCHAR(255) NULL AFTER `is_trending`");
        }

        // 3. Seed the 5 trending skills if missing (by name, so existing IDs stay safe)
        $findSkillStmt = $pdo->prepare("SELECT id FROM `skills` WHERE `name` = :name LIMIT 1");
        $insertSkillStmt = $pdo->prepare("
            INSERT INTO `skills` (`id`, `category_id`, `name`, `description`, `difficulty`, `is_trending`, `included_skills`, `is_active`)
            VALUES (:id, :cid, :name, :desc, :diff, 1, :inc, 1)
        ");
        $checkTplStmt = $pdo->prepare("SELECT COUNT(*) FROM `milestone_templates` WHERE `skill_id` = :sid");
        $insertTplStmt = $pdo->prepare("
            INSERT INTO `milestone_templates` (`skill_id`, `sequence_no`, `title`, `goal`, `description`)
            VALUES (:sid, :seq, :title, :goal, :desc)
        ");

        foreach (getDefaultTrendingSkillDefinitions() as $skill) {
            $findSkillStmt->execute([':name' => $skill['name']]);
            $existingId = $findSkillStmt->fetchColumn();

            if (!$existingId) {
                // Only seed the default trending skill when it doesn't exist yet
                $idTaken = $pdo->prepare("SELECT COUNT(*) FROM `skills` WHERE `id` = :id");
                $idTaken->execute([':id' => $skill['id']]);

                if ((int)$idTaken->fetchColumn() === 0) {
                    $insertSkillStmt->execute([
                        ':id'   => $skill['id'],
                        ':cid'  => $skill['category_id'],
                        ':name' => $skill['name'],
                        ':desc' => $skill['description'],
                        ':diff' => $skill['difficulty'],
                        ':inc'  => $skill['included_skills'],
                    ]);
                    $skillId = (int)$skill['id'];
                } else {
                    // Fallback if custom DB already used ID 51-55
                    $autoStmt = $pdo->prepare("
                        INSERT INTO `skills` (`category_id`, `name`, `description`, `difficulty`, `is_trending`, `included_skills`, `is_active`)
                        VALUES (:cid, :name, :desc, :diff, 1, :inc, 1)
                    ");
                    $autoStmt->execute([
                        ':cid'  => $skill['category_id'],
                        ':name' => $skill['name'],
                        ':desc' => $skill['description'],
                        ':diff' => $skill['difficulty'],
                        ':inc'  => $skill['included_skills'],
                    ]);
                    $skillId = (int)$pdo->lastInsertId();
                }
            } else {
                $skillId = (int)$existingId;
            }

            // Ensure milestone templates exist for this trending skill (let AUTO_INCREMENT assign safe IDs)
            $checkTplStmt->execute([':sid' => $skillId]);
            if ((int)$checkTplStmt->fetchColumn() === 0) {
                foreach ($skill['milestones'] as $tpl) {
                    $insertTplStmt->execute([
                        ':sid'   => $skillId,
                        ':seq'   => $tpl[1],
                        ':title' => $tpl[2],
                        ':goal'  => $tpl[3],
                        ':desc'  => $tpl[4],
                    ]);
                }
            }
        }
    } catch (PDOException $e) {
        error_log('Trending Setup Error: ' . $e->getMessage());
    }
}

/**
 * Step 3: Fetch all currently active Trending skills (for Home, Choose Skill, Catalog).
 */
function getTrendingSkills(?PDO $pdo, int $limit = 6): array {
    if (!$pdo) {
        return [];
    }
    ensureTrendingSetup($pdo);

    try {
        $limit = max(1, min(20, $limit));
        $stmt = $pdo->query("
            SELECT s.*, c.name AS category_name, c.icon AS category_icon
            FROM `skills` s
            JOIN `skill_categories` c ON s.category_id = c.id
            WHERE s.is_active = 1 AND s.is_trending = 1
            ORDER BY s.id ASC
            LIMIT {$limit}
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Step 4: Fetch all skills with their trending flag (for the Admin Manager table).
 */
function getAllSkillsForAdmin(?PDO $pdo): array {
    if (!$pdo) {
        return [];
    }
    ensureTrendingSetup($pdo);

    try {
        $stmt = $pdo->query("
            SELECT s.id, s.name, s.difficulty, s.is_trending, s.included_skills,
                   c.name AS category_name, c.icon AS category_icon
            FROM `skills` s
            JOIN `skill_categories` c ON s.category_id = c.id
            WHERE s.is_active = 1
            ORDER BY s.is_trending DESC, c.id ASC, s.name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Step 5: Admin toggle helper — mark any skill as Trending (1) or Normal (0).
 */
function setSkillTrendingStatus(PDO $pdo, int $skillId, bool $isTrending, ?string $includedSkills = null): bool {
    ensureTrendingSetup($pdo);

    if ($includedSkills !== null) {
        $stmt = $pdo->prepare("
            UPDATE `skills`
            SET `is_trending` = :flag, `included_skills` = :inc
            WHERE `id` = :sid
        ");
        return $stmt->execute([
            ':flag' => $isTrending ? 1 : 0,
            ':inc'  => trim($includedSkills) !== '' ? trim($includedSkills) : null,
            ':sid'  => $skillId,
        ]);
    }

    $stmt = $pdo->prepare("UPDATE `skills` SET `is_trending` = :flag WHERE `id` = :sid");
    return $stmt->execute([
        ':flag' => $isTrending ? 1 : 0,
        ':sid'  => $skillId,
    ]);
}
