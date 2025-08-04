<!-- index.html -->
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta
      name="description"
      content="K-Food Delight - Experience authentic Korean fusion cuisine"
    />
    <meta
      name="keywords"
      content="Korean food, fusion cuisine, restaurant, food delivery"
    />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;600&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
    />
    <link rel="stylesheet" href="css/style.css"/>
    <link rel="stylesheet" href="css/sigin.css"/>
    <link rel="shortcut icon" href="../logo-tab-icon.ico" type="image/x-icon" />
    <title>K-Food Delight</title>
  </head>
  <body>
    <div class="navbar">
      <div class="navdiv">
        <div class="logo">
          <a href="#"> K-Food Delights</a>
        </div>
        <nav class="nav-links">
          <ul>
            <li><a href="#aboutus-section">About Us</a></li>
            <li><a href="#product-section">Product</a></li>
            <!-- <li><a href="#faqs-section">FAQs</a></li> -->
            <li><a href="#contact-section">Contact</a></li>
          </ul>
        </nav>
      </div>
    </div>

    <div class="hero-container">
      <div class="wrapper">
        <img
          src="../resources/images/sushi.png"
          alt="sushi"
          class="img-sushi"
        />
        <img src="../resources/images/logo.png" alt="logo" class="img-logo" />
        <img
          src="../resources/images/lasagna.png"
          alt="lasagna"
          class="img-lasagna"
        />
        <div class="heading-k"><h1>K-Food</h1></div>
        <div class="header-back-text">
          <h1>
            K-FOOD DELIGHT K-FOOD DELIGHT K-FOOD DELIGHT K-FOOD DELIGHT K-FOOD
            DELIGHT K-FOOD DELIGHT
          </h1>
        </div>
      </div>
    </div>

    <div class="main-content">
      <section class="aboutus-section" id="aboutus-section">
        <div class="panel">
          <div class="header-p">
            <h1><i class="fas fa-store"></i> About Us</h1>
          </div>
        </div>
        <div class="section-content">
          <p>
            K-Food Delight, in Philam, Quezon City, offers delicious homemade
            Filipino-fusion cuisine. Owners Michelle J. Javillo and Krystal E.
            Selisana create unique dishes, from lasagna and sushi to their
            signature spicy chicken pastil. We cater to students, families,
            professionals, and anyone craving exciting flavors. We're passionate
            about providing high-quality food and memorable dining experiences,
            and we strive to be Quezon City's leading provider of innovative
            Filipino-fusion dishes.
          </p>
        </div>
      </section>

      <!-- Replace the existing product-section with this code -->
      <section class="product-section" id="product-section">
        <div class="panel">
          <div class="header-p">
            <h1><i class="fas fa-bowl-food"></i> Our Menu</h1>
          </div>
        </div>
        <div class="section-content">
          <div class="image-slider">
            <div class="slider-container">
              <div class="slide fade">
                <img src="..resources/images/pastil.jpg" alt="Pastil" />
                <div class="product-info">
                  <h3>Pastil</h3>
                  <p>Comes with different tastes!</p>
                  <span class="price">₱170.00</span>
                  <a href="#" class="order-btn" onclick="openLoginModal()">Order Now</a>
                </div>
              </div>
              <div class="slide fade">
                <img src="..resources/images/sushi.jpg" alt="Sushi" />
                <div class="product-info">
                  <h3>Sushi</h3>
                  <p>Fresh and flavorful sushi!</p>
                  <span class="price">₱250.00</span>
                  <a href="#" class="order-btn" onclick="openLoginModal()">Order Now</a>
                </div>
              </div>
              <div class="slide fade">
                <img src="..resources/images/lasagna.jpg" alt="Lasagna" />
                <div class="product-info">
                  <h3>Lasagna</h3>
                  <p>Filipino-style lasagna!</p>
                  <span class="price">₱300.00</span>
                  <a href="#" class="order-btn" onclick="openLoginModal()">Order Now</a>
                </div>
              </div>
            </div>

            <button class="slider-btn prev-button">
              <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slider-btn next-button">
              <i class="fas fa-chevron-right"></i>
            </button>

            <div class="dots-container"></div>
          </div>
        </div>
      </section>

      <section class="faqs-section" id="faqs-section">
        <div class="panel">
          <div class="header-p">
            <h1><i class="fas fa-question-circle"></i> FAQs</h1>
          </div>
        </div>
        <div class="section-content">
          <div class="faq-item">
            <h3>What are your hours?</h3>
            <p>We are open from 11 AM to 9 PM, Monday through Saturday.</p>
          </div>
          <div class="faq-item">
            <h3>Do you offer catering?</h3>
            <p>Yes, we do! Please contact us for more information.</p>
          </div>
        </div>
      </section>

      <section class="contact-section" id="contact-section">
        <div class="panel">
          <div class="header-p">
            <h1><i class="fas fa-envelope"></i> Contact</h1>
          </div>
        </div>
        <div class="section-content">
          <div class="contact-info">
            <p>
              <i class="fas fa-map-marker-alt"></i> 123 Main Street, Anytown, CA
              91234
            </p>
            <p><i class="fas fa-phone"></i> (555) 555-5555</p>
            <p><i class="fas fa-envelope"></i> info@kfooddelights.com</p>
          </div>
        </div>
      </section>
    </div>

    <button id="scroll-to-top" title="Go to top">
      <i class="fas fa-arrow-up"></i>
    </button>

    <footer class="footer-section">
      <div class="footer-content">
        <div class="footer-bottom">
          <p>&copy; 2025 K-Food Delights. All rights reserved.</p>
        </div>
      </div>
    </footer>
