<?php
session_start();
include '../Includes/session.php';

$databases = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];
$allAttendance = [];
$filterDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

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

// ----------- FETCH ATTENDANCE -------------------
foreach ($databases as $dbKey) {
    $query = "SELECT ta.teacher_id, ta.status, ta.dateTaken, ta.timestampTaken, t.firstName, t.lastName, c.className
              FROM teacher_attendance ta
              JOIN tblclassteacher t ON ta.teacher_id = t.Id
              JOIN tblclass c ON t.classId = c.Id
              WHERE ta.dateTaken = ?";
    
    if ($stmt = $conn[$dbKey]->prepare($query)) {
        $stmt->bind_param("s", $filterDate);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $row['dbKey'] = $dbKey;
            $allAttendance[] = $row;
        }
        $stmt->close();
    }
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
function printPage() {
    // Print only the table
    var tableContent = document.getElementById("attendanceTable").outerHTML;
    var originalContent = document.body.innerHTML;
    document.body.innerHTML = tableContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}
</script>

<title>View Teacher Attendance</title>
<style>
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
                    <h3>View Teacher Attendance</h3>

                    <form method="get" class="mb-3 form-inline">
                        <label class="mr-2">Select Date:</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($filterDate); ?>" class="form-control mr-2" style="width:200px;">
                        <button type="submit" class="btn btn-primary mr-2">Filter</button>
                        <button type="button" onclick="printPage()" class="btn btn-secondary mr-2">Print</button>
                        <a href="index.php" class="btn btn-info">Back to Dashboard</a>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="attendanceTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>S.N</th>
                                    <th>First Name</th>
                                    <th>Last Name</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Time Taken</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $sn=1; foreach ($allAttendance as $att): ?>
                                    <tr>
                                        <td><?= $sn++; ?></td>
                                        <td><?= htmlspecialchars($att['firstName']); ?></td>
                                        <td><?= htmlspecialchars($att['lastName']); ?></td>
                                        <td><?= htmlspecialchars($att['className']); ?></td>
                                        <td style="color:<?= $att['status']=='Present'?'green':'red' ?>; font-weight:bold;">
                                            <?= htmlspecialchars($att['status']); ?>
                                        </td>
                                        <td><?= htmlspecialchars($att['dateTaken']); ?></td>
                                        <td><?= htmlspecialchars($att['timestampTaken']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if(count($allAttendance) == 0): ?>
                                    <tr><td colspan="7" class="text-center text-danger">No attendance records found!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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
