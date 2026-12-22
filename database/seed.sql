-- ============================================================================
-- SKILLCRAFT: PERSONAL SKILL DEVELOPMENT PLATFORM
-- DATABASE SEED DATA
-- Populate categories, skills, questions, milestone templates, and quizzes
-- ============================================================================

USE `psdp_db`;

-- ----------------------------------------------------------------------------
-- 1. SEED SKILL CATEGORIES
-- ----------------------------------------------------------------------------
INSERT INTO `skill_categories` (`id`, `name`, `description`, `icon`) VALUES
(1, 'Technical & Programming', 'Software development, programming languages, databases, and computer systems.', 'fa-code'),
(2, 'Design & Creative', 'User interface, graphic design, interactive prototypes, and visual aesthetics.', 'fa-pen-nib'),
(3, 'Communication & Language', 'Verbal presentation, business writing, storytelling, and interpersonal clarity.', 'fa-comments'),
(4, 'Business & Management', 'Agile workflows, project planning, digital marketing, and business strategy.', 'fa-briefcase'),
(5, 'Productivity & Career', 'Time prioritization, critical reasoning, career branding, and habit mastery.', 'fa-clock')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- ----------------------------------------------------------------------------
-- 2. SEED SKILLS
-- ----------------------------------------------------------------------------
INSERT INTO `skills` (`id`, `category_id`, `name`, `description`, `difficulty`, `is_active`) VALUES
-- Category 1: Technical & Programming (10 Skills)
(1, 1, 'Python Programming', 'Core Python syntax, loops, functions, object-oriented concepts, and automation.', 'Beginner', 1),
(2, 1, 'Web Development', 'HTML5 semantics, modern responsive CSS3, JavaScript DOM, and web layout.', 'Beginner', 1),
(3, 1, 'SQL Databases', 'Relational database architecture, queries, JOINs, aggregations, and indexes.', 'Beginner', 1),
(4, 1, 'Git & GitHub', 'Version control workflows, branching, pull requests, merge conflict resolution.', 'Beginner', 1),
(5, 1, 'Data Structures', 'Arrays, linked lists, stacks, queues, trees, hashing, and algorithm complexity.', 'Intermediate', 1),
(6, 1, 'Cybersecurity Basics', 'Threat vectors, encryption, network security, authentication, and defensive hygiene.', 'Beginner', 1),
(23, 1, 'Java Programming', 'Object-oriented architecture, JVM, classes, interfaces, exception handling, and collections.', 'Beginner', 1),
(24, 1, 'C & C++ Programming', 'Memory management, pointers, references, structs, Standard Template Library (STL), and performance optimization.', 'Intermediate', 1),
(25, 1, 'Cloud Computing & DevOps', 'Cloud architecture fundamentals (AWS/Azure), Docker containerization, and automated CI/CD deployment pipelines.', 'Intermediate', 1),
(26, 1, 'Mobile App Development', 'Cross-platform app development using Flutter or React Native, UI widgets, and mobile state management.', 'Intermediate', 1),

-- Category 2: Design & Creative (10 Skills)
(7, 2, 'UI/UX Design with Figma', 'Wireframing, design systems, visual hierarchy, user testing, and prototypes.', 'Intermediate', 1),
(8, 2, 'Graphic Design', 'Color theory, typography, branding, composition, and digital illustration.', 'Beginner', 1),
(9, 2, 'Presentation Design', 'High-impact slide decks, visual data communication, and storytelling structure.', 'All Levels', 1),
(10, 2, 'Video Editing', 'Timeline sequencing, transitions, audio balancing, pacing, and color grading.', 'Beginner', 1),
(27, 2, 'Responsive Web UI Design', 'Mobile-first layout design, CSS Grid/Flexbox architecture, accessibility standards (WCAG 2.1), and micro-interactions.', 'Intermediate', 1),
(28, 2, 'Brand Identity & Logo Design', 'Logo ideation, vector geometry, brand guidelines, color palettes, and consistent brand storytelling.', 'Beginner', 1),
(29, 2, '3D Modeling & Digital Assets', '3D geometry fundamentals using Blender, polygon modeling, materials, scene lighting, and asset exporting.', 'Intermediate', 1),
(30, 2, 'Motion Graphics & Animation', 'Keyframe animation, kinetic typography, easing curves, visual effects, and UI motion choreography.', 'Intermediate', 1),
(31, 2, 'Product Design & Design Thinking', 'User empathy research, problem framing, iterative prototyping, user journey mapping, and usability testing.', 'All Levels', 1),
(32, 2, 'Digital Illustration & Vector Art', 'Digital drawing techniques, vector paths, shading, iconography, and digital asset creation.', 'Beginner', 1),

