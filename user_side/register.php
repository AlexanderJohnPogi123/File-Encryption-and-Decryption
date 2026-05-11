<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../backends/config.php';

$conn = get_db_connection();

$message = "";
$message_type = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $fullname = htmlspecialchars(trim($_POST['fullname'] ?? ''));
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $gender = htmlspecialchars(trim($_POST['gender'] ?? ''));
    $location = htmlspecialchars(trim($_POST['location'] ?? ''));
    $status = htmlspecialchars(trim($_POST['status'] ?? ''));

    // CHECK EMAIL
    $check_stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {

        $message = "Email is already registered.";
        $message_type = "error";

    } elseif (
        empty($fullname) ||
        empty($gender) ||
        empty($location) ||
        empty($status) ||
        !$email
    ) {

        $message = "Please fill up all fields correctly.";
        $message_type = "error";

    } elseif (empty($password) || empty($confirm_password)) {

        $message = "Password fields are required.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    } elseif (
        !preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{8,}$/', $password)
    ) {

        $message = "Password does not meet the required credentials.";
        $message_type = "error";

    } else {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO customers
            (fullname, email, password, gender, location, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssss",
            $fullname,
            $email,
            $hashed_password,
            $gender,
            $location,
            $status
        );

        if ($stmt->execute()) {

            $message = "Registration successful! You can now login.";
            $message_type = "success";

            header("refresh:2;url=login.php");

        } else {

            $message = "Registration failed.";
            $message_type = "error";
        }

        $stmt->close();
    }

    $check_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register - ITPH</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html,
body{
    width:100%;
    min-height:100%;
    overflow-x:hidden;
    font-family:'Montserrat',sans-serif;
}

body{
    background:url('../photo/nbg.jpg') center/cover no-repeat;
}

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
    max-width:560px;
    background:white;
    border-radius:24px;
    padding:40px 32px;
    box-shadow:0 20px 60px rgba(0,0,0,0.4);
    animation:fadeUp .5s ease;
}

