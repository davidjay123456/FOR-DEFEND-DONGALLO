<?php
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirm']);
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $user_type = "tenant";

    if ($password !== $confirm) {
        $error = "Passwords do not match!";
    } else {
        // Check if username already exists
        $check = $conn->prepare("SELECT * FROM user WHERE username=?");
        $check->bind_param("s", $username);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            // Hash the password
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            // Insert into user table
            $stmt = $conn->prepare("INSERT INTO user (username, password, user_type) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashed, $user_type);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;

                // Insert tenant info
                $tenant = $conn->prepare("INSERT INTO tenant (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)");
                $tenant->bind_param("isss", $user_id, $fullname, $email, $phone);
                $tenant->execute();

                $success = "Registration successful! You can now login.";
            } else {
                $error = "Error during registration: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register</title>
  <link rel="stylesheet" href="register.css">
</head>
<body>
<div class="register-container">
  <h2>Create an Account</h2>
  <?php 
    if (!empty($error)) echo "<p class='error'>$error</p>";
    if (!empty($success)) echo "<p class='success'>$success</p>";
  ?>
  <form method="POST">
    <input type="text" name="fullname" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="phone" placeholder="Phone Number" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="password" name="confirm" placeholder="Confirm Password" required>
    <button type="submit">Register</button>
    <p>Already have an account? <a href="login.php">Login here</a></p>
  </form>
</div>
</body>
</html>