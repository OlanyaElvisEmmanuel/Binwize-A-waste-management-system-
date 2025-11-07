<?php
if (!isset($currentPage)) {
    $currentPage = '';
}

?>
<aside class="left-sidebar">
  <div>
    <div class="brand-logo d-flex align-items-center justify-content-between px-4 py-3">
      <a href="OfficerDashboard.php" class="text-nowrap logo-img">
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
          <span class="hide-menu">Officer</span>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" href="OfficerDashboard.php" aria-expanded="false">
            <span><i class="ti ti-layout-dashboard"></i></span>
            <span class="hide-menu">Dashboard</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'tasks' ? 'active' : ''; ?>" href="OfficerTasks.php" aria-expanded="false">
            <span><i class="ti ti-checklist"></i></span>
            <span class="hide-menu">My Tasks</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'history' ? 'active' : ''; ?>" href="OfficerReportsHistory.php" aria-expanded="false">
            <span><i class="ti ti-history"></i></span>
            <span class="hide-menu">Reports History</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'notifications' ? 'active' : ''; ?>" href="OfficerNotifications.php" aria-expanded="false">
            <span><i class="ti ti-bell"></i></span>
            <span class="hide-menu">Notifications</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'profile' ? 'active' : ''; ?>" href="OfficerProfile.php" aria-expanded="false">
            <span><i class="ti ti-user"></i></span>
            <span class="hide-menu">Profile</span>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</aside>

