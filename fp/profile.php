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

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'player') {
    header("Location: login.html");
    exit;
}
$uid = $_SESSION['user_id'];

$sql = "SELECT u.full_name, s.name AS skill
        FROM users u LEFT JOIN skill_levels s ON s.skill_level_id = u.skill_level_id
        WHERE u.user_id = $uid";
$result = sqlsrv_query($conn, $sql);
$me = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

$sql = "SELECT b.booking_id, c.name AS court, b.booking_date AS d,
               LEFT(b.start_time, 5) AS s, LEFT(b.end_time, 5) AS e
        FROM court_bookings b
        JOIN courts c ON c.court_id = b.court_id
        WHERE b.user_id = $uid AND b.status = 'confirmed' AND b.booking_date >= CAST(GETDATE() AS DATE)
        ORDER BY b.booking_date, b.start_time";
$courts = sqlsrv_query($conn, $sql);

$sql = "SELECT s.signup_id, s.slots_reserved, o.title, o.play_date AS d,
               LEFT(o.start_time, 5) AS st, LEFT(o.end_time, 5) AS en
        FROM open_play_signups s
        JOIN open_plays o ON o.open_play_id = s.open_play_id
        WHERE s.user_id = $uid AND s.status = 'joined' AND o.play_date >= CAST(GETDATE() AS DATE)
        ORDER BY o.play_date, o.start_time";
$plays = sqlsrv_query($conn, $sql);

$sql = "SELECT 'B' AS t, b.booking_id AS id, 'Court: ' + c.name AS item,
               b.booking_date AS d, b.total_price AS amount, b.status, b.booking_date AS sortd
        FROM court_bookings b
        JOIN courts c ON c.court_id = b.court_id
        WHERE b.user_id = $uid AND (b.status = 'cancelled' OR b.booking_date < CAST(GETDATE() AS DATE))
        UNION ALL
        SELECT 'O', s.signup_id, 'Open play: ' + o.title,
               o.play_date, s.amount, s.status, o.play_date
        FROM open_play_signups s
        JOIN open_plays o ON o.open_play_id = s.open_play_id
        WHERE s.user_id = $uid AND (s.status = 'cancelled' OR o.play_date < CAST(GETDATE() AS DATE))
        ORDER BY sortd DESC";
$history = sqlsrv_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile | Evenglow</title>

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
            <li class="nav-item"><a class="nav-link" href="court.php">Courts</a></li>
            <?php if (!isset($_SESSION['user_id'])) { ?>
            <li class="nav-item"><a class="nav-link" href="login.html">Log in</a></li>
            <li class="nav-item"><a class="nav-link" href="register.html">Register</a></li>
            <?php } elseif ($_SESSION['role'] == 'manager') { ?>
            <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            <?php } else { ?>
            <li class="nav-item"><a class="nav-link active" href="profile.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            <?php } ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-5">
    <section class="panel">
      <div class="panel-header"><h1>Profile</h1></div>

      <div class="panel-body border-bottom" style="border-color:var(--line)!important">
        <div class="d-flex flex-wrap align-items-center gap-3">
          <div class="pic rounded-circle fw-bold" style="width:72px;height:72px;font-size:1.3rem"><?php echo substr($me['full_name'], 0, 1); ?></div>
          <div>
            <h2 class="h4 mb-1"><?php echo $me['full_name']; ?></h2>
            <span class="badge rounded-pill" style="background:var(--gold);color:var(--bg)"><?php echo $me['skill']; ?></span>
          </div>
          <a class="btn btn-outline-gold ms-md-auto" href="profile_edit.php">Edit</a>
        </div>
      </div>

      <div class="panel-body">
        <div class="row g-4">

          <div class="col-lg-6">
            <h2 class="h5 mb-3">History</h2>
            <div class="scroll-box">
              <ul class="list-group list-group-flush">
                <?php while ($h = sqlsrv_fetch_array($history, SQLSRV_FETCH_ASSOC)) { ?>
                <li class="list-group-item">
                  <?php echo $h['item']; ?>
                  <span class="badge border border-warning text-warning rounded-pill"><?php if ($h['status'] == 'cancelled') echo "Cancelled"; else echo "Completed"; ?></span>
                  <div class="small text-secondary"><?php echo $h['d']; ?> &middot; P<?php echo $h['amount']; ?> &middot; Receipt PT-<?php echo $h['t']; ?><?php echo $h['id']; ?></div>
                </li>
                <?php } ?>
              </ul>
            </div>
          </div>

          <div class="col-lg-6">
            <h2 class="h5 mb-3">Upcoming Schedule</h2>
            <ul class="nav nav-pills mb-3" role="tablist">
              <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-courts" type="button" role="tab">Courts</button></li>
              <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-plays" type="button" role="tab">Open plays</button></li>
            </ul>
            <div class="tab-content scroll-box">

              <div class="tab-pane fade show active" id="tab-courts" role="tabpanel">
                <ul class="list-group list-group-flush">
                  <?php while ($c = sqlsrv_fetch_array($courts, SQLSRV_FETCH_ASSOC)) { ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <span><?php echo $c['court']; ?><br>
                      <span class="small text-secondary"><?php echo $c['d']; ?> &middot; <?php echo $c['s']; ?> - <?php echo $c['e']; ?></span></span>
                    <button class="btn btn-outline-gold btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#cancel<?php echo $c['booking_id']; ?>">Cancel</button>
                  </li>

                  <div class="modal fade" id="cancel<?php echo $c['booking_id']; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                      <form action="profile_process.php" method="post">
                        <input type="hidden" name="action" value="cancel_booking">
                        <input type="hidden" name="booking_id" value="<?php echo $c['booking_id']; ?>">
                        <div class="modal-header border-0"><h5 class="modal-title">Cancel this booking?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                        <div class="modal-body text-secondary">The hour will open up again for other players.</div>
                        <div class="modal-footer border-0">
                          <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Keep it</button>
                          <button type="submit" class="btn btn-gold">Yes, cancel</button>
                        </div>
                      </form>
                    </div></div>
                  </div>
                  <?php } ?>
                </ul>
              </div>

              <div class="tab-pane fade" id="tab-plays" role="tabpanel">
                <ul class="list-group list-group-flush">
                  <?php while ($p = sqlsrv_fetch_array($plays, SQLSRV_FETCH_ASSOC)) { ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <span><?php echo $p['title']; ?> (<?php echo $p['slots_reserved']; ?> slot/s)<br>
                      <span class="small text-secondary"><?php echo $p['d']; ?> &middot; <?php echo $p['st']; ?> - <?php echo $p['en']; ?></span></span>
                    <button class="btn btn-outline-gold btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#leave<?php echo $p['signup_id']; ?>">Leave</button>
                  </li>

                  <div class="modal fade" id="leave<?php echo $p['signup_id']; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                      <form action="profile_process.php" method="post">
                        <input type="hidden" name="action" value="leave_play">
                        <input type="hidden" name="signup_id" value="<?php echo $p['signup_id']; ?>">
                        <div class="modal-header border-0"><h5 class="modal-title">Leave this open play?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                        <div class="modal-body text-secondary">Your slots will be released for other players.</div>
                        <div class="modal-footer border-0">
                          <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Keep it</button>
                          <button type="submit" class="btn btn-gold">Yes, leave</button>
                        </div>
                      </form>
                    </div></div>
                  </div>
                  <?php } ?>
                </ul>
              </div>

            </div>
          </div>

        </div>
      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
