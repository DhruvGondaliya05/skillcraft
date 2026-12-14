<?php
/**
 * Gemini AI Integration Module - gemini.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Provides:
 * 1. generateAiRoadmap() - Communicates with Google Gemini 3.1 Flash Lite via REST API (cURL)
 * 2. getFallbackRoadmap() - 2-tier local fallback with 4-5 domain-curated learning resources
 * 3. saveRoadmapToDatabase() - Inserts roadmaps, templates, milestones, and resources
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Extracts YouTube 11-character video ID from standard YouTube URLs.
 * 
 * @param string $url
 * @return string|null Video ID or null if not a YouTube URL
 */
if (!function_exists('extractYoutubeId')) {
    function extractYoutubeId($url) {
        if (empty($url)) return null;
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/i', $url, $matches)) {
            return $matches[1];
        }
        return null;
    }
}

/**
 * Generates an individualized 4-milestone roadmap for a skill and proficiency level.
 * 
 * @param string $skillName Name of the skill (e.g. "Python Programming")
 * @param string $categoryName Category name (e.g. "Technical & Programming")
 * @param string $userLevel Starting level ('Beginner', 'Intermediate', 'Advanced')
 * @param int $skillId Database ID of the skill
 * @param PDO|null $pdo Active database connection
 * @return array Structured roadmap data with source ('ai_generated' or 'template_fallback')
 */
function generateAiRoadmap($skillName, $categoryName, $userLevel, $skillId = null, $pdo = null) {
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    $apiKey = defined('GEMINI_API_KEY') ? trim(GEMINI_API_KEY) : '';
    $model = defined('GEMINI_MODEL') ? trim(GEMINI_MODEL) : 'gemini-3.1-flash-lite';

    // Step 1: Check if API key is configured and not the default placeholder
    if (empty($apiKey) || $apiKey === 'YOUR_GEMINI_API_KEY_HERE') {
        return getFallbackRoadmap($skillName, $categoryName, $userLevel, $skillId, $pdo);
    }

    // Step 2: Build the structured prompt for Gemini requesting 4-5 real resources with >= 2 YouTube videos
    $prompt = "You are an expert curriculum designer and technical mentor for an academic learning platform.
Create a structured 4-milestone learning roadmap for a student learning '{$skillName}' (Category: '{$categoryName}') starting at '{$userLevel}' level.

Strict Output Requirements:
1. Return ONLY a valid JSON object. Do not include markdown code fences (no ```json or ```).
2. Exactly 4 milestones representing a sequential progression from foundational to advanced.
3. CRITICAL MILESTONE RESOURCE ISOLATION & ZERO DUPLICATION:
   - For EVERY milestone, provide 4 to 5 high-quality, SPECIFIC curated learning resources strictly relevant to '{$skillName}' AND that specific milestone's topical stage.
   - Milestone 1 resources MUST focus on foundational setup, syntax/interface overview, and basic terminology.
   - Milestone 2 resources MUST focus on practical application, core methods, functions, and hands-on workflow exercises.
   - Milestone 3 resources MUST focus on intermediate architecture, best practices, modularity, and advanced techniques.
   - Milestone 4 resources MUST focus on end-to-end capstone projects, real-world portfolio building, and certification exam prep.
   - ZERO DUPLICATION RULE: Every single milestone MUST have COMPLETELY DISTINCT AND STANDALONE resources. NEVER repeat the same video, article, or documentation URL in more than one milestone!
4. MANDATORY VIDEO REQUIREMENT: In each milestone, AT LEAST 2 of the resources MUST be high-quality YouTube video tutorials/courses strictly covering that milestone's specific stage in '{$skillName}' with valid YouTube watch URLs (e.g. https://www.youtube.com/watch?v=... from channels authoritative in {$skillName}) with resource_type: \"video\".
5. The remaining 2 to 3 resources must be authoritative official documentation and interactive tutorials (e.g. official docs, MDN, W3Schools, GeeksforGeeks) matching that milestone's specific stage with resource_type: \"documentation\" or \"article\".
6. DO NOT output generic Google/YouTube search query links or videos from unrelated topics. Output real direct URLs.
7. Keep descriptions concise (1 sentence) for fast generation.
8. Use the following JSON schema:
{
  \"title\": \"{$skillName} Mastery Roadmap\",
  \"overview\": \"2 to 3 sentences summarizing what the learner will achieve.\",
  \"difficulty\": \"{$userLevel}\",
  \"estimated_weeks\": 4,
  \"milestones\": [
    {
      \"sequence_no\": 1,
      \"title\": \"Milestone 1 Title\",
      \"goal\": \"Clear 1-sentence learning objective.\",
      \"description\": \"2 sentences explaining key concepts covered.\",
      \"learning_tasks\": [
        \"Actionable Task 1\",
        \"Actionable Task 2\",
        \"Actionable Task 3\"
      ],
      \"resources\": [
        {
          \"title\": \"Comprehensive Video Course / Lecture (Channel Name)\",
          \"resource_type\": \"video\",
          \"url\": \"https://www.youtube.com/watch?v=example1\",
          \"description\": \"In-depth video lecture covering milestone foundations.\"
        },
        {
          \"title\": \"Practical Video Walkthrough & Exercises\",
          \"resource_type\": \"video\",
          \"url\": \"https://www.youtube.com/watch?v=example2\",
          \"description\": \"Hands-on visual coding/demonstration project.\"
        },
        {
          \"title\": \"Official Documentation & Reference\",
          \"resource_type\": \"documentation\",
          \"url\": \"https://example.com/docs\",
          \"description\": \"Authoritative syntax and concepts reference.\"
        },
        {
          \"title\": \"Interactive Tutorial & Code Playground\",
          \"resource_type\": \"article\",
          \"url\": \"https://example.com/tutorial\",
          \"description\": \"Interactive exercises and reference cheat sheet.\"
        }
      ]
    }
  ]
}";

    // Step 3: Prepare the Google Gemini API REST payload
    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/" . urlencode($model) . ":generateContent?key=" . urlencode($apiKey);

    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.2,
            "response_mime_type" => "application/json"
        ]
    ];

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    // Crucial for local Windows XAMPP environments
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    // Step 4: Validate HTTP response and fallback if any error occurs
    if ($curlErr || $httpCode !== 200 || empty($response)) {
        return getFallbackRoadmap($skillName, $categoryName, $userLevel, $skillId, $pdo);
    }

    $json = json_decode($response, true);
    if (!isset($json['candidates'][0]['content']['parts'][0]['text'])) {
        return getFallbackRoadmap($skillName, $categoryName, $userLevel, $skillId, $pdo);
    }

    $rawText = trim($json['candidates'][0]['content']['parts'][0]['text']);

    // Strip any markdown fences if present
    if (strpos($rawText, '```') === 0) {
        $rawText = preg_replace('/^```(?:json)?\s*/i', '', $rawText);
        $rawText = preg_replace('/\s*```$/', '', $rawText);
        $rawText = trim($rawText);
    }

    $roadmapData = json_decode($rawText, true);

    // Validate that we received a valid 4-milestone array
    if (
        !is_array($roadmapData) ||
        empty($roadmapData['milestones']) ||
        count($roadmapData['milestones']) < 4
    ) {
        return getFallbackRoadmap($skillName, $categoryName, $userLevel, $skillId, $pdo);
    }

    // Success! Ensure required top-level fields exist
    $roadmapData['title'] = $roadmapData['title'] ?? ($skillName . ' Mastery Roadmap');
    $roadmapData['overview'] = $roadmapData['overview'] ?? ("Step-by-step personalized learning roadmap for {$skillName} at {$userLevel} level.");
    $roadmapData['difficulty'] = $userLevel;
    $roadmapData['source'] = 'ai_generated';

    return $roadmapData;
}

/**
 * Robust 2-tier local fallback roadmap generator with 4-5 curated, authoritative resources.
 * 
 * @param string $skillName
 * @param string $categoryName
 * @param string $userLevel
 * @param int $skillId
 * @param PDO $pdo
 * @return array Standardized 4-milestone roadmap array
 */
