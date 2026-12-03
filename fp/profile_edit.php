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
$uid = $_SESSION['user_id'];
if ($_SESSION['role'] == 'manager')
    $back = "admin.php";
else
    $back = "profile.php";

$result = sqlsrv_query($conn, "SELECT full_name, skill_level_id FROM users WHERE user_id = $uid");
$me = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
$levels = sqlsrv_query($conn, "SELECT skill_level_id, name FROM skill_levels ORDER BY skill_level_id");

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit profile | Evenglow</title>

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
            <li class="nav-item"><a class="nav-link" href="profile.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            <?php } ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-5">
    <section class="panel mx-auto" style="max-width:560px">
      <div class="panel-header"><h1>Edit profile</h1></div>
      <div class="panel-body">
        <form action="profile_process.php" method="post">
          <input type="hidden" name="action" value="save_profile">
          <div class="mb-3">
            <label for="username" class="form-label">User name</label>
            <input id="username" name="username" type="text" class="form-control" value="<?php echo $me['full_name']; ?>" required>
          </div>
          <div class="mb-3">
            <label for="skill_level" class="form-label">Skill level</label>
            <select id="skill_level" name="skill_level" class="form-select">
              <?php while ($l = sqlsrv_fetch_array($levels, SQLSRV_FETCH_ASSOC)) { ?>
              <option value="<?php echo $l['skill_level_id']; ?>" <?php if ($l['skill_level_id'] == $me['skill_level_id']) echo "selected"; ?>><?php echo $l['name']; ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-gold" type="submit">Save changes</button>
            <a class="btn btn-outline-gold" href="<?php echo $back; ?>">Cancel</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <footer class="py-4 mt-5"><div class="container text-center small">Evenglow</div></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

</body>
</html>
