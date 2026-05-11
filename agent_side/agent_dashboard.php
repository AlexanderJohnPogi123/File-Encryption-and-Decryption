<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://www.gstatic.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff"); header("X-Frame-Options: SAMEORIGIN"); header("Referrer-Policy: no-referrer-when-downgrade");
session_start();
require_once __DIR__ . '/../backends/config.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

$conn = get_db_connection();

// Auth check
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}
if(isset($_POST['confirm_reservation'])){
    $reservation_id = $_POST['reservation_id'];

    // Fetch reservation details
    $stmt = $conn->prepare("SELECT fullname, email, property FROM reservations WHERE id = ?");
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $stmt->bind_result($client_name, $client_email, $property);
    $stmt->fetch();
    $stmt->close();

    // Update reservation status to Confirmed
    $update = $conn->prepare("UPDATE reservations SET status = 'Confirmed', agent_id = ? WHERE id = ?");
    $update->bind_param("ii", $_SESSION['id'], $reservation_id);
    $update->execute();
    $update->close();

    // Prepare email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'itph934@gmail.com'; // your sending email
        $mail->Password   = 'bjhg rpeh ywaw eofo'; // Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('itph934@gmail.com', 'ITPH ADMIN');
        $mail->addAddress($client_email, $client_name);

        $agent_name = $_SESSION['username'];

        $mail->isHTML(true);
        $mail->Subject = "Your Property Appointment is Confirmed";
        $mail->Body    = "
            <p>Good morning <strong>$client_name</strong>,</p>
            <p>Your appointment has been approved and the property <strong>$property</strong> is ready to view.</p>
            <p>Please look for <strong>$agent_name</strong> for your property appointment.</p>
            <p>Thank you for choosing <strong>Iloilo Top Property Homes</strong> for choosing your dream house!</p>
            <p>- ITPH ADMIN</p>
        ";

        $mail->send();
        $_SESSION['message'] = "Reservation confirmed and email sent to client!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }

    header("Location: agent_dashboard.php");
    exit;
}
// Fetch agent info
$stmt = $conn->prepare("SELECT username, gmail FROM agents WHERE id = ?");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$stmt->bind_result($username, $email);
$stmt->fetch();
$stmt->close();

$_SESSION['username'] = $username;
$_SESSION['email'] = $email;

$agent_id = $_SESSION['id'];

// Total reservations claimed by this agent
$claimed_query = $conn->prepare("SELECT COUNT(*) as total_claimed FROM reservations WHERE agent_id = ?");
$claimed_query->bind_param("i", $agent_id);
$claimed_query->execute();
$claimed_result = $claimed_query->get_result()->fetch_assoc();
$total_claimed = $claimed_result['total_claimed'] ?? 0;
$claimed_query->close();

// Total done deals handled by this agent
$done_query = $conn->prepare("SELECT COUNT(*) as total_done FROM reservations WHERE agent_id = ? AND status = 'Done'");
$done_query->bind_param("i", $agent_id);
$done_query->execute();
$done_result = $done_query->get_result()->fetch_assoc();
$total_done = $done_result['total_done'] ?? 0;
$done_query->close();

// ================= AGENT PERFORMANCE DATA =================

// Arrays for chart
$months = [];
$claimed_counts = [];
$done_counts = [];

