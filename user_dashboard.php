<?php
include "db.php";
requireLogin();

// Redirect admin
if ($_SESSION['user_role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}

$userId    = $_SESSION['user_id'];
$userName  = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'];

// Last login
$userStmt = $conn->prepare("SELECT last_login FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$userInfo  = $userStmt->fetch(PDO::FETCH_ASSOC);
$lastLogin = $userInfo['last_login'] ?? null;

// Pagination
$itemsPerPage = 5;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $itemsPerPage;

$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPages = max(1, ceil($totalUsers / $itemsPerPage));

// Fetch users
$stmt = $conn->prepare("SELECT id, name, email, phone, role FROM users ORDER BY id ASC LIMIT :l OFFSET :o");
$stmt->bindValue(':l', $itemsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':o', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

function badge($role){
    $map=[
        'admin'=>'<span class="badge bg-danger">Admin</span>',
        'editor'=>'<span class="badge bg-warning text-dark">Editor</span>',
        'viewer'=>'<span class="badge bg-secondary">Viewer</span>'
    ];
    return $map[$role] ?? '<span class="badge bg-secondary">User</span>';
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
--bg:#f1f5f9;
--card:#ffffff;
--card2:#e2e8f0;
--text:#0f172a;
--muted:#64748b;
--border:#cbd5e1;
--accent:#6366f1;
--accent2:#8b5cf6;
--table-row-bg: #ffffff;
--table-text: #0f172a;
}

[data-theme="dark"]{
--bg:#0b0f14;
--card:#121821;
--card2:#1a2230;
--text:#ffffff; /* Changed to white */
--muted:#9aa4af;
--border:#1f2933;
--accent:#6366f1;
--accent2:#8b5cf6;
--table-row-bg: #121821;
--table-text: #ffffff; /* Changed to white */
}

body{
background:var(--bg);
color:var(--text);
min-height:100vh;
font-family:Segoe UI,system-ui,Arial;
transition:.25s;
}

.navbar{
background:var(--card) !important;
border-bottom:1px solid var(--border);
}

.navbar-brand, .navbar-nav .nav-link {
    color: var(--text) !important;
}

.card-dark{
background:var(--card);
border:1px solid var(--border);
border-radius:14px;
box-shadow:0 4px 14px rgba(0,0,0,.08);
}

.welcome{
background:linear-gradient(135deg,var(--accent),var(--accent2));
border-radius:14px;
padding:25px;
color:#fff;
}

.table{
background: var(--card);
border-radius: 10px;
overflow: hidden;
border: 1px solid var(--border);
}

.table thead th{
background:var(--card2);
color:var(--muted);
border-color:var(--border);
padding: 15px 20px;
font-weight: 600;
}

.table td{
border-color:var(--border);
padding: 15px 20px;
background: var(--table-row-bg);
color: var(--table-text) !important; /* Added table text color */
transition: background-color 0.2s;
}

.table tbody tr{
background: var(--table-row-bg);
color: var(--table-text) !important;
}

.table tbody tr:hover{
background:var(--card2);
}

/* Force white text in all table cells in dark mode */
[data-theme="dark"] .table td,
[data-theme="dark"] .table th,
[data-theme="dark"] .table {
    color: #ffffff !important;
}

.page-link{
background:var(--card);
border:1px solid var(--border);
color:var(--text);
}

.page-item.active .page-link{
background:var(--accent);
border:none;
color:#fff;
}

.permission{
background:var(--card2);
border:1px solid var(--border);
padding:12px;
border-radius:10px;
margin-bottom:15px;
color: var(--text);
}

.avatar{
width:70px;
height:70px;
border-radius:50%;
display:flex;
align-items:center;
justify-content:center;
background:linear-gradient(135deg,var(--accent),var(--accent2));
font-weight:bold;
font-size:22px;
color:#fff;
}

.theme-toggle{
cursor:pointer;
font-size:18px;
border:1px solid var(--border);
padding:6px 12px;
border-radius:8px;
background:var(--card);
color: var(--text);
}

/* Fix for user name in navbar */
.user-name-display {
    color: var(--text) !important;
}

/* Fix for logout button text */
.btn-outline-secondary {
    color: var(--text) !important;
    border-color: var(--border) !important;
}

.btn-outline-secondary:hover {
    background-color: var(--card2) !important;
    border-color: var(--border) !important;
    color: var(--text) !important;
}

/* Profile card text */
.card-dark b,
.card-dark p,
.card-dark small {
    color: var(--text) !important;
}

/* Permission text */
.permission {
    color: var(--text) !important;
}

/* User name and email in profile */
.ms-3 b, .ms-3 small {
    color: var(--text) !important;
}

/* Pagination text */
.page-link {
    color: var(--text) !important;
}

/* Force white text in dark mode for all text elements */
[data-theme="dark"] body,
[data-theme="dark"] .card-dark,
[data-theme="dark"] .card-dark b,
[data-theme="dark"] .card-dark p,
[data-theme="dark"] .card-dark small,
[data-theme="dark"] .ms-3 b,
[data-theme="dark"] .ms-3 small,
[data-theme="dark"] .permission,
[data-theme="dark"] .user-name-display,
[data-theme="dark"] .page-link:not(.active) {
    color: #ffffff !important;
}

/* Fix for active pagination */
[data-theme="dark"] .page-item.active .page-link {
    color: #ffffff !important;
}

/* Make sure buttons have proper text in dark mode */
[data-theme="dark"] .btn-outline-secondary {
    color: #ffffff !important;
    border-color: var(--border) !important;
}

[data-theme="dark"] .btn-outline-secondary:hover {
    color: #ffffff !important;
}
</style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar">
<div class="container">
<span class="navbar-brand">User Dashboard</span>

<div class="d-flex align-items-center gap-3">
<button class="theme-toggle" id="themeBtn">🌙</button>
<?= badge($userRole) ?>
<span class="user-name-display"><?= htmlspecialchars($userName) ?></span>
<a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
</div>
</div>
</nav>

<div class="container py-4">

<div class="welcome mb-4">
<h4>Welcome, <?= htmlspecialchars($userName) ?></h4>
<small>Role: <?= ucfirst($userRole) ?></small>
</div>

<?php if($userRole==='viewer'): ?>
<div class="permission">Read-only access</div>
<?php endif; ?>

<?php if($userRole==='editor'): ?>
<div class="permission">Editor: Can edit users but cannot delete</div>
<?php endif; ?>

<div class="row">

<!-- Profile -->
<div class="col-md-4 mb-4">
<div class="card-dark p-3">
<div class="d-flex align-items-center mb-3">
<div class="avatar"><?= strtoupper(substr($userName,0,2)) ?></div>
<div class="ms-3">
<b><?= htmlspecialchars($userName) ?></b><br>
<small><?= htmlspecialchars($userEmail) ?></small>
</div>
</div>

<p><b>Last Login:</b><br>
<?= $lastLogin ? date('M d Y h:i A',strtotime($lastLogin)) : 'N/A' ?></p>
<p><b>User ID:</b> #<?= $userId ?></p>
</div>
</div>

<!-- Users -->
<div class="col-md-8">
<div class="card-dark p-3">

<div class="d-flex justify-content-between mb-3">
<h5>Users</h5>
<?php if($userRole==='editor'): ?>
<a href="create.php" class="btn btn-primary btn-sm">Add User</a>
<?php endif; ?>
</div>

<table class="table table-hover align-middle">
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Role</th>
<?php if($userRole==='editor'): ?><th>Action</th><?php endif; ?>
</tr>
</thead>

<tbody>
<?php foreach($users as $u): ?>
<tr>
<td>#<?= $u['id'] ?></td>
<td><?= htmlspecialchars($u['name']) ?></td>
<td><?= htmlspecialchars($u['email']) ?></td>
<td><?= badge($u['role']) ?></td>

<?php if($userRole==='editor'): ?>
<td>
<a href="edit.php?id=<?= $u['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
</td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<nav>
<ul class="pagination justify-content-center mt-3">
<?php for($i=1;$i<=$totalPages;$i++): ?>
<li class="page-item <?= $i==$page?'active':'' ?>">
<a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
</li>
<?php endfor; ?>
</ul>
</nav>

</div>
</div>

</div>
</div>

<script>
const btn=document.getElementById("themeBtn");
const html=document.documentElement;

function setTheme(t){
html.setAttribute("data-theme",t);
localStorage.setItem("theme",t);
btn.textContent=t==="dark"?"☀️":"🌙";
}

btn.onclick=()=>{
setTheme(html.getAttribute("data-theme")==="dark"?"light":"dark");
};

setTheme(localStorage.getItem("theme")||"light");
</script>

</body>
</html>