<!-- Login Modal -->
<div id="loginModal" class="modal">
  <div class="modal-content login-box">
    <span class="close" onclick="closeModal()">&times;</span>
    <h2>Sign In</h2>

    <form action="login.php" method="POST">
      <label>Username</label>
      <input type="text" name="username" placeholder="Username" required />

      <label>Password</label>
      <input type="password" name="password" placeholder="Password" required />

      <button type="submit" class="login-btn">Sign In</button>

      <div class="form-options">
        <a href="#" class="no-account" onclick="switchToSignup()">Don't have an account?</a>
        <a href="#" class="forgot">Forgot Password</a>
      </div>
    </form>
  </div>
</div>

<!-- Sign Up Modal -->
<div id="signupModal" class="modal">
  <div class="modal-content-signup">
    <span class="close" onclick="closeSignupModal()">&times;</span>
    <h2>Sign Up</h2>

<form id="signupForm" method="POST">
  <input type="text" name="firstname" placeholder="First Name" required />
  <input type="text" name="lastname" placeholder="Last Name" required />
  <input type="email" name="email" placeholder="Email" required />
  <input type="text" name="username" placeholder="Username" required />
  <input type="password" name="password" placeholder="Password" required />

  <button type="submit" class="login-btn" name="submit">Register</button>

  <div class="form-options">
    <a href="#" class="no-account" onclick="switchToLogin()">Already have an account?</a>
  </div>
</form>

  </div>
</div>
<script>
document.getElementById("signupForm").addEventListener("submit", function (e) {
  e.preventDefault(); // prevent form from reloading the page

  const formData = new FormData(this);

  fetch("register.php", {
    method: "POST",
    body: formData,
  })
  .then(response => response.text())
  .then(data => {
    if (data.includes("success")) {
      alert("✅ Registered successfully!");
      closeSignupModal();   // hide signup modal
      openLoginModal();     // show login modal
      this.reset();         // optional: clear the form fields
    } else {
      alert("❌ Registration failed:\n" + data);
      console.error(data); // log full error
    }
  })
  .catch(error => {
    alert("❌ An error occurred:\n" + error);
    console.error("Error:", error);
  });
});
</script>

    <script src="js/signin.js"></script>
    <script src="js/script.js"></script>
    
  </body>
</html>