-- Category 3: Communication & Language (10 Skills)
(11, 3, 'Public Speaking', 'Speech structuring, stage presence, vocal modulation, and audience connection.', 'All Levels', 1),
(12, 3, 'Business Writing', 'Concise email communication, technical reports, executive summaries, and proposals.', 'All Levels', 1),
(13, 3, 'Interview Skills', 'STAR behavioral responses, technical articulation, negotiation, and confidence.', 'All Levels', 1),
(14, 3, 'Team Communication', 'Active listening, collaborative alignment, feedback delivery, and conflict resolution.', 'All Levels', 1),
(33, 3, 'Professional English & Fluency', 'Workplace vocabulary, clear articulation, formal email etiquette, pronunciation, and workplace idioms.', 'Beginner', 1),
(34, 3, 'Storytelling in Business', 'Narrative structure, emotional resonance, pitch storytelling, business metaphors, and audience engagement.', 'All Levels', 1),
(35, 3, 'Negotiation & Persuasion', 'Principled negotiation, BATNA analysis, win-win framing, influence tactics, and objection handling.', 'Intermediate', 1),
(36, 3, 'Cross-Cultural Communication', 'Global workplace etiquette, remote communication nuance, cultural intelligence, and inclusive collaboration.', 'All Levels', 1),
(37, 3, 'Non-Verbal & Body Language', 'Confident posture, eye contact, micro-expressions, virtual camera presence, and authority cues.', 'All Levels', 1),
(38, 3, 'Technical Documentation Writing', 'API documentation, README guides, system architecture walkthroughs, and user onboarding manuals.', 'Beginner', 1),

-- Category 4: Business & Management (10 Skills)
(15, 4, 'Project Management', 'Project lifecycles, Gantt charts, risk mitigation, and Agile/Scrum sprints.', 'Beginner', 1),
(16, 4, 'Digital Marketing', 'SEO, content marketing, social strategies, conversion funnels, and analytics.', 'Beginner', 1),
(17, 4, 'Business Analytics', 'Data interpretation, KPI tracking, spreadsheet modeling, and visual insights.', 'Intermediate', 1),
(18, 4, 'Entrepreneurship', 'Idea validation, lean business modeling, customer discovery, and pitching.', 'All Levels', 1),
(39, 4, 'Financial Literacy & Budgeting', 'P&L interpretation, balance sheets, cash flow tracking, operational budgeting, and cost management.', 'Beginner', 1),
(40, 4, 'Product Management Fundamentals', 'Product vision, writing PRDs, backlog prioritization with RICE framework, and user feedback loops.', 'Intermediate', 1),
(41, 4, 'Social Media Strategy & Growth', 'Platform algorithms, content calendars, engagement mechanics, and organic brand building.', 'Beginner', 1),
(42, 4, 'Sales & Client Pitching', 'Consultative selling, cold outreach, discovery calls, objection handling, and closing deals.', 'Beginner', 1),
(43, 4, 'Operations & Workflow Automation', 'SOP design, process mapping, no-code automation using Zapier/Make, and operational bottleneck reduction.', 'Beginner', 1),
(44, 4, 'Leadership & People Management', 'Mentorship, effective task delegation, team motivation, psychological safety, and 1-on-1 coaching.', 'Intermediate', 1),

