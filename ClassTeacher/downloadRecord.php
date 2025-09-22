<?php
// Include database connection
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Define current date
$dateTaken = date("Y-m-d");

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

// Find class ID and class name from teacher email
$classId = null;
$className = '';
$dbKeyForAttendance = null;

foreach ($dbs as $dbKey) {
    $stmt = $conn[$dbKey]->prepare("SELECT tblclass.className, tblclassteacher.classId 
                                    FROM tblclassteacher
                                    INNER JOIN tblclass ON tblclass.Id = tblclassteacher.classId
                                    WHERE tblclassteacher.emailAddress = ?");
    $stmt->bind_param("s", $_SESSION['emailAddress']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $rrw = $result->fetch_assoc();
        $classId = $rrw['classId'];
        $className = $rrw['className'];
        $dbKeyForAttendance = $dbKey;
        break;
    }
    $stmt->close();
}

if ($classId === null) {
    die("Class ID not found for the given email.");
}

// Retrieve today's attendance records
$stmt = $conn[$dbKeyForAttendance]->prepare("SELECT tblattendance.Id, tblattendance.status, tblattendance.dateTimeTaken, 
                                             tblclass.className, tblstudents.firstName, tblstudents.lastName, 
                                             tblstudents.admissionNumber
                                             FROM tblattendance
                                             INNER JOIN tblclass ON tblclass.Id = tblattendance.classId
                                             INNER JOIN tblstudents ON tblstudents.admissionNumber = tblattendance.admissionNo
                                             WHERE tblattendance.dateTimeTaken = ? AND tblattendance.classId = ?");
$stmt->bind_param("si", $dateTaken, $classId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die("Query failed: " . $conn[$dbKeyForAttendance]->error);
}

// Set headers to download as Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"attendance_{$className}_{$dateTaken}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

// Table structure
echo "<table border='1'>";
echo "<tr>
        <th>#</th>
        <th>First Name</th>
        <th>Last Name</th>
        <th>Admission No</th>
        <th>Class</th>
        <th>Status</th>
        <th>Date</th>
      </tr>";

// Output data rows
$sn = 0;
while ($row = $result->fetch_assoc()) {
    $sn++;
    $status = $row['status'] == '1' ? "Present" : "Absent";
    echo "<tr>
            <td>{$sn}</td>
            <td>{$row['firstName']}</td>
            <td>{$row['lastName']}</td>
            <td>{$row['admissionNumber']}</td>
            <td>{$row['className']}</td>
            <td>{$status}</td>
            <td>{$row['dateTimeTaken']}</td>
          </tr>";
}

echo "</table>";

// Close all connections
foreach ($conn as $c) {
    $c->close();
}
?>
