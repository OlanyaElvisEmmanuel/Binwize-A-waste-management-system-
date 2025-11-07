<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'reports';
$admin = current_admin();
$adminId = (int)$admin['user_id'];
$message = null;
$error = null;

// Handle report updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'Pending';
        $assignedOfficerId = !empty($_POST['assigned_officer_id']) ? (int)$_POST['assigned_officer_id'] : null;
        
        if ($reportId > 0 && $description !== '' && in_array($status, ['Pending', 'In Progress', 'Completed', 'Collected', 'Reopened'])) {
            // Update report
            if ($assignedOfficerId !== null) {
                $stmt = $conn->prepare('UPDATE reports SET description = ?, status = ?, assigned_officer_id = ?, updated_by = ?, updated_on = NOW() WHERE report_id = ?');
                $stmt->bind_param('ssiii', $description, $status, $assignedOfficerId, $adminId, $reportId);
            } else {
                $stmt = $conn->prepare('UPDATE reports SET description = ?, status = ?, assigned_officer_id = NULL, updated_by = ?, updated_on = NOW() WHERE report_id = ?');
                $stmt->bind_param('ssii', $description, $status, $adminId, $reportId);
            }
            
            if ($stmt->execute()) {
                $stmt->close();
                
                // If officer assigned, create/update officer task and notification
                if ($assignedOfficerId !== null) {
                    // Create or update officer task
                    $taskSql = "INSERT INTO officer_tasks (report_id, officer_id, status, created_by, updated_by) 
                               VALUES ($reportId, $assignedOfficerId, '$status', $adminId, $adminId)
                               ON DUPLICATE KEY UPDATE officer_id = VALUES(officer_id), status = VALUES(status), updated_by = VALUES(updated_by), updated_on = NOW()";
                    $conn->query($taskSql);
                    
                    // Create notification for officer
                    $reportInfo = $conn->query("SELECT r.description, a.name as area_name FROM reports r LEFT JOIN areas a ON r.area_id = a.area_id WHERE r.report_id = $reportId");
                    $reportRow = $reportInfo ? $reportInfo->fetch_assoc() : null;
                    $summary = $reportRow && $reportRow['description'] ? $reportRow['description'] : "Report #$reportId";
                    if ($reportRow && $reportRow['area_name']) {
                        $summary .= " ({$reportRow['area_name']})";
                    }
                    $messageText = "You have been assigned a new task: $summary";
                    $notifStmt = $conn->prepare('INSERT INTO notifications (user_id, message, is_read, created_by, updated_by) VALUES (?, ?, 0, ?, ?)');
                    $notifStmt->bind_param('isii', $assignedOfficerId, $messageText, $adminId, $adminId);
                    $notifStmt->execute();
                    $notifStmt->close();
                }
                
                $message = 'Report updated successfully' . ($assignedOfficerId !== null ? ' and officer notified.' : '.');
            } else {
                $error = 'Failed to update report.';
                $stmt->close();
            }
        } else {
            $error = 'Invalid report data.';
        }
    } elseif ($_POST['action'] === 'delete_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        if ($reportId > 0) {
            $stmt = $conn->prepare('DELETE FROM reports WHERE report_id = ?');
            $stmt->bind_param('i', $reportId);
            if ($stmt->execute()) {
                $message = 'Report deleted successfully.';
            } else {
                $error = 'Failed to delete report.';
            }
            $stmt->close();
        } else {
            $error = 'Invalid report ID.';
        }
    }
}

$statusCounts = [
    'total' => fetch_scalar($conn, 'SELECT COUNT(*) AS total_reports FROM reports', 'total_reports'),
    'pending' => fetch_scalar($conn, "SELECT COUNT(*) AS pending_reports FROM reports WHERE status = 'Pending'", 'pending_reports'),
    'in_progress' => fetch_scalar($conn, "SELECT COUNT(*) AS in_progress_reports FROM reports WHERE status = 'In Progress'", 'in_progress_reports'),
    'completed' => fetch_scalar($conn, "SELECT COUNT(*) AS completed_reports FROM reports WHERE status IN ('Completed','Collected')", 'completed_reports'),
    'reopened' => fetch_scalar($conn, "SELECT COUNT(*) AS reopened_reports FROM reports WHERE status = 'Reopened'", 'reopened_reports'),
    'unassigned' => fetch_scalar($conn, 'SELECT COUNT(*) AS unassigned_reports FROM reports WHERE assigned_officer_id IS NULL', 'unassigned_reports'),
];

// Apply filters
$statusFilter = $_GET['status'] ?? '';
$reports = [];
$reportsSql = "SELECT r.report_id, r.description, r.status, r.created_on, r.updated_on, r.assigned_officer_id,
                       resident.name AS resident_name, resident.email AS resident_email, resident.phone AS resident_phone,
                       officer.name AS officer_name, officer.user_id AS officer_id,
                       area.name AS area_name
                FROM reports r
                JOIN users resident ON r.user_id = resident.user_id
                LEFT JOIN users officer ON r.assigned_officer_id = officer.user_id
                LEFT JOIN areas area ON resident.area_id = area.area_id";
