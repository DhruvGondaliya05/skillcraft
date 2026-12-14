<?php
/**
 * Database Setup & Installer - setup.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Automatically initializes the database schema and seeds initial data.
 */
require_once 'includes/config.php';

$pageTitle = "Database Setup";
$setupSuccess = false;
$setupLogs = [];
$errorMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_setup'])) {
    try {
        $port = (defined('DB_PORT') && DB_PORT !== '') ? ";port=" . DB_PORT : "";
        // 1. Connect to MySQL Server (without selecting database first)
        $pdoServer = new PDO("mysql:host=" . DB_HOST . $port . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $setupLogs[] = "Connected to MySQL host at '" . DB_HOST . "'.";

        // 2. Read and execute schema.sql
        $schemaFile = __DIR__ . '/database/schema.sql';
        if (!file_exists($schemaFile)) {
            throw new Exception("Schema file not found at " . $schemaFile);
        }
        $schemaSql = file_get_contents($schemaFile);
        $pdoServer->exec($schemaSql);
        $setupLogs[] = "Database '" . DB_NAME . "' and 20 relational tables created successfully.";

        // 3. Connect to the newly created database to execute seed.sql
        $pdoDb = new PDO("mysql:host=" . DB_HOST . $port . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        $seedFile = __DIR__ . '/database/seed.sql';
        if (file_exists($seedFile)) {
            $seedSql = file_get_contents($seedFile);
            $pdoDb->exec($seedSql);
            $setupLogs[] = "Seed data populated: Categories, Skills, Assessment Questions, Milestone Templates, and Quizzes.";
        }

        $setupSuccess = true;
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - SkillCraft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card card-custom p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="card-icon-box mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2.2rem; background: var(--primary-light); color: var(--primary);">
                        <i class="fa-solid fa-database"></i>
                    </div>
                    <h2 class="fw-bold mb-1">Database Initializer</h2>
                    <p class="text-muted small">SkillCraft — Personal Skill Development Platform</p>
                </div>

                <?php if ($errorMsg): ?>
                    <div class="alert alert-danger mb-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Setup Failed:</h6>
                        <small class="d-block mb-2"><?php echo htmlspecialchars($errorMsg); ?></small>
                        <hr class="my-2">
                        <small class="text-muted">Tip: Ensure MySQL is started in your XAMPP Control Panel and database credentials in <code>includes/config.php</code> are correct.</small>
                    </div>
                <?php endif; ?>

                <?php if ($setupSuccess): ?>
                    <div class="alert alert-success mb-4">
                        <h5 class="fw-bold mb-2"><i class="fa-solid fa-circle-check me-2"></i> Database Initialized Successfully!</h5>
                        <ul class="mb-0 small ps-3">
                            <?php foreach ($setupLogs as $log): ?>
                                <li><?php echo htmlspecialchars($log); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="card bg-light border p-3 mb-4">
                        <h6 class="fw-bold mb-2"><i class="fa-solid fa-key text-primary me-1"></i> Default Seeded Accounts:</h6>
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <div class="p-2 border rounded bg-white">
                                    <span class="badge bg-primary text-white mb-1">Administrator</span><br>
                                    <strong>Email:</strong> <code>admin@skillcraft.com</code><br>
                                    <strong>Password:</strong> <code>Admin@123</code>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-2 border rounded bg-white">
                                    <span class="badge bg-success text-white mb-1">Demo Learner</span><br>
                                    <strong>Email:</strong> <code>demo@skillcraft.com</code><br>
                                    <strong>Password:</strong> <code>Demo@123</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="login.php" class="btn btn-primary-custom btn-lg">
                            <i class="fa-solid fa-right-to-bracket me-2"></i> Proceed to Login
                        </a>
                        <a href="register.php" class="btn btn-outline-custom">
                            <i class="fa-solid fa-user-plus me-2"></i> Register New User Account
                        </a>
                    </div>
                <?php else: ?>
                    <div class="bg-light p-3 rounded-3 mb-4 border">
                        <h6 class="fw-bold mb-2"><i class="fa-solid fa-circle-info text-primary me-1"></i> What this installer will do:</h6>
                        <ul class="small text-muted mb-0 ps-3">
                            <li>Create database <code>psdp_db</code> (if not exists)</li>
                            <li>Create 20 relational tables (Users, Skills, Milestones, Quizzes, Certificates, etc.)</li>
                            <li>Populate starter categories, skills, questions, and milestone templates</li>
                        </ul>
                    </div>

                    <form method="POST" action="setup.php">
                        <input type="hidden" name="run_setup" value="1">
                        <button type="submit" class="btn btn-primary-custom w-100 py-3 fs-6">
                            <i class="fa-solid fa-play me-2"></i> Initialize Database Now
                        </button>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-4 border-top pt-3">
                    <small class="text-muted">Configuration: Host: <code><?php echo DB_HOST; ?></code> | User: <code><?php echo DB_USER; ?></code> | DB: <code><?php echo DB_NAME; ?></code></small>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
