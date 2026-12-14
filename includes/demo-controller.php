<?php
/**
 * Demo State Controller - includes/demo-controller.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Provides sandbox state management exclusively for the seeded demo account (demo@skillcraft.com).
 */

if (!function_exists('isDemoAccount')) {
    function isDemoAccount() {
        return (isset($_SESSION['user_email']) && $_SESSION['user_email'] === 'demo@skillcraft.com');
    }
}

/**
 * Ensures demo user (user_id = 1) has a valid Python journey, roadmap, and 4 milestones
 * 
 * @param PDO $pdo
 * @param int $uid
 * @return array Array containing ['journey_id' => int, 'roadmap_id' => int]
 */
function ensureDemoPythonJourney($pdo, $uid = 1) {
    // 1. Find or create Python journey
    $stmt = $pdo->prepare("SELECT id FROM user_skill_journeys WHERE user_id = :uid AND skill_id = 1 LIMIT 1");
    $stmt->execute([':uid' => $uid]);
    $journeyId = $stmt->fetchColumn();

    if (!$journeyId) {
        $ins = $pdo->prepare("INSERT INTO user_skill_journeys (user_id, skill_id, source, current_level, status, selected_at) VALUES (:uid, 1, 'manual', 'Beginner', 'active', NOW() - INTERVAL 5 DAY)");
        $ins->execute([':uid' => $uid]);
        $journeyId = $pdo->lastInsertId();
    }

    // 2. Find or create roadmap
    $stmt = $pdo->prepare("SELECT id FROM roadmaps WHERE user_skill_journey_id = :jid LIMIT 1");
    $stmt->execute([':jid' => $journeyId]);
    $roadmapId = $stmt->fetchColumn();

    if (!$roadmapId) {
        $insR = $pdo->prepare("INSERT INTO roadmaps (user_skill_journey_id, title, overview, difficulty, generation_status, created_at) VALUES (:jid, 'Python Programming Mastery Roadmap', 'Complete step-by-step roadmap from basic syntax to writing modular scripts and handling data structures.', 'Beginner', 'completed', NOW() - INTERVAL 5 DAY)");
        $insR->execute([':jid' => $journeyId]);
        $roadmapId = $pdo->lastInsertId();
    }

    // 3. Ensure 4 milestones exist
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM roadmap_milestones WHERE roadmap_id = :rid");
    $stmt->execute([':rid' => $roadmapId]);
    if ((int)$stmt->fetchColumn() < 4) {
        $pdo->prepare("DELETE FROM roadmap_milestones WHERE roadmap_id = :rid")->execute([':rid' => $roadmapId]);
        $pdo->exec("INSERT INTO roadmap_milestones (roadmap_id, milestone_template_id, sequence_no, title, goal, description, learning_tasks, status, completed_at) VALUES 
        ($roadmapId, 1, 1, 'Python Basics & Syntax', 'Master fundamental syntax, variables, print output, and data types.', 'Learn environment setup, Python variables, integers, strings, floats, and basic arithmetic operators.', 'Install Python; Learn print() and comments; Declare variables and inspect types; Complete exercises', 'completed', NOW() - INTERVAL 4 DAY),
        ($roadmapId, 2, 2, 'Control Flow & Loops', 'Gain ability to write branching decision logic and repetitive automated loops.', 'Master if-elif-else conditionals, boolean logic, for-loops, while-loops, break, and continue statements.', 'Practice if-elif-else; Write for-loops over range(); Build number guessing loop; Pass milestone quiz', 'completed', NOW() - INTERVAL 2 DAY),
        ($roadmapId, 3, 3, 'Functions & Modular Code', 'Build reusable modular code with clean functions, parameters, and return values.', 'Define custom functions with def, handle positional and keyword arguments, understand variable scope, and import standard modules.', 'Define functions with parameters; Return calculated values; Import math and random modules; Write modular calculator', 'current', NULL),
        ($roadmapId, 4, 4, 'Data Structures & Error Handling', 'Work proficiently with lists, tuples, dictionaries, sets, and handle runtime exceptions.', 'Master Python collections, indexing, slicing, dictionary lookups, list comprehensions, and try-except error management.', 'Manipulate lists and tuples; Build dictionary mappings; Handle ZeroDivisionError with try/except; Final project', 'locked', NULL)");
    }

    return ['journey_id' => (int)$journeyId, 'roadmap_id' => (int)$roadmapId];
}

/**
 * Safely redirects the browser using header() if output hasn't started, or JS fallback
 */
function safeDemoRedirect($targetUrl) {
    if (!headers_sent()) {
        header('Location: ' . $targetUrl);
        exit;
    } else {
        echo '<script>window.location.href=' . json_encode($targetUrl) . ';</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($targetUrl) . '"></noscript>';
        exit;
    }
}

// Handle Demo State Transition Requests
if (isDemoAccount() && isset($_GET['demo_state'])) {
    require_once __DIR__ . '/db.php';
    $pdo = getDbConnection();
    $demoUid = (int)($_SESSION['user_id'] ?? 1);
    $targetState = trim($_GET['demo_state']);

    try {
        switch ($targetState) {
            case 'discovery':
                // 1. Mark existing journeys as dropped so discovery/assessment is open
                $pdo->prepare("UPDATE user_skill_journeys SET status = 'dropped' WHERE user_id = :uid")
                    ->execute([':uid' => $demoUid]);
                setFlashMessage('success', 'Demo Sandbox: Switched to Skill Discovery State. Diagnostic assessment unlocked!');
                safeDemoRedirect('assessment.php');
                break;

            case 'midway':
                // 2. Set Python as active journey with Milestones 1 & 2 done, 3 current, 4 locked
                $data = ensureDemoPythonJourney($pdo, $demoUid);
                $jid = $data['journey_id'];
                $rid = $data['roadmap_id'];

                $pdo->prepare("UPDATE user_skill_journeys SET status = 'dropped' WHERE user_id = :uid AND id != :jid")
                    ->execute([':uid' => $demoUid, ':jid' => $jid]);
                $pdo->prepare("UPDATE user_skill_journeys SET status = 'active' WHERE id = :jid")
                    ->execute([':jid' => $jid]);

                $pdo->prepare("UPDATE roadmap_milestones SET status = 'completed', completed_at = NOW() WHERE roadmap_id = :rid AND sequence_no IN (1, 2)")
                    ->execute([':rid' => $rid]);
                $pdo->prepare("UPDATE roadmap_milestones SET status = 'current', completed_at = NULL WHERE roadmap_id = :rid AND sequence_no = 3")
                    ->execute([':rid' => $rid]);
                $pdo->prepare("UPDATE roadmap_milestones SET status = 'locked', completed_at = NULL WHERE roadmap_id = :rid AND sequence_no = 4")
                    ->execute([':rid' => $rid]);

                setFlashMessage('success', 'Demo Sandbox: Switched to Active Learning State. Milestones 1 & 2 completed, 3 active.');
                safeDemoRedirect('dashboard.php?tab=roadmap');
                break;

            case 'exam_ready':
                // 3. Set Python as active journey with all 4 milestones completed
                $data = ensureDemoPythonJourney($pdo, $demoUid);
                $jid = $data['journey_id'];
                $rid = $data['roadmap_id'];

                $pdo->prepare("UPDATE user_skill_journeys SET status = 'dropped' WHERE user_id = :uid AND id != :jid")
                    ->execute([':uid' => $demoUid, ':jid' => $jid]);
                $pdo->prepare("UPDATE user_skill_journeys SET status = 'active' WHERE id = :jid")
                    ->execute([':jid' => $jid]);

                $pdo->prepare("UPDATE roadmap_milestones SET status = 'completed', completed_at = NOW() WHERE roadmap_id = :rid")
                    ->execute([':rid' => $rid]);

                setFlashMessage('success', 'Demo Sandbox: Switched to Exam-Ready State. All 4 milestones completed! Final assessment unlocked.');
                safeDemoRedirect('dashboard.php?tab=roadmap');
                break;

            case 'certified':
                // 4. Set Python as completed and ensure certificate PSDP-2026-0001 is active
                $data = ensureDemoPythonJourney($pdo, $demoUid);
                $jid = $data['journey_id'];
                $rid = $data['roadmap_id'];

                $pdo->prepare("UPDATE user_skill_journeys SET status = 'completed', completed_at = NOW() WHERE id = :jid")
                    ->execute([':jid' => $jid]);
                $pdo->prepare("UPDATE roadmap_milestones SET status = 'completed', completed_at = NOW() WHERE roadmap_id = :rid")
                    ->execute([':rid' => $rid]);

                // Ensure final assessment attempt exists
                $chkFat = $pdo->prepare("SELECT id FROM final_assessment_attempts WHERE user_id = :uid AND user_skill_journey_id = :jid ORDER BY id DESC LIMIT 1");
                $chkFat->execute([':uid' => $demoUid, ':jid' => $jid]);
                $fatId = $chkFat->fetchColumn();

                if (!$fatId) {
                    $pdo->prepare("INSERT INTO final_assessment_attempts (user_id, user_skill_journey_id, score, percentage, passed, attempt_number) VALUES (:uid, :jid, 9, 90.00, 1, 1)")
                        ->execute([':uid' => $demoUid, ':jid' => $jid]);
                    $fatId = $pdo->lastInsertId();
                }

                // Ensure PSDP-2026-0001 exists in database
                $chkCert = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE certificate_id = 'PSDP-2026-0001'");
                $chkCert->execute();
                if ((int)$chkCert->fetchColumn() === 0) {
                    $pdo->prepare("INSERT INTO certificates (certificate_id, user_id, skill_id, user_skill_journey_id, final_assessment_attempt_id, score, issue_date) VALUES ('PSDP-2026-0001', :uid, 1, :jid, :fatId, 90.00, CURRENT_DATE)")
                        ->execute([':uid' => $demoUid, ':jid' => $jid, ':fatId' => $fatId]);
                } else {
                    $pdo->prepare("UPDATE certificates SET user_id = :uid, user_skill_journey_id = :jid WHERE certificate_id = 'PSDP-2026-0001'")
                        ->execute([':uid' => $demoUid, ':jid' => $jid]);
                }

                setFlashMessage('success', 'Demo Sandbox: Switched to Certified Scholar State. Certificate PSDP-2026-0001 ready!');
                safeDemoRedirect('certificate.php?id=PSDP-2026-0001');
                break;

            case 'reset':
                // 5. Clean reset to baseline state (Python active, M1-M2 done, M3 current, M4 locked)
                $data = ensureDemoPythonJourney($pdo, $demoUid);
                $jid = $data['journey_id'];
                $rid = $data['roadmap_id'];

                $pdo->prepare("UPDATE user_skill_journeys SET status = 'dropped' WHERE user_id = :uid AND id != :jid")
                    ->execute([':uid' => $demoUid, ':jid' => $jid]);
                $pdo->prepare("UPDATE user_skill_journeys SET status = 'active' WHERE id = :jid")
                    ->execute([':jid' => $jid]);

                $pdo->prepare("UPDATE roadmap_milestones SET status = 'completed', completed_at = NOW() WHERE roadmap_id = :rid AND sequence_no IN (1, 2)")
                    ->execute([':rid' => $rid]);
                $pdo->prepare("UPDATE roadmap_milestones SET status = 'current', completed_at = NULL WHERE roadmap_id = :rid AND sequence_no = 3")
                    ->execute([':rid' => $rid]);
                $pdo->prepare("UPDATE roadmap_milestones SET status = 'locked', completed_at = NULL WHERE roadmap_id = :rid AND sequence_no = 4")
                    ->execute([':rid' => $rid]);

                setFlashMessage('success', 'Demo Sandbox: Reset to default baseline state.');
                safeDemoRedirect('dashboard.php');
                break;
        }
    } catch (PDOException $e) {
        setFlashMessage('error', 'Demo transition error: ' . $e->getMessage());
        safeDemoRedirect('dashboard.php');
    }
}

/**
 * Renders a discreet floating Demo Controller bar when logged in as demo@skillcraft.com
 */
function renderDemoToolbar() {
    if (!isDemoAccount()) {
        return;
    }
    ?>
    <!-- Discreet Floating Demo Sandbox Controller (Visible ONLY for demo@skillcraft.com) -->
    <div class="demo-controller-floating" id="demoControllerBar">
        <div class="demo-controller-inner">
            <div class="demo-controller-badge" onclick="toggleDemoBarCollapse()" style="cursor: pointer;" title="Toggle Toolbar">
                <i class="fa-solid fa-bolt text-warning"></i>
                <span class="d-none d-sm-inline fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Demo Mode</span>
            </div>
            <div class="demo-controller-actions" id="demoActionsContainer">
                <a href="?demo_state=discovery" class="btn btn-demo-action" title="1. Skill Discovery & Diagnostic Assessment">
                    <i class="fa-solid fa-compass"></i>
                    <span class="d-none d-md-inline">1. Discovery</span>
                </a>
                <a href="?demo_state=midway" class="btn btn-demo-action" title="2. Active Learning: Milestones 1-2 Done, 3 Active">
                    <i class="fa-solid fa-bars-progress"></i>
                    <span class="d-none d-md-inline">2. In-Progress</span>
                </a>
                <a href="?demo_state=exam_ready" class="btn btn-demo-action" title="3. All 4 Milestones Done: Final Exam Unlocked">
                    <i class="fa-solid fa-flag-checkered"></i>
                    <span class="d-none d-md-inline">3. Exam Ready</span>
                </a>
                <a href="?demo_state=certified" class="btn btn-demo-action" title="4. Completed Track with Verifiable Certificate">
                    <i class="fa-solid fa-award"></i>
                    <span class="d-none d-md-inline">4. Certified</span>
                </a>
                <a href="?demo_state=reset" class="btn btn-demo-action btn-demo-reset" title="Reset Demo Data to Default">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </div>
            <button type="button" class="btn btn-demo-action btn-demo-toggle ms-1" id="demoCollapseBtn" onclick="toggleDemoBarCollapse()" title="Minimize / Expand Toolbar">
                <i class="fa-solid fa-chevron-right" id="demoCollapseIcon"></i>
            </button>
        </div>
    </div>
    <script>
    function toggleDemoBarCollapse() {
        const bar = document.getElementById('demoControllerBar');
        const icon = document.getElementById('demoCollapseIcon');
        if (!bar) return;
        const isCollapsed = bar.classList.toggle('is-collapsed');
        if (icon) {
            icon.className = isCollapsed ? 'fa-solid fa-chevron-left' : 'fa-solid fa-chevron-right';
        }
        try { localStorage.setItem('skillcraft_demo_bar_collapsed', isCollapsed ? '1' : '0'); } catch(e) {}
    }
    (function() {
        try {
            const isMobile = window.innerWidth <= 768;
            const savedPref = localStorage.getItem('skillcraft_demo_bar_collapsed');
            if (savedPref === '1' || (isMobile && savedPref !== '0')) {
                const bar = document.getElementById('demoControllerBar');
                const icon = document.getElementById('demoCollapseIcon');
                if (bar) bar.classList.add('is-collapsed');
                if (icon) icon.className = 'fa-solid fa-chevron-left';
            }
        } catch(e) {}
    })();
    </script>
    <?php
}
