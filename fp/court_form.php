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
$uid = $_SESSION['user_id'];

$id = 0;
$name = "";
$rate = "";
$active = 1;
$editing = false;
$address = "";
$city = "";
$photo = "";

if (isset($_POST['court_id'])) {
    $id = $_POST['court_id'];
    $result = sqlsrv_query($conn, "SELECT court_id, name, hourly_rate, is_active, address, city, photo_path FROM courts WHERE court_id = $id AND owner_id = $uid");
    $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    if ($row) {
        $editing = true;
        $address = $row['address'];
        $city    = $row['city'];
        $photo   = $row['photo_path'];
        $name   = $row['name'];
        $rate   = $row['hourly_rate'];
        $active = $row['is_active'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Court form | Evenglow</title>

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
    <section class="panel mx-auto" style="max-width:560px">
      <div class="panel-header"><h1><?php if ($editing) echo "Edit court"; else echo "Add court"; ?></h1></div>
      <div class="panel-body">
        <form action="admin_process.php" method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="<?php if ($editing) echo 'update_court'; else echo 'add_court'; ?>">
          <input type="hidden" name="court_id" value="<?php echo $id; ?>">
          <div class="mb-3"><label for="name" class="form-label">Court name</label><input id="name" name="name" type="text" class="form-control" value="<?php echo $name; ?>" required></div>
          <div class="mb-3"><label for="hourly_rate" class="form-label">Hourly rate (P)</label><input id="hourly_rate" name="hourly_rate" type="number" min="0" step="0.01" class="form-control" value="<?php echo $rate; ?>" required></div>
          <div class="mb-3"><label for="is_active" class="form-label">Status</label>
            <select id="is_active" name="is_active" class="form-select">
              <option value="1" <?php if ($active == 1) echo "selected"; ?>>Active (can be booked)</option>
              <option value="0" <?php if ($active == 0) echo "selected"; ?>>Inactive (hidden from players)</option>
            </select></div>
          <div class="mb-3"><label for="address" class="form-label">Location (street / barangay)</label><input id="address" name="address" type="text" class="form-control" value="<?php echo $address; ?>" placeholder="Anabu II-A" required></div>
          <div class="mb-3"><label for="city" class="form-label">City</label><input id="city" name="city" type="text" class="form-control" value="<?php echo $city; ?>" placeholder="Imus, Cavite" required></div>
          <div class="mb-3">
            <?php if ($photo != "") { ?>
            <img src="<?php echo $photo; ?>" alt="Current picture" class="img-fluid rounded mb-2" style="max-height:160px">
            <?php } ?>
            <label for="photo" class="form-label">Picture (jpg, jpeg or png) - leave empty to keep the current one</label><input id="photo" name="photo" type="file" accept="image/*" class="form-control">
          </div>
          <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-gold" type="submit"><?php if ($editing) echo "Save changes"; else echo "Add court"; ?></button>
            <a class="btn btn-outline-gold" href="admin.php#courts">Cancel</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
