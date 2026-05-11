<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://www.gstatic.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff"); header("X-Frame-Options: SAMEORIGIN"); header("Referrer-Policy: no-referrer-when-downgrade");
session_start();
require_once __DIR__ . '/../backends/config.php';

$conn = get_db_connection();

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recent Done Deals</title>
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ==================== MANAGE AGENTS DESIGN COPY ==================== */

@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap');

* { margin:0; padding:0; box-sizing:border-box; }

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

body { font-family:'DM Sans', sans-serif; background: var(--bg); color: var(--text); }
.dashboard { display:flex; }
.sidebar { width:250px; background: var(--bg-2); height:100vh; position:fixed; left:0; top:0; border-right:1px solid var(--border); transform:translateX(-100%); transition:0.3s; z-index:100; }
.sidebar.open { transform:translateX(0); }
.sidebar-brand { padding:20px; border-bottom:1px solid var(--border); font-family:'Playfair Display', serif; font-size:20px; }
.sidebar-nav { padding:10px 0; }
.nav-item a { display:flex; gap:10px; padding:12px 20px; color:var(--text-muted); text-decoration:none; }
.nav-item a:hover { background: var(--bg-3); color: var(--text); }
.sidebar-overlay { display:none; position:fixed; inset:0; background: rgba(0,0,0,0.6);}
.sidebar-overlay.active { display:block; }

.main-content { flex:1; margin-left:0; width:100%; }
.topbar { height:60px; background: var(--bg-2); display:flex; justify-content:space-between; align-items:center; padding:0 20px; border-bottom:1px solid var(--border);}
.topbar-title { font-family: 'Playfair Display', serif; }
.hamburger { background:none; border:1px solid var(--border); padding:6px; cursor:pointer; }
.hamburger span { display:block; width:18px; height:2px; background: var(--text); margin:3px 0; }
.topbar-right { display:flex; align-items:center; gap:10px; }
.avatar { width:32px; height:32px; background: var(--gold-dim); color:var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; }

.page-content { padding:20px; }
.dash-hero { background: var(--bg-2); padding:25px; border:1px solid var(--border); border-radius: var(--radius); margin-bottom:20px; }
.dash-hero h2 { font-family: 'Playfair Display', serif; }

.card { background: var(--bg-2); border:1px solid var(--border); border-radius: var(--radius); margin-bottom:20px; }
.card-header { padding:15px; border-bottom:1px solid var(--border); }
.card-title { font-family: 'Playfair Display', serif; }
.table-responsive { overflow-x:auto; -webkit-overflow-scrolling: touch; }
table { width:100%; border-collapse:collapse; font-size:13.5px; min-width:600px; }
thead th { padding:12px 16px; text-align:left; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); border-bottom:1px solid var(--border); background:var(--bg); }
tbody td { padding:14px 16px; border-bottom:1px solid var(--border); color: var(--text-muted); vertical-align:middle; }
tbody tr:hover td { background: var(--bg-3); color: var(--text); }
tbody tr:last-child td { border-bottom:none; }
.btn { padding:5px 10px; font-size:12px; border-radius:4px; border:none; cursor:pointer; }
.btn-primary { background:#c9a84c; color:#000; }
.btn-success { background:#4caf50; color:#fff; }
.btn-danger { background:#f44336; color:#fff; }
.btn-warning { background:#ff9800; color:#fff; }

@media (min-width:1024px){
    .sidebar { transform:translateX(0); }
    .main-content { margin-left:250px; }
    .sidebar-overlay { display:none !important; }
}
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
            <div class="topbar-title">Recent Done Deals</div>
        </div>
        <div class="topbar-right">
            <span class="topbar-user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
            <div class="avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
        </div>
    </div>

    <div class="page-content">
        <div class="dash-hero">
            <div class="dash-hero-eyebrow">Reservations</div>
            <h2>Recent Done Deals</h2>
            <p>All completed reservations handled by agents.</p>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-title">Done Deals List</div>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Property</th>
                            <th>Date</th>
                            <th>Meeting Type</th>
                            <th>Agent</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
$stmt = $conn->prepare("
    SELECT r.id, r.fullname, r.email, r.phone, r.property, r.created_at, r.meeting_type, a.username AS agent_name
    FROM reservations r
    LEFT JOIN agents a ON r.agent_id = a.id
    WHERE r.status = 'Done'
    ORDER BY r.created_at DESC
    LIMIT 10
");
$stmt->execute();
$done_reservations = $stmt->get_result();
                        if($done_reservations->num_rows > 0):
                            while($row = $done_reservations->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['fullname']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td><?= htmlspecialchars($row['property']) ?></td>
                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                            <td><?= htmlspecialchars($row['meeting_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['agent_name'] ?? '-') ?></td>
                            <td><span class="btn btn-success">Done ✔️</span></td>
                        </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="8" style="text-align:center;">No done deals yet.</td>
                        </tr>
                        <?php
                        endif;
                        $stmt->close();
                        $conn->close();
                        ?>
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