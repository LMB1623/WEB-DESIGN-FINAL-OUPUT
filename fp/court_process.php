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

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'player') {
    header("Location: login.html");
    exit;
}
$uid = $_SESSION['user_id'];

$action = "";
if (isset($_POST['action']))
    $action = $_POST['action'];

if ($action == "book") {
    $court_id = $_POST['court_id'];
    $date     = $_POST['date'];

    if (!isset($_POST['start'])) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Pick an open hour first.</div><a class="btn btn-gold" href="court.php">Go back</a></div>';
        exit;
    }

    $start   = $_POST['start'];
    $endhour = substr($start, 0, 2) + 1;
    if ($endhour < 10)
        $end = "0$endhour:00";
    else
        $end = "$endhour:00";

    $sql = "SELECT COUNT(*) AS n FROM court_bookings
            WHERE court_id = $court_id AND booking_date = '$date' AND status = 'confirmed'
            AND start_time < '$end' AND end_time > '$start'";
    $result = sqlsrv_query($conn, $sql);
    $booked = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    $sql = "SELECT COUNT(*) AS n FROM blocked_hours
            WHERE court_id = $court_id AND block_date = '$date'
            AND start_time < '$end' AND end_time > '$start'";
    $result = sqlsrv_query($conn, $sql);
    $blocked = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    $result = sqlsrv_query($conn, "SELECT hourly_rate FROM courts WHERE court_id = $court_id AND is_active = 1");
    $court = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    $past = false;
    if ($date < date('Y-m-d') || ($date == date('Y-m-d') && $start <= date('H:i'))) $past = true;

    if (!$past && $court && $booked['n'] == 0 && $blocked['n'] == 0) {
        $price = $court['hourly_rate'];
        $sql = "INSERT INTO court_bookings (court_id, user_id, booking_date, start_time, end_time, total_price)
                VALUES ($court_id, $uid, '$date', '$start', '$end', $price)";
        $result = sqlsrv_query($conn, $sql);
        if ($result == false)
            die(print_r(sqlsrv_errors(), true));
        header("Location: profile.php");
        exit;
    }

    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
    echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Sorry, that hour is no longer available.</div><a class="btn btn-gold" href="court.php">Go back</a></div>';
    exit;
}

header("Location: court.php");
exit;