// Fetch monthly claimed reservations by this agent
$claimed_monthly_query = $conn->prepare("
    SELECT 
        MONTH(created_at) as month_num,
        MONTHNAME(created_at) as month_name,
        COUNT(*) as claimed_total
    FROM reservations
    WHERE agent_id = ? AND YEAR(created_at) = YEAR(CURDATE())
    GROUP BY MONTH(created_at), MONTHNAME(created_at)
    ORDER BY MONTH(created_at)
");
$claimed_monthly_query->bind_param("i", $agent_id);
$claimed_monthly_query->execute();
$claimed_result = $claimed_monthly_query->get_result();

// Map month number to claimed total
$claimed_map = [];
while($row = $claimed_result->fetch_assoc()){
    $claimed_map[$row['month_num']] = (int)$row['claimed_total'];
}
$claimed_monthly_query->close();

// Fetch monthly done deals handled by this agent
$done_monthly_query = $conn->prepare("
    SELECT 
        MONTH(created_at) as month_num,
        COUNT(*) as done_total
    FROM reservations
    WHERE agent_id = ? AND YEAR(created_at) = YEAR(CURDATE())
        AND status = 'Done'
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");
$done_monthly_query->bind_param("i", $agent_id);
$done_monthly_query->execute();
$done_result = $done_monthly_query->get_result();

// Map month number to done total
$done_map = [];
while($row = $done_result->fetch_assoc()){
    $done_map[$row['month_num']] = (int)$row['done_total'];
}
$done_monthly_query->close();

// Prepare arrays for chart (Jan-Dec)
for($m=1; $m<=12; $m++){
    $months[] = date("M", mktime(0,0,0,$m,1));
    $claimed_counts[] = $claimed_map[$m] ?? 0;
    $done_counts[] = $done_map[$m] ?? 0;
}


/* ================= DATA ================= */

// Recent reservations
$reservations = [];
$res_query = $conn->query("SELECT * FROM reservations ORDER BY id DESC LIMIT 5");
while($row = $res_query->fetch_assoc()){
    $reservations[] = $row;
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Agent Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ============================================================
   ThreadVibe — Luxury Editorial Fashion CSS
   Dark base · Gold accents · Playfair Display headings
   ============================================================ */
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500;600&display=swap');

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:           #0f0f0f;
    --bg-2:         #161616;
    --bg-3:         #1e1e1e;
    --bg-4:         #252525;
    --gold:         #c9a84c;
    --gold-light:   #e8c96a;
    --gold-dim:     rgba(201,168,76,0.15);
    --text:         #f0ece3;
    --text-muted:   #8a8278;
    --text-dim:     #5a5550;
    --border:       #2a2a2a;
    --border-gold:  rgba(201,168,76,0.3);
    --danger:       #e05252;
    --success:      #5aab7a;
    --sidebar-w:    260px;
    --topbar-h:     62px;
    --radius:       4px;
    --radius-lg:    10px;
    --transition:   all .22s ease;
}

html { scroll-behavior: smooth; }
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    font-size: 14px;
    line-height: 1.6;
}
/* Dropdown container */
.dropdown-menu {
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transform: translateY(-10px);
    transition: all 0.35s ease;

    display: flex;
    flex-direction: column;
    background: #2c3e50;
    margin-left: 20px;
    border-left: 2px solid #1abc9c;
}

/* Links */
.dropdown-menu a {
    padding: 10px;
    color: #ecf0f1;
    text-decoration: none;
}

.dropdown-menu a:hover {
    background: #34495e;
}

/* OPEN STATE */
.nav-item.active .dropdown-menu {
    max-height: 200px;
    opacity: 1;
    transform: translateY(0);
}

/* Arrow styling */
.arrow {
    float: right;
    transition: transform 0.3s ease;
}

/* Rotate arrow */
.nav-item.active .arrow {
    transform: rotate(180deg);
}

/* ===================== SCROLLBAR ===================== */
::-webkit-scrollbar { width: 5px; height: 5px; }
::-webkit-scrollbar-track { background: var(--bg-2); }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: var(--gold-dim); }

/* ===================== TYPOGRAPHY ===================== */
.serif { font-family: 'Playfair Display', serif; }
h1,h2,h3 { font-family: 'Playfair Display', serif; font-weight: 600; }

