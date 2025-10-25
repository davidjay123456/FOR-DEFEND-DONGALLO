<?php
session_start();
include 'db_connect.php';

// Restrict access to logged-in tenants only
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Get tenant info from the database
$user_id = $_SESSION['user_id'];
$sql = "SELECT t.full_name, t.email, t.phone, r.room_number, r.room_rate, c.start_date, c.status
        FROM tenant t
        LEFT JOIN contract c ON t.tenant_id = c.tenant_id
        LEFT JOIN room r ON c.room_id = r.room_id
        WHERE t.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$tenant = $result->fetch_assoc();

// Fetch payment history
$payment_sql = "SELECT p.payment_method, p.payment_date, p.receipt
                FROM payment p
                JOIN contract c ON p.contract_id = c.contract_id
                JOIN tenant t ON c.tenant_id = t.tenant_id
                WHERE t.user_id = ?
                ORDER BY p.payment_date DESC";
$pstmt = $conn->prepare($payment_sql);
$pstmt->bind_param("i", $user_id);
$pstmt->execute();
$payments = $pstmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tenant Dashboard</title>
  <link rel="stylesheet" href="tenant_dashboard.css">
</head>
<body>
  <header>
    <h2>Welcome, <?php echo htmlspecialchars($tenant['full_name'] ?? 'Tenant'); ?>!</h2>
    <nav>
      <a href="tenant_dashboard.php" class="active">Dashboard</a>
      <a href="maintenance_request.php">Request Maintenance</a>
      <a href="tenant_inquiry.php">Room Inquiry</a>
      <a href="logout.php" class="logout">Logout</a>
    </nav>
  </header>

  <main>
    <section class="profile">
      <h3>Your Profile</h3>
      <p><strong>Full Name:</strong> <?php echo htmlspecialchars($tenant['full_name']); ?></p>
      <p><strong>Email:</strong> <?php echo htmlspecialchars($tenant['email']); ?></p>
      <p><strong>Phone:</strong> <?php echo htmlspecialchars($tenant['phone']); ?></p>
    </section>

    <section class="room-info">
      <h3>Your Room Details</h3>
      <?php if (!empty($tenant['room_number'])): ?>
        <p><strong>Room Number:</strong> <?php echo htmlspecialchars($tenant['room_number']); ?></p>
        <p><strong>Room Rate:</strong> ₱<?php echo number_format($tenant['room_rate'], 2); ?></p>
        <p><strong>Contract Start:</strong> <?php echo htmlspecialchars($tenant['start_date']); ?></p>
        <p><strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($tenant['status'])); ?></p>
      <?php else: ?>
        <p>You currently have no active room contract.</p>
      <?php endif; ?>
    </section>

    <section class="payments">
      <h3>Payment History</h3>
      <?php if ($payments->num_rows > 0): ?>
        <table>
          <tr>
            <th>Payment Method</th>
            <th>Date</th>
            <th>Receipt</th>
          </tr>
          <?php while ($p = $payments->fetch_assoc()): ?>
            <tr>
              <td><?php echo htmlspecialchars(ucfirst($p['payment_method'])); ?></td>
              <td><?php echo htmlspecialchars($p['payment_date']); ?></td>
              <td><?php echo htmlspecialchars($p['receipt']); ?></td>
            </tr>
          <?php endwhile; ?>
        </table>
      <?php else: ?>
        <p>No payment records found.</p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>