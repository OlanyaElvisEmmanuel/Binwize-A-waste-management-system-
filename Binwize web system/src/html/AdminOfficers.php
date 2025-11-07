<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'officers';
$admin = current_admin();

$totalOfficers = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM users WHERE role = 'officer'", 'count');
$pendingAssignments = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM officer_tasks WHERE status = 'Pending'", 'count');
$inProgressAssignments = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM officer_tasks WHERE status = 'In Progress'", 'count');
$completedAssignments = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM officer_tasks WHERE status IN ('Completed','Collected')", 'count');

$officers = [];
$officersSql = "SELECT u.user_id, u.name, u.email, u.phone, u.created_on,
                       a.name AS area_name,
                       (SELECT COUNT(*) FROM officer_tasks t WHERE t.officer_id = u.user_id) AS total_tasks,
                       (SELECT COUNT(*) FROM officer_tasks t WHERE t.officer_id = u.user_id AND t.status = 'Pending') AS pending_tasks,
                       (SELECT COUNT(*) FROM officer_tasks t WHERE t.officer_id = u.user_id AND t.status IN ('Completed','Collected')) AS completed_tasks,
                       (SELECT ROUND(AVG(rt.stars), 1) FROM ratings rt JOIN reports rep ON rt.report_id = rep.report_id WHERE rep.assigned_officer_id = u.user_id) AS avg_rating
                FROM users u
                LEFT JOIN areas a ON u.area_id = a.area_id
                WHERE u.role = 'officer'
                ORDER BY u.name";
$officerResult = $conn->query($officersSql);
if ($officerResult && $officerResult->num_rows > 0) {
    while ($row = $officerResult->fetch_assoc()) {
        $officers[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Manage Officers</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include __DIR__ . '/includes/topbar.php'; ?>

      <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between mb-4">
          <div>
            <h3 class="fw-semibold mb-1">Manage Collection Officers</h3>
            <p class="text-muted mb-0">Track workload, performance, and assignments per officer.</p>
          </div>
          <a href="#" class="btn btn-success mt-3 mt-sm-0">
            <i class="ti ti-user-plus me-2"></i>Add Officer
          </a>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Active Officers</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($totalOfficers); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Pending Assignments</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($pendingAssignments); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">In Progress</span>
                <h4 class="fw-bold mt-2 mb-0 text-info"><?php echo number_format($inProgressAssignments); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Completed / Collected</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($completedAssignments); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex flex-column flex-lg-row gap-3 align-items-start align-items-lg-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Officer Roster</h5>
                <p class="text-muted mb-0">Overview of officer workload and resident feedback averages.</p>
              </div>
              <div class="d-flex flex-column flex-sm-row gap-3 w-100 w-sm-auto">
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                  <input type="text" class="form-control" placeholder="Search officers" disabled>
                </div>
                <select class="form-select" disabled>
                  <option selected>Filter by area</option>
                </select>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Officer</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Area</th>
                    <th scope="col" class="text-center">Tasks (Total / Pending / Done)</th>
                    <th scope="col">Avg. Rating</th>
                    <th scope="col">Joined</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($officers)): ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted py-5">No officers registered.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($officers as $officer): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold"><?php echo htmlspecialchars($officer['name']); ?></span>
                        </td>
                        <td>
                          <div class="small">📧 <?php echo htmlspecialchars($officer['email']); ?></div>
                          <?php if (!empty($officer['phone'])): ?>
                            <div class="small">📞 <?php echo htmlspecialchars($officer['phone']); ?></div>
                          <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($officer['area_name'] ?? 'Unassigned'); ?></td>
                        <td class="text-center">
                          <?php echo number_format($officer['total_tasks'] ?? 0); ?> /
                          <span class="text-warning"><?php echo number_format($officer['pending_tasks'] ?? 0); ?></span> /
                          <span class="text-success"><?php echo number_format($officer['completed_tasks'] ?? 0); ?></span>
                        </td>
                        <td>
                          <?php
                          $avg = $officer['avg_rating'];
                          echo $avg !== null ? number_format((float)$avg, 1) . ' / 5' : 'No ratings yet';
                          ?>
                        </td>
                        <td><?php echo format_datetime($officer['created_on']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="text-muted small mt-3">Bulk assignment tools and performance insights will be added here.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/sidebarmenu.js"></script>
  <script src="../assets/js/app.min.js"></script>
</body>

</html>

