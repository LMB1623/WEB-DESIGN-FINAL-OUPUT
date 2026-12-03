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

$court_id = 0;
$date = date('Y-m-d');
if (isset($_POST['court_id'])) $court_id = $_POST['court_id'];
if (isset($_POST['date']) && $_POST['date'] >= date('Y-m-d')) $date = $_POST['date'];

$sql = "SELECT c.court_id, c.name, c.hourly_rate, c.city, c.address, c.photo_path
        FROM courts c
        WHERE c.is_active = 1";
$list = sqlsrv_query($conn, $sql . " ORDER BY c.name");

$result = sqlsrv_query($conn, $sql . " AND c.court_id = $court_id");
$court = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
if (!$court) {
    $result = sqlsrv_query($conn, $sql . " ORDER BY c.name");
    $court = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Courts | Evenglow</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="Hp.css">
</head>
<body>

  <header>
    <nav class="navbar navbar-expand-lg navbar-dark">
      <div class="container">
        <a class="navbar-brand" href="Home.php">Evenglow</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
            <li class="nav-item"><a class="nav-link" href="open_play.php">Open Court</a></li>
            <li class="nav-item"><a class="nav-link active" href="court.php">Courts</a></li>
            <?php if (!isset($_SESSION['user_id'])) { ?>
            <li class="nav-item"><a class="nav-link" href="login.html">Log in</a></li>
            <li class="nav-item"><a class="nav-link" href="register.html">Register</a></li>
            <?php } elseif ($_SESSION['role'] == 'manager') { ?>
            <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            <?php } else { ?>
            <li class="nav-item"><a class="nav-link" href="profile.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            <?php } ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-5">
    <section class="panel">
      <div class="panel-header"><h1>Courts</h1></div>
      <div class="panel-body">

        <form action="court.php" method="post">
          <div class="row g-3 mb-4 align-items-end">
            <div class="col-md-6"><label for="court_id" class="form-label">Court</label>
              <select id="court_id" name="court_id" class="form-select" autocomplete="off">
                <?php while ($c = sqlsrv_fetch_array($list, SQLSRV_FETCH_ASSOC)) { ?>
                <option value="<?php echo $c['court_id']; ?>" <?php if ($court && $c['court_id'] == $court['court_id']) echo "selected"; ?>><?php echo $c['name']; ?></option>
                <?php } ?>
              </select></div>
            <div class="col-md-4"><label for="date" class="form-label">Date</label><input id="date" name="date" type="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $date; ?>"></div>
            <div class="col-md-2"><button class="btn btn-gold w-100" type="submit">Go</button></div>
          </div>
        </form>

        <?php if (!$court) { ?>
          <p class="text-secondary mb-0">No courts found.</p>
        <?php } else { ?>
        <form action="court_process.php" method="post">
          <input type="hidden" name="action" value="book">
          <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
          <input type="hidden" name="date" value="<?php echo $date; ?>">
          <div class="row g-4">

            <div class="col-lg-5">
              <div class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3"><?php echo $court['name']; ?> <span class="text-secondary fs-6">&middot; P<?php echo $court['hourly_rate']; ?>/hr</span></h2>
                <div class="pic ratio ratio-4x3 mb-3 overflow-hidden"><?php if ($court['photo_path'] != "") { ?><img src="<?php echo $court['photo_path']; ?>" alt="" style="object-fit:cover"><?php } ?></div>
                <p class="text-secondary mb-0"><?php echo $court['address']; ?> <?php echo $court['city']; ?></p>
              </div></div>
            </div>

            <div class="col-lg-7">
              <div class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3">Available time &middot; <?php echo $date; ?></h2>
                <div class="legend small text-secondary mb-3">
                  <span style="background:#1d2850"></span>Available &nbsp;
                  <span style="background:var(--gold)"></span>Selected &nbsp;
                  <span style="background:#0f1428;border:1px dashed var(--line2)"></span>Unavailable / blocked
                </div>
                <div class="slot-grid">
                  <?php
                  $cid = $court['court_id'];
                  for ($h = 6; $h < 22; $h++) {
                      $n = $h + 1;
                      if ($h < 10) $start = "0$h:00"; else $start = "$h:00";
                      if ($n < 10) $end = "0$n:00"; else $end = "$n:00";

                      $status = "";
                      if ($date == date('Y-m-d') && $start <= date('H:i')) $status = "Past";

                      $sql = "SELECT COUNT(*) AS n FROM blocked_hours
                              WHERE court_id = $cid AND block_date = '$date' AND start_time < '$end' AND end_time > '$start'";
                      $r = sqlsrv_query($conn, $sql);
                      $row = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);
                      if ($row['n'] > 0) $status = "Blocked";

                      $sql = "SELECT COUNT(*) AS n FROM court_bookings
                              WHERE court_id = $cid AND booking_date = '$date' AND status = 'confirmed' AND start_time < '$end' AND end_time > '$start'";
                      $r = sqlsrv_query($conn, $sql);
                      $row = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);
                      if ($row['n'] > 0) $status = "Booked";
                  ?>
                  <div>
                    <input class="btn-check" type="radio" name="start" id="h<?php echo $h; ?>" value="<?php echo $start; ?>" autocomplete="off" <?php if ($status != "") echo "disabled"; ?>>
                    <label class="btn btn-slot w-100" for="h<?php echo $h; ?>"><?php echo $start; ?><?php if ($status != "") echo "<br><small>$status</small>"; ?></label>
                  </div>
                  <?php } ?>
                </div>
              </div></div>
            </div>

          </div>
          <div class="d-flex justify-content-end mt-4"><button class="btn btn-gold" type="submit">Book</button></div>
        </form>
        <?php } ?>

      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
