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

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'manager') {
    header("Location: login.html");
    exit;
}

foreach ($_POST as $key => $value)
    $_POST[$key] = str_replace("'", "''", $value);

$action = "";
if (isset($_POST['action']))
    $action = $_POST['action'];

$uid = $_SESSION['user_id'];

$uid = $_SESSION['user_id'];

if ($action == "create_play") {
    $title = $_POST['title'];
    $skill = $_POST['skill_level_id'];
    $date  = $_POST['play_date'];
    $start = $_POST['start_time'];
    $end   = $_POST['end_time'];
    $count = $_POST['court_count'];
    $max   = $_POST['max_slots'];
    $price = $_POST['price'];
    $address = $_POST['address'];
    $city    = $_POST['city'];

    if ($title == "" || $end <= $start || $count < 1 || $max < 1) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Check the title, the times (end after start) and the numbers.</div><a class="btn btn-gold" href="open_play_form.php">Go back</a></div>';
        exit;
    }

    $sql = "INSERT INTO open_plays (owner_id, address, city, skill_level_id, title, play_date, start_time, end_time, court_count, price_per_slot, max_slots)
            VALUES ($uid, '$address', '$city', $skill, '$title', '$date', '$start', '$end', $count, $price, $max)";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "update_play") {
    $id    = $_POST['open_play_id'];
    $title = $_POST['title'];
    $skill = $_POST['skill_level_id'];
    $date  = $_POST['play_date'];
    $start = $_POST['start_time'];
    $end   = $_POST['end_time'];
    $count = $_POST['court_count'];
    $max   = $_POST['max_slots'];
    $price = $_POST['price'];

    $result = sqlsrv_query($conn, "SELECT open_play_id FROM open_plays WHERE open_play_id = $id AND owner_id = $uid");
    if (!sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
        header("Location: admin.php");
        exit;
    }

    $sql = "SELECT ISNULL(SUM(slots_reserved), 0) AS joined FROM open_play_signups
            WHERE open_play_id = $id AND status = 'joined'";
    $result = sqlsrv_query($conn, $sql);
    $taken = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    if ($title == "" || $end <= $start || $count < 1 || $max < 1) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Check the title, the times (end after start) and the numbers.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }
    if ($max < $taken['joined']) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Max slots cannot be lower than the slots already joined.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }

    $sql = "UPDATE open_plays SET title = '$title', skill_level_id = $skill, play_date = '$date',
                   start_time = '$start', end_time = '$end', court_count = $count,
                   price_per_slot = $price, max_slots = $max
            WHERE open_play_id = $id AND owner_id = $uid AND status = 'open'";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "delete_play") {
    $id = $_POST['open_play_id'];

    $sql = "DELETE FROM open_play_signups
            WHERE open_play_id = $id
            AND open_play_id IN (SELECT open_play_id FROM open_plays WHERE owner_id = $uid)";
    $result = sqlsrv_query($conn, $sql);

    $sql = "DELETE FROM open_plays WHERE open_play_id = $id AND owner_id = $uid";
    $result2 = sqlsrv_query($conn, $sql);

    if ($result == false || $result2 == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "add_court") {
    $name  = $_POST['name'];
    $rate  = $_POST['hourly_rate'];
    $address = $_POST['address'];
    $city    = $_POST['city'];

    if ($name == "" || $rate < 0) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Enter a court name and a rate.</div><a class="btn btn-gold" href="court_form.php">Go back</a></div>';
        exit;
    }

    $sql = "INSERT INTO courts (owner_id, address, city, name, hourly_rate) VALUES ($uid, '$address', '$city', '$name', $rate)";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "update_court") {
    $id     = $_POST['court_id'];
    $name   = $_POST['name'];
    $rate   = $_POST['hourly_rate'];
    $active = $_POST['is_active'];

    if ($name == "" || $rate < 0) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Enter a court name and a rate.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }

    $sql = "UPDATE courts SET name = '$name', hourly_rate = $rate, is_active = $active
            WHERE court_id = $id AND owner_id = $uid";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "delete_court") {
    $id = $_POST['court_id'];

    $result = sqlsrv_query($conn, "SELECT court_id FROM courts WHERE court_id = $id AND owner_id = $uid");
    $own = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    if (!$own) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">That court was not found.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }
    $sql = "DELETE FROM blocked_hours WHERE court_id = $id";
    $result = sqlsrv_query($conn, $sql);

    $sql = "DELETE FROM court_bookings WHERE court_id = $id";
    $result3 = sqlsrv_query($conn, $sql);

    $sql = "DELETE FROM courts WHERE court_id = $id AND owner_id = $uid";
    $result2 = sqlsrv_query($conn, $sql);

    if ($result == false || $result2 == false || $result3 == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "block") {
    $court  = $_POST['court_id'];
    $date   = $_POST['date'];
    $start  = $_POST['start'];
    $end    = $_POST['end'];
    $reason = $_POST['reason'];

    $result = sqlsrv_query($conn, "SELECT court_id FROM courts WHERE court_id = $court AND owner_id = $uid");
    $own = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    if (!$own || $end <= $start) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Pick a court and a valid time range.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }

    $sql = "SELECT COUNT(*) AS n FROM court_bookings
            WHERE court_id = $court AND booking_date = '$date' AND status = 'confirmed'
            AND start_time < '$end' AND end_time > '$start'";
    $result = sqlsrv_query($conn, $sql);
    $booked = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    if ($booked['n'] > 0) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
        echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">That time already has a booking.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
        exit;
    }

    $sql = "INSERT INTO blocked_hours (court_id, block_date, start_time, end_time, reason, created_by)
            VALUES ($court, '$date', '$start', '$end', '$reason', $uid)";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