if ($statusFilter && in_array($statusFilter, ['Pending', 'In Progress', 'Completed', 'Collected', 'Reopened'])) {
    $reportsSql .= " WHERE r.status = '" . $conn->real_escape_string($statusFilter) . "'";
}
$reportsSql .= " ORDER BY r.created_on DESC LIMIT 50";
$reportResult = $conn->query($reportsSql);
if ($reportResult && $reportResult->num_rows > 0) {
    while ($row = $reportResult->fetch_assoc()) {
        $reports[] = $row;
    }
}

// Load officers for assignment dropdown
$officers = [];
$officersRes = $conn->query("SELECT user_id, name FROM users WHERE role = 'officer' ORDER BY name");
if ($officersRes && $officersRes->num_rows > 0) {
    while ($row = $officersRes->fetch_assoc()) {
        $officers[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Manage Reports</title>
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
            <h3 class="fw-semibold mb-1">Manage Resident Reports</h3>
            <p class="text-muted mb-0">Assign officers, track statuses, and ensure waste collection closes on time.</p>
          </div>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="mb-3">
          <form method="get" class="d-flex gap-2">
            <select name="status" class="form-select" style="max-width: 200px;">
              <option value="">All Statuses</option>
              <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
              <option value="In Progress" <?php echo $statusFilter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
              <option value="Completed" <?php echo $statusFilter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
              <option value="Collected" <?php echo $statusFilter === 'Collected' ? 'selected' : ''; ?>>Collected</option>
              <option value="Reopened" <?php echo $statusFilter === 'Reopened' ? 'selected' : ''; ?>>Reopened</option>
            </select>
            <button type="submit" class="btn btn-outline-primary">Filter</button>
            <?php if ($statusFilter): ?>
              <a href="AdminReports.php" class="btn btn-outline-secondary">Clear</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">Total Reports</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($statusCounts['total']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">Pending</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($statusCounts['pending']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">In Progress</span>
                <h4 class="fw-bold mt-2 mb-0 text-info"><?php echo number_format($statusCounts['in_progress']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">Completed/Collected</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($statusCounts['completed']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">Reopened</span>
                <h4 class="fw-bold mt-2 mb-0 text-danger"><?php echo number_format($statusCounts['reopened']); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase text-muted small fw-semibold">Unassigned</span>
                <h4 class="fw-bold mt-2 mb-0 text-primary"><?php echo number_format($statusCounts['unassigned']); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
              <div class="d-flex flex-column flex-lg-row gap-3 align-items-start align-items-lg-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Reports</h5>
                <p class="text-muted mb-0">Last 50 reports across all areas.</p>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Report</th>
                    <th scope="col">Resident</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Area</th>
                    <th scope="col">Assigned Officer</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($reports)): ?>
                    <tr>
                      <td colspan="7" class="text-center text-muted py-5">No reports found.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($reports as $report): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold">#<?php echo htmlspecialchars($report['report_id']); ?></span>
                          <p class="text-muted small mb-0"><?php echo htmlspecialchars($report['description'] ?? 'No description provided'); ?></p>
                        </td>
                        <td><?php echo htmlspecialchars($report['resident_name']); ?></td>
                        <td>
                          <div class="small">📧 <?php echo htmlspecialchars($report['resident_email']); ?></div>
                          <?php if (!empty($report['resident_phone'])): ?>
                            <div class="small">📞 <?php echo htmlspecialchars($report['resident_phone']); ?></div>
                          <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($report['area_name'] ?? 'Unassigned'); ?></td>
                        <td><?php echo htmlspecialchars($report['officer_name'] ?? 'Not assigned'); ?></td>
                        <td><?php echo format_status_badge($report['status']); ?></td>
                        <td><?php echo format_datetime($report['created_on']); ?></td>
                        <td>
                          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editReportModal<?php echo $report['report_id']; ?>">Edit/Assign</button>
                        </td>
                      </tr>

                      <!-- Edit/Assign Report Modal -->
                      <div class="modal fade" id="editReportModal<?php echo $report['report_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h5 class="modal-title">Manage Report #<?php echo htmlspecialchars($report['report_id']); ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                              <div class="modal-body">
                                <input type="hidden" name="action" value="update_report">
                                <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                <div class="mb-3">
                                  <label class="form-label">Description</label>
                                  <textarea name="description" rows="3" class="form-control" required><?php echo htmlspecialchars($report['description'] ?? ''); ?></textarea>
                                </div>
                                <div class="row">
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select" required>
                                      <option value="Pending" <?php echo $report['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                      <option value="In Progress" <?php echo $report['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                      <option value="Completed" <?php echo $report['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                      <option value="Collected" <?php echo $report['status'] === 'Collected' ? 'selected' : ''; ?>>Collected</option>
                                      <option value="Reopened" <?php echo $report['status'] === 'Reopened' ? 'selected' : ''; ?>>Reopened</option>
                                    </select>
                                  </div>
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Assign Officer</label>
                                    <select name="assigned_officer_id" class="form-select">
                                      <option value="">Unassign</option>
                                      <?php foreach ($officers as $officer): ?>
                                        <option value="<?php echo $officer['user_id']; ?>" <?php echo $report['officer_id'] == $officer['user_id'] ? 'selected' : ''; ?>>
                                          <?php echo htmlspecialchars($officer['name']); ?>
                                        </option>
                                      <?php endforeach; ?>
                                    </select>
                                  </div>
                                </div>
                                <div class="alert alert-info mb-0">
                                  <small>Assigning an officer will create a task and send a notification to the officer.</small>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Update Report</button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>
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

