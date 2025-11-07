<?php
if (!isset($resident)) {
    $resident = null;
}
?>
<header class="app-header">
  <nav class="navbar navbar-expand-lg navbar-light px-4">
    <ul class="navbar-nav">
      <li class="nav-item d-block d-xl-none">
        <a class="nav-link sidebartoggler nav-icon-hover" id="headerCollapse" href="javascript:void(0)">
          <i class="ti ti-menu-2"></i>
        </a>
      </li>
    </ul>
    <div class="ms-auto d-flex align-items-center">
      <?php if ($resident): ?>
        <span class="me-3 text-muted">Hi, <strong><?php echo htmlspecialchars($resident['name']); ?></strong></span>
      <?php endif; ?>
      <div class="dropdown">
        <a class="d-flex align-items-center nav-link nav-icon-hover" href="#" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
          <img src="../assets/images/profile/user-1.jpg" alt="Avatar" width="38" height="38" class="rounded-circle">
        </a>
        <div class="dropdown-menu dropdown-menu-end dropdown-menu-animate-up" aria-labelledby="userDropdown">
          <div class="p-3">
            <?php if ($resident): ?>
              <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($resident['name']); ?></p>
              <p class="mb-3 text-muted small"><?php echo htmlspecialchars($resident['email']); ?></p>
            <?php endif; ?>
            <a href="ResidentProfile.php" class="dropdown-item d-flex align-items-center gap-2">
              <i class="ti ti-user"></i> My Profile
            </a>
            <div class="dropdown-divider"></div>
            <a href="ResidentLogout.php" class="dropdown-item text-danger d-flex align-items-center gap-2">
              <i class="ti ti-logout"></i> Sign out
            </a>
          </div>
        </div>
      </div>
    </div>
  </nav>
</header>

