<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'users';
$admin = current_admin();
$adminId = (int)$admin['user_id'];
$message = null;
$error = null;

// Check for success message from redirect
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'created') {
        $message = 'User created successfully.';
    } elseif ($_GET['success'] === 'updated') {
        $message = 'User updated successfully.';
    }
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'resident';
        $phone = trim($_POST['phone'] ?? '');
        $areaId = !empty($_POST['area_id']) ? (int)$_POST['area_id'] : null;

        // Validation
        if ($name === '' || $email === '' || $password === '' || !in_array($role, ['admin', 'officer', 'resident'])) {
            $error = 'Name, email, password, and role are required.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } else {
            // Check if email exists
            $checkStmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
            $checkStmt->bind_param('s', $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'Email already exists.';
                $checkStmt->close();
            } else {
                $checkStmt->close();
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Handle nullable area_id
                if ($areaId === null) {
                    $stmt = $conn->prepare('INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES (?, ?, ?, ?, ?, NULL, ?, ?)');
                    $stmt->bind_param('sssssii', $name, $email, $hashedPassword, $role, $phone, $adminId, $adminId);
                } else {
                    $stmt = $conn->prepare('INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssiii', $name, $email, $hashedPassword, $role, $phone, $areaId, $adminId, $adminId);
                }
                
                if ($stmt->execute()) {
                    $message = 'User created successfully.';
                    // Redirect to refresh the page and show the new user
                    header('Location: AdminManageUsers.php?success=created&role=' . urlencode($role));
                    exit();
                } else {
                    $error = 'Failed to create user: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    } elseif ($_POST['action'] === 'update') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'resident';
        $phone = trim($_POST['phone'] ?? '');
        $areaId = !empty($_POST['area_id']) ? (int)$_POST['area_id'] : null;

        // Validation
        if ($userId <= 0 || $name === '' || $email === '' || !in_array($role, ['admin', 'officer', 'resident'])) {
            $error = 'Invalid user data.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            // Check if email is already taken by another user
            $checkStmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
            $checkStmt->bind_param('si', $email, $userId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'Email already exists.';
                $checkStmt->close();
            } else {
                $checkStmt->close();
                
                if ($password !== '') {
                    // Update with password (hash it)
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    if ($areaId === null) {
                        $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, password = ?, role = ?, phone = ?, area_id = NULL, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                        $stmt->bind_param('sssssii', $name, $email, $hashedPassword, $role, $phone, $adminId, $userId);
                    } else {
                        $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, password = ?, role = ?, phone = ?, area_id = ?, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                        $stmt->bind_param('sssssiii', $name, $email, $hashedPassword, $role, $phone, $areaId, $adminId, $userId);
                    }
                } else {
                    // Update without password
                    if ($areaId === null) {
                        $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, role = ?, phone = ?, area_id = NULL, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                        $stmt->bind_param('ssssii', $name, $email, $role, $phone, $adminId, $userId);
                    } else {
                        $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, role = ?, phone = ?, area_id = ?, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                        $stmt->bind_param('ssssiii', $name, $email, $role, $phone, $areaId, $adminId, $userId);
                    }
                }
                
                if ($stmt->execute()) {
                    $message = 'User updated successfully.';
                    // Redirect to refresh the page
                    header('Location: AdminManageUsers.php?success=updated');
                    exit();
                } else {
                    $error = 'Failed to update user: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $userId = (int)($_POST['user_id'] ?? 0);
        
        if ($userId > 0 && $userId !== $adminId) {
            // Check if user has reports or tasks
            $checkStmt = $conn->prepare('SELECT (SELECT COUNT(*) FROM reports WHERE user_id = ?) + (SELECT COUNT(*) FROM officer_tasks WHERE officer_id = ?) AS total');
            $checkStmt->bind_param('ii', $userId, $userId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $row = $result->fetch_assoc();
            $checkStmt->close();
            
            if ($row['total'] > 0) {
                $error = 'Cannot delete user with existing reports or tasks.';
            } else {
                $stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
                $stmt->bind_param('i', $userId);
                if ($stmt->execute()) {
                    $message = 'User deleted successfully.';
                } else {
                    $error = 'Failed to delete user.';
                }
                $stmt->close();
            }
        } else {
            $error = 'Cannot delete yourself or invalid user.';
        }
    }
}

// Load users with area info
$roleFilter = $_GET['role'] ?? '';
$users = [];
$usersSql = "SELECT u.user_id, u.name, u.email, u.role, u.phone, u.created_on, u.updated_on,
                    a.name AS area_name, a.area_id
             FROM users u
             LEFT JOIN areas a ON u.area_id = a.area_id";
if ($roleFilter && in_array($roleFilter, ['admin', 'officer', 'resident'])) {
    $usersSql .= " WHERE u.role = '" . $conn->real_escape_string($roleFilter) . "'";
}
$usersSql .= " ORDER BY u.role, u.name LIMIT 100";
$usersResult = $conn->query($usersSql);
if ($usersResult && $usersResult->num_rows > 0) {
    while ($row = $usersResult->fetch_assoc()) {
        $users[] = $row;
    }
}

// Load areas for dropdown
$areas = [];
$areasRes = $conn->query('SELECT area_id, name FROM areas ORDER BY name');
if ($areasRes && $areasRes->num_rows > 0) {
    while ($row = $areasRes->fetch_assoc()) {
        $areas[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Manage Users</title>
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
            <h3 class="fw-semibold mb-1">Manage Users</h3>
            <p class="text-muted mb-0">Create, edit, and manage user accounts</p>
          </div>
          <button class="btn btn-success mt-3 mt-sm-0" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="ti ti-user-plus me-2"></i>Create User
          </button>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="mb-3">
          <form method="get" class="d-flex gap-2">
            <select name="role" class="form-select" style="max-width: 200px;">
              <option value="">All Roles</option>
              <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
              <option value="officer" <?php echo $roleFilter === 'officer' ? 'selected' : ''; ?>>Officer</option>
              <option value="resident" <?php echo $roleFilter === 'resident' ? 'selected' : ''; ?>>Resident</option>
            </select>
            <button type="submit" class="btn btn-outline-primary">Filter</button>
            <?php if ($roleFilter): ?>
              <a href="AdminManageUsers.php" class="btn btn-outline-secondary">Clear</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">User</th>
                    <th scope="col">Email</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Role</th>
                    <th scope="col">Area</th>
                    <th scope="col">Created</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No users found.</td></tr>
                  <?php else: ?>
                    <?php foreach ($users as $user): ?>
                      <tr>
                        <td><span class="fw-semibold"><?php echo htmlspecialchars($user['name']); ?></span></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? '—'); ?></td>
                        <td><span class="badge bg-primary"><?php echo strtoupper(htmlspecialchars($user['role'])); ?></span></td>
                        <td><?php echo htmlspecialchars($user['area_name'] ?? 'Unassigned'); ?></td>
                        <td><?php echo format_datetime($user['created_on']); ?></td>
                        <td>
                          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $user['user_id']; ?>">Edit</button>
                          <?php if ($user['user_id'] !== $adminId): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                              <input type="hidden" name="action" value="delete">
                              <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                          <?php else: ?>
                            <span class="text-muted small">(You)</span>
                          <?php endif; ?>
                        </td>
                      </tr>

                      <!-- Edit User Modal -->
                      <div class="modal fade" id="editUserModal<?php echo $user['user_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit User</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                              <div class="modal-body">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <div class="row">
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                  </div>
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                  </div>
                                </div>
                                <div class="mb-3">
                                  <label class="form-label">Password (leave blank to keep current)</label>
                                  <input type="password" name="password" class="form-control" placeholder="Enter new password" minlength="6">
                                  <small class="form-text text-muted">Minimum 6 characters (leave blank to keep current password)</small>
                                </div>
                                <div class="row">
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-select" required>
                                      <option value="resident" <?php echo $user['role'] === 'resident' ? 'selected' : ''; ?>>Resident</option>
                                      <option value="officer" <?php echo $user['role'] === 'officer' ? 'selected' : ''; ?>>Officer</option>
                                      <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                  </div>
                                  <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                  </div>
                                </div>
                                <div class="mb-3">
                                  <label class="form-label">Area</label>
                                  <select name="area_id" class="form-select">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($areas as $area): ?>
                                      <option value="<?php echo $area['area_id']; ?>" <?php echo $user['area_id'] == $area['area_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($area['name']); ?>
                                      </option>
                                    <?php endforeach; ?>
                                  </select>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Update User</button>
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

  <!-- Create User Modal -->
  <div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Create New User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="post">
          <div class="modal-body">
            <input type="hidden" name="action" value="create">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" minlength="6" required>
              <small class="form-text text-muted">Minimum 6 characters</small>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select" required>
                  <option value="resident">Resident</option>
                  <option value="officer">Officer</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Area</label>
              <select name="area_id" class="form-select">
                <option value="">Unassigned</option>
                <?php foreach ($areas as $area): ?>
                  <option value="<?php echo $area['area_id']; ?>"><?php echo htmlspecialchars($area['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Create User</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Floating Action Button for Adding Users -->
  <button class="btn btn-success btn-lg rounded-circle position-fixed" style="bottom: 20px; right: 20px; z-index: 1050;" data-bs-toggle="modal" data-bs-target="#createUserModal" title="Add New User">
    <i class="ti ti-plus fs-4"></i>
  </button>

  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/sidebarmenu.js"></script>
  <script src="../assets/js/app.min.js"></script>
  <script>
    // Auto-hide success/error messages after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function(alert) {
        setTimeout(function() {
          alert.style.transition = 'opacity 0.5s';
          alert.style.opacity = '0';
          setTimeout(function() {
            alert.remove();
          }, 500);
        }, 5000);
      });
      
      // Clear form on successful modal close
      const createModal = document.getElementById('createUserModal');
      if (createModal) {
        createModal.addEventListener('hidden.bs.modal', function() {
          const form = this.querySelector('form');
          if (form) {
            form.reset();
          }
        });
      }
    });
  </script>
</body>
</html>
