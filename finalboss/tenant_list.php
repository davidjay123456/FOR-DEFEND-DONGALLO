<?php
session_start();
include 'db_connect.php';

// ✅ Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle add/update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tenant_id = $_POST['tenant_id'] ?? null;
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    if ($tenant_id) {
        $stmt = $conn->prepare("UPDATE tenant SET full_name=?, email=?, phone=? WHERE tenant_id=?");
        $stmt->bind_param("sssi", $full_name, $email, $phone, $tenant_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO tenant (full_name, email, phone) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $full_name, $email, $phone);
    }
    $stmt->execute();
    header("Location: tenant_list.php");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM tenant WHERE tenant_id=$id");
    header("Location: tenant_list.php");
    exit();
}

// Fetch tenants
$tenants = $conn->query("SELECT * FROM tenant ORDER BY tenant_id DESC");
$edit_tenant = null;

// If editing, fetch tenant data
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $edit_tenant = $conn->query("SELECT * FROM tenant WHERE tenant_id=$id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tenant Management</title>
<link rel="stylesheet" href="tenant_list.css">
</head>
<body>
<header>
  <h2>Tenant Management</h2>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="tenant_list.php" class="active">Tenants</a>
    <a href="logout.php" class="logout">Logout</a>
  </nav>
</header>

<main>
  <div class="top-actions">
    <h3>All Tenants</h3>
  </div>

  <!-- Form for Add / Edit -->
  <section class="edit-form">
    <h4><?php echo $edit_tenant ? "Edit Tenant" : "Add New Tenant"; ?></h4>
    <form method="POST">
      <input type="hidden" name="tenant_id" value="<?php echo $edit_tenant['tenant_id'] ?? ''; ?>">
      <label>Full Name:</label>
      <input type="text" name="full_name" value="<?php echo $edit_tenant['full_name'] ?? ''; ?>" required>

      <label>Email:</label>
      <input type="email" name="email" value="<?php echo $edit_tenant['email'] ?? ''; ?>" required>

      <label>Phone:</label>
      <input type="text" name="phone" value="<?php echo $edit_tenant['phone'] ?? ''; ?>" required>

      <button type="submit"><?php echo $edit_tenant ? "Update" : "Add Tenant"; ?></button>
      <?php if ($edit_tenant): ?>
        <a href="tenant_list.php" class="cancel-btn">Cancel</a>
      <?php endif; ?>
    </form>
  </section>

  <!-- Table -->
  <?php if ($tenants->num_rows > 0): ?>
    <table>
      <tr>
        <th>ID</th>
        <th>Full Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Actions</th>
      </tr>
      <?php while ($t = $tenants->fetch_assoc()): ?>
      <tr>
        <td><?php echo $t['tenant_id']; ?></td>
        <td><?php echo htmlspecialchars($t['full_name']); ?></td>
        <td><?php echo htmlspecialchars($t['email']); ?></td>
        <td><?php echo htmlspecialchars($t['phone']); ?></td>
        <td>
          <a href="?edit=<?php echo $t['tenant_id']; ?>" class="edit-btn">Edit</a>
          <a href="?delete=<?php echo $t['tenant_id']; ?>" class="delete-btn" onclick="return confirm('Delete this tenant?');">Delete</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p class="no-data">No tenants found.</p>
  <?php endif; ?>
</main>
</body>
</html>