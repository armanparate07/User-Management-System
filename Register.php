<?php
    include "db.php";

    // No login required for registration - this is a public page

    $name = '';
    $email = '';
    $phone = '';
    $password = '';
    $role = 'viewer'; // Default role
    $errors = [];
    $success = false;

    if (isset($_POST['register'])) {

        // Sanitize inputs
        $name  = trim(strip_tags($_POST['name']));
        $email = trim($_POST['email']); // don't strip tags from email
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

        // Check duplicate email
        if (empty($errors)) {
            $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $checkEmail->execute([$email]);

            if ($checkEmail->rowCount() > 0) {
                $errors[] = "This email is already registered. Please login instead.";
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

                $success = true;
                // Clear form fields
                $name = $email = $phone = '';
                $role = 'viewer';
                
            } catch (PDOException $e) {
                $errors[] = "Registration failed. Please try again.";
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="en" data-theme="dark">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Register | Create Account</title>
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
        line-height: 1.6;
    }

    .success-box {
        background: rgba(34, 197, 94, 0.1);
        border: 1px solid #22c55e;
        padding: 16px;
        border-radius: 12px;
        margin-bottom: 24px;
        color: #22c55e;
        font-size: 14px;
        text-align: center;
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

    .role-selector {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .role-option {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 16px;
        background: var(--input-bg);
        border: 2px solid var(--input-border);
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .role-option:hover {
        border-color: #6366f1;
        background: var(--hover-bg);
    }

    .role-option input[type="radio"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }

    .role-option input[type="radio"]:checked ~ .role-details {
        color: var(--text);
    }

    .role-option input[type="radio"]:checked {
        accent-color: #6366f1;
    }

    .role-details {
        flex: 1;
        color: var(--label-text);
    }

    .role-name {
        font-weight: 600;
        font-size: 15px;
        margin-bottom: 4px;
    }

    .role-description {
        font-size: 12px;
        line-height: 1.4;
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

    .login-link {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        color: var(--label-text);
    }

    .login-link a {
        color: #6366f1;
        text-decoration: none;
        font-weight: 600;
    }

    .login-link a:hover {
        text-decoration: underline;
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
            font-size: 24px;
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

    <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>

    <div class="container">
        <div class="header">
            <h2>Create Account</h2>
            <p>Register to access the user management system</p>
        </div>

        <div class="card">
            <?php if ($success): ?>
                <div class="success-box">
                    ✓ Account created successfully!<br>
                    <a href="login.php" style="color: #22c55e; text-decoration: underline; font-weight: 600;">Click here to login</a>
                </div>
            <?php endif; ?>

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
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($name) ?>"
                        pattern="[A-Za-z\s]+"
                        title="Alphabets and spaces only"
                        required
                        autofocus>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($email) ?>"
                        required>
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="<?= htmlspecialchars($phone) ?>"
                        pattern="[0-9]{10}"
                        maxlength="10"
                        title="Please enter exactly 10 digits"
                        required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input type="password"
                            name="password"
                            id="password"
                            placeholder="Enter password (min 6 characters)"
                            minlength="6"
                            required>
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">👁️</button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="password-strength-bar"></div>
                    </div>
                    <div class="password-hint">Minimum 6 characters required</div>
                </div>

                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password"
                            name="confirm_password"
                            id="confirmPassword"
                            placeholder="Re-enter password"
                            minlength="6"
                            required>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword', this)">👁️</button>
                    </div>
                </div>

                <div class="input-group">
                    <label>Select Your Role</label>
                    <div class="role-selector">
                        <label class="role-option">
                            <input type="radio" name="role" value="viewer" <?= $role === 'viewer' ? 'checked' : '' ?>>
                            <div class="role-details">
                                <div class="role-name">👁️ Viewer</div>
                                <div class="role-description">Can view all data and edit own profile</div>
                            </div>
                        </label>
                        
                        <label class="role-option">
                            <input type="radio" name="role" value="editor" <?= $role === 'editor' ? 'checked' : '' ?>>
                            <div class="role-details">
                                <div class="role-name">✏️ Editor</div>
                                <div class="role-description">Can create, view, and edit users. Can export data.</div>
                            </div>
                        </label>
                        
                        <label class="role-option">
                            <input type="radio" name="role" value="admin" <?= $role === 'admin' ? 'checked' : '' ?>>
                            <div class="role-details">
                                <div class="role-name">👑 Admin</div>
                                <div class="role-description">Full access - can manage everything including delete and import</div>
                            </div>
                        </label>
                    </div>
                </div>

                <button type="submit" name="register" class="btn btn-primary">Create Account</button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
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