-- Category 5: Productivity & Career (10 Skills)
(19, 5, 'Time Management', 'Eisenhower prioritization, Pomodoro execution, focus blocks, and anti-procrastination.', 'All Levels', 1),
(20, 5, 'Problem Solving', 'Root cause analysis, first-principles thinking, decision trees, and creative synthesis.', 'All Levels', 1),
(21, 5, 'Goal Setting & Execution', 'OKRs, SMART objectives, milestone tracking, and sustainable productivity systems.', 'All Levels', 1),
(22, 5, 'Critical Thinking', 'Cognitive bias recognition, argument analysis, evidence evaluation, and logic.', 'All Levels', 1),
(45, 5, 'Personal Branding & LinkedIn Strategy', 'Professional profile optimization, thought leadership, portfolio building, and strategic networking.', 'Beginner', 1),
(46, 5, 'Deep Work & Focus Mastery', 'Attention management, digital decluttering, cognitive flow state cultivation, and distraction elimination.', 'All Levels', 1),
(47, 5, 'Stress Management & Resilience', 'Burnout prevention, emotional regulation, boundary setting, and cognitive reframing techniques.', 'All Levels', 1),
(48, 5, 'Fast Learning & Memory Techniques', 'The Feynman technique, spaced repetition, active recall, mental models, and visual mind mapping.', 'All Levels', 1),
(49, 5, 'Career Planning & Roadmapping', '5-year career mapping, skills gap audit, resume crafting, and informational interviewing.', 'Beginner', 1),
(50, 5, 'Decision Making Under Uncertainty', 'Expected value calculation, risk-reward profiling, reversible vs. irreversible decisions, and mental models.', 'Intermediate', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `difficulty` = VALUES(`difficulty`);

-- ----------------------------------------------------------------------------
-- 2B. SEED 5 CROSS-DOMAIN TRENDING CAREER SKILLS
-- These skills appear in the Trending Spotlight on Home, Choose Skill & Catalog.
-- ----------------------------------------------------------------------------
INSERT INTO `skills` (`id`, `category_id`, `name`, `description`, `difficulty`, `is_trending`, `included_skills`, `is_active`) VALUES
(51, 1, 'AI & Machine Learning', 'End-to-end AI & ML pathway starting from Python fundamentals, data analysis with NumPy and Pandas, ML models, and neural network basics.', 'Intermediate', 1, 'Python Basics, NumPy & Pandas, Scikit-Learn, Neural Networks', 1),
(52, 5, 'Prompt Engineering & AI Workflows', 'Master structured prompting, LLM reasoning techniques, and practical AI automation useful across technical and non-technical careers.', 'Beginner', 1, 'LLM Basics, Structured Prompting, Chain-of-Thought, AI Automation', 1),
(53, 2, 'AI-Assisted UI/UX Prototyping', 'Design modern interfaces faster with UX wireframing, Figma design systems, reusable components, and interactive prototyping workflows.', 'Intermediate', 1, 'UX Wireframing, Figma Systems, Design Tokens, Interactive Prototyping', 1),
(54, 4, 'Business Intelligence & Power BI', 'Turn raw business data into executive KPI dashboards using Power Query cleaning, table relationships, DAX formulas, and data visuals.', 'Beginner', 1, 'Power Query, Data Modeling, DAX Basics, KPI Dashboards', 1),
(55, 3, 'Digital Storytelling & Content Strategy', 'Craft persuasive digital stories, audience-first content plans, engaging video scripts, and confident presentations across platforms.', 'All Levels', 1, 'Story Arcs, Video Scripting, Audience Strategy, Persuasive Speaking', 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `difficulty` = VALUES(`difficulty`),
    `is_trending` = VALUES(`is_trending`),
    `included_skills` = VALUES(`included_skills`);

-- ----------------------------------------------------------------------------
-- 3. SEED ASSESSMENT QUESTIONS (1-5 Scale)
-- ----------------------------------------------------------------------------
INSERT INTO `assessment_questions` (`id`, `category_id`, `skill_id`, `question_text`, `option_1`, `option_2`, `option_3`, `option_4`, `option_5`) VALUES
-- Technical & Programming Questions
(1, 1, 1, 'How comfortable are you with writing basic Python loops, conditionals, and functions?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(2, 1, 1, 'How well can you manipulate Python data structures like lists, dictionaries, and sets?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(3, 1, 2, 'How confident are you building responsive web pages with HTML5, CSS3, and JavaScript?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(4, 1, 3, 'How well do you understand relational schemas, SQL SELECT queries, JOINs, and indexes?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(5, 1, 4, 'How familiar are you with Git version control (commits, branching, pull requests, and merges)?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(6, 1, 5, 'How comfortable are you with algorithmic Big-O complexity and data structures (stacks, queues)?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(7, 1, 6, 'How well do you understand basic web security, encryption concepts, and password hashing?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),

-- Design & Creative Questions
(8, 2, 7, 'How proficient are you at wireframing and building interactive UI prototypes in Figma?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(9, 2, 8, 'How well do you understand visual design principles, typography, and color harmony?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(10, 2, 9, 'How skilled are you at creating clean, persuasive presentation decks that communicate data clearly?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(18, 2, 10, 'How experienced are you with video timeline editing, pacing, audio balancing, and visual transitions?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),

-- Communication & Language Questions
(11, 3, 11, 'How confident are you delivering a structured presentation or speech to an audience?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(12, 3, 12, 'How effectively can you write clear, professional business emails and executive summaries?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(13, 3, 13, 'How comfortable are you structuring behavioral interview answers using the STAR method?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(19, 3, 14, 'How proficient are you at active listening, constructive feedback delivery, and cross-functional team alignment?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),

-- Business & Management Questions
(14, 4, 15, 'How well do you understand project planning, milestone tracking, and Agile sprint workflows?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(15, 4, 16, 'How confident are you with digital marketing funnels, SEO basics, and audience acquisition?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(20, 4, 17, 'How well can you analyze business datasets, interpret KPI dashboards, and extract quantitative trends?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(21, 4, 18, 'How comfortable are you with lean startup validation, customer discovery interviews, and business pitching?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),

-- Productivity & Career Questions
(16, 5, 19, 'How consistently do you prioritize high-impact daily tasks and avoid procrastination?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(17, 5, 20, 'How systematically do you break down complex, ambiguous problems into solvable steps?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(22, 5, 21, 'How effectively do you define SMART goals, establish quarterly OKRs, and sustain momentum habits?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding'),
(23, 5, 22, 'How objectively do you evaluate arguments, detect logical fallacies, and analyze counter-evidence?', 'Don\'t know this', 'Know a little', 'Basic understanding', 'Good understanding', 'Strong understanding')
ON DUPLICATE KEY UPDATE `question_text` = VALUES(`question_text`);

-- ----------------------------------------------------------------------------
-- 4. SEED MILESTONE TEMPLATES (Python Programming Example)
-- ----------------------------------------------------------------------------
INSERT INTO `milestone_templates` (`id`, `skill_id`, `sequence_no`, `title`, `goal`, `description`) VALUES
(1, 1, 1, 'Python Basics & Syntax', 'Master fundamental syntax, variables, print output, and data types.', 'Learn environment setup, Python variables, integers, strings, floats, and basic arithmetic operators.'),
(2, 1, 2, 'Control Flow & Loops', 'Gain ability to write branching decision logic and repetitive automated loops.', 'Master if-elif-else conditionals, boolean logic, for-loops, while-loops, break, and continue statements.'),
(3, 1, 3, 'Functions & Modular Code', 'Build reusable modular code with clean functions, parameters, and return values.', 'Define custom functions with def, handle positional and keyword arguments, understand variable scope, and import standard modules.'),
(4, 1, 4, 'Data Structures & Error Handling', 'Work proficiently with lists, tuples, dictionaries, sets, and handle runtime exceptions.', 'Master Python collections, indexing, slicing, dictionary lookups, list comprehensions, and try-except error management.'),

-- Skill 51: AI & Machine Learning (Stage 1 starts with Python for AI)
(5, 51, 1, 'Python Foundations for AI & Data', 'Build essential Python programming basics tailored for data science and AI workflows.', 'Learn Python syntax, variables, loops, functions, and libraries setup needed before training machine learning models.'),
(6, 51, 2, 'Data Analysis with NumPy & Pandas', 'Clean, transform, and analyze real-world datasets using arrays and DataFrames.', 'Master NumPy array math, Pandas CSV reading, filtering, grouping, handling missing values, and quick exploratory analysis.'),
(7, 51, 3, 'Machine Learning with Scikit-Learn', 'Train, evaluate, and compare classic supervised and unsupervised ML models.', 'Understand train-test splits, regression, classification, decision trees, accuracy metrics, and overfitting prevention.'),
(8, 51, 4, 'Neural Networks & AI Capstone', 'Grasp how neural networks learn and complete an end-to-end AI project.', 'Explore neurons, gradient descent, backpropagation intuition, model evaluation, and build a portfolio-ready ML capstone.'),

-- Skill 52: Prompt Engineering & AI Workflows
(9, 52, 1, 'How LLMs Work & Prompt Basics', 'Understand large language model fundamentals and write clear baseline prompts.', 'Learn tokens, context windows, hallucinations, and clear instruction framing for reliable AI responses.'),
(10, 52, 2, 'Structured Prompt Frameworks', 'Apply repeatable prompt patterns for consistent, high-quality outputs.', 'Practice role prompting, delimiters, few-shot examples, output formatting (JSON/tables), and iterative refinement.'),
(11, 52, 3, 'Advanced Reasoning & Evaluation', 'Guide AI models through multi-step tasks and critically verify answers.', 'Master chain-of-thought prompting, decomposition, edge-case checks, fact verification, and prompt testing workflows.'),
(12, 52, 4, 'AI Productivity & Workflow Capstone', 'Automate real study, writing, coding, and research workflows responsibly.', 'Design a reusable prompt library and build a practical AI-assisted workflow tailored to your chosen career field.'),

-- Skill 53: AI-Assisted UI/UX Prototyping
(13, 53, 1, 'UX Foundations & Figma Setup', 'Learn core UI/UX principles and navigate the Figma design workspace.', 'Understand visual hierarchy, contrast, usability basics, frames, shapes, alignment grids, and essential shortcuts.'),
(14, 53, 2, 'Wireframing & Layout Workflows', 'Translate user problems into clear wireframes and responsive layouts.', 'Build low-to-high-fidelity wireframes, user flows, responsive grids, and structured page mockups efficiently.'),
(15, 53, 3, 'Design Systems & Reusable UI', 'Create scalable component libraries with consistent colors and typography.', 'Organize color styles, text scales, reusable components, variants, and collaborative design system standards.'),
(16, 53, 4, 'Interactive Prototyping & Handoff', 'Build clickable prototypes and prepare clean specs for development.', 'Connect screens with interactive transitions, test usability flows, polish portfolio screens, and prepare developer handoff.'),

-- Skill 54: Business Intelligence & Power BI
(17, 54, 1, 'Power BI Basics & Data Loading', 'Set up Power BI Desktop and connect spreadsheets and business datasets.', 'Explore the Power BI interface, import Excel/CSV data, understand reports vs. dashboards, and build starter visuals.'),
(18, 54, 2, 'Data Cleaning & Data Modeling', 'Transform messy raw tables into clean, connected star-schema models.', 'Use Power Query to filter, split, merge, and fix data types, then create clean table relationships.'),
(19, 54, 3, 'DAX Formulas & Key Metrics', 'Calculate meaningful KPIs and business measures using DAX expressions.', 'Understand calculated columns vs. measures, core aggregations, filter context, and dynamic business metrics.'),
(20, 54, 4, 'Executive Dashboards & Capstone', 'Design interactive, decision-ready dashboards and present data insights.', 'Combine slicers, KPI cards, drill-through visuals, and clean layout hierarchy in an end-to-end BI project.'),

-- Skill 55: Digital Storytelling & Content Strategy
(21, 55, 1, 'Storytelling Foundations & Audience', 'Understand why stories hold attention and define a clear target audience.', 'Learn story hooks, emotional resonance, core message clarity, and framing ideas around real audience needs.'),
(22, 55, 2, 'Content Strategy & Scripting', 'Plan structured content ideas and write clear, engaging scripts.', 'Develop content pillars, simple problem-solution arcs, retention-focused intros, and conversational scripts.'),
(23, 55, 3, 'Delivery, Voice & Visual Impact', 'Present stories clearly through confident speaking and clean visuals.', 'Improve vocal pacing, body language, slide simplicity, and visual cues so audiences stay engaged throughout.'),
(24, 55, 4, 'Persuasive Campaigns & Portfolio', 'Synthesize strategy and storytelling into a cohesive presentation or pitch.', 'Deliver a compelling end-to-end talk, pitch deck, or content series ready for interviews, clients, or online portfolios.')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `goal` = VALUES(`goal`), `description` = VALUES(`description`);

-- ----------------------------------------------------------------------------
-- 5. SEED MILESTONE QUIZ QUESTIONS (For Python Milestones)
-- ----------------------------------------------------------------------------
INSERT INTO `milestone_quiz_questions` (`id`, `milestone_template_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `explanation`) VALUES
-- Milestone 1 Quiz Questions
(1, 1, 'Which Python function is used to output text to the console?', 'console.log()', 'print()', 'echo()', 'write()', 'B', 'The print() function is the standard built-in way to output values in Python.'),
(2, 1, 'What data type is the result of 5 / 2 in Python 3?', 'int', 'float', 'string', 'double', 'B', 'In Python 3, standard division always returns a floating-point number (2.5).'),
(3, 1, 'Which character starts a single-line comment in Python?', '//', '/*', '#', '--', 'C', 'Python uses the hash symbol (#) for single-line comments.'),

-- Milestone 2 Quiz Questions
(4, 2, 'Which Python keyword is used to test an alternative condition after an initial if statement?', 'elseif', 'elif', 'else if', 'when', 'B', 'Python uses the keyword "elif" for else-if conditional branches.'),
(5, 2, 'What does the break statement do inside a loop?', 'Pauses the loop for 1 second', 'Immediately terminates the enclosing loop', 'Skips to the next iteration', 'Restarts the loop from 0', 'B', 'The break statement immediately terminates the loop and jumps to the next line of code outside the loop.'),
(6, 2, 'What will range(3) produce when converted to a list?', '[0, 1, 2]', '[1, 2, 3]', '[0, 1, 2, 3]', '[3]', 'A', 'range(3) starts at 0 and stops before 3, yielding 0, 1, and 2.'),

-- Milestone 3 Quiz Questions
(7, 3, 'Which keyword is used to define a function in Python?', 'function', 'def', 'func', 'define', 'B', 'Python uses the "def" keyword to define user functions.'),
(8, 3, 'What keyword is used to send a value back from a function to the caller?', 'send', 'return', 'yield', 'output', 'B', 'The "return" statement exits a function and passes back the specified value.'),
(9, 3, 'What is the scope of a variable defined inside a function?', 'Global', 'Local to that function', 'Available across all imported files', 'Undefined', 'B', 'Variables defined within a function body are in local scope and cannot be accessed outside unless declared global.'),

-- Milestone 4 Quiz Questions
(10, 4, 'Which Python data structure is defined using curly braces with key-value pairs?', 'List', 'Tuple', 'Dictionary', 'Set', 'C', 'Dictionaries store mappings of key-value pairs inside curly braces {key: value}.'),
(11, 4, 'Which of the following data structures is immutable (cannot be modified after creation)?', 'List', 'Tuple', 'Dictionary', 'Set', 'B', 'Tuples are immutable sequences in Python; their elements cannot be reassigned once created.'),
(12, 4, 'Which block is used to catch and handle exceptions in Python?', 'try / catch', 'try / except', 'do / catch', 'guard / rescue', 'B', 'Python uses the try / except construct for exception handling.')
ON DUPLICATE KEY UPDATE `question_text` = VALUES(`question_text`);

-- ----------------------------------------------------------------------------
-- 6. SEED FINAL ASSESSMENT QUESTIONS (Python Programming)
-- ----------------------------------------------------------------------------
INSERT INTO `final_assessment_questions` (`id`, `skill_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `explanation`) VALUES
(1, 1, 'Which of the following collections in Python is ordered and immutable?', 'List', 'Tuple', 'Dictionary', 'Set', 'B', 'A tuple is an ordered, immutable collection.'),
(2, 1, 'What is the output of bool([]) in Python?', 'True', 'False', 'None', 'Error', 'B', 'An empty list in Python evaluates to False in a boolean context.'),
(3, 1, 'Which keyword is used to create an anonymous inline function in Python?', 'def', 'lambda', 'anonymous', 'inline', 'B', 'The "lambda" keyword defines small anonymous functions.'),
(4, 1, 'What keyword is used to handle exceptions in Python?', 'try / except', 'try / catch', 'do / catch', 'trap / handle', 'A', 'Python utilizes try / except blocks for error handling.'),
(5, 1, 'Which method removes and returns the last element of a Python list?', 'delete()', 'pop()', 'remove()', 'extract()', 'B', 'list.pop() removes and returns the last element by default.'),
(6, 1, 'What does the len() function return when passed a dictionary?', 'Number of values only', 'Number of keys (key-value pairs)', 'Total byte size', 'Always 0', 'B', 'len(dict) returns the count of key-value entries in the dictionary.'),
(7, 1, 'How do you open a file for reading in a safe manner that automatically closes it?', 'file.open()', 'with open(filename, "r") as f:', 'open(filename).read()', 'read(filename)', 'B', 'The "with" statement acts as a context manager that automatically closes the file upon block exit.'),
(8, 1, 'What will list(range(1, 6, 2)) evaluate to?', '[1, 2, 3, 4, 5]', '[1, 3, 5]', '[2, 4, 6]', '[1, 5]', 'B', 'range(1, 6, 2) starts at 1, steps by 2, and ends before 6, producing [1, 3, 5].'),
(9, 1, 'What operator is used for exponentiation (power) in Python?', '^', '**', '^^', 'pow', 'B', 'The double asterisk (**) operator performs exponentiation in Python.'),
(10, 1, 'What will be the output of type(10.0)?', '<class \'int\'>', '<class \'float\'>', '<class \'number\'>', '<class \'double\'>', 'B', 'Numbers with a decimal point are typed as float in Python.')
ON DUPLICATE KEY UPDATE `question_text` = VALUES(`question_text`);

-- ----------------------------------------------------------------------------
-- 7. SEED INITIAL USERS (Demo Learner & Administrator)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`) VALUES
-- Demo User (Password: Demo@123)
(1, 'Demo Learner', 'demo@skillcraft.com', '$2y$10$b5GyDAIfcX8bUPnCqfLd5O./0mINOtJwp0FuiZziZGPKH1h4HxXbC', 'user'),
-- Admin User (Password: Admin@123)
(2, 'SkillCraft Admin', 'admin@skillcraft.com', '$2y$10$SBcwFXQAytUWoR5lfCC4heuXGQxsJdMHVtidXacta1YwTvpWK91qO', 'admin')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `role` = VALUES(`role`), `password_hash` = VALUES(`password_hash`);

-- ----------------------------------------------------------------------------
-- 8. SEED DEMO USER JOURNEY & ROADMAP (Strictly for user_id = 1)
-- ----------------------------------------------------------------------------
INSERT INTO `user_skill_journeys` (`id`, `user_id`, `skill_id`, `source`, `current_level`, `status`, `selected_at`) VALUES
(1, 1, 1, 'manual', 'Beginner', 'active', NOW() - INTERVAL 5 DAY)
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`), `current_level` = VALUES(`current_level`);

INSERT INTO `roadmaps` (`id`, `user_skill_journey_id`, `title`, `overview`, `difficulty`, `generation_status`) VALUES
(1, 1, 'Python Programming Mastery Roadmap', 'Complete step-by-step roadmap from basic syntax to writing modular scripts and handling data structures.', 'Beginner', 'completed')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ----------------------------------------------------------------------------
-- 9. SEED DEMO USER ROADMAP MILESTONES (Milestones 1-2 completed, 3 current, 4 locked)
-- ----------------------------------------------------------------------------
INSERT INTO `roadmap_milestones` (`id`, `roadmap_id`, `milestone_template_id`, `sequence_no`, `title`, `goal`, `description`, `learning_tasks`, `status`, `completed_at`) VALUES
(1, 1, 1, 1, 'Python Basics & Syntax', 'Master fundamental syntax, variables, print output, and data types.', 'Learn environment setup, Python variables, integers, strings, floats, and basic arithmetic operators.', 'Install Python; Learn print() and comments; Declare variables and inspect types; Complete exercises', 'completed', NOW() - INTERVAL 4 DAY),
(2, 1, 2, 2, 'Control Flow & Loops', 'Gain ability to write branching decision logic and repetitive automated loops.', 'Master if-elif-else conditionals, boolean logic, for-loops, while-loops, break, and continue statements.', 'Practice if-elif-else; Write for-loops over range(); Build number guessing loop; Pass milestone quiz', 'completed', NOW() - INTERVAL 2 DAY),
(3, 1, 3, 3, 'Functions & Modular Code', 'Build reusable modular code with clean functions, parameters, and return values.', 'Define custom functions with def, handle positional and keyword arguments, understand variable scope, and import standard modules.', 'Define functions with parameters; Return calculated values; Import math and random modules; Write modular calculator', 'current', NULL),
(4, 1, 4, 4, 'Data Structures & Error Handling', 'Work proficiently with lists, tuples, dictionaries, sets, and handle runtime exceptions.', 'Master Python collections, indexing, slicing, dictionary lookups, list comprehensions, and try-except error management.', 'Manipulate lists and tuples; Build dictionary mappings; Handle ZeroDivisionError with try/except; Final project', 'locked', NULL)
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

-- ----------------------------------------------------------------------------
-- 10. SEED DEMO USER QUIZ ATTEMPTS (Milestones 1 & 2)
-- ----------------------------------------------------------------------------
INSERT INTO `milestone_quiz_attempts` (`id`, `user_id`, `roadmap_milestone_id`, `score`, `percentage`, `passed`, `attempt_number`, `attempted_at`) VALUES
(1, 1, 1, 3, 100.00, 1, 1, NOW() - INTERVAL 4 DAY),
(2, 1, 2, 1, 33.33, 0, 1, NOW() - INTERVAL 3 DAY),
(3, 1, 2, 3, 100.00, 1, 2, NOW() - INTERVAL 2 DAY)
ON DUPLICATE KEY UPDATE `score` = VALUES(`score`), `passed` = VALUES(`passed`);

-- ----------------------------------------------------------------------------
-- 11. SEED DEMO USER FINAL ASSESSMENT ATTEMPT & CERTIFICATE
-- ----------------------------------------------------------------------------
INSERT INTO `final_assessment_attempts` (`id`, `user_id`, `user_skill_journey_id`, `score`, `percentage`, `passed`, `attempt_number`, `attempted_at`) VALUES
(1, 1, 1, 9, 90.00, 1, 1, NOW() - INTERVAL 1 DAY)
ON DUPLICATE KEY UPDATE `score` = VALUES(`score`), `passed` = VALUES(`passed`);

INSERT INTO `certificates` (`id`, `certificate_id`, `user_id`, `skill_id`, `user_skill_journey_id`, `final_assessment_attempt_id`, `score`, `issue_date`) VALUES
(1, 'PSDP-2026-0001', 1, 1, 1, 1, 90.00, CURRENT_DATE)
ON DUPLICATE KEY UPDATE `certificate_id` = VALUES(`certificate_id`);

-- ----------------------------------------------------------------------------
-- 12. SEED DEMO USER LEARNING MOMENTUM ACTIVITY
-- ----------------------------------------------------------------------------
INSERT INTO `learning_activity` (`id`, `user_id`, `activity_type`, `related_id`, `activity_date`) VALUES
(1, 1, 'milestone_passed', 1, CURRENT_DATE - INTERVAL 4 DAY),
(2, 1, 'quiz_attempt', 2, CURRENT_DATE - INTERVAL 3 DAY),
(3, 1, 'milestone_passed', 2, CURRENT_DATE - INTERVAL 2 DAY),
(4, 1, 'assessment_completed', 1, CURRENT_DATE - INTERVAL 1 DAY),
(5, 1, 'certificate_earned', 1, CURRENT_DATE)
ON DUPLICATE KEY UPDATE `activity_type` = VALUES(`activity_type`);

