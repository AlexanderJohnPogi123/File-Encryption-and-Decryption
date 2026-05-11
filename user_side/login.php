<?php
// ==================== SECURITY HEADERS ====================
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: no-referrer");

// ==================== SESSION ====================
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => isset($_SERVER['HTTPS']),
    'cookie_samesite' => 'Strict'
]);

require_once '../backends/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = get_db_connection();

$message = "";
$ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// ==================== CSRF ====================
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==================== LOGIN ATTEMPTS ====================
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
$show_forgot_password = $_SESSION['login_attempts'] >= 5;

// ==================== SEND OTP ====================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_otp'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF failed");
    }

    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);

    $_SESSION['temp_email'] = $email;

    $stmt = $conn->prepare("SELECT id, fullname, email FROM customers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    $customer = $result->fetch_assoc();

    if ($customer) {

        $otp = random_int(100000, 999999);

        $_SESSION['otp_code'] = $otp;
        $_SESSION['otp_expires'] = time() + 300;
        $_SESSION['otp_sent'] = true;

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'itph934@gmail.com';
            $mail->Password = 'bjhg rpeh ywaw eofo';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('itph934@gmail.com', 'ITPH OTP');
            $mail->addAddress($email, $customer['fullname']);

            $mail->isHTML(true);
            $mail->Subject = "OTP Code";
            $mail->Body = "<h3>Hello {$customer['fullname']}</h3><h2>$otp</h2>";

            $mail->send();

            $message = "OTP sent successfully.";

        } catch (Exception $e) {
            $message = "Email failed.";
        }

    } else {
        $message = "Email not found.";
    }
}

// ==================== VERIFY OTP ====================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_otp'])) {

    $otp_input = trim($_POST['otp']);

    if (!isset($_SESSION['otp_code'])) {
        $message = "Send OTP first.";
    }
    elseif (time() > $_SESSION['otp_expires']) {
        $message = "OTP expired.";
        unset($_SESSION['otp_code']);
    }
    elseif ($otp_input != $_SESSION['otp_code']) {
        $message = "Invalid OTP.";
    }
    else {
        $_SESSION['otp_verified'] = true;
        $message = "OTP verified.";
    }
}

