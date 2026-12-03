<?php
session_start();
$ServerName = "MVF9I\SQLEXPRESS01";
$connectionOptions = [
    "Database" => "evenglow",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($ServerName, $connectionOptions);
if ($conn == false)
    die(print_r(sqlsrv_errors(), true));

if (!isset($_POST['email'])) {
    header("Location: register.html");
    exit;
}

$role  = 'player';
if ($_POST['role'] == 'Venue manager' || $_POST['role'] == 'manager')
    $role = 'manager';
$email = strtolower($_POST['email']);
$pass  = $_POST['password'];
$name  = $_POST['full_name'];
$levelname = $_POST['skill_level'];

$result = sqlsrv_query($conn, "SELECT skill_level_id FROM skill_levels WHERE skill_level_id = '$levelname'");
$row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
$level = 1;
if ($row)
    $level = $row['skill_level_id'];

$result = sqlsrv_query($conn, "SELECT user_id FROM users WHERE email = '$email'");
$exists = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

if ($name == "" || strlen($pass) < 8) {
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
    echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Enter your name and a password of at least 8 characters.</div><a class="btn btn-gold" href="register.html">Go back</a></div>';
    exit;
}
if ($exists) {
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
    echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">That email is already registered.</div><a class="btn btn-gold" href="register.html">Go back</a></div>';
    exit;
}

$hash = password_hash($pass, PASSWORD_DEFAULT);
$sql = "INSERT INTO users (full_name, email, password_hash, role, skill_level_id)
        VALUES ('$name', '$email', '$hash', '$role', $level)";
$result = sqlsrv_query($conn, $sql);
if ($result == false)
    die(print_r(sqlsrv_errors(), true));

header("Location: register_success.html");
exit;
