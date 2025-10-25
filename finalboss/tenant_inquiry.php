<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get tenant ID
$tenant = $conn->query("SELECT tenant_id FROM tenant WHERE user_id = $user_id")->fetch_assoc();
$tenant_id = $tenant['tenant_id'];

// Get available rooms
$rooms = $conn->query("SELECT room_id, room_number FROM room WHERE status='available' ORDER BY room_number ASC");

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $room_id = $_POST['room_id'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO inquiries (tenant_id, room_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $tenant_id, $room_id, $message);
    $stmt->execute();

    header("Location: tenant_inquiry.php?success=1");
    exit();
}

// Fetch tenant's previous inquiries
$my_inquiries = $conn->query("
    SELECT i.*, r.room_number 
    FROM inquiries i 
    JOIN room r ON i.room_id = r.room_id 
    WHERE tenant_id = $tenant_id
    ORDER BY i.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Room Inquiry</title>
  <link rel="stylesheet" href="tenant_inquiry.css">
</head>
<body>
<header>
  <h2>Room Inquiry</h2>
  <nav>
    <a href="tenant_dashboard.php">Dashboard</a>
    <a href="tenant_inquiry.php" class="active">Room Inquiry</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main>
  <section class="inquiry-form">
    <h3>Submit Room Inquiry</h3>
    <?php if (isset($_GET['success'])) echo "<p class='success'>Inquiry submitted successfully!</p>"; ?>
    <form method="POST">
      <label>Available Rooms:</label>
      <select name="room_id" required>
        <option value="">Select a Room</option>
        <?php while ($r = $rooms->fetch_assoc()): ?>
          <option value="<?php echo $r['room_id']; ?>">Room <?php echo htmlspecialchars($r['room_number']); ?></option>
        <?php endwhile; ?>
      </select>

      <label>Message (optional):</label>
      <textarea name="message" placeholder="Write a short message to the admin..."></textarea>

      <button type="submit">Submit Inquiry</button>
    </form>
  </section>

  <section class="previous-inquiries">
    <h3>My Inquiries</h3>
    <?php if ($my_inquiries->num_rows > 0): ?>
      <table>
        <tr>
          <th>Room</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
        <?php while ($i = $my_inquiries->fetch_assoc()): ?>
          <tr>
            <td>Room <?php echo htmlspecialchars($i['room_number']); ?></td>
            <td><?php echo ucfirst($i['status']); ?></td>
            <td><?php echo $i['created_at']; ?></td>
          </tr>
        <?php endwhile; ?>
      </table>
    <?php else: ?>
      <p>No inquiries yet.</p>
    <?php endif; ?>
  </section>
</main>
</body>
</html>