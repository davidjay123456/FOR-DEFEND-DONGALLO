<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dongallo Apartment</title>
  <link rel="stylesheet" href="index.css">
</head>
<body>
  <header>
    <div class="navbar">
      <h2 class="logo">Dongallo Apartment</h2>

      <nav class="nav-menu" id="nav-menu">
        <ul>
          <li><a href="index.php" class="active">Home</a></li>
          <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['user_type'] === 'admin'): ?>
              <li><a href="admin_dashboard.php">Dashboard</a></li>
            <?php else: ?>
              <li><a href="tenant_dashboard.php">Dashboard</a></li>
            <?php endif; ?>
            <li><a href="logout.php">Logout</a></li>
          <?php else: ?>
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php">Register</a></li>
          <?php endif; ?>
        </ul>
      </nav>

      <div class="hamburger" id="hamburger">
        <span></span>
        <span></span>
        <span></span>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="hero-content">
      <h1>Welcome to Dongallo Apartment</h1>
      <p>Experience comfort, security, and convenience in one place.<br>Your home away from home awaits you.</p>

      <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="buttons">
          <a href="login.php" class="btn">Login</a>
          <a href="register.php" class="btn btn-outline">Register</a>
        </div>
      <?php else: ?>
        <div class="buttons">
          <?php if ($_SESSION['user_type'] === 'admin'): ?>
            <a href="admin_dashboard.php" class="btn">Go to Dashboard</a>
          <?php else: ?>
            <a href="tenant_dashboard.php" class="btn">Go to Dashboard</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-outline">Logout</a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="features">
    <div class="feature-box">
      <h3>🏠 Spacious Rooms</h3>
      <p>Modern and fully furnished rooms designed to meet your needs.</p>
    </div>
    <div class="feature-box">
      <h3>💧 Reliable Utilities</h3>
      <p>Water and electricity services with regular maintenance checks.</p>
    </div>
    <div class="feature-box">
      <h3>🔒 Secure Environment</h3>
      <p>24/7 CCTV and gated premises for your peace of mind.</p>
    </div>
  </section>

  <!-- ✅ ABOUT SECTION -->
  <section class="about" id="about">
    <div class="about-content">
      <h2>About Dongallo Apartment</h2>
      <p>
        Dongallo Apartment offers quality living spaces for students, professionals, and families.
        We aim to provide safe, affordable, and comfortable accommodations located in a friendly community.
        Our staff ensures cleanliness, security, and customer satisfaction in every stay.
      </p>
    </div>
  </section>

  <!-- ✅ CONTACT SECTION -->
  <section class="contact" id="contact">
    <div class="contact-content">
      <h2>Contact Us</h2>
      <p>Have questions or want to schedule a visit? We’d love to hear from you!</p>

      <div class="contact-details">
        <p><strong>📍 Address:</strong> Purok Pula Villa Verde Iligan City, Lanao Del Norte</p>
        <p><strong>📞 Phone:</strong> +63 970 920 7471</p>
        <p><strong>📧 Email:</strong> dongalloapartments@gmail.com</p>
      </div>

      <div class="buttons">
        <a href="mailto:dongalloapartments@gmail.com" class="btn">Send Email</a>
      </div>
    </div>
  </section>

  <footer>
    <p>© <?php echo date("Y"); ?> Dongallo Apartment | All Rights Reserved</p>
  </footer>

  <script>
    // Mobile Navbar Toggle
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('nav-menu');
    hamburger.addEventListener('click', () => {
      navMenu.classList.toggle('active');
      hamburger.classList.toggle('active');
    });
  </script>
</body>
</html>