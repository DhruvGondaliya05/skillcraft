<?php
/**
 * Login Page - login.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin.php' : 'dashboard.php'));
    exit;
}

$pageTitle = "Login";
$error = '';
$email = '';

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both your email address and password.";
    } else {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Securely establish authenticated session (regenerates session_id)
                loginUserSession($user);

                // Role-based routing
                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = "Invalid email address or password. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "A system error occurred. Please try again later.";
        }
    }
}

// Retrieve any flash messages (e.g. from registration or redirects)
$flashSuccess = getFlashMessage('success');
$flashError = getFlashMessage('error');

// Fallback to query param if session flash was lost or redirected
if (empty($flashError) && isset($_GET['msg']) && $_GET['msg'] === 'login_required') {
    $flashError = "Please log in to access this page.";
}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card card-custom p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="card-icon-box mx-auto mb-3">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                    <h3 class="fw-bold">Welcome Back</h3>
                    <p class="text-muted small">Enter your credentials to access your SkillCraft workspace</p>
                </div>

                <!-- Flash Success Notification -->
                <?php if ($flashSuccess): ?>
                    <div class="alert alert-success mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-circle-check fs-5 me-2"></i>
                        <span class="small"><?php echo htmlspecialchars($flashSuccess); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Flash or Form Error Notification -->
                <?php if ($flashError || $error): ?>
                    <div class="alert alert-danger mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-triangle-exclamation fs-5 me-2"></i>
                        <span class="small"><?php echo htmlspecialchars($flashError ?: $error); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form action="login.php" method="POST">
                    <!-- Email Field -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text border-end-0"><i class="fa-regular fa-envelope text-muted"></i></span>
                            <input type="email" class="form-control border-start-0" id="email" name="email" 
                                   placeholder="e.g. demo@skillcraft.com" value="<?php echo htmlspecialchars($email); ?>" required autofocus>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text border-end-0"><i class="fa-solid fa-key text-muted"></i></span>
                            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary-custom w-100 py-2 mb-3">
                        <i class="fa-solid fa-right-to-bracket me-2"></i> Login to Workspace
                    </button>
                </form>

                <!-- Quick Demo Access Box -->
                <div class="p-3 rounded-4 mb-3 border text-center" style="background: var(--bg-color); border-color: var(--border-color);">
                    <span class="small fw-bold text-muted text-uppercase d-block mb-2" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-bolt text-warning me-1"></i> Quick Demo Access
                    </span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm w-100 rounded-pill py-1.5" onclick="quickFillDemo('demo@skillcraft.com', 'Demo@123')">
                            <i class="fa-solid fa-user me-1"></i> Demo Learner
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 rounded-pill py-1.5" onclick="quickFillDemo('admin@skillcraft.com', 'Admin@123')">
                            <i class="fa-solid fa-user-shield me-1"></i> Admin Portal
                        </button>
                    </div>
                </div>

                <script>
                function quickFillDemo(email, pass) {
                    const eInp = document.getElementById('email');
                    const pInp = document.getElementById('password');
                    if (eInp && pInp) {
                        eInp.value = email;
                        pInp.value = pass;
                        eInp.closest('form').submit();
                    }
                }
                </script>

                <div class="text-center mt-2 border-top pt-3" style="border-color: var(--border-color) !important;">
                    <p class="text-muted small mb-0">Don't have an account yet? 
                        <a href="register.php" class="text-primary fw-bold">Create account</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
