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

$id = 0;
$title = "";
$skill = 1;
$date = "";
$start = "";
$end = "";
$courtn = 1;
$max = 12;
$price = "";
$editing = false;
$address = "";
$city = "";
$photo = "";

if (isset($_POST['open_play_id'])) {
    $id = $_POST['open_play_id'];
    $sql = "SELECT open_play_id, title, skill_level_id, court_count, max_slots, price_per_slot, address, city, photo_path,
                   play_date AS d, LEFT(start_time, 5) AS st, LEFT(end_time, 5) AS en
            FROM open_plays WHERE open_play_id = $id AND owner_id = $uid AND status = 'open'";
    $result = sqlsrv_query($conn, $sql);
    $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    if ($row) {
        $editing = true;
        $address = $row['address'];
        $city    = $row['city'];
        $photo   = $row['photo_path'];
        $title  = $row['title'];
        $skill  = $row['skill_level_id'];
        $date   = $row['d'];
        $start  = $row['st'];
        $end    = $row['en'];
        $courtn = $row['court_count'];
        $max    = $row['max_slots'];
        $price  = $row['price_per_slot'];
    }
}

$levels = sqlsrv_query($conn, "SELECT skill_level_id, name FROM skill_levels ORDER BY skill_level_id");

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Open play form | Evenglow</title>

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
            <li class="nav-item"><a class="nav-link" href="admin.php#openplays">Open plays</a></li>
            <li class="nav-item"><a class="nav-link" href="admin.php#courts">Courts</a></li>
            <li class="nav-item"><a class="nav-link" href="admin.php#block">Block hours</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-5">
    <section class="panel mx-auto" style="max-width:640px">
      <div class="panel-header"><h1><?php if ($editing) echo "Edit open play"; else echo "Create open play"; ?></h1></div>
      <div class="panel-body">
        <form action="admin_process.php" method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="<?php if ($editing) echo 'update_play'; else echo 'create_play'; ?>">
          <input type="hidden" name="open_play_id" value="<?php echo $id; ?>">
          <div class="row g-3">
            <div class="col-12"><label for="title" class="form-label">Title</label><input id="title" name="title" type="text" class="form-control" value="<?php echo $title; ?>" required></div>
            <div class="col-md-6"><label for="skill_level_id" class="form-label">Skill level</label>
              <select id="skill_level_id" name="skill_level_id" class="form-select">
                <?php while ($l = sqlsrv_fetch_array($levels, SQLSRV_FETCH_ASSOC)) { ?>
                <option value="<?php echo $l['skill_level_id']; ?>" <?php if ($l['skill_level_id'] == $skill) echo "selected"; ?>><?php echo $l['name']; ?></option>
                <?php } ?>
              </select></div>
            <div class="col-md-6"><label for="play_date" class="form-label">Date</label><input id="play_date" name="play_date" type="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $date; ?>" required></div>
            <div class="col-6"><label for="start_time" class="form-label">Start time</label><input id="start_time" name="start_time" type="time" class="form-control" value="<?php echo $start; ?>" required></div>
            <div class="col-6"><label for="end_time" class="form-label">End time</label><input id="end_time" name="end_time" type="time" class="form-control" value="<?php echo $end; ?>" required></div>
            <div class="col-md-4"><label for="court_count" class="form-label">Courts</label><input id="court_count" name="court_count" type="number" min="1" class="form-control" value="<?php echo $courtn; ?>" required></div>
            <div class="col-md-4"><label for="max_slots" class="form-label">Max slots</label><input id="max_slots" name="max_slots" type="number" min="1" class="form-control" value="<?php echo $max; ?>" required></div>
            <div class="col-md-4"><label for="price" class="form-label">Price per slot (P)</label><input id="price" name="price" type="number" min="0" step="0.01" class="form-control" value="<?php echo $price; ?>" required></div>
            <div class="col-md-6"><label for="address" class="form-label">Location (street / barangay)</label><input id="address" name="address" type="text" class="form-control" value="<?php echo $address; ?>" placeholder="Anabu II-A" required></div>
            <div class="col-md-6"><label for="city" class="form-label">City</label><input id="city" name="city" type="text" class="form-control" value="<?php echo $city; ?>" placeholder="Imus, Cavite" required></div>
            <div class="col-12">
              <?php if ($photo != "") { ?>
              <img src="<?php echo $photo; ?>" alt="Current picture" class="img-fluid rounded mb-2" style="max-height:160px">
              <?php } ?>
              <label for="photo" class="form-label">Picture (jpg, jpeg or png) - leave empty to keep the current one</label><input id="photo" name="photo" type="file" accept="image/*" class="form-control">
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-gold" type="submit"><?php if ($editing) echo "Save changes"; else echo "Create"; ?></button>
            <a class="btn btn-outline-gold" href="admin.php#openplays">Cancel</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
