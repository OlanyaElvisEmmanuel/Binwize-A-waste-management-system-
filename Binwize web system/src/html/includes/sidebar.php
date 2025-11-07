<?php
if (!isset($currentPage)) {
    $currentPage = '';
}

?>
<aside class="left-sidebar">
  <div>
    <div class="brand-logo d-flex align-items-center justify-content-between px-4 py-3">
      <a href="AdminDashboard.php" class="text-nowrap logo-img">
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
          <span class="hide-menu">Overview</span>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" href="AdminDashboard.php" aria-expanded="false">
            <span><i class="ti ti-layout-dashboard"></i></span>
            <span class="hide-menu">Dashboard</span>
          </a>
        </li>
        <li class="nav-small-cap">
          <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
          <span class="hide-menu">Operations</span>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>" href="AdminReports.php" aria-expanded="false">
            <span><i class="ti ti-trash"></i></span>
            <span class="hide-menu">Manage Reports</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'users' ? 'active' : ''; ?>" href="AdminManageUsers.php" aria-expanded="false">
            <span><i class="ti ti-users"></i></span>
            <span class="hide-menu">Manage Users</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'officers' ? 'active' : ''; ?>" href="AdminOfficers.php" aria-expanded="false">
            <span><i class="ti ti-user-cog"></i></span>
            <span class="hide-menu">Officers Overview</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'residents' ? 'active' : ''; ?>" href="AdminResidents.php" aria-expanded="false">
            <span><i class="ti ti-user"></i></span>
            <span class="hide-menu">Residents Overview</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'areas' ? 'active' : ''; ?>" href="AdminManageAreas.php" aria-expanded="false">
            <span><i class="ti ti-map"></i></span>
            <span class="hide-menu">Service Areas</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'notifications' ? 'active' : ''; ?>" href="AdminNotifications.php" aria-expanded="false">
            <span><i class="ti ti-bell"></i></span>
            <span class="hide-menu">Notifications</span>
          </a>
        </li>
        <li class="nav-small-cap">
          <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
          <span class="hide-menu">Account</span>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link <?php echo $currentPage === 'profile' ? 'active' : ''; ?>" href="AdminProfile.php" aria-expanded="false">
            <span><i class="ti ti-user"></i></span>
            <span class="hide-menu">My Profile</span>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</aside>

