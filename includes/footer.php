<!-- Footer -->
<footer class="main-footer mt-5">
  <div class="footer-top">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-3 col-md-6">
          <div class="footer-brand mb-3">
            <span class="brand-logo">OLX</span><span class="brand-pk">Pakistan</span>
          </div>
          <p class="text-white-50 small">Pakistan's #1 Free Classifieds Site. Buy &amp; sell anything — electronics, cars, property, furniture &amp; more.</p>
          <div class="social-links mt-3">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
          </div>
        </div>
        <div class="col-lg-2 col-md-6">
          <h6 class="footer-heading">Popular Categories</h6>
          <ul class="footer-links">
            <li><a href="<?= BASE_URL ?>/search.php?category=1">Electronics</a></li>
            <li><a href="<?= BASE_URL ?>/search.php?category=2">Vehicles</a></li>
            <li><a href="<?= BASE_URL ?>/search.php?category=3">Property</a></li>
            <li><a href="<?= BASE_URL ?>/search.php?category=4">Furniture</a></li>
            <li><a href="<?= BASE_URL ?>/search.php?category=5">Fashion</a></li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h6 class="footer-heading">Quick Links</h6>
          <ul class="footer-links">
            <li><a href="<?= BASE_URL ?>">Home</a></li>
            <li><a href="<?= BASE_URL ?>/ads/post.php">Post Ad</a></li>
            <li><a href="<?= BASE_URL ?>/search.php">Browse Ads</a></li>
            <?php if(isLoggedIn()): ?>
            <li><a href="<?= BASE_URL ?>/profile/my-ads.php">My Ads</a></li>
            <li><a href="<?= BASE_URL ?>/chat/index.php">Messages</a></li>
            <?php else: ?>
            <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
            <li><a href="<?= BASE_URL ?>/auth/register.php">Register</a></li>
            <?php endif; ?>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h6 class="footer-heading">Help & Support</h6>
          <ul class="footer-links">
            <li><a href="#">Safety Tips</a></li>
            <li><a href="#">How It Works</a></li>
            <li><a href="#">Terms of Use</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Contact Us</a></li>
          </ul>
        </div>
        <div class="col-lg-3 col-md-12">
          <h6 class="footer-heading">Download App</h6>
          <p class="text-white-50 small">Get the OLX app for a better experience</p>
          <a href="#" class="app-btn mb-2">
            <i class="fab fa-google-play"></i>
            <div><small>GET IT ON</small><br><strong>Google Play</strong></div>
          </a>
          <a href="#" class="app-btn">
            <i class="fab fa-apple"></i>
            <div><small>DOWNLOAD ON THE</small><br><strong>App Store</strong></div>
          </a>
        </div>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <p class="mb-0 text-white-50 small">&copy; <?= date('Y') ?> OLX Pakistan. All rights reserved.</p>
        <p class="mb-0 text-white-50 small">Made with <i class="fas fa-heart text-danger"></i> in Pakistan</p>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
