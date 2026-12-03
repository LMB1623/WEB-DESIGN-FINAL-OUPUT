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

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
$uid  = $_SESSION['user_id'];
$role = $_SESSION['role'];
if ($role == 'manager')
    $back = "admin.php";
else
    $back = "profile.php";

$action = "";
if (isset($_POST['action']))
    $action = $_POST['action'];

if ($action == "save_profile") {
    $name  = $_POST['username'];
    $level = $_POST['skill_level'];

    if ($name == "") {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Enter your name.</div><a class="btn btn-gold" href="profile_edit.php">Go back</a></div>';
        exit;
    }

    $sql = "UPDATE users SET full_name = '$name', skill_level_id = $level WHERE user_id = $uid";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));

    $_SESSION['name'] = $name;
    header("Location: " . $back);
    exit;
}

if ($role != 'player') {
    header("Location: " . $back);
    exit;
}

if ($action == "leave_play") {
    $id = $_POST['signup_id'];

    $sql = "UPDATE open_play_signups SET status = 'cancelled'
            WHERE signup_id = $id AND user_id = $uid AND status = 'joined'";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

if ($action == "cancel_booking") {
    $id = $_POST['booking_id'];

    $sql = "UPDATE court_bookings SET status = 'cancelled'
            WHERE booking_id = $id AND user_id = $uid AND status = 'confirmed'";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

header("Location: profile.php");
exit;
