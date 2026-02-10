<?php
include "db.php";

// Only editors and admins can export
requireRole('editor');

$type = $_GET['type'] ?? 'csv';

// Handle limit parameter
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Build query based on limit
if ($limit !== null && isset($_GET['page'])) {
    // Current page export
    $itemsPerPage = 5; // Same as index.php
    $offset = ($page - 1) * $itemsPerPage;
    $stmt = $conn->prepare("SELECT id, name, email, phone FROM users ORDER BY id ASC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} elseif ($limit !== null) {
    // Custom limit export
    $stmt = $conn->prepare("SELECT id, name, email, phone FROM users ORDER BY id ASC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
} else {
    // All users export
    $stmt = $conn->query("SELECT id, name, email, phone FROM users ORDER BY id ASC");
}

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($type === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="users.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Name','Email','Phone']);

    foreach ($users as $u) {
        // Format phone as text by prepending with tab character or single quote
        // This prevents Excel from interpreting it as a number
        $phone = "\t" . $u['phone']; // Tab character forces text format
        // OR use: $phone = "'" . $u['phone']; // Single quote also works
        
        fputcsv($out, [
            $u['id'],
            $u['name'],
            $u['email'],
            $phone
        ]);
    }
    fclose($out);
    exit;
}

/* ===================== PDF EXPORT ===================== */
if ($type === 'pdf') {
    // Create PDF content
    $pdf = "";
    
    // Header
    $pdf .= "%PDF-1.4\n";
    
    // Object 1: Catalog
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    
    // Object 2: Pages
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    
    // Object 3: Page
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
    
    // Create content stream
    $content = "";
    
    // Title
    $content .= "BT\n";
    $content .= "/F1 16 Tf\n";
    $content .= "200 770 Td\n";
    $content .= "(Users List) Tj\n";
    $content .= "ET\n";
    
    // Date
    $content .= "BT\n";
    $content .= "/F1 10 Tf\n";
    $content .= "200 750 Td\n";
    $content .= "(Generated on: " . date('Y-m-d H:i:s') . ") Tj\n";
    $content .= "ET\n\n";
    
    // Start data section
    $content .= "BT\n";
    $content .= "/F1 10 Tf\n";
    
    // Column positions (using fixed positions for alignment)
    $col_id = 50;     // ID column
    $col_name = 80;   // Name column  
    $col_email = 280; // Email column
    $col_phone = 470; // Phone column
    
    // Header row
    $y = 720;
    $content .= "1 0 0 1 $col_id $y Tm\n";
    $content .= "(ID) Tj\n";
    
    $content .= "1 0 0 1 $col_name $y Tm\n";
    $content .= "(Name) Tj\n";
    
    $content .= "1 0 0 1 $col_email $y Tm\n";
    $content .= "(Email) Tj\n";
    
    $content .= "1 0 0 1 $col_phone $y Tm\n";
    $content .= "(Phone) Tj\n";
    
    // Add user data rows
    $y = 700;
    
    foreach ($users as $user) {
        // ID
        $content .= "1 0 0 1 $col_id $y Tm\n";
        $content .= "(" . $user['id'] . ") Tj\n";
        
        // Name
        $name = $user['name'];
        if (strlen($name) > 25) {
            $name = substr($name, 0, 22) . "...";
        }
        $content .= "1 0 0 1 $col_name $y Tm\n";
        $content .= "(" . $name . ") Tj\n";
        
        // Email
        $email = $user['email'];
        if (strlen($email) > 30) {
            $email = substr($email, 0, 27) . "...";
        }
        $content .= "1 0 0 1 $col_email $y Tm\n";
        $content .= "(" . $email . ") Tj\n";
        
        // Phone
        $content .= "1 0 0 1 $col_phone $y Tm\n";
        $content .= "(" . $user['phone'] . ") Tj\n";
        
        $y -= 15; // Move to next row
        
        // Stop if we run out of space
        if ($y < 50) {
            break;
        }
    }
    
    $content .= "ET\n";
    
    // Footer
    $content .= "BT\n";
    $content .= "/F1 10 Tf\n";
    $content .= "1 0 0 1 50 30 Tm\n";
    $content .= "(Total Users: " . count($users) . ") Tj\n";
    $content .= "ET\n";
    
    // Object 4: Content
    $contentLength = strlen($content);
    $pdf .= "4 0 obj\n<< /Length " . $contentLength . " >>\nstream\n" . $content . "\nendstream\nendobj\n";
    
    // Object 5: Font (using Courier for monospace alignment)
    $pdf .= "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";
    
    // Fixed xref table
    $pdf .= "xref\n0 6\n";
    $pdf .= "0000000000 65535 f \n";
    $pdf .= "0000000009 00000 n \n";
    $pdf .= "0000000054 00000 n \n";
    $pdf .= "0000000127 00000 n \n";
    $pdf .= "0000000250 00000 n \n";
    $pdf .= "0000000352 00000 n \n";
    
    // Trailer
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\n";
    $pdf .= "startxref\n400\n%%EOF";
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="users_' . date('Ymd_His') . '.pdf"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    
    echo $pdf;
    exit;
}

echo "Invalid export type.";