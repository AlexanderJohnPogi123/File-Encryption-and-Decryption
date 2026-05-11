<?php
// ===================== SECURITY HEADERS =====================
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: no-referrer-when-downgrade");

// ===================== SESSION HARDENING =====================
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => isset($_SERVER['HTTPS']),
    'cookie_samesite' => 'Strict'
]);

// ===================== DATABASE CONNECTION =====================
require_once '../backends/config.php';
$conn = get_db_connection();

// ===================== REDIRECT IF NOT LOGGED IN =====================
if (!isset($_SESSION['fullname'])) {
    header("Location: login.php?redirect=account.php");
    exit();
}

// ===================== FETCH USER INFO =====================
$user_name = $_SESSION['fullname'];
$stmt = $conn->prepare("SELECT fullname, email FROM customers WHERE fullname = ?");
$stmt->bind_param("s", $user_name);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Force logout if user not found
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// ===================== CSRF TOKEN =====================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us | Iloilo Top Property Homes</title>

<!-- Bootstrap & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/common.css">
<link rel="stylesheet" href="css/contact_us.css">
</head>
<body>

<!-- Top Contact -->
<div class="top-contact">
    <div>ITPH.com.ph | (+63) 927 933 3923</div>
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
        <li class="nav-item"><a class="nav-link" href="about_us.php">About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="all_properties.php">Properties</a></li>
        <li class="nav-item"><a class="nav-link active" href="contact_us.php">Contact Us</a></li>
        <li class="nav-item dropdown position-static">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">News & Blogs</a>
            <div class="dropdown-menu w-100 p-4">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold"><i class="bi bi-newspaper"></i> Latest News</h6>
                        <p class="small text-muted">Stay updated with the latest real estate updates and subdivision announcements.</p>
                        <a href="news.php" class="btn btn-outline-primary btn-sm">View News</a>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold"><i class="bi bi-camera-video"></i> Vlogs</h6>
                        <p class="small text-muted">Watch our latest property tours, real estate tips, and guides about buying homes and investing in property.</p>
                        <a href="vlogs.php" class="btn btn-outline-primary btn-sm">Watch Vlogs</a>
                    </div>
                </div>
            </div>
        </li>
      </ul>
      <?php if(isset($_SESSION['user_id'])): ?>
      <div class="dropdown">
          <button class="btn btn-reserve dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
              Hello, <?= htmlspecialchars($_SESSION['fullname'], ENT_QUOTES, 'UTF-8') ?> 👋
          </button>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><a class="dropdown-item" href="../user_side/account.php">My Account</a></li>
              <li><a class="dropdown-item text-danger" href="../user_side/log_out.php">Logout</a></li>
          </ul>
      </div>
      <?php else: ?>
          <a href="../user_side/login.php" class="btn btn-reserve">Log in</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Chat Bubble -->
<div id="chat-bubble" onclick="toggleChat()"><i class="bi bi-chat-dots-fill"></i></div>
<div id="chat-window">
    <div class="chat-header">
        <span><i class="bi bi-house-heart"></i> ITPH Assistant</span>
        <i class="bi bi-x-lg" style="cursor:pointer" onclick="toggleChat()"></i>
    </div>
    <div id="chat-messages">
        <div class="msg msg-bot">Hello! I am your Iloilo Top Property Homes assistant. How can I help you today?</div>
    </div>
    <div class="chat-input-area">
        <input type="text" id="user-input-field" placeholder="Ask about properties..." onkeypress="if(event.key==='Enter') sendChat()">
        <button onclick="sendChat()"><i class="bi bi-send-fill"></i></button>
    </div>
</div>

<!-- CONTACT SECTION -->
<section class="contact-section">
<div class="container">
<div class="text-center mb-5">
<h2 style="color:#bfa158;font-weight:700;">Get in Touch</h2>
<p>Send us a message for property inquiries and reservations.</p>
</div>

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="contact-card">
            <i class="bi bi-geo-alt"></i>
            <h5 style="color:#bfa158;font-weight:600;">Location</h5>
            <p>Pavia, Iloilo City</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="contact-card">
            <i class="bi bi-telephone"></i>
            <h5 style="color:#bfa158;font-weight:600;">Phone</h5>
            <p>(+63) 927 933 3923</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="contact-card">
            <i class="bi bi-envelope"></i>
            <h5 style="color:#bfa158;font-weight:600;">Email</h5>
            <p>ITPH.com.ph</p>
        </div>
    </div>
</div>

<div class="row">
<div class="col-md-6">
<div class="contact-form">
<h4 class="mb-4">Send Message</h4>
<form action="../backends/send_message.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="text" name="name" class="form-control" placeholder="Full Name" value="<?= htmlspecialchars($_SESSION['fullname'] ?? '') ?>" readonly required>
    <input type="email" name="email" class="form-control" placeholder="Email Address" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly required>
    <input type="text" name="phone" class="form-control" placeholder="Phone Number">
    <textarea name="message" class="form-control" rows="5" placeholder="Your Message" required></textarea>
    <button class="btn btn-gold">Send Message</button>
