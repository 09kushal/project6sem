<?php
session_start();
include '../Includes/dbcon.php';

// Define databases
$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

// Create database connections
$conn = [];
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;

foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed for $db: " . $conn[$db]->connect_error);
    }
}

$statusMsg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $message = $_POST['message'];

    foreach ($dbs as $db) {
        $stmt = $conn[$db]->prepare("INSERT INTO notifications (title, message, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $title, $message);
        $stmt->execute();
        $stmt->close();
    }

    $statusMsg = "<div class='alert alert-success text-center'>Notification posted to all databases!</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<link href="img/logo/attnlg.jpg" rel="icon">
<?php include 'includes/title.php'; ?>
<link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
<link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
<link href="css/ruang-admin.min.css" rel="stylesheet">
<title>Post Notification</title>
</head>
<body id="page-top">
<div id="wrapper">
  <?php include "Includes/sidebar.php"; ?>
  <div id="content-wrapper" class="d-flex flex-column">
    <div id="content">
      <?php include "Includes/topbar.php"; ?>

      <!-- Display Success Message -->
      <?php if($statusMsg): ?>
          <div id="statusMsg"><?php echo $statusMsg; ?></div>
      <?php endif; ?>

      <div class="container-fluid" id="container-wrapper">
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
          <h1 class="h3 mb-0 text-gray-800">Post Notification</h1>
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Post Notification</li>
          </ol>
        </div>

        <div class="row">
          <div class="col-lg-8 offset-lg-2">
            <div class="card shadow mb-4">
              <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Create Notification</h6>
              </div>
              <div class="card-body">
                <form method="POST">
                  <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" name="title" id="title" class="form-control" placeholder="Enter notification title" required>
                  </div>
                  <div class="form-group">
                    <label for="message">Message</label>
                    <textarea name="message" id="message" rows="4" class="form-control" placeholder="Enter your message here" required></textarea>
                  </div>
                  <button type="submit" class="btn btn-primary">Post</button>
                </form>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="js/ruang-admin.min.js"></script>

<!-- Auto-hide notification message after 3 seconds -->
<script>
    setTimeout(function(){
        var msg = document.getElementById('statusMsg');
        if(msg) msg.style.display = 'none';
    }, 3000);
</script>

</body>
</html>
