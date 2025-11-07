<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'residents';
$admin = current_admin();

$totalResidents = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM users WHERE role = 'resident'", 'count');
$activeReporters = fetch_scalar($conn, 'SELECT COUNT(DISTINCT user_id) AS count FROM reports', 'count');
$reportsPending = fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE status = 'Pending'", 'count');
$ratingsGiven = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM ratings', 'count');

$residents = [];
$residentsSql = "SELECT u.user_id, u.name, u.email, u.phone, u.created_on,
                        a.name AS area_name,
                        (SELECT COUNT(*) FROM reports r WHERE r.user_id = u.user_id) AS total_reports,
                        (SELECT COUNT(*) FROM reports r WHERE r.user_id = u.user_id AND r.status = 'Pending') AS pending_reports,
                        (SELECT COUNT(*) FROM ratings rt WHERE rt.user_id = u.user_id) AS ratings_given
                 FROM users u
                 LEFT JOIN areas a ON u.area_id = a.area_id
                 WHERE u.role = 'resident'
                 ORDER BY u.name
                 LIMIT 30";
$residentResult = $conn->query($residentsSql);
if ($residentResult && $residentResult->num_rows > 0) {
    while ($row = $residentResult->fetch_assoc()) {
        $residents[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Manage Residents</title>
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
            <h3 class="fw-semibold mb-1">Resident Directory</h3>
            <p class="text-muted mb-0">See who is reporting, how active they are, and manage their access.</p>
          </div>
          <a href="#" class="btn btn-success mt-3 mt-sm-0">
            <i class="ti ti-user-plus me-2"></i>Add Resident
          </a>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Total Residents</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($totalResidents); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Active Reporters</span>
                <h4 class="fw-bold mt-2 mb-0 text-primary"><?php echo number_format($activeReporters); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Pending Reports</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($reportsPending); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Ratings Submitted</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($ratingsGiven); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex flex-column flex-lg-row gap-3 align-items-start align-items-lg-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Residents</h5>
                <p class="text-muted mb-0">First 30 residents ordered alphabetically.</p>
              </div>
              <div class="d-flex flex-column flex-sm-row gap-3 w-100 w-sm-auto">
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                  <input type="text" class="form-control" placeholder="Search residents" disabled>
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
                    <th scope="col">Resident</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Area</th>
                    <th scope="col">Reports (Total / Pending)</th>
                    <th scope="col">Ratings Given</th>
                    <th scope="col">Joined</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($residents)): ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted py-5">No residents registered.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($residents as $resident): ?>
                      <tr>
                        <td><span class="fw-semibold"><?php echo htmlspecialchars($resident['name']); ?></span></td>
                        <td>
                          <div class="small">📧 <?php echo htmlspecialchars($resident['email']); ?></div>
                          <?php if (!empty($resident['phone'])): ?>
                            <div class="small">📞 <?php echo htmlspecialchars($resident['phone']); ?></div>
                          <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($resident['area_name'] ?? 'Unassigned'); ?></td>
                        <td>
                          <?php echo number_format($resident['total_reports'] ?? 0); ?> total /
                          <span class="text-warning"><?php echo number_format($resident['pending_reports'] ?? 0); ?> pending</span>
                        </td>
                        <td><?php echo number_format($resident['ratings_given'] ?? 0); ?></td>
                        <td><?php echo format_datetime($resident['created_on']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="text-muted small mt-3">Bulk invitations, exports, and resident status controls will appear here soon.</div>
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

