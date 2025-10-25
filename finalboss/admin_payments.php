<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$payments = $conn->query("
    SELECT p.*, t.full_name, r.room_number
    FROM payment p
    JOIN tenant t ON p.tenant_id = t.tenant_id
    JOIN contract c ON p.contract_id = c.contract_id
    JOIN room r ON c.room_id = r.room_id
    ORDER BY p.payment_date DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payment Records</title>
    <link rel="stylesheet" href="admin_dashboard.css">
</head>
<body>
<h2>Tenant Payments</h2>
<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>Tenant</th>
    <th>Room</th>
    <th>Amount</th>
    <th>Method</th>
    <th>Reference</th>
    <th>Status</th>
    <th>Date</th>
</tr>
<?php while ($p = $payments->fetch_assoc()): ?>
<tr>
    <td><?php echo htmlspecialchars($p['full_name']); ?></td>
    <td><?php echo htmlspecialchars($p['room_number']); ?></td>
    <td>₱<?php echo number_format($p['amount'], 2); ?></td>
    <td><?php echo htmlspecialchars($p['payment_method']); ?></td>
    <td><?php echo htmlspecialchars($p['reference_no']); ?></td>
    <td><?php echo ucfirst($p['status']); ?></td>
    <td><?php echo $p['payment_date']; ?></td>
</tr>
<?php endwhile; ?>
</table>
</body>
</html>