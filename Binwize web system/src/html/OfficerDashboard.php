<?php
require __DIR__ . '/includes/auth.php';
require_officer_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'dashboard';
$officer = current_officer();
$officerId = (int)$officer['user_id'];

$stats = [
    'assigned' => fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM reports WHERE assigned_officer_id = ' . $officerId, 'count'),
    'pending' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE assigned_officer_id = $officerId AND status = 'Pending'", 'count'),
    'in_progress' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE assigned_officer_id = $officerId AND status = 'In Progress'", 'count'),
    'completed' => fetch_scalar($conn, "SELECT COUNT(*) AS count FROM reports WHERE assigned_officer_id = $officerId AND status IN ('Completed','Collected')", 'count'),
];

$avgRating = 0;
$ratingCount = 0;
$ratingResult = $conn->query("SELECT AVG(r.stars) AS avg_rating, COUNT(*) AS rating_count 
                              FROM ratings r 
                              JOIN reports rep ON r.report_id = rep.report_id 
                              WHERE rep.assigned_officer_id = $officerId AND rep.status = 'Collected'");
if ($ratingResult) {
    $row = $ratingResult->fetch_assoc();
    if ($row) {
        $avgRating = isset($row['avg_rating']) && $row['avg_rating'] !== null ? round((float)$row['avg_rating'], 1) : 0;
        $ratingCount = (int)($row['rating_count'] ?? 0);
    }
}

$recentTasks = [];
$tasksSql = "SELECT r.report_id, r.description, r.status, r.created_on,
                    resident.name AS resident_name,
                    a.name AS area_name
             FROM reports r
             JOIN users resident ON r.user_id = resident.user_id
             LEFT JOIN areas a ON resident.area_id = a.area_id
             WHERE r.assigned_officer_id = $officerId
             ORDER BY r.created_on DESC
             LIMIT 10";
$tRes = $conn->query($tasksSql);
if ($tRes && $tRes->num_rows > 0) {
    while ($row = $tRes->fetch_assoc()) {
        $recentTasks[] = $row;
    }
}

$recentRatings = [];
$ratingsSql = "SELECT rate.rating_id, rate.stars, rate.feedback, rate.created_on,
                      rep.report_id,
                      resident.name AS resident_name
               FROM ratings rate
               JOIN reports rep ON rate.report_id = rep.report_id
               LEFT JOIN users resident ON rate.user_id = resident.user_id
               WHERE rep.assigned_officer_id = $officerId
               ORDER BY rate.created_on DESC
               LIMIT 5";
$rRes = $conn->query($ratingsSql);
if ($rRes && $rRes->num_rows > 0) {
    while ($row = $rRes->fetch_assoc()) {
        $recentRatings[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Officer Dashboard</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>
<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include __DIR__ . '/includes/officer_sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include __DIR__ . '/includes/officer_topbar.php'; ?>

      <div class="container-fluid py-4">
        <div class="mb-4">
          <h3 class="fw-semibold mb-1">Welcome back</h3>
          <p class="text-muted mb-0">Review your assigned tasks and track your performance ratings.</p>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Assigned Reports</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($stats['assigned']); ?></h4>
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
                <span class="text-uppercase small text-muted fw-semibold">Completed</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($stats['completed']); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <?php if ($avgRating > 0): ?>
        <div class="row g-4 mb-4">
          <div class="col-12">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                  <div>
                    <h5 class="card-title fw-semibold mb-1">Average Rating</h5>
                    <p class="text-muted mb-0">Based on <?php echo number_format($ratingCount); ?> resident feedback entries</p>
                  </div>
                  <div class="text-end">
                    <h2 class="fw-bold mb-0"><?php echo number_format($avgRating, 1); ?> / 5</h2>
                    <div class="text-warning">
                      <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="ti ti-star<?php echo $i <= round($avgRating) ? '-filled' : ''; ?>"></i>
                      <?php endfor; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="row g-4">
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <div>
                    <h5 class="card-title fw-semibold mb-1">Recent Tasks</h5>
                    <p class="text-muted mb-0">Latest assignments and updates</p>
                  </div>
                  <a href="OfficerTasks.php" class="btn btn-outline-primary btn-sm">View all tasks</a>
                </div>
                <div class="table-responsive">
                  <table class="table align-middle mb-0">
                    <thead>
                      <tr>
                        <th scope="col">Report</th>
                        <th scope="col">Resident</th>
                        <th scope="col">Area</th>
                        <th scope="col">Status</th>
                        <th scope="col">Assigned</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($recentTasks)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-5">No tasks assigned yet.</td></tr>
                      <?php else: ?>
                        <?php foreach ($recentTasks as $task): ?>
                          <tr>
                            <td>
                              <span class="fw-semibold">#<?php echo htmlspecialchars($task['report_id']); ?></span>
                              <div class="text-muted small"><?php echo htmlspecialchars($task['description'] ?? ''); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($task['resident_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($task['area_name'] ?? ''); ?></td>
                            <td><?php echo format_status_badge($task['status']); ?></td>
                            <td><?php echo format_datetime($task['created_on']); ?></td>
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
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <h5 class="card-title fw-semibold mb-3">Latest Resident Feedback</h5>
                <?php if (empty($recentRatings)): ?>
                  <div class="text-center text-muted py-5">No ratings yet.</div>
                <?php else: ?>
                  <div class="list-group list-group-flush">
                    <?php foreach ($recentRatings as $rating): ?>
                      <div class="list-group-item px-0">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                          <div>
                            <span class="fw-semibold">Report #<?php echo htmlspecialchars($rating['report_id']); ?></span>
                            <p class="text-muted small mb-0">"<?php echo htmlspecialchars($rating['feedback'] ?: 'No comment'); ?>"</p>
                          </div>
                          <span class="badge bg-warning text-dark">
                            <i class="ti ti-star-filled"></i> <?php echo (int)$rating['stars']; ?>/5
                          </span>
                        </div>
                        <div class="text-muted small">
                          <?php echo htmlspecialchars($rating['resident_name'] ?? 'Resident'); ?> • <?php echo format_datetime($rating['created_on']); ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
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

