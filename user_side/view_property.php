<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js https://cdnjs.cloudflare.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self';"); 
header("X-Content-Type-Options: nosniff"); 
header("X-Frame-Options: SAMEORIGIN"); 
header("Referrer-Policy: no-referrer-when-downgrade");
session_start();
require_once __DIR__ . '/../backends/config.php';
$conn = get_db_connection();

if(!isset($_GET['id'])){
    die("Property not found.");
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM propertiies WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$prop = $result->fetch_assoc();

if(!$prop){
    die("Property not found."); 
}

$property_page = $prop['property_page'] ?? '';
$type_map = [
    'monticello' => 'Monticello Homes Pavia',
    'amani'      => 'Amani Homes',
];
$type = $type_map[$property_page] ?? 'Unknown Type';

$title       = $prop['title'];
$location    = $prop['location'];
$description = $prop['description'];
$price       = $prop['price'];
$bedrooms    = $prop['bedrooms'];
$bathrooms   = $prop['bathrooms'];
$avail_units = $prop['available_units'] ?? 0;

$images = [];
$imageQuery = $conn->prepare("SELECT image FROM property_images WHERE property_id=?");
$imageQuery->bind_param("i", $id);
$imageQuery->execute();
$imageResult = $imageQuery->get_result();
while($img = $imageResult->fetch_assoc()){
    $images[] = decrypt_data($img['image']);
}

$stmt = $conn->prepare("UPDATE propertiies SET views = views + 1 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// Check profile completeness if logged in
$profileIncomplete = false;
if(isset($_SESSION['user_id'])){
    $userStmt = $conn->prepare("SELECT fullname, email, phone FROM customers WHERE id=?");
    $userStmt->bind_param("i", $_SESSION['user_id']);
    $userStmt->execute();
    $userData = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();
    $profileIncomplete = empty($userData['fullname']) || empty($userData['email']) || empty($userData['phone']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/common.css">
<link rel="stylesheet" href="css/view_property.css">
</head>
<style> /* =========================
   CAROUSEL
========================= */
.carousel-section {
    position: relative;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 30px;
}

.carousel-img-wrapper {
    position: relative;
    width: 100%;
    height: 680px;
    overflow: hidden;
}

.carousel-img-wrapper::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, transparent 50%, rgba(10,9,6,.5) 100%);
    pointer-events: none;
    z-index: 1;
}

#propertyCarousel { position: relative; }
.carousel-inner { border-radius: 0; }

.carousel-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 7s ease, opacity .9s ease;
    transform: scale(1.03);
}

.carousel-item.active .carousel-img { transform: scale(1); }

/* Dot indicators */
.carousel-dots {
    position: absolute;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 10;
}

.carousel-dot {
    width: 28px;
    height: 3px;
    background: rgba(255,255,255,.4);
    border-radius: 2px;
    cursor: pointer;
    transition: background .3s, width .3s;
}

.carousel-dot.active {
    background: #bfa158;
    width: 44px;
}

/* Counter */
.carousel-counter {
    position: absolute;
    bottom: 24px;
    right: 44px;
    z-index: 10;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: 2px;
    color: rgba(255,255,255,.75);
    text-transform: uppercase;
}

/* Arrows */
.custom-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    justify-content: center;
    align-items: center;
    width: 52px;
    height: 52px;
    background: rgba(255,255,255,.12);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.3);
    border-radius: 50%;
    padding: 0;
    cursor: pointer;
    z-index: 10;
    font-size: 1.1rem;
    color: #fff;
    opacity: 0;
    transition: opacity .3s, background .3s, transform .3s;
}
/* =========================
   IMAGE VIEWER (FACEBOOK STYLE)
========================= */
.image-viewer {
    display: none;
    position: fixed;
    z-index: 9999;
    inset: 0;
    background: rgba(0,0,0,0.95);
    justify-content: center;
    align-items: center;
}

.image-viewer img {
    max-width: 90%;
    max-height: 90%;
    object-fit: contain;
    animation: zoomIn .3s ease;
}

@keyframes zoomIn {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.close-viewer {
    position: absolute;
    top: 20px;
    right: 30px;
    font-size: 40px;
    color: #fff;
    cursor: pointer;
}

.viewer-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    font-size: 40px;
    color: #fff;
    background: rgba(255,255,255,0.1);
    border: none;
    padding: 10px 16px;
    cursor: pointer;
}

