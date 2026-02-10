<?php
include "db.php";

// Require login to access dashboard
requireLogin();

/* HANDLE BULK DELETE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    // Only admins can bulk delete
    requireRole('admin');
    
    if (!empty($_POST['selected_users']) && is_array($_POST['selected_users'])) {
        $placeholders = str_repeat('?,', count($_POST['selected_users']) - 1) . '?';
        $stmt = $conn->prepare("DELETE FROM users WHERE id IN ($placeholders)");
        $stmt->execute($_POST['selected_users']);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

/* PAGINATION */
$limit  = 5;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* SEARCH - Enhanced to search by name, email, and phone */
$search = trim($_GET['search'] ?? '');
$where  = '';
$params = [];

if ($search !== '') {
    $where        = "WHERE (name LIKE :q OR email LIKE :q OR phone LIKE :q)";
    $params['q']  = "%$search%";
}

/* SORTING */
$allowed_columns = ['id', 'name', 'email', 'phone', 'role'];
$sort_column     = $_GET['sort'] ?? 'id';
$sort_direction  = (isset($_GET['dir']) && strtoupper($_GET['dir']) === 'DESC') ? 'DESC' : 'ASC';

if (!in_array($sort_column, $allowed_columns)) {
    $sort_column = 'id';
}

/* COUNT */
$countStmt = $conn->prepare("SELECT COUNT(*) FROM users $where");
$countStmt->execute($params);
$total_results = $countStmt->fetchColumn();
$total_pages   = ceil($total_results / $limit);

/* FETCH USERS */
$sql = "SELECT id, name, email, phone, role FROM users $where 
        ORDER BY $sort_column $sort_direction 
        LIMIT $limit OFFSET $offset";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>

<style>
/* Theme Variables */
:root {
    --bg: #050505;
    --text: #eee;
    --card-bg: #0b0b0b;
    --card-border: #1f1f1f;
    --search-bg: #070707;
    --search-border: #222;
    --search-text: #ddd;
    --table-border: #1f1f1f;
    --th-text: #666;
    --hover-bg: #111;
    --modal-bg: #0b0b0b;
    --modal-text: #eee;
    --modal-overlay: rgba(0,0,0,0.6);
    --btn-border: #222;
    --btn-bg: #0b0b0b;
}

[data-theme="light"] {
    --bg: #f8fafc;
    --text: #0f172a;
    --card-bg: #ffffff;
    --card-border: #e2e8f0;
    --search-bg: #ffffff;
    --search-border: #cbd5e1;
    --search-text: #334155;
    --table-border: #e2e8f0;
    --th-text: #64748b;
    --hover-bg: #f1f5f9;
    --modal-bg: #ffffff;
    --modal-text: #0f172a;
    --modal-overlay: rgba(0,0,0,0.5);
    --btn-border: #cbd5e1;
    --btn-bg: #ffffff;
}

/* Base */
* {
    box-sizing: border-box;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: Inter, system-ui, Arial, sans-serif;
    padding: 20px;
    margin: 0;
    transition: background 0.3s, color 0.3s;
}

.container { 
    max-width: 1200px; 
    margin: auto; 
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 26px;
    gap: 15px;
    flex-wrap: wrap;
}

.header h2 {
    margin: 0;
    font-size: 24px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 10px;
}

