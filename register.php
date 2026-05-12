<?php
require_once 'config/db.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($student_id) || empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if student_id already exists
        $stmt = $conn->prepare('SELECT id FROM students WHERE student_id = ?');
        $stmt->bind_param('s', $student_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Student ID already registered.';
        } else {
            // Hash password and insert
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO students (student_id, full_name, email, password) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $student_id, $full_name, $email, $hash);
            
            if ($stmt->execute()) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Sign Up - SAHSBI Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-wrap">
        <div class="login-card" style="max-width: 450px;">
            <h1>SAHSBI Portal</h1>
            <p class="subtitle">Student Registration</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                    <div style="margin-top: 10px;">
                        <a href="login.php" class="btn btn-primary" style="display: inline-block; text-decoration: none; text-align: center;">Go to Login</a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="" id="regForm">
                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" name="student_id" placeholder="e.g. STU001" required autofocus
                               class="validate-field" value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" placeholder="John Doe" required
                               class="validate-field" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="john@example.com" required
                               class="validate-field" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group password-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required class="validate-field">
                        <span class="password-toggle" onclick="togglePassword('password', this)">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </span>
                        <div class="strength-meter">
                            <div id="strengthFill" class="strength-fill"></div>
                        </div>
                    </div>

                    <div class="form-group password-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required class="validate-field">
                        <span class="password-toggle" onclick="togglePassword('confirm_password', this)">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </span>
                        <div id="matchMsg" class="match-indicator"></div>
                    </div>

                    <button type="submit" class="btn btn-primary">Sign up</button>
                </form>
                <div style="text-align: center; margin-top: 20px; font-size: 0.9rem;">
                    Already have an account? <a href="login.php" style="color: var(--accent); font-weight: 600;">Sign in</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function togglePassword(id, el) {
        const input = document.getElementById(id);
        const svg = el.querySelector('svg');
        if (input.type === 'password') {
            input.type = 'text';
            svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />';
        } else {
            input.type = 'password';
            svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
        }
    }

    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const strengthFill = document.getElementById('strengthFill');
    const matchMsg = document.getElementById('matchMsg');

    passwordInput.addEventListener('input', () => {
        const val = passwordInput.value;
        let strength = 0;
        if (val.length >= 8) strength++;
        if (/[A-Z]/.test(val) && /[0-9]/.test(val)) strength++;
        if (/[^A-Za-z0-9]/.test(val)) strength++;

        strengthFill.className = 'strength-fill';
        if (strength === 1) strengthFill.classList.add('strength-weak');
        else if (strength === 2) strengthFill.classList.add('strength-medium');
        else if (strength === 3) strengthFill.classList.add('strength-strong');
        else strengthFill.style.width = '0';
        
        checkMatch();
    });

    function checkMatch() {
        if (confirmInput.value === '') {
            matchMsg.innerText = '';
            confirmInput.classList.remove('valid', 'invalid');
        } else if (passwordInput.value === confirmInput.value) {
            matchMsg.innerText = 'Passwords match';
            matchMsg.className = 'match-indicator match-success';
            confirmInput.classList.add('valid');
            confirmInput.classList.remove('invalid');
        } else {
            matchMsg.innerText = 'Passwords do not match';
            matchMsg.className = 'match-indicator match-error';
            confirmInput.classList.add('invalid');
            confirmInput.classList.remove('valid');
        }
    }

    confirmInput.addEventListener('input', checkMatch);

    // Generic field validation
    document.querySelectorAll('.validate-field').forEach(input => {
        input.addEventListener('input', () => {
            if (input.id === 'confirm_password') return; // Handled by checkMatch
            if (input.value.trim() !== '') {
                input.classList.add('valid');
                input.classList.remove('invalid');
            } else {
                input.classList.remove('valid');
                input.classList.add('invalid');
            }
        });
    });
    </script>
</body>
</html>