.viewer-arrow.left { left: 20px; }
.viewer-arrow.right { right: 20px; }

.viewer-arrow:hover {
    background: rgba(255,255,255,0.3);
}

.clickable-img {
    cursor: zoom-in;
}

#propertyCarousel:hover .custom-arrow { opacity: 1; }
.prev-arrow { left: 20px; }
.next-arrow { right: 20px; }

.custom-arrow:hover {
    background: rgba(191,161,88,.8);
    border-color: #bfa158;
    transform: translateY(-50%) scale(1.08);
}

/* =========================
   LAYOUT GRID
========================= */
.property-layout {
    max-width: 1200px;
    margin: 56px auto 80px;
    padding: 0 30px;
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 60px;
}

/* =========================
   LEFT — CONTENT
========================= */
.property-content {
    animation: fadeUp .7s ease both;
}

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(28px); }
    to   { opacity: 1; transform: translateY(0); }
}

.property-community {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: 3.5px;
    color: #bfa158;
    text-transform: uppercase;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.property-community::before {
    content: '';
    display: inline-block;
    width: 32px;
    height: 1px;
    background: #bfa158;
}

.property-main-title {
    font-family: 'Cormorant Garamond', Garamond, Georgia, serif;
    font-size: 3.2rem;
    font-weight: 400;
    letter-spacing: 1px;
    color: #1a1a16;
    line-height: 1.12;
    margin: 0 0 22px 0;
    text-transform: uppercase;
}

.property-meta-row {
    display: flex;
    align-items: center;
    gap: 28px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.property-meta-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: .82rem;
    font-weight: 600;
    letter-spacing: 1.5px;
    color: #555;
    text-transform: uppercase;
}

.property-meta-item i { color: #bfa158; font-size: 1rem; }

.meta-divider {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #bfa158;
    flex-shrink: 0;
}

.description-section {
    border-top: 1px solid #e0ddd3;
    padding-top: 32px;
}

.discover-title {
    font-family: 'Cormorant Garamond', Garamond, Georgia, serif;
    font-size: 1.9rem;
    font-weight: 400;
    font-style: italic;
    color: #bfa158;
    margin: 0 0 18px 0;
}

.property-description {
    font-size: .96rem;
    line-height: 1.85;
    color: #555;
    max-width: 600px;
}

/* =========================
   RIGHT — PRICE CARD
========================= */
.property-sidebar {
    animation: fadeUp .7s .15s ease both;
}

.price-card {
    background: #fff;
    border: 1px solid #e6e2d7;
    border-top: 3px solid #bfa158;
    padding: 36px 32px 32px;
    position: sticky;
    top: 140px;
}

.price-card-label {
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: 3px;
    color: #bfa158;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.price-card-value {
    font-family: 'Cormorant Garamond', Garamond, Georgia, serif;
    font-size: 2.4rem;
    font-weight: 600;
    color: #1a1a16;
    line-height: 1;
    margin-bottom: 28px;
}

.price-card-divider {
    height: 1px;
    background: #e6e2d7;
    margin: 0 0 24px;
}

.specs-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 28px;
}

.spec-item { display: flex; flex-direction: column; gap: 4px; }

.spec-label {
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: 2px;
    color: #999;
    text-transform: uppercase;
}

.spec-value {
    font-size: 1.05rem;
    font-weight: 600;
    color: #1a1a16;
}

.units-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f6f0e3;
    color: #8a6d2a;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 7px 14px;
    border-radius: 2px;
    margin-bottom: 20px;
}

/* Primary CTA */
.btn-vpreserve {
    display: block;
    width: 100%;
    text-align: center;
    background: #bfa158;
    border: 1px solid #bfa158;
    color: #fff;
    padding: 15px 20px;
    border-radius: 0;
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    text-decoration: none;
    transition: background .3s, color .3s, transform .2s;
    cursor: pointer;
}

.btn-vpreserve:hover {
    background: transparent;
    color: #bfa158;
    transform: translateY(-2px);
    text-decoration: none;
}

/* Secondary outline */
.btn-card-outline {
    display: block;
    width: 100%;
    text-align: center;
    background: transparent;
    border: 1px solid #ccc;
    color: #888;
    padding: 14px 20px;
    border-radius: 0;
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    cursor: pointer;
    margin-top: 10px;
    transition: background .3s, color .3s, border-color .3s;
    text-decoration: none;
}

