<?php
include "db.php";

// ============================================
// ROLE-BASED PROTECTION: Only Admin can delete
// ============================================
requireLogin();

// Check if user is admin
if (!hasPermission('admin')) {
    http_response_code(403);
    die('<div style="text-align:center; padding:50px; font-family:Arial;">
         <h1>❌ Access Denied</h1>
         <p>You do not have permission to delete users.</p>
         <p>Only Admins can delete users.</p>
         <a href="' . ($_SESSION['user_role'] === 'editor' ? 'user_dashboard.php' : 'index.php') . '" style="color:#667eea;">← Go Back</a>
         </div>');
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Prepare the delete statement
        $sql = "DELETE FROM users WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        // Execute the deletion
        $stmt->execute(['id' => $id]);

        // Redirect back to admin dashboard (only admins can delete)
        header("Location: index.php?reorder=true&msg=User deleted successfully");
        exit;

    } catch (PDOException $e) {
        // If something goes wrong, send the error message back
        header("Location: index.php?msg=Error: " . urlencode($e->getMessage()));
        exit;
    }
} else {
    // If no ID was provided, redirect to appropriate dashboard
    $redirectUrl = $_SESSION['user_role'] === 'admin' ? 'index.php' : 'user_dashboard.php';
    header("Location: $redirectUrl");
    exit;
}
?>