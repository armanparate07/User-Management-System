<?php
include "db.php";

// ============================================
// ROLE-BASED PROTECTION: Only Admin and Editor
// ============================================
requireLogin();

// Check if user is admin or editor
if (!hasPermission('editor')) {
    http_response_code(403);
    die('<div style="text-align:center; padding:50px; font-family:Arial;">
         <h1>❌ Access Denied</h1>
         <p>You do not have permission to create users.</p>
         <p>Only Admins and Editors can access this page.</p>
         <a href="user_dashboard.php" style="color:#667eea;">← Go Back</a>
         </div>');
}

$name = '';
$email = '';
$phone = '';
$password = '';
$role = 'viewer'; // Default role
$errors = [];

if (isset($_POST['save'])) {

    // Sanitize inputs
    $name  = trim(strip_tags($_POST['name']));
    $email = trim($_POST['email']);
    $phone = trim(strip_tags($_POST['phone']));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role  = trim($_POST['role']);

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $errors[] = "All fields are required.";
    }
    elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $errors[] = "Name must only contain alphabets and spaces.";
    }
    elseif (strpos($email, '@') === false) {
        $errors[] = "Email address is missing the '@' symbol.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
    }
    elseif (!in_array($role, ['admin', 'editor', 'viewer'])) {
        $errors[] = "Invalid role selected.";
    }
    
    // Password validation
    if (empty($errors)) {
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        elseif ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }
    }
    
    // Only admins can create admin users
    if ($role === 'admin' && !hasPermission('admin')) {
        $errors[] = "Only admins can create admin users.";
    }

    // Check duplicate email
    if (empty($errors)) {
        $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmail->execute([$email]);

        if ($checkEmail->rowCount() > 0) {
            $errors[] = "This email is already registered.";
        }
    }

    // Insert data
    if (empty($errors)) {
        try {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, phone, role, password) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$name, $email, $phone, $role, $hashed_password]);

            // Redirect based on user role
            $redirectUrl = $_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php';
            header("Location: $redirectUrl?msg=User added successfully");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User | Dashboard</title>
    <style>
/* Theme Variables */
:root {
    --bg: #050505;
    --text: #eee;
    --card-bg: #0b0b0b;
    --card-border: #1f1f1f;
    --input-bg: #070707;
    --input-border: #222;
    --input-text: #ddd;
    --label-text: #666;
    --hover-bg: #111;
    --btn-border: #222;
    --btn-bg: #0b0b0b;
}

[data-theme="light"] {
    --bg: #f8fafc;
    --text: #0f172a;
    --card-bg: #ffffff;
    --card-border: #e2e8f0;
    --input-bg: #ffffff;
    --input-border: #cbd5e1;
    --input-text: #334155;
    --label-text: #64748b;
    --hover-bg: #f1f5f9;
    --btn-border: #cbd5e1;
    --btn-bg: #ffffff;
}

* { 
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: Inter, system-ui, Arial, sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    transition: background 0.3s, color 0.3s;
}

