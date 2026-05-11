<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://www.gstatic.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff"); 
header("X-Frame-Options: SAMEORIGIN"); 
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once __DIR__ . '/../backends/config.php';
require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = get_db_connection();
function logAuth($conn, $user_id, $role, $fullname, $email, $status, $method, $session_status) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    $stmt = $conn->prepare("INSERT INTO auth_logs 
        (user_id, role, fullname, email, login_status, login_method, session_status, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("issssssss", $user_id, $role, $fullname, $email, $status, $method, $session_status, $ip, $ua);
    $stmt->execute();
    $stmt->close();
}

$table = 'agents';
$error = '';
$success = '';
$email = '';
$password = '';
$otp_sent = false;
$ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

$log = $conn->prepare("INSERT INTO auth_logs
(user_id, role, fullname, email, login_status, login_method, session_status, ip_address, user_agent)
VALUES (?, 'agent', ?, ?, 'success', 'email', 'online', ?, ?)");

$log->bind_param(
    "issss",
    $agent['id'],
    $agent['fullname'],
    $agent['email'],
    $ip,
    $userAgent
);


$log->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $entered_otp = $_POST['otp'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password, login_attempts FROM agents WHERE gmail=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $username, $hashed_password, $login_attempts);
        $stmt->fetch();

        if ($login_attempts >= 5) {
            $error = "You have reached 5 login attempts. Contact admin to unblock.";
        } else {
            if (empty($entered_otp)) {
                if (password_verify($password, $hashed_password)) {
                    $otp = rand(100000, 999999);
                    $_SESSION['otp'] = $otp;
                    $_SESSION['otp_user_id'] = $user_id;
                    $_SESSION['otp_email'] = $email;
                    $_SESSION['otp_username'] = $username;
                    $_SESSION['otp_type'] = 'agent';
                    $_SESSION['temp_password'] = $password;

                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'itph934@gmail.com';
                        $mail->Password = 'vhtn ijur lgan euja';
                        $mail->SMTPSecure = 'tls';
                        $mail->Port = 587;

                        $mail->setFrom('itph934@gmail.com', 'RealEstate OTP');
                        $mail->addAddress($email, $username);
                        $mail->isHTML(true);
                        $mail->Subject = 'Your OTP Code';
                        $mail->Body = "Hello $username,<br>Your OTP code is: <b>$otp</b>";
                        $mail->send();

                        $success = "OTP sent to your Gmail! Enter it below.";
                        $otp_sent = true;
                    } catch (Exception $e) {
                        $error = "OTP could not be sent: {$mail->ErrorInfo}";
                    }
                } else {
                    $login_attempts++;
                    $update = $conn->prepare("UPDATE agents SET login_attempts=? WHERE id=?");
                    $update->bind_param("ii", $login_attempts, $user_id);
                    $update->execute();
                    $update->close();
                    $error = "Invalid password. Login attempts: $login_attempts";
                }
            } else {
                if (!isset($_SESSION['otp']) || $entered_otp != $_SESSION['otp']) {
                    $error = "Invalid OTP. Try again.";
                    $otp_sent = true;
                } else {
                    $_SESSION['id'] = $user_id;
                    $_SESSION['username'] = $username;
                    $_SESSION['gmail'] = $email;
                    $_SESSION['type'] = 'agent';

                    $reset = $conn->prepare("UPDATE agents SET login_attempts=0, last_login=NOW() WHERE id=?");
                    $reset->bind_param("i", $user_id);
                    $reset->execute();
                    $reset->close();

                    unset($_SESSION['temp_password'], $_SESSION['otp'], $_SESSION['otp_user_id'], $_SESSION['otp_email'], $_SESSION['otp_username'], $_SESSION['otp_type']);
                    header("Location: agent_dashboard.php");
                    exit;
                }
            }
        }
    } else {
        $error = "Agent not found.";
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Agent Login</title>
<link href="../assets/styles.css" rel="stylesheet">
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

<div class="auth-wrapper">

    <!-- LEFT VISUAL SIDE -->
    <div class="auth-visual">
        <div class="auth-visual-text">
            <div class="auth-visual-logo">Real<span>Estate</span></div>
            <div class="auth-visual-tagline">Agent Panel</div>
            <div class="auth-visual-quote">
                Manage your system with elegance and control.
            </div>
        </div>
    </div>

    <!-- RIGHT FORM SIDE -->
    <div class="auth-form-side">
        <div class="auth-card">
            <div class="auth-card-header">
                <h2>Agent Login</h2>
                <p>Enter your credentials</p>
            </div>

            <?php if ($error) : ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success) : ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($email) ?>" <?= $otp_sent ? 'readonly' : '' ?>>
                </div>

                <div class="form-group password-wrapper">
                    <label>Password</label>
                    <input type="password" name="password" id="password" required value="<?= htmlspecialchars($password) ?>">
                    <button type="button" class="pw-toggle" onclick="togglePassword()"><i class="fa fa-eye"></i></button>
                </div>

                <div class="form-group">
                    <label>OTP</label>
                    <div style="display:flex; gap:10px;">
                        <input type="text" name="otp" placeholder="Enter OTP">
                        <button type="submit" name="send_otp" class="btn btn-secondary">Send OTP</button>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-primary btn-block">Login</button>
            </form>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const pw = document.getElementById('password');
    pw.type = pw.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>