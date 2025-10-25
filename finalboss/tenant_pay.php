<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $contract_id = $_POST['contract_id'];
    $method = $_POST['payment_method'];
    $date = $_POST['payment_date'];
    $receipt = $_POST['receipt'];

    $stmt = $conn->prepare("INSERT INTO payment (contract_id, payment_method, payment_date, receipt) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $contract_id, $method, $date, $receipt);
    $stmt->execute();

    header("Location: tenant_dashboard.php");
    exit();
}
?>