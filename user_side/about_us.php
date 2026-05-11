<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';"); 
header("X-Content-Type-Options: nosniff"); 
header("X-Frame-Options: SAMEORIGIN"); 
header("Referrer-Policy: no-referrer-when-downgrade");
require_once '../backends/config.php';
$conn = get_db_connection();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us | Iloilo Top Property Homes</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/common.css">
<link rel="stylesheet" href="css/about.css">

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
      <li class="nav-item"><a class="nav-link" href="all_properties.php"> Properties</a></li>
        <li class="nav-item"><a class="nav-link" href="contact_us.php">Contact Us</a></li>
        <li class="nav-item dropdown position-static">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
        News & Blogs
    </a>

    <div class="dropdown-menu w-100 p-4">
        <div class="row">

            <div class="col-md-6">
                <h6 class="fw-bold">
                    <i class="bi bi-newspaper"></i> Latest News
                </h6>
                <p class="small text-muted">
                    Stay updated with the latest real estate updates and subdivision announcements.
                </p>
                <a href="news.php" class="btn btn-outline-primary btn-sm">View News</a>
            </div>

          <div class="col-md-6">
    <h6 class="fw-bold">
        <i class="bi bi-camera-video"></i> Vlogs
    </h6>

    <p class="small text-muted">
        Watch our latest property tours, real estate tips, and guides about buying homes and investing in property.
    </p>

    <a href="vlogs.php" class="btn btn-outline-primary btn-sm">
        Watch Vlogs
    </a>
</div>

        </div>
    </div>
</li>
        
      </ul>
      <?php if(isset($_SESSION['user_id'])): ?>
    <div class="dropdown">
        <button class="btn btn-reserve dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            Hello, <?= htmlspecialchars($_SESSION['fullname']) ?> 👋
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
            <li><a class="dropdown-item" href="../user_side/account.php">My Account</a></li>
           
<li><a class="dropdown-item text-danger" href="../user_side/log_out.php">Logout</a></li>       </ul>
    </div>
<?php else: ?>
    <a href="../user_side/login.php" class="btn btn-reserve">Log in</a>
<?php endif; ?>
    </div>
  </div>
</nav>
<div id="chat-bubble" onclick="toggleChat()">
    <i class="bi bi-chat-dots-fill"></i>
</div>

<div id="chat-window">
    <div class="chat-header">
        <span><i class="bi bi-house-heart"></i> ITPH Assistant</span>
        <i class="bi bi-x-lg" style="cursor:pointer" onclick="toggleChat()"></i>
    </div>
    <div id="chat-messages">
        <div class="msg msg-bot">Hello! I am your Iloilo Top Property Homes assistant. How can I help you today?</div>
    </div>
    <div class="chat-input-area">
        <input type="text" id="user-input-field" placeholder="Ask about properties..." onkeypress="if(event.key === 'Enter') sendChat()">
        <button onclick="sendChat()"><i class="bi bi-send-fill"></i></button>
    </div>
</div>

<!-- ABOUT COMPANY -->
<section class="about-section">
<div class="container">

<div class="row align-items-center">

<div class="col-md-6">
<img src="../photo/nbg.jpg" class="img-fluid rounded ">
</div>

<div class="col-md-6">

<h2 class="section-title mb-3">Who We Are</h2>

<p>
Iloilo Top Property Homes or <span class="highlight"><b>ITPH</b></span> is a real estate platform that showcases premium
subdivisions and residential properties in Iloilo. Our goal is to help families
find safe, modern, and comfortable homes in well-planned communities.
</p>

<p>
We provide reliable property listings, reservation services, and detailed
information about subdivisions to help buyers make the best investment
decisions.
</p>

</div>

</div>

</div>
</section>

<!-- MISSION VISION -->

<section class="about-section" style="background:#f6f6f0;">

<div class="container">

<div class="text-center mb-5">
<h2 class="section-title">Our Mission & Vision</h2>
</div>

<div class="row g-4">

<div class="col-md-6">

<div class="icon-box">
<i class="bi bi-bullseye"></i>
<h5>Our Mission</h5>
<p>
To provide accessible and trustworthy property information while helping
clients find the perfect home for their families.
</p>
</div>

</div>

<div class="col-md-6">

<div class="icon-box">
<i class="bi bi-eye"></i>
<h5>Our Vision</h5>
<p>
To become a trusted real estate platform in Iloilo that connects people
to quality homes and investment opportunities.
</p>
</div>

</div>

</div>

</div>

</section>

<!-- TEAM -->

<section class="about-section">

<div class="container">

<div class="text-center mb-5">
<h2 class="section-title">Our Team</h2>
</div>

<div class="row g-4">

<div class="col-md-4">
<div class="team-card">
<img src="../photo/profilepic.webp">
<h5 class="mt-3">Property Consultant</h5>
<p class="text-muted">Sales Specialist</p>
</div>
</div>

<div class="col-md-4">
<div class="team-card">
<img src="../photo/profilepic.webp">
<h5 class="mt-3">Marketing Manager</h5>
<p class="text-muted">Property Marketing</p>
</div>
</div>