.user-info-text {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.user-name {
    font-weight: 600;
    font-size: 14px;
}

.user-role {
    font-size: 12px;
    color: var(--th-text);
}

.role-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.role-badge.admin { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
.role-badge.editor { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
.role-badge.viewer { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

.header-actions { 
    display: flex; 
    gap: 12px; 
    align-items: center;
    flex-wrap: wrap;
}

/* Unified button style */
.btn {
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: 600;
    border: 1px solid var(--btn-border);
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    font-size: 14px;
    background: var(--btn-bg);
    color: var(--text);
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn:hover {
    background: var(--hover-bg);
    transform: translateY(-1px);
}

/* Accent colors for different buttons */
.btn-add           { color: #3b82f6; }
.btn-export        { color: #22c55e; }
.btn-import        { color: #f59e0b; }
.btn-delete-multiple { color: #ef4444; }
.btn-delete-selected { 
    color: #ef4444; 
    background: rgba(239, 68, 68, 0.1);
    border-color: rgba(239, 68, 68, 0.3);
}
.btn-cancel-selection {
    color: #6b7280;
    background: rgba(107, 114, 128, 0.1);
    border-color: rgba(107, 114, 128, 0.3);
}
.btn-logout {
    color: #ef4444;
}

/* Selection mode */
body:not(.selection-mode) .user-checkbox,
body:not(.selection-mode) .user-checkbox-mobile,
body:not(.selection-mode) .select-all-wrapper {
    display: none;
}

.selection-mode .btn-delete-multiple {
    display: none !important;
}

.selection-mode .user-checkbox,
.selection-mode .user-checkbox-mobile,
.selection-mode .select-all-wrapper {
    display: block;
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

/* Card */
.card {
    background: var(--card-bg);
    border-radius: 18px;
    border: 1px solid var(--card-border);
    overflow: hidden;
    padding-top: 10px;
}

.search-wrapper {
    position: relative;
    margin: 12px 16px 20px;
    width: calc(100% - 32px);
}

.search-box {
    width: 100%;
    padding: 14px 40px 14px 18px;
    background: var(--search-bg);
    border: 1px solid var(--search-border);
    border-radius: 12px;
    color: var(--search-text);
    font-size: 15px;
    outline: none;
    box-sizing: border-box;
}

.search-box:focus {
    box-shadow: 0 0 0 3px rgba(99,102,241,0.06);
    border-color: #333;
}

.clear-search {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--th-text);
    font-size: 20px;
    cursor: pointer;
    padding: 0 8px;
    line-height: 1;
    display: none;
}

.clear-search:hover { color: var(--text); }
.clear-search.visible { display: block; }

/* Table styles for desktop */
.table-view {
    display: block;
}

.mobile-view {
    display: none;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

thead {
    background: var(--card-bg);
    position: sticky;
    top: 0;
    z-index: 10;
}

th {
    text-align: left;
    padding: 14px 16px;
    font-weight: 600;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--th-text);
    border-bottom: 1px solid var(--table-border);
}

th.sortable {
    cursor: pointer;
    user-select: none;
}

th.sortable:hover {
    background: var(--hover-bg);
}

td {
    padding: 16px;
    border-bottom: 1px solid var(--table-border);
    color: var(--text);
}

tr:hover {
    background: var(--hover-bg);
}

.actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.actions a {
    color: var(--text);
    text-decoration: none;
    font-size: 18px;
    transition: transform 0.2s;
}

.actions a:hover {
    transform: scale(1.2);
}

.action-edit { color: #3b82f6; }
.action-delete { color: #ef4444; }

.action-disabled {
    opacity: 0.3;
    cursor: not-allowed !important;
    pointer-events: none;
}

/* Mobile Cards */
@media (max-width: 768px) {
    .table-view { display: none; }
    .mobile-view { display: block; }
    
    .header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .header-actions {
        justify-content: space-between;
    }
    
    .user-info {
        order: -1;
        width: 100%;
    }
}

.user-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    padding: 16px;
    margin: 0 16px 12px;
    transition: all 0.2s;
    position: relative;
}

.user-card:hover {
    background: var(--hover-bg);
}

.user-card.selected {
    border-color: #6366f1;
    background: rgba(99, 102, 241, 0.05);
}

.user-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.user-card-name {
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 4px;
}

.user-card-id {
    font-size: 12px;
    color: var(--th-text);
}

.user-card-body {
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 14px;
    margin-bottom: 12px;
}

.user-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 12px;
    border-top: 1px solid var(--table-border);
}

.user-checkbox,
.user-checkbox-mobile {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

.select-all-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 16px 12px;
    font-size: 14px;
    color: var(--th-text);
}

/* Pagination */
.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 16px 16px;
    flex-wrap: wrap;
    gap: 16px;
}

.page-info {
    font-size: 14px;
    color: var(--th-text);
}

.pagination {
    display: flex;
    gap: 8px;
    align-items: center;
}

.pagination a,
.pagination span {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s;
    border: 1px solid var(--btn-border);
    background: var(--btn-bg);
    color: var(--text);
}

.pagination a:hover {
    background: var(--hover-bg);
    transform: translateY(-1px);
}

.pagination .current {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    border-color: transparent;
}

.pagination .disabled {
    opacity: 0.4;
    pointer-events: none;
}

/* Modals */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: var(--modal-overlay);
    backdrop-filter: blur(4px);
    z-index: 1000;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal {
    background: var(--modal-bg);
    border-radius: 18px;
    padding: 32px;
    max-width: 480px;
    width: 100%;
    border: 1px solid var(--card-border);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal h3 {
    margin: 0 0 12px;
    font-size: 22px;
    color: var(--modal-text);
}

.modal p {
    color: var(--th-text);
    margin-bottom: 24px;
    line-height: 1.6;
}

.modal-actions {
    display: flex;
    gap: 12px;
}

.btn-danger {
    flex: 1;
    background: #ef4444;
    color: white;
    border: none;
}

.btn-danger:hover {
    background: #dc2626;
}

.btn-cancel {
    flex: 1;
}

/* Export modal specific styles */
.export-options {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.export-option-group {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.export-label {
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--th-text);
}

.radio-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.radio-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--card-border);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
}

.radio-option:hover {
    background: var(--hover-bg);
    border-color: #6366f1;
}

.radio-option input[type="radio"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.radio-option span {
    font-size: 14px;
    color: var(--text);
}

.btn-format {
    flex: 1;
    padding: 12px;
    border-radius: 10px;
    border: 1px solid var(--btn-border);
    background: var(--btn-bg);
    color: var(--text);
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-format:hover {
    background: var(--hover-bg);
    transform: translateY(-2px);
    border-color: #6366f1;
}

/* Success message */
.success-msg {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #22c55e;
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-size: 14px;
    text-align: center;
}

/* Responsive */
@media (max-width: 480px) {
    body {
        padding: 12px;
    }

    .header h2 {
        font-size: 20px;
    }

    .btn {
        padding: 9px 14px;
        font-size: 13px;
    }

    .modal {
        padding: 24px 20px;
    }

    .modal-actions {
        flex-direction: column;
    }
}
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>User Management</h2>
        
        <div class="user-info">
            <div class="user-info-text">
                <div class="user-name">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></div>
                <div class="user-role">
                    <span class="role-badge <?= $_SESSION['user_role'] ?>">
                        <?= getRoleIcon($_SESSION['user_role']) ?> <?= htmlspecialchars(ucfirst($_SESSION['user_role'])) ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="header-actions">
            <?php if (hasPermission('admin')): ?>
                <a href="user_dashboard.php" class="btn" style="color: #8b5cf6;">👤 User Dashboard</a>
            <?php endif; ?>
            
            <?php if (hasPermission('editor')): ?>
                <a href="create.php" class="btn btn-add">➕ Add User</a>
            <?php endif; ?>
            
            <?php if (hasPermission('editor')): ?>
                <button class="btn btn-export" onclick="openExportModal()">📥 Export</button>
            <?php endif; ?>
            
            <?php if (hasPermission('admin')): ?>
                <a href="import.php" class="btn btn-import">📤 Import</a>
            <?php endif; ?>
            
            <?php if (hasPermission('admin')): ?>
                <button class="btn btn-delete-multiple" id="deleteMultipleBtn" onclick="toggleSelectionMode()">🗑️ Delete Multiple</button>
                <button class="btn btn-delete-selected" id="deleteSelectedBtn" style="display: none;" onclick="confirmBulkDelete()">Delete Selected</button>
                <button class="btn btn-cancel-selection" id="cancelSelectionBtn" style="display: none;" onclick="toggleSelectionMode()">Cancel</button>
            <?php endif; ?>
            
            <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>
            
            <a href="logout.php" class="btn btn-logout">🚪 Logout</a>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="success-msg">
            ✓ <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="search-wrapper">
            <form id="searchForm" method="GET">
                <input 
                    type="text" 
                    name="search" 
                    id="searchInput"
                    class="search-box" 
                    placeholder="Search by name, email or phone..." 
                    value="<?= htmlspecialchars($search) ?>"
                >
                <button type="button" id="clearSearch" class="clear-search">✕</button>
            </form>
        </div>

        <!-- Desktop Table View -->
        <div class="table-view">
            <form id="bulkDeleteForm" method="POST">
                <table>
                    <thead>
                        <tr>
                            <th class="select-all-wrapper" style="width: 40px;">
                                <input type="checkbox" id="selectAll" class="user-checkbox">
                            </th>
                            <th class="sortable" onclick="location.href='?sort=id&dir=<?= ($sort_column === 'id' && $sort_direction === 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search) ?>'">
                                ID <?= $sort_column === 'id' ? ($sort_direction === 'ASC' ? '▲' : '▼') : '' ?>
                            </th>
                            <th class="sortable" onclick="location.href='?sort=name&dir=<?= ($sort_column === 'name' && $sort_direction === 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search) ?>'">
                                Name <?= $sort_column === 'name' ? ($sort_direction === 'ASC' ? '▲' : '▼') : '' ?>
                            </th>
                            <th class="sortable" onclick="location.href='?sort=email&dir=<?= ($sort_column === 'email' && $sort_direction === 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search) ?>'">
                                Email <?= $sort_column === 'email' ? ($sort_direction === 'ASC' ? '▲' : '▼') : '' ?>
                            </th>
                            <th class="sortable" onclick="location.href='?sort=phone&dir=<?= ($sort_column === 'phone' && $sort_direction === 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search) ?>'">
                                Phone <?= $sort_column === 'phone' ? ($sort_direction === 'ASC' ? '▲' : '▼') : '' ?>
                            </th>
                            <th class="sortable" onclick="location.href='?sort=role&dir=<?= ($sort_column === 'role' && $sort_direction === 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search) ?>'">
                                Role <?= $sort_column === 'role' ? ($sort_direction === 'ASC' ? '▲' : '▼') : '' ?>
                            </th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--th-text);">
                                    No users found<?= $search ? ' matching "'.htmlspecialchars($search).'"' : '' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $row): ?>
                                <tr>
                                    <td class="user-checkbox">
                                        <input type="checkbox" name="selected_users[]" value="<?= $row['id'] ?>" class="user-checkbox">
                                    </td>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['phone']) ?></td>
                                    <td>
                                        <span class="role-badge <?= htmlspecialchars($row['role']) ?>">
                                            <?= getRoleIcon($row['role']) ?> <?= htmlspecialchars(ucfirst($row['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php 
                                            // Users can edit themselves, or editors+ can edit anyone
                                            $canEdit = $_SESSION['user_id'] == $row['id'] || hasPermission('editor');
                                            // Only admins can delete
                                            $canDelete = hasPermission('admin');
                                            ?>
                                            
                                            <a href="edit.php?id=<?= $row['id'] ?>" 
                                               class="action-edit <?= !$canEdit ? 'action-disabled' : '' ?>"
                                               <?= !$canEdit ? 'title="No permission"' : '' ?>>
                                                ✏️
                                            </a>
                                            
                                            <a href="javascript:void(0)" 
                                               onclick="<?= $canDelete ? "confirmDelete({$row['id']})" : '' ?>"
                                               class="action-delete <?= !$canDelete ? 'action-disabled' : '' ?>"
                                               <?= !$canDelete ? 'title="No permission"' : '' ?>>
                                                🗑️
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </form>
        </div>

        <!-- Mobile Card View -->
        <div class="mobile-view">
            <div class="select-all-wrapper">
                <input type="checkbox" id="selectAllMobile" class="user-checkbox">
                <label for="selectAllMobile">Select All</label>
            </div>
            
            <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 40px; color: var(--th-text);">
                    No users found<?= $search ? ' matching "'.htmlspecialchars($search).'"' : '' ?>
                </div>
            <?php else: ?>
                <?php foreach ($users as $row): ?>
                    <?php 
                    $canEdit = $_SESSION['user_id'] == $row['id'] || hasPermission('editor');
                    $canDelete = hasPermission('admin');
                    ?>
                    <div class="user-card">
                        <div class="user-card-header">
                            <div>
                                <div class="user-card-name"><?= htmlspecialchars($row['name']) ?></div>
                                <div class="user-card-id">ID: <?= htmlspecialchars($row['id']) ?></div>
                            </div>
                            <input type="checkbox" value="<?= $row['id'] ?>" class="user-checkbox-mobile">
                        </div>
                        <div class="user-card-body">
                            <div>📧 <?= htmlspecialchars($row['email']) ?></div>
                            <div>📱 <?= htmlspecialchars($row['phone']) ?></div>
                            <div>
                                <span class="role-badge <?= htmlspecialchars($row['role']) ?>">
                                    <?= getRoleIcon($row['role']) ?> <?= htmlspecialchars(ucfirst($row['role'])) ?>
                                </span>
                            </div>
                        </div>
                        <div class="user-card-footer">
                            <div class="actions">
                                <a href="edit.php?id=<?= $row['id'] ?>" 
                                   class="action-edit <?= !$canEdit ? 'action-disabled' : '' ?>"
                                   <?= !$canEdit ? 'title="No permission"' : '' ?>>
                                    ✏️ Edit
                                </a>
                                <a href="javascript:void(0)" 
                                   onclick="<?= $canDelete ? "confirmDelete({$row['id']})" : '' ?>"
                                   class="action-delete <?= !$canDelete ? 'action-disabled' : '' ?>"
                                   <?= !$canDelete ? 'title="No permission"' : '' ?>>
                                    🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-wrapper">
            <div class="page-info">
                Page <?= $page ?> of <?= $total_pages ?> (<?= $total_results ?> total)
            </div>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&sort=<?= $sort_column ?>&dir=<?= $sort_direction ?>">◀ Prev</a>
                <?php else: ?>
                    <span class="disabled">◀ Prev</span>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                
                for ($i = $start; $i <= $end; $i++):
                    if ($i == $page):
                ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&sort=<?= $sort_column ?>&dir=<?= $sort_direction ?>"><?= $i ?></a>
                <?php 
                    endif;
                endfor;
                ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&sort=<?= $sort_column ?>&dir=<?= $sort_direction ?>">Next ▶</a>
                <?php else: ?>
                    <span class="disabled">Next ▶</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Single Delete Confirmation Modal -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal">
        <h3>Confirm Deletion</h3>
        <p>Are you sure you want to delete this user? This action cannot be undone.</p>
        <div class="modal-actions">
            <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            <button class="btn btn-cancel" onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- Bulk Delete Confirmation Modal -->
<div class="modal-overlay" id="bulkDeleteModal">
    <div class="modal">
        <h3>Confirm Bulk Deletion</h3>
        <p>Are you sure you want to delete <strong id="selectedCount">0</strong> selected user(s)? This action cannot be undone.</p>
        <div class="modal-actions">
            <button class="btn btn-danger" onclick="submitBulkDelete()">Delete All</button>
            <button class="btn btn-cancel" onclick="closeBulkDeleteModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal-overlay" id="exportModal">
    <div class="modal">
        <h3>Export Users</h3>
        <p style="margin-bottom: 20px;">Choose export options:</p>
        
        <div class="export-options">
            <div class="export-option-group">
                <label class="export-label">Number of entries</label>
                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="exportCount" value="all" checked>
                        <span>All users (<?= $total_results ?>)</span>
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="exportCount" value="current">
                        <span>Current page only (<?= min($limit, count($users)) ?>)</span>
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="exportCount" value="custom">
                        <span>Custom amount</span>
                    </label>
                </div>
                
                <div id="customCountInput" style="display: none; margin-top: 12px;">
                    <input type="number" 
                           id="customCount" 
                           min="1" 
                           max="<?= $total_results ?>" 
                           value="10" 
                           placeholder="Enter number of entries"
                           style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid var(--search-border); background: var(--search-bg); color: var(--search-text);">
                </div>
            </div>
            
            <div class="export-option-group">
                <label class="export-label">Export format</label>
                <div style="display: flex; gap: 10px;">
                    <button class="btn-format" onclick="exportData('csv')">📄 CSV</button>
                    <button class="btn-format" onclick="exportData('pdf')">📕 PDF</button>
                </div>
            </div>
        </div>
        
        <div class="modal-actions" style="margin-top: 24px;">
            <button class="btn btn-cancel" onclick="closeExportModal()">Cancel</button>
        </div>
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

// Search clear button
const searchInput = document.getElementById('searchInput');
const clearBtn     = document.getElementById('clearSearch');

function toggleClearButton() {
    clearBtn.classList.toggle('visible', searchInput.value.trim().length > 0);
}

searchInput.addEventListener('input', toggleClearButton);

clearBtn.addEventListener('click', () => {
    searchInput.value = '';
    toggleClearButton();
    document.getElementById('searchForm').submit();
});

toggleClearButton();

// Single Delete
let deleteUserId = null;

function confirmDelete(id) {
    deleteUserId = id;
    openModal();
}

function openModal(){ document.getElementById('confirmModal').style.display='flex'; }
function closeModal(){ 
    document.getElementById('confirmModal').style.display='none';
    deleteUserId = null;
}

document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if (deleteUserId) {
        window.location.href = 'delete.php?id=' + deleteUserId;
    }
});

// Export & Modal
function openExportModal(){ document.getElementById('exportModal').style.display='flex'; }
function closeExportModal(){ document.getElementById('exportModal').style.display='none'; }

function exportData(format) {
    const countType = document.querySelector('input[name="exportCount"]:checked').value;
    let limit = '';
    
    if (countType === 'current') {
        limit = '&limit=<?= count($users) ?>&page=<?= $page ?>';
    } else if (countType === 'custom') {
        const customValue = document.getElementById('customCount').value;
        if (customValue && customValue > 0) {
            limit = '&limit=' + customValue;
        }
    }
    // 'all' means no limit parameter
    
    window.location.href = 'export.php?type=' + format + limit;
}

// Handle custom count radio selection
document.addEventListener('DOMContentLoaded', function() {
    const radios = document.querySelectorAll('input[name="exportCount"]');
    const customInput = document.getElementById('customCountInput');
    
    radios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'custom') {
                customInput.style.display = 'block';
                document.getElementById('customCount').focus();
            } else {
                customInput.style.display = 'none';
            }
        });
    });
});

// Selection Mode & Bulk Delete Functionality
const deleteMultipleBtn    = document.getElementById('deleteMultipleBtn');
const deleteSelectedBtn    = document.getElementById('deleteSelectedBtn');
const cancelSelectionBtn   = document.getElementById('cancelSelectionBtn');
const selectAllCheckbox    = document.getElementById('selectAll');
const selectAllMobile      = document.getElementById('selectAllMobile');
const userCheckboxes       = document.querySelectorAll('.user-checkbox');
const userCheckboxesMobile = document.querySelectorAll('.user-checkbox-mobile');
const allCheckboxes        = [...userCheckboxes, ...userCheckboxesMobile];
let selectionMode          = false;

// Toggle selection mode
function toggleSelectionMode() {
    selectionMode = !selectionMode;
    
    if (selectionMode) {
        document.body.classList.add('selection-mode');
        if (deleteMultipleBtn) deleteMultipleBtn.style.display = 'none';
        if (cancelSelectionBtn) cancelSelectionBtn.style.display = 'inline-block';
        updateBulkDeleteButton();
    } else {
        document.body.classList.remove('selection-mode');
        if (deleteMultipleBtn) deleteMultipleBtn.style.display  = 'inline-block';
        if (deleteSelectedBtn) deleteSelectedBtn.style.display  = 'none';
        if (cancelSelectionBtn) cancelSelectionBtn.style.display = 'none';
        
        // Uncheck all checkboxes
        allCheckboxes.forEach(cb => cb.checked = false);
        if (selectAllCheckbox) selectAllCheckbox.checked = false;
        if (selectAllMobile) selectAllMobile.checked = false;
        
        // Remove selected state from cards
        document.querySelectorAll('.user-card.selected').forEach(card => {
            card.classList.remove('selected');
        });
    }
}

function updateBulkDeleteButton() {
    if (!selectionMode) return;
    
    const checkedCount = allCheckboxes.filter(cb => cb.checked).length;
    
    if (checkedCount > 0 && deleteSelectedBtn) {
        deleteSelectedBtn.style.display = 'inline-block';
        deleteSelectedBtn.textContent   = `Delete Selected (${checkedCount})`;
    } else if (deleteSelectedBtn) {
        deleteSelectedBtn.style.display = 'none';
        deleteSelectedBtn.textContent   = 'Delete Selected';
    }
}

// Select all functionality (desktop)
if (selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', function() {
        userCheckboxes.forEach(cb => {
            cb.checked = this.checked;
        });
        updateBulkDeleteButton();
    });
}

// Select all functionality (mobile)
if (selectAllMobile) {
    selectAllMobile.addEventListener('change', function() {
        userCheckboxesMobile.forEach(cb => {
            cb.checked = this.checked;
            const card = cb.closest('.user-card');
            if (card) {
                card.classList.toggle('selected', this.checked);
            }
        });
        updateBulkDeleteButton();
    });
}

// Individual checkbox listeners
allCheckboxes.forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        // Update select all checkbox state
        if (selectAllCheckbox && userCheckboxes.length > 0) {
            const allChecked  = Array.from(userCheckboxes).every(cb => cb.checked);
            const someChecked = Array.from(userCheckboxes).some(cb => cb.checked);
            selectAllCheckbox.checked       = allChecked;
            selectAllCheckbox.indeterminate = someChecked && !allChecked;
        }
        
        if (selectAllMobile && userCheckboxesMobile.length > 0) {
            const allChecked  = Array.from(userCheckboxesMobile).every(cb => cb.checked);
            const someChecked = Array.from(userCheckboxesMobile).some(cb => cb.checked);
            selectAllMobile.checked       = allChecked;
            selectAllMobile.indeterminate = someChecked && !allChecked;
        }
        
        // Update card selection state (mobile)
        if (this.classList.contains('user-checkbox-mobile')) {
            const card = this.closest('.user-card');
            if (card) {
                card.classList.toggle('selected', this.checked);
            }
        }
        
        updateBulkDeleteButton();
    });
});

