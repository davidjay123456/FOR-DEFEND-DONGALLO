<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Approve or reject inquiry
if (isset($_GET['approve'])) {
    $id = $_GET['approve'];

    // Fetch details to create contract
    $inq = $conn->query("SELECT * FROM inquiries WHERE inquiry_id = $id")->fetch_assoc();
    $tenant_id = $inq['tenant_id'];
    $room_id = $inq['room_id'];

    // Create new contract automatically (1-year contract)
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime('+1 year'));

    $room = $conn->query("SELECT room_rate FROM room WHERE room_id = $room_id")->fetch_assoc();
    $monthly_rent = $room['room_rate'];

    $stmt = $conn->prepare("INSERT INTO contract (tenant_id, room_id, start_date, end_date, monthly_rent, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("iissd", $tenant_id, $room_id, $start_date, $end_date, $monthly_rent);
    $stmt->execute();

    // Mark room as occupied
    $conn->query("UPDATE room SET status='occupied' WHERE room_id = $room_id");
    // Update inquiry status
    $conn->query("UPDATE inquiries SET status='approved' WHERE inquiry_id=$id");

    header("Location: admin_inquiries.php");
    exit();
}

if (isset($_GET['reject'])) {
    $id = $_GET['reject'];
    $conn->query("UPDATE inquiries SET status='rejected' WHERE inquiry_id=$id");
    header("Location: admin_inquiries.php");
    exit();
}

// Fetch all inquiries
$inquiries = $conn->query("
    SELECT i.*, t.full_name, r.room_number 
    FROM inquiries i 
    JOIN tenant t ON i.tenant_id = t.tenant_id 
    JOIN room r ON i.room_id = r.room_id
    ORDER BY i.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tenant Inquiries</title>
  <link rel="stylesheet" href="admin_inquiries.css">
</head>
<body>
<header>
  <h2>Tenant Room Inquiries</h2>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_inquiries.php" class="active">Inquiries</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main>
  <?php if ($inquiries->num_rows > 0): ?>
    <table>
      <tr>
        <th>Tenant</th>
        <th>Room</th>
        <th>Message</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
      <?php while ($inq = $inquiries->fetch_assoc()): ?>
      <tr>
        <td><?php echo htmlspecialchars($inq['full_name']); ?></td>
        <td>Room <?php echo htmlspecialchars($inq['room_number']); ?></td>
        <td><?php echo htmlspecialchars($inq['message']); ?></td>
        <td><?php echo ucfirst($inq['status']); ?></td>
        <td>
          <?php if ($inq['status'] === 'pending'): ?>
            <a href="?approve=<?php echo $inq['inquiry_id']; ?>" class="approve-btn">Approve</a>
            <a href="?reject=<?php echo $inq['inquiry_id']; ?>" class="reject-btn">Reject</a>
          <?php else: ?>
            <span>-</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p>No inquiries yet.</p>
  <?php endif; ?>
</main>
</body>
</html>