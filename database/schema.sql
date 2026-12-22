-- ============================================================================
-- SKILLCRAFT: PERSONAL SKILL DEVELOPMENT PLATFORM
-- DATABASE SCHEMA
-- Compatible with MySQL 8.x / MariaDB (XAMPP Default)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `psdp_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `psdp_db`;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE
-- Stores student / user account credentials and profile info
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. SKILL CATEGORIES TABLE
-- Stores broad categories (Technical, Design, Communication, etc.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `skill_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `icon` VARCHAR(50) DEFAULT 'fa-folder',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. SKILLS TABLE
-- Stores individual skills belonging to a category
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `skills` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `difficulty` ENUM('Beginner', 'Intermediate', 'Advanced', 'All Levels') DEFAULT 'Beginner',
    `is_trending` TINYINT(1) NOT NULL DEFAULT 0,
    `included_skills` VARCHAR(255) NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `skill_categories`(`id`) ON DELETE CASCADE,
    INDEX `idx_skills_category` (`category_id`),
    INDEX `idx_skills_trending` (`is_trending`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. ASSESSMENT QUESTIONS TABLE
-- Category-specific knowledge rating questions (1-5 scale) mapped to a skill
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessment_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    `question_text` TEXT NOT NULL,
    `option_1` VARCHAR(150) DEFAULT 'Don\'t know this',
    `option_2` VARCHAR(150) DEFAULT 'Know a little',
    `option_3` VARCHAR(150) DEFAULT 'Basic understanding',
    `option_4` VARCHAR(150) DEFAULT 'Good understanding',
    `option_5` VARCHAR(150) DEFAULT 'Strong understanding',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `skill_categories`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
    INDEX `idx_questions_category` (`category_id`),
    INDEX `idx_questions_skill` (`skill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. ASSESSMENT ATTEMPTS TABLE
-- Logs when a user attempts a category skill assessment
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessment_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `started_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL,
    `status` ENUM('in_progress', 'completed') DEFAULT 'completed',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `skill_categories`(`id`) ON DELETE CASCADE,
    INDEX `idx_attempts_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. ASSESSMENT ANSWERS TABLE
-- Records the 1-5 rating answer for each question in an attempt
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessment_answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `assessment_attempt_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `score_value` TINYINT NOT NULL COMMENT '1 to 5 knowledge rating',
    FOREIGN KEY (`assessment_attempt_id`) REFERENCES `assessment_attempts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_id`) REFERENCES `assessment_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. SKILL RECOMMENDATIONS TABLE
-- Stores the calculated average scores and top-5 recommendations
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `skill_recommendations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `assessment_attempt_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    `score` DECIMAL(3, 2) NOT NULL,
    `recommendation_rank` TINYINT NOT NULL COMMENT '1 to 5',
    FOREIGN KEY (`assessment_attempt_id`) REFERENCES `assessment_attempts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. USER SKILL JOURNEYS TABLE
-- One active skill journey per user at a time
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_skill_journeys` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    `source` ENUM('assessment', 'manual') NOT NULL,
    `current_level` ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
    `status` ENUM('active', 'completed', 'abandoned') DEFAULT 'active',
    `selected_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
    INDEX `idx_journeys_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. ROADMAPS TABLE
-- Stores roadmap metadata generated for an active journey
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roadmaps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_skill_journey_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `overview` TEXT NULL,
    `difficulty` VARCHAR(50) DEFAULT 'Beginner',
    `generation_status` ENUM('pending', 'completed', 'failed', 'ai_generated', 'template_fallback') DEFAULT 'completed',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL,
    FOREIGN KEY (`user_skill_journey_id`) REFERENCES `user_skill_journeys`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. MILESTONE TEMPLATES TABLE
-- Predefined structure for each skill to bind AI descriptions to real quizzes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `milestone_templates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `skill_id` INT NOT NULL,
    `sequence_no` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `goal` TEXT NOT NULL,
    `description` TEXT NOT NULL,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
    INDEX `idx_milestones_skill` (`skill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. ROADMAP MILESTONES TABLE
-- The actual milestones of a user's generated roadmap
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roadmap_milestones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `roadmap_id` INT NOT NULL,
    `milestone_template_id` INT NOT NULL,
    `sequence_no` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `goal` TEXT NOT NULL,
    `description` TEXT NOT NULL,
    `learning_tasks` TEXT NULL COMMENT 'JSON array or bullet points of tasks',
    `status` ENUM('locked', 'current', 'completed') DEFAULT 'locked',
    `completed_at` DATETIME NULL,
    FOREIGN KEY (`roadmap_id`) REFERENCES `roadmaps`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`milestone_template_id`) REFERENCES `milestone_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. ROADMAP RESOURCES TABLE
-- Curated learning resources suggested by Gemini AI for each milestone
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roadmap_resources` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `roadmap_milestone_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `resource_type` ENUM('article', 'video', 'documentation', 'course') DEFAULT 'article',
    `url` VARCHAR(500) NOT NULL,
    `description` TEXT NULL,
    FOREIGN KEY (`roadmap_milestone_id`) REFERENCES `roadmap_milestones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. MILESTONE QUIZ QUESTIONS TABLE
-- Predefined database-driven MCQ questions tied to milestone templates
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `milestone_quiz_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `milestone_template_id` INT NOT NULL,
    `question_text` TEXT NOT NULL,
    `option_a` VARCHAR(255) NOT NULL,
    `option_b` VARCHAR(255) NOT NULL,
    `option_c` VARCHAR(255) NOT NULL,
    `option_d` VARCHAR(255) NOT NULL,
    `correct_answer` ENUM('A', 'B', 'C', 'D') NOT NULL,
    `explanation` TEXT NULL,
    FOREIGN KEY (`milestone_template_id`) REFERENCES `milestone_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. MILESTONE QUIZ ATTEMPTS TABLE
-- Tracks quiz attempts, scores, and pass/fail status (Pass >= 70%)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `milestone_quiz_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `roadmap_milestone_id` INT NOT NULL,
    `score` INT NOT NULL COMMENT 'Number of correct questions',
    `percentage` DECIMAL(5, 2) NOT NULL,
    `passed` TINYINT(1) DEFAULT 0,
    `attempt_number` INT DEFAULT 1,
    `attempted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`roadmap_milestone_id`) REFERENCES `roadmap_milestones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. MILESTONE QUIZ ANSWERS TABLE
-- Detailed user answers for every quiz attempt
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `milestone_quiz_answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `attempt_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `selected_answer` ENUM('A', 'B', 'C', 'D') NOT NULL,
    `is_correct` TINYINT(1) NOT NULL,
    FOREIGN KEY (`attempt_id`) REFERENCES `milestone_quiz_attempts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_id`) REFERENCES `milestone_quiz_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. FINAL ASSESSMENT QUESTIONS TABLE
-- Comprehensive skill-level MCQs for the final competency exam
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `final_assessment_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `skill_id` INT NOT NULL,
    `question_text` TEXT NOT NULL,
    `option_a` VARCHAR(255) NOT NULL,
    `option_b` VARCHAR(255) NOT NULL,
    `option_c` VARCHAR(255) NOT NULL,
    `option_d` VARCHAR(255) NOT NULL,
    `correct_answer` ENUM('A', 'B', 'C', 'D') NOT NULL,
    `explanation` TEXT NULL,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. FINAL ASSESSMENT ATTEMPTS TABLE
-- Logs final assessment attempts and outcomes (Pass >= 70%)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `final_assessment_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `user_skill_journey_id` INT NOT NULL,
    `score` INT NOT NULL,
    `percentage` DECIMAL(5, 2) NOT NULL,
    `passed` TINYINT(1) DEFAULT 0,
    `attempt_number` INT DEFAULT 1,
    `attempted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_skill_journey_id`) REFERENCES `user_skill_journeys`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. FINAL ASSESSMENT ANSWERS TABLE
-- User answers for the final assessment attempt
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `final_assessment_answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `attempt_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `selected_answer` ENUM('A', 'B', 'C', 'D') NOT NULL,
    `is_correct` TINYINT(1) NOT NULL,
    FOREIGN KEY (`attempt_id`) REFERENCES `final_assessment_attempts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_id`) REFERENCES `final_assessment_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. CERTIFICATES TABLE
-- Stores issued verified credentials with unique certificate IDs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `certificate_id` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    `user_skill_journey_id` INT NOT NULL,
    `final_assessment_attempt_id` INT NOT NULL,
    `score` DECIMAL(5, 2) NOT NULL,
    `issue_date` DATE NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_skill_journey_id`) REFERENCES `user_skill_journeys`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`final_assessment_attempt_id`) REFERENCES `final_assessment_attempts`(`id`) ON DELETE CASCADE,
    INDEX `idx_cert_id` (`certificate_id`),
    INDEX `idx_cert_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 20. LEARNING ACTIVITY TABLE
-- Records daily activity for calculating learning momentum streaks
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `learning_activity` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `activity_type` VARCHAR(50) NOT NULL COMMENT 'milestone_passed, quiz_completed, etc.',
    `related_id` INT NULL,
    `activity_date` DATE NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_user_date` (`user_id`, `activity_date`),
    INDEX `idx_activity_user_date` (`user_id`, `activity_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
