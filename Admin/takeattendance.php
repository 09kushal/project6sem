<?php
session_start();
include '../Includes/session.php';

$statusMsg = "";
$databases = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

// ----------- CREATE DATABASE CONNECTIONS -----------------
$conn = [];
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;

foreach ($databases as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed for $db: " . $conn[$db]->connect_error);
    }
}

// ---------------- FETCH TEACHERS PER DATABASE -------------------
$allTeachers = [];
foreach ($databases as $dbKey) {
    $query = "SELECT t.Id, t.firstName, t.lastName, c.className 
              FROM tblclassteacher t 
              JOIN tblclass c ON t.classId = c.Id";
    $result = $conn[$dbKey]->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['dbKey'] = $dbKey;
            $allTeachers[$dbKey][] = $row;
        }
    }
}

// ---------------- SAVE ATTENDANCE -------------------
if (isset($_POST['save'])) {
    $dateTaken = $_POST['dateTaken'];
    $timestamp = date("Y-m-d H:i:s");

    foreach ($databases as $dbKey) {
        if (isset($_POST['attendance'][$dbKey]) && is_array($_POST['attendance'][$dbKey])) {
            $selectedConn = $conn[$dbKey];

            foreach ($_POST['attendance'][$dbKey] as $teacherId => $status) {
                $stmt = $selectedConn->prepare(
                    "INSERT INTO teacher_attendance (teacher_id, status, dateTaken, timestampTaken) 
                     VALUES (?, ?, ?, ?) 
                     ON DUPLICATE KEY UPDATE status = VALUES(status), timestampTaken = VALUES(timestampTaken)"
                );
                if (!$stmt) die("Prepare failed in $dbKey: " . $selectedConn->error);

                $stmt->bind_param("isss", $teacherId, $status, $dateTaken, $timestamp);
                if (!$stmt->execute()) die("Execute failed in $dbKey: " . $stmt->error);
                $stmt->close();
            }
        }
    }

    $statusMsg = "<div class='alert alert-success' id='statusMsg'>Attendance Saved Successfully!</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<link href="img/logo/attnlg.jpg" rel="icon">
<?php include 'includes/title.php'; ?>
<link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
<link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="css/ruang-admin.min.css" rel="stylesheet">

<script src="../vendor/jquery/jquery.min.js"></script>
<script>
  $(document).ready(function(){
    setTimeout(function(){ $('#statusMsg').fadeOut('slow'); }, 5000);
  });
</script>

<title>Take Teacher Attendance</title>
<style>
/* Optional custom styling to make table responsive inside ruang-admin */
.attendance-card {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}
.attendance-card h3 {
    margin-bottom: 20px;
    font-weight: 600;
}
.table th, .table td {
    vertical-align: middle !important;
}
</style>
</head>

<body id="page-top">
<div id="wrapper">
    <?php include "Includes/sidebar.php"; ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include "Includes/topbar.php"; ?>

            <div class="container-fluid">
                <div class="attendance-card">
                    <h3>Take Teacher Attendance</h3>
                    <?php if ($statusMsg) echo $statusMsg; ?>

                    <form method="post">
                        <div class="form-group mb-3">
                            <label for="dateTaken">Select Date:</label>
                            <input type="date" class="form-control" name="dateTaken" id="dateTaken" value="<?= date('Y-m-d'); ?>" required>
                        </div>

                        <?php foreach ($allTeachers as $dbKey => $teachers): ?>
                            <h5 class="mt-3">Class <?= str_replace('sas_', '', $dbKey); ?></h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>First Name</th>
                                            <th>Last Name</th>
                                            <th>Class</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $sn=1; foreach ($teachers as $teacher): ?>
                                        <tr>
                                            <td><?= $sn++; ?></td>
                                            <td><?= htmlspecialchars($teacher['firstName']); ?></td>
                                            <td><?= htmlspecialchars($teacher['lastName']); ?></td>
                                            <td><?= htmlspecialchars($teacher['className']); ?></td>
                                            <td>
                                                <select name="attendance[<?= $dbKey; ?>][<?= $teacher['Id']; ?>]" class="form-control" required>
                                                    <option value="Present">Present</option>
                                                    <option value="Absent">Absent</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>

                        <button type="submit" name="save" class="btn btn-primary">Save Attendance</button>
                        <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
                    </form>
                </div>
            </div>
            <!-- /.container-fluid -->

        </div>
        <?php include "Includes/footer.php"; ?>
    </div>
</div>

<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
</body>
</html>