<div class="col-md-4">
<div class="team-card">
<img src="../photo/profilepic.webp">
<h5 class="mt-3">Client Support</h5>
<p class="text-muted">Customer Assistance</p>
</div>
</div>

</div>

</div>

</section>
<!--FOOTER -->
<footer class="footer mt-0">
    <div class="container">
        <div class="row">
            <!-- About Section with Logo -->
            <div class="col-md-4 mb-4 text-center text-md-start">
                <div class="footer-logo-text mb-2">ITPH</div>
                <hr class="footer-divider">
                <p class="footer-about-text">
                    Bringing quality living closer to your future.
Iloilo Top Property Homes presents beautiful houses within well-planned subdivisions in Iloilo, providing a safe environment and modern living for homeowners
            </div>

            <!-- Quick Links -->
            <div class="col-md-2 mb-4">
                <h6>Quick Links</h6>
                <ul class="list-unstyled">
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="">About Us</a></li>
                    <li><a href="../user_side/news.php">Latest News</a></li>
                    <li><a href="../user_side/vlogs.php">Vlogs</a></li>
                </ul>
            </div>

            <!-- Properties -->
            <div class="col-md-2 mb-4">
                <h6>Properties</h6>
                <ul class="list-unstyled">
                  <li><a href="../user_side/monticello.php">Monticello</a></li>
                
                    <li><a href="../user_side/amani.php">Amani Homes</a></li>
                </ul>
            </div>

            <!-- Tools / Extras -->
            <div class="col-md-4 mb-4">
                <h6>Tools</h6>
                <ul class="list-unstyled">
                    <li><a href="../user_side/contact_us.php">Contact Us</a></li>
                    <li><a href="../user_side/reservation.php">Reserve Now</a></li>
                </ul>
            </div>
        </div>

        <div class="row mt-3">
    <div class="col-12 text-center">
        <a href="#top" class="back-to-top">
            <span class="arrow">➤</span> Back to Top
        </a>
    </div>
</div>

        <!-- Contact Info -->
        <div class="row mt-3">
            <div class="col-12 text-center footer-contact">
                <span><i class="bi bi-geo-alt-fill"></i> Pavia, Iloilo City</span>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <span><i class="bi bi-envelope-fill"></i> ITPH.com</span>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <span><i class="bi bi-telephone-fill"></i> (+63) 912 345 6789</span>
            </div>
        </div>

        <!-- Social Icons -->
        <div class="row mt-2">
            <div class="col-12 text-center footer-social">
                <a href="#"><i class="bi bi-facebook"></i></a>
               
                <a href="#"><i class="bi bi-instagram"></i></a>
                
                <a href="#"><i class="bi bi-tiktok"></i></i></a>
            </div>
        </div>

        <hr class="footer-bottom-divider">

        <!-- Bottom Footer -->
        <div class="row">
            <div class="col-12 text-center bottom-footer">
                © 2026 IloIlo Top Property Homes. All rights reserved. <a href="#">Privacy Policy</a> | <a href="#">Terms and Conditions</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
AOS.init({ once:true });

// Scroll effect: hide top contact
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    const topContact = document.querySelector('.top-contact');
    if(window.scrollY > 50){ 
        navbar.classList.add('scrolled'); 
        topContact.classList.add('hidden'); 
    } else { 
        navbar.classList.remove('scrolled'); 
        topContact.classList.remove('hidden'); 
    }
});

window.addEventListener('scroll', () => {

const navbar = document.querySelector('.navbar');
const topContact = document.querySelector('.top-contact');

if(window.scrollY > 50){

navbar.classList.add('scrolled');
topContact.classList.add('hidden');

}else{

navbar.classList.remove('scrolled');
topContact.classList.remove('hidden');

}

});

</script>
<script>
AOS.init({ once:true });

// Chat Window Toggle
function toggleChat() {
    const chatWin = document.getElementById('chat-window');
    chatWin.style.display = (chatWin.style.display === 'flex') ? 'none' : 'flex';
}

// Send Message to PHP Backend
async function sendChat() {
    const inputField = document.getElementById('user-input-field');
    const chatMessages = document.getElementById('chat-messages');
    const message = inputField.value.trim();

    if (!message) return;

    // Display User Message
    chatMessages.innerHTML += `<div class="msg msg-user">${message}</div>`;
    inputField.value = '';
    chatMessages.scrollTop = chatMessages.scrollHeight;

    // Display Loading Placeholder
    const loadingId = "loading-" + Date.now();
    chatMessages.innerHTML += `<div class="msg msg-bot" id="${loadingId}">Typing...</div>`;
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try {
        const formData = new FormData();
        formData.append('message', message);

        // Make sure backends/chat.php exists!
        const response = await fetch('../backends/chat.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        document.getElementById(loadingId).innerText = data.reply;
    } catch (error) {
        document.getElementById(loadingId).innerText = "I'm sorry, I'm having trouble connecting. Please try again later.";
    }
    chatMessages.scrollTop = chatMessages.scrollHeight;
}
</script>


</body>
</html>