.btn-card-outline:hover {
    border-color: #bfa158;
    color: #bfa158;
    text-decoration: none;
}

/* Sold out state */
.btn-sold-out {
    display: block;
    width: 100%;
    text-align: center;
    background: #e0ddd3;
    border: none;
    color: #999;
    padding: 15px 20px;
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    cursor: not-allowed;
    border-radius: 0;
}

.login-prompt {
    text-align: center;
    margin-top: 14px;
    font-size: .8rem;
    color: #999;
}

.login-prompt a { color: #bfa158; }



/* =========================
   RESPONSIVE
========================= */
@media (max-width: 1024px) {
    .property-layout { grid-template-columns: 1fr; gap: 40px; }
    .price-card { position: static; }
    .carousel-img-wrapper { height: 500px; }
}

@media (max-width: 768px) {
    .property-main-title { font-size: 2.2rem; }
    .carousel-img-wrapper { height: 360px; }
    .carousel-section { padding: 0; }
    .property-layout { padding: 0 20px; margin-top: 36px; }
    .prev-arrow { left: 10px; }
    .next-arrow { right: 10px; }
}

@media (max-width: 576px) {
    .carousel-img-wrapper { height: 260px; }
    .property-main-title { font-size: 1.8rem; }
    .specs-grid { grid-template-columns: 1fr; }
}
</style>
<body>

<!-- TOP CONTACT -->
<div class="top-contact">
    <div>ITPH.com.ph | (+63) 927 933 3923</div>
    <div>
        <i class="bi bi-facebook me-2"></i>
        <i class="bi bi-instagram me-2"></i>
        <i class="bi bi-tiktok"></i>
    </div>
</div>

<!-- NAVBAR -->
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
        <li class="nav-item"><a class="nav-link" href="contact_us.php">Contact Us</a></li>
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
                        <p class="small text-muted">Watch our latest property tours, real estate tips, and guides about buying homes.</p>
                        <a href="vlogs.php" class="btn btn-outline-primary btn-sm">Watch Vlogs</a>
                    </div>
                </div>
            </div>
        </li>
      </ul>
      <?php if(isset($_SESSION['user_id'])): ?>
        <div class="dropdown">
            <button class="btn btn-reserve dropdown-toggle" type="button" data-bs-toggle="dropdown">
                Hello, <?= htmlspecialchars($_SESSION['fullname']) ?> 👋
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="../user_side/account.php">My Account</a></li>
                <li><a class="dropdown-item" href="../user_side/log_out.php">Logout</a></li>
            </ul>
        </div>
      <?php else: ?>
        <a href="../user_side/login.php" class="btn btn-reserve">Log in</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- CHATBOT -->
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
        <input type="text" id="user-input-field" placeholder="Ask about properties..." onkeypress="if(event.key==='Enter') sendChat()">
        <button onclick="sendChat()"><i class="bi bi-send-fill"></i></button>
    </div>
</div>

<!-- ═══════════════════ CAROUSEL ═══════════════════ -->
<div class="carousel-section">
  <div id="propertyCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="false">
    <div class="carousel-img-wrapper">
      <div class="carousel-inner" style="height:100%;">
        <?php $active = true; foreach($images as $img): ?>
        <div class="carousel-item <?= $active ? 'active' : '' ?>" style="height:100%;">
          <img class="carousel-img clickable-img"
     src="../photo/uploads/<?= htmlspecialchars($img) ?>"
     alt="<?= htmlspecialchars($title) ?>"
     data-index="<?= $active ? 0 : array_search($img, $images) ?>">
        </div>
        <?php $active = false; endforeach; ?>
      </div>

      <button class="custom-arrow prev-arrow" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
      <button class="custom-arrow next-arrow" aria-label="Next"><i class="bi bi-chevron-right"></i></button>

      <div class="carousel-dots" id="carouselDots"></div>
      <div class="carousel-counter" id="carouselCounter">1 / <?= count($images) ?></div>
    </div>
  </div>
</div>
<!-- IMAGE VIEWER MODAL -->
<div id="imageViewer" class="image-viewer">
    <span class="close-viewer">&times;</span>

    <button class="viewer-arrow left">&#10094;</button>
    <img id="viewerImg" src="">
    <button class="viewer-arrow right">&#10095;</button>
</div>

<!-- ═══════════════════ CONTENT GRID ═══════════════════ -->
<div class="property-layout">

  <!-- LEFT: Property Details -->
  <div class="property-content">
    <p class="property-community"><?= htmlspecialchars($type) ?></p>
    <h1 class="property-main-title"><?= htmlspecialchars($title) ?></h1>

    <div class="property-meta-row">
      <div class="property-meta-item">
        <i class="bi bi-geo-alt-fill"></i>
        <span><?= htmlspecialchars($location) ?></span>
      </div>
      <div class="meta-divider"></div>
      <div class="property-meta-item">
        <i class="bi bi-door-open"></i>
        <span><?= $bedrooms ?> Bedrooms</span>
      </div>
      <div class="meta-divider"></div>
      <div class="property-meta-item">
        <i class="bi bi-droplet"></i>
        <span><?= $bathrooms ?> Bathrooms</span>
      </div>
    </div>

    <div class="description-section">
      <h3 class="discover-title">Discover your dream space</h3>
      <p class="property-description"><?= htmlspecialchars($description) ?></p>
    </div>
  </div>

  <!-- RIGHT: Price Card -->
  <div class="property-sidebar">
    <div class="price-card">

      <p class="price-card-label">Price Range From</p>
      <p class="price-card-value">PHP <?= number_format($price) ?></p>

      <div class="price-card-divider"></div>

      <div class="specs-grid">
        <div class="spec-item">
          <span class="spec-label">Bedrooms</span>
          <span class="spec-value"><?= $bedrooms ?></span>
        </div>
        <div class="spec-item">
          <span class="spec-label">Bathrooms</span>
          <span class="spec-value"><?= $bathrooms ?></span>
        </div>
        <div class="spec-item">
          <span class="spec-label">Location</span>
          <span class="spec-value"><?= htmlspecialchars($location) ?></span>
        </div>
        <div class="spec-item">
          <span class="spec-label">Type</span>
          <span class="spec-value"><?= htmlspecialchars($type) ?></span>
        </div>
      </div>

      <div class="price-card-divider"></div>

      <?php if($avail_units > 0): ?>
        <div class="units-badge">
          <i class="bi bi-house-check-fill"></i>
          <span><?= $avail_units ?> Unit<?= $avail_units > 1 ? 's' : '' ?> Available</span>
        </div>

        <?php if(isset($_SESSION['user_id'])): ?>
          <?php if($profileIncomplete): ?>
            <a href="../user_side/account.php" class="btn-vpreserve">Complete Account First</a>
          <?php else: ?>
            <a href="reservation.php?house=<?= urlencode($title) ?>&property_page=<?= urlencode($prop['property_page']) ?>"
               class="btn-vpreserve">Book Appointment</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="../user_side/login.php" class="btn-vpreserve">Log in to Book</a>
          <p class="login-prompt">Not a member? <a href="../user_side/register.php">Create an account</a></p>
        <?php endif; ?>

      <?php else: ?>
        <div class="units-badge" style="background:#f0eded; color:#999;">
          <i class="bi bi-house-x-fill"></i>
          <span>No Units Available</span>
        </div>
        <div class="btn-sold-out">Sold Out</div>
      <?php endif; ?>

    </div>
  </div>

</div>
<!-- ═══════════════════ END CONTENT GRID ═══════════════════ -->

<!-- FOOTER -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4 text-center">
                <div class="footer-logo-text mb-2">ITPH</div>
                <hr class="footer-divider">
                <p class="footer-about-text">Bringing quality living closer to your future. Iloilo Top Property Homes presents beautiful houses within well-planned subdivisions in Iloilo, providing a safe environment and modern living for homeowners.</p>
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
                    <li><a href="../user_side/contact_us.php">Contact Us</a></li>
                    <li><a href="../user_side/reservation.php">Reserve Now</a></li>
                </ul>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12 text-center">
                <a href="#top" class="back-to-top">➤ Back to Top</a>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12 text-center footer-contact">
                <span><i class="bi bi-geo-alt-fill"></i> Pavia, Iloilo City</span>
                &nbsp;|&nbsp;
                <span><i class="bi bi-envelope-fill"></i> ITPH.com</span>
                &nbsp;|&nbsp;
                <span><i class="bi bi-telephone-fill"></i> (+63) 912 345 6789</span>
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-12 text-center footer-social">
                <a href="https://www.facebook.com/profile.php?id=61558274993355"><i class="bi bi-facebook"></i></a>
                <a href="#"><i class="bi bi-instagram"></i></a>
                <a href="#"><i class="bi bi-tiktok"></i></a>
            </div>
        </div>
        <hr class="footer-bottom-divider">
        <div class="row">
            <div class="col-12 text-center bottom-footer">
                © 2026 Iloilo Top Property Homes. All rights reserved.
                <a href="#">Privacy Policy</a> | <a href="#">Terms and Conditions</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const carouselEl = document.getElementById('propertyCarousel');
    const bsCarousel = new bootstrap.Carousel(carouselEl, { interval: 3000, wrap: true });

    const items = carouselEl.querySelectorAll('.carousel-item');
    const total = items.length;
    const dotsContainer = document.getElementById('carouselDots');
    const counter = document.getElementById('carouselCounter');

    items.forEach((_, i) => {
        const d = document.createElement('div');
        d.className = 'carousel-dot' + (i === 0 ? ' active' : '');
        d.addEventListener('click', () => bsCarousel.to(i));
        dotsContainer.appendChild(d);
    });

    carouselEl.querySelector('.prev-arrow').addEventListener('click', () => bsCarousel.prev());
    carouselEl.querySelector('.next-arrow').addEventListener('click', () => bsCarousel.next());

    carouselEl.addEventListener('slid.bs.carousel', function (e) {
        const idx = e.to;
        dotsContainer.querySelectorAll('.carousel-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        counter.textContent = (idx + 1) + ' / ' + total;
    });

    window.addEventListener('scroll', () => {
        const navbar = document.querySelector('.navbar');
        const topContact = document.querySelector('.top-contact');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
            topContact.classList.add('hidden');
        } else {
            navbar.classList.remove('scrolled');
            topContact.classList.remove('hidden');
        }
    });
});