elseif ($action == "remove_block") {
    $id = $_POST['block_id'];

    $sql = "DELETE FROM blocked_hours
            WHERE block_id = $id
            AND court_id IN (SELECT court_id FROM courts WHERE owner_id = $uid)";
    $result = sqlsrv_query($conn, $sql);
    if ($result == false)
        die(print_r(sqlsrv_errors(), true));
}

if (isset($_POST['address'])) {
    $address = $_POST['address'];
    $city    = $_POST['city'];

    if ($action == "add_court" || $action == "update_court") {
        $table = "courts";
        $key   = "court_id";
    } else {
        $table = "open_plays";
        $key   = "open_play_id";
    }

    if ($action == "add_court" || $action == "create_play") {
        $result = sqlsrv_query($conn, "SELECT MAX($key) AS NEWID FROM $table WHERE owner_id = $uid");
        $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
        $id = $row['NEWID'];
    } else {
        $id = $_POST[$key];
        $sql = "UPDATE $table SET address = '$address', city = '$city' WHERE $key = $id AND owner_id = $uid";
        $result = sqlsrv_query($conn, $sql);
        if ($result == false)
            die(print_r(sqlsrv_errors(), true));
    }

    if ($_FILES['photo']['name'] != "") {
        $desti = "uploads/";
        $filename = basename($_FILES['photo']['name']);
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        $targetfilepath = $desti . $table . $id . "." . $filetype;
        $allowfile = array('jpg', 'jpeg', 'png');

        if (in_array(strtolower($filetype), $allowfile)) {
            $finalfolder = move_uploaded_file($_FILES['photo']['tmp_name'], $targetfilepath);

            if ($finalfolder) {
                $sql = "UPDATE $table SET photo_path = '$targetfilepath' WHERE $key = $id AND owner_id = $uid";
                $result = sqlsrv_query($conn, $sql);
                if ($result == false)
                    die(print_r(sqlsrv_errors(), true));
            } else {
                echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
                echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Saved, but the picture could not be uploaded. Make sure a folder named uploads exists inside the fp folder.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
                exit;
            }
        } else {
            echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
            echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Saved, but the picture must be a jpg, jpeg or png.</div><a class="btn btn-gold" href="admin.php">Go back</a></div>';
            exit;
        }
    }
}

header("Location: admin.php");
exit;
