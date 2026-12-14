<?php
/**
 * Registration Page - register.php
 * SkillCraft - Personal Skill Development Platform
 */
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin.php' : 'dashboard.php'));
    exit;
}

$pageTitle = "Register";
$errors = [];
$name = '';
$email = '';

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name)) {
        $errors[] = "Please enter your full name.";
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = "Name must be between 2 and 100 characters.";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (empty($password)) {
        $errors[] = "Please choose a password.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    if ($password !== $confirmPassword) {
        $errors[] = "Password confirmation does not match.";
    }

    // Check for duplicate email
    if (empty($errors)) {
        try {
            $pdo = getDbConnection();
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $checkStmt->execute([':email' => $email]);

            if ($checkStmt->fetch()) {
                $errors[] = "This email address is already registered. Please log in or use another email.";
            } else {
                // Hash password securely with BCRYPT
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                // Insert new learner (role = 'user')
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (name, email, password_hash, role)
                    VALUES (:name, :email, :password_hash, 'user')
                ");
                $insertStmt->execute([
                    ':name'          => $name,
                    ':email'         => $email,
                    ':password_hash' => $passwordHash
                ]);

                setFlashMessage('success', 'Registration successful! You can now log in with your credentials.');
                header('Location: login.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = "A database error occurred during registration. Please try again.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-custom p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="card-icon-box mx-auto mb-3">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <h3 class="fw-bold">Create Account</h3>
                    <p class="text-muted small">Start your personalized skill acceleration journey today</p>
                </div>

                <!-- Display Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger mb-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Please fix the following:</h6>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Registration Form -->
                <form action="register.php" method="POST">
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text border-end-0"><i class="fa-regular fa-user text-muted"></i></span>
                            <input type="text" class="form-control border-start-0" id="name" name="name" 
                                   placeholder="e.g. Alex Mercer" value="<?php echo htmlspecialchars($name); ?>" required autofocus>
                        </div>
                    </div>

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text border-end-0"><i class="fa-regular fa-envelope text-muted"></i></span>
                            <input type="email" class="form-control border-start-0" id="email" name="email" 
                                   placeholder="e.g. alex@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                    </div>

                    <!-- Password Fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="At least 6 characters" required>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary-custom w-100 py-2 mb-3">
                        <i class="fa-solid fa-check me-2"></i> Create Free Account
                    </button>
                </form>

                <div class="text-center mt-3 border-top pt-3" style="border-color: var(--border-color) !important;">
                    <p class="text-muted small mb-0">Already have an account? 
                        <a href="login.php" class="text-primary fw-bold">Login here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
