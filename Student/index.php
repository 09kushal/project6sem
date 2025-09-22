<?php
// Enable error reporting for debugging purposes
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Database connection variables
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;
$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

// Initialize database connections
$conn = [];
foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed for $db: " . $conn[$db]->connect_error);
    }
}

$studentData = [];       // Student info
$classTeacherName = "";  // Teacher name
$className = "";         // Class name
$admissionNumber = $_SESSION['admissionNumber'] ?? null;

if ($admissionNumber) {
    foreach ($dbs as $dbKey) {
        // Fetch student data
        $query = "SELECT tblstudents.firstName, tblstudents.lastName, 
                         tblstudents.admissionNumber, tblstudents.classId, tblstudents.dateCreated, 
                         tblclass.className 
                  FROM tblstudents 
                  JOIN tblclass ON tblstudents.classId = tblclass.Id 
                  WHERE tblstudents.admissionNumber = '$admissionNumber'";

        $result = $conn[$dbKey]->query($query);

        if ($result && $result->num_rows > 0) {
            $studentData = $result->fetch_assoc();
            $className = $studentData['className'];

            // Save DB in session for later use
            $_SESSION['db'] = $dbKey;

            // Fetch class teacher
            $classId = $studentData['classId'];
            $teacherQuery = "SELECT firstName, lastName FROM tblclassteacher WHERE classId = '$classId' LIMIT 1";
            $teacherResult = $conn[$dbKey]->query($teacherQuery);
            if ($teacherResult && $teacherResult->num_rows > 0) {
                $teacherData = $teacherResult->fetch_assoc();
                $classTeacherName = $teacherData['firstName'] . ' ' . $teacherData['lastName'];
            }
            break; // Stop after finding the student
        }
    }
} else {
    // Default data if session admission number not found
    $studentData = [
        'firstName' => 'Guest',
        'lastName' => '',
        'admissionNumber' => 'N/A',
        'classId' => 0,
        'dateCreated' => 'N/A'
    ];
    $className = 'N/A';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link href="img/logo/attnlg.jpg" rel="icon">
  <title>Student Dashboard</title>
  <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>
<body id="page-top">
  <div id="wrapper">
    <?php include "Includes/sidebar.php"; ?>
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <?php include "Includes/topbar.php"; ?>

        <div class="container-fluid" id="container-wrapper">
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">Student Dashboard</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </div>

          <div class="row mb-3">
            <!-- Student Info -->
            <div class="col-xl-4 col-md-6 mb-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Student Name</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?php echo $studentData['firstName'] . ' ' . $studentData['lastName']; ?>
                      </div>
                    </div>
                    <div class="col-auto">
                      <i class="fas fa-user fa-2x text-primary"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Admission Number -->
            <div class="col-xl-4 col-md-6 mb-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Admission Number</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?php echo $studentData['admissionNumber']; ?>
                      </div>
                    </div>
                    <div class="col-auto">
                      <i class="fas fa-id-card fa-2x text-info"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Class -->
            <div class="col-xl-4 col-md-6 mb-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Class</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $className; ?></div>
                    </div>
                    <div class="col-auto">
                      <i class="fas fa-chalkboard fa-2x text-warning"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Class Teacher -->
            <div class="col-xl-4 col-md-6 mb-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Class Teacher</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $classTeacherName; ?></div>
                    </div>
                    <div class="col-auto">
                      <i class="fas fa-user-tie fa-2x text-success"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Date Created -->
            <div class="col-xl-4 col-md-6 mb-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Date Created</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $studentData['dateCreated']; ?></div>
                    </div>
                    <div class="col-auto">
                      <i class="fas fa-calendar-alt fa-2x text-success"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>

        <?php include 'Includes/footer.php'; ?>
      </div>
    </div>
  </div>

  <!-- Scroll to top -->
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>

  <script src="../vendor/jquery/jquery.min.js"></script>
  <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
</body>
</html>
