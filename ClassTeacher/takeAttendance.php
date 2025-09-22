<?php 
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../Includes/dbcon.php';
include '../Includes/session.php';

// Check if the teacher is logged in
if (!isset($_SESSION['emailAddress'])) {
    header("Location: ../login.php");
    exit();
}

// Database config
$host = 'localhost';
$port = 3306;
$user = 'root';
$pass = '';

// Define the databases
$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

// Open connections
$conn = [];
foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed to $db: " . $conn[$db]->connect_error);
    }
}

$statusMsg = "";

// Find class for teacher
$rrw = ['className' => ''];
$classId = null;
$classArmId = null;
$sessionTermId = 1; // Default sessionTermId
$dbKey = null;

foreach ($dbs as $db) {
    $query = "SELECT tblclass.className, tblclassteacher.classId, tblclassteacher.classArmId
              FROM tblclassteacher
              INNER JOIN tblclass ON tblclass.Id = tblclassteacher.classId
              WHERE tblclassteacher.emailAddress = '".$conn[$db]->real_escape_string($_SESSION['emailAddress'])."'";
    $rs = $conn[$db]->query($query);
    if ($rs && $rs->num_rows > 0) {
        $rrw = $rs->fetch_assoc();
        $classId = $rrw['classId'];
        $classArmId = $rrw['classArmId'];
        $dbKey = $db;
        break;
    }
}

if (!$dbKey) {
    die("No class found for this teacher");
}

$dateTaken = date("Y-m-d");

// Insert students into attendance table if not already done for today
$query = "SELECT * FROM tblattendance WHERE classId = '$classId' AND dateTimeTaken='$dateTaken'";
$qurty = $conn[$dbKey]->query($query);
if ($qurty->num_rows == 0) {
    $query = "SELECT * FROM tblstudents WHERE classId = '$classId'";
    $qus = $conn[$dbKey]->query($query);
    while ($ros = $qus->fetch_assoc()) {
        $insert = "INSERT INTO tblattendance(admissionNo, classId, classArmId, sessionTermId, status, dateTimeTaken) 
                   VALUES('".$ros['admissionNumber']."', '$classId', '$classArmId', '$sessionTermId', '0', '$dateTaken')";
        $conn[$dbKey]->query($insert);
    }
}

// Handle attendance saving
if (isset($_POST['save'])) {
    $admissionNo = $_POST['admissionNo'] ?? [];
    $check = $_POST['check'] ?? [];

    // Reset all to absent first
    $reset = "UPDATE tblattendance SET status='0' 
              WHERE classId='$classId' AND dateTimeTaken='$dateTaken'";
    $conn[$dbKey]->query($reset);

    // Update present students
    if (!empty($check)) {
        foreach ($check as $adm) {
            $adm = $conn[$dbKey]->real_escape_string($adm);
            $update = "UPDATE tblattendance 
                       SET status='1' 
                       WHERE admissionNo='$adm' 
                       AND classId='$classId' 
                       AND dateTimeTaken='$dateTaken'";
            $conn[$dbKey]->query($update);
        }
    }

    $statusMsg = "<div class='alert alert-success' style='margin-right:700px;'>Attendance saved successfully!</div>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="img/logo/attnlg.jpg" rel="icon">
  <title>Dashboard</title>
  <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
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
            <h1 class="h3 mb-0 text-gray-800">Take Attendance (Today's Date : <?php echo date("m-d-Y");?>)</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">All Student in Class</li>
            </ol>
          </div>

          <div class="row">
            <div class="col-lg-12">
              <form method="post">
                <div class="card mb-4">
                  <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">All Students in (<?php echo $rrw['className'];?>) Class</h6>
                    <h6 class="m-0 font-weight-bold text-danger">Note: <i>Click on the checkboxes besides each student to take attendance!</i></h6>
                  </div>
                  <div class="table-responsive p-3">
                    <?php echo $statusMsg; ?>
                    <table class="table align-items-center table-flush table-hover">
                      <thead class="thead-light">
                        <tr>
                          <th>#</th>
                          <th>First Name</th>
                          <th>Last Name</th>
                          <th>Admission No</th>
                          <th>Class</th>
                          <th>Check</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $query = "SELECT tblstudents.Id, tblstudents.admissionNumber, tblclass.className, tblclass.Id AS classId, 
                                           tblstudents.firstName, tblstudents.lastName
                                    FROM tblstudents
                                    INNER JOIN tblclass ON tblclass.Id = tblstudents.classId
                                    WHERE tblstudents.classId = '$classId'";
                          $rs = $conn[$dbKey]->query($query);
                          $sn = 0;
                          if ($rs && $rs->num_rows > 0) { 
                            while ($rows = $rs->fetch_assoc()) {
                              $sn++;

                              // check if student is already present
                              $chkQ = "SELECT status FROM tblattendance 
                                       WHERE admissionNo='".$rows['admissionNumber']."' 
                                       AND classId='$classId' 
                                       AND dateTimeTaken='$dateTaken'";
                              $chkR = $conn[$dbKey]->query($chkQ);
                              $isPresent = 0;
                              if ($chkR && $chkR->num_rows > 0) {
                                $chkRow = $chkR->fetch_assoc();
                                $isPresent = $chkRow['status'];
                              }

                              echo "
                              <tr>
                                <td>".$sn."</td>
                                <td>".$rows['firstName']."</td>
                                <td>".$rows['lastName']."</td>
                                <td>".$rows['admissionNumber']."</td>
                                <td>".$rows['className']."</td>
                                <td><input name='check[]' type='checkbox' value='".$rows['admissionNumber']."' ".($isPresent ? "checked" : "")."></td>
                              </tr>";
                              echo "<input name='admissionNo[]' value='".$rows['admissionNumber']."' type='hidden'>";
                            }
                          } else {
                            echo "
                              <tr>
                                <td colspan='6' class='text-center'>No Record Found!</td>
                              </tr>";
                          }
                        ?>
                      </tbody>
                    </table>
                    <br>
                    <button type="submit" name="save" class="btn btn-primary">Take Attendance</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <?php include "Includes/footer.php";?>
    </div>
  </div>

  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>

  <script src="../vendor/jquery/jquery.min.js"></script>
  <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
</body>
</html>
