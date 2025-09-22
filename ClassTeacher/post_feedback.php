<?php
session_start();
include '../Includes/dbcon.php';

// Find the correct DB connection for this teacher
$teacherId = $_SESSION['userId'] ?? null;
$selectedConn = null;
$statusMsg = "";

if ($teacherId) {
    foreach ($dbs as $dbKey) {
        $result = $conn[$dbKey]->query("SELECT Id FROM tblclassteacher WHERE Id = '$teacherId'");
        if ($result && $result->num_rows > 0) {
            $selectedConn = $conn[$dbKey];
            $_SESSION['db'] = $dbKey; // save for reuse
            break;
        }
    }
}

if (!$selectedConn) {
    die("<div class='alert alert-danger'>Could not determine teacher's database. Please login again.</div>");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $studentId = $_POST['student_id'];
    $message = $_POST['message'];

    $stmt = $selectedConn->prepare("INSERT INTO feedback (teacher_id, student_id, message, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iis", $teacherId, $studentId, $message);
    if ($stmt->execute()) {
        $statusMsg = "<div class='alert alert-success text-center'>Feedback sent!</div>";
    } else {
        $statusMsg = "<div class='alert alert-danger text-center'>Error: " . $selectedConn->error . "</div>";
    }
    $stmt->close();
}

// Fetch students for dropdown
$students = $selectedConn->query("SELECT Id, firstName, lastName FROM tblstudents");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <link href="img/logo/attnlg.jpg" rel="icon">
  <?php include 'includes/title.php'; ?>
  <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Give Feedback</title>
</head>
<body id="page-top">
  <div id="wrapper">

    <!-- Sidebar -->
    <?php include "Includes/sidebar.php"; ?>
    <!-- End Sidebar -->

    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">

        <!-- Topbar -->
        <?php include "Includes/topbar.php"; ?>
        <!-- End Topbar -->

        <!-- Container Fluid-->
        <div class="container-fluid" id="container-wrapper">

          <!-- Page Heading -->
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">Give Feedback</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Post Feedback</li>
            </ol>
          </div>

          <!-- Status Message BELOW "Give Feedback" Heading -->
          <?php if($statusMsg): ?>
              <div id="statusMsg" class="mb-3" style="transition: opacity 0.5s ease;"><?php echo $statusMsg; ?></div>
          <?php endif; ?>

          <!-- Form Card -->
          <div class="row">
            <div class="col-lg-8 offset-lg-2">
              <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                  <h6 class="m-0 font-weight-bold text-primary">Feedback Form</h6>
                </div>
                <div class="card-body">
                  <form method="POST">
                    <div class="form-group">
                      <label>Select Student</label>
                      <select name="student_id" class="form-control" required>
                        <?php while ($s = $students->fetch_assoc()): ?>
                          <option value="<?php echo $s['Id']; ?>">
                            <?php echo $s['firstName']." ".$s['lastName']; ?>
                          </option>
                        <?php endwhile; ?>
                      </select>
                    </div>
                    <div class="form-group">
                      <label>Feedback</label>
                      <textarea name="message" rows="4" class="form-control" placeholder="Enter feedback message" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Send</button>
                    <a href="index.php" class="btn btn-secondary ml-2">Back to Dashboard</a>
                  </form>
                </div>
              </div>
            </div>
          </div>

        </div>
        <!-- End Container Fluid-->

      </div>
      <!-- End Content -->

    </div>
    <!-- End Content Wrapper -->

  </div>
  <!-- End Wrapper -->

  <!-- Bootstrap core JavaScript-->
  <script src="../vendor/jquery/jquery.min.js"></script>
  <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>

  <script>
      // Auto-hide status message after 2 seconds
      setTimeout(function(){
          var msg = document.getElementById('statusMsg');
          if(msg) {
              msg.style.opacity = "0";
              setTimeout(function(){ msg.style.display = "none"; }, 500);
          }
      }, 2000);
  </script>

</body>
</html>