function toggleChat() {
    const chatWin = document.getElementById('chat-window');
    chatWin.style.display = (chatWin.style.display === 'flex') ? 'none' : 'flex';
}

async function sendChat() {
    const inputField = document.getElementById('user-input-field');
    const chatMessages = document.getElementById('chat-messages');
    const message = inputField.value.trim();
    if (!message) return;

    chatMessages.innerHTML += `<div class="msg msg-user">${message}</div>`;
    inputField.value = '';
    chatMessages.scrollTop = chatMessages.scrollHeight;

    const loadingId = "loading-" + Date.now();
    chatMessages.innerHTML += `<div class="msg msg-bot" id="${loadingId}">Typing...</div>`;
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try {
        const formData = new FormData();
        formData.append('message', message);
        const response = await fetch('../backends/chat.php', { method: 'POST', body: formData });
        const data = await response.json();
        document.getElementById(loadingId).innerText = data.reply;
    } catch (error) {
        document.getElementById(loadingId).innerText = "I'm sorry, I'm having trouble connecting. Please try again later.";
    }
    chatMessages.scrollTop = chatMessages.scrollHeight;
}
// IMAGE VIEWER LOGIC
const viewer = document.getElementById('imageViewer');
const viewerImg = document.getElementById('viewerImg');
const closeViewer = document.querySelector('.close-viewer');
const images = document.querySelectorAll('.clickable-img');

