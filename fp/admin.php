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

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'manager') {
    header("Location: login.html");
    exit;
}
$uid = $_SESSION['user_id'];

$sql = "SELECT o.open_play_id, o.title, o.max_slots, o.play_date AS d,
               LEFT(o.start_time, 5) AS st, LEFT(o.end_time, 5) AS en,
               ISNULL((SELECT SUM(slots_reserved) FROM open_play_signups
                       WHERE open_play_id = o.open_play_id AND status = 'joined'), 0) AS joined
        FROM open_plays o
        WHERE o.owner_id = $uid AND o.status = 'open' AND o.play_date >= CAST(GETDATE() AS DATE)
        ORDER BY o.play_date, o.start_time";
$plays  = sqlsrv_query($conn, $sql);
$plays2 = sqlsrv_query($conn, $sql);

$sql = "SELECT c.court_id, c.name, c.hourly_rate, c.is_active
        FROM courts c
        WHERE c.owner_id = $uid ORDER BY c.name";
$courts  = sqlsrv_query($conn, $sql);
$courts2 = sqlsrv_query($conn, $sql);
$courts3 = sqlsrv_query($conn, $sql);

$sql = "SELECT b.block_id, c.name AS court, b.reason, b.block_date AS d,
               LEFT(b.start_time, 5) AS s, LEFT(b.end_time, 5) AS e
        FROM blocked_hours b JOIN courts c ON c.court_id = b.court_id
        WHERE c.owner_id = $uid AND b.block_date >= CAST(GETDATE() AS DATE)
        ORDER BY b.block_date, b.start_time";
