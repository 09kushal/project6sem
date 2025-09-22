<?php 
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Check session
if (!isset($_SESSION['emailAddress'])) {
    die("Session variable 'emailAddress' is not set. Please log in.");
}

// Database connections
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;
$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

$conn = [];
foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed for $db: " . $conn[$db]->connect_error);
    }
}

$statusMsg = "";

// Get teacher's class info and corresponding database
$rrw = ['className' => ''];
$classId = null;
$dbKey = null;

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

$dateTaken = date("Y-m-d");

// Insert attendance for the day if not exists
if ($classId && $dbKey) {
    $query = "SELECT * FROM tblattendance WHERE classId = '$classId' AND dateTimeTaken='$dateTaken'";
    $qurty = $conn[$dbKey]->query($query);

    if ($qurty->num_rows == 0) {
        $query = "SELECT * FROM tblstudents WHERE classId = '$classId'";
        $qus = $conn[$dbKey]->query($query);
        while ($ros = $qus->fetch_assoc()) {
            $query = "INSERT INTO tblattendance(admissionNo, classId, status, dateTimeTaken) 
                      VALUES('".$ros['admissionNumber']."', '$classId', '0', '$dateTaken')";
            $conn[$dbKey]->query($query);
        }
    }

    // Save attendance
    if (isset($_POST['save'])) {
        $admissionNo = $_POST['admissionNo'];
        $check = $_POST['check'];
        $N = count($admissionNo);

        $query = "SELECT * FROM tblattendance WHERE classId = '$classId' AND dateTimeTaken='$dateTaken' AND status = '1'";
        $qurty = $conn[$dbKey]->query($query);

        if ($qurty->num_rows > 0) {
            $statusMsg = "<div class='alert alert-danger' style='margin-right:700px;'>Attendance has been taken for today!</div>";
        } else {
            for ($i = 0; $i < $N; $i++) {
                if (isset($check[$i])) {
                    $query = "UPDATE tblattendance SET status='1' WHERE admissionNo = '".$check[$i]."'";
                    $conn[$dbKey]->query($query);
                    $statusMsg = "<div class='alert alert-success' style='margin-right:700px;'>Attendance Taken Successfully!</div>";
                }
            }
        }
    }
}

// View attendance for a selected date
if (isset($_POST['view']) && $classId && $dbKey) {
    $dateTaken = $_POST['dateTaken'];
    $query = "SELECT tblattendance.Id, tblattendance.status, tblattendance.dateTimeTaken, tblclass.className,
              tblstudents.firstName, tblstudents.lastName, tblstudents.admissionNumber
              FROM tblattendance
              INNER JOIN tblclass ON tblclass.Id = tblattendance.classId
              INNER JOIN tblstudents ON tblstudents.admissionNumber = tblattendance.admissionNo
              WHERE tblattendance.dateTimeTaken = '$dateTaken' AND tblattendance.classId = '$classId'";
    $rs = $conn[$dbKey]->query($query);

    if (!$rs) {
        die("Query failed: " . $conn[$dbKey]->error);
    }

    $attendanceRecords = $rs->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="img/logo/attnlg.jpg" rel="icon">
  <title>View Attendance</title>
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
          <h1 class="h3 mb-0 text-gray-800">View Class Attendance</h1>
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active">View Class Attendance</li>
          </ol>
        </div>

        <div class="row">
          <div class="col-lg-12">
            <div class="card mb-4">
              <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">View Class Attendance</h6>
                <?php echo $statusMsg ?? ''; ?>
              </div>
              <div class="card-body">
                <form method="post">
                  <div class="form-group row mb-3">
                    <div class="col-xl-6">
                      <label class="form-control-label">Select Date<span class="text-danger ml-2">*</span></label>
                      <input type="date" class="form-control" name="dateTaken" required>
                    </div>
                  </div>
                  <button type="submit" name="view" class="btn btn-primary">View Attendance</button>
                </form>
              </div>
            </div>

            <div class="card mb-4">
              <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Class Attendance</h6>
              </div>
              <div class="table-responsive p-3">
                <table class="table table-hover" id="dataTableHover">
                  <thead class="thead-light">
                    <tr>
                      <th>#</th>
                      <th>First Name</th>
                      <th>Last Name</th>
                      <th>Admission No</th>
                      <th>Class</th>
                      <th>Status</th>
                      <th>Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if (isset($attendanceRecords) && count($attendanceRecords) > 0) {
                        $sn = 0;
                        foreach ($attendanceRecords as $record) {
                            $sn++;
                            $status = $record['status'] == '1' ? "Present" : "Absent";
                            $color = $record['status'] == '1' ? "#00FF00" : "#FF0000";
                            echo "<tr>
                                    <td>{$sn}</td>
                                    <td>{$record['firstName']}</td>
                                    <td>{$record['lastName']}</td>
                                    <td>{$record['admissionNumber']}</td>
                                    <td>{$record['className']}</td>
                                    <td style='background-color:{$color}'>{$status}</td>
                                    <td>{$record['dateTimeTaken']}</td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7' class='text-center text-danger'>No Record Found!</td></tr>";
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
