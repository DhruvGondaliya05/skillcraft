# SkillCraft — Personal Skill Development Platform

<div align="center">

**An AI-powered, diagnostic-driven learning and competency verification platform built with PHP 8, MySQL, Google Gemini REST API, and Chart.js.**

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%20InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Google Gemini](https://img.shields.io/badge/Google%20Gemini-AI%20Roadmaps-4285F4?style=for-the-badge&logo=google&logoColor=white)](https://ai.google.dev/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Chart.js](https://img.shields.io/badge/Chart.js-Telemetry-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)](https://www.chartjs.org/)

</div>

---

## Overview

**SkillCraft** solves the biggest problems of self-directed online learning — *"tutorial hell"*, one-size-fits-all playlists, and unverified completion certificates — by guiding learners through an empirical, structured mastery pipeline:

1. **Measure Knowledge Gaps:** Evaluates current proficiency via a 1–5 Likert diagnostic assessment and calculates an empirical **Skill Gap Index** (`5.0 - avg_score`) to rank personalized skill recommendations.
2. **Synthesize Custom AI Roadmaps:** Sends selected skill and baseline tier (`Beginner` / `Intermediate` / `Advanced`) to the **Google Gemini API** (with automatic curated fallback templates) to construct a 4-stage sequential curriculum.
3. **Learn & Practice With Curated Resources:** Unlocks stage-by-stage learning workspaces with actionable checklists, embedded YouTube masterclasses, official documentation links, and printable PDF study guides.
4. **Enforce Competency With 70% Mastery Gates:** Requires passing each milestone MCQ evaluation (`>= 70%`) before unlocking the next stage.
5. **Certify & Publicly Verify:** Culminates in a 20-question final capstone exam that issues a unique credential ID (`PSDP-YYYY-XXXX`), printable diploma, and login-free third-party verification ledger.

---

## Core Framework & Application Screenshots

### Adaptive 6-Phase Learning Framework
![SkillCraft 6-Phase Adaptive Framework](docs/screenshots/framework.png)

### 1. Diagnostic Skill Gap Recommendations (`assessment-result.php`)
Calculates skill gaps from diagnostic responses, highlights priority tracks (`Rank #1`–`#3`), and lets learners pick a starting proficiency level or browse all **50 skills across 5 career domains**.

![Diagnostic Skill Recommendations](docs/screenshots/recommendations.png)

### 2. Interactive 4-Stage Milestone Roadmap (`roadmap.php` / `dashboard.php`)
Sequential milestone progression where Stage 2 unlocks only after scoring `>= 70%` in Stage 1, accompanied by PDF study guide export and certification readiness tracking.

![4-Stage Interactive Roadmap](docs/screenshots/roadmap.png)

### 3. Unified Telemetry Dashboard & Analytics (`dashboard.php`)
Real-time track progress, average quiz scores, 7-day learning momentum streak tracker, competency tier, and milestone quick-jump controls.

![Real-Time Telemetry Dashboard](docs/screenshots/dashboard.png)

### 4. Printable Verified Certificate & Public Portal (`certificate.php`, `verify.php`)
Automated diploma generation with distinction honors tiers (Bronze / Silver / Gold) and a login-free public credential verification registry (`verify.php?id=PSDP-2026-0001`).

![Verified Certificate of Completion](docs/screenshots/certificate.png)

---

## Key Features & Engineering Highlights

- **50 Curated Skills Across 5 Career Domains:** *Technical & Programming*, *Design & Creative*, *Communication & Language*, *Business & Management*, and *Productivity & Career* (10 skills per domain).
- **20 Normalized MySQL InnoDB Tables:** Enforces strict referential integrity using primary keys, indexes, and `ON DELETE CASCADE` constraints across users, active skill journeys (`user_skill_journeys`), roadmaps, milestones, quizzes, learning streaks, and certificates.
- **Fault-Tolerant Gemini REST Engine (`includes/gemini.php`):** Native PHP `cURL` REST integration with strict JSON response parsing and a pre-seeded multi-stage fallback curriculum engine (`getFallbackRoadmap`, fallback quiz & capstone generators) so the platform works smoothly even offline or under rate limits.
- **Security Best Practices:**
  - **SQL Injection Protection:** 100% PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).
  - **Password & Session Security:** `password_hash()` with `PASSWORD_BCRYPT`, `password_verify()`, `session_regenerate_id(true)` on login to mitigate session fixation, and page-level access guards (`requireLogin()`, `requireAdmin()`).
  - **Privacy-Preserving Admin Analytics (`admin.php`):** Displays aggregated enrollment trends and popularity charts with zero exposure of individual learner passwords or private assessment answers.
  - **Environment Variable Config:** Keeps API keys and database credentials out of source control via `.env` / server environment variables.
- **Built-In Demo Sandbox Controller (`includes/demo-controller.php`):** Includes 1-click *Demo Learner* and *Admin Portal* access on `login.php` plus a floating Demo Mode bar to instantly jump between Discovery, In-Progress, Exam Ready, and Certified states.

---

## Architecture & System Diagrams

All system design and UML diagrams are included interactively in HTML/SVG format inside [`diagrams/`](diagrams/):