function getFallbackRoadmap($skillName, $categoryName, $userLevel, $skillId, $pdo) {
    $milestones = [];

    // Helper to produce 4 to 5 authoritative domain-specific learning resources customized per milestone stage (1 to 4)
    $buildCuratedResources = function($name, $cat, $stage) {
        $clean = strtolower($name);
        $stage = max(1, min(4, (int)$stage));
        
        // 1. Python Programming
        if (strpos($clean, 'python') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'freeCodeCamp Python Full Course for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=rfscVS0vtbw', 'description' => 'Comprehensive 4-hour video walkthrough with hands-on coding and environment setup.'],
                    ['title' => 'Programming with Mosh: Python Tutorial for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=_uQrJ0TkZlc', 'description' => 'Clear visual guide covering Python basics, variables, conditionals, and loops.'],
                    ['title' => 'Official Python 3 Tutorial: Getting Started', 'resource_type' => 'documentation', 'url' => 'https://docs.python.org/3/tutorial/', 'description' => 'Official Python language tutorial and core syntax reference.'],
                    ['title' => 'W3Schools Python Interactive Syntax Playground', 'resource_type' => 'article', 'url' => 'https://www.w3schools.com/python/', 'description' => 'Interactive examples, in-browser editor, and syntax exercises.']
                ],
                2 => [
                    ['title' => 'Corey Schafer: Python Lists, Tuples, and Sets', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=W8KRzm-HUcc', 'description' => 'In-depth tutorial on mutable and immutable collections, slicing, and operations.'],
                    ['title' => 'Tech With Tim: Python Functions Explained', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=NSbOtYzIQI0', 'description' => 'Master parameters, return values, default arguments, and lambda functions.'],
                    ['title' => 'Python Official Docs: Data Structures', 'resource_type' => 'documentation', 'url' => 'https://docs.python.org/3/tutorial/datastructures.html', 'description' => 'Authoritative guide to list comprehensions, tuples, dictionaries, and sets.'],
                    ['title' => 'GeeksforGeeks Python Functions & Scope Guide', 'resource_type' => 'article', 'url' => 'https://www.geeksforgeeks.org/python-functions/', 'description' => 'Comprehensive code snippets, variable scoping, and recursion examples.']
                ],
                3 => [
                    ['title' => 'Corey Schafer: Python OOP Tutorial - Classes and Instances', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ZDa-Z5JzLYM', 'description' => 'Master object-oriented programming: class attributes, methods, inheritance, and polymorphism.'],
                    ['title' => 'Programming with Mosh: Object Oriented Programming in Python', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=qiSCMNBIP2g', 'description' => 'Hands-on class design, encapsulation, abstract base classes, and clean architecture.'],
                    ['title' => 'Python Official Docs: Classes & Inheritance', 'resource_type' => 'documentation', 'url' => 'https://docs.python.org/3/tutorial/classes.html', 'description' => 'Official documentation on namespaces, scopes, classes, and multiple inheritance.'],
                    ['title' => 'Real Python: Object-Oriented Programming (OOP) in Python 3', 'resource_type' => 'article', 'url' => 'https://realpython.com/python3-object-oriented-programming/', 'description' => 'In-depth guide with practical OOP patterns and industry code design.']
                ],
                4 => [
                    ['title' => 'Corey Schafer: Python File I/O and Exception Handling', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=v9R27B4254g', 'description' => 'Deep dive into reading/writing files, context managers (with open), and try-except blocks.'],
                    ['title' => 'freeCodeCamp: Python Modules, Packages, and Real-World Projects', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=CqvZ3DC-0Gg', 'description' => 'Modular project architecture, virtual environments, pip packages, and building full applications.'],
                    ['title' => 'Python Official Docs: Errors and Exceptions', 'resource_type' => 'documentation', 'url' => 'https://docs.python.org/3/tutorial/errors.html', 'description' => 'Handling exceptions, raising exceptions, and defining custom cleanup actions.'],
                    ['title' => 'Real Python: Intermediate Python Project Ideas & Capstones', 'resource_type' => 'article', 'url' => 'https://realpython.com/intermediate-python-project-ideas/', 'description' => 'Step-by-step end-to-end project architectures for portfolio capstones.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 2. 3D Modeling & Digital Assets / Blender
        if (strpos($clean, '3d') !== false || strpos($clean, 'modeling') !== false || strpos($clean, 'blender') !== false || strpos($clean, 'animation') !== false || strpos($clean, 'digital assets') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'Blender Guru: Blender Beginner Tutorial - Interface & Viewport', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=nIoXOplUvAw', 'description' => 'The world-renowned intro to 3D space, coordinate navigation, and basic object transforms.'],
                    ['title' => 'Grant Abbitt: Complete Beginners Guide to 3D Modeling', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=wNQYhbvTJi8', 'description' => 'Hands-on beginner walkthrough of Blender workspace, object modes, and navigation.'],
                    ['title' => 'Official Blender Manual: 3D Viewport Navigation', 'resource_type' => 'documentation', 'url' => 'https://docs.blender.org/manual/en/latest/editors/3dview/navigate/intro.html', 'description' => 'Authoritative reference for orbiting, panning, flying, and perspective controls.'],
                    ['title' => 'Blender Essential Keyboard Shortcuts & Keymap', 'resource_type' => 'article', 'url' => 'https://docs.blender.org/manual/en/latest/interface/keymap/introduction.html', 'description' => 'Core hotkeys and workflow speed shortcuts for 3D modeling artists.']
                ],
                2 => [
                    ['title' => 'Blender Guru: Beginner Blender 4.0 Tutorial - Basic Modelling', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=-tbSCMbJA6o', 'description' => 'World-famous step-by-step 3D modeling masterclass: vertices, edges, faces, and loop cuts.'],
                    ['title' => 'Grant Abbitt: MODELLING For Absolute Beginners - Blender Tutorial', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ICBP-7x7Chc', 'description' => 'Essential mesh modeling tools: extrude, inset, bevel, and subdivision surface modifiers.'],
                    ['title' => 'Official Blender Manual: Mesh Editing Tools', 'resource_type' => 'documentation', 'url' => 'https://docs.blender.org/manual/en/latest/modeling/meshes/editing/index.html', 'description' => 'Complete guide to extrude, inset, bevel, edge loops, and proportional editing.'],
                    ['title' => 'Topology Guides: The Basics of Edge Flow & Subdivision Modeling', 'resource_type' => 'article', 'url' => 'https://topologyguides.com/', 'description' => 'Master clean quad-based topology, avoiding n-gons, and controlling edge flow.']
                ],
                3 => [
                    ['title' => 'Blender Guru: Beginner Blender 4.0 Tutorial - Shading & Materials', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=TLrA6eJOfqk', 'description' => 'Master physically based rendering: metallic, roughness, Principled BSDF, and texture coordinates.'],
                    ['title' => 'Blender Guru: Beginner Blender 4.0 Tutorial - Sculpting & Modifiers', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=--GVNZnSROc', 'description' => 'Visual tutorial on organic sculpting tools, dynamic topology, and modifier stacks.'],
                    ['title' => 'Official Blender Manual: Shader Nodes Reference', 'resource_type' => 'documentation', 'url' => 'https://docs.blender.org/manual/en/latest/render/shader_nodes/index.html', 'description' => 'Authoritative reference for all material and texture input/output shader nodes.'],
                    ['title' => 'Blender UV Mapping & Texture Placement Guide', 'resource_type' => 'article', 'url' => 'https://docs.blender.org/manual/en/latest/modeling/meshes/uv/unwrapping/introduction.html', 'description' => 'Step-by-step guide to marking seams, unwrapping UV meshes, and packing texture islands.']
                ],
                4 => [
                    ['title' => 'Blender Guru: Mastering 3-Point Lighting in Blender', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=m-N149FMlWk', 'description' => 'Key light, fill light, rim light, and cinematic studio illumination techniques.'],
                    ['title' => 'Blender Guru: Beginner Blender 4.0 Tutorial - Compositing & Rendering', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=nxrEV-OUTEg', 'description' => 'Depth of field, render sampling, color management, and final portfolio composition.'],
                    ['title' => 'Official Blender Manual: Cycles & Eevee Render Engines', 'resource_type' => 'documentation', 'url' => 'https://docs.blender.org/manual/en/latest/render/cycles/index.html', 'description' => 'Optimizing ray tracing samples, denoisers, light paths, and color management.'],
                    ['title' => 'ArtStation Magazine: How to Build an Outstanding 3D Portfolio', 'resource_type' => 'article', 'url' => 'https://magazine.artstation.com/', 'description' => 'Presentation tips, clay render turnarounds, and exporting digital assets for industry.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 3. Web Development / HTML / CSS / JavaScript
        if (strpos($clean, 'web') !== false || strpos($clean, 'html') !== false || strpos($clean, 'javascript') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'Traversy Media: HTML & CSS Crash Course', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=UB1O30fR-EE', 'description' => 'Semantic HTML5 structure, tags, forms, and introductory CSS styling.'],
                    ['title' => 'freeCodeCamp: Responsive Web Design Essentials', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=mU6anWqZJcc', 'description' => 'Hands-on walkthrough of document flow, CSS selectors, box model, and colors.'],
                    ['title' => 'MDN Web Docs: Learn HTML5 Semantic Elements', 'resource_type' => 'documentation', 'url' => 'https://developer.mozilla.org/en-US/docs/Learn/HTML', 'description' => 'The gold-standard reference for semantic tags, accessibility, and metadata.'],
                    ['title' => 'W3Schools HTML5 Syntax & Playground', 'resource_type' => 'article', 'url' => 'https://www.w3schools.com/html/', 'description' => 'Interactive examples, live editor, and HTML5 reference tables.']
                ],
                2 => [
                    ['title' => 'Kevin Powell: Master CSS Flexbox & Grid Once and for All', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=rg7Fvvl3taU', 'description' => 'Visual deep-dive into flex direction, justify/align, grid templates, and responsive layouts.'],
                    ['title' => 'freeCodeCamp: Modern CSS Layouts Masterclass', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=9zBsdydE1C8', 'description' => 'Build modern responsive card grids, navigation bars, and fluid typography.'],
                    ['title' => 'MDN Web Docs: CSS Layouts & Responsive Design', 'resource_type' => 'documentation', 'url' => 'https://developer.mozilla.org/en-US/docs/Learn/CSS/CSS_layout', 'description' => 'Complete guide to flexbox, multi-column layouts, media queries, and CSS grid.'],
                    ['title' => 'CSS-Tricks: Complete Visual Guide to Flexbox & Grid', 'resource_type' => 'article', 'url' => 'https://css-tricks.com/snippets/css/a-guide-to-flexbox/', 'description' => 'Illustrated visual cheat sheets for all flex container and item properties.']
                ],
                3 => [
                    ['title' => 'SuperSimpleDev: JavaScript Full Course for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=EerdGm-ehJQ', 'description' => 'Core programming constructs: variables, booleans, loops, arrays, and objects.'],
                    ['title' => 'Traversy Media: JavaScript DOM Crash Course', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=0ik6X4DJKCc', 'description' => 'Selecting DOM elements, event listeners, dynamic HTML manipulation, and form validation.'],
                    ['title' => 'The Modern JavaScript Tutorial (javascript.info)', 'resource_type' => 'documentation', 'url' => 'https://javascript.info/', 'description' => 'Clear, in-depth explanation of JavaScript from fundamentals to advanced DOM scripting.'],
                    ['title' => 'MDN Web Docs: JavaScript Building Blocks', 'resource_type' => 'article', 'url' => 'https://developer.mozilla.org/en-US/docs/Learn/JavaScript/Building_blocks', 'description' => 'Conditionals, looping code, functions, and event-driven architecture.']
                ],
                4 => [
                    ['title' => 'Web Dev Simplified: JavaScript Fetch API & Async/Await', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=V_Kr9OSfDeU', 'description' => 'Working with asynchronous code, promises, fetching JSON data, and error handling.'],
                    ['title' => 'freeCodeCamp: Build and Deploy a Complete Web App', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=cT_U9b_Y_XQ', 'description' => 'End-to-end full stack project: frontend UI, backend API integration, and live deployment.'],
                    ['title' => 'MDN Web Docs: Fetch API & Working with Remote Data', 'resource_type' => 'documentation', 'url' => 'https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API', 'description' => 'Complete API reference for HTTP headers, POST requests, and async responses.'],
                    ['title' => 'MDN Web Docs: Web Application Deployment Guide', 'resource_type' => 'article', 'url' => 'https://developer.mozilla.org/en-US/docs/Learn/Common_questions/Tools_and_setup/Deploying_a_web_app', 'description' => 'Best practices for production builds, performance optimization, and hosting.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 4. Git & GitHub
        if (strpos($clean, 'git') !== false || strpos($clean, 'version control') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'Traversy Media: Git Crash Course for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=SWYqp7i8_Gw', 'description' => 'Local version control basics: git init, status, add, commit, diff, and log.'],
                    ['title' => 'freeCodeCamp: Git & GitHub for Beginners - Core Commands', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=8JJ101D3KnE', 'description' => 'Step-by-step introduction to the staging environment, commit hashes, and config.'],
                    ['title' => 'Official Pro Git Book: Getting Started & Basics', 'resource_type' => 'documentation', 'url' => 'https://git-scm.com/book/en/v2/Getting-Started-About-Version-Control', 'description' => 'Authoritative reference on Git architecture, snapshots, and file status lifecycles.'],
                    ['title' => 'Atlassian Git: Setting Up a Repository & Committing', 'resource_type' => 'article', 'url' => 'https://www.atlassian.com/git/tutorials/setting-up-a-repository', 'description' => 'Clear diagrams explaining working directory, staging area, and repository commits.']
                ],
                2 => [
                    ['title' => 'The Net Ninja: Git & GitHub - Branches & Merging Explained', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=RGOj5yH7evk', 'description' => 'Creating branches, switching branches, merging feature branches, and deleting branches.'],
                    ['title' => 'Kevin Stratvert: GitHub Pull Requests & Collaboration', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=HkdAHXoRtos', 'description' => 'Connecting local git to GitHub remotes, git push, git pull, and opening pull requests.'],
                    ['title' => 'Official Pro Git Book: Git Branching and Merging', 'resource_type' => 'documentation', 'url' => 'https://git-scm.com/book/en/v2/Git-Branching-Basic-Branching-and-Merging', 'description' => 'How branches work internally as lightweight movable pointers to commits.'],
                    ['title' => 'GitHub Official Docs: Managing Branches and Pull Requests', 'resource_type' => 'article', 'url' => 'https://docs.github.com/en/get-started/using-git/about-git', 'description' => 'Team collaboration workflows, code reviews, and branch protection rules.']
                ],
                3 => [
                    ['title' => 'Fireship: Git in 100 Seconds & Advanced Commands', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=ecK3ENyKE8o', 'description' => 'Fast-paced review of git stash, cherry-pick, reset vs revert, and interactive rebasing.'],
                    ['title' => 'Tech With Tim: Merge Conflicts & Git Rebase Step-by-Step', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=CRlGDDprdOQ', 'description' => 'Practical demonstration of diagnosing merge conflicts and cleanly rebasing commits.'],
                    ['title' => 'Official Pro Git Book: Mastering Git Rebasing', 'resource_type' => 'documentation', 'url' => 'https://git-scm.com/book/en/v2/Git-Branching-Rebasing', 'description' => 'Deep dive into rebase golden rule, squashing commits, and maintaining linear history.'],
                    ['title' => 'Atlassian Git: Merging vs Rebasing In-Depth', 'resource_type' => 'article', 'url' => 'https://www.atlassian.com/git/tutorials/merging-vs-rebasing', 'description' => 'When to merge and when to rebase: tradeoffs, pros, and cons in team environments.']
                ],
                4 => [
                    ['title' => 'TechWorld with Nana: GitHub Actions Tutorial - CI/CD Pipelines', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=R8_veQiYt30', 'description' => 'Automate testing, build validation, and deployment with YAML GitHub workflow files.'],
                    ['title' => 'freeCodeCamp: How to Contribute to Open Source Projects', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=yzeVMecydCE', 'description' => 'Forking repositories, upstream syncing, writing issue descriptions, and semantic releases.'],
                    ['title' => 'Official GitHub Actions Documentation & Reference', 'resource_type' => 'documentation', 'url' => 'https://docs.github.com/en/actions', 'description' => 'Complete syntax reference for jobs, steps, runners, triggers, and secrets.'],
                    ['title' => 'Open Source Guide: How to Contribute & Release Projects', 'resource_type' => 'article', 'url' => 'https://opensource.guide/how-to-contribute/', 'description' => 'Industry standards for README documentation, LICENSE, CHANGELOG, and version tagging.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 5. C++ / Systems Programming
        if (strpos($clean, 'c++') !== false || strpos($clean, 'c &') !== false || strpos($clean, 'c programming') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'freeCodeCamp: C++ Full Programming Course for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=vLnPwxZdW4Y', 'description' => 'Comprehensive visual video course covering syntax, data types, and compiler setup.'],
                    ['title' => 'Programming with Mosh: C++ Tutorial for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=18c3MTX0PK0', 'description' => 'Clear practical walkthrough of basic input/output, conditionals, and standard library basics.'],
                    ['title' => 'cppreference: C++ Basic Language Concepts', 'resource_type' => 'documentation', 'url' => 'https://en.cppreference.com/w/cpp/language/basic_concepts', 'description' => 'Authoritative standard library documentation and core fundamental concepts.'],
                    ['title' => 'Learn-C.org: Interactive In-Browser C++ Syntax', 'resource_type' => 'article', 'url' => 'https://www.learn-c.org/', 'description' => 'Hands-on in-browser coding exercises for variables, conditions, and basic logic.']
                ],
                2 => [
                    ['title' => 'The Cherno: C++ Functions and Header Files', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=9RJTQmK0Y8k', 'description' => 'Function declarations, definitions, header files, and splitting code into translation units.'],
                    ['title' => 'Caleb Curry: C++ Arrays and Vectors Guide', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=1XZZpf6349k', 'description' => 'Fixed-size arrays, standard vectors, iteration, and passing arrays to functions.'],
                    ['title' => 'cppreference: Function Declarations & Overloading', 'resource_type' => 'documentation', 'url' => 'https://en.cppreference.com/w/cpp/language/functions', 'description' => 'Official specification for parameter lists, default arguments, and return types.'],
                    ['title' => 'GeeksforGeeks: Array Operations & Vector Manipulation in C++', 'resource_type' => 'article', 'url' => 'https://www.geeksforgeeks.org/c-plus-plus/', 'description' => 'Step-by-step algorithms, memory layouts, and bounds checking.']
                ],
                3 => [
                    ['title' => 'The Cherno: Pointers in C++ Explained Deeply', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=DTx7vS6544k', 'description' => 'Master memory addresses, dereferencing, void pointers, references, and pointer arithmetic.'],
                    ['title' => 'The Cherno: Classes and Object-Oriented Programming in C++', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2BP8Nh9Z380', 'description' => 'Constructors, destructors, inheritance, virtual functions, and memory encapsulation.'],
                    ['title' => 'cppreference: Classes & Access Specifiers in C++', 'resource_type' => 'documentation', 'url' => 'https://en.cppreference.com/w/cpp/language/classes', 'description' => 'Standard specification for class layouts, polymorphism, and virtual tables.'],
                    ['title' => 'GeeksforGeeks: Dynamic Memory Allocation (new & delete)', 'resource_type' => 'article', 'url' => 'https://www.geeksforgeeks.org/pointers-in-c-and-c-users/', 'description' => 'Heap vs stack memory, memory leaks, and modern smart pointers.']
                ],
                4 => [
                    ['title' => 'freeCodeCamp: C++ STL - Standard Template Library Masterclass', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=yi_S7eE1e9A', 'description' => 'Master vectors, maps, sets, iterators, and high-performance algorithms.'],
                    ['title' => 'The Cherno: How to Write Clean, High-Performance C++', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Gms_28Eea6g', 'description' => 'Performance profiling, RAII principles, avoiding unnecessary copies, and modern C++ features.'],
                    ['title' => 'cppreference: Containers & Algorithms Library', 'resource_type' => 'documentation', 'url' => 'https://en.cppreference.com/w/cpp/container', 'description' => 'Time complexity specs and complete API reference for STL data structures.'],
                    ['title' => 'LearnCpp: Building End-to-End C++ Capstone Projects', 'resource_type' => 'article', 'url' => 'https://www.learncpp.com/', 'description' => 'Project structure, compilation flags, error handling, and portfolio architecture.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 6. Design / UI/UX / Figma
        if (strpos($clean, 'design') !== false || strpos($clean, 'figma') !== false || strpos($clean, 'ui/ux') !== false || strpos(strtolower($cat), 'design') !== false) {
            $stageResources = [
                1 => [
                    ['title' => 'freeCodeCamp: UI / UX Design Full Course for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=c9Wg6Cb_YlU', 'description' => 'Core visual design principles: visual hierarchy, color theory, typography, and layout balance.'],
                    ['title' => 'AJ&Smart: Figma Tutorial for Beginners', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=FTFaQWZBqQ8', 'description' => 'Getting started with Figma: frames, shapes, alignment tools, and layers.'],
                    ['title' => 'Figma Official Help Center: Getting Started', 'resource_type' => 'documentation', 'url' => 'https://help.figma.com/hc/en-us/categories/360002051613-Get-started', 'description' => 'Official video guides and product walkthroughs direct from Figma.'],
                    ['title' => 'Laws of UX: Behavioral Psychology for Interface Design', 'resource_type' => 'article', 'url' => 'https://lawsofux.com/', 'description' => 'Essential cognitive heuristics (Fitts Law, Hick Law, Millers Law) for UI designers.']
                ],
                2 => [
                    ['title' => 'Mizko: Figma Auto Layout Masterclass', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=f0N8g1s_f2s', 'description' => 'Master responsive buttons, dynamic lists, hugging vs filling, and nesting auto layouts.'],
                    ['title' => 'DesignCourse: Visual Hierarchy & Spacing Secrets', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=a5KYlHNKQB8', 'description' => 'Practical wireframing: component cards, form controls, and responsive 8pt grids.'],
                    ['title' => 'Figma Official Docs: Creating Components & Variants', 'resource_type' => 'documentation', 'url' => 'https://help.figma.com/hc/en-us/articles/360040451373-Create-dynamic-designs-with-auto-layout', 'description' => 'How to build reusable UI elements with component properties and variant sets.'],
                    ['title' => 'UX Collective: The Practical Guide to Effective Wireframing', 'resource_type' => 'article', 'url' => 'https://uxdesign.cc/', 'description' => 'Low-fidelity vs high-fidelity wireframing workflows and iterative design patterns.']
                ],
                3 => [
                    ['title' => 'Bring Your Own Laptop: Figma Advanced Prototyping & Smart Animate', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=jwCmIBJ8Jtc', 'description' => 'Create micro-interactions, page transitions, interactive overlays, and realistic prototypes.'],
                    ['title' => 'Mizko: Building a Scalable Design System in Figma', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Z3w3a3bJ5i4', 'description' => 'Design tokens, global color styles, typography scales, and component libraries.'],
                    ['title' => 'Figma Official Docs: Prototyping Interactions & Variables', 'resource_type' => 'documentation', 'url' => 'https://help.figma.com/hc/en-us/articles/360040314193-Guide-to-prototyping-in-Figma', 'description' => 'Step-by-step guide to conditional logic, variables, and clickable prototypes.'],
                    ['title' => 'UX Collective: The Complete Architecture of Design Systems', 'resource_type' => 'article', 'url' => 'https://uxdesign.cc/', 'description' => 'Maintaining consistency, accessibility standards, and component documentation.']
                ],
                4 => [
                    ['title' => 'DesignCourse: Complete UX Case Study from Research to Delivery', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=48fT9jL6QoM', 'description' => 'End-to-end design project: user personas, journey maps, user testing, and final deliverable.'],
                    ['title' => 'Malewicz: Preparing Figma Files for Developer Handoff', 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2v5zYw2299k', 'description' => 'Exporting asset formats (SVG/PNG), dev mode annotations, and engineering handoff.'],
                    ['title' => 'Figma Official Docs: Dev Mode and Spec Inspection', 'resource_type' => 'documentation', 'url' => 'https://help.figma.com/hc/en-us/articles/360039832014-Developer-mode-in-Figma', 'description' => 'Inspecting CSS code, spacing metrics, and assets for frontend development.'],
                    ['title' => 'Interaction Design Foundation: Crafting an Outstanding UX Portfolio', 'resource_type' => 'article', 'url' => 'https://www.interaction-design.org/', 'description' => 'Storytelling in design portfolios, presenting problem statements, and demonstrating impact.']
                ]
            ];
            return $stageResources[$stage];
        }

        // 7. Universal Educational Domain Synthesizer for other skills
        $encodedName = urlencode($name);
        $stageResources = [
            1 => [
                ['title' => "CrashCourse: Introduction & Core Foundations of {$name}", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=tpIctyqH29Q', 'description' => "Engaging high-production visual lecture introducing core definitions, context, and fundamental principles."],
                ['title' => "CrashCourse: How to Study & Master New Skills Effectively", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2L4dswbB5kY', 'description' => "Proven cognitive frameworks and step-by-step techniques to learn any subject effectively."],
                ['title' => "Official Encyclopedia Reference for {$name}", 'resource_type' => 'documentation', 'url' => "https://en.wikipedia.org/wiki/{$encodedName}", 'description' => "Authoritative theoretical foundations, terminology, and historical context."],
                ['title' => "MindTools: Foundational Frameworks & Worksheets", 'resource_type' => 'article', 'url' => 'https://www.mindtools.com/', 'description' => "Practical beginner worksheets, terminology glossaries, and introductory checklists."]
            ],
            2 => [
                ['title' => "CrashCourse: Applied Problem-Solving & Core Workflows in {$name}", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=h10q3zC3j3E', 'description' => "Practical demonstration of common problem-solving methods and everyday applications."],
                ['title' => "TED-Ed: Applied Thinking and Execution Masterclass", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=UBVV8pch1Rs', 'description' => "Real-world execution strategies, analytical thinking, and practical examples."],
                ['title' => "Coursera: Guided Applied Exercises & Methodologies", 'resource_type' => 'course', 'url' => 'https://www.coursera.org/', 'description' => "University-accredited foundational coursework, assignments, and peer-reviewed material."],
                ['title' => "GeeksforGeeks: Practical Step-by-Step Implementation Guides", 'resource_type' => 'article', 'url' => 'https://www.geeksforgeeks.org/', 'description' => "Hands-on guided tutorials, structured problem sets, and practical examples."]
            ],
            3 => [
                ['title' => "CrashCourse: Advanced Analysis & Structural Frameworks", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=Lq1_6gqL8tU', 'description' => "Deep dive into advanced models, error prevention, modular design, and optimization."],
                ['title' => "MIT OpenCourseWare: Advanced Concepts & Case Studies", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=71_A2j_6W20', 'description' => "Academic analysis of real-world scenarios, systems design, and strategic architecture."],
                ['title' => "Harvard Business Review: Case Studies & Best Practices", 'resource_type' => 'documentation', 'url' => 'https://hbr.org/', 'description' => "Executive management case studies, leadership research, and optimization frameworks."],
                ['title' => "MindTools: Advanced Decision Matrices & Strategy Models", 'resource_type' => 'article', 'url' => 'https://www.mindtools.com/', 'description' => "Evaluation templates, risk assessment matrices, and strategic frameworks."]
            ],
            4 => [
                ['title' => "CrashCourse: Capstone Execution & Mastery Demonstration", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=2L4dswbB5kY', 'description' => "Comprehensive walkthrough on synthesizing knowledge into a completed real-world project."],
                ['title' => "TED: Professional Mastery, Innovation & Future Trends", 'resource_type' => 'video', 'url' => 'https://www.youtube.com/watch?v=tpIctyqH29Q', 'description' => "Industry-level perspectives, career excellence, and modern standards."],
                ['title' => "edX: Professional Assessment Criteria & Standards", 'resource_type' => 'documentation', 'url' => 'https://www.edx.org/', 'description' => "International competency standards, portfolio criteria, and evaluation rubrics."],
                ['title' => "Harvard Business Review: Professional Certification & Career Execution", 'resource_type' => 'article', 'url' => 'https://hbr.org/', 'description' => "Final execution strategies, portfolio reviews, and industry competency preparation."]
            ]
        ];

        return $stageResources[$stage];
    };

    // Tier A: Check if existing templates exist in milestone_templates table
    if ($skillId > 0 && $pdo) {
        try {
            $stmt = $pdo->prepare("
                SELECT sequence_no, title, goal, description 
                FROM milestone_templates 
                WHERE skill_id = :sid 
                ORDER BY sequence_no ASC 
                LIMIT 4
            ");
            $stmt->execute([':sid' => $skillId]);
            $dbTemplates = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($dbTemplates) === 4) {
                foreach ($dbTemplates as $tpl) {
                    $seq = (int)$tpl['sequence_no'];
                    $milestones[] = [
                        'sequence_no' => $seq,
                        'title' => $tpl['title'],
                        'goal' => $tpl['goal'],
                        'description' => $tpl['description'],
                        'learning_tasks' => [
                            "Review core concepts of " . $tpl['title'],
                            "Implement hands-on practice exercises for " . $skillName,
                            "Take the Milestone {$seq} evaluation quiz to test mastery"
                        ],
                        'resources' => $buildCuratedResources($skillName, $categoryName, $seq)
                    ];
                }

                return [
                    'title' => "{$skillName} Structured Roadmap",
                    'overview' => "Curated curriculum for {$skillName} ({$categoryName}) calibrated for {$userLevel} learners.",
                    'difficulty' => $userLevel,
                    'estimated_weeks' => 4,
                    'milestones' => $milestones,
                    'source' => 'template_fallback'
                ];
            }
        } catch (PDOException $e) {
            // Proceed to Tier B synthesizer
        }
    }

    // Tier B: High-quality synthesized curriculum tailored to category & difficulty
    $stageTitles = [
        1 => ["Foundations & Core Fundamentals", "Master syntax, core terminology, environment setup, and fundamental concepts."],
        2 => ["Practical Application & Workflows", "Build practical mini-projects, implement standard design patterns, and solve common problems."],
        3 => ["Intermediate Architecture & Best Practices", "Deep dive into modular architecture, optimization, error prevention, and clean design."],
        4 => ["Advanced Project & Capstone Mastery", "Deploy an end-to-end capstone solution, adhere to industry standards, and prepare for certification."]
    ];

    if ($userLevel === 'Intermediate') {
        $stageTitles[1] = ["Core Refresher & Applied Patterns", "Review key conventions, modern tooling, and standard architectural paradigms."];
        $stageTitles[4] = ["Production Engineering & Optimization", "Benchmark performance, solve edge cases, and execute portfolio capstone."];
    } elseif ($userLevel === 'Advanced') {
        $stageTitles[1] = ["Advanced Architecture & Frameworks", "High-level abstractions, enterprise principles, and system requirements."];
        $stageTitles[4] = ["Expert Capstone & Industry Certification", "Industry-grade deployment, security/resilience auditing, and final evaluation."];
    }

    for ($i = 1; $i <= 4; $i++) {
        $milestones[] = [
            'sequence_no' => $i,
            'title' => "{$stageTitles[$i][0]} in {$skillName}",
            'goal' => "Attain stage {$i} competency in {$skillName} for {$userLevel} level.",
            'description' => "{$stageTitles[$i][1]} Includes guided exercises and quizzes.",
            'learning_tasks' => [
                "Study fundamental principles and documentation for Stage {$i}",
                "Complete guided practice tasks and verify outputs",
                "Review code/design best practices and pass Milestone {$i} quiz"
            ],
            'resources' => $buildCuratedResources($skillName, $categoryName, $i)
        ];
    }

    return [
        'title' => "{$skillName} Comprehensive Roadmap",
        'overview' => "Structured 4-stage development path designed to build end-to-end capability in {$skillName}.",
        'difficulty' => $userLevel,
        'estimated_weeks' => 4,
        'milestones' => $milestones,
        'source' => 'template_fallback'
    ];
}

/**
 * Persists the generated roadmap, milestone templates, milestones, and resources into the database.
 * 
 * @param PDO $pdo
 * @param int $journeyId ID from user_skill_journeys table
 * @param array $roadmapData Roadmap structure returned by generateAiRoadmap()
 * @param int $skillId ID of the skill
 * @return array Status and newly created roadmap ID
 */
function saveRoadmapToDatabase($pdo, $journeyId, $roadmapData, $skillId) {
    // 1. Ensure milestone_templates exists for each sequence (1 to 4)
    $chkStmt = $pdo->prepare("SELECT sequence_no, id FROM milestone_templates WHERE skill_id = :sid ORDER BY sequence_no ASC");
    $chkStmt->execute([':sid' => $skillId]);
    $existingTemplates = $chkStmt->fetchAll(PDO::FETCH_KEY_PAIR); // sequence_no => id

    $templateIds = [];
    for ($seq = 1; $seq <= 4; $seq++) {
        if (isset($existingTemplates[$seq])) {
            $templateIds[$seq] = (int)$existingTemplates[$seq];
        } else {
            $mItem = $roadmapData['milestones'][$seq - 1] ?? null;
            $mTitle = $mItem['title'] ?? ("Stage {$seq}: Skill Development");
            $mGoal = $mItem['goal'] ?? ("Build stage {$seq} proficiency.");
            $mDesc = $mItem['description'] ?? ("Foundational modules and assessment for stage {$seq}.");

            $insTpl = $pdo->prepare("
                INSERT INTO milestone_templates (skill_id, sequence_no, title, goal, description)
                VALUES (:sid, :seq, :title, :goal, :desc)
            ");
            $insTpl->execute([
                ':sid' => $skillId,
                ':seq' => $seq,
                ':title' => $mTitle,
                ':goal' => $mGoal,
                ':desc' => $mDesc
            ]);
            $templateIds[$seq] = (int)$pdo->lastInsertId();
        }
    }

    // 2. Insert into roadmaps table
    $generationStatus = ($roadmapData['source'] === 'ai_generated') ? 'ai_generated' : 'template_fallback';
    $rmStmt = $pdo->prepare("
        INSERT INTO roadmaps (user_skill_journey_id, title, overview, difficulty, generation_status, created_at)
        VALUES (:jid, :title, :overview, :diff, :status, NOW())
    ");
    $rmStmt->execute([
        ':jid' => $journeyId,
        ':title' => $roadmapData['title'],
        ':overview' => $roadmapData['overview'],
        ':diff' => $roadmapData['difficulty'] ?? 'Beginner',
        ':status' => $generationStatus
    ]);
    $roadmapId = (int)$pdo->lastInsertId();

    // 3. Insert each milestone into roadmap_milestones table
    // Milestone 1 starts as 'current' (unlocked), Milestones 2, 3, 4 start as 'locked'
    foreach ($roadmapData['milestones'] as $idx => $m) {
        $seq = (int)($m['sequence_no'] ?? ($idx + 1));
        $tplId = $templateIds[$seq];
        $mStatus = ($seq === 1) ? 'current' : 'locked';

        $tasksRaw = $m['learning_tasks'] ?? [];
        $tasksStr = is_array($tasksRaw) ? implode('; ', $tasksRaw) : (string)$tasksRaw;

        $mStmt = $pdo->prepare("
            INSERT INTO roadmap_milestones (roadmap_id, milestone_template_id, sequence_no, title, goal, description, learning_tasks, status)
            VALUES (:rid, :tid, :seq, :title, :goal, :desc, :tasks, :status)
        ");
        $mStmt->execute([
            ':rid' => $roadmapId,
            ':tid' => $tplId,
            ':seq' => $seq,
            ':title' => $m['title'],
            ':goal' => $m['goal'],
            ':desc' => $m['description'],
            ':tasks' => $tasksStr,
            ':status' => $mStatus
        ]);
        $milestoneId = (int)$pdo->lastInsertId();

        // 4. Insert recommended resources into roadmap_resources table (4 to 5 resources)
        if (!empty($m['resources']) && is_array($m['resources'])) {
            $resStmt = $pdo->prepare("
                INSERT INTO roadmap_resources (roadmap_milestone_id, title, resource_type, url, description)
                VALUES (:mid, :title, :type, :url, :desc)
            ");
            $stageFb = null;
            $vidIdx = 0;

            foreach ($m['resources'] as $res) {
                // Normalize resource type to match ENUM('article','video','documentation','course')
                $rawType = strtolower($res['resource_type'] ?? 'article');
                if (in_array($rawType, ['documentation', 'docs', 'reference'])) {
                    $resType = 'documentation';
                } elseif (in_array($rawType, ['video', 'youtube', 'lecture', 'watch'])) {
                    $resType = 'video';
                } elseif (in_array($rawType, ['course', 'specialization', 'bootcamp'])) {
                    $resType = 'course';
                } else {
                    $resType = 'article';
                }

                $title = trim($res['title'] ?? 'Learning Resource');
                $url = trim($res['url'] ?? 'https://www.freecodecamp.org/');
                $desc = trim($res['description'] ?? 'Curated educational material.');

                // Sanitize video resources: detect LLM hallucinated fake/dummy IDs
                if ($resType === 'video') {
                    $ytId = function_exists('extractYoutubeId') ? extractYoutubeId($url) : null;
                    $isFake = false;
                    if (empty($ytId) || strlen($ytId) !== 11) {
                        $isFake = true;
                    } elseif (substr_count($ytId, '-') > 1) {
                        $isFake = true;
                    } elseif (preg_match('/^[a-z]-[a-z]-[a-z]/i', $ytId) || preg_match('/^[0-9]-[0-9]-[0-9]/', $ytId)) {
                        $isFake = true;
                    } elseif (strpos($url, 'example') !== false) {
                        $isFake = true;
                    }

                    if ($isFake) {
                        if ($stageFb === null) {
                            $skQuery = $pdo->prepare("SELECT s.name as sname, sc.name as cname FROM skills s JOIN skill_categories sc ON s.category_id = sc.id WHERE s.id = :sid");
                            $skQuery->execute([':sid' => $skillId]);
                            $skRow = $skQuery->fetch(PDO::FETCH_ASSOC);
                            $skName = $skRow['sname'] ?? $roadmapData['title'];
                            $cName = $skRow['cname'] ?? 'Technical';
                            $stageFb = getFallbackRoadmap($skName, $cName, 'Beginner', $skillId, $pdo);
                        }
                        $stageVideos = [];
                        if (isset($stageFb['milestones'][$seq - 1]['resources'])) {
                            foreach ($stageFb['milestones'][$seq - 1]['resources'] as $fbR) {
                                if (($fbR['resource_type'] ?? '') === 'video') {
                                    $stageVideos[] = $fbR;
                                }
                            }
                        }
                        if (!empty($stageVideos)) {
                            $subVid = $stageVideos[$vidIdx % count($stageVideos)];
                            $title = $subVid['title'];
                            $url = $subVid['url'];
                            $desc = $subVid['description'];
                            $vidIdx++;
                        }
                    }
                }

                $resStmt->execute([
                    ':mid' => $milestoneId,
                    ':title' => substr($title, 0, 200),
                    ':type' => $resType,
                    ':url' => substr($url, 0, 500),
                    ':desc' => $desc
                ]);
            }
        }
    }

    return [
        'roadmap_id' => $roadmapId,
        'generation_status' => $generationStatus,
        'source' => $roadmapData['source']
    ];
}

/**
 * Generates or retrieves 10 multiple-choice questions for a milestone.
 * 
 * Flow:
 * 1. Checks if >= 10 questions already exist in milestone_quiz_questions for this template.
 *    If yes, returns them immediately (0ms database cache).
 * 2. If questions < 10, requests 10 structured MCQs from Google Gemini 3.1 Flash Lite.
 * 3. Saves all 10 questions into milestone_quiz_questions.
 * 4. Falls back to getFallbackQuizQuestions if offline or API error occurs.
 * 
 * @param string $skillName
 * @param string $categoryName
 * @param string $milestoneTitle
 * @param string $milestoneGoal
 * @param string $userLevel
 * @param int $templateId
 * @param PDO|null $pdo
 * @return array List of 10 question associative arrays
 */
function generateMilestoneQuizQuestions($skillName, $categoryName, $milestoneTitle, $milestoneGoal, $userLevel, $templateId, $pdo = null) {
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    // Step 1: Check if questions already exist in the database (0ms database caching)
    if ($templateId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM milestone_quiz_questions WHERE milestone_template_id = :tid ORDER BY id ASC");
            $stmt->execute([':tid' => $templateId]);
            $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($existing) >= 10) {
                return $existing;
            }
        } catch (PDOException $e) {}
    }

    $apiKey = defined('GEMINI_API_KEY') ? trim(GEMINI_API_KEY) : '';
    $model = defined('GEMINI_MODEL') ? trim(GEMINI_MODEL) : 'gemini-3.1-flash-lite';

    // Step 2: Check if API key is configured
    if (empty($apiKey) || $apiKey === 'YOUR_GEMINI_API_KEY_HERE') {
        return getFallbackQuizQuestions($skillName, $categoryName, $milestoneTitle, $templateId, $pdo);
    }

    // Step 3: Structured prompt for Gemini requesting exactly 10 MCQs
    $prompt = "You are an expert technical examiner for an academic skill certification platform.
Create exactly 10 multiple-choice questions (MCQs) to evaluate a student on:
- Skill: \"{$skillName}\" (Category: \"{$categoryName}\")
- Milestone Topic: \"{$milestoneTitle}\"
- Learning Objective: \"{$milestoneGoal}\"
- Proficiency Level: \"{$userLevel}\"

Strict Output Requirements:
1. Return ONLY a valid JSON array containing exactly 10 question objects.
2. No markdown formatting (no ```json or ``` fences).
3. Each question must evaluate real, practical understanding of the milestone topic.
4. Each object must strictly match this schema:
{
  \"question_text\": \"Clear question text?\",
  \"option_a\": \"First option\",
  \"option_b\": \"Second option\",
  \"option_c\": \"Third option\",
  \"option_d\": \"Fourth option\",
  \"correct_answer\": \"A\",
  \"explanation\": \"Concise 1-sentence explanation of why this answer is correct.\"
}";

    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/" . urlencode($model) . ":generateContent?key=" . urlencode($apiKey);

    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.2,
            "response_mime_type" => "application/json"
        ]
    ];

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200 || empty($response)) {
        return getFallbackQuizQuestions($skillName, $categoryName, $milestoneTitle, $templateId, $pdo);
    }

    $json = json_decode($response, true);
    $rawText = trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');

    if (strpos($rawText, '```') === 0) {
        $rawText = preg_replace('/^```(?:json)?\s*/i', '', $rawText);
        $rawText = preg_replace('/\s*```$/', '', $rawText);
        $rawText = trim($rawText);
    }

    $questions = json_decode($rawText, true);

    if (!is_array($questions) || count($questions) < 10) {
        return getFallbackQuizQuestions($skillName, $categoryName, $milestoneTitle, $templateId, $pdo);
    }

    // Step 4: Persist the 10 questions into MySQL
    if ($templateId > 0 && $pdo) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM milestone_quiz_questions WHERE milestone_template_id = :tid");
            $delStmt->execute([':tid' => $templateId]);

            $insStmt = $pdo->prepare("
                INSERT INTO milestone_quiz_questions (milestone_template_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation)
                VALUES (:tid, :q, :oa, :ob, :oc, :od, :ans, :exp)
            ");

            $savedList = [];
            foreach (array_slice($questions, 0, 10) as $q) {
                $correct = strtoupper(trim($q['correct_answer'] ?? 'A'));
                if (!in_array($correct, ['A', 'B', 'C', 'D'])) {
                    $correct = 'A';
                }

                $insStmt->execute([
                    ':tid' => $templateId,
                    ':q'   => $q['question_text'] ?? 'Assessment question',
                    ':oa'  => substr($q['option_a'] ?? 'Option A', 0, 255),
                    ':ob'  => substr($q['option_b'] ?? 'Option B', 0, 255),
                    ':oc'  => substr($q['option_c'] ?? 'Option C', 0, 255),
                    ':od'  => substr($q['option_d'] ?? 'Option D', 0, 255),
                    ':ans' => $correct,
                    ':exp' => $q['explanation'] ?? 'Correct concept explanation.'
                ]);

                $savedList[] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'milestone_template_id' => $templateId,
                    'question_text' => $q['question_text'],
                    'option_a' => $q['option_a'],
                    'option_b' => $q['option_b'],
                    'option_c' => $q['option_c'],
                    'option_d' => $q['option_d'],
                    'correct_answer' => $correct,
                    'explanation' => $q['explanation']
                ];
            }

            return $savedList;
        } catch (PDOException $e) {
            return array_slice($questions, 0, 10);
        }
    }

    return array_slice($questions, 0, 10);
}

/**
 * 2-Tier Fallback Quiz Question Generator (Guarantees exactly 10 high-quality questions offline)
 * 
 * @param string $skillName
 * @param string $categoryName
 * @param string $milestoneTitle
 * @param int $templateId
 * @param PDO $pdo
 * @return array Exactly 10 question associative arrays
 */
function getFallbackQuizQuestions($skillName, $categoryName, $milestoneTitle, $templateId, $pdo) {
    $clean = strtolower($skillName);
    $list = [];

    if (strpos($clean, '3d') !== false || strpos($clean, 'modeling') !== false || strpos($clean, 'blender') !== false || strpos($clean, 'animation') !== false) {
        $list = [
            ['q' => 'Which keyboard shortcut in Blender toggles between Object Mode and Edit Mode?', 'oa' => 'Tab', 'ob' => 'Shift + A', 'oc' => 'Spacebar', 'od' => 'Ctrl + Z', 'ans' => 'A', 'exp' => 'Pressing Tab toggles between Object Mode and Edit Mode.'],
            ['q' => 'What is the primary function of the 3D Cursor in Blender?', 'oa' => 'Sets camera resolution', 'ob' => 'Defines spawn point for newly added objects', 'oc' => 'Adjusts lighting brightness', 'od' => 'Controls frame rate', 'ans' => 'B', 'exp' => 'New 3D primitives spawn at the current location of the 3D Cursor.'],
            ['q' => 'Which shortcut key activates the Extrude tool in 3D Edit Mode?', 'oa' => 'G', 'ob' => 'S', 'oc' => 'E', 'od' => 'R', 'ans' => 'C', 'exp' => 'Pressing E extrudes selected faces, edges, or vertices along their normals.'],
            ['q' => 'What does pressing "G" in the 3D viewport activate?', 'oa' => 'Scale (Resize)', 'ob' => 'Grab / Translate (Move)', 'oc' => 'Rotate', 'od' => 'Group Selection', 'ans' => 'B', 'exp' => 'G stands for Grab and allows translation along the X, Y, or Z axes.'],
            ['q' => 'Which shortcut is used to insert a Loop Cut along a 3D mesh?', 'oa' => 'Ctrl + R', 'ob' => 'Alt + L', 'oc' => 'Shift + C', 'od' => 'Ctrl + B', 'ans' => 'A', 'exp' => 'Ctrl + R initiates an interactive loop cut across quadrilateral polygons.'],
            ['q' => 'What are the three fundamental geometric sub-elements that constitute a 3D polygon mesh?', 'oa' => 'Pixels, Vectors, Rasters', 'ob' => 'Vertices, Edges, Faces', 'oc' => 'Normals, Shaders, Textures', 'od' => 'Splines, Bezier, Bones', 'ans' => 'B', 'exp' => 'A polygon mesh is constructed from points (vertices), lines (edges), and surfaces (faces).'],
            ['q' => 'Which view mode allows viewing through solid geometry to select back-facing vertices?', 'oa' => 'Wireframe Mode', 'ob' => 'Solid View', 'oc' => 'Render Preview', 'od' => 'Texture Paint', 'ans' => 'A', 'exp' => 'Wireframe mode renders only mesh outlines, allowing x-ray selection.'],
            ['q' => 'What does "Surface Normal" represent in 3D computer graphics?', 'oa' => 'The color of the polygon', 'ob' => 'A perpendicular vector defining the direction a surface faces', 'oc' => 'The physical weight of the 3D asset', 'od' => 'The rendering frame rate', 'ans' => 'B', 'exp' => 'Surface normals define the perpendicular facing direction for lighting and shading calculations.'],
            ['q' => 'Which key combination opens the "Add Mesh / Object" popup menu in Blender?', 'oa' => 'Shift + A', 'ob' => 'Ctrl + A', 'oc' => 'Alt + M', 'od' => 'Spacebar', 'ans' => 'A', 'exp' => 'Shift + A is the universal Add menu shortcut in Blender viewports.'],
            ['q' => 'What is the purpose of applying a Subdivision Surface modifier to a mesh?', 'oa' => 'Reduces polygon count for mobile games', 'ob' => 'Smooths geometry by subdividing faces recursively', 'oc' => 'Bakes shadows into vertices', 'od' => 'Deletes unused materials', 'ans' => 'B', 'exp' => 'Subdivision surface algorithms smooth organic and hard-surface models by splitting polygons.']
        ];
    } elseif (strpos($clean, 'python') !== false) {
        $list = [
            ['q' => 'Which Python keyword is used to define a reusable function?', 'oa' => 'function', 'ob' => 'def', 'oc' => 'func', 'od' => 'define', 'ans' => 'B', 'exp' => 'The def keyword begins a function definition in Python.'],
            ['q' => 'Which of the following built-in data types in Python is IMMUTABLE?', 'oa' => 'List', 'ob' => 'Dictionary', 'oc' => 'Set', 'od' => 'Tuple', 'ans' => 'D', 'exp' => 'Tuples are immutable; once created, their elements cannot be modified or reassigned.'],
            ['q' => 'What does the built-in len() function return when applied to a string or collection?', 'oa' => 'The byte memory size', 'ob' => 'The total number of elements or characters', 'oc' => 'The maximum integer value', 'od' => 'The execution duration', 'ans' => 'B', 'exp' => 'len() returns the total count of items in an iterable object.'],
            ['q' => 'How are code blocks and scopes denoted in Python?', 'oa' => 'Curly braces { }', 'ob' => 'Consistent whitespace indentation', 'oc' => 'BEGIN and END statements', 'od' => 'Semicolons ;', 'ans' => 'B', 'exp' => 'Python enforces block structure using uniform 4-space indentation.'],
            ['q' => 'Which keyword is used to intercept and handle runtime exceptions in Python?', 'oa' => 'catch', 'ob' => 'except', 'oc' => 'handle', 'od' => 'rescue', 'ans' => 'B', 'exp' => 'The try/except construct catches and resolves exceptions in Python.'],
            ['q' => 'What is the index of the first element in any Python list or sequence?', 'oa' => '0', 'ob' => '1', 'oc' => '-1', 'od' => 'None', 'ans' => 'A', 'exp' => 'Python uses zero-based indexing, meaning the initial item is located at index 0.'],
            ['q' => 'Which method appends an item to the end of an existing Python list in-place?', 'oa' => 'push()', 'ob' => 'add()', 'oc' => 'append()', 'od' => 'insert()', 'ans' => 'C', 'exp' => 'list.append(x) places x at the final index of the list.'],
            ['q' => 'What is the output of bool([]) in Python?', 'oa' => 'True', 'ob' => 'False', 'oc' => 'Error', 'od' => 'None', 'ans' => 'B', 'exp' => 'An empty collection, list, or string evaluates to False in Boolean contexts.'],
            ['q' => 'Which operator is used for exponentiation (raising to a power) in Python?', 'oa' => '^', 'ob' => '**', 'oc' => '^^', 'od' => 'pow', 'ans' => 'B', 'exp' => 'The ** operator calculates exponents (e.g., 2 ** 3 = 8).'],
            ['q' => 'How do you correctly open a file in Python ensuring it automatically closes?', 'oa' => 'using open("file.txt")', 'ob' => 'with open("file.txt") as f:', 'oc' => 'file.open("file.txt")', 'od' => 'try(open("file.txt"))', 'ans' => 'B', 'exp' => 'The with context manager guarantees proper resource cleanup and automatic file closing.']
        ];
    } elseif (strpos($clean, 'web') !== false || strpos($clean, 'html') !== false || strpos($clean, 'javascript') !== false) {
        $list = [
            ['q' => 'Which HTML5 element represents the primary navigation region of a website?', 'oa' => '<section>', 'ob' => '<nav>', 'oc' => '<menu>', 'od' => '<header>', 'ans' => 'B', 'exp' => '<nav> provides semantic accessibility for navigation links.'],
            ['q' => 'In CSS Box Model, which layer is immediately between padding and margin?', 'oa' => 'Content', 'ob' => 'Outline', 'oc' => 'Border', 'od' => 'Shadow', 'ans' => 'C', 'exp' => 'The CSS box model layers from inside out: Content -> Padding -> Border -> Margin.'],
            ['q' => 'Which JavaScript declaration keyword prevents re-binding/re-assignment of a variable identifier?', 'oa' => 'var', 'ob' => 'let', 'oc' => 'const', 'od' => 'static', 'ans' => 'C', 'exp' => 'const prevents identifier re-assignment within its block scope.'],
            ['q' => 'Which CSS layout module is primarily designed for one-dimensional layouts (row or column)?', 'oa' => 'CSS Grid', 'ob' => 'Flexbox', 'oc' => 'Float', 'od' => 'Table', 'ans' => 'B', 'exp' => 'Flexbox arranges components along a single main axis (row or column).'],
            ['q' => 'What does DOM stand for in modern web browsers?', 'oa' => 'Digital Object Management', 'ob' => 'Document Object Model', 'oc' => 'Data Origin Method', 'od' => 'Dynamic Oriented Markup', 'ans' => 'B', 'exp' => 'DOM is the tree-structured API representing an HTML document.'],
            ['q' => 'Which HTTP status code signifies a successful server response?', 'oa' => '200 OK', 'ob' => '301 Moved', 'oc' => '404 Not Found', 'od' => '500 Server Error', 'ans' => 'A', 'exp' => 'HTTP 200 OK indicates the request succeeded.'],
            ['q' => 'Which CSS property defines the space between cells in a CSS Grid container?', 'oa' => 'margin', 'ob' => 'gap', 'oc' => 'space-between', 'od' => 'padding', 'ans' => 'B', 'exp' => 'The gap property specifies row and column spacing in Grid and Flexbox.'],
            ['q' => 'Which built-in JavaScript method converts a JSON string into a JavaScript object?', 'oa' => 'JSON.stringify()', 'ob' => 'JSON.parse()', 'oc' => 'JSON.objectify()', 'od' => 'JSON.convert()', 'ans' => 'B', 'exp' => 'JSON.parse() deserializes a JSON string into living JS objects.'],
            ['q' => 'What is the purpose of the alt attribute on an HTML <img> tag?', 'oa' => 'Sets image dimensions', 'ob' => 'Provides alternative text for accessibility and screen readers', 'oc' => 'Applies CSS filters', 'od' => 'Defines a hyperlink', 'ans' => 'B', 'exp' => 'The alt attribute conveys image meaning to screen readers and displays when images fail to load.'],
            ['q' => 'Which JavaScript event listener is invoked when an HTML document has been fully parsed?', 'oa' => 'onload', 'ob' => 'DOMContentLoaded', 'oc' => 'interactive', 'od' => 'ready', 'ans' => 'B', 'exp' => 'DOMContentLoaded fires once initial HTML parsing is complete without waiting for stylesheets.']
        ];
    } else {
        // Universal robust technical & conceptual questions
        $list = [
            ['q' => "What is the primary objective of foundational study in {$skillName}?", 'oa' => 'Memorizing complex edge cases', 'ob' => 'Mastering core syntax, conventions, and terminology', 'oc' => 'Publishing production software immediately', 'od' => 'Bypassing development tooling', 'ans' => 'B', 'exp' => 'Foundations establish strong mental models of syntax, workflow conventions, and core terminology.'],
            ['q' => 'In problem-solving, what does "decomposing a problem" mean?', 'oa' => 'Deleting faulty code', 'ob' => 'Breaking a complex problem into smaller, solvable sub-problems', 'oc' => 'Executing tests in reverse order', 'od' => 'Renaming variables', 'ans' => 'B', 'exp' => 'Decomposition splits monolithic challenges into discrete, modular components.'],
            ['q' => 'What is the primary benefit of version control systems (like Git)?', 'oa' => 'Increases CPU speed', 'ob' => 'Tracks code history, enables branching, and facilitates collaboration', 'oc' => 'Compresses project files automatically', 'od' => 'Prevents all logical bugs', 'ans' => 'B', 'exp' => 'Version control preserves snapshots of code and enables team synchronization.'],
            ['q' => 'Which evaluation metric represents accuracy in an assessment test?', 'oa' => 'Total questions answered multiplied by time', 'ob' => 'Ratio of correct answers over total questions evaluated', 'oc' => 'Number of page visits', 'od' => 'Database storage size', 'ans' => 'B', 'exp' => 'Accuracy percentage is calculated as (correct / total) * 100.'],
            ['q' => 'What does "DRY" principle stand for in modern software engineering?', 'oa' => 'Do Repeat Yourself', 'ob' => "Don't Repeat Yourself", 'oc' => 'Data Routing Yield', 'od' => 'Direct Remote Yield', 'ans' => 'B', 'exp' => 'DRY encourages code reusability and avoids redundant duplication.'],
            ['q' => 'What is the purpose of unit testing in development lifecycles?', 'oa' => 'Checking overall server uptime', 'ob' => 'Verifying that individual functions and modules work as intended', 'oc' => 'Formatting HTML elements', 'od' => 'Writing documentation comments', 'ans' => 'B', 'exp' => 'Unit tests isolate individual units of source code to confirm correct outputs.'],
            ['q' => 'Why is consistent code indentation and formatting critical in technical projects?', 'oa' => 'Reduces network latency', 'ob' => 'Improves maintainability, readability, and reduces syntax ambiguity', 'oc' => 'Required for database connection', 'od' => 'Encrypts variables', 'ans' => 'B', 'exp' => 'Clean typography and indentation significantly lower cognitive load when reading and reviewing code.'],
            ['q' => 'In data structures, what is the key characteristic of a FIFO (First-In, First-Out) structure?', 'oa' => 'Last element added is the first removed (Stack)', 'ob' => 'First element added is the first removed (Queue)', 'oc' => 'Elements are randomly indexed', 'od' => 'Elements can never be deleted', 'ans' => 'B', 'exp' => 'A Queue operates under FIFO semantics, processing items in order of arrival.'],
            ['q' => 'What does an API (Application Programming Interface) allow different software systems to do?', 'oa' => 'Share hardware motherboards', 'ob' => 'Communicate and exchange data using standardized protocols', 'oc' => 'Run without electricity', 'od' => 'Replace database tables', 'ans' => 'B', 'exp' => 'APIs define endpoints and schemas allowing separate programs to interoperate cleanly.'],
            ['q' => 'What is the passing threshold standard for this competency milestone evaluation?', 'oa' => '50%', 'ob' => '60%', 'oc' => '70%', 'od' => '90%', 'ans' => 'C', 'exp' => 'The academic passing standard is 70% (at least 7 out of 10 questions correct).']
        ];
    }

    if ($templateId > 0 && $pdo) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM milestone_quiz_questions WHERE milestone_template_id = :tid");
            $delStmt->execute([':tid' => $templateId]);

            $insStmt = $pdo->prepare("
                INSERT INTO milestone_quiz_questions (milestone_template_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation)
                VALUES (:tid, :q, :oa, :ob, :oc, :od, :ans, :exp)
            ");

            $saved = [];
            foreach ($list as $item) {
                $insStmt->execute([
                    ':tid' => $templateId,
                    ':q'   => $item['q'],
                    ':oa'  => $item['oa'],
                    ':ob'  => $item['ob'],
                    ':oc'  => $item['oc'],
                    ':od'  => $item['od'],
                    ':ans' => $item['ans'],
                    ':exp' => $item['exp']
                ]);
                $saved[] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'milestone_template_id' => $templateId,
                    'question_text' => $item['q'],
                    'option_a' => $item['oa'],
                    'option_b' => $item['ob'],
                    'option_c' => $item['oc'],
                    'option_d' => $item['od'],
                    'correct_answer' => $item['ans'],
                    'explanation' => $item['exp']
                ];
            }
            return $saved;
        } catch (PDOException $e) {}
    }

    $ret = [];
    foreach ($list as $idx => $item) {
        $ret[] = [
            'id' => $idx + 1,
            'milestone_template_id' => $templateId,
            'question_text' => $item['q'],
            'option_a' => $item['oa'],
            'option_b' => $item['ob'],
            'option_c' => $item['oc'],
            'option_d' => $item['od'],
            'correct_answer' => $item['ans'],
            'explanation' => $item['exp']
        ];
    }
    return $ret;
}

/**
 * Generates or retrieves 20 comprehensive capstone multiple-choice questions for the final certification exam.
 * 
 * Flow:
 * 1. Checks if >= 20 questions already exist in final_assessment_questions for this skill_id.
 *    If yes, returns them immediately (0ms database cache).
 * 2. If questions < 20, invokes Gemini 3.1 Flash Lite API requesting 20 scenario-based MCQs
 *    spanning all 4 milestone stages (5 questions per milestone domain).
 * 3. Saves all 20 questions into final_assessment_questions table.
 * 4. Falls back to getFallbackFinalAssessmentQuestions if offline or API error occurs.
 * 
 * @param int $skillId
 * @param string $skillName
 * @param string $categoryName
 * @param string $userLevel
 * @param array $milestones
 * @param PDO|null $pdo
 * @return array List of 20 question associative arrays
 */
function generateFinalAssessmentQuestions($skillId, $skillName, $categoryName, $userLevel = 'Beginner', $milestones = [], $pdo = null) {
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    // Step 1: Check if >= 20 questions already exist in the database (0ms database caching)
    if ($skillId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM final_assessment_questions WHERE skill_id = :sid ORDER BY id ASC");
            $stmt->execute([':sid' => $skillId]);
            $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($existing) >= 20) {
                return $existing;
            }
        } catch (PDOException $e) {}
    }

    $apiKey = defined('GEMINI_API_KEY') ? trim(GEMINI_API_KEY) : '';
    $model = defined('GEMINI_MODEL') ? trim(GEMINI_MODEL) : 'gemini-3.1-flash-lite';

    // Step 2: Check if API key is configured
    if (empty($apiKey) || $apiKey === 'YOUR_GEMINI_API_KEY_HERE') {
        return getFallbackFinalAssessmentQuestions($skillId, $skillName, $categoryName, $milestones, $pdo);
    }

    // Prepare milestones context
    $msSummary = "";
    if (!empty($milestones)) {
        foreach ($milestones as $idx => $m) {
            $seq = $idx + 1;
            $title = $m['title'] ?? "Stage {$seq}";
            $goal = $m['goal'] ?? "Mastery of stage {$seq}";
            $msSummary .= "Stage {$seq}: \"{$title}\" (Goal: {$goal})\n";
        }
    } else {
        $msSummary = "Stage 1: Core Fundamentals & Syntax\nStage 2: Practical Workflows & Mechanics\nStage 3: Advanced Architecture & Optimization\nStage 4: Real-world Capstone & Edge Cases\n";
    }

    // Step 3: Structured prompt for Gemini requesting exactly 20 comprehensive MCQs
    $prompt = "You are an executive certification examiner evaluating a student for an authentic academic Diploma / Certificate in \"{$skillName}\" ({$categoryName}).
The student has completed all 4 stages of the curriculum:
{$msSummary}

Create a rigorous 20-question final certification examination covering all 4 stages evenly:
- Questions 1 to 5: Stage 1 (Foundations & Terminology)
- Questions 6 to 10: Stage 2 (Practical Workflows & Implementation)
- Questions 11 to 15: Stage 3 (Advanced Architecture & Optimization)
- Questions 16 to 20: Stage 4 (Real-world Scenarios, Debugging & Best Practices)

Strict Output Requirements:
1. Return ONLY a valid JSON array containing exactly 20 question objects.
2. No markdown formatting (no ```json or ``` fences).
3. Questions must test practical, real-world mastery and scenario decisions.
4. Each object must strictly match this schema:
{
  \"question_text\": \"Clear, professional question text?\",
  \"option_a\": \"First option\",
  \"option_b\": \"Second option\",
  \"option_c\": \"Third option\",
  \"option_d\": \"Fourth option\",
  \"correct_answer\": \"A\",
  \"explanation\": \"Concise 1-sentence explanation of why this answer is correct.\"
}";

    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/" . urlencode($model) . ":generateContent?key=" . urlencode($apiKey);

    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.2,
            "response_mime_type" => "application/json"
        ]
    ];

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 35);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200 || empty($response)) {
        return getFallbackFinalAssessmentQuestions($skillId, $skillName, $categoryName, $milestones, $pdo);
    }

    $json = json_decode($response, true);
    $rawText = trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');

    if (strpos($rawText, '```') === 0) {
        $rawText = preg_replace('/^```(?:json)?\s*/i', '', $rawText);
        $rawText = preg_replace('/\s*```$/', '', $rawText);
        $rawText = trim($rawText);
    }

    $questions = json_decode($rawText, true);

    if (!is_array($questions) || count($questions) < 20) {
        return getFallbackFinalAssessmentQuestions($skillId, $skillName, $categoryName, $milestones, $pdo);
    }

    // Step 4: Persist the 20 questions to the database for future 0ms cache hits
    if ($skillId > 0 && $pdo) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM final_assessment_questions WHERE skill_id = :sid");
            $delStmt->execute([':sid' => $skillId]);

            $insStmt = $pdo->prepare("
                INSERT INTO final_assessment_questions (skill_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation)
                VALUES (:sid, :q, :oa, :ob, :oc, :od, :ans, :exp)
            ");

            $savedQuestions = [];
            foreach (array_slice($questions, 0, 20) as $q) {
                $correct = strtoupper(trim($q['correct_answer'] ?? 'A'));
                if (!in_array($correct, ['A', 'B', 'C', 'D'])) {
                    $correct = 'A';
                }

                $insStmt->execute([
                    ':sid' => $skillId,
                    ':q'   => trim($q['question_text'] ?? 'Assessment question?'),
                    ':oa'  => trim($q['option_a'] ?? 'Option A'),
                    ':ob'  => trim($q['option_b'] ?? 'Option B'),
                    ':oc'  => trim($q['option_c'] ?? 'Option C'),
                    ':od'  => trim($q['option_d'] ?? 'Option D'),
                    ':ans' => $correct,
                    ':exp' => trim($q['explanation'] ?? 'Official answer verification.')
                ]);

                $savedQuestions[] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'skill_id' => $skillId,
                    'question_text' => trim($q['question_text']),
                    'option_a' => trim($q['option_a']),
                    'option_b' => trim($q['option_b']),
                    'option_c' => trim($q['option_c']),
                    'option_d' => trim($q['option_d']),
                    'correct_answer' => $correct,
                    'explanation' => trim($q['explanation'])
                ];
            }

            return $savedQuestions;
        } catch (PDOException $e) {
            return getFallbackFinalAssessmentQuestions($skillId, $skillName, $categoryName, $milestones, $pdo);
        }
    }

    return $questions;
}

/**
 * 2-Tier Resilient Fallback: Generates 20 high-quality, comprehensive questions
 * covering all 4 milestone domains if Gemini is offline or unavailable.
 * 
 * @param int $skillId
 * @param string $skillName
 * @param string $categoryName
 * @param array $milestones
 * @param PDO|null $pdo
 * @return array 20 questions
 */
function getFallbackFinalAssessmentQuestions($skillId, $skillName, $categoryName, $milestones = [], $pdo = null) {
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    $m1 = $milestones[0]['title'] ?? "Foundations & Syntax";
    $m2 = $milestones[1]['title'] ?? "Core Workflows & Logic";
    $m3 = $milestones[2]['title'] ?? "Architecture & Design";
    $m4 = $milestones[3]['title'] ?? "Capstone & Best Practices";

    $list = [
        // Domain 1: Milestone 1 (Questions 1 - 5)
        ['q' => "In {$skillName}, what is the foundational primary purpose of understanding {$m1}?", 'oa' => 'To immediately publish enterprise applications', 'ob' => 'To establish correct mental models, syntax conventions, and core principles', 'oc' => 'To bypass standard error checking', 'od' => 'To avoid using documentation', 'ans' => 'B', 'exp' => 'Foundations establish the essential conventions and syntax needed for all advanced work.'],
        ['q' => "When setting up your initial working environment for {$skillName}, which factor is most crucial?", 'oa' => 'Using the highest screen resolution available', 'ob' => 'Ensuring proper runtime versions, path configurations, and dependencies', 'oc' => 'Disabling compiler warnings and error notices', 'od' => 'Installing random third-party extensions', 'ans' => 'B', 'exp' => 'A clean and verified runtime environment prevents elusive configuration bugs.'],
        ['q' => "Which of the following describes clean variable and identifier naming in {$skillName}?", 'oa' => 'Using single random letters everywhere', 'ob' => 'Descriptive, semantic names adhering to established language conventions', 'oc' => 'Naming variables after arbitrary numbers', 'od' => 'Using identical names across different scopes', 'ans' => 'B', 'exp' => 'Semantic naming makes code self-documenting and maintainable.'],
        ['q' => "What does the term 'immutability' mean in data management and language semantics?", 'oa' => 'Data that automatically saves to disk every second', 'ob' => 'Data whose state or value cannot be modified after initial creation', 'oc' => 'Data that can only contain integer values', 'od' => 'Data that is transferred over an insecure network', 'ans' => 'B', 'exp' => 'Immutable objects prevent unintended side-effects because their values cannot change after creation.'],
        ['q' => "In foundational theory for {$skillName}, what is the primary role of algorithmic complexity (Big-O notation)?", 'oa' => 'Measuring the exact byte size of source code files', 'ob' => 'Describing how execution time or memory requirements scale as input size increases', 'oc' => 'Counting the total number of lines in a script', 'od' => 'Testing screen rendering frame rates', 'ans' => 'B', 'exp' => 'Big-O notation provides a mathematical model for algorithm scalability.'],

        // Domain 2: Milestone 2 (Questions 6 - 10)
        ['q' => "In {$skillName}, when building workflows for {$m2}, what is the main benefit of modular functions?", 'oa' => 'They make the project file size larger', 'ob' => 'They encourage reusability, isolation, and easier unit testing', 'oc' => 'They eliminate the need for error handling', 'od' => 'They force all code to run sequentially on a single thread', 'ans' => 'B', 'exp' => 'Modular functions encapsulate logic, prevent duplication, and simplify testing.'],
        ['q' => "When dealing with conditional branching logic, what is a 'guard clause'?", 'oa' => 'A security certificate installed on the server', 'ob' => 'An early return statement that handles error or edge cases before main execution', 'oc' => 'A loop that never terminates', 'od' => 'A comment that explains variable types', 'ans' => 'B', 'exp' => 'Guard clauses reduce nesting depth by exiting early when preconditions fail.'],
        ['q' => "How should runtime errors and exceptions be managed in practical {$skillName} implementations?", 'oa' => 'Suppressing all warnings and ignoring crashes', 'ob' => 'Catching specific exceptions, logging context, and gracefully recovering or reporting', 'oc' => 'Hardcoding the application to exit immediately on any warning', 'od' => 'Deleting the error log files', 'ans' => 'B', 'exp' => 'Graceful exception management ensures stability and clear diagnostics.'],
        ['q' => "In collection manipulation, what is the primary operational distinction between a Stack and a Queue?", 'oa' => 'Stacks use FIFO; Queues use LIFO', 'ob' => 'Stacks use LIFO (Last-In First-Out); Queues use FIFO (First-In First-Out)', 'oc' => 'Stacks cannot store objects; Queues can only store integers', 'od' => 'Both structures have identical insertion and deletion behavior', 'ans' => 'B', 'exp' => 'Stacks operate under LIFO semantics; Queues operate under FIFO semantics.'],
        ['q' => "What is the primary objective of automated unit testing during {$m2}?", 'oa' => 'Checking whether server hardware temperature is normal', 'ob' => 'Verifying that individual functions return expected results for valid and boundary inputs', 'oc' => 'Formatting cascading style sheets', 'od' => 'Replacing database backups', 'ans' => 'B', 'exp' => 'Unit testing isolates discrete components to verify correct outputs and prevent regressions.'],

        // Domain 3: Milestone 3 (Questions 11 - 15)
        ['q' => "Under {$m3} in {$skillName}, what does the architectural principle of 'Separation of Concerns' mandate?", 'oa' => 'Mixing user interface, business logic, and database queries in one giant file', 'ob' => 'Dividing software into distinct sections where each addresses a specific concern', 'oc' => 'Deleting older versions of libraries without testing', 'od' => 'Preventing multiple developers from editing the same codebase', 'ans' => 'B', 'exp' => 'Separation of concerns ensures modularity and simplifies maintenance.'],
        ['q' => "What is the primary risk of global mutable state in complex {$skillName} applications?", 'oa' => 'It makes variables read-only', 'ob' => 'It creates unpredictable side effects and tight coupling across unrelated modules', 'oc' => 'It increases internet bandwidth charges', 'od' => 'It converts all numbers into strings', 'ans' => 'B', 'exp' => 'Global state makes debugging difficult because any part of the program can mutate values.'],
        ['q' => "In performance optimization for {$skillName}, what is the purpose of caching frequently computed results?", 'oa' => 'To permanently delete original database records', 'ob' => 'To trade memory storage for reduced latency and reduced computational load', 'oc' => 'To encrypt variable names during compilation', 'od' => 'To prevent users from navigating the user interface', 'ans' => 'B', 'exp' => 'Caching stores expensive computation results to serve subsequent requests rapidly.'],
        ['q' => "When refactoring code to adhere to the DRY principle, what is the key indicator of success?", 'oa' => 'Source code length doubles', 'ob' => 'Duplicated business logic is consolidated into single authoritative modules', 'oc' => 'Functions are given generic single-letter names', 'od' => 'All unit tests are removed', 'ans' => 'B', 'exp' => 'DRY (Don\'t Repeat Yourself) eliminates redundant logic, making future edits singular and reliable.'],
        ['q' => "Which design strategy best protects software systems against unexpected input corruption?", 'oa' => 'Assuming all input from clients and users is already sanitised and safe', 'ob' => 'Strict input validation, schema enforcement, and type checking at API boundaries', 'oc' => 'Disabling database constraints and foreign keys', 'od' => 'Running without error logs', 'ans' => 'B', 'exp' => 'Validating inputs at system boundaries prevents invalid state from corrupting core logic.'],

        // Domain 4: Milestone 4 (Questions 16 - 20)
        ['q' => "In capstone implementation for {$skillName} ({$m4}), how should edge cases and boundary conditions be addressed?", 'oa' => 'Ignored if 90% of normal scenarios work', 'ob' => 'Explicitly tested, documented, and handled with defensive programming patterns', 'oc' => 'Left for users to report after production deployment', 'od' => 'By commenting out the problematic code lines', 'ans' => 'B', 'exp' => 'Defensive programming and boundary tests ensure stability under unexpected conditions.'],
        ['q' => "What is the role of technical documentation in a completed capstone project for {$skillName}?", 'oa' => 'It is purely optional decorative text that provides no functional value', 'ob' => 'It provides clear architectural explanations, setup guides, API specs, and maintenance instructions', 'oc' => 'It replaces the need for writing source code', 'od' => 'It prevents the code from executing without a license', 'ans' => 'B', 'exp' => 'Documentation ensures project maintainability, onboarding speed, and architectural transparency.'],
        ['q' => "When preparing a solution in {$skillName} for production deployment, what is the highest priority?", 'oa' => 'Adding maximum visual animations regardless of performance', 'ob' => 'Security, data validation, error logging, and performance stability', 'oc' => 'Committing all passwords and private keys to public repositories', 'od' => 'Removing all database indexes', 'ans' => 'B', 'exp' => 'Production readiness requires security, stability, logging, and performance validation.'],
        ['q' => "What does continuous code review and iterative refactoring ensure throughout the project lifecycle?", 'oa' => 'Guarantees the application will never need updates', 'ob' => 'Sustained code health, reduced technical debt, and adherence to team standards', 'oc' => 'Increases memory consumption exponentially', 'od' => 'Deletes user profiles randomly', 'ans' => 'B', 'exp' => 'Refactoring eliminates technical debt and preserves long-term project quality.'],
        ['q' => "What academic and industry standard passing grade is required to earn the SkillCraft Certificate of Completion?", 'oa' => '40% minimum', 'ob' => '70% minimum (at least 14 of 20 questions verified)', 'oc' => '95% with zero wrong answers', 'od' => 'No passing score is needed', 'ans' => 'B', 'exp' => 'SkillCraft requires a verified 70% threshold to guarantee authentic competency.']
    ];

    if ($skillId > 0 && $pdo) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM final_assessment_questions WHERE skill_id = :sid");
            $delStmt->execute([':sid' => $skillId]);

            $insStmt = $pdo->prepare("
                INSERT INTO final_assessment_questions (skill_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation)
                VALUES (:sid, :q, :oa, :ob, :oc, :od, :ans, :exp)
            ");

            $saved = [];
            foreach ($list as $item) {
                $insStmt->execute([
                    ':sid' => $skillId,
                    ':q'   => $item['q'],
                    ':oa'  => $item['oa'],
                    ':ob'  => $item['ob'],
                    ':oc'  => $item['oc'],
                    ':od'  => $item['od'],
                    ':ans' => $item['ans'],
                    ':exp' => $item['exp']
                ]);
                $saved[] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'skill_id' => $skillId,
                    'question_text' => $item['q'],
                    'option_a' => $item['oa'],
                    'option_b' => $item['ob'],
                    'option_c' => $item['oc'],
                    'option_d' => $item['od'],
                    'correct_answer' => $item['ans'],
                    'explanation' => $item['exp']
                ];
            }
            return $saved;
        } catch (PDOException $e) {}
    }

    $ret = [];
    foreach ($list as $idx => $item) {
        $ret[] = [
            'id' => $idx + 1,
            'skill_id' => $skillId,
            'question_text' => $item['q'],
            'option_a' => $item['oa'],
            'option_b' => $item['ob'],
            'option_c' => $item['oc'],
            'option_d' => $item['od'],
            'correct_answer' => $item['ans'],
            'explanation' => $item['exp']
        ];
    }
    return $ret;
}

