<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://www.gstatic.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff"); header("X-Frame-Options: SAMEORIGIN"); header("Referrer-Policy: no-referrer-when-downgrade");
session_start();

require_once __DIR__ . '/../backends/config.php';
$conn = get_db_connection();
// Reset login attempts (unblock)
if(isset($_POST['reset_attempts'])){
    $agent_id = (int)$_POST['agent_id'];
    $stmt = $conn->prepare("UPDATE agents SET login_attempts = 0 WHERE id = ?");
    $stmt->bind_param("i", $agent_id);
    if($stmt->execute()){
        $_SESSION['success'] = "Agent unblocked successfully.";
    } else {
        $_SESSION['error'] = "Failed to unblock agent.";
    }
    $stmt->close();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

if(isset($_POST['add_agent'])){
    $username = trim($_POST['username']);
    $gmail = trim($_POST['gmail']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $status = 'Active';

    $check = $conn->prepare("SELECT id FROM agents WHERE gmail = ?");
    $check->bind_param("s", $gmail);
    $check->execute();
    $check->store_result();

    if($check->num_rows > 0){
        $_SESSION['error'] = "Email already exists.";
    } else {
        $stmt = $conn->prepare("INSERT INTO agents (username, gmail, phone, password, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $gmail, $phone, $password, $status);

        if($stmt->execute()){
            $_SESSION['success'] = "Agent added successfully.";
        } else {
            $_SESSION['error'] = "Failed to add agent.";
        }

        $stmt->close();
    }

    $check->close();

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
// Auth check
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

// Admin info
$stmt = $conn->prepare("SELECT username, gmail FROM admin_users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$stmt->bind_result($username, $admin_email);
if ($stmt->fetch()) {
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $admin_email;
}
$stmt->close();

// Handle agent actions
if(isset($_POST['toggle_status'])){
    $agent_id = (int)$_POST['agent_id'];
    $current_status = $_POST['current_status'] === 'Active' ? 'Inactive' : 'Active';

    $stmt = $conn->prepare("UPDATE agents SET status=? WHERE id=?");
    $stmt->bind_param("si", $current_status, $agent_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

if(isset($_POST['delete_agent'])){
    $agent_id = (int)$_POST['agent_id'];
    $stmt = $conn->prepare("DELETE FROM agents WHERE id=?");
    $stmt->bind_param("i", $agent_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Fetch all agents
$agents_query = $conn->query("SELECT * FROM agents ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Agents</title>
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* Optional overrides for agents page table */

    /* ================================
   REAL ESTATE ADMIN DASHBOARD UI
   Dark Luxury Theme (ThreadVibe Style)
================================ */

@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap');

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --bg: #0f0f0f;
    --bg-2: #161616;
    --bg-3: #1e1e1e;
    --gold: #c9a84c;
    --gold-dim: rgba(201,168,76,0.15);
    --text: #f0ece3;
    --text-muted: #8a8278;
    --border: #2a2a2a;
    --radius: 8px;
}

/* ================= BODY ================= */
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
}

/* ================= LAYOUT ================= */
.dashboard {
    display: flex;
}

/* ================= SIDEBAR ================= */
.sidebar {
    width: 250px;
    background: var(--bg-2);
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    border-right: 1px solid var(--border);
    transform: translateX(-100%);
    transition: 0.3s;
    z-index: 100;
}

.sidebar.open {
    transform: translateX(0);
}
.has-submenu .submenu {
    display: none;
    padding-left: 15px;
}

.has-submenu:hover .submenu {
    display: block;
}

.submenu a {
    display: block;
    padding: 8px 0;
    font-size: 14px;
}
.sidebar-brand {
    padding: 20px;
    border-bottom: 1px solid var(--border);
}

.brand-wordmark {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
}

.brand-wordmark span {
    color: var(--gold);
}

.brand-sub {
    font-size: 10px;
    color: var(--text-muted);
}

.sidebar-nav {
    padding: 10px 0;
}

.nav-item a {
    display: flex;
    gap: 10px;
    padding: 12px 20px;
    color: var(--text-muted);
    text-decoration: none;
}

.nav-item a:hover {
    background: var(--bg-3);
    color: var(--text);
}

/* ================= OVERLAY ================= */
.sidebar-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
}

.sidebar-overlay.active {
    display: block;
}

/* ================= MAIN ================= */
.main-content {
    flex: 1;
    margin-left: 0;
    width: 100%;
}

/* ================= TOPBAR ================= */
.topbar {
    height: 60px;
    background: var(--bg-2);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
    border-bottom: 1px solid var(--border);
}

.topbar-title {
    font-family: 'Playfair Display', serif;
}

.hamburger {
    background: none;
    border: 1px solid var(--border);
    padding: 6px;
    cursor: pointer;
}

.hamburger span {
    display: block;
    width: 18px;
    height: 2px;
    background: var(--text);
    margin: 3px 0;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.avatar {
    width: 32px;
    height: 32px;
    background: var(--gold-dim);
    color: var(--gold);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ================= CONTENT ================= */
.page-content {
    padding: 20px;
}

/* ================= HERO ================= */
.dash-hero {
    background: var(--bg-2);
    padding: 25px;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: 20px;
}

.dash-hero h2 {
    font-family: 'Playfair Display', serif;
}

/* ================= STATS ================= */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.stat-card {
    background: var(--bg-2);
    padding: 20px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    position: relative;
}

.stat-label {
    font-size: 11px;
    color: var(--text-muted);
}

.stat-number {
    font-size: 28px;
    font-family: 'Playfair Display', serif;
}

.stat-icon {
    position: absolute;
    right: 15px;
    top: 15px;
    opacity: 0.3;
}

/* ================= CARD ================= */
.card {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: 20px;
}

.card-header {
    padding: 15px;
    border-bottom: 1px solid var(--border);
}

.card-title {
    font-family: 'Playfair Display', serif;
}

.card-body {
    padding: 15px;
}

/* ================= TABLE ================= */
.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead th {
    text-align: left;
    padding: 10px;
    font-size: 11px;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border);
}

tbody td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
}

tbody tr:hover {
    background: var(--bg-3);
}

/* ================= RESPONSIVE ================= */
@media (min-width: 1024px) {
    .sidebar {
        transform: translateX(0);
    }

    .main-content {
        margin-left: 250px;
    }

    .sidebar-overlay {
        display: none !important;
    }
}
.btn {
    padding: 5px 10px;
    font-size: 12px;
    border-radius: 4px;
    border: none;
    cursor: pointer;
}
.btn-primary { background: #c9a84c; color: #000; }
.btn-success { background: #4caf50; color: #fff; }
.btn-danger { background: #f44336; color: #fff; }
.btn-warning { background: #ff9800; color: #fff; }
</style>
</head>
<body>
<div class="dashboard">
<?php require_once '../backends/admin_sidebar.php'; ?>

<div class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="hamburger" onclick="toggleSidebar()"><span></span><span></span><span></span></button>
            <div class="topbar-title">Manage Agents</div>
        </div>
        <div class="topbar-right">
            <span class="topbar-user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
            <div class="avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
        </div>
    </div>

    <div class="page-content">
        <div class="dash-hero">
            <div class="dash-hero-eyebrow">Agents</div>
            <h2>Manage All Agents</h2>
            <p>Add, edit, or remove agents from the system.</p>
        </div>
<div class="card">
    <div class="card-header">
        <div class="card-title">Add New Agent</div>
    </div>

    <div class="card-body" style="padding:12px;">

        <?php if(isset($_SESSION['success'])): ?>
            <div style="background:#1e2b1e;color:#7dff9b;padding:8px;margin-bottom:10px;border-radius:6px;font-size:13px;">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div style="background:#2b1e1e;color:#ff8a8a;padding:8px;margin-bottom:10px;border-radius:6px;font-size:13px;">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;align-items:end;">
                <div>
                    <label style="font-size:12px;display:block;margin-bottom:4px;">Username</label>
                    <input type="text" name="username" required style="width:100%;padding:8px;background:#1e1e1e;border:1px solid #2a2a2a;color:#fff;border-radius:6px;">
                </div>

                <div>
                    <label style="font-size:12px;display:block;margin-bottom:4px;">Email</label>
                    <input type="email" name="gmail" required style="width:100%;padding:8px;background:#1e1e1e;border:1px solid #2a2a2a;color:#fff;border-radius:6px;">
                </div>

                <div>
                    <label style="font-size:12px;display:block;margin-bottom:4px;">Phone</label>
                    <input type="text" name="phone" required style="width:100%;padding:8px;background:#1e1e1e;border:1px solid #2a2a2a;color:#fff;border-radius:6px;">
                </div>

                <div>
                    <label style="font-size:12px;display:block;margin-bottom:4px;">Password</label>
                    <input type="password" name="password" required style="width:100%;padding:8px;background:#1e1e1e;border:1px solid #2a2a2a;color:#fff;border-radius:6px;">
                </div>

                <div>
                    <button type="submit" name="add_agent" class="btn btn-primary" style="width:100%;padding:8px 10px;">
                        Add Agent
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
        <div class="card">
            <div class="card-header">
                <div class="card-title">Agent List</div>
            </div>
            <div class="table-responsive">
                <table>
                 <thead>
<tr>
    <th>Username</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Time Logged In</th>
    <th>Login Attempts</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php if($agents_query->num_rows > 0): ?>
    <?php while($agent = $agents_query->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($agent['username']) ?></td>
            <td><?= htmlspecialchars($agent['gmail']) ?></td>
            <td><?= htmlspecialchars($agent['phone']) ?></td>
            <td><?= htmlspecialchars($agent['last_login'] ?? '-') ?></td>
            <td><?= $agent['login_attempts'] ?></td>
            <td>
                <?= $agent['login_attempts'] >= 5 ? '<span style="color:#f44336;font-weight:bold;">Blocked</span>' : $agent['status'] ?>
            </td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="agent_id" value="<?= $agent['id'] ?>">
                    <input type="hidden" name="current_status" value="<?= $agent['status'] ?>">
                    <button type="submit" name="toggle_status" class="btn btn-warning">
                        <?= $agent['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                    </button>
                </form>

                <?php if($agent['login_attempts'] >= 5): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="agent_id" value="<?= $agent['id'] ?>">
                    <button type="submit" name="reset_attempts" class="btn btn-success">Unblock</button>
                </form>
                <?php endif; ?>

                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this agent?');">
                    <input type="hidden" name="agent_id" value="<?= $agent['id'] ?>">
                    <button type="submit" name="delete_agent" class="btn btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="7" style="text-align:center;">No agents found.</td></tr>
<?php endif; ?>
</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<script src="../assets/js/sidebar.js"></script>
</body>
</html>