/* ===================== AUTH PAGES ===================== */
.auth-wrapper {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: var(--bg);
}
.auth-visual {
    background: var(--bg-2);
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    padding: 48px;
    position: relative; overflow: hidden;
    border-right: 1px solid var(--border);
}
.auth-visual::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse 60% 50% at 30% 40%, rgba(201,168,76,0.08) 0%, transparent 70%),
        radial-gradient(ellipse 40% 60% at 70% 70%, rgba(201,168,76,0.05) 0%, transparent 60%);
    pointer-events: none;
}
.auth-visual-text {
    position: relative; z-index: 1; text-align: center;
}
.auth-visual-logo {
    font-family: 'Playfair Display', serif;
    font-size: 52px; font-weight: 700;
    color: var(--text);
    letter-spacing: -1px;
    line-height: 1;
    margin-bottom: 6px;
}
.auth-visual-logo span { color: var(--gold); }
.auth-visual-tagline {
    font-size: 12px; letter-spacing: 4px;
    text-transform: uppercase; color: var(--text-muted);
    margin-bottom: 48px;
}
.auth-visual-quote {
    font-family: 'Playfair Display', serif;
    font-style: italic; font-size: 18px;
    color: var(--text-muted); max-width: 320px;
    line-height: 1.7;
}
.auth-visual-quote::before { content: '"'; color: var(--gold); font-size: 36px; display: block; margin-bottom: -8px; }

.auth-decorlines {
    position: absolute; bottom: 40px; left: 50%; transform: translateX(-50%);
    display: flex; gap: 6px;
}
.auth-decorlines span {
    display: block; height: 1px; background: var(--gold);
    opacity: 0.4;
    animation: lineGrow 1.8s ease forwards;
    animation-delay: calc(var(--i) * 0.15s);
    width: 0;
}
@keyframes lineGrow { to { width: 40px; } }

.auth-form-side {
    display: flex; align-items: center; justify-content: center;
    padding: 48px 40px;
}
.auth-card {
    width: 100%; max-width: 400px;
}
.auth-card-header { margin-bottom: 32px; }
.auth-card-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 28px; font-weight: 600;
    color: var(--text); margin-bottom: 6px;
}
.auth-card-header p { color: var(--text-muted); font-size: 13.5px; }

