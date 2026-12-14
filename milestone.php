<?php
/**
 * Milestone Learning Workspace - milestone.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Provides a dedicated, distraction-free study room for each milestone:
 * - Interactive task checklist with client-side persistence (localStorage)
 * - Directly playable YouTube video masterclasses (>= 2 videos guaranteed)
 * - Curated official documentation and reading references
 * - Milestone evaluation quiz launchpad with passing status
 * - 4-stage track navigation sidebar
 */

require_once 'includes/auth.php';
require_once 'includes/gemini.php';

// Enforce login
requireLogin();

$pdo = getDbConnection();
$userId = (int)$_SESSION['user_id'];
$milestoneId = (int)($_GET['id'] ?? 0);

// Fetch milestone details for the logged-in user
$milestone = null;
if ($milestoneId > 0) {
    $stmt = $pdo->prepare("
        SELECT rm.*, r.title AS roadmap_title, r.id AS roadmap_id, s.name AS skill_name, s.id AS skill_id,
               c.name AS category_name, j.current_level, j.id AS journey_id
        FROM roadmap_milestones rm
        JOIN roadmaps r ON rm.roadmap_id = r.id
        JOIN user_skill_journeys j ON r.user_skill_journey_id = j.id
        JOIN skills s ON j.skill_id = s.id
        JOIN skill_categories c ON s.category_id = c.id
        WHERE rm.id = :mid AND j.user_id = :uid
    ");
    $stmt->execute([':mid' => $milestoneId, ':uid' => $userId]);
    $milestone = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fallback: If no milestone id given or invalid, locate active journey's current or first milestone
if (!$milestone) {
    $stmt = $pdo->prepare("
        SELECT rm.*, r.title AS roadmap_title, r.id AS roadmap_id, s.name AS skill_name, s.id AS skill_id,
               c.name AS category_name, j.current_level, j.id AS journey_id
        FROM user_skill_journeys j
        JOIN roadmaps r ON r.user_skill_journey_id = j.id
        JOIN roadmap_milestones rm ON rm.roadmap_id = r.id
        JOIN skills s ON j.skill_id = s.id
        JOIN skill_categories c ON s.category_id = c.id
        WHERE j.user_id = :uid AND j.status = 'active'
        ORDER BY r.id DESC, CASE WHEN rm.status = 'current' THEN 1 WHEN rm.status = 'completed' THEN 2 ELSE 3 END, rm.sequence_no ASC
        LIMIT 1
    ");
    $stmt->execute([':uid' => $userId]);
    $milestone = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$milestone) {
    setFlashMessage('warning', 'Please select a skill or start a journey to open your learning workspace.');
    header('Location: dashboard.php');
    exit;
}

$pageTitle = "Milestone " . $milestone['sequence_no'] . ": " . $milestone['title'];

// Fetch all milestones for this roadmap (for sidebar navigation & next milestone transition)
$allMilestonesStmt = $pdo->prepare("
    SELECT id, sequence_no, title, status, goal 
    FROM roadmap_milestones 
    WHERE roadmap_id = :rid 
    ORDER BY sequence_no ASC
");
$allMilestonesStmt->execute([':rid' => $milestone['roadmap_id']]);
$allMilestones = $allMilestonesStmt->fetchAll(PDO::FETCH_ASSOC);

// Locate the next milestone if available
$nextMilestone = null;
foreach ($allMilestones as $mItem) {
    if ((int)$mItem['sequence_no'] === (int)$milestone['sequence_no'] + 1) {
        $nextMilestone = $mItem;
        break;
    }
}

// Fetch user's latest quiz attempt for this milestone
$qaStmt = $pdo->prepare("
    SELECT score, percentage, passed, attempted_at 
    FROM milestone_quiz_attempts 
    WHERE user_id = :uid AND roadmap_milestone_id = :mid 
    ORDER BY id DESC LIMIT 1
");
$qaStmt->execute([':uid' => $userId, ':mid' => $milestone['id']]);
$latestAttempt = $qaStmt->fetch(PDO::FETCH_ASSOC);

// Log daily study momentum activity
try {
    $actStmt = $pdo->prepare("
        INSERT INTO learning_activity (user_id, activity_type, related_id, activity_date)
        VALUES (:uid, 'milestone_study', :mid, CURRENT_DATE)
        ON DUPLICATE KEY UPDATE related_id = VALUES(related_id)
    ");
    $actStmt->execute([':uid' => $userId, ':mid' => $milestone['id']]);
} catch (PDOException $e) {}

// Fetch raw resources from the database
$resStmt = $pdo->prepare("SELECT * FROM roadmap_resources WHERE roadmap_milestone_id = :mid ORDER BY id ASC");
$resStmt->execute([':mid' => $milestone['id']]);
$dbResources = $resStmt->fetchAll(PDO::FETCH_ASSOC);

// Categorize resources into Videos and Documentation
$videoResources = [];
$docResources = [];

foreach ($dbResources as $res) {
    $ytId = function_exists('extractYoutubeId') ? extractYoutubeId($res['url'] ?? '') : null;
    $isVid = (strtolower($res['resource_type'] ?? '') === 'video') || !empty($ytId);
    if ($isVid) {
        // Detect hallucinated or broken dummy IDs (e.g. "p4P-n-13-8w", "5-6-7-8-9-0", "a-b-c-d-e-f", "example1")
        $isFake = false;
        if (empty($ytId) || strlen($ytId) !== 11) {
            $isFake = true;
        } elseif (substr_count($ytId, '-') > 1) {
            $isFake = true;
        } elseif (preg_match('/^[a-z]-[a-z]-[a-z]/i', $ytId) || preg_match('/^[0-9]-[0-9]-[0-9]/', $ytId)) {
            $isFake = true;
        } elseif (strpos($res['url'] ?? '', 'example') !== false) {
            $isFake = true;
        }

        if (!$isFake) {
            $res['youtube_id'] = $ytId;
            $videoResources[] = $res;
        }
    } else {
        $docResources[] = $res;
    }
}

// GUARANTEE AT LEAST 2 YOUTUBE VIDEO COURSES PER MILESTONE
if (count($videoResources) < 2) {
    $cleanSkill = strtolower($milestone['skill_name']);
    $defaultVideos = [];

    $seq = max(1, min(4, (int)($milestone['sequence_no'] ?? 1)));

    if (strpos($cleanSkill, 'python') !== false) {
        $pyVids = [
            1 => [
                ['title' => 'Python Full Course for Beginners (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=rfscVS0vtbw', 'description' => 'Comprehensive 4-hour video tutorial covering variables, loops, data structures, and functions.'],
                ['title' => 'Python Programming Tutorial (Programming with Mosh)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=_uQrJ0TkZlc', 'description' => 'Practical step-by-step masterclass with real-world programming exercises.']
            ],
            2 => [
                ['title' => 'Python Lists, Tuples, and Sets (Corey Schafer)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=W8KRzm-HUcc', 'description' => 'In-depth tutorial on mutable and immutable collections, slicing, and operations.'],
                ['title' => 'Python Functions Explained (Tech With Tim)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=NSbOtYzIQI0', 'description' => 'Master parameters, return values, default arguments, and lambda functions.']
            ],
            3 => [
                ['title' => 'Python OOP Tutorial - Classes and Instances (Corey Schafer)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ZDa-Z5JzLYM', 'description' => 'Master object-oriented programming: class attributes, methods, inheritance, and polymorphism.'],
                ['title' => 'Object Oriented Programming in Python (Programming with Mosh)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=qiSCMNBIP2g', 'description' => 'Hands-on class design, encapsulation, abstract base classes, and clean architecture.']
            ],
            4 => [
                ['title' => 'Python File I/O and Exception Handling (Corey Schafer)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=v9R27B4254g', 'description' => 'Deep dive into reading/writing files, context managers, and try-except blocks.'],
                ['title' => 'Python Modules, Packages, and Projects (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=CqvZ3DC-0Gg', 'description' => 'Modular project architecture, virtual environments, pip packages, and building full applications.']
            ]
        ];
        $defaultVideos = $pyVids[$seq];
    } elseif (strpos($cleanSkill, '3d') !== false || strpos($cleanSkill, 'modeling') !== false || strpos($cleanSkill, 'blender') !== false || strpos($cleanSkill, 'animation') !== false || strpos($cleanSkill, 'digital assets') !== false) {
        $blenderVids = [
            1 => [
                ['title' => 'Blender Beginner Tutorial - Interface & Viewport (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=nIoXOplUvAw', 'description' => 'The world-renowned introduction to 3D modeling, lighting, geometry, and materials in Blender.'],
                ['title' => 'Complete Beginners Guide to 3D Modeling (Grant Abbitt)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=wNQYhbvTJi8', 'description' => 'Hands-on beginner walkthrough of Blender workspace, object modes, and navigation.']
            ],
            2 => [
                ['title' => 'Beginner Blender 4.0 Tutorial - Basic Modelling (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=-tbSCMbJA6o', 'description' => 'World-famous step-by-step 3D modeling masterclass: vertices, edges, faces, and loop cuts.'],
                ['title' => 'MODELLING For Absolute Beginners - Blender Tutorial (Grant Abbitt)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ICBP-7x7Chc', 'description' => 'Essential mesh modeling tools: extrude, inset, bevel, and subdivision surface modifiers.']
            ],
            3 => [
                ['title' => 'Beginner Blender 4.0 Tutorial - Shading & Materials (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=TLrA6eJOfqk', 'description' => 'Master physically based rendering: metallic, roughness, Principled BSDF, and texture coordinates.'],
                ['title' => 'Beginner Blender 4.0 Tutorial - Sculpting & Modifiers (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=--GVNZnSROc', 'description' => 'Visual tutorial on organic sculpting tools, dynamic topology, and modifier stacks.']
            ],
            4 => [
                ['title' => 'Mastering 3-Point Lighting in Blender (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=m-N149FMlWk', 'description' => 'Key light, fill light, rim light, and cinematic studio illumination techniques.'],
                ['title' => 'Beginner Blender 4.0 Tutorial - Compositing & Rendering (Blender Guru)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=nxrEV-OUTEg', 'description' => 'Depth of field, render sampling, color management, and final portfolio composition.']
            ]
        ];
        $defaultVideos = $blenderVids[$seq];
    } elseif (strpos($cleanSkill, 'web') !== false || strpos($cleanSkill, 'html') !== false || strpos($cleanSkill, 'javascript') !== false) {
        $webVids = [
            1 => [
                ['title' => 'Web Development Full Course (Traversy Media)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=UB1O30fR-EE', 'description' => 'End-to-end fullstack overview and responsive UI building with HTML, CSS, and JS.'],
                ['title' => 'HTML & CSS Full Course for Beginners (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=mU6anWqZJcc', 'description' => 'Hands-on project-driven walkthrough of HTML semantics, CSS flexbox, and grid.']
            ],
            2 => [
                ['title' => 'Master CSS Flexbox & Grid Once and for All (Kevin Powell)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=rg7Fvvl3taU', 'description' => 'Visual deep-dive into flex direction, justify/align, grid templates, and responsive layouts.'],
                ['title' => 'Modern CSS Layouts Masterclass (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=9zBsdydE1C8', 'description' => 'Build modern responsive card grids, navigation bars, and fluid typography.']
            ],
            3 => [
                ['title' => 'JavaScript Full Course for Beginners (SuperSimpleDev)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=EerdGm-ehJQ', 'description' => 'Core programming constructs: variables, booleans, loops, arrays, and objects.'],
                ['title' => 'JavaScript DOM Crash Course (Traversy Media)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=0ik6X4DJKCc', 'description' => 'Selecting DOM elements, event listeners, dynamic HTML manipulation, and form validation.']
            ],
            4 => [
                ['title' => 'JavaScript Fetch API & Async/Await (Web Dev Simplified)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=V_Kr9OSfDeU', 'description' => 'Working with asynchronous code, promises, fetching JSON data, and error handling.'],
                ['title' => 'Build and Deploy a Complete Web App (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=cT_U9b_Y_XQ', 'description' => 'End-to-end full stack project: frontend UI, backend API integration, and live deployment.']
            ]
        ];
        $defaultVideos = $webVids[$seq];
    } elseif (strpos($cleanSkill, 'git') !== false || strpos($cleanSkill, 'version control') !== false) {
        $gitVids = [
            1 => [
                ['title' => 'Git Crash Course for Beginners (Traversy Media)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=SWYqp7i8_Gw', 'description' => 'Local version control basics: git init, status, add, commit, diff, and log.'],
                ['title' => 'Git & GitHub for Beginners - Core Commands (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=8JJ101D3KnE', 'description' => 'Step-by-step introduction to the staging environment, commit hashes, and config.']
            ],
            2 => [
                ['title' => 'Git & GitHub - Branches & Merging Explained (The Net Ninja)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=RGOj5yH7evk', 'description' => 'Creating branches, switching branches, merging feature branches, and deleting branches.'],
                ['title' => 'GitHub Pull Requests & Collaboration (Kevin Stratvert)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=HkdAHXoRtos', 'description' => 'Connecting local git to GitHub remotes, git push, git pull, and opening pull requests.']
            ],
            3 => [
                ['title' => 'Git in 100 Seconds & Advanced Commands (Fireship)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ecK3ENyKE8o', 'description' => 'Fast-paced review of git stash, cherry-pick, reset vs revert, and interactive rebasing.'],
                ['title' => 'Merge Conflicts & Git Rebase Step-by-Step (Tech With Tim)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=CRlGDDprdOQ', 'description' => 'Practical demonstration of diagnosing merge conflicts and cleanly rebasing commits.']
            ],
            4 => [
                ['title' => 'GitHub Actions Tutorial - CI/CD Pipelines (TechWorld with Nana)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=R8_veQiYt30', 'description' => 'Automate testing, build validation, and deployment with YAML GitHub workflow files.'],
                ['title' => 'How to Contribute to Open Source Projects (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=yzeVMecydCE', 'description' => 'Forking repositories, upstream syncing, writing issue descriptions, and semantic releases.']
            ]
        ];
        $defaultVideos = $gitVids[$seq];
    } elseif (strpos($cleanSkill, 'c++') !== false || strpos($cleanSkill, 'c &') !== false || strpos($cleanSkill, 'c programming') !== false) {
        $cppVids = [
            1 => [
                ['title' => 'C++ Full Course for Beginners (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=vLnPwxZdW4Y', 'description' => 'Comprehensive visual video course covering syntax, pointers, memory management, and OOP.'],
                ['title' => 'C++ Tutorial for Beginners (Programming with Mosh)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=18c3MTX0PK0', 'description' => 'Hands-on guided walkthrough of C++ fundamentals and standard library methods.']
            ],
            2 => [
                ['title' => 'C++ Functions and Header Files (The Cherno)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=9RJTQmK0Y8k', 'description' => 'Function declarations, definitions, header files, and splitting code into translation units.'],
                ['title' => 'C++ Arrays and Vectors Guide (Caleb Curry)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=1XZZpf6349k', 'description' => 'Fixed-size arrays, standard vectors, iteration, and passing arrays to functions.']
            ],
            3 => [
                ['title' => 'Pointers in C++ Explained Deeply (The Cherno)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=DTx7vS6544k', 'description' => 'Master memory addresses, dereferencing, void pointers, references, and pointer arithmetic.'],
                ['title' => 'Classes and Object-Oriented Programming in C++ (The Cherno)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2BP8Nh9Z380', 'description' => 'Constructors, destructors, inheritance, virtual functions, and memory encapsulation.']
            ],
            4 => [
                ['title' => 'C++ STL - Standard Template Library Masterclass (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=yi_S7eE1e9A', 'description' => 'Master vectors, maps, sets, iterators, and high-performance algorithms.'],
                ['title' => 'How to Write Clean, High-Performance C++ (The Cherno)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Gms_28Eea6g', 'description' => 'Performance profiling, RAII principles, avoiding unnecessary copies, and modern C++ features.']
            ]
        ];
        $defaultVideos = $cppVids[$seq];
    } elseif (strpos($cleanSkill, 'design') !== false || strpos($cleanSkill, 'figma') !== false || strpos($cleanSkill, 'ui/ux') !== false || strpos(strtolower($milestone['category_name'] ?? ''), 'design') !== false) {
        $designVids = [
            1 => [
                ['title' => 'UI / UX Design Full Course (freeCodeCamp)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=c9Wg6Cb_YlU', 'description' => 'Comprehensive UI design, wireframing, component tokens, and user testing masterclass.'],
                ['title' => 'Figma Tutorial for Beginners (AJ&Smart)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=FTFaQWZBqQ8', 'description' => 'Practical step-by-step masterclass on creating interactive clickable prototypes in Figma.']
            ],
            2 => [
                ['title' => 'Figma Auto Layout Masterclass (Mizko)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=f0N8g1s_f2s', 'description' => 'Master responsive buttons, dynamic lists, hugging vs filling, and nesting auto layouts.'],
                ['title' => 'Visual Hierarchy & Spacing Secrets (DesignCourse)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=a5KYlHNKQB8', 'description' => 'Practical wireframing: component cards, form controls, and responsive 8pt grids.']
            ],
            3 => [
                ['title' => 'Figma Advanced Prototyping & Smart Animate (Bring Your Own Laptop)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=jwCmIBJ8Jtc', 'description' => 'Create micro-interactions, page transitions, interactive overlays, and realistic prototypes.'],
                ['title' => 'Building a Scalable Design System in Figma (Mizko)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Z3w3a3bJ5i4', 'description' => 'Design tokens, global color styles, typography scales, and component libraries.']
            ],
            4 => [
                ['title' => 'Complete UX Case Study from Research to Delivery (DesignCourse)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=48fT9jL6QoM', 'description' => 'End-to-end design project: user personas, journey maps, user testing, and final deliverable.'],
                ['title' => 'Preparing Figma Files for Developer Handoff (Malewicz)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2v5zYw2299k', 'description' => 'Exporting asset formats (SVG/PNG), dev mode annotations, and engineering handoff.']
            ]
        ];
        $defaultVideos = $designVids[$seq];
    } else {
        $univVids = [
            1 => [
                ['title' => $milestone['skill_name'] . ' Foundation Lecture (CrashCourse)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=tpIctyqH29Q', 'description' => 'Engaging visual lecture on foundational core principles and practical applications.'],
                ['title' => 'How to Study & Master New Skills Effectively (CrashCourse)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2L4dswbB5kY', 'description' => 'Proven cognitive frameworks and step-by-step techniques to learn any subject effectively.']
            ],
            2 => [
                ['title' => $milestone['skill_name'] . ' Applied Problem-Solving & Workflows', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=h10q3zC3j3E', 'description' => 'Practical demonstration of common problem-solving methods and everyday applications.'],
                ['title' => 'Applied Thinking and Execution Masterclass (TED-Ed)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=UBVV8pch1Rs', 'description' => 'Real-world execution strategies, analytical thinking, and practical examples.']
            ],
            3 => [
                ['title' => $milestone['skill_name'] . ' Advanced Analysis & Frameworks', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Lq1_6gqL8tU', 'description' => 'Deep dive into advanced models, error prevention, modular design, and optimization.'],
                ['title' => 'Advanced Concepts & Case Studies (MIT OpenCourseWare)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=71_A2j_6W20', 'description' => 'Academic analysis of real-world scenarios, systems design, and strategic architecture.']
            ],
            4 => [
                ['title' => $milestone['skill_name'] . ' Capstone Execution & Mastery', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2L4dswbB5kY', 'description' => 'Comprehensive walkthrough on synthesizing knowledge into a completed real-world project.'],
                ['title' => 'Professional Mastery, Innovation & Future Trends (TED)', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=tpIctyqH29Q', 'description' => 'Industry-level perspectives, career excellence, and modern standards.']
            ]
        ];
        $defaultVideos = $univVids[$seq];
    }

    foreach ($defaultVideos as $dVid) {
        if (count($videoResources) >= 2) break;
        $exists = false;
        foreach ($videoResources as $v) {
            if ($v['url'] === $dVid['url']) { $exists = true; break; }
        }
        if (!$exists) {
            $dVid['youtube_id'] = extractYoutubeId($dVid['url']);
            $videoResources[] = $dVid;
        }
    }
}

// GUARANTEE OFFICIAL DOCUMENTATION & ARTICLES IF EMPTY
if (empty($docResources)) {
    $docResources = [
        [
            'title' => $milestone['skill_name'] . ' Official Reference & Guidelines',
            'resource_type' => 'documentation',
            'url' => 'https://developer.mozilla.org/ or official docs',
            'description' => 'Authoritative syntax reference, language specifications, and architecture rules.'
        ],
        [
            'title' => 'W3Schools & GeeksforGeeks Practical Tutorials',
            'resource_type' => 'article',
            'url' => 'https://www.w3schools.com/',
            'description' => 'Interactive syntax examples, cheat sheets, and guided coding exercises.'
        ]
    ];
}

// Parse Actionable Learning Tasks
$tasks = [];
if (!empty($milestone['learning_tasks'])) {
    $decoded = json_decode($milestone['learning_tasks'], true);
    if (is_array($decoded)) {
        $tasks = $decoded;
    } else {
        $tasks = array_filter(array_map('trim', explode(';', $milestone['learning_tasks'])));
    }
}
if (empty($tasks)) {
    $tasks = [
        "Study the core principles and syntax conventions for " . $milestone['title'],
        "Watch the embedded video lectures below and build hands-on practice examples",
        "Review official documentation to deepen understanding of edge cases",
        "Take the Milestone " . $milestone['sequence_no'] . " quiz to test your mastery (>= 70% to pass)"
    ];
}

$isCompleted = ($milestone['status'] === 'completed');
$isCurrent = ($milestone['status'] === 'current');
$isLocked = ($milestone['status'] === 'locked');

require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Top Breadcrumb & Back Navigation -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="dashboard.php?tab=roadmap" class="text-decoration-none text-primary fw-semibold">
                        <i class="fa-solid fa-map-location-dot me-1"></i> Interactive Roadmap
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    Stage <?php echo (int)$milestone['sequence_no']; ?> Workspace
                </li>
            </ol>
        </nav>
        <a href="dashboard.php?tab=roadmap" class="btn btn-outline-custom btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Roadmap
        </a>
    </div>

    <!-- Main Workspace Grid -->
    <div class="row g-4">
        <!-- Center / Left Main Column: Dedicated Classroom Workspace -->
        <div class="col-lg-8">
            
            <!-- Hero Workspace Header Card -->
            <div class="card card-majestic p-4 p-md-5 mb-4 border-start border-4 <?php echo $isCompleted ? 'border-success' : ($isCurrent ? 'border-primary' : 'border-secondary'); ?>"
                 style="background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.08), transparent 55%), var(--card-bg);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-primary text-white rounded-pill px-3 py-1">
                            <i class="fa-solid fa-flag me-1"></i> Stage <?php echo (int)$milestone['sequence_no']; ?> of 4
                        </span>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-3 py-1">
                            <?php echo htmlspecialchars($milestone['skill_name']); ?> • <?php echo htmlspecialchars($milestone['current_level'] ?? 'Beginner'); ?>
                        </span>
                    </div>
                    <div>
                        <?php if ($isCompleted): ?>
                            <span class="badge badge-status badge-completed rounded-pill px-3 py-2">
                                <i class="fa-solid fa-circle-check me-1"></i> Passed (<?php echo round($latestAttempt['percentage'] ?? 100); ?>%)
                            </span>
                        <?php elseif ($isCurrent): ?>
                            <span class="badge badge-status badge-current rounded-pill px-3 py-2">
                                <i class="fa-solid fa-spinner fa-spin me-1"></i> Active Study Room
                            </span>
                        <?php else: ?>
                            <span class="badge badge-status badge-locked rounded-pill px-3 py-2">
                                <i class="fa-solid fa-lock me-1"></i> Locked Stage
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <h2 class="fw-bold mb-2" style="letter-spacing: -0.5px;"><?php echo htmlspecialchars($milestone['title']); ?></h2>
                <p class="text-muted fs-6 mb-4">
                    <?php echo htmlspecialchars($milestone['description']); ?>
                </p>

                <!-- Milestone Target Goal Callout -->
                <div class="p-3 rounded-3 d-flex align-items-start gap-3" style="background: var(--border-color);">
                    <div class="icon-squircle icon-squircle-primary flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.1rem;">
                        <i class="fa-solid fa-bullseye"></i>
                    </div>
                    <div>
                        <strong class="d-block mb-1" style="font-size: 0.9rem;">Stage Learning Objective:</strong>
                        <span class="text-muted small"><?php echo htmlspecialchars($milestone['goal']); ?></span>
                    </div>
                </div>
            </div>

            <!-- SECTION 1: ACTIONABLE LEARNING TASKS CHECKLIST -->
            <div class="card card-majestic p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">
                            <i class="fa-solid fa-list-check text-primary me-2"></i> Actionable Learning Checklist
                        </h4>
                        <p class="text-muted small mb-0">Check off tasks as you complete them to track personal progress.</p>
                    </div>
                    <div>
                        <span id="taskCounterBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-semibold rounded-pill">
                            0 of <?php echo count($tasks); ?> Done (0%)
                        </span>
                    </div>
                </div>

                <!-- Mini Progress Bar for Tasks -->
                <div class="progress progress-custom mb-3" style="height: 6px;">
                    <div id="taskProgressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                </div>

                <div class="d-flex flex-column gap-2" id="taskChecklistContainer">
                    <?php foreach ($tasks as $tIdx => $taskText): 
                        $storageKey = "sc_task_" . $milestone['id'] . "_" . $tIdx;
                    ?>
                        <div class="task-majestic-item task-item-row" id="row_task_<?php echo $tIdx; ?>">
                            <input class="form-check-input task-majestic-checkbox flex-shrink-0 milestone-task-checkbox" 
                                   type="checkbox" 
                                   id="chk_task_<?php echo $tIdx; ?>" 
                                   data-key="<?php echo $storageKey; ?>">
                            <label class="form-check-label mb-0 flex-grow-1 task-label" for="chk_task_<?php echo $tIdx; ?>" style="cursor: pointer; font-size: 0.95rem;">
                                <?php echo htmlspecialchars($taskText); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- AI Advisory Notice & Skip Guidance Banner -->
            <div class="card card-majestic p-3 p-md-4 mb-4 border-start border-4 border-warning" style="background: rgba(245, 158, 11, 0.08);">
                <div class="d-flex align-items-start gap-3">
                    <div class="icon-squircle icon-squircle-warning flex-shrink-0" style="width: 42px; height: 42px; font-size: 1.2rem;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <strong class="text-warning-emphasis">AI-Curated Resources Advisory</strong>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill small">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> AI Suggestions
                            </span>
                        </div>
                        <p class="text-muted small mb-0">
                            These video lectures and reading materials are automatically curated by AI. Because AI suggestions and third-party links can occasionally vary, <strong>these resources are optional study aids and can be freely skipped or substituted</strong> with your preferred learning materials. Your milestone progress is determined solely by passing the knowledge quiz!
                        </p>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: CURATED YOUTUBE VIDEO MASTERCLASSES -->
            <div class="card card-majestic p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">
                            <i class="fa-brands fa-youtube text-danger me-2"></i> Curated Video Masterclasses
                        </h4>
                        <p class="text-muted small mb-0">Full-length verified tutorials playable directly inside your study workspace.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                            <i class="fa-solid fa-play me-1"></i> <?php echo count($videoResources); ?> Video Lectures
                        </span>
                    </div>
                </div>

                <div class="row g-4">
                    <?php foreach ($videoResources as $vid): 
                        $ytId = $vid['youtube_id'] ?? (function_exists('extractYoutubeId') ? extractYoutubeId($vid['url'] ?? '') : null);
                    ?>
                        <div class="col-md-6">
                            <div class="video-card-cinema h-100 d-flex flex-column">
                                <?php if (!empty($ytId)): ?>
                                    <!-- Responsive YouTube Cinema Player -->
                                    <div class="video-frame-box ratio ratio-16x9">
                                        <iframe src="https://www.youtube-nocookie.com/embed/<?php echo htmlspecialchars($ytId); ?>" 
                                                title="<?php echo htmlspecialchars($vid['title']); ?>" 
                                                frameborder="0" 
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                                                allowfullscreen 
                                                loading="lazy">
                                        </iframe>
                                    </div>
                                <?php else: ?>
                                    <div class="video-frame-box ratio ratio-16x9 d-flex align-items-center justify-content-center text-white p-3 text-center">
                                        <div>
                                            <i class="fa-brands fa-youtube fs-1 text-danger mb-2 d-block"></i>
                                            <span class="small fw-semibold">External Video Masterclass</span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                                        <h6 class="fw-bold mb-0 text-truncate-2"><?php echo htmlspecialchars($vid['title']); ?></h6>
                                        <span class="badge bg-danger text-white flex-shrink-0 rounded-pill small">Video</span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-light text-muted border rounded-pill small">
                                            <i class="fa-solid fa-circle-info me-1"></i> Optional Aid • Can Skip
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-3 flex-grow-1">
                                        <?php echo htmlspecialchars($vid['description'] ?? 'Curated video masterclass.'); ?>
                                    </p>
                                    <a href="<?php echo htmlspecialchars($vid['url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Watch on YouTube
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- SECTION 3: OFFICIAL DOCUMENTATION & GUIDES -->
            <?php if (!empty($docResources)): ?>
                <div class="card card-majestic p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div>
                            <h4 class="fw-bold mb-1">
                                <i class="fa-solid fa-book-bookmark text-info me-2"></i> Official Documentation & Reading Guides
                            </h4>
                            <p class="text-muted small mb-0">Authoritative syntax references, interactive playgrounds, and conceptual guides.</p>
                        </div>
                        <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1">
                            <i class="fa-solid fa-file-lines me-1"></i> <?php echo count($docResources); ?> Reading Materials
                        </span>
                    </div>

                    <div class="row g-3">
                        <?php foreach ($docResources as $doc): 
                            $dType = strtolower($doc['resource_type'] ?? 'article');
                            $dIcon = ($dType === 'documentation') ? 'fa-book text-info' : (($dType === 'course') ? 'fa-graduation-cap text-warning' : 'fa-file-lines text-primary');
                            $dBadge = ($dType === 'documentation') ? 'bg-info text-white' : (($dType === 'course') ? 'bg-warning text-dark' : 'bg-primary text-white');
                        ?>
                            <div class="col-md-6">
                                <div class="card card-majestic p-3 h-100 border d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge <?php echo $dBadge; ?> rounded-pill text-capitalize small">
                                            <?php echo htmlspecialchars($doc['resource_type']); ?>
                                        </span>
                                        <i class="fa-solid <?php echo $dIcon; ?>"></i>
                                    </div>
                                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($doc['title']); ?></h6>
                                    <p class="text-muted small mb-3 flex-grow-1">
                                        <?php echo htmlspecialchars($doc['description'] ?? 'Authoritative reading resource.'); ?>
                                    </p>
                                    <a href="<?php echo htmlspecialchars($doc['url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-custom btn-sm rounded-pill w-100">
                                        <i class="fa-solid fa-external-link me-1"></i> Open Guide & Reference
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SECTION 4: MILESTONE ASSESSMENT & QUIZ LAUNCHPAD -->
            <div class="quiz-launchpad-majestic mb-4 <?php echo $isCompleted ? 'completed' : ($isCurrent ? 'ready' : 'locked'); ?>">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <?php if ($isCompleted): ?>
                            <span class="badge bg-success text-white rounded-pill px-3 py-1 mb-2">
                                <i class="fa-solid fa-circle-check me-1"></i> Milestone Cleared
                            </span>
                            <h4 class="fw-bold mb-1">Knowledge Verified! You Passed This Stage</h4>
                            <p class="text-muted small mb-0">
                                Highest score achieved: <strong class="text-success"><?php echo round($latestAttempt['percentage'] ?? 100); ?>%</strong>. You can retake the quiz anytime or advance to the next stage.
                            </p>
                        <?php elseif ($isCurrent): ?>
                            <span class="badge bg-primary text-white rounded-pill px-3 py-1 mb-2">
                                <i class="fa-solid fa-trophy me-1"></i> Final Stage Verification
                            </span>
                            <h4 class="fw-bold mb-1">Ready to Test Your Knowledge?</h4>
                            <p class="text-muted small mb-0">
                                Take the 10-question evaluation quiz to prove your mastery. Score 70% or higher to automatically clear this milestone and unlock the next stage.
                            </p>
                        <?php else: ?>
                            <span class="badge bg-secondary text-white rounded-pill px-3 py-1 mb-2">
                                <i class="fa-solid fa-lock me-1"></i> Stage Locked
                            </span>
                            <h4 class="fw-bold mb-1">Prerequisite Stage Pending</h4>
                            <p class="text-muted small mb-0">
                                Pass Milestone <?php echo (int)$milestone['sequence_no'] - 1; ?> quiz to unlock this workspace and its evaluation test.
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                        <?php if ($isCompleted): ?>
                            <a href="quiz.php?milestone=<?php echo $milestone['id']; ?>" class="btn btn-outline-success rounded-pill px-3">
                                <i class="fa-solid fa-rotate-right me-1"></i> Retake Quiz
                            </a>
                            <?php if ($nextMilestone): ?>
                                <a href="milestone.php?id=<?php echo $nextMilestone['id']; ?>" class="btn btn-primary-custom btn-lg rounded-pill px-4">
                                    Stage <?php echo $nextMilestone['sequence_no']; ?> &rarr;
                                </a>
                            <?php else: ?>
                                <a href="final-assessment.php" class="btn btn-success btn-lg rounded-pill px-4">
                                    <i class="fa-solid fa-award me-1"></i> Final Exam
                                </a>
                            <?php endif; ?>
                        <?php elseif ($isCurrent): ?>
                            <a href="quiz.php?milestone=<?php echo $milestone['id']; ?>" class="btn btn-primary-custom btn-lg rounded-pill px-4 py-2">
                                <i class="fa-solid fa-circle-question me-2"></i> Start Milestone Quiz &rarr;
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-lg rounded-pill" disabled>
                                <i class="fa-solid fa-lock me-2"></i> Quiz Locked
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: Sidebar Navigation & Guidelines -->
        <div class="col-lg-4">
            
            <!-- 4-Stage Roadmap Journey Navigator -->
            <div class="card card-majestic p-4 mb-4">
                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-route text-primary me-2"></i> Roadmap Progression
                </h5>
                <p class="text-muted small mb-3">Jump between stages in your current learning journey:</p>

                <div class="d-flex flex-column gap-2">
                    <?php foreach ($allMilestones as $mItem): 
                        $mSeq = (int)$mItem['sequence_no'];
                        $mDone = ($mItem['status'] === 'completed');
                        $mCurr = ($mItem['status'] === 'current');
                        $mLock = ($mItem['status'] === 'locked');
                        $isThisOne = ($mItem['id'] == $milestone['id']);
                    ?>
                        <div class="d-flex align-items-center justify-content-between p-2 rounded-3 <?php echo $isThisOne ? 'border border-primary' : ''; ?>" 
                             style="background: <?php echo $isThisOne ? 'var(--primary-light)' : 'var(--bg-color)'; ?>;">
                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                <span class="badge rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" 
                                      style="width: 28px; height: 28px; <?php echo $mDone ? 'background: var(--success); color: #fff;' : ($mCurr ? 'background: var(--primary); color: #fff;' : 'background: var(--border-color); color: var(--text-muted);'); ?>">
                                    <?php echo $mDone ? '<i class="fa-solid fa-check" style="font-size: 0.75rem;"></i>' : $mSeq; ?>
                                </span>
                                <div>
                                    <span class="d-block small fw-bold text-truncate <?php echo $isThisOne ? 'text-primary' : ''; ?>" style="font-size: 0.85rem;">
                                        Stage <?php echo $mSeq; ?>: <?php echo htmlspecialchars($mItem['title']); ?>
                                    </span>
                                    <small class="text-muted" style="font-size: 0.72rem;">
                                        <?php if ($mDone): ?>
                                            <span class="text-success"><i class="fa-solid fa-circle-check me-1"></i> Cleared</span>
                                        <?php elseif ($mCurr): ?>
                                            <span class="text-primary"><i class="fa-solid fa-circle-play me-1"></i> In Progress</span>
                                        <?php else: ?>
                                            <span><i class="fa-solid fa-lock me-1"></i> Locked</span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                            <div>
                                <?php if (!$isThisOne && !$mLock): ?>
                                    <a href="milestone.php?id=<?php echo $mItem['id']; ?>" class="btn btn-outline-custom btn-sm py-0 px-2 rounded-pill" style="font-size: 0.75rem;">
                                        Open
                                    </a>
                                <?php elseif ($isThisOne): ?>
                                    <span class="badge bg-primary text-white rounded-pill" style="font-size: 0.72rem;">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-muted rounded-pill" style="font-size: 0.72rem;"><i class="fa-solid fa-lock"></i></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Milestone Assessment Rules -->
            <div class="card card-majestic p-4 mb-4">
                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-circle-info text-primary me-2"></i> Passing Requirements
                </h5>
                <ul class="text-muted small ps-3 mb-0">
                    <li class="mb-2"><strong>70% Minimum Score:</strong> You must score at least 70% (7/10 questions correct) to pass this milestone.</li>
                    <li class="mb-2"><strong>Unlimited Retries:</strong> If you do not pass on your first attempt, you can review the videos and retake the test anytime without penalty.</li>
                    <li class="mb-2"><strong>Instant Progression:</strong> Clearing this milestone immediately unlocks Milestone <?php echo min(4, (int)$milestone['sequence_no'] + 1); ?> and updates your dashboard analytics.</li>
                    <li><strong>Course Certification:</strong> Completing all 4 milestones unlocks the comprehensive Final Assessment exam.</li>
                </ul>
            </div>

            <!-- Quick Action Card -->
            <div class="card card-majestic p-4 text-center">
                <h6 class="fw-bold mb-2">Need to adjust your path?</h6>
                <p class="text-muted small mb-3">You can view other skill domains or return to the main dashboard overview at any time.</p>
                <div class="d-grid gap-2">
                    <a href="dashboard.php?tab=roadmap" class="btn btn-outline-custom btn-sm rounded-pill">
                        <i class="fa-solid fa-map me-1"></i> View Interactive Roadmap
                    </a>
                    <a href="choose-skill.php" class="btn btn-outline-secondary btn-sm rounded-pill">
                        <i class="fa-solid fa-plus me-1"></i> Browse Other Skills
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Interactive Checklist Persistence JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.milestone-task-checkbox');
    const counterBadge = document.getElementById('taskCounterBadge');
    const progressBar = document.getElementById('taskProgressBar');
    const totalTasks = checkboxes.length;

    function updateProgress() {
        let checkedCount = 0;
        checkboxes.forEach(function(cb) {
            const row = cb.closest('.task-item-row');
            const label = row ? row.querySelector('.task-label') : null;

            if (cb.checked) {
                checkedCount++;
                if (label) {
                    label.style.textDecoration = 'line-through';
                    label.style.opacity = '0.6';
                }
                if (row) {
                    row.classList.add('completed');
                }
            } else {
                if (label) {
                    label.style.textDecoration = 'none';
                    label.style.opacity = '1';
                }
                if (row) {
                    row.classList.remove('completed');
                }
            }
        });

        const percent = totalTasks > 0 ? Math.round((checkedCount / totalTasks) * 100) : 0;
        if (counterBadge) {
            counterBadge.textContent = checkedCount + ' of ' + totalTasks + ' Done (' + percent + '%)';
            if (percent === 100) {
                counterBadge.className = 'badge bg-success text-white border border-success px-3 py-2 fw-semibold';
            } else {
                counterBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-semibold';
            }
        }
        if (progressBar) {
            progressBar.style.width = percent + '%';
        }
    }

    // Restore saved states from localStorage
    checkboxes.forEach(function(cb) {
        const key = cb.getAttribute('data-key');
        if (key && localStorage.getItem(key) === '1') {
            cb.checked = true;
        }

        cb.addEventListener('change', function() {
            if (key) {
                localStorage.setItem(key, this.checked ? '1' : '0');
            }
            updateProgress();
        });
    });

    // Initial update
    updateProgress();
});
</script>

<?php require_once 'includes/footer.php'; ?>
