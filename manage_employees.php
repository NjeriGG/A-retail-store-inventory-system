<?php
// Owner Employee Management Page
session_start();

// Use the shared sidebar from nav.php
$hasSidebar = true;

include 'php/connect.php';
include 'nav.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit();
}

// Fetch all employees
$employees_list = $conn->query("SELECT id, first_name, last_name, username, email FROM users WHERE role='employee' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Manage Employees | Sifa Varieties</title>
<link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
  <div class="dashboard-layout">
    <!-- Main Content -->
    <div class="main-content">
      <div class="header">
        <div class="header-left">
          <div class="search-bar">
            <i class="fas fa-users"></i>
            <input type="text" placeholder="Manage employees" disabled>
          </div>
        </div>
        <div class="header-right">
          <div class="header-item" onclick="window.location.href='help.php'">
            <i class="fas fa-question-circle"></i>
          </div>
        </div>
      </div>

      <div class="dashboard-content">
        <div class="dashboard-grid">
          <div class="widget-section">
            <div class="widget-title">
              <i class="fas fa-user-gear"></i>
              Employee Actions
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:10px;">
              <button onclick="window.location.href='signup.php?role=employee'" style="background:#10b981;color:#fff;border:none;padding:12px 16px;border-radius:8px;cursor:pointer;display:flex;align-items:center;gap:10px;justify-content:center;">
                <i class="fas fa-user-plus"></i>
                Register Employee
              </button>
            </div>
          </div>
        </div>

        

        <div class="dashboard-grid">
          <div class="widget-section">
            <div class="widget-title">
              <i class="fas fa-users"></i>
              Current Employees
            </div>
            <?php if ($employees_list && $employees_list->num_rows > 0): ?>
            <table class="sales-table" style="width:100%;">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php while($emp = $employees_list->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars(trim(($emp['first_name'] ?? '').' '.($emp['last_name'] ?? ''))) ?></td>
                  <td><?= htmlspecialchars($emp['username'] ?? '') ?></td>
                  <td><?= htmlspecialchars($emp['email'] ?? '') ?></td>
                  <td>
                    <form method="POST" action="php/employee_validation.php" onsubmit="return confirm('Remove this employee?');">
                      <input type="hidden" name="user_id" value="<?= intval($emp['id']) ?>">
                      <input type="hidden" name="action" value="remove">
                      <button type="submit" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;cursor:pointer;">
                        <i class="fas fa-trash"></i> Remove
                      </button>
                    </form>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
            <?php else: ?>
              <div style="color:#6b7280;">No employees found.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  
</body>
</html>