/* ===================== FORMS ===================== */
.form-group { margin-bottom: 18px; }
.form-group label {
    display: block; font-size: 11px; font-weight: 600;
    text-transform: uppercase; letter-spacing: 1.5px;
    color: var(--text-muted); margin-bottom: 8px;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%; padding: 12px 14px;
    background: var(--bg-3);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 14px; color: var(--text);
    font-family: 'DM Sans', sans-serif;
    outline: none;
    transition: var(--transition);
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--gold);
    background: var(--bg-4);
    box-shadow: 0 0 0 3px rgba(201,168,76,0.08);
}
.form-group select option { background: var(--bg-3); }
.form-group textarea { resize: vertical; min-height: 88px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

/* password toggle */
.password-wrapper { position: relative; }
.password-wrapper input { padding-right: 44px; }
.pw-toggle {
    position: absolute; right: 13px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: var(--text-muted); font-size: 14px; padding: 0;
    transition: color .18s;
}
.pw-toggle:hover { color: var(--gold); }

/* ===================== BUTTONS ===================== */
.btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 11px 22px; border-radius: var(--radius);
    font-size: 12px; font-weight: 600; letter-spacing: 1px;
    text-transform: uppercase; cursor: pointer;
    border: none; text-decoration: none;
    transition: var(--transition); white-space: nowrap;
    font-family: 'DM Sans', sans-serif;
}
.btn-primary {
    background: var(--gold); color: #0f0f0f;
}
.btn-primary:hover { background: var(--gold-light); transform: translateY(-1px); box-shadow: 0 8px 24px rgba(201,168,76,0.25); }
.btn-outline {
    background: transparent; color: var(--gold);
    border: 1px solid var(--border-gold);
}
.btn-outline:hover { background: var(--gold-dim); border-color: var(--gold); }
.btn-ghost {
    background: var(--bg-3); color: var(--text);
    border: 1px solid var(--border);
}
.btn-ghost:hover { background: var(--bg-4); border-color: var(--text-muted); }
.btn-danger { background: var(--danger); color: #fff; }
.btn-danger:hover { background: #c94444; transform: translateY(-1px); }
.btn-success { background: var(--success); color: #fff; }
.btn-success:hover { background: #4d9a6b; }
.btn-sm { padding: 7px 14px; font-size: 11px; }
.btn-block { width: 100%; justify-content: center; padding: 13px; }
.btn-warning { background: #c97a2a; color: #fff; }
.btn-warning:hover { background: #b56a20; }

/* ===================== ALERTS ===================== */
.alert {
    padding: 12px 16px; border-radius: var(--radius);
    margin-bottom: 18px; font-size: 13px;
    display: flex; align-items: flex-start; gap: 10px;
    border-left: 3px solid;
}
.alert-error   { background: rgba(224,82,82,0.08);  border-color: var(--danger);  color: #e8a0a0; }
.alert-success { background: rgba(90,171,122,0.08); border-color: var(--success); color: #90d4aa; }
.alert-info    { background: var(--gold-dim);        border-color: var(--gold);    color: var(--gold-light); }
.auth-links { text-align:center; margin-top:20px; font-size:13px; color: var(--text-muted); }
.auth-links a  { color: var(--gold); font-weight: 500; text-decoration: none; transition: color .18s; }
.auth-links a:hover { color: var(--gold-light); }

/* ===================== DIVIDER ===================== */
.divider {
    display: flex; align-items: center; gap: 14px;
    margin: 22px 0; color: var(--text-dim); font-size: 11px;
    letter-spacing: 1px; text-transform: uppercase;
}
.divider::before, .divider::after {
    content: ''; flex: 1; height: 1px; background: var(--border);
}

/* ===================== SIDEBAR ===================== */
.sidebar-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,0.7); z-index: 98;
    backdrop-filter: blur(4px);
}
.sidebar-overlay.active { display: block; }

.sidebar {
    width: var(--sidebar-w);
    background: var(--bg-2);
    border-right: 1px solid var(--border);
    position: fixed; top: 0; left: 0;
    height: 100vh; overflow-y: auto;
    z-index: 99;
    transition: transform .3s cubic-bezier(.4,0,.2,1);
    display: flex; flex-direction: column;
    transform: translateX(-100%);
}
.sidebar.open { transform: translateX(0); }

.sidebar-brand {
    padding: 28px 22px 22px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    flex-shrink: 0;
}
.brand-wordmark {
    font-family: 'Playfair Display', serif;
    font-size: 20px; font-weight: 700;
    color: var(--text); letter-spacing: -0.5px;
}
.brand-wordmark span { color: var(--gold); }
.brand-sub {
    font-size: 9px; text-transform: uppercase;
    letter-spacing: 2.5px; color: var(--text-dim);
    margin-top: 2px;
}
.sidebar-close {
    background: none; border: 1px solid var(--border);
    color: var(--text-muted); width: 30px; height: 30px;
    border-radius: var(--radius); cursor: pointer; font-size: 13px;
    display: flex; align-items: center; justify-content: center;
    transition: var(--transition);
}
.sidebar-close:hover { border-color: var(--gold); color: var(--gold); }

.sidebar-nav { padding: 16px 0; flex: 1; }
.nav-section {
    padding: 14px 22px 5px;
    font-size: 9px; text-transform: uppercase;
    letter-spacing: 2.5px; color: var(--text-dim); font-weight: 600;
}
.nav-item a {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 22px;
    color: var(--text-muted); text-decoration: none;
    font-size: 13px; font-weight: 500;
    letter-spacing: 0.3px;
    transition: var(--transition);
    border-left: 2px solid transparent;
    position: relative;
}
.nav-item a:hover { color: var(--text); background: var(--bg-3); }
.nav-item.active a { color: var(--gold); border-left-color: var(--gold); background: var(--gold-dim); }
.nav-icon { font-size: 15px; width: 20px; text-align: center; flex-shrink: 0; opacity: .8; }

/* ===================== MAIN + TOPBAR ===================== */
.dashboard { display: flex; min-height: 100vh; }
.main-content { flex: 1; min-width: 0; display: flex; flex-direction: column; }

.topbar {
    height: var(--topbar-h);
    background: var(--bg-2);
    border-bottom: 1px solid var(--border);
    padding: 0 24px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50; gap: 14px;
}
.topbar-left { display: flex; align-items: center; gap: 16px; }
.topbar-title {
    font-family: 'Playfair Display', serif;
    font-size: 17px; font-weight: 600; color: var(--text);
}

.hamburger {
    background: none; border: 1px solid var(--border);
    padding: 8px; border-radius: var(--radius);
    display: flex; flex-direction: column; gap: 4.5px;
    cursor: pointer; flex-shrink: 0; transition: var(--transition);
}
.hamburger:hover { border-color: var(--gold); }
.hamburger span {
    display: block; width: 18px; height: 1.5px;
    background: var(--text-muted); border-radius: 2px;
    transition: all .25s;
}
.hamburger.active span:nth-child(1) { transform: translateY(6px) rotate(45deg); background: var(--gold); }
.hamburger.active span:nth-child(2) { opacity: 0; transform: scaleX(0); }
.hamburger.active span:nth-child(3) { transform: translateY(-6px) rotate(-45deg); background: var(--gold); }

.topbar-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
.topbar-user-name { font-size: 13px; color: var(--text-muted); display: none; }
.avatar {
    width: 34px; height: 34px;
    background: var(--gold-dim);
    border: 1px solid var(--border-gold);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: var(--gold); font-weight: 700; font-size: 13px;
    flex-shrink: 0;
}

.page-content { padding: 28px 24px; flex: 1; }

/* ===================== STATS ===================== */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px; margin-bottom: 28px;
}
.stat-card {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 22px 20px;
    position: relative; overflow: hidden;
    transition: var(--transition);
}
.stat-card:hover { border-color: var(--border-gold); }
.stat-card::after {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    opacity: 0; transition: opacity .3s;
}
.stat-card:hover::after { opacity: 1; }
.stat-label { font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: var(--text-dim); margin-bottom: 10px; }
.stat-number { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 600; color: var(--text); line-height: 1; }
.stat-icon { position: absolute; right: 18px; top: 18px; font-size: 22px; opacity: .3; }

/* ===================== CARDS ===================== */
.card {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden; margin-bottom: 22px;
}
.card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 10px;
}
.card-title {
    font-family: 'Playfair Display', serif;
    font-size: 16px; font-weight: 600; color: var(--text);
}
.card-body { padding: 22px; }

/* ===================== TABLE ===================== */
.table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
table { width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 460px; }
thead th {
    padding: 12px 16px; text-align: left;
    font-size: 10px; font-weight: 600;
    text-transform: uppercase; letter-spacing: 1.5px;
    color: var(--text-dim);
    border-bottom: 1px solid var(--border);
    background: var(--bg);
}
tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); color: var(--text-muted); vertical-align: middle; }
tbody tr:hover td { background: var(--bg-3); color: var(--text); }
tbody tr:last-child td { border-bottom: none; }

.badge {
    display: inline-block; padding: 3px 10px; border-radius: 20px;
    font-size: 10px; font-weight: 600;
    text-transform: uppercase; letter-spacing: .8px; white-space: nowrap;
}
.badge-gold    { background: var(--gold-dim); color: var(--gold); border: 1px solid var(--border-gold); }
.badge-success { background: rgba(90,171,122,0.1); color: #5aab7a; border: 1px solid rgba(90,171,122,0.25); }
.badge-danger  { background: rgba(224,82,82,0.1);  color: #e05252; border: 1px solid rgba(224,82,82,0.25); }

/* ===================== SEARCH ===================== */
.search-bar { display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap; }
.search-bar input {
    flex: 1; min-width: 160px; padding: 10px 14px;
    background: var(--bg-3); border: 1px solid var(--border);
    border-radius: var(--radius); color: var(--text);
    font-family: 'DM Sans', sans-serif; font-size: 13.5px; outline: none;
    transition: var(--transition);
}
.search-bar input:focus { border-color: var(--gold); }
.search-bar input::placeholder { color: var(--text-dim); }

/* ===================== MODAL ===================== */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,.75);
    display: none; align-items: center; justify-content: center;
    z-index: 200; padding: 16px;
    backdrop-filter: blur(4px);
}
.modal-overlay.active { display: flex; }
.modal {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    width: 100%; max-width: 500px; max-height: 92vh; overflow-y: auto;
    box-shadow: 0 32px 80px rgba(0,0,0,.6);
    animation: modalIn .22s ease;
}
@keyframes modalIn { from { opacity:0; transform:translateY(16px) scale(.97); } to { opacity:1; transform:none; } }
.modal-header {
    padding: 20px 22px; border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; background: var(--bg-2); z-index: 1;
}
.modal-title {
    font-family: 'Playfair Display', serif;
    font-size: 17px; font-weight: 600; color: var(--text);
}
.modal-close {
    background: none; border: 1px solid var(--border);
    color: var(--text-muted); width: 30px; height: 30px;
    border-radius: var(--radius); cursor: pointer; font-size: 13px;
    display: flex; align-items: center; justify-content: center;
    transition: var(--transition);
}
.modal-close:hover { border-color: var(--danger); color: var(--danger); }
.modal-body { padding: 22px; }
.modal-footer {
    padding: 16px 22px; border-top: 1px solid var(--border);
    display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap;
    position: sticky; bottom: 0; background: var(--bg-2);
}

/* ===================== PRODUCT GRID (user) ===================== */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 18px;
}
.product-card {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    transition: var(--transition);
    cursor: pointer;
}
.product-card:hover {
    border-color: var(--border-gold);
    transform: translateY(-4px);
    box-shadow: 0 16px 40px rgba(0,0,0,.4);
}
.product-img {
    width: 100%; height: 200px;
    background: var(--bg-3);
    display: flex; align-items: center; justify-content: center;
    font-size: 64px;
    position: relative; overflow: hidden;
}
.product-img::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(to bottom, transparent 50%, rgba(0,0,0,.4));
}
.product-cat-badge {
    position: absolute; top: 12px; left: 12px; z-index: 1;
    background: rgba(15,15,15,.8); border: 1px solid var(--border-gold);
    color: var(--gold); font-size: 9px; font-weight: 600;
    text-transform: uppercase; letter-spacing: 1.2px;
    padding: 3px 8px; border-radius: 2px;
    backdrop-filter: blur(6px);
}
.product-info { padding: 16px; }
.product-name {
    font-family: 'Playfair Display', serif;
    font-size: 15px; font-weight: 600; color: var(--text);
    margin-bottom: 5px; line-height: 1.3;
}
.product-desc {
    color: var(--text-dim); font-size: 12px; margin-bottom: 12px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.product-footer { display: flex; align-items: center; justify-content: space-between; }
.product-price { font-size: 16px; font-weight: 600; color: var(--gold); }
.product-stock { font-size: 11px; color: var(--text-dim); }

/* ===================== MISC / UTILS ===================== */
.price-tag { color: var(--gold); font-weight: 600; }
.text-center { text-align: center; }
.empty-state { text-align: center; padding: 56px 20px; color: var(--text-dim); }
.empty-state .empty-icon { font-size: 52px; display: block; margin-bottom: 12px; opacity: .4; }
.empty-state p { font-size: 14px; }

.profile-header {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 28px 24px; margin-bottom: 22px;
    display: flex; align-items: center; gap: 20px; flex-wrap: wrap;
    position: relative; overflow: hidden;
}
.profile-header::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
}
.profile-avatar {
    width: 68px; height: 68px;
    background: var(--gold-dim);
    border: 1px solid var(--border-gold);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Playfair Display', serif;
    font-size: 26px; font-weight: 700; color: var(--gold);
    flex-shrink: 0;
}
.profile-name { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 600; color: var(--text); }
.profile-email { color: var(--text-muted); font-size: 13px; margin-top: 3px; }
.profile-since { color: var(--text-dim); font-size: 11px; margin-top: 4px; text-transform: uppercase; letter-spacing: 1px; }