</form>
</div>
</div>
<div class="col-md-6">
<img src="../photo/uploads/1774397914_MCI Ground floor Bedroom (1).jpg" class="img-fluid rounded shadow">
</div>
</div>
</div>
</section>

<!-- MAP SECTION -->
<section class="map-section py-5" style="background:#f6f6f0;">
<div class="container">
<div class="text-center mb-4">
<i class="bi bi-geo-alt" style="font-size:3rem;color:#bfa158;"></i>
<h2 style="color:#bfa158;font-weight:700;">Find Us on the Map</h2>
<p class="text-muted">Visit our office or explore the location of our properties.</p>
</div>
<div class="map-container shadow rounded" style="overflow:hidden;">
<iframe width="100%" height="450" style="border:0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=Iloilo+City&output=embed"></iframe>
</div>
</div>
</section>

<!-- FOOTER -->
<footer class="footer mt-0">
<div class="container">
    <div class="row">
        <div class="col-md-4 mb-4 text-center text-md-start">
            <div class="footer-logo-text mb-2">ITPH</div>
            <hr class="footer-divider">
            <p class="footer-about-text">
            Bringing quality living closer to your future.
            Iloilo Top Property Homes presents beautiful houses within well-planned subdivisions in Iloilo, providing a safe environment and modern living for homeowners.
            </p>
        </div>
        <div class="col-md-2 mb-4">
            <h6>Quick Links</h6>
            <ul class="list-unstyled">
                <li><a href="../index.php">Home</a></li>
                <li><a href="../user_side/about_us.php">About Us</a></li>
                <li><a href="../user_side/news.php">Latest News</a></li>
                <li><a href="../user_side/vlogs.php">Vlogs</a></li>
            </ul>
        </div>
        <div class="col-md-2 mb-4">
            <h6>Properties</h6>
            <ul class="list-unstyled">
              <li><a href="../user_side/monticello.php">Monticello</a></li>
              <li><a href="../user_side/amani.php">Amani Homes</a></li>
            </ul>
        </div>
        <div class="col-md-4 mb-4">
            <h6>Tools</h6>
            <ul class="list-unstyled">
                <li><a href="">Contact Us</a></li>
                <li><a href="../user_side/reservation.php">Reserve Now</a></li>
            </ul>
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-12 text-center footer-contact">
            <span><i class="bi bi-geo-alt-fill"></i> Pavia, Iloilo City</span> &nbsp;&nbsp;|&nbsp;&nbsp;
            <span><i class="bi bi-envelope-fill"></i> ITPH.com</span> &nbsp;&nbsp;|&nbsp;&nbsp;
            <span><i class="bi bi-telephone-fill"></i> (+63) 912 345 6789</span>
        </div>
    </div>
    <div class="row mt-2">
        <div class="col-12 text-center footer-social">
            <a href="#"><i class="bi bi-facebook"></i></a>
            <a href="#"><i class="bi bi-instagram"></i></a>
            <a href="#"><i class="bi bi-tiktok"></i></a>
        </div>
    </div>
    <hr class="footer-bottom-divider">
    <div class="row">
        <div class="col-12 text-center bottom-footer">
            © 2026 IloIlo Top Property Homes. All rights reserved. <a href="#">Privacy Policy</a> | <a href="#">Terms and Conditions</a>
        </div>
    </div>
</div>
</footer>

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
AOS.init({ once:true });

// Chat toggle
function toggleChat() {
    const chatWin = document.getElementById('chat-window');
    chatWin.style.display = (chatWin.style.display === 'flex') ? 'none' : 'flex';
}

// Send chat securely
async function sendChat() {
    const inputField = document.getElementById('user-input-field');
    const chatMessages = document.getElementById('chat-messages');
    const message = inputField.value.trim();
    if (!message) return;

    chatMessages.innerHTML += `<div class="msg msg-user">${message.replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>`;
    inputField.value = '';
    chatMessages.scrollTop = chatMessages.scrollHeight;

    const loadingId = "loading-" + Date.now();
    chatMessages.innerHTML += `<div class="msg msg-bot" id="${loadingId}">Typing...</div>`;
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try {
        const formData = new FormData();
        formData.append('message', message);
        const response = await fetch('../backends/chat.php', { method:'POST', body:formData });
        const data = await response.json();
        document.getElementById(loadingId).innerText = data.reply.replace(/</g,'&lt;').replace(/>/g,'&gt;');
    } catch {
        document.getElementById(loadingId).innerText = "I'm sorry, I'm having trouble connecting. Please try again later.";
    }
    chatMessages.scrollTop = chatMessages.scrollHeight;
}
</script>