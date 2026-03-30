<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Top Bar -->
<div class="top-bar d-none d-md-block">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center py-1">
      <div class="d-flex gap-3 text-white-50 small">
        <span><i class="fas fa-map-marker-alt me-1"></i>Pakistan</span>
        <span><i class="fas fa-phone me-1"></i>+92-300-0000000</span>
      </div>
      <div class="d-flex gap-3 text-white-50 small">
        <a href="#" class="text-white-50 text-decoration-none">Help</a>
        <a href="#" class="text-white-50 text-decoration-none">Safety Tips</a>
      </div>
    </div>
  </div>
</div>

<!-- Main Navbar -->
<nav class="navbar navbar-expand-lg main-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>">
      <span class="brand-logo">OLX</span>
      <span class="brand-pk">Pakistan</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <i class="fas fa-bars text-white"></i>
    </button>

    <!-- Search Bar -->
    <div class="nav-search mx-3 flex-grow-1 d-none d-lg-block">
      <form action="<?= BASE_URL ?>/search.php" method="GET">
        <div class="input-group">
          <select name="category" class="form-select search-cat-select">
            <option value="">All Categories</option>
            <?php
            $cats = getCategories($conn);
            foreach ($cats as $cat):
            ?>
            <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="q" class="form-control search-input" placeholder="Search anything...">
          <button class="btn btn-search" type="submit"><i class="fas fa-search"></i></button>
        </div>
      </form>
    </div>

    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <?php if (isLoggedIn()): ?>
          <?php $unread = getUnreadCount($conn, $_SESSION['user_id']); ?>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/chat/index.php" class="nav-link text-white position-relative">
              <i class="fas fa-comments fa-lg"></i>
              <?php if ($unread > 0): ?>
              <span class="badge bg-danger position-absolute top-0 start-100 translate-middle"><?= $unread ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item dropdown">
            <a href="#" class="nav-link text-white dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
              <?php if (!empty($_SESSION['user_avatar'])): ?>
              <img src="<?= BASE_URL ?>/uploads/avatars/<?= $_SESSION['user_avatar'] ?>" class="rounded-circle" width="32" height="32" style="object-fit:cover">
              <?php else: ?>
              <div class="avatar-circle"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
              <?php endif; ?>
              <span class="d-none d-lg-inline"><?= sanitize($_SESSION['user_name']) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile/index.php"><i class="fas fa-user me-2 text-primary"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile/my-ads.php"><i class="fas fa-list me-2 text-primary"></i>My Ads</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/chat/index.php"><i class="fas fa-comments me-2 text-primary"></i>Messages <?php if($unread>0) echo "<span class='badge bg-danger'>$unread</span>"; ?></a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt me-2 text-danger"></i>Logout</a></li>
            </ul>
          </li>
          <li class="nav-item ms-2">
            <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-post-ad">
              <i class="fas fa-plus me-1"></i> Post Ad
            </a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-light me-1">Login</a>
          </li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-post-ad">
              <i class="fas fa-plus me-1"></i> Post Ad
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <!-- Mobile Search -->
      <form action="<?= BASE_URL ?>/search.php" method="GET" class="d-lg-none mt-3 mb-2">
        <div class="input-group">
          <input type="text" name="q" class="form-control" placeholder="Search...">
          <button class="btn btn-warning" type="submit"><i class="fas fa-search"></i></button>
        </div>
      </form>
    </div>
  </div>
</nav>

<!-- Flash Message -->
<?php $flash = getFlash(); if ($flash): ?>
<div class="container mt-3">
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'info') ?> alert-dismissible fade show">
    <?= sanitize($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>
