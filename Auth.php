<?php
// Role-based permissions
function hasPermission($required_role) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $role_hierarchy = [
        'admin' => 3,
        'editor' => 2,
        'viewer' => 1
    ];
    
    $user_level = $role_hierarchy[$_SESSION['user_role']] ?? 0;
    $required_level = $role_hierarchy[$required_role] ?? 999;
    
    return $user_level >= $required_level;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if (!hasPermission($role)) {
        http_response_code(403);
        die("Access Denied: You don't have permission to access this page.");
    }
}

function getRoleBadgeColor($role) {
    switch($role) {
        case 'admin': return '#ef4444';
        case 'editor': return '#f59e0b';
        case 'viewer': return '#6b7280';
        default: return '#6b7280';
    }
}

function getRoleIcon($role) {
    switch($role) {
        case 'admin': return '👑';
        case 'editor': return '✏️';
        case 'viewer': return '👁️';
        default: return '👤';
    }
}