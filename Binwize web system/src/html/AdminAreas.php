<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'areas';
$admin = current_admin();

$totalAreas = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM areas', 'count');
$areasWithPending = fetch_scalar($conn, "SELECT COUNT(DISTINCT area_id) AS count FROM reports WHERE status = 'Pending'", 'count');
$areasWithOfficers = fetch_scalar($conn, "SELECT COUNT(DISTINCT area_id) AS count FROM users WHERE role = 'officer' AND area_id IS NOT NULL", 'count');
$areasWithResidents = fetch_scalar($conn, "SELECT COUNT(DISTINCT area_id) AS count FROM users WHERE role = 'resident' AND area_id IS NOT NULL", 'count');

$areas = [];
$areasSql = "SELECT a.area_id, a.name, a.description, a.created_on, a.updated_on,
                    (SELECT COUNT(*) FROM users u WHERE u.area_id = a.area_id AND u.role = 'resident') AS residents_count,
                    (SELECT COUNT(*) FROM users u WHERE u.area_id = a.area_id AND u.role = 'officer') AS officers_count,
                    (SELECT COUNT(*) FROM reports r WHERE r.area_id = a.area_id) AS reports_count,
                    (SELECT COUNT(*) FROM reports r WHERE r.area_id = a.area_id AND r.status = 'Pending') AS pending_reports,
                    (SELECT COUNT(*) FROM reports r WHERE r.area_id = a.area_id AND r.status IN ('Completed','Collected')) AS completed_reports
             FROM areas a
             ORDER BY a.name";
$areaResult = $conn->query($areasSql);
if ($areaResult && $areaResult->num_rows > 0) {
    while ($row = $areaResult->fetch_assoc()) {
        $areas[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Manage Service Areas</title>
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
            <h3 class="fw-semibold mb-1">Service Areas</h3>
            <p class="text-muted mb-0">Monitor coverage, resident distribution, and outstanding tasks per area.</p>
          </div>
          <a href="#" class="btn btn-success mt-3 mt-sm-0">
            <i class="ti ti-map-plus me-2"></i>Create Area
          </a>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Total Areas</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($totalAreas); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Areas with Pending Reports</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($areasWithPending); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Areas with Officers</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($areasWithOfficers); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Areas with Residents</span>
                <h4 class="fw-bold mt-2 mb-0 text-primary"><?php echo number_format($areasWithResidents); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex flex-column flex-lg-row gap-3 align-items-start align-items-lg-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Area Directory</h5>
                <p class="text-muted mb-0">Sorted alphabetically with resident and task counts.</p>
              </div>
              <div class="d-flex flex-column flex-sm-row gap-3 w-100 w-sm-auto">
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                  <input type="text" class="form-control" placeholder="Search areas" disabled>
                </div>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Area</th>
                    <th scope="col">Description</th>
                    <th scope="col">Residents</th>
                    <th scope="col">Officers</th>
                    <th scope="col">Reports (Total / Pending / Done)</th>
                    <th scope="col">Created</th>
                    <th scope="col">Updated</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($areas)): ?>
                    <tr>
                      <td colspan="7" class="text-center text-muted py-5">No service areas configured.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($areas as $area): ?>
                      <tr>
                        <td><span class="fw-semibold"><?php echo htmlspecialchars($area['name']); ?></span></td>
                        <td class="text-muted small" style="max-width: 280px;">
                          <?php echo htmlspecialchars($area['description'] ?: 'No description provided'); ?>
                        </td>
                        <td><?php echo number_format($area['residents_count'] ?? 0); ?></td>
                        <td><?php echo number_format($area['officers_count'] ?? 0); ?></td>
                        <td>
                          <?php echo number_format($area['reports_count'] ?? 0); ?> /
                          <span class="text-warning"><?php echo number_format($area['pending_reports'] ?? 0); ?></span> /
                          <span class="text-success"><?php echo number_format($area['completed_reports'] ?? 0); ?></span>
                        </td>
                        <td><?php echo format_datetime($area['created_on']); ?></td>
                        <td><?php echo format_datetime($area['updated_on']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="text-muted small mt-3">Area assignment tools, capacity planning, and mapping integration will be added here.</div>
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

