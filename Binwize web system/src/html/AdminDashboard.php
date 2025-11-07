<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'dashboard';
$admin = current_admin();

$stats = [
    'total_reports' => fetch_scalar($conn, 'SELECT COUNT(*) AS total_reports FROM reports', 'total_reports'),
    'pending_reports' => fetch_scalar($conn, "SELECT COUNT(*) AS pending_reports FROM reports WHERE status = 'Pending'", 'pending_reports'),
    'in_progress_reports' => fetch_scalar($conn, "SELECT COUNT(*) AS in_progress_reports FROM reports WHERE status = 'In Progress'", 'in_progress_reports'),
    'completed_reports' => fetch_scalar($conn, "SELECT COUNT(*) AS completed_reports FROM reports WHERE status IN ('Completed','Collected')", 'completed_reports'),
    'collected_reports' => fetch_scalar($conn, "SELECT COUNT(*) AS collected_reports FROM reports WHERE status = 'Collected'", 'collected_reports'),
    'unassigned_reports' => fetch_scalar($conn, 'SELECT COUNT(*) AS unassigned_reports FROM reports WHERE assigned_officer_id IS NULL', 'unassigned_reports'),
    'total_residents' => fetch_scalar($conn, "SELECT COUNT(*) AS total_residents FROM users WHERE role = 'resident'", 'total_residents'),
    'active_officers' => fetch_scalar($conn, "SELECT COUNT(*) AS active_officers FROM users WHERE role = 'officer'", 'active_officers'),
    'total_admins' => fetch_scalar($conn, "SELECT COUNT(*) AS total_admins FROM users WHERE role = 'admin'", 'total_admins'),
    'total_areas' => fetch_scalar($conn, 'SELECT COUNT(*) AS total_areas FROM areas', 'total_areas'),
];

$ratingSummary = [
    'average' => 0,
    'count' => 0,
];

$ratingsResult = $conn->query('SELECT AVG(stars) AS avg_rating, COUNT(*) AS rating_count FROM ratings');
if ($ratingsResult) {
    $row = $ratingsResult->fetch_assoc();
    if ($row) {
        $ratingSummary['average'] = isset($row['avg_rating']) && $row['avg_rating'] !== null
            ? round((float)$row['avg_rating'], 1)
            : 0;
        $ratingSummary['count'] = (int)($row['rating_count'] ?? 0);
    }
}

$recentReports = [];
$reportsSql = "SELECT r.report_id, r.description, r.status, r.created_on, 
                       resident.name AS resident_name, resident.phone AS resident_phone, resident.email AS resident_email,
                       officer.name AS officer_name,
                       area.name AS area_name
                FROM reports r
                JOIN users resident ON r.user_id = resident.user_id
                LEFT JOIN users officer ON r.assigned_officer_id = officer.user_id
                LEFT JOIN areas area ON resident.area_id = area.area_id
                ORDER BY r.created_on DESC
                LIMIT 6";
$reportResult = $conn->query($reportsSql);
if ($reportResult && $reportResult->num_rows > 0) {
    while ($row = $reportResult->fetch_assoc()) {
        $recentReports[] = $row;
    }
}

$recentRatings = [];
$ratingsSql = "SELECT rate.rating_id, rate.stars, rate.feedback, rate.created_on,
                       rep.report_id, rep.description AS report_description,
                       officer.name AS officer_name,
                       resident.name AS resident_name
                FROM ratings rate
                JOIN reports rep ON rate.report_id = rep.report_id
                LEFT JOIN users officer ON rep.assigned_officer_id = officer.user_id
                LEFT JOIN users resident ON rate.user_id = resident.user_id
                ORDER BY rate.created_on DESC
                LIMIT 5";
