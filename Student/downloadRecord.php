<?php 
// Enable error reporting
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

// Get student's admission number from session
$admissionNumber = $_SESSION['admissionNumber'] ?? null;

if ($admissionNumber) {
    $filename = "Student_Attendance_Today";
    $dateTaken = date("Y-m-d");
    $cnt = 1;
    $foundRecords = false;

    // Prepare to output Excel file
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=".$filename."-report.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo '<table border="1">
            <thead>
                <tr>
                    <th>#</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Admission No</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>';

    // Fetch attendance for today from all databases
    foreach ($dbs as $dbKey) {
        $query = "SELECT tblattendance.Id, tblattendance.status, tblattendance.dateTimeTaken, tblclass.className,
                         tblstudents.firstName, tblstudents.lastName, tblstudents.admissionNumber
                  FROM tblattendance
                  INNER JOIN tblclass ON tblclass.Id = tblattendance.classId
                  INNER JOIN tblstudents ON tblstudents.admissionNumber = tblattendance.admissionNo
                  WHERE tblattendance.dateTimeTaken = '$dateTaken' 
                    AND tblstudents.admissionNumber = '$admissionNumber'";
        
        $ret = $conn[$dbKey]->query($query);
        
        if ($ret && $ret->num_rows > 0) {
            $foundRecords = true;

            while ($row = $ret->fetch_assoc()) {
                $status = $row['status'] == '1' ? "Present" : "Absent";

                echo '<tr>
                        <td>'.$cnt.'</td>
                        <td>'.$row['firstName'].'</td>
                        <td>'.$row['lastName'].'</td>
                        <td>'.$row['admissionNumber'].'</td>
                        <td>'.$row['className'].'</td>
                        <td>'.$status.'</td>
                        <td>'.$row['dateTimeTaken'].'</td>
                      </tr>';
                $cnt++;
            }
            break; // Stop after finding records in one database
        }
    }

    echo '</table>';

    if (!$foundRecords) {
        echo "<tr><td colspan='7' class='text-center text-danger'>No attendance records found for today.</td></tr>";
    }
} else {
    echo "Admission number not found in session.";
}
?>