// Bulk delete confirmation
function confirmBulkDelete() {
    const checkedBoxes = allCheckboxes.filter(cb => cb.checked);
    if (checkedBoxes.length === 0) {
        alert('Please select at least one user to delete.');
        return;
    }
    
    document.getElementById('selectedCount').textContent = checkedBoxes.length;
    document.getElementById('bulkDeleteModal').style.display = 'flex';
}

function closeBulkDeleteModal() {
    document.getElementById('bulkDeleteModal').style.display = 'none';
}

function submitBulkDelete() {
    const form = document.getElementById('bulkDeleteForm');
    
    // For mobile view, we need to add the selected checkboxes to the form
    const mobileChecked = Array.from(userCheckboxesMobile).filter(cb => cb.checked);
    mobileChecked.forEach(cb => {
        const hiddenInput   = document.createElement('input');
        hiddenInput.type    = 'hidden';
        hiddenInput.name    = 'selected_users[]';
        hiddenInput.value   = cb.value;
        form.appendChild(hiddenInput);
    });
    
    const hiddenSubmit = document.createElement('input');
    hiddenSubmit.type  = 'hidden';
    hiddenSubmit.name  = 'bulk_delete';
    hiddenSubmit.value = '1';
    form.appendChild(hiddenSubmit);
    
    form.submit();
}
</script>

</body>
</html>