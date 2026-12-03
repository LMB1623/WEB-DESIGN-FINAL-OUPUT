<?php
session_start();
$ServerName = "MVF9I\SQLEXPRESS01";
$connectionOptions = [
    "Database" => "evenglow",
    "Uid" => "",
    "PWD" => "",
    "ReturnDatesAsStrings" => true
];

$conn = sqlsrv_connect($ServerName, $connectionOptions);
if ($conn == false)
    die(print_r(sqlsrv_errors(), true));

$group = "date";
if (isset($_POST['group']) && $_POST['group'] == "venue")
    $group = "venue";
$date = "";
if (isset($_POST['date']))
    $date = $_POST['date'];

$sql = "SELECT o.open_play_id, o.title, o.max_slots, o.price_per_slot, o.court_count, o.address, o.city, o.photo_path, s.name AS skill,
               o.play_date AS d, LEFT(o.start_time, 5) AS st, LEFT(o.end_time, 5) AS en,
               o.max_slots - ISNULL((SELECT SUM(slots_reserved) FROM open_play_signups
                                     WHERE open_play_id = o.open_play_id AND status = 'joined'), 0) AS slots_left
        FROM open_plays o
        JOIN skill_levels s ON s.skill_level_id = o.skill_level_id
        WHERE o.status = 'open' AND o.play_date >= CAST(GETDATE() AS DATE)";
if ($date != "")
    $sql = $sql . " AND o.play_date = '$date'";
if ($group == "venue")
    $sql = $sql . " ORDER BY o.city, o.address, o.play_date, o.start_time";
else
    $sql = $sql . " ORDER BY o.play_date, o.start_time";
$result = sqlsrv_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Open play | Evenglow</title>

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
            <li class="nav-item"><a class="nav-link active" href="open_play.php">Open Court</a></li>
            <li class="nav-item"><a class="nav-link" href="court.php">Courts</a></li>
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
      <div class="panel-header">
        <h1>Open Play</h1>
        <form class="d-flex flex-wrap gap-2" action="open_play.php" method="post">
          <select name="group" class="form-select form-select-sm" style="width:auto">
            <option value="date" <?php if ($group == "date") echo "selected"; ?>>Group by date</option>
            <option value="venue" <?php if ($group == "venue") echo "selected"; ?>>Group by location</option>
          </select>
          <input name="date" type="date" class="form-control form-control-sm" style="width:auto;min-height:0" value="<?php echo $date; ?>">
          <button class="btn btn-gold btn-sm" type="submit">Filter</button>
        </form>
      </div>
      <div class="panel-body">
        <div class="row g-4">
          <?php $last = "";
          while ($o = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
              if ($group == "venue") $heading = $o['address'] . " " . $o['city']; else $heading = $o['d'];
              $oid = $o['open_play_id'];

              $joined = false;
              if (isset($_SESSION['user_id'])) {
                  $me = $_SESSION['user_id'];
                  $sql = "SELECT COUNT(*) AS n FROM open_play_signups WHERE open_play_id = $oid AND user_id = $me AND status = 'joined'";
                  $r = sqlsrv_query($conn, $sql);
                  $row = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);
                  if ($row['n'] > 0) $joined = true;
              }

              $sql = "SELECT u.full_name, s.slots_reserved FROM open_play_signups s
                      JOIN users u ON u.user_id = s.user_id
                      WHERE s.open_play_id = $oid AND s.status = 'joined' ORDER BY s.joined_at";
              $players = sqlsrv_query($conn, $sql);

              if ($heading != $last) { $last = $heading; ?>
          <h2 class="h6 text-secondary mt-3 mb-0"><?php echo $heading; ?></h2>
          <div class="w-100"></div>
          <?php } ?>
          <div class="col-md-6 col-lg-4">
            <article class="card h-100">
              <div class="pic ratio ratio-16x9" style="border-radius:16px 16px 0 0;border-width:0 0 2px 0;overflow:hidden"><?php if ($o['photo_path'] != "") { ?><img src="<?php echo $o['photo_path']; ?>" alt="" style="object-fit:cover"><?php } ?></div>
              <div class="card-body">
                <h2 class="h5"><?php echo $o['title']; ?></h2>
                <p class="text-secondary mb-1"><?php echo $o['skill']; ?> &middot; <?php echo $o['court_count']; ?> courts &middot; P<?php echo $o['price_per_slot']; ?>/slot</p>
                <p class="text-secondary mb-1"><?php echo $o['address']; ?> <?php echo $o['city']; ?></p>
                <p class="text-secondary mb-2"><?php echo $o['d']; ?> &middot; <?php echo $o['st']; ?> - <?php echo $o['en']; ?></p>
                <p class="mb-2"><span class="fs-4 fw-bold" style="color:var(--gold)"><?php echo $o['slots_left']; ?></span> <span class="text-secondary">of <?php echo $o['max_slots']; ?> slots left</span></p>
                <a class="small" data-bs-toggle="collapse" href="#roster<?php echo $oid; ?>" role="button">Who's playing</a>
                <div class="collapse small text-secondary mt-1" id="roster<?php echo $oid; ?>">
                  <?php $nobody = true;
                  while ($p = sqlsrv_fetch_array($players, SQLSRV_FETCH_ASSOC)) { $nobody = false; ?>
                  <div><?php echo $p['full_name']; ?> &middot; <?php echo $p['slots_reserved']; ?> slot/s</div>
                  <?php } ?>
                  <?php if ($nobody) echo "Nobody yet."; ?>
                </div>
              </div>
              <div class="card-footer bg-transparent border-0 pb-3">
                <?php if ($joined) { ?>
                  <span class="badge rounded-pill border border-warning text-warning">You joined</span>
                <?php } elseif ($o['slots_left'] <= 0) { ?>
                  <span class="badge rounded-pill border border-danger text-danger">Full</span>
                <?php } else { ?>
                  <form class="d-flex gap-2" action="open_play_process.php" method="post">
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="open_play_id" value="<?php echo $oid; ?>">
                    <select name="slots" class="form-select form-select-sm" style="width:auto" aria-label="Number of slots">
                      <?php for ($i = 1; $i <= 5 && $i <= $o['slots_left']; $i++) { ?><option><?php echo $i; ?></option><?php } ?>
                    </select>
                    <button class="btn btn-gold" type="submit">Join</button>
                  </form>
                <?php } ?>
              </div>
            </article>
          </div>
          <?php } ?>
          <?php if ($last == "") { ?><p class="text-secondary mb-0">No open plays found.</p><?php } ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
