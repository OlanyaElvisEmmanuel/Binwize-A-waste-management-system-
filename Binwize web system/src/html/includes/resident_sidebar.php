<?php
if (!isset($currentPage)) {
    $currentPage = '';
}

?>
<aside class="left-sidebar">
  <div>
    <div class="brand-logo d-flex align-items-center justify-content-between px-4 py-3">
      <a href="ResidentDashboard.php" class="text-nowrap logo-img">
        <img src="../assets/images/logos/dark-logo.svg" width="160" alt="BinWize logo" />
      </a>
      <div class="close-btn d-xl-none d-block sidebartoggler cursor-pointer" id="sidebarCollapse">
        <i class="ti ti-x fs-8"></i>
      </div>
    </div>
    <nav class="sidebar-nav scroll-sidebar" data-simplebar="">
      <ul id="sidebarnav">
        <li class="nav-small-cap">
          <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
          <span class="hide-menu">Resident</span>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" href="ResidentDashboard.php" aria-expanded="false">
            <span><i class="ti ti-home"></i></span>
            <span class="hide-menu">Dashboard</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>" href="ResidentMyReports.php" aria-expanded="false">
            <span><i class="ti ti-list-details"></i></span>
            <span class="hide-menu">My Reports</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'submit' ? 'active' : ''; ?>" href="ResidentSubmitReport.php" aria-expanded="false">
            <span><i class="ti ti-report"></i></span>
            <span class="hide-menu">Submit Report</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'notifications' ? 'active' : ''; ?>" href="ResidentNotifications.php" aria-expanded="false">
            <span><i class="ti ti-bell"></i></span>
            <span class="hide-menu">Notifications</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'profile' ? 'active' : ''; ?>" href="ResidentProfile.php" aria-expanded="false">
            <span><i class="ti ti-user"></i></span>
            <span class="hide-menu">Profile</span>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</aside>

