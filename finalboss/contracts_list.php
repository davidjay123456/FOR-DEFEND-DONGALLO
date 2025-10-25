<<?php
session_start();
include 'db_connect.php';

// ✅ Restrict to admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ ADD or UPDATE Contract
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tenant_id = $_POST['tenant_id'];
    $room_id = $_POST['room_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $monthly_rent = $_POST['monthly_rent'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO contract (tenant_id, room_id, start_date, end_date, monthly_rent, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissds", $tenant_id, $room_id, $start_date, $end_date, $monthly_rent, $status);
    $stmt->execute();

    // Mark the room as occupied
    if ($status === 'active') {
        $conn->query("UPDATE room SET status='occupied' WHERE room_id=$room_id");
    }

    header("Location: contracts_list.php");
    exit();
}

// ✅ DELETE Contract
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $roomInfo = $conn->query("SELECT room_id FROM contract WHERE contract_id=$id")->fetch_assoc();
    $conn->query("DELETE FROM contract WHERE contract_id=$id");

    // Mark room available again
    if ($roomInfo) {
        $conn->query("UPDATE room SET status='available' WHERE room_id={$roomInfo['room_id']}");
    }

    header("Location: contracts_list.php");
    exit();
}

// ✅ FETCH contracts
$contracts = $conn->query("
    SELECT c.contract_id, t.full_name, r.room_number, c.start_date, c.end_date, c.monthly_rent, c.status
    FROM contract c
    JOIN tenant t ON c.tenant_id = t.tenant_id
    JOIN room r ON c.room_id = r.room_id
    ORDER BY c.contract_id DESC
");

// Dropdown data
$tenants = $conn->query("SELECT tenant_id, full_name FROM tenant ORDER BY full_name ASC");
$rooms = $conn->query("SELECT room_id, room_number, status FROM room WHERE status='available' ORDER BY room_number ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contracts Management</title>
<link rel="stylesheet" href="contracts_list.css">
</head>
<body>
<header>
  <h2>Contracts Management</h2>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="contracts_list.php" class="active">Contracts</a>
    <a href="logout.php" class="logout">Logout</a>
  </nav>
</header>

<main>
  <section class="add-form">
    <h4>Create New Contract</h4>
    <form method="POST">
      <label>Tenant:</label>
      <select name="tenant_id" required>
        <option value="">Select Tenant</option>
        <?php while ($t = $tenants->fetch_assoc()): ?>
          <option value="<?php echo $t['tenant_id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
        <?php endwhile; ?>
      </select>

      <label>Room:</label>
      <select name="room_id" required>
        <option value="">Select Room</option>
        <?php while ($r = $rooms->fetch_assoc()): ?>
          <option value="<?php echo $r['room_id']; ?>">Room <?php echo htmlspecialchars($r['room_number']); ?></option>
        <?php endwhile; ?>
      </select>

      <label>Start Date:</label>
      <input type="date" name="start_date" required>

      <label>End Date:</label>
      <input type="date" name="end_date" required>

      <label>Monthly Rent (₱):</label>
      <input type="number" step="0.01" name="monthly_rent" required>

      <label>Status:</label>
      <select name="status" required>
        <option value="active">Active</option>
        <option value="ended">Ended</option>
      </select>

      <button type="submit">Add Contract</button>
    </form>
  </section>

  <section class="contracts-table">
    <h4>Existing Contracts</h4>
    <?php if ($contracts->num_rows > 0): ?>
      <table>
        <tr>
          <th>ID</th>
          <th>Tenant</th>
          <th>Room</th>
          <th>Start</th>
          <th>End</th>
          <th>Rent</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
        <?php while ($c = $contracts->fetch_assoc()): ?>
        <tr>
          <td><?php echo $c['contract_id']; ?></td>
          <td><?php echo htmlspecialchars($c['full_name']); ?></td>
          <td><?php echo htmlspecialchars($c['room_number']); ?></td>
          <td><?php echo $c['start_date']; ?></td>
          <td><?php echo $c['end_date']; ?></td>
          <td>₱<?php echo number_format($c['monthly_rent'], 2); ?></td>
          <td><?php echo ucfirst($c['status']); ?></td>
          <td>
            <a href="?delete=<?php echo $c['contract_id']; ?>" class="delete-btn" onclick="return confirm('Delete this contract?');">Delete</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </table>
    <?php else: ?>
      <p>No contracts found.</p>
    <?php endif; ?>
  </section>
</main>
</body>
</html>