// ==================== LOGIN ====================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF failed");
    }

    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $password = trim($_POST['password']);

    if (!isset($_SESSION['otp_verified'])) {
        $message = "Verify OTP first.";
    }
    else {

        $stmt = $conn->prepare("SELECT * FROM customers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        $customer = $result->fetch_assoc();

        if ($customer && password_verify($password, $customer['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $customer['id'];
            $_SESSION['fullname'] = $customer['fullname'];
            $_SESSION['email'] = $customer['email'];

            // ================= PREVENT DUPLICATE LOG =================
            if (!isset($_SESSION['login_logged'])) {

                $log = $conn->prepare("
                    INSERT INTO auth_logs
                    (user_id, role, fullname, email, login_status, login_method, session_status, ip_address, user_agent)
                    VALUES (?, 'customer', ?, ?, 'success', 'email', 'online', ?, ?)
                ");

                $log->bind_param(
                    "issss",
                    $customer['id'],
                    $customer['fullname'],
                    $customer['email'],
                    $ip,
                    $userAgent
                );

                $log->execute();
                $log->close();

                $_SESSION['login_logged'] = true;
            }

            unset($_SESSION['otp_code'], $_SESSION['otp_verified']);

            header("Location: ../index.php");
            exit();

        } else {

            $_SESSION['login_attempts']++;

            $fullname = $customer['fullname'] ?? 'unknown';
$emailSafe = $email;
$ipSafe = $ip;
$userAgentSafe = $userAgent;

$log = $conn->prepare("
    INSERT INTO auth_logs
    (user_id, role, fullname, email, login_status, login_method, session_status, ip_address, user_agent)
    VALUES (NULL, 'customer', ?, ?, 'failed', 'email', 'offline', ?, ?)
");

$log->bind_param(
    "ssss",
    $fullname,
    $emailSafe,
    $ipSafe,
    $userAgentSafe
);

$log->execute();
$log->close();

            $message = "Invalid credentials.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - ITPH</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
body{
    margin:0;
    font-family:'Montserrat',sans-serif;
    background:url('../photo/nbg.jpg') center/cover no-repeat;
}

/* SAME DESIGN AS FIRST FILE */
.auth-hero{
    width:100%;
    min-height:100vh;
    background:rgba(0,0,0,0.65);
    display:flex;
    justify-content:center;
    align-items:center;
    padding:20px;
}

.auth-card{
    width:100%;
    max-width:500px;
    background:white;
    border-radius:24px;
    padding:40px 32px;
    box-shadow:0 20px 60px rgba(0,0,0,0.4);
}

.auth-title{
    text-align:center;
    font-weight:800;
    font-size:20px;
    margin-bottom:5px;
}

.auth-subtitle{
    text-align:center;
    font-size:13px;
    color:#777;
    margin-bottom:20px;
    text-transform:uppercase;
    letter-spacing:1px;
}

.login-info{
    background:#f8f8f8;
    padding:15px;
    border-radius:14px;
    font-size:13px;
    color:#666;
    margin-bottom:20px;
}

.form-label{
    font-size:12px;
    font-weight:700;
    text-transform:uppercase;
}

.form-control{
    border-radius:14px;
    padding:14px;
    border:2px solid #e0e0e0;
    margin-bottom:15px;
}

.form-control:focus{
    border-color:#bfa158;
    box-shadow:0 0 0 3px rgba(191,161,88,0.1);
}

.btn-gold{
    width:100%;
    background:linear-gradient(135deg,#bfa158,#a88d45);
    border:none;
    color:white;
    font-weight:700;
    padding:14px;
    border-radius:14px;
}

.btn-gold:hover{
    background:linear-gradient(135deg,#a88d45,#8f7431);
}

.btn-primary{
    width:100%;
    border-radius:14px;
    padding:14px;
    font-weight:700;
}
</style>
</head>

<body>

<div class="auth-hero">
<div class="auth-card">

<h2 class="auth-title">Sign In to Book Your Property</h2>
<p class="auth-subtitle">Login Using OTP Verification</p>

<?php if($message): ?>
<div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- INFO BOX (same as first file) -->
<div class="login-info">
<i class="fas fa-shield-alt"></i>
Step 1: Enter email → Send OTP<br>
Step 2: Enter OTP → Verify → Login
</div>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

    <!-- EMAIL -->
    <label class="form-label">Email Address</label>
    <input type="email" name="email" class="form-control"
        placeholder="you@example.com"
        value="<?= htmlspecialchars($_SESSION['temp_email'] ?? '') ?>"
        required>

    <!-- SEND OTP -->
    <button type="submit" name="send_otp" class="btn btn-gold mb-3">
        <i class="fas fa-paper-plane me-2"></i> Send OTP
    </button>

    <!-- OTP -->
    <label class="form-label">OTP Code</label>
    <input type="text" name="otp" class="form-control"
        placeholder="Enter OTP"
        value="<?= htmlspecialchars($_POST['otp'] ?? '') ?>">

    <!-- VERIFY -->
    <button type="submit" name="verify_otp" class="btn btn-primary mb-3">
        <i class="fas fa-check me-2"></i> Verify OTP
    </button>

    <!-- PASSWORD -->
    <label class="form-label">Password</label>
    <input type="password" name="password" class="form-control"
        placeholder="Enter your password"
        <?= isset($_SESSION['otp_verified']) ? '' : 'disabled' ?>>

    <!-- LOGIN -->
    <button type="submit" name="login" class="btn btn-gold mb-3">
        Login
    </button>

</form>

<p class="text-center mt-3">
    No account? <a href="register.php">Register here</a>
</p>

</div>
</div>

</body>
</html>