/* ===================== HERO BANNER ===================== */
.dash-hero {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 36px 32px; margin-bottom: 24px;
    position: relative; overflow: hidden;
}
.dash-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse 70% 80% at 80% 50%, rgba(201,168,76,0.07) 0%, transparent 70%);
    pointer-events: none;
}
.dash-hero-eyebrow {
    font-size: 10px; text-transform: uppercase; letter-spacing: 3px;
    color: var(--gold); margin-bottom: 8px;
}
.dash-hero h2 {
    font-family: 'Playfair Display', serif;
    font-size: 28px; font-weight: 600; color: var(--text); margin-bottom: 8px;
}
.dash-hero p { color: var(--text-muted); font-size: 14px; max-width: 420px; }
.dash-hero-accent {
    position: absolute; right: 32px; top: 50%; transform: translateY(-50%);
    font-size: 80px; opacity: .06; pointer-events: none;
}

/* ===================== RESPONSIVE ===================== */
@media (max-width: 480px) {
    .auth-wrapper   { grid-template-columns: 1fr; }
    .auth-visual    { display: none; }
    .auth-form-side { padding: 32px 20px; }
    .form-row       { grid-template-columns: 1fr; }
    .page-content   { padding: 16px 14px; }
    .stats-grid     { grid-template-columns: 1fr 1fr; gap: 10px; }
    .stat-number    { font-size: 26px; }
    .products-grid  { grid-template-columns: 1fr 1fr; gap: 10px; }
    .product-img    { height: 150px; font-size: 48px; }
    .topbar         { padding: 0 14px; }
    .card-header    { padding: 14px 16px; }
    .card-body      { padding: 16px; }
    .modal-body     { padding: 16px; }
    .dash-hero      { padding: 24px 18px; }
    .dash-hero h2   { font-size: 22px; }
    .dash-hero-accent { display: none; }
    .profile-header { padding: 20px 16px; }
}

