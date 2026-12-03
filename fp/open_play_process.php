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

if ($action == "join") {
    $opid  = $_POST['open_play_id'];
    $slots = $_POST['slots'];

    $sql = "SELECT o.price_per_slot,
                   o.max_slots - ISNULL((SELECT SUM(slots_reserved) FROM open_play_signups
                                         WHERE open_play_id = o.open_play_id AND status = 'joined'), 0) AS slots_left
            FROM open_plays o
            WHERE o.open_play_id = $opid AND o.status = 'open' AND o.play_date >= CAST(GETDATE() AS DATE)";
    $result = sqlsrv_query($conn, $sql);
    $play = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    $sql = "SELECT COUNT(*) AS n FROM open_play_signups WHERE open_play_id = $opid AND user_id = $uid AND status = 'joined'";
    $result = sqlsrv_query($conn, $sql);
    $already = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    if (!$play) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">This open play is not available.</div><a class="btn btn-gold" href="open_play.php">Go back</a></div>';
        exit;
    }
    if ($already['n'] > 0) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">You already joined this game.</div><a class="btn btn-gold" href="open_play.php">Go back</a></div>';
        exit;
    }
    if ($slots < 1 || $slots > $play['slots_left']) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Not enough slots left.</div><a class="btn btn-gold" href="open_play.php">Go back</a></div>';
        exit;
    }

    $amount = $slots * $play['price_per_slot'];
    $sql = "INSERT INTO open_play_signups (open_play_id, user_id, slots_reserved, amount)
            VALUES ($opid, $uid, $slots, $amount)";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));

    header("Location: profile.php");
    exit;
}

header("Location: open_play.php");
exit;
