<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// Add or edit
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $id = $_POST['room_id'] ?? null;
  $number = $_POST['room_number'];
  $rate = $_POST['room_rate'];
  $status = $_POST['status'];

  if ($id) {
    $stmt = $conn->prepare("UPDATE room SET room_number=?, room_rate=?, status=? WHERE room_id=?");
    $stmt->bind_param("sdsi", $number, $rate, $status, $id);
  } else {
    $stmt = $conn->prepare("INSERT INTO room (room_number, room_rate, status) VALUES (?, ?, ?)");
    $stmt->bind_param("sds", $number, $rate, $status);
  }
  $stmt->execute();
  header("Location: rooms_list.php");
  exit();
}

// Delete
if (isset($_GET['delete'])) {
  $id = $_GET['delete'];
  $conn->query("DELETE FROM room WHERE room_id=$id");
  header("Location: rooms_list.php");
  exit();
}

$rooms = $conn->query("SELECT * FROM room ORDER BY room_id ASC");
$edit_room = null;
if (isset($_GET['edit'])) {
  $id = $_GET['edit'];
  $edit_room = $conn->query("SELECT * FROM room WHERE room_id=$id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Room Management</title>
<link rel="stylesheet" href="rooms_list.css">
</head>
<body>
<header>
  <h2>Room Management</h2>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="rooms_list.php" class="active">Rooms</a>
    <a href="logout.php" class="logout">Logout</a>
  </nav>
</header>

<main>
  <section class="edit-form">
    <h4><?php echo $edit_room ? "Edit Room" : "Add New Room"; ?></h4>
    <form method="POST">
      <input type="hidden" name="room_id" value="<?php echo $edit_room['room_id'] ?? ''; ?>">
      <label>Room Number:</label>
      <input type="text" name="room_number" value="<?php echo $edit_room['room_number'] ?? ''; ?>" required>

      <label>Room Rate (₱):</label>
      <input type="number" step="0.01" name="room_rate" value="<?php echo $edit_room['room_rate'] ?? ''; ?>" required>

      <label>Status:</label>
      <select name="status" required>
        <option value="available" <?php if(($edit_room['status'] ?? '')=='available') echo 'selected'; ?>>Available</option>
        <option value="occupied" <?php if(($edit_room['status'] ?? '')=='occupied') echo 'selected'; ?>>Occupied</option>
      </select>

      <button type="submit"><?php echo $edit_room ? "Update" : "Add Room"; ?></button>
      <?php if ($edit_room): ?><a href="rooms_list.php" class="cancel-btn">Cancel</a><?php endif; ?>
    </form>
  </section>

  <?php if ($rooms->num_rows > 0): ?>
    <table>
      <tr>
        <th>ID</th>
        <th>Room Number</th>
        <th>Rate (₱)</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
      <?php while ($r = $rooms->fetch_assoc()): ?>
      <tr>
        <td><?php echo $r['room_id']; ?></td>
        <td><?php echo htmlspecialchars($r['room_number']); ?></td>
        <td><?php echo number_format($r['room_rate'], 2); ?></td>
        <td class="<?php echo strtolower($r['status']); ?>"><?php echo ucfirst($r['status']); ?></td>
        <td>
          <a href="?edit=<?php echo $r['room_id']; ?>" class="edit-btn">Edit</a>
          <a href="?delete=<?php echo $r['room_id']; ?>" class="delete-btn" onclick="return confirm('Delete this room?');">Delete</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p class="no-data">No rooms found.</p>
  <?php endif; ?>
</main>
</body>
</html>