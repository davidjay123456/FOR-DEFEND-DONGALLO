<?php
session_start();
include 'db_connect.php';

// ✅ Restrict access to admins only
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ---------- CSRF token ----------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ---------- Handle status updates ----------
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    // Basic validation
    $allowed = ['Pending', 'In Progress', 'Completed', 'Cancelled'];
    $status  = $_POST['status'] ?? '';
    $id      = $_POST['maintenance_id'] ?? '';
    $token   = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flash = 'Security check failed. Please try again.';
    } elseif (!ctype_digit($id)) {
        $flash = 'Invalid maintenance ID.';
    } elseif (!in_array($status, $allowed, true)) {
        $flash = 'Invalid status value.';
    } else {
        $stmt = $conn->prepare("UPDATE maintenance SET status = ? WHERE maintenance_id = ?");
        $stmt->bind_param('si', $status, $id);
        if ($stmt->execute()) {
            $flash = "Updated request #{$id} to “{$status}”.";
        } else {
            $flash = 'Database error updating status.';
        }
        $stmt->close();
    }
}

// ✅ Fetch all maintenance requests with tenant & room info (include status)
$query = "
    SELECT m.maintenance_id, m.request_type, m.description, m.status,
           r.room_number, t.full_name, c.contract_id
    FROM maintenance m
    LEFT JOIN contract c ON m.contract_id = c.contract_id
    LEFT JOIN tenant t ON c.tenant_id = t.tenant_id
    LEFT JOIN room r ON m.room_id = r.room_id
    ORDER BY m.maintenance_id DESC
";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Maintenance Requests</title>
  <link rel="stylesheet" href="admin_maintenance.css">
  <style>
    /* Optional light styles to make the controls neat */
    .flash { margin: 12px 0; padding: 10px 12px; background:#e8f5e9; color:#256029; border:1px solid #c8e6c9; border-radius:6px;}
    table select { padding:6px; }
    table button { padding:6px 10px; border:none; background:#0d6efd; color:#fff; border-radius:6px; cursor:pointer;}
    table button:hover { opacity:.9; }
    .status-badge { padding:4px 8px; border-radius:999px; font-size:12px; }
    .status-Pending { background:#fff3cd; color:#856404; }
    .status-In\ Progress { background:#cce5ff; color:#004085; }
    .status-Completed { background:#d4edda; color:#155724; }
    .status-Cancelled { background:#f8d7da; color:#721c24; }
  </style>
</head>
<body>
  <header>
    <h2>Maintenance Requests</h2>
    <nav>
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_maintenance.php" class="active">Maintenance</a>
      <a href="logout.php" class="logout">Logout</a>
    </nav>
  </header>

  <main>
    <section class="table-section">
      <h3>All Tenant Maintenance Requests</h3>

      <?php if ($flash): ?>
        <div class="flash"><?php echo htmlspecialchars($flash); ?></div>
      <?php endif; ?>

      <?php if ($result && $result->num_rows > 0): ?>
        <table>
          <tr>
            <th>ID</th>
            <th>Tenant Name</th>
            <th>Room</th>
            <th>Request Type</th>
            <th>Description</th>
            <th>Current Status</th>
            <th>Update</th>
          </tr>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?php echo $row['maintenance_id']; ?></td>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td><?php echo htmlspecialchars($row['room_number']); ?></td>
            <td><?php echo htmlspecialchars($row['request_type']); ?></td>
            <td><?php echo htmlspecialchars($row['description']); ?></td>
            <td>
              <span class="status-badge status-<?php echo str_replace(' ', '\ ', htmlspecialchars($row['status'] ?: 'Pending')); ?>">
                <?php echo htmlspecialchars($row['status'] ?: 'Pending'); ?>
              </span>
            </td>
            <td>
              <form method="post" style="display:flex; gap:8px; align-items:center;">
                <input type="hidden" name="maintenance_id" value="<?php echo $row['maintenance_id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <select name="status" aria-label="Update status">
                  <?php
                    $options = ['Pending','In Progress','Completed','Cancelled'];
                    $current = $row['status'] ?: 'Pending';
                    foreach ($options as $opt) {
                        $sel = $opt === $current ? 'selected' : '';
                        echo "<option value=\"{$opt}\" {$sel}>{$opt}</option>";
                    }
                  ?>
                </select>
                <button type="submit" name="update_status" value="1">Save</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      <?php else: ?>
        <p class="no-data">No maintenance requests found.</p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>