@media (min-width: 481px) and (max-width: 640px) {
    .auth-visual    { display: none; }
    .auth-wrapper   { grid-template-columns: 1fr; }
    .form-row       { grid-template-columns: 1fr; }
    .products-grid  { grid-template-columns: 1fr 1fr; }
    .stats-grid     { grid-template-columns: 1fr 1fr; }
    .page-content   { padding: 18px 16px; }
}

@media (min-width: 641px) and (max-width: 1023px) {
    .auth-visual    { display: none; }
    .auth-wrapper   { grid-template-columns: 1fr; }
    .products-grid  { grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); }
    .stats-grid     { grid-template-columns: repeat(2, 1fr); }
    .page-content   { padding: 22px 20px; }
    .topbar-user-name { display: inline; }
}

@media (min-width: 1024px) {
    .sidebar         { transform: translateX(0) !important; }
    .sidebar-close   { display: none; }
    .sidebar-overlay { display: none !important; }
    .main-content    { margin-left: var(--sidebar-w); }
    .topbar-user-name { display: inline; }
    .page-content    { padding: 32px 30px; }
    .auth-visual     { display: flex; }
    .auth-wrapper    { grid-template-columns: 1fr 1fr; }
}

@media (min-width: 1280px) {
    .products-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
}

</style>
</head>

