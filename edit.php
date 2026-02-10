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
         <p>You do not have permission to edit users.</p>
         <p>Only Admins and Editors can access this page.</p>
         <a href="user_dashboard.php" style="color:#667eea;">← Go Back</a>
         </div>');
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: " . ($_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php'));
    exit;
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    header("Location: " . ($_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php'));
    exit;
}

$errors = [];

// Keep values after submit
$name  = $_POST['name']  ?? $data['name'];
$email = $_POST['email'] ?? $data['email'];
$phone = $_POST['phone'] ?? $data['phone'];
$role  = $_POST['role']  ?? $data['role'];

if (isset($_POST['update'])) {

    $name  = trim(strip_tags($_POST['name']));
    $email = trim($_POST['email']);
    $phone = trim(strip_tags($_POST['phone']));
    $role  = trim($_POST['role']);

    // Validation
    if (empty($name) || empty($email) || empty($phone)) {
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
    
    // Only admins can change roles
    if ($role !== $data['role'] && !hasPermission('admin')) {
        $errors[] = "Only admins can change user roles.";
    }

    // Update
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                "UPDATE users SET name = ?, email = ?, phone = ?, role = ? WHERE id = ?"
            );
            $stmt->execute([$name, $email, $phone, $role, $id]);

            // Redirect based on user role
            $redirectUrl = $_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php';
            header("Location: $redirectUrl?msg=User updated successfully");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Update failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | Dashboard</title>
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

.user-id-badge {
    display: inline-block;
    background: rgba(99, 102, 241, 0.1);
    color: #6366f1;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 20px;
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
        <h2>Edit User</h2>
        <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>
    </div>

    <div class="card">
        <h3>Edit User Details</h3>
        
        <div class="user-id-badge">User ID: #<?= htmlspecialchars($id) ?></div>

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
                       value="<?= htmlspecialchars($name) ?>"
                       pattern="[A-Za-z\s]+"
                       title="Alphabets and spaces only"
                       required>
            </div>

            <div class="input-group">
                <label>Email Address</label>
                <input type="text"
                       name="email"
                       value="<?= htmlspecialchars($email) ?>"
                       required>
            </div>

            <div class="input-group">
                <label>Phone Number</label>
                <input type="text"
                       name="phone"
                       value="<?= htmlspecialchars($phone) ?>"
                       pattern="[0-9]{10}"
                       maxlength="10"
                       title="Exactly 10 digits required"
                       required>
            </div>

            <div class="input-group">
                <label>User Role</label>
                <select name="role" 
                        <?= !hasPermission('admin') ? 'disabled' : '' ?>
                        required>
                    <option value="viewer" <?= $role === 'viewer' ? 'selected' : '' ?>>👁️ Viewer - Can only view data</option>
                    <option value="editor" <?= $role === 'editor' ? 'selected' : '' ?>>✏️ Editor - Can view, create, and edit</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>👑 Admin - Full access</option>
                </select>
                <?php if (!hasPermission('admin')): ?>
                    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
                    <small style="color: var(--label-text); font-size: 12px; margin-top: 4px; display: block;">Only admins can change user roles</small>
                <?php endif; ?>
            </div>

            <button type="submit" name="update" class="btn btn-primary">Update User</button>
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
</script>

</body>
</html>