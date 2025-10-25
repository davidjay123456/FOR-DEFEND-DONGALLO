<?php
session_start();
include 'db_connect.php';

// ✅ Restrict access to logged-in tenants only
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Find tenant’s contract (so we can link the maintenance request)
$query = "SELECT c.contract_id, c.room_id
          FROM contract c
          JOIN tenant t ON c.tenant_id = t.tenant_id
          WHERE t.user_id = ? AND c.status = 'active'
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$contract = $result->fetch_assoc();

$message = "";

// ✅ Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $request_type = $_POST['request_type'];
    $description = $_POST['description'];

    if ($contract) {
        $room_id = $contract['room_id'];
        $contract_id = $contract['contract_id'];

        $insert = $conn->prepare("INSERT INTO maintenance (room_id, contract_id, request_type, description) VALUES (?, ?, ?, ?)");
        $insert->bind_param("iiss", $room_id, $contract_id, $request_type, $description);

        if ($insert->execute()) {
            $message = "<p class='success'>Maintenance request submitted successfully!</p>";
        } else {
            $message = "<p class='error'>Error submitting request. Please try again.</p>";
        }
    } else {
        $message = "<p class='error'>You don’t have an active contract to request maintenance.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Maintenance Request</title>
  <link rel="stylesheet" href="maintenance_request.css">
</head>
<body>
  <header>
    <h2>Maintenance Request</h2>
    <nav>
      <a href="tenant_dashboard.php">Dashboard</a>
      <a href="logout.php" class="logout">Logout</a>
    </nav>
  </header>

  <main>
    <div class="form-container">
      <h3>Submit a Maintenance Request</h3>
      <?php echo $message; ?>
      <form method="POST">
        <label for="request_type">Request Type:</label>
        <select name="request_type" id="request_type" required>
          <option value="" disabled selected>Select a type</option>
          <option value="Plumbing">Plumbing</option>
          <option value="Electrical">Electrical</option>
          <option value="Cleaning">Cleaning</option>
          <option value="Appliance Repair">Appliance Repair</option>
          <option value="Other">Other</option>
        </select>

        <label for="description">Description:</label>
        <textarea name="description" id="description" rows="5" placeholder="Describe the issue..." required></textarea>

        <button type="submit">Submit Request</button>
      </form>
    </div>
  </main>
</body>
</html>