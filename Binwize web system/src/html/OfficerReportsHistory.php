<?php
require __DIR__ . '/includes/auth.php';
require_officer_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'history';
$officer = current_officer();
$officerId = (int)$officer['user_id'];

$filterStatus = $_GET['status'] ?? '';

$tasks = [];
$tasksSql = "SELECT ot.task_id, ot.report_id, ot.status, ot.created_on, ot.updated_on,
                    r.description,
                    resident.name AS resident_name,
                    a.name AS area_name
             FROM officer_tasks ot
             JOIN reports r ON ot.report_id = r.report_id
             JOIN users resident ON r.user_id = resident.user_id
             LEFT JOIN areas a ON resident.area_id = a.area_id
             WHERE ot.officer_id = $officerId";
if ($filterStatus) {
    $tasksSql .= " AND ot.status = '" . $conn->real_escape_string($filterStatus) . "'";
}
$tasksSql .= " ORDER BY ot.created_on DESC LIMIT 100";
$tRes = $conn->query($tasksSql);
if ($tRes && $tRes->num_rows > 0) {
    while ($row = $tRes->fetch_assoc()) {
        $tasks[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Reports History</title>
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
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between mb-4">
          <div>
            <h3 class="fw-semibold mb-1">Reports History</h3>
            <p class="text-muted mb-0">Browse your completed and past tasks.</p>
          </div>
          <form method="get" class="d-flex gap-2 mt-3 mt-sm-0">
            <select name="status" class="form-select">
              <option value="">All Statuses</option>
              <option value="Pending" <?php echo $filterStatus === 'Pending' ? 'selected' : ''; ?>>Pending</option>
              <option value="In Progress" <?php echo $filterStatus === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
              <option value="Completed" <?php echo $filterStatus === 'Completed' ? 'selected' : ''; ?>>Completed</option>
              <option value="Collected" <?php echo $filterStatus === 'Collected' ? 'selected' : ''; ?>>Collected</option>
            </select>
            <button type="submit" class="btn btn-outline-primary">Filter</button>
          </form>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Task</th>
                    <th scope="col">Resident</th>
                    <th scope="col">Area</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created</th>
                    <th scope="col">Updated</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No tasks found.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold">Task #<?php echo htmlspecialchars($task['task_id']); ?></span>
                          <div class="text-muted small">Report #<?php echo htmlspecialchars($task['report_id']); ?></div>
                          <div class="text-muted small mt-1"><?php echo htmlspecialchars($task['description'] ?? ''); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($task['resident_name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($task['area_name'] ?? ''); ?></td>
                        <td><?php echo format_status_badge($task['status']); ?></td>
                        <td><?php echo format_datetime($task['created_on']); ?></td>
                        <td><?php echo format_datetime($task['updated_on']); ?></td>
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

