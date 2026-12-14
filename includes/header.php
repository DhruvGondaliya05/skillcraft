<?php
/**
 * Header Include File
 * SkillCraft - Personal Skill Development Platform
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/demo-controller.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME . ' | ' . APP_TAGLINE : APP_NAME . ' - ' . APP_TAGLINE; ?></title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom Project CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=3.3">
</head>
<body>

    <!-- Main Floating Pill Navigation Bar -->
    <header class="navbar-wrapper sticky-top">
        <nav class="navbar navbar-expand-lg navbar-floating-pill">
            <div class="container-fluid px-2">
                <!-- Brand Logo (Left Zone) -->
                <a class="navbar-brand navbar-brand-logo py-0" href="index.php">
                    <i class="fa-solid fa-shapes"></i>
                    <span>SkillCraft</span>
                </a>
                
                <!-- Mobile Toggle Button -->
                <button class="navbar-toggler border-0 shadow-none px-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <!-- Navbar Content: Center Navigation + Right Actions -->
                <div class="collapse navbar-collapse" id="navbarContent">
                    <!-- Center Pill Group for Navigation Links (EXACT OPTICAL CENTER) -->
                    <ul class="navbar-nav mx-auto nav-pill-group my-2 my-lg-0">
                        <li class="nav-item">
                            <a class="nav-link nav-link-pill <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="index.php">Home</a>
                        </li>
                        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link nav-link-pill <?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php') ? 'active' : ''; ?>" href="admin.php">
                                    <i class="fa-solid fa-chart-line me-1 text-danger"></i> Admin Analytics
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link nav-link-pill <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php' || basename($_SERVER['PHP_SELF']) == 'roadmap.php' || basename($_SERVER['PHP_SELF']) == 'progress.php' || basename($_SERVER['PHP_SELF']) == 'milestone.php') ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link nav-link-pill <?php echo (basename($_SERVER['PHP_SELF']) == 'choose-skill.php' || basename($_SERVER['PHP_SELF']) == 'discover-skill.php' || basename($_SERVER['PHP_SELF']) == 'manual-select.php') ? 'active' : ''; ?>" href="choose-skill.php">Choose Skill</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link nav-link-pill <?php echo (basename($_SERVER['PHP_SELF']) == 'achievements.php' || basename($_SERVER['PHP_SELF']) == 'certificates.php' || basename($_SERVER['PHP_SELF']) == 'certificate.php') ? 'active' : ''; ?>" href="achievements.php">Achievements</a>
                            </li>
                            <li class="nav-item">
                                <?php $isVerifyPage = (basename($_SERVER['PHP_SELF']) == 'verify.php'); ?>
                                <a class="nav-link nav-link-pill <?php echo $isVerifyPage ? 'active' : ''; ?>" href="verify.php">
                                    <i class="fa-solid fa-shield-halved me-1 <?php echo $isVerifyPage ? 'text-white' : 'text-success'; ?>"></i> Verify
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    
                    <!-- Right Side Actions: Settings (Logged In) OR Theme + Login/Register (Guest) -->
                    <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0 justify-content-end">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <!-- Settings Dropdown for Logged-In User -->
                            <div class="dropdown">
                                <button class="btn btn-outline-custom dropdown-toggle rounded-pill d-flex align-items-center gap-2 px-3 py-1" type="button" id="settingsDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.88rem;">
                                    <i class="fa-solid fa-gear"></i>
                                    <span>Settings</span>
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                                        <span class="badge bg-danger text-white ms-1" style="font-size: 0.65rem;">Admin</span>
                                    <?php endif; ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border rounded-4" aria-labelledby="settingsDropdown" style="min-width: 210px; background: var(--card-bg); border-color: var(--border-color) !important;">
                                    <li class="px-3 py-2 border-bottom mb-1" style="border-color: var(--border-color) !important;">
                                        <span class="d-block fw-bold text-truncate" style="color: var(--text-main); font-size: 0.9rem;">
                                            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                                        </span>
                                        <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;">
                                            <?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>
                                        </small>
                                    </li>
                                    <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'): ?>
                                        <li>
                                            <a class="dropdown-item py-2" href="profile.php" style="color: var(--text-main);">
                                                <i class="fa-regular fa-user me-2 text-primary"></i> Profile
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li>
                                            <a class="dropdown-item py-2" href="admin.php" style="color: var(--text-main);">
                                                <i class="fa-solid fa-chart-line me-2 text-danger"></i> Admin Analytics
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <li>
                                        <button type="button" class="dropdown-item py-2 d-flex justify-content-between align-items-center" onclick="toggleTheme()" style="color: var(--text-main);">
                                            <span><i id="themeDropdownIcon" class="fa-solid fa-moon me-2 text-warning"></i> Theme</span>
                                            <span id="themeDropdownLabel" class="badge bg-secondary-subtle text-secondary-emphasis" style="font-size: 0.7rem;">Dark / Light</span>
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider my-1" style="border-color: var(--border-color) !important;"></li>
                                    <li>
                                        <a class="dropdown-item py-2 text-danger" href="logout.php">
                                            <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <!-- Dark Mode Toggle Button for Guests -->
                            <button type="button" class="theme-toggle-btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
                                <i id="themeIcon" class="fa-solid fa-moon"></i>
                            </button>
                            <a href="login.php" class="btn btn-outline-custom rounded-pill px-3 py-1" style="font-size: 0.88rem;">Login</a>
                            <a href="register.php" class="btn btn-primary-custom rounded-pill px-3 py-1 text-nowrap" style="font-size: 0.88rem;">Get Started</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    
    <!-- Main Content Container Starts -->
    <main class="flex-grow-1">
