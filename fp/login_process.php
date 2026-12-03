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

if (!isset($_POST['email'])) {
    header("Location: login.html");
    exit;
}

$email = strtolower($_POST['email']);
$pass  = $_POST['password'];

$sql = "SELECT user_id, full_name, password_hash, role FROM users WHERE email = '$email'";
$result = sqlsrv_query($conn, $sql);
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

if ($user && password_verify($pass, $user['password_hash'])) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['name']    = $user['full_name'];
    $_SESSION['role']    = $user['role'];
    if ($user['role'] == 'manager')
        header("Location: admin.php");
    else
        header("Location: profile.php");
    exit;
}

echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet"><link rel="stylesheet" href="Hp.css">';
echo '<div class="container py-5"><div class="alert alert-warning bg-transparent text-warning">Wrong email or password.</div><a class="btn btn-gold" href="login.html">Go back</a></div>';
exit;
