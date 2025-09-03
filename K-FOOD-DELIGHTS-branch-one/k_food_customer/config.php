<?php
$host = "localhost";
$user = "root"; // change if your phpMyAdmin user is different
$password = ""; // default is empty for XAMPP
$dbname = "kfood_delights"; // replace with your actual DB name

$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
