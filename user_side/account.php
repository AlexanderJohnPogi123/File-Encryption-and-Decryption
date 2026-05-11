<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';"); 
header("X-Content-Type-Options: nosniff"); 
header("X-Frame-Options: SAMEORIGIN"); 
header("Referrer-Policy: no-referrer-when-downgrade");
session_start();
require_once '../backends/config.php';
$conn = get_db_connection();

if (!isset($_SESSION['fullname'])) {
    header("Location: login.php?redirect=account.php");
    exit();
}

$user_name = $_SESSION['fullname'];
$user_id = $_SESSION['id']; // logged-in user or agent
$user_id = $_SESSION['user_id'];

// Handle "Mark as Seen"
if(isset($_POST['seen_id'])) {
    $seen_id = (int)$_POST['seen_id'];
    $stmt = $conn->prepare("UPDATE reservations SET seen=1 WHERE id=?");
    $stmt->bind_param("i", $seen_id);
    $stmt->execute();
    $stmt->close();
    header("Location: account.php");
    exit();
}

// Handle "Grab Client" (for agents)
if(isset($_POST['grab_client'])) {
    $reservation_id = (int)$_POST['reservation_id'];
    
    // Check if already assigned
    $check = $conn->prepare("SELECT agent_id FROM reservations WHERE id=?");
    $check->bind_param("i", $reservation_id);
    $check->execute();
    $check->bind_result($existing_agent);
    $check->fetch();
    $check->close();

    if(empty($existing_agent)) {
        // Assign agent
        $stmt = $conn->prepare("UPDATE reservations SET agent_id=? WHERE id=?");
        $stmt->bind_param("ii", $user_id, $reservation_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
// Handle account update
if (isset($_POST['update_account'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $secondary_email = trim($_POST['secondary_email']);
    $gender = trim($_POST['gender']);
    $location = trim($_POST['location']);
    $status = trim($_POST['status']);
    $phone = trim($_POST['phone']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Primary email is invalid.";
    } elseif (!empty($secondary_email) && !filter_var($secondary_email, FILTER_VALIDATE_EMAIL)) {
        $message = "Secondary email is invalid.";
    } else {
        $stmt = $conn->prepare("UPDATE customers SET fullname=?, email=?, secondary_email=?, gender=?, location=?, status=?, phone=? WHERE id=?");
        $stmt->bind_param(
            "sssssssi",
            $fullname,
            $email,
            $secondary_email,
            $gender,
            $location,
            $status,
            $phone,
            $user_id
        );

        if ($stmt->execute()) {
            $_SESSION['fullname'] = $fullname;
            $_SESSION['email'] = $email;
            header("Location: account.php?updated=1");
            exit();
        } else {
            $message = "Failed to update account.";
        }

        $stmt->close();
    }
}

// Fetch user info
$stmt = $conn->prepare("SELECT id, fullname, email, secondary_email, created_at, gender, location, status, phone FROM customers WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Fetch all reservations
$stmt = $conn->prepare("SELECT * FROM reservations WHERE fullname=? ORDER BY date DESC");
$stmt->bind_param("s", $user_name);
$stmt->execute();
$reservations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Count unread notifications (status Confirmed or Done and seen = 0)
$unread_count = 0;
foreach($reservations as $r) {
    if(in_array($r['status'], ['Confirmed','Done']) && !$r['seen']) $unread_count++;
}
// Handle Confirm Booking (USER SIDE)
if(isset($_POST['confirm_booking'])){
    $reservation_id = (int)$_POST['confirm_booking'];

    $stmt = $conn->prepare("UPDATE reservations SET status='Confirmed', seen=0 WHERE id=?");
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $stmt->close();
 // Fetch reservation info to know user
    $stmt2 = $conn->prepare("SELECT id FROM reservations WHERE id=?");
    $stmt2->bind_param("i", $id);
    $stmt2->execute();
    $stmt2->bind_result($user_id);
    $stmt2->fetch();
    $stmt2->close();

    // Insert notification for the user
    $message = "Your booking is now confirmed, please look for the agent.";
    $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
    $stmt3->bind_param("is", $user_id, $message);
    $stmt3->execute();
    $stmt3->close();

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Account - ITPH</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
<link rel="stylesheet" href="../user_side/css/common.css">
<link rel="stylesheet" href="user_side/css/index.css">
<style>
.account-hero {
    position: relative;
    background: url('../photo/nbg.jpg') center/cover no-repeat;
    min-height: 100vh;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 60px 15px;
}
.account-hero::before {
    content: "";
    position: absolute;
    top:0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.6);
    z-index: 1;
}
.account-card {
    position: relative;
    z-index: 2;
    background: rgba(255,255,255,0.95);
    padding: 30px;
    border-radius: 12px;
    max-width: 1000px;
    width: 100%;
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    margin-bottom: 30px;
}
.account-card table {
    background: white;
    border-radius: 8px;
}
.account-card table th,
.account-card table td {
    vertical-align: middle;
}
</style>
</head>
<body>

<!-- Top Contact -->
<div class="top-contact">
    <div>ITPH.com.ph | (+63) 9123456789</div>
    <div class="social-icons">
        <a href="#"><i class="bi bi-facebook"></i></a>
        <a href="#"><i class="bi bi-instagram"></i></a>
        <a href="#"><i class="bi bi-tiktok"></i></a>
    </div>
</div>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="index.php">ITPH</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav me-3">
        <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="../user_side/about_us.php">About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="../user_side/all_properties.php"> Properties</a></li>
        <li class="nav-item"><a class="nav-link" href="../user_side/contact_us.php">Contact Us</a></li>
      </ul>
      <a href="account.php" class="nav-link"></a>
      <?php if($unread_count > 0): ?>
          <?= $unread_count ?>
      <?php endif; ?>
      <a href="../user_side/log_out.php" class="btn btn-reserve">Logout</a>
    </div>
  </div>
</nav>

<section class="account-hero">
    <div class="account-card mt-5">
        <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        Account updated successfully.
    </div>
<?php endif; ?>

<?php if(!empty($message)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>
        <h3 class="mb-3 text-center">Welcome, <?= htmlspecialchars($user['fullname']) ?>!</h3>
        <form method="POST" class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label">Full Name</label>
        <input type="text" name="fullname" class="form-control" value="<?= htmlspecialchars($user['fullname'] ?? '') ?>" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Primary Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Secondary Email</label>
        <input type="email" name="secondary_email" class="form-control" value="<?= htmlspecialchars($user['secondary_email'] ?? '') ?>">
    </div>

    <div class="col-md-6">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
    </div>

    <div class="col-md-6">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select">
            <option value="">Select Gender</option>
            <option value="Male" <?= ($user['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= ($user['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
        </select>
    </div>

    <div class="col-md-6">
    <label class="form-label">Location</label>
    <select name="location" class="form-select" required>
        <option value="">Select Location</option>
        <option value="Northern Iloilo" <?= ($user['location'] ?? '') === 'Northern Iloilo' ? 'selected' : '' ?>>Northern Iloilo</option>
        <option value="Southern Iloilo" <?= ($user['location'] ?? '') === 'Southern Iloilo' ? 'selected' : '' ?>>Southern Iloilo</option>
        <option value="Central Iloilo" <?= ($user['location'] ?? '') === 'Central Iloilo' ? 'selected' : '' ?>>Central Iloilo</option>
    </select>
</div>

    <div class="col-md-6">
        <label class="form-label">Residency Status</label>
        <select name="status" class="form-select">
            <option value="">Select Status</option>
            <option value="Local" <?= ($user['status'] ?? '') === 'Local' ? 'selected' : '' ?>>Local</option>
            <option value="OFW" <?= ($user['status'] ?? '') === 'OFW' ? 'selected' : '' ?>>OFW</option>
            <option value="Foreigner" <?= ($user['status'] ?? '') === 'Foreigner' ? 'selected' : '' ?>>Foreigner</option>
        </select>
    </div>

    <div class="col-12">
        <button type="submit" name="update_account" class="btn btn-success">
            Update Account
        </button>
    </div>
</form>

<p><strong>Account Created:</strong> <?= isset($user['created_at']) ? date('F d, Y', strtotime($user['created_at'])) : 'N/A' ?></p>
        <hr>

        <h4 class="mt-4 mb-3 text-center">Your Reservations</h4>
        <?php if(count($reservations) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Property</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Action / Notification</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reservations as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['property']) ?></td>
                            <td><?= htmlspecialchars($r['date']) ?></td>
                            <td><?= htmlspecialchars($r['time'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                            
                            <td>
                                <?= htmlspecialchars($r['status']) ?>
                                <?php if(in_array($r['status'], ['Accepted','Confirmed','Done'])): ?>
                                    <span class="text-success fw-bold">✔️</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <!-- Mark as Seen -->
                                <?php if(in_array($r['status'], ['Confirmed','Done'])): ?>
                                    <?php if(!$r['seen']): ?>
                                        <form method="POST" class="mb-1">
                                            <input type="hidden" name="seen_id" value="<?= $r['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">Mark as Seen</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Seen</span>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- Agent Grab / Message -->
                 <?php 
// Check reservation status
if($r['status'] === 'Done') {
    // Done → show congratulatory message
    echo "<div class='text-success fw-bold mt-1'>";
    echo "🎉 Congratulations! The house is yours!";
    echo "</div>";

   
    echo "<input type='hidden' name='reservation_id' value='{$r['id']}'>";
    

} elseif($r['agent_id'] ?? false) {
    // Pending or Confirmed → show agent info
    $stmt = $conn->prepare("SELECT username FROM agents WHERE id=?");
    $stmt->bind_param("i", $r['agent_id']);
    $stmt->execute();
    $agent_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $agent_name = strtoupper($agent_data['username']);
    $meeting_type = strtoupper($r['meeting_type'] ?? 'NOT SET');
   

    echo "<div class='text-primary fw-bold mt-1'>";
    echo "HELLO, I'M YOUR AGENT FOR THIS TRANSACTION, PLEASE LOOK FOR ";
    echo "AGENT: <span>$agent_name</span><br>";
    echo "MEETING Location: <span class='text-danger'>$meeting_type</span><br>";
    echo "</div>";

    // Show confirm button if still pending
    if($r['status'] == 'Pending'){
        echo "<form method='POST' class='mt-2'>";
        echo "<input type='hidden' name='confirm_booking' value='{$r['id']}'>";
        echo "<button type='submit' class='btn btn-success btn-sm'>Confirm Booking</button>";
        echo "</form>";
    }
}
?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center">You have no reservations yet. <a href="reservation.php" class="view-more">Make one now!</a></p>
        <?php endif; ?>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>