$recentRatingsResult = $conn->query($ratingsSql);
if ($recentRatingsResult && $recentRatingsResult->num_rows > 0) {
    while ($row = $recentRatingsResult->fetch_assoc()) {
        $recentRatings[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize Admin Dashboard</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
  <style>
    .stat-card {
      border-left: 5px solid transparent;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 0.85rem 1.2rem -0.8rem rgba(0, 0, 0, 0.45);
    }
    .badge-rounded {
      border-radius: 999px;
    }
    .rating-pill {
      min-width: 42px;
      display: inline-flex;
      justify-content: center;
      align-items: center;
      border-radius: 999px;
      padding: 0.35rem 0.85rem;
      font-weight: 600;
      background: rgba(246, 199, 0, 0.15);
      color: #d97706;
    }
  </style>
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
            <h3 class="fw-semibold">Waste Collection Snapshot</h3>
            <p class="text-muted mb-0">Track reports, assignments, and service quality at a glance.</p>
          </div>
          <a href="#" class="btn btn-success mt-3 mt-sm-0">
            <i class="ti ti-plus me-2"></i>Create New Report
          </a>
        </div>

        <div class="row g-4 mb-2">
          <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#2e7d32;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Total Reports</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['total_reports']); ?></h3>
                <p class="text-muted mb-0">Across all areas</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#fb8c00;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Pending Reports</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['pending_reports']); ?></h3>
                <p class="text-muted mb-0">Waiting for action</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#0288d1;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">In Progress</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['in_progress_reports']); ?></h3>
                <p class="text-muted mb-0">Being handled by officers</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#43a047;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Collected</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['collected_reports']); ?></h3>
                <p class="text-muted mb-0">Waste cleared and rated</p>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-12 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#5e35b1;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Active Officers</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['active_officers']); ?></h3>
                <p class="text-muted mb-0">Responding to assignments</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#039be5;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Residents</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['total_residents']); ?></h3>
                <p class="text-muted mb-0">Registered reporters</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-xl-3">
            <div class="card stat-card shadow-sm border-0" style="border-left-color:#00897b;">
              <div class="card-body">
                <span class="text-uppercase text-muted fw-semibold small">Service Areas</span>
                <h3 class="fw-bold mt-2 mb-1"><?php echo number_format($stats['total_areas']); ?></h3>
                <p class="text-muted mb-0">Covered barangays/streets</p>
              </div>
            </div>
          </div>
          <div class="col-12 col-xl-3">
            <div class="card shadow-sm border-0 h-100">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <div>
                    <span class="text-uppercase text-muted fw-semibold small">Average Rating</span>
                    <h3 class="fw-bold mb-0"><?php echo number_format($ratingSummary['average'], 1); ?> / 5</h3>
                  </div>
                  <div class="rating-pill">
                    <i class="ti ti-star me-1"></i><?php echo number_format($ratingSummary['average'], 1); ?>
                  </div>
                </div>
                <p class="text-muted mb-1"><?php echo number_format($ratingSummary['count']); ?> resident feedback entries</p>
                <div class="progress" style="height: 6px;">
                  <?php
                  $progressValue = min(100, ($ratingSummary['average'] / 5) * 100);
                  ?>
                  <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $progressValue; ?>%" aria-valuenow="<?php echo $progressValue; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <small class="text-muted d-block mt-2">Higher ratings mean faster, cleaner collections.</small>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <h5 class="card-title fw-semibold mb-1">Latest Reports</h5>
                    <p class="text-muted mb-0">Most recent cases filed by residents.</p>
                  </div>
                  <a href="#" class="btn btn-outline-primary btn-sm">View all</a>
                </div>
                <div class="table-responsive">
                  <table class="table align-middle mb-0">
                    <thead>
                      <tr>
                        <th scope="col">Report</th>
                        <th scope="col">Resident</th>
                        <th scope="col">Area</th>
                        <th scope="col">Assigned Officer</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col">Filed On</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($recentReports)): ?>
                        <tr>
                          <td colspan="6" class="text-center text-muted py-5">No reports submitted yet.</td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($recentReports as $report): ?>
                          <tr>
                            <td>
                              <span class="fw-semibold">#<?php echo htmlspecialchars($report['report_id']); ?></span>
                              <p class="text-muted small mb-0"><?php echo htmlspecialchars($report['description'] ?? 'No description provided'); ?></p>
                            </td>
                            <td>
                              <div class="fw-semibold"><?php echo htmlspecialchars($report['resident_name']); ?></div>
                              <div class="text-muted small"><?php echo htmlspecialchars($report['resident_email']); ?></div>
                              <?php if (!empty($report['resident_phone'])): ?>
                                <div class="text-muted small">📞 <?php echo htmlspecialchars($report['resident_phone']); ?></div>
                              <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($report['area_name'] ?? 'Unassigned'); ?></td>
                            <td><?php echo htmlspecialchars($report['officer_name'] ?? 'Not assigned'); ?></td>
                            <td class="text-center"><?php echo format_status_badge($report['status']); ?></td>
                            <td><?php echo format_datetime($report['created_on']); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <h5 class="card-title fw-semibold mb-1">Latest Resident Feedback</h5>
                    <p class="text-muted mb-0">See how residents rate the collection experience.</p>
                  </div>
                </div>
                <?php if (empty($recentRatings)): ?>
                  <div class="text-center text-muted py-5">No ratings submitted yet.</div>
                <?php else: ?>
                  <div class="list-group list-group-flush">
                    <?php foreach ($recentRatings as $rating): ?>
                      <div class="list-group-item px-0">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                          <div>
                            <span class="fw-semibold">Report #<?php echo htmlspecialchars($rating['report_id']); ?></span>
                            <p class="text-muted small mb-0">"<?php echo htmlspecialchars($rating['feedback'] ?: 'No comment provided'); ?>"</p>
                          </div>
                          <span class="rating-pill">
                            <i class="ti ti-star-filled me-1"></i><?php echo (int)$rating['stars']; ?>/5
                          </span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted">
                          <span><?php echo htmlspecialchars($rating['resident_name'] ?? 'Resident'); ?></span>
                          <span><?php echo htmlspecialchars($rating['officer_name'] ?? 'Unassigned Officer'); ?></span>
                        </div>
                        <div class="text-muted small mt-1"><?php echo format_datetime($rating['created_on']); ?></div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <footer class="py-4 text-center text-muted small">
          Built for the BinWize waste management platform.
        </footer>
      </div>
    </div>
  </div>

  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/sidebarmenu.js"></script>
  <script src="../assets/js/app.min.js"></script>
</body>

</html>