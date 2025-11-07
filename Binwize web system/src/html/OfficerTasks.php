<?php
require __DIR__ . '/includes/auth.php';
require_officer_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'tasks';
$officer = current_officer();
$officerId = (int)$officer['user_id'];

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        $photoAfter = trim($_POST['photo_after'] ?? '');
        
        if ($taskId > 0 && in_array($newStatus, ['Pending', 'In Progress', 'Completed', 'Collected'])) {
            $stmt = $conn->prepare('UPDATE officer_tasks SET status = ?, photo_after = ?, updated_on = NOW(), updated_by = ? WHERE task_id = ? AND officer_id = ?');
            if ($stmt) {
                $stmt->bind_param('ssiii', $newStatus, $photoAfter, $officerId, $taskId, $officerId);
                if ($stmt->execute()) {
                    $conn->query("UPDATE reports SET status = '$newStatus', updated_on = NOW() WHERE report_id = (SELECT report_id FROM officer_tasks WHERE task_id = $taskId)");
                    $message = 'Task status updated successfully.';
                } else {
                    $error = 'Failed to update task.';
                }
                $stmt->close();
            }
        } else {
            $error = 'Invalid task or status.';
        }
    }
}

$tasks = [];
$tasksSql = "SELECT ot.task_id, ot.report_id, ot.status, ot.created_on, ot.updated_on,
                    r.description, r.created_on AS report_created,
                    resident.name AS resident_name, resident.phone AS resident_phone,
                    a.name AS area_name
             FROM officer_tasks ot
             JOIN reports r ON ot.report_id = r.report_id
             JOIN users resident ON r.user_id = resident.user_id
             LEFT JOIN areas a ON resident.area_id = a.area_id
             WHERE ot.officer_id = $officerId
             ORDER BY ot.created_on DESC
             LIMIT 50";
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
  <title>BinWize • My Tasks</title>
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
            <h3 class="fw-semibold mb-1">My Tasks</h3>
            <p class="text-muted mb-0">Review and update your assigned collection tasks.</p>
          </div>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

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
                    <th scope="col">Assigned</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No tasks assigned.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold">Task #<?php echo htmlspecialchars($task['task_id']); ?></span>
                          <div class="text-muted small">Report #<?php echo htmlspecialchars($task['report_id']); ?></div>
                          <div class="text-muted small mt-1"><?php echo htmlspecialchars($task['description'] ?? ''); ?></div>
                        </td>
                        <td>
                          <div><?php echo htmlspecialchars($task['resident_name'] ?? ''); ?></div>
                          <?php if (!empty($task['resident_phone'])): ?>
                            <div class="text-muted small">📞 <?php echo htmlspecialchars($task['resident_phone']); ?></div>
                          <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($task['area_name'] ?? ''); ?></td>
                        <td><?php echo format_status_badge($task['status']); ?></td>
                        <td><?php echo format_datetime($task['created_on']); ?></td>
                        <td>
                          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal<?php echo $task['task_id']; ?>">Update</button>
                        </td>
                      </tr>

                      <!-- Update Task Modal -->
                      <div class="modal fade" id="taskModal<?php echo $task['task_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h5 class="modal-title">Update Task #<?php echo htmlspecialchars($task['task_id']); ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                              <div class="modal-body">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="task_id" value="<?php echo $task['task_id']; ?>">
                                <div class="mb-3">
                                  <label class="form-label">Status</label>
                                  <select name="status" class="form-select" required>
                                    <option value="Pending" <?php echo $task['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $task['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Completed" <?php echo $task['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Collected" <?php echo $task['status'] === 'Collected' ? 'selected' : ''; ?>>Collected</option>
                                  </select>
                                </div>
                                <div class="mb-3">
                                  <label class="form-label">Proof Photo (Base64)</label>
                                  <textarea name="photo_after" rows="3" class="form-control" placeholder="Optional: paste base64 proof photo"></textarea>
                                  <div class="form-text">File upload will be added in a later step.</div>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Update Task</button>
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

