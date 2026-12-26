<?php
/**
 * Consolidated College Role-Based Login Page
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/includes/auth_helper.php';

// If already logged in, redirect to respective dashboard
if (isLoggedIn()) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['user_role'] === 'teacher') {
        header("Location: teacher/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit();
}

$error = '';
if (isset($_GET['err'])) {
    if ($_GET['err'] == 'invalid') {
        $error = 'Invalid credentials or role mismatch.';
    } elseif ($_GET['err'] == 'inactive') {
        $error = 'Your account is deactivated. Please contact administration.';
    } elseif ($_GET['err'] == 'required') {
        $error = 'You must login to access that page.';
    } elseif ($_GET['err'] == 'unauthorized') {
        $error = 'You are not authorized to log in as this role.';
    } elseif ($_GET['err'] == 'locked') {
        $error = 'Too many failed login attempts. Please try again in 15 minutes.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - YummyGo Campus Canteen</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Core Custom Styles -->
    <link rel="stylesheet" href="assets/css/style.css?v=1.4">
    <link rel="stylesheet" href="assets/css/dark-mode.css?v=1.4">
    <style>
        .card-role-selector {
            border: 2px solid rgba(0, 0, 0, 0.08);
            border-radius: 12px;
            background: rgba(0, 0, 0, 0.02);
            cursor: pointer;
            transition: all 0.2s ease-in-out;
        }
        .card-role-selector:hover {
            border-color: var(--primary);
            background: rgba(255, 152, 0, 0.05);
        }
        .btn-check:checked + .card-role-selector {
            border-color: var(--primary);
            background: rgba(255, 152, 0, 0.1);
            box-shadow: 0 4px 15px rgba(255, 152, 0, 0.15);
        }
        /* Dark mode overrides for role cards */
        [data-theme="dark"] .card-role-selector {
            border-color: rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.02);
        }
        [data-theme="dark"] .card-role-selector:hover {
            border-color: var(--primary);
            background: rgba(255, 152, 0, 0.08);
        }
        [data-theme="dark"] .btn-check:checked + .card-role-selector {
            border-color: var(--primary);
            background: rgba(255, 152, 0, 0.15);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <!-- Outer Glassmorphism Card -->
                <div class="card-glass p-5 position-relative">
                    <!-- Theme Toggle Button inside the card -->
                    <div class="position-absolute top-0 end-0 p-3">
                        <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle Theme">
                            <i class="bi bi-moon-stars"></i>
                        </button>
                    </div>
                    <div class="text-center mb-4">
                        <div class="mb-3 d-inline-block float-animation">
                            <img src="assets/images/logo.png" alt="YummyGo Logo" style="width: 80px; height: 80px; object-fit: contain; border-radius: 50%;">
                        </div>
                        <h2 class="mb-1 text-primary fw-bold">YummyGo</h2>
                        <h4 class="text-secondary fw-semibold">Campus Canteen Portal</h4>
                        <p class="text-muted small mt-2">Welcome! Please choose your login role and enter your credentials.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="auth/login_process.php" method="POST">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

                        <!-- Role Selection Segmented Cards -->
                        <div class="mb-4">
                            <label class="form-label text-secondary small fw-bold d-block mb-3 text-center">Select Login Role</label>
                            <div class="row g-3">
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="role" id="role-student" value="student" checked autocomplete="off">
                                    <label class="card-role-selector text-center py-3 px-2 d-block" for="role-student">
                                        <i class="bi bi-mortarboard text-primary d-block mb-1 fs-3"></i>
                                        <span class="fw-bold small d-block">Student</span>
                                    </label>
                                </div>
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="role" id="role-teacher" value="teacher" autocomplete="off">
                                    <label class="card-role-selector text-center py-3 px-2 d-block" for="role-teacher">
                                        <i class="bi bi-briefcase text-primary d-block mb-1 fs-3"></i>
                                        <span class="fw-bold small d-block">Teacher</span>
                                    </label>
                                </div>
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="role" id="role-admin" value="admin" autocomplete="off">
                                    <label class="card-role-selector text-center py-3 px-2 d-block" for="role-admin">
                                        <i class="bi bi-shield-lock text-primary d-block mb-1 fs-3"></i>
                                        <span class="fw-bold small d-block">Admin</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Username/Email/Moodle ID input -->
                        <div class="mb-3">
                            <label for="identity" class="form-label text-secondary small fw-bold" id="identity-label">College Email or Roll Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 text-secondary"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control form-glass-input border-start-0" id="identity" name="identity" required placeholder="Enter email or Roll Number">
                            </div>
                        </div>

                        <!-- Password input -->
                        <div class="mb-2">
                            <label for="password" class="form-label text-secondary small fw-bold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 text-secondary"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control form-glass-input border-start-0 border-end-0" id="password" name="password" required placeholder="Enter password">
                                <button class="btn border-start-0 border-glass-btn" type="button" id="toggle-password" style="background: transparent; color: var(--text-secondary); border: 1px solid rgba(0,0,0,0.15); border-left: none;">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Forgot Password Trigger -->
                        <div class="text-end mb-4">
                            <a href="#" class="text-primary small text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">Forgot Password?</a>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-glass border-0">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title text-primary fw-bold" id="forgotPasswordModalLabel">
                        <i class="bi bi-exclamation-circle me-2"></i>Reset Password
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-4 text-center">
                    <p class="text-secondary mb-0">Please contact the canteen administrator or your college IT department to reset your password.</p>
                </div>
                <div class="modal-footer border-top-0 pt-0 justify-content-center">
                    <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">Okay</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <!-- Core Helper JS -->
    <script src="assets/js/app.js?v=1.4"></script>

    <!-- UI Logic Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const studentRadio = document.getElementById('role-student');
        const teacherRadio = document.getElementById('role-teacher');
        const adminRadio = document.getElementById('role-admin');
        const identityLabel = document.getElementById('identity-label');
        const identityInput = document.getElementById('identity');
        const togglePasswordBtn = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password');

        // Dynamic Label Shifting
        function updateLabels() {
            if (studentRadio.checked) {
                identityLabel.innerText = "College Email or Roll Number";
                identityInput.placeholder = "student123@college.edu or AIML24015";
            } else if (teacherRadio.checked) {
                identityLabel.innerText = "Faculty ID or College Email";
                identityInput.placeholder = "FAC102 or teacher@college.edu";
            } else if (adminRadio.checked) {
                identityLabel.innerText = "Admin ID";
                identityInput.placeholder = "Enter Admin ID (e.g. ADM001)";
            }
        }

        [studentRadio, teacherRadio, adminRadio].forEach(radio => {
            radio.addEventListener('change', updateLabels);
        });

        // Password Show/Hide Toggle
        togglePasswordBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            const icon = this.querySelector('i');
            icon.classList.toggle('bi-eye');
            icon.classList.toggle('bi-eye-slash');
        });

        // Initialize label
        updateLabels();
    });
    </script>
</body>
</html>