<body>
<div class="dashboard">

<!-- SAME SIDEBAR STYLE -->
<?php require_once '../backends/agent_sidebar.php'; ?>

<div class="main-content">

    <!-- TOPBAR (COPIED FROM ADMIN) -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="hamburger" onclick="toggleSidebar()">
                <span></span><span></span><span></span>
            </button>
            <div class="topbar-title">Agent Dashboard</div>
        </div>

        <div class="topbar-right">
            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
            <div class="avatar">
                <?= strtoupper(substr($_SESSION['username'],0,1)) ?>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="page-content">

        <!-- HERO -->
        <div class="dash-hero">
            <h2>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h2>
            <p>Manage your Appointments and client messages.</p>
        </div>
       <div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Appointments Claimed</div>
        <div class="stat-number"><?= $total_claimed ?></div>
        <i class="fa-solid fa-handshake stat-icon"></i>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Done Deals</div>
        <div class="stat-number"><?= $total_done ?></div>
        <i class="fa-solid fa-check stat-icon"></i>
    </div>
</div>

        <!-- ================= RECENT RESERVATIONS ================= -->
        <div class="card">
    <div class="card-header">
        <div class="card-title">Agent Performance</div>
    </div>
    <div class="card-body">
        <canvas id="agentPerformanceChart" height="100"></canvas>
    </div>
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
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if(!empty($reservations)):
            foreach($reservations as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['fullname']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td><?= htmlspecialchars($row['property']) ?></td>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td>
                    <?php
                        if($row['status'] === 'Done' && $row['agent_id'] == $_SESSION['id']){
                            echo "<span style='color:green;'>Done by you</span>";
                        } else {
                            echo htmlspecialchars($row['status']);
                        }
                    ?>
                </td>
               <td>
    <?php if($row['status'] === 'Done' && $row['agent_id'] == $_SESSION['id']): ?>
        <span style="color:#888; font-style:italic;">Deal is Done</span>

    <?php elseif($row['agent_id'] == $_SESSION['id'] && $row['status'] !== 'Confirmed'): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="reservation_id" value="<?= $row['id'] ?>">
            <button type="submit" name="confirm_reservation" class="btn btn-success btn-sm">
                Confirm
            </button>
        </form>

    <?php elseif($row['status'] === 'Confirmed' && $row['agent_id'] == $_SESSION['id']): ?>
        <span style="color:#c9a84c;">✔ Confirmed</span>

    <?php elseif(empty($row['agent_id'])): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="reservation_id" value="<?= $row['id'] ?>">
            <button type="submit" name="confirm_reservation" class="btn btn-success btn-sm">
                Confirm
            </button>
        </form>

    <?php else: ?>
        <span style="color:#888;">Taken</span>
    <?php endif; ?>
</td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="7" style="text-align:center;">No reservations yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

        <!-- ================= RECENT MESSAGES ================= -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Recent Messages</div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Message</th>
                            <th>Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(!empty($messages)):
                        foreach($messages as $msg): ?>
                        <tr>
                            <td><?= htmlspecialchars($msg['name']) ?></td>
                            <td><?= htmlspecialchars($msg['email']) ?></td>
                            <td><?= htmlspecialchars($msg['phone']) ?></td>
                            <td><?= htmlspecialchars($msg['message']) ?></td>
                            <td><?= htmlspecialchars($msg['created_at']) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5" style="text-align:center;">No messages yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</div>

<script src="../assets/js/sidebar.js"></script>
<canvas id="agentPerformanceChart"></canvas>

<script>
const ctx = document.getElementById('agentPerformanceChart').getContext('2d');

const chart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [
            {
                label: 'Reservations Claimed',
                data: <?php echo json_encode($claimed_counts); ?>,
                borderColor: 'rgba(201,168,76,1)', // Gold line
                backgroundColor: 'rgba(201,168,76,0.2)',
                tension: 0.3,
                fill: true,
                pointRadius: 5,
                pointBackgroundColor: 'rgba(201,168,76,1)'
            },
            {
                label: 'Done Deals',
                data: <?php echo json_encode($done_counts); ?>,
                borderColor: 'rgba(90,171,122,1)', // Green line
                backgroundColor: 'rgba(90,171,122,0.2)',
                tension: 0.3,
                fill: true,
                pointRadius: 5,
                pointBackgroundColor: 'rgba(90,171,122,1)'
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                labels: {
                    color: '#f0ece3' // text color
                }
            },
            tooltip: {
                mode: 'index',
                intersect: false
            }
        },
        scales: {
            x: {
                ticks: { color: '#f0ece3' },
                grid: { color: '#2a2a2a' }
            },
            y: {
                ticks: { color: '#f0ece3' },
                grid: { color: '#2a2a2a' }
            }
        }
    }
});
</script>

</body>
</html>