$blocks = sqlsrv_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin | Evenglow</title>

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
            <li class="nav-item"><a class="nav-link" href="#openplays">Open plays</a></li>
            <li class="nav-item"><a class="nav-link" href="#courts">Courts</a></li>
            <li class="nav-item"><a class="nav-link" href="#block">Block hours</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <div class="container page-title d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <h1>Admin Page</h1>
      </div>
    </div>

    <div class="container py-4">
      <div class="row g-4">

        <section class="col-lg-6" id="openplays">
          <div class="card admin-card h-100">
            <div class="card-header"><h2>Open plays</h2><a class="btn btn-gold btn-sm" href="open_play_form.php">Create open play</a></div>
            <div class="card-body">
              <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Session</th><th>Date and time</th><th>Joined</th><th></th></tr></thead>
            <tbody>
              <?php while ($o = sqlsrv_fetch_array($plays, SQLSRV_FETCH_ASSOC)) { ?>
              <tr>
                <td><?php echo $o['title']; ?></td>
                <td><?php echo $o['d']; ?><br><span class="small text-secondary"><?php echo $o['st']; ?> - <?php echo $o['en']; ?></span></td>
                <td><?php echo $o['joined']; ?> / <?php echo $o['max_slots']; ?></td>
                <td class="text-end text-nowrap">
                  <form class="d-inline" action="open_play_form.php" method="post">
                    <input type="hidden" name="open_play_id" value="<?php echo $o['open_play_id']; ?>">
                    <button class="btn btn-outline-gold btn-sm" type="submit">Edit</button>
                  </form>
                  <button class="btn btn-outline-gold btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#delete<?php echo $o['open_play_id']; ?>">Delete</button>
                </td>
              </tr>
              <?php } ?>
            </tbody></table></div>
            </div>
          </div>
        </section>

        <section class="col-lg-6" id="courts">
          <div class="card admin-card h-100">
            <div class="card-header"><h2>Court rental</h2><a class="btn btn-gold btn-sm" href="court_form.php">Add court</a></div>
            <div class="card-body">
              <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Court</th><th>Sport</th><th>Rate</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php while ($c = sqlsrv_fetch_array($courts, SQLSRV_FETCH_ASSOC)) { ?>
              <tr>
                <td><?php echo $c['name']; ?></td>
                <td>Pickleball</td>
                <td>P<?php echo $c['hourly_rate']; ?>/hr</td>
                <td><?php if ($c['is_active'] == 1) echo "Active"; else echo "Inactive"; ?></td>
                <td class="text-end text-nowrap">
                  <form class="d-inline" action="court_form.php" method="post">
                    <input type="hidden" name="court_id" value="<?php echo $c['court_id']; ?>">
                    <button class="btn btn-outline-gold btn-sm" type="submit">Edit</button>
                  </form>
                  <button class="btn btn-outline-gold btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#deletecourt<?php echo $c['court_id']; ?>">Delete</button>
                </td>
              </tr>
              <?php } ?>
            </tbody></table></div>
            </div>
          </div>
        </section>

        <section class="col-12" id="block">
          <div class="card admin-card">
            <div class="card-header"><h2>Block unavailable time</h2></div>
            <div class="card-body">
              <form action="admin_process.php" method="post"><input type="hidden" name="action" value="block"><div class="row g-3 ">
                <div class="col-lg-3 col-md-6"><label for="bk_court" class="form-label">Court</label><select id="bk_court" name="court_id" class="form-select">
                  <?php while ($c = sqlsrv_fetch_array($courts2, SQLSRV_FETCH_ASSOC)) { ?>
                  <option value="<?php echo $c['court_id']; ?>"><?php echo $c['name']; ?></option>
                  <?php } ?>
                </select></div>
                <div class="col-lg-2 col-md-6"><label for="bk_date" class="form-label">Date</label><input id="bk_date" name="date" type="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-lg-2 col-md-6"><label for="bk_from" class="form-label">From</label><input id="bk_from" name="start" type="time" class="form-control" required></div>
                <div class="col-lg-2 col-md-6"><label for="bk_to" class="form-label">To</label><input id="bk_to" name="end" type="time" class="form-control" required></div>
                <div class="col-lg-3 col-md-6"><label for="bk_reason" class="form-label">Reason</label><select id="bk_reason" name="reason" class="form-select"><option>Maintenance</option><option>Holiday</option></select></div>
                <div class="col-12"><button class="btn btn-gold" type="submit">Block hours</button></div>
              </div></form>
              <div class="mt-4">
                <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Court</th><th>Date</th><th>Time</th><th>Reason</th><th></th></tr></thead>
            <tbody>
              <?php while ($b = sqlsrv_fetch_array($blocks, SQLSRV_FETCH_ASSOC)) { ?>
              <tr>
                <td><?php echo $b['court']; ?></td>
                <td><?php echo $b['d']; ?></td>
                <td><?php echo $b['s']; ?> - <?php echo $b['e']; ?></td>
                <td><?php echo $b['reason']; ?></td>
                <td class="text-end"><form action="admin_process.php" method="post"><input type="hidden" name="action" value="remove_block"><input type="hidden" name="block_id" value="<?php echo $b['block_id']; ?>"><button class="btn btn-outline-gold btn-sm" type="submit">Remove</button></form></td>
              </tr>
              <?php } ?>
            </tbody></table></div>
              </div>
            </div>
          </div>
        </section>

      </div>
    </div>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <?php while ($o = sqlsrv_fetch_array($plays2, SQLSRV_FETCH_ASSOC)) { ?>
  <div class="modal fade" id="delete<?php echo $o['open_play_id']; ?>" tabindex="-1" aria-labelledby="deleteLabel<?php echo $o['open_play_id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <form action="admin_process.php" method="post">
        <input type="hidden" name="action" value="delete_play">
        <input type="hidden" name="open_play_id" value="<?php echo $o['open_play_id']; ?>">
        <div class="modal-header border-0"><h5 class="modal-title" id="deleteLabel<?php echo $o['open_play_id']; ?>">Delete this open play?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body text-secondary">This permanently deletes the session and its signups.</div>
        <div class="modal-footer border-0"><button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Keep it</button><button type="submit" class="btn btn-gold">Yes, delete</button></div>
      </form>
    </div></div>
  </div>
  <?php } ?>

  <?php while ($c = sqlsrv_fetch_array($courts3, SQLSRV_FETCH_ASSOC)) { ?>
  <div class="modal fade" id="deletecourt<?php echo $c['court_id']; ?>" tabindex="-1" aria-labelledby="deleteCourtLabel<?php echo $c['court_id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <form action="admin_process.php" method="post">
        <input type="hidden" name="action" value="delete_court">
        <input type="hidden" name="court_id" value="<?php echo $c['court_id']; ?>">
        <div class="modal-header border-0"><h5 class="modal-title" id="deleteCourtLabel<?php echo $c['court_id']; ?>">Delete <?php echo $c['name']; ?>?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body text-secondary">This permanently deletes the court, its bookings and its blocked hours.</div>
        <div class="modal-footer border-0"><button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Keep it</button><button type="submit" class="btn btn-gold">Yes, delete</button></div>
      </form>
    </div></div>
  </div>
  <?php } ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
