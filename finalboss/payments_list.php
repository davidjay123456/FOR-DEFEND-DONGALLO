<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// Fetch contracts for dropdown
$contracts = $conn->query("SELECT c.contract_id, t.full_name, r.room_number FROM contract c JOIN tenant t ON c.tenant_id=t.tenant_id JOIN room r ON c.room_id=r.room_id");

// Add
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $contract_id = $_POST['contract_id'];
  $method = $_POST['payment_method'];
  $date = $_POST['payment_date'];
  $receipt = $_POST['receipt'];

  $stmt = $conn->prepare("INSERT INTO payment (contract_id, payment_method, payment_date, receipt) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("isss", $contract_id, $method, $date, $receipt);
  $stmt->execute();

  header("Location: payments_list.php");
  exit();
}

// Delete
if (isset($_GET['delete'])) {
  $id = $_GET['delete'];
  $conn->query("DELETE FROM payment WHERE payment_id=$id");
  header("Location: payments_list.php");
  exit();
}

$payments = $conn->query("
  SELECT p.payment_id, t.full_name, r.room_number, p.payment_method, p.payment_date, p.receipt
  FROM payment p
  JOIN contract c ON p.contract_id = c.contract_id
  JOIN tenant t ON c.tenant_id = t.tenant_id
  JOIN room r ON c.room_id = r.room_id
  ORDER BY p.payment_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment Management</title>
<link rel="stylesheet" href="payments_list.css">
</head>
<body>
<header>
  <h2>Payment Management</h2>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="payments_list.php" class="active">Payments</a>
    <a href="logout.php" class="logout">Logout</a>
  </nav>
</header>

<main>
  <section class="edit-form">
    <h4>Add New Payment</h4>
    <form method="POST">
      <label>Tenant & Room:</label>
      <select name="contract_id" required>
        <option value="" disabled selected>Select tenant</option>
        <?php while($c = $contracts->fetch_assoc()): ?>
          <option value="<?php echo $c['contract_id']; ?>"><?php echo $c['full_name'].' - Room '.$c['room_number']; ?></option>
        <?php endwhile; ?>
      </select>

      <label>Payment Method:</label>
      <select name="payment_method" required>
        <option value="Cash">Cash</option>
        <option value="Gcash">Gcash</option>
        <option value="Bank">Bank Transfer</option>
      </select>

      <label>Date:</label>
      <input type="date" name="payment_date" required>

      <label>Receipt (Ref No):</label>
      <input type="text" name="receipt" required>

      <button type="submit">Add Payment</button>
    </form>
  </section>

  <?php if ($payments->num_rows > 0): ?>
    <table>
      <tr>
        <th>ID</th>
        <th>Tenant</th>
        <th>Room</th>
        <th>Method</th>
        <th>Date</th>
        <th>Receipt</th>
        <th>Actions</th>
      </tr>
      <?php while ($p = $payments->fetch_assoc()): ?>
      <tr>
        <td><?php echo $p['payment_id']; ?></td>
        <td><?php echo htmlspecialchars($p['full_name']); ?></td>
        <td><?php echo htmlspecialchars($p['room_number']); ?></td>
        <td><?php echo htmlspecialchars($p['payment_method']); ?></td>
        <td><?php echo htmlspecialchars($p['payment_date']); ?></td>
        <td><?php echo htmlspecialchars($p['receipt']); ?></td>
        <td><a href="?delete=<?php echo $p['payment_id']; ?>" class="delete-btn" onclick="return confirm('Delete this payment?');">Delete</a></td>
      </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p class="no-data">No payments found.</p>
  <?php endif; ?>
</main>
</body>
</html>