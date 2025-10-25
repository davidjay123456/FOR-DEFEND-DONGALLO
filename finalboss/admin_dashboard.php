<?php
session_start();
include 'db_connect.php';

// ✅ Restrict access to admins only
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch dashboard stats
$total_tenants = $conn->query("SELECT COUNT(*) AS count FROM tenant")->fetch_assoc()['count'];
$total_rooms = $conn->query("SELECT COUNT(*) AS count FROM room")->fetch_assoc()['count'];
$available_rooms = $conn->query("SELECT COUNT(*) AS count FROM room WHERE status='available'")->fetch_assoc()['count'];
$occupied_rooms = $conn->query("SELECT COUNT(*) AS count FROM room WHERE status='occupied'")->fetch_assoc()['count'];
$maintenance_requests = $conn->query("SELECT COUNT(*) AS count FROM maintenance")->fetch_assoc()['count'];
$total_payments = $conn->query("SELECT COUNT(*) AS count FROM payment")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="admin_dashboard.css">
</head>
<body>
  <header>
    <h2>Admin Dashboard</h2>
    <nav>
      <a href="admin_dashboard.php" class="active">Dashboard</a>
      <a href="admin_maintenance.php">Maintenance</a>
      <a href="contracts_list.php" class="btn">Manage Contracts</a>
      <a href="admin_inquiries.php">View Inquiries</a>
      <a href="logout.php" class="logout">Logout</a>
    </nav>
  </header>

  <main>
    <section class="cards">
      <div class="card">
        <h3>👤 Total Tenants</h3>
        <p><?php echo $total_tenants; ?></p>
      </div>

      <div class="card">
        <h3>📦 Total Rooms</h3>
        <p><?php echo $total_rooms; ?></p>
      </div>

      <div class="card">
        <h3> 🏠 Available Rooms</h3>
        <p><?php echo $available_rooms; ?></p>
      </div>

      <div class="card">
        <h3>🚪 Occupied Rooms</h3>
        <p><?php echo $occupied_rooms; ?></p>
      </div>

      <div class="card">
        <h3>🧰 Maintenance Requests</h3>
        <p><?php echo $maintenance_requests; ?></p>
      </div>

      <div class="card">
        <h3>💰 Total Payments</h3>
        <p><?php echo $total_payments; ?></p>
      </div>
    </section>

    <section class="actions">
      <h3>Quick Actions</h3>
      <div class="buttons">
        <a href="admin_maintenance.php" class="btn">View Maintenance</a>
        <a href="tenant_list.php" class="btn">View Tenants</a>
        <a href="rooms_list.php" class="btn">Manage Rooms</a>
        <a href="payments_list.php" class="btn">View Payments</a>
      </div>
    </section>
  </main>
</body>
</html>