<?php
require __DIR__ . '/includes/auth.php';
require_resident_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'dashboard';
$resident = current_resident();
$residentId = (int)$resident['user_id'];

$stats = [
    'total' => fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM reports WHERE user_id = ' . $residentId, 'count'),
    'pending' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE user_id = $residentId AND status = 'Pending'", 'count'),
    'in_progress' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE user_id = $residentId AND status = 'In Progress'", 'count'),
    'collected' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE user_id = $residentId AND status = 'Collected'", 'count'),
    'ratings_given' => fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM ratings WHERE user_id = ' . $residentId, 'count'),
];

$recentReports = [];
$reportsSql = "SELECT r.report_id, r.description, r.status, r.created_on,
                       a.name AS area_name,
                       u2.name AS officer_name
                FROM reports r
                LEFT JOIN areas a ON r.area_id = a.area_id
                LEFT JOIN users u2 ON r.assigned_officer_id = u2.user_id
                WHERE r.user_id = $residentId
                ORDER BY r.created_on DESC
                LIMIT 5";
$rRes = $conn->query($reportsSql);
if ($rRes && $rRes->num_rows > 0) {
    while ($row = $rRes->fetch_assoc()) {
        $recentReports[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Resident Dashboard</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>
<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include __DIR__ . '/includes/resident_sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include __DIR__ . '/includes/resident_topbar.php'; ?>

      <div class="container-fluid py-4">
        <div class="mb-4">
          <h3 class="fw-semibold mb-1">Welcome back</h3>
          <p class="text-muted mb-0">Track your waste reports and see updates from your area.</p>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Total Reports</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($stats['total']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Pending</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($stats['pending']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">In Progress</span>
                <h4 class="fw-bold mt-2 mb-0 text-info"><?php echo number_format($stats['in_progress']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Collected</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($stats['collected']); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Recent Reports</h5>
                <p class="text-muted mb-0">Your last 5 submissions</p>
              </div>
              <a href="ResidentMyReports.php" class="btn btn-outline-primary btn-sm">View all</a>
            </div>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Report</th>
                    <th scope="col">Area</th>
                    <th scope="col">Officer</th>
                    <th scope="col">Status</th>
                    <th scope="col">Submitted</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($recentReports)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-5">No reports yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($recentReports as $r): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold">#<?php echo htmlspecialchars($r['report_id']); ?></span>
                          <div class="text-muted small"><?php echo htmlspecialchars($r['description'] ?? ''); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($r['area_name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($r['officer_name'] ?? 'Not assigned'); ?></td>
                        <td><?php echo format_status_badge($r['status']); ?></td>
                        <td><?php echo format_datetime($r['created_on']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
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

