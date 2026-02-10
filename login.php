<?php
session_start();

// If already logged in, redirect based on role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit;
}

include "db.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, role, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful - set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Track last_login timestamp
            try {
                $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
            } catch (PDOException $e) {
                // Silently fail if column doesn't exist yet
            }
            
            // ============================================
            // ROLE-BASED REDIRECT
            // ============================================
            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                // Editor and Viewer go to user_dashboard.php
                header("Location: user_dashboard.php");
            }
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Dashboard</title>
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
    max-width: 420px;
}

.header {
    text-align: center;
    margin-bottom: 24px;
}

.header h2 {
    font-size: 28px;
    color: var(--text);
    margin-bottom: 8px;
}

.header p {
    color: var(--label-text);
    font-size: 14px;
}

.theme-toggle {
    position: absolute;
    top: 20px;
    right: 20px;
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

.error-box {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid #ef4444;
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 24px;
    color: #ef4444;
    font-size: 14px;
    text-align: center;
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

.input-group input {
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

.input-group input:focus {
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    border-color: #6366f1;
}

.password-wrapper {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    font-size: 18px;
    padding: 4px;
    opacity: 0.6;
    transition: opacity 0.2s;
    line-height: 1;
    color: var(--text);
}

.password-toggle:hover {
    opacity: 1;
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
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
}

.btn-primary:active {
    transform: translateY(0);
}

.demo-info {
    margin-top: 24px;
    padding: 16px;
    background: rgba(99, 102, 241, 0.05);
    border: 1px solid rgba(99, 102, 241, 0.2);
    border-radius: 12px;
    font-size: 13px;
    color: var(--label-text);
}

.demo-info strong {
    color: var(--text);
    display: block;
    margin-bottom: 8px;
}

.demo-info code {
    background: var(--input-bg);
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
    color: #6366f1;
}

@media (max-width: 480px) {
    .card {
        padding: 24px 20px;
    }
    
    .header h2 {
        font-size: 24px;
    }
}
    </style>
</head>
<body>

<button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>

<div class="container">
    <div class="header">
        <h2>Welcome Back</h2>
        <p>Login to access your dashboard</p>
    </div>

    <div class="card">
        <?php if ($error): ?>
            <div class="error-box">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Email Address</label>
                <input type="email"
                       name="email"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required
                       autofocus>
            </div>

            <div class="input-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password"
                           name="password"
                           id="password"
                           placeholder="Enter your password"
                           required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password', this)">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>
        
        <div class="demo-info">
            <strong>🔐 Demo Credentials:</strong>
            Email: <code>admin@example.com</code><br>
            Password: <code>admin123</code>
        </div>
        
        <div style="text-align: center; margin-top: 20px; font-size: 14px; color: var(--label-text);">
            Don't have an account? <a href="register.php" style="color: #6366f1; text-decoration: none; font-weight: 600;">Register here</a>
        </div>
    </div>
</div>

<script>
// Password toggle function
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        button.textContent = '🙈';
    } else {
        input.type = 'password';
        button.textContent = '👁️';
    }
}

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
</script>

</body>
</html>