@keyframes fadeUp{
    from{
        opacity:0;
        transform:translateY(20px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}

.auth-title{
    text-align:center;
    font-size:20px;
    font-weight:800;
    margin-bottom:5px;
}

.auth-subtitle{
    text-align:center;
    color:#777;
    margin-bottom:25px;
    font-size:13px;
    letter-spacing:1px;
    text-transform:uppercase;
}

.alert{
    border:none;
    border-radius:12px;
    margin-bottom:20px;
}

.alert-success{
    background:#d4edda;
    color:#155724;
}

.alert-error{
    background:#f8d7da;
    color:#721c24;
}

.form-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
    margin-bottom:15px;
}

.form-row.full{
    grid-template-columns:1fr;
}

.form-label{
    font-size:12px;
    font-weight:700;
    margin-bottom:6px;
    text-transform:uppercase;
}

.form-control,
.form-select{
    border-radius:14px;
    border:2px solid #e0e0e0;
    padding:13px;
    background:#f8f8f8;
    transition:.3s;
}

.form-control:focus,
.form-select:focus{
    border-color:#bfa158;
    background:white;
    box-shadow:0 0 0 3px rgba(191,161,88,0.1);
}

.password-wrapper{
    position:relative;
}

.toggle-password{
    position:absolute;
    right:12px;
    top:50%;
    transform:translateY(-50%);
    border:none;
    background:none;
    color:#777;
    cursor:pointer;
    font-size:15px;
}

.toggle-password:hover{
    color:#bfa158;
}

.password-hint{
    display:block;
    margin-top:8px;
    color:#777;
    font-size:12px;
    line-height:1.6;
}

.btn-gold{
    width:100%;
    border:none;
    border-radius:14px;
    padding:14px;
    margin-top:10px;
    background:linear-gradient(135deg,#bfa158,#a88d45);
    color:white;
    font-weight:700;
    transition:.3s;
}

.btn-gold:hover{
    transform:translateY(-2px);
    background:linear-gradient(135deg,#a88d45,#8f7431);
}

.auth-link{
    font-family:'Montserrat',sans-serif;
    
    text-align:center;
    margin-top:22px;
    font-size:14px;
}

.auth-link a{
    font-family:'Montserrat',sans-serif;
    color:#bfa158;
    font-weight:700;
    text-decoration:none;
}

.auth-link a:hover{
    text-decoration:underline;
}

@media(max-width:576px){

    .auth-card{
        padding:30px 22px;
    }

    .form-row{
        grid-template-columns:1fr;
    }

    .auth-title{
        font-size:26px;
    }
}

</style>

</head>

<body>

<div class="auth-hero">

    <div class="auth-card">

        <h2 class="auth-title">Create Account</h2>

        <p class="auth-subtitle">
            Register First Before OTP Login
        </p>

        <?php if (!empty($message)): ?>

            <div class="alert alert-<?= $message_type === 'error' ? 'error' : 'success'; ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $_SESSION['csrf_token']; ?>"
            >

            <div class="form-row">

                <div>
                    <label class="form-label">Full Name</label>

                    <input
                        type="text"
                        name="fullname"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                    >
                </div>

                <div>
                    <label class="form-label">Gender</label>

                    <select
                        name="gender"
                        class="form-select"
                        required
                    >
                        <option value="">Select Gender</option>

                        <option value="Male"
                            <?= (($_POST['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>
                            Male
                        </option>

                        <option value="Female"
                            <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>
                            Female
                        </option>

                        <option value="Other"
                            <?= (($_POST['gender'] ?? '') === 'Other') ? 'selected' : '' ?>>
                            Other
                        </option>

                    </select>
                </div>

            </div>

            <div class="form-row full">

                <div>
                    <label class="form-label">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        placeholder="you@example.com"
                        required
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    >
                </div>

            </div>

            <div class="form-row">

                <!-- PASSWORD -->
                <div>

                    <label class="form-label">Password</label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars($_POST['password'] ?? '') ?>"
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('password', this)"
                        >
                            <i class="fas fa-eye"></i>
                        </button>

                    </div>

                    <small class="password-hint">
                        Password must contain:
                        <br>
                        • Minimum 8 characters
                        <br>
                        • At least 1 letter
                        <br>
                        • At least 1 number
                        <br>
                        • At least 1 special character (@$!%*#?&)
                    </small>

                </div>

                <!-- CONFIRM PASSWORD -->
                <div>

                    <label class="form-label">Confirm Password</label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm_password"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars($_POST['confirm_password'] ?? '') ?>"
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('confirm_password', this)"
                        >
                            <i class="fas fa-eye"></i>
                        </button>

                    </div>

                </div>

            </div>

            <div class="form-row">

                <div>
                    <label class="form-label">Location</label>

                    <select
                        name="location"
                        class="form-select"
                        required
                    >
                        <option value="">Select Location</option>

                        <option value="Northern Iloilo"
                            <?= (($_POST['location'] ?? '') === 'Northern Iloilo') ? 'selected' : '' ?>>
                            Northern Iloilo
                        </option>

                        <option value="Central Iloilo"
                            <?= (($_POST['location'] ?? '') === 'Central Iloilo') ? 'selected' : '' ?>>
                            Central Iloilo
                        </option>

                        <option value="Southern Iloilo"
                            <?= (($_POST['location'] ?? '') === 'Southern Iloilo') ? 'selected' : '' ?>>
                            Southern Iloilo
                        </option>

                    </select>
                </div>

                <div>
                    <label class="form-label">Status</label>

                    <select
                        name="status"
                        class="form-select"
                        required
                    >
                        <option value="">Select Status</option>

                        <option value="Local"
                            <?= (($_POST['status'] ?? '') === 'Local') ? 'selected' : '' ?>>
                            Local
                        </option>

                        <option value="OFW"
                            <?= (($_POST['status'] ?? '') === 'OFW') ? 'selected' : '' ?>>
                            OFW
                        </option>

                    </select>
                </div>

            </div>

            <button type="submit" class="btn btn-gold">

                <i class="fas fa-user-plus me-2"></i>

                Create Account

            </button>

        </form>

        <div class="auth-link">

            Already have an account?

            <a href="login.php">
                Sign In Here
            </a>

        </div>

    </div>

</div>

<script>

function togglePassword(inputId, button){

    const input = document.getElementById(inputId);
    const icon = button.querySelector('i');

    if(input.type === "password"){

        input.type = "text";

        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');

    }else{

        input.type = "password";

        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>