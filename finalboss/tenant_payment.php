<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$tenant = $conn->query("SELECT tenant_id FROM tenant WHERE user_id = $user_id")->fetch_assoc();
$tenant_id = $tenant['tenant_id'];

$contract = $conn->query("SELECT * FROM contract WHERE tenant_id = $tenant_id AND status='active'")->fetch_assoc();

if (!$contract) {
    die("⚠️ You don’t have an active contract.");
}

$message = '';
if (isset($_GET['success'])) {
    $message = "✅ Payment successful and recorded!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pay Rent - Don Gallo Apartment</title>
    <link rel="stylesheet" href="tenant_payment.css">
</head>
<body>
<header>
    <h2>Pay Rent (PayPal Sandbox)</h2>
    <nav>
        <a href="tenant_dashboard.php">Dashboard</a>
        <a href="tenant_payment.php" class="active">Payment</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>
    <section class="payment-box">
        <?php if ($message) echo "<p class='msg'>$message</p>"; ?>

        <h3>Monthly Rent: ₱<?php echo number_format($contract['monthly_rent'], 2); ?></h3>
        <p>Click below to pay securely using PayPal Sandbox.</p>

        <!-- PayPal Button -->
        <div id="paypal-button-container"></div>
    </section>
</main>

<!-- Include PayPal SDK (Sandbox Mode) -->
<script src="https://www.paypal.com/sdk/js?client-id=YOUR_SANDBOX_CLIENT_ID&currency=PHP"></script>
<script>
paypal.Buttons({
    // Set up the transaction
    createOrder: function(data, actions) {
        return actions.order.create({
            purchase_units: [{
                amount: {
                    value: '<?php echo $contract['monthly_rent']; ?>'
                },
                description: "Don Gallo Apartment Rent Payment"
            }]
        });
    },
    // Finalize the transaction
    onApprove: function(data, actions) {
        return actions.order.capture().then(function(details) {
            // Save payment info in your database via AJAX
            fetch('save_payment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    tenant_id: '<?php echo $tenant_id; ?>',
                    contract_id: '<?php echo $contract['contract_id']; ?>',
                    amount: '<?php echo $contract['monthly_rent']; ?>',
                    method: 'PayPal',
                    reference_no: details.id
                })
            }).then(() => {
                window.location = 'tenant_payment.php?success=1';
            });
        });
    }
}).render('#paypal-button-container');
</script>
</body>
</html>