let currentIndex = 0;
let imgArray = [];

images.forEach((img, index) => {
    imgArray.push(img.src);

    img.addEventListener('click', () => {
        currentIndex = index;
        openViewer();
    });
});

function openViewer() {
    viewer.style.display = 'flex';
    viewerImg.src = imgArray[currentIndex];
}

function closeViewerFunc() {
    viewer.style.display = 'none';
}

function showNext() {
    currentIndex = (currentIndex + 1) % imgArray.length;
    viewerImg.src = imgArray[currentIndex];
}

function showPrev() {
    currentIndex = (currentIndex - 1 + imgArray.length) % imgArray.length;
    viewerImg.src = imgArray[currentIndex];
}

document.querySelector('.viewer-arrow.right').onclick = showNext;
document.querySelector('.viewer-arrow.left').onclick = showPrev;

closeViewer.onclick = closeViewerFunc;

// click outside image closes
viewer.addEventListener('click', (e) => {
    if (e.target === viewer) closeViewerFunc();
});

// keyboard support
document.addEventListener('keydown', (e) => {
    if (viewer.style.display === 'flex') {
        if (e.key === 'ArrowRight') showNext();
        if (e.key === 'ArrowLeft') showPrev();
        if (e.key === 'Escape') closeViewerFunc();
    }
});
</script>
</body>
</html>