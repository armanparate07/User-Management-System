<?php
include "db.php";

// Only admins can import users
requireRole('admin');

$maxFileSize = 2 * 1024 * 1024; // 2 MB

function cleanPhone($phone) {
    // remove non-digits
    $p = preg_replace('/\D+/', '', $phone);
    return $p;
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

$messages = [];
$summary = [
    'rows' => 0,
    'inserted' => 0,
    'skipped_invalid' => 0,
    'skipped_duplicate' => 0,
    'errors' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $messages[] = "Please choose a CSV file to upload.";
    } else {
        $file = $_FILES['csv_file'];

        // Basic checks
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $messages[] = "Only CSV files are allowed (file extension must be .csv).";
        } elseif ($file['size'] > $maxFileSize) {
            $messages[] = "File is too large. Max size is 2 MB.";
        } else {
            // Attempt to parse the CSV
            $tmp = $file['tmp_name'];

            if (($handle = fopen($tmp, 'r')) !== false) {
                // Read first row to detect header
                $firstRow = fgetcsv($handle);
                if ($firstRow === false) {
                    $messages[] = "CSV file appears empty or unreadable.";
                } else {
                    // Normalize header detection
                    $normalized = array_map(function($v){ return strtolower(trim($v)); }, $firstRow);
                    $hasHeader = false;
                    $expected = ['name','email','phone'];
                    if (count(array_intersect($expected, $normalized)) >= 2) {
                        $hasHeader = true;
                    } else {
                        rewind($handle);
                    }

                    // Prepare insert statements
                    $conn->beginTransaction();
                    try {
                        $insertStmt = $conn->prepare("INSERT INTO users (name, email, phone) VALUES (:name, :email, :phone)");
                        $checkStmt  = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");

                        // Loop rows
                        while (($row = fgetcsv($handle)) !== false) {
                            $summary['rows']++;

                            // If the row is empty, skip
                            $allEmpty = true;
                            foreach ($row as $c) { if (trim($c) !== '') { $allEmpty = false; break; } }
                            if ($allEmpty) continue;

                            // Normalize row length to at least 3 columns
                            $row = array_pad($row, 3, '');

                            $name  = trim($row[0]);
                            $email = trim($row[1]);
                            $phone = trim($row[2]);

                            // Basic validation
                            if ($email === '' || !isValidEmail($email) || $name === '') {
                                $summary['skipped_invalid']++;
                                continue;
                            }

                            // Clean phone
                            $phone = cleanPhone($phone);

                            // Check duplicate by email
                            $checkStmt->execute([':email' => $email]);
                            if ($checkStmt->fetch()) {
                                $summary['skipped_duplicate']++;
                                continue;
                            }

                            // Insert
                            try {
                                $insertStmt->execute([
                                    ':name' => $name,
                                    ':email' => $email,
                                    ':phone' => $phone
                                ]);
                                $summary['inserted']++;
                            } catch (PDOException $e) {
                                $summary['errors']++;
                            }
                        }

                        $conn->commit();
                        $messages[] = "Import finished successfully.";
                    } catch (Exception $e) {
                        $conn->rollBack();
                        $messages[] = "Import failed: " . $e->getMessage();
                    }

                    fclose($handle);
                }
            } else {
                $messages[] = "Unable to open uploaded CSV file.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import Users | Dashboard</title>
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
    padding: 40px 20px;
    transition: background 0.3s, color 0.3s;
}

.container {
    max-width: 800px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 26px;
    flex-wrap: wrap;
    gap: 12px;
}

.header h2 {
    font-size: 24px;
}

.header-actions {
    display: flex;
    gap: 12px;
    align-items: center;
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
    border-radius: 18px;
    border: 1px solid var(--card-border);
    padding: 32px;
}

.info-box {
    background: rgba(99, 102, 241, 0.1);
    border: 1px solid rgba(99, 102, 241, 0.3);
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 24px;
    font-size: 14px;
    color: var(--text);
}

.info-box code {
    background: var(--input-bg);
    padding: 2px 6px;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    color: #6366f1;
}

.message-box {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 20px;
    color: #22c55e;
    font-size: 14px;
}

.summary {
    background: var(--input-bg);
    border: 1px solid var(--input-border);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 24px;
}

.summary h4 {
    margin-bottom: 12px;
    color: var(--text);
}

.summary ul {
    list-style: none;
    padding: 0;
}

.summary li {
    padding: 6px 0;
    font-size: 14px;
    color: var(--text);
}

.summary .success { color: #22c55e; }
.summary .error { color: #ef4444; }
.summary .warning { color: #f59e0b; }

.file-upload-wrapper {
    position: relative;
    margin-bottom: 24px;
}

.file-upload {
    width: 100%;
    padding: 48px 24px;
    border: 2px dashed var(--input-border);
    border-radius: 12px;
    background: var(--input-bg);
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
    display: block;
}

.file-upload:hover {
    border-color: #6366f1;
    background: rgba(99, 102, 241, 0.05);
}

.file-upload input[type="file"] {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    opacity: 0;
    cursor: pointer;
    z-index: 10;
}

.file-upload-content {
    pointer-events: none;
}

.file-upload-icon {
    font-size: 48px;
    margin-bottom: 12px;
    opacity: 0.6;
}

.file-upload-text {
    color: var(--label-text);
    font-size: 14px;
    line-height: 1.6;
}

.file-upload-text strong {
    color: #6366f1;
    display: block;
    margin-bottom: 4px;
    font-size: 15px;
}

.btn-group {
    display: flex;
    gap: 12px;
}

.btn {
    flex: 1;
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

.btn-secondary {
    background: var(--btn-bg);
    color: #666;
    border: 1px solid var(--btn-border);
}

.btn-secondary:hover {
    background: var(--hover-bg);
    color: var(--text);
}

.btn-back {
    background: var(--btn-bg);
    color: #22c55e;
    border: 1px solid var(--btn-border);
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s ease;
    display: inline-block;
    white-space: nowrap;
}

.btn-back:hover {
    background: var(--hover-bg);
    transform: translateY(-1px);
}

/* Responsive */
@media (max-width: 768px) {
    body {
        padding: 20px 15px;
    }

    .card {
        padding: 24px 20px;
    }

    .btn-group {
        flex-direction: column;
    }

    .btn {
        width: 100%;
    }
    
    .header-actions {
        flex-wrap: nowrap;
    }
    
    .btn-back {
        font-size: 13px;
        padding: 8px 14px;
    }
}

@media (max-width: 480px) {
    .header {
        flex-direction: column;
        align-items: flex-start;
    }

    .header-actions {
        width: 100%;
        justify-content: space-between;
    }

    .file-upload {
        padding: 32px 16px;
    }
    
    .btn-back {
        font-size: 14px;
        padding: 10px 16px;
    }
}
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Import Users from CSV</h2>
        <div class="header-actions">
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
            <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>
        </div>
    </div>

    <div class="card">
        <div class="info-box">
            📋 CSV should contain columns in this order: <code>name,email,phone</code><br>
            Header row is optional. Maximum file size: 2MB.
        </div>

        <?php if (!empty($messages)): ?>
            <?php foreach ($messages as $m): ?>
                <div class="message-box"><?= htmlspecialchars($m) ?></div>
            <?php endforeach; ?>

            <div class="summary">
                <h4>Import Summary</h4>
                <ul>
                    <li>📊 Total rows processed: <strong><?= htmlspecialchars($summary['rows']) ?></strong></li>
                    <li class="success">✓ Successfully inserted: <strong><?= htmlspecialchars($summary['inserted']) ?></strong></li>
                    <li class="error">✗ Invalid/skipped rows: <strong><?= htmlspecialchars($summary['skipped_invalid']) ?></strong></li>
                    <li class="warning">⚠ Duplicate emails skipped: <strong><?= htmlspecialchars($summary['skipped_duplicate']) ?></strong></li>
                    <?php if ($summary['errors'] > 0): ?>
                    <li class="error">⚠ Insert errors: <strong><?= htmlspecialchars($summary['errors']) ?></strong></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="file-upload-wrapper">
                <label class="file-upload">
                    <input type="file" name="csv_file" accept=".csv,text/csv" required id="csvFileInput">
                    <div class="file-upload-content">
                        <div class="file-upload-icon">📄</div>
                        <div class="file-upload-text">
                            <strong>Click to upload</strong>
                            or drag and drop<br>
                            <span style="font-size: 12px; opacity: 0.7;">CSV files only (max 2MB)</span>
                        </div>
                    </div>
                </label>
            </div>

            <div class="btn-group">
                <button class="btn btn-primary" type="submit">Upload & Import</button>
                <a class="btn btn-secondary" href="index.php">Cancel</a>
            </div>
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

// File upload visual feedback
const fileInput = document.getElementById('csvFileInput');
const fileUploadContent = document.querySelector('.file-upload-content');

if (fileInput && fileUploadContent) {
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            const fileName = this.files[0].name;
            const fileSize = (this.files[0].size / 1024).toFixed(2);
            fileUploadContent.innerHTML = `
                <div class="file-upload-icon" style="color: #22c55e;">✓</div>
                <div class="file-upload-text">
                    <strong style="color: #22c55e;">${fileName}</strong>
                    <span style="font-size: 12px; opacity: 0.7;">${fileSize} KB - Ready to import</span>
                </div>
            `;
        }
    });
}
</script>

</body>
</html>