| Diagram | Description | File |
| :--- | :--- | :--- |
| **System Workflow** | End-to-end learner flow from onboarding to certification | [diagram_workflow.html](diagrams/diagram_workflow.html) |
| **ER Diagram** | Entity-Relationship model across the 20 MySQL tables | [diagram_er.html](diagrams/diagram_er.html) |
| **Use Case Diagram** | Learner, Administrator & Public Verifier interactions | [diagram_usecase.html](diagrams/diagram_usecase.html) |
| **Class Diagram** | Domain models, controllers & relationships | [diagram_class.html](diagrams/diagram_class.html) |
| **Activity Diagram** | Diagnostic evaluation, study, 70% gate & exam loop | [diagram_activity.html](diagrams/diagram_activity.html) |
| **DFD (Level 0 & 1)** | Context and core process data flows | [diagram_dfd.html](diagrams/diagram_dfd.html) |
| **DFD (Level 2)** | Decomposed sub-processes (Auth, Assessment, AI, Quiz, Cert) | [diagram_dfd_level2.html](diagrams/diagram_dfd_level2.html) |
| **Gantt Chart** | 12-week semester development schedule | [gantt_chart.html](diagrams/gantt_chart.html) |

---

## Project Structure

```text
skillcraft/
├── assets/
│   ├── css/style.css            # Custom light/dark responsive theme & neo-tactile UI styles
│   └── js/app.js                # Client interactions & UI helpers
├── database/
│   ├── schema.sql               # 20 normalized InnoDB tables with foreign key cascades
│   └── seed.sql                 # Starter accounts, 5 domains, 50 skills, questions & quizzes
├── diagrams/                    # Interactive UML, ER, DFD & Gantt HTML diagrams
├── docs/screenshots/            # Application UI captures for documentation
├── includes/
│   ├── auth.php                 # Session guards, RBAC & flash helpers
│   ├── config.php               # Zero-dependency .env / environment variable loader
│   ├── db.php                   # PDO MySQL connection handler (with optional SSL CA)
│   ├── demo-controller.php      # 1-click state switcher for demo@skillcraft.com
│   ├── footer.php               # Footer & global AI Synthesizer loading modal
│   ├── gemini.php               # Google Gemini REST integration + fallback generators
│   └── header.php               # Navigation bar & theme switcher
├── setup.php                    # Browser-based 1-click database schema & seed installer
├── index.php                    # Landing page & 50-skill curriculum showcase
├── login.php / register.php     # Authentication + 1-click Quick Demo Access
├── dashboard.php                # Unified Learning Hub (Overview, Roadmap, Chart.js Analytics)
├── choose-skill.php             # Dual-path gateway (Diagnostic Discovery vs. Manual Catalog)
├── discover-skill.php           # Category selector for diagnostic testing
├── assessment.php               # 10-question Likert evaluation (1–5 scale)
├── assessment-result.php        # Skill Gap ranking & starting proficiency selection
├── manual-select.php            # Live-searchable 50-skill catalog
├── enroll-skill.php             # Journey creation & AI roadmap trigger
├── milestone.php                # Stage learning workspace, tasks, video embeds & study guide
├── quiz.php                     # Milestone quiz engine with 70% progression threshold
├── final-assessment.php         # 20-question capstone certification exam
├── achievements.php / certificate.php  # Honors portfolio & printable certificate
├── verify.php                   # Login-free public credential verification portal
├── profile.php / admin.php      # Learner profile & privacy-preserving admin dashboard
└── .env.example                 # Environment variable template
```

---

## Quick Local Setup (XAMPP / Apache + MySQL)

1. **Clone the repository** into your web server root (e.g., `htdocs/skillcraft`):
   ```bash
   git clone https://github.com/DhruvGondaliya05/skillcraft.git
   cd skillcraft
   ```
2. **Configure environment variables:**
   Copy `.env.example` to `.env` and fill in your local MySQL settings and optional Google Gemini API key (get one free from [Google AI Studio](https://aistudio.google.com/)):
   ```env
   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=psdp_db
   DB_USER=root
   DB_PASS=
   GEMINI_API_KEY=your_gemini_api_key_here
   GEMINI_MODEL=gemini-3.1-flash-lite
   ```
   *(If `GEMINI_API_KEY` is omitted or left at placeholder, the platform automatically runs using its curated local roadmap & quiz templates.)*
3. **Start Apache & MySQL** in XAMPP Control Panel (`PHP 8.0+` with `pdo_mysql` and `curl` extensions enabled).
4. **Initialize the Database in 1 Click:**
   Open `http://localhost/skillcraft/setup.php` in your browser and click **Initialize Database Now**. This creates `psdp_db`, all 20 InnoDB tables, and starter seed data.
5. **Explore the Platform:**
   - Open `http://localhost/skillcraft/login.php` and use **Quick Demo Access** (`Demo Learner` or `Admin Portal`), or register a new student account.
   - Open `http://localhost/skillcraft/verify.php?id=PSDP-2026-0001` to test the public credential verifier directly.

### Seeded Demo Accounts
| Role | Email | Password | Capabilities |
| :--- | :--- | :--- | :--- |
| **Demo Learner** | `demo@skillcraft.com` | `Demo@123` | Active track + floating Demo Sandbox toolbar |
| **Administrator** | `admin@skillcraft.com` | `Admin@123` | Anonymized enrollment trends & platform metrics |

---

## Development Team

Developed as a 5th Semester Diploma Computer Engineering Minor Project (**DI05000341**) at **Tapi Diploma Engineering College, Surat** (Group ID: `647_07_24_G04`), under the guidance of **Mrs. Shivani T. Patel**.

- **Dhruv Gondaliya** (`246470307029`)
- **Pranshu Gajera** (`246470307026`)
- **Vansh Ghelani** (`246470307028`)
- **Jaivik Katrodiya** (`246470307040`)