.container {
    width: 100%;
    max-width: 500px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.header h2 {
    font-size: 24px;
    color: var(--text);
}

.theme-toggle {
    background: var(--btn-bg);
    border: 1px solid var(--btn-border);
    border-radius: 10px;
    padding: 10px 14px;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.2s ease;
}

.theme-toggle:hover {
    background: var(--hover-bg);
    transform: translateY(-1px);
}

.card {
    background: var(--card-bg);
    padding: 32px;
    border-radius: 18px;
    border: 1px solid var(--card-border);
}

.card h3 {
    text-align: center;
    margin-bottom: 30px;
    font-size: 20px;
    color: var(--text);
}

.error-box {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid #ef4444;
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 24px;
    color: #ef4444;
    font-size: 14px;
    line-height: 1.6;
}

.info-box {
    background: rgba(99, 102, 241, 0.1);
    border: 1px solid rgba(99, 102, 241, 0.3);
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 24px;
    color: #6366f1;
    font-size: 13px;
    line-height: 1.6;
}

.input-group {
    margin-bottom: 20px;
}

.input-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 11px;
    color: var(--label-text);
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.input-group input,
.input-group select {
    width: 100%;
    padding: 14px 18px;
    background: var(--input-bg);
    border: 1px solid var(--input-border);
    border-radius: 12px;
    color: var(--input-text);
    font-size: 15px;
    outline: none;
    transition: all 0.2s ease;
}

.input-group input:focus,
.input-group select:focus {
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    border-color: #6366f1;
}

.password-strength {
    margin-top: 8px;
    height: 4px;
    background: var(--input-border);
    border-radius: 2px;
    overflow: hidden;
    display: none;
}

.password-strength-bar {
    height: 100%;
    width: 0%;
    transition: all 0.3s;
    border-radius: 2px;
}

.password-strength.weak .password-strength-bar { width: 33%; background: #ef4444; }
.password-strength.medium .password-strength-bar { width: 66%; background: #f59e0b; }
.password-strength.strong .password-strength-bar { width: 100%; background: #22c55e; }

.password-hint {
    font-size: 12px;
    color: var(--label-text);
    margin-top: 6px;
}

.btn {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    transition: all 0.2s ease;
    border: none;
}

.btn-primary {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: #fff;
    margin-bottom: 12px;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
}

.btn-primary:active {
    transform: translateY(0);
}

.btn-secondary {
    background: var(--btn-bg);
    color: #666;
    border: 1px solid var(--btn-border);
}

.btn-secondary:hover {
    background: var(--hover-bg);
    color: var(--text);
}

/* Responsive Design */
@media (max-width: 480px) {
    body {
        padding: 12px;
    }

    .card {
        padding: 24px 20px;
    }

    .header h2 {
        font-size: 20px;
    }

    .card h3 {
        font-size: 18px;
    }

    .input-group input,
    .input-group select {
        padding: 16px;
        font-size: 16px;
    }

    .btn {
        padding: 16px;
    }
}
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Add User</h2>
        <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>
    </div>

    <div class="card">
        <h3>Create a New User</h3>
        
        <div class="info-box">
            💡 This user will be able to login with the email and password you set here.
        </div>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    • <?= htmlspecialchars($error) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Full Name</label>
                <input type="text"
                       name="name"
                       placeholder="Enter full name"
                       value="<?= htmlspecialchars($name) ?>"
                       pattern="[A-Za-z\s]+"
                       title="Alphabets and spaces only"
                       required>
            </div>

            <div class="input-group">
                <label>Email Address</label>
                <input type="email"
                       name="email"
                       placeholder="Enter email address"
                       value="<?= htmlspecialchars($email) ?>"
                       required>
            </div>

            <div class="input-group">
                <label>Phone Number</label>
                <input type="text"
                       name="phone"
                       placeholder="Enter phone number"
                       value="<?= htmlspecialchars($phone) ?>"
                       pattern="[0-9]{10}"
                       maxlength="10"
                       title="Please enter exactly 10 digits"
                       required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password"
                       name="password"
                       id="password"
                       placeholder="Enter password (min 6 characters)"
                       minlength="6"
                       required>
                <div class="password-strength" id="passwordStrength">
                    <div class="password-strength-bar"></div>
                </div>
                <div class="password-hint">Minimum 6 characters required</div>
            </div>

            <div class="input-group">
                <label>Confirm Password</label>
                <input type="password"
                       name="confirm_password"
                       id="confirmPassword"
                       placeholder="Re-enter password"
                       minlength="6"
                       required>
            </div>

            <div class="input-group">
                <label>User Role</label>
                <select name="role" required>
                    <option value="viewer" <?= $role === 'viewer' ? 'selected' : '' ?>>👁️ Viewer - Can only view data</option>
                    <option value="editor" <?= $role === 'editor' ? 'selected' : '' ?>>✏️ Editor - Can view, create, and edit</option>
                    <?php if (hasPermission('admin')): ?>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>👑 Admin - Full access</option>
                    <?php endif; ?>
                </select>
            </div>

            <button type="submit" name="save" class="btn btn-primary">Create User</button>
            <a href="<?= $_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php' ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
// Theme toggle
const themeToggle = document.getElementById('themeToggle');
const html = document.documentElement;

function setTheme(theme) {
    html.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
    themeToggle.textContent = theme === 'dark' ? '☀️' : '🌙';
}

function loadTheme() {
    const saved = localStorage.getItem('theme');
    if (saved) {
        setTheme(saved);
    } else {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        setTheme(prefersDark ? 'dark' : 'light');
    }
}

themeToggle.addEventListener('click', () => {
    const current = html.getAttribute('data-theme');
    setTheme(current === 'dark' ? 'light' : 'dark');
});

loadTheme();

// Password strength indicator
const passwordInput = document.getElementById('password');
const passwordStrength = document.getElementById('passwordStrength');

passwordInput.addEventListener('input', function() {
    const password = this.value;
    
    if (password.length === 0) {
        passwordStrength.style.display = 'none';
        passwordStrength.className = 'password-strength';
        return;
    }
    
    passwordStrength.style.display = 'block';
    
    let strength = 'weak';
    if (password.length >= 10 && /[A-Z]/.test(password) && /[0-9]/.test(password)) {
        strength = 'strong';
    } else if (password.length >= 6) {
        strength = 'medium';
    }
    
    passwordStrength.className = 'password-strength ' + strength;
});

// Password match validation
const confirmPassword = document.getElementById('confirmPassword');
const form = document.querySelector('form');

form.addEventListener('submit', function(e) {
    if (passwordInput.value !== confirmPassword.value) {
        e.preventDefault();
        alert('Passwords do not match!');
        confirmPassword.focus();
    }
});
</script>

</body>
</html>