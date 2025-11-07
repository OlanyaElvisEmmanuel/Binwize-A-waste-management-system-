<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'areas';
$admin = current_admin();
$adminId = (int)$admin['user_id'];
$message = null;
$error = null;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($name !== '') {
                $stmt = $conn->prepare('INSERT INTO areas (name, description, created_by, updated_by) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssii', $name, $description, $adminId, $adminId);
                if ($stmt->execute()) {
                    $message = 'Area created successfully.';
                } else {
                    $error = 'Failed to create area.';
                }
                $stmt->close();
            } else {
                $error = 'Area name is required.';
            }
        } elseif ($_POST['action'] === 'update') {
            $areaId = (int)($_POST['area_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($areaId > 0 && $name !== '') {
                $stmt = $conn->prepare('UPDATE areas SET name = ?, description = ?, updated_by = ?, updated_on = NOW() WHERE area_id = ?');
                $stmt->bind_param('ssii', $name, $description, $adminId, $areaId);
                if ($stmt->execute()) {
                    $message = 'Area updated successfully.';
                } else {
                    $error = 'Failed to update area.';
                }
                $stmt->close();
            } else {
                $error = 'Invalid area data.';
            }
        } elseif ($_POST['action'] === 'delete') {
            $areaId = (int)($_POST['area_id'] ?? 0);
            if ($areaId > 0) {
                // Check if area is in use
                $checkStmt = $conn->prepare('SELECT COUNT(*) AS count FROM users WHERE area_id = ?');
                $checkStmt->bind_param('i', $areaId);
                $checkStmt->execute();
                $result = $checkStmt->get_result();
                $row = $result->fetch_assoc();
                $checkStmt->close();
                
                if ($row['count'] > 0) {
                    $error = 'Cannot delete area that is assigned to users.';
                } else {
                    $stmt = $conn->prepare('DELETE FROM areas WHERE area_id = ?');
                    $stmt->bind_param('i', $areaId);
                    if ($stmt->execute()) {
                        $message = 'Area deleted successfully.';
                    } else {
                        $error = 'Failed to delete area.';
                    }
                    $stmt->close();
                }
            } else {
                $error = 'Invalid area ID.';
            }
        }
    }
}

$areas = [];
$areasSql = "SELECT a.area_id, a.name, a.description, a.created_on, a.updated_on,
                    (SELECT COUNT(*) FROM users u WHERE u.area_id = a.area_id) AS users_count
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
  <title>BinWize • Manage Areas</title>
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
            <h3 class="fw-semibold mb-1">Manage Service Areas</h3>
            <p class="text-muted mb-0">Create, edit, and manage service areas</p>
          </div>
          <button class="btn btn-success mt-3 mt-sm-0" data-bs-toggle="modal" data-bs-target="#createAreaModal">
            <i class="ti ti-plus me-2"></i>Create Area
          </button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Area Name</th>
                    <th scope="col">Description</th>
                    <th scope="col">Users</th>
                    <th scope="col">Created</th>
                    <th scope="col">Updated</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($areas)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No areas configured.</td></tr>
                  <?php else: ?>
                    <?php foreach ($areas as $area): ?>
                      <tr>
                        <td><span class="fw-semibold"><?php echo htmlspecialchars($area['name']); ?></span></td>
                        <td><?php echo htmlspecialchars($area['description'] ?: '—'); ?></td>
                        <td><?php echo number_format($area['users_count']); ?></td>
                        <td><?php echo format_datetime($area['created_on']); ?></td>
                        <td><?php echo format_datetime($area['updated_on']); ?></td>
                        <td>
                          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editAreaModal<?php echo $area['area_id']; ?>">Edit</button>
                          <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this area?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="area_id" value="<?php echo $area['area_id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                          </form>
                        </td>
                      </tr>

                      <!-- Edit Area Modal -->
                      <div class="modal fade" id="editAreaModal<?php echo $area['area_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Area</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                              <div class="modal-body">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="area_id" value="<?php echo $area['area_id']; ?>">
                                <div class="mb-3">
                                  <label class="form-label">Area Name</label>
                                  <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($area['name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                  <label class="form-label">Description</label>
                                  <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($area['description'] ?? ''); ?></textarea>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Update Area</button>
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

  <!-- Create Area Modal -->
  <div class="modal fade" id="createAreaModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Create New Area</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="post">
          <div class="modal-body">
            <input type="hidden" name="action" value="create">
            <div class="mb-3">
              <label class="form-label">Area Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Description</label>
              <textarea name="description" rows="3" class="form-control"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Create Area</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/sidebarmenu.js"></script>
  <script src="../assets/js/app.min.js"></script>
</body>
</html>

