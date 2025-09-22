<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Check session
if (!isset($_SESSION['emailAddress'])) {
  die("Session variable 'emailAddress' is not set. Please log in.");
}

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;

$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];
$conn = [];
foreach ($dbs as $db) {
  $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
  if ($conn[$db]->connect_error) {
    die("Connection failed: " . $conn[$db]->connect_error);
  }
}

// Fetch teacher's class
$rrw = ['className' => ''];
$classId = null;
$dbKey = null; // To remember which database to use

foreach ($dbs as $db) {
  $query = "SELECT tblclass.className, tblclassteacher.classId 
            FROM tblclassteacher
            INNER JOIN tblclass ON tblclass.Id = tblclassteacher.classId
            WHERE tblclassteacher.emailAddress = '".$_SESSION['emailAddress']."'";
  $rs = $conn[$db]->query($query);
  if ($rs && $rs->num_rows > 0) {
    $rrw = $rs->fetch_assoc();
    $classId = $rrw['classId'];
    $dbKey = $db;
    break;
  }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="img/logo/attnlg.jpg" rel="icon">
  <title>View Students</title>
  <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
  <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>

<body id="page-top">
<div id="wrapper">
  <?php include "Includes/sidebar.php";?>
  <div id="content-wrapper" class="d-flex flex-column">
    <div id="content">
      <?php include "Includes/topbar.php";?>

      <div class="container-fluid" id="container-wrapper">
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
          <h1 class="h3 mb-0 text-gray-800">All Students in (<?php echo $rrw['className'];?>) Class</h1>
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active">All Students</li>
          </ol>
        </div>

        <div class="row">
          <div class="col-lg-12">
            <div class="card mb-4">
              <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">All Students In Class</h6>
              </div>
              <div class="table-responsive p-3">
                <table class="table align-items-center table-flush table-hover" id="dataTableHover">
                  <thead class="thead-light">
                    <tr>
                      <th>#</th>
                      <th>First Name</th>
                      <th>Last Name</th>
                      <th>Admission No</th>
                      <th>Class</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($classId && $dbKey) {
                      $query = "SELECT tblstudents.Id, tblclass.className, tblstudents.firstName,
                                tblstudents.lastName, tblstudents.admissionNumber
                                FROM tblstudents
                                INNER JOIN tblclass ON tblclass.Id = tblstudents.classId
                                WHERE tblstudents.classId = '$classId'";
                      $rs = $conn[$dbKey]->query($query);
                      $sn = 0;
                      if ($rs && $rs->num_rows > 0) {
                        while ($rows = $rs->fetch_assoc()) {
                          $sn++;
                          echo "
                            <tr>
                              <td>".$sn."</td>
                              <td>".$rows['firstName']."</td>
                              <td>".$rows['lastName']."</td>
                              <td>".$rows['admissionNumber']."</td>
                              <td>".$rows['className']."</td>
                            </tr>";
                        }
                      } else {
                        echo "<tr><td colspan='5' class='text-center'>No Record Found!</td></tr>";
                      }
                    } else {
                      echo "<tr><td colspan='5' class='text-center'>No class found for this teacher!</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div>
      <?php include "Includes/footer.php";?>
    </div>
  </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="js/ruang-admin.min.js"></script>
<script src="../vendor/datatables/jquery.dataTables.min.js"></script>
<script src="../vendor/datatables/dataTables.bootstrap4.min.js"></script>
<script>
  $(document).ready(function () {
    $('#dataTableHover').DataTable();
  });
</script>
</body>
</html>
