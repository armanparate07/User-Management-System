<?php
/**
 * Database Setup Script for User Roles
 * Run this file ONCE to set up the role system
 */

$host = "localhost";
$dbname = "crud_app";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Setting up User Roles System...</h2>";
    
    // Check if role column exists
    $checkRole = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($checkRole->rowCount() == 0) {
        echo "<p>Adding 'role' column...</p>";
        $conn->exec("ALTER TABLE users ADD COLUMN role ENUM('admin', 'editor', 'viewer') DEFAULT 'viewer' AFTER phone");
        echo "<p style='color: green;'>✓ Role column added</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Role column already exists</p>";
    }
    
    // Check if password column exists
    $checkPassword = $conn->query("SHOW COLUMNS FROM users LIKE 'password'");
    if ($checkPassword->rowCount() == 0) {
        echo "<p>Adding 'password' column...</p>";
        $conn->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) DEFAULT NULL AFTER role");
        echo "<p style='color: green;'>✓ Password column added</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Password column already exists</p>";
    }
    
    // Check if last_login column exists
    $checkLogin = $conn->query("SHOW COLUMNS FROM users LIKE 'last_login'");
    if ($checkLogin->rowCount() == 0) {
        echo "<p>Adding 'last_login' column...</p>";
        $conn->exec("ALTER TABLE users ADD COLUMN last_login DATETIME DEFAULT NULL AFTER password");
        echo "<p style='color: green;'>✓ Last login column added</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Last login column already exists</p>";
    }
    
    // Create admin user
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Check if admin user exists
    $checkAdmin = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkAdmin->execute(['admin@example.com']);
    
    if ($checkAdmin->rowCount() == 0) {
        // No admin exists, create one
        echo "<p>Creating default admin user...</p>";
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, role, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Admin User', 'admin@example.com', '0000000000', 'admin', $hashedPassword]);
        echo "<p style='color: green;'>✓ Admin user created</p>";
    } else {
        // Admin exists, update their password and role
        echo "<p>Updating existing admin user...</p>";
        $stmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin' WHERE email = ?");
        $stmt->execute([$hashedPassword, 'admin@example.com']);
        echo "<p style='color: green;'>✓ Admin user updated</p>";
    }
    
    // Update all existing users without passwords to have viewer role
    echo "<p>Setting default roles for existing users...</p>";
    $conn->exec("UPDATE users SET role = 'viewer' WHERE role IS NULL");
    echo "<p style='color: green;'>✓ Default roles set</p>";
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Setup Complete!</h3>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Email: <code>admin@example.com</code></li>";
    echo "<li>Password: <code>admin123</code></li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='display: inline-block; padding: 12px 24px; background: #6366f1; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;'>Go to Login Page</a></p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>⚠️ Security Warning:</strong> Delete this setup.php file after running it!</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h2 {
            color: #333;
        }
        code {
            background: #e0e0e0;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        a {
            margin-top: 20px;
        }
    </style>
</head>
<body>
</body>
</html>
