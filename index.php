<?php
include 'Includes/dbcon.php';
session_start();

// Define the database connection variables
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306;

// Define the databases
$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];
$conn = [];

// Create database connections
foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed: " . $conn[$db]->connect_error);
    }
}

$errorMsg = "";

if (isset($_POST['login'])) {
    $userType = $_POST['userType'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Login logic for all user types
    if ($userType == "Administrator") {
        foreach ($dbs as $db) {
            $dbConnection = $conn[$db];
            $query = $dbConnection->prepare("SELECT * FROM tbladmin WHERE emailAddress = ?");
            if ($query) {
                $query->bind_param("s", $username);
                $query->execute();
                $result = $query->get_result();
                if ($result->num_rows > 0) {
                    $rows = $result->fetch_assoc();
                    if ($password === $rows['password']) {
                        $_SESSION['userId'] = $rows['Id'];
                        $_SESSION['firstName'] = $rows['firstName'];
                        $_SESSION['lastName'] = $rows['lastName'];
                        $_SESSION['emailAddress'] = $rows['emailAddress'];
                        echo "<script>window.location='Admin/index.php'</script>";
                        exit;
                    } else {
                        $errorMsg = "Invalid Username/Password!";
                    }
                }
                $query->close();
            }
        }
    } else if ($userType == "ClassTeacher") {
        foreach ($dbs as $db) {
            $dbConnection = $conn[$db];
            $query = $dbConnection->prepare("SELECT * FROM tblclassteacher WHERE emailAddress = ?");
            if ($query) {
                $query->bind_param("s", $username);
                $query->execute();
                $result = $query->get_result();
                if ($result->num_rows > 0) {
                    $rows = $result->fetch_assoc();
                    if ($password === $rows['password']) {
                        $_SESSION['userId'] = $rows['Id'];
                        $_SESSION['firstName'] = $rows['firstName'];
                        $_SESSION['lastName'] = $rows['lastName'];
                        $_SESSION['emailAddress'] = $rows['emailAddress'];
                        echo "<script>window.location='ClassTeacher/index.php'</script>";
                        exit;
                    } else {
                        $errorMsg = "Invalid Username/Password!";
                    }
                }
                $query->close();
            }
        }
    } else if ($userType == "Student") {
        foreach ($dbs as $db) {
            $dbConnection = $conn[$db];
            $query = $dbConnection->prepare("SELECT * FROM tblstudents WHERE admissionNumber = ?");
            if ($query) {
                $query->bind_param("s", $username);
                $query->execute();
                $result = $query->get_result();
                if ($result->num_rows > 0) {
                    $rows = $result->fetch_assoc();
                    if ($password === $rows['password']) {
                        $_SESSION['userId'] = $rows['Id'];
                        $_SESSION['firstName'] = $rows['firstName'];
                        $_SESSION['lastName'] = $rows['lastName'];
                        $_SESSION['admissionNumber'] = $rows['admissionNumber'];
                        echo "<script>window.location='Student/index.php'</script>";
                        exit;
                    } else {
                        $errorMsg = "Invalid Username/Password!";
                    }
                }
                $query->close();
            }
        }
    } else {
        $errorMsg = "Invalid User Role!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SAS - Login</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/ruang-admin.min.css" rel="stylesheet">
    <style>
    body {
        background: #333a56;
        min-height: 100vh;
        margin: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .login-card {
        background: #ffffff; /* White login box */
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.2); /* Subtle shadow */
        padding: 30px;
        width: 100%;
        max-width: 400px;
        animation: fadeIn 0.8s ease forwards;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .login-card:hover {
        transform: translateY(-5px); /* Slight lift on hover */
        box-shadow: 0 12px 30px rgba(0,0,0,0.25); /* Stronger shadow on hover */
    }

    @keyframes fadeIn {
        0% { opacity: 0; transform: translateY(-20px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .input-group-text {
        cursor: pointer;
    }

    .btn-success {
        background-color: #2575fc; /* Original button color */
        border: none;
        transition: all 0.3s ease; /* Smooth transition */
    }

    .btn-success:hover {
        background-color: #6a11cb; /* Change color on hover */
        transform: scale(1.05); /* Slight pop effect */
    }

    h5, .user select, .user input {
        font-size: 0.95rem;
    }

    @media(max-width:576px){
        .btn-block { font-size:1rem; padding:10px; }
        .login-card { margin: 20px; padding: 20px; }
    }
    </style>
</head>
<body>
<div class="d-flex justify-content-center align-items-center" style="min-height:100vh;">
    <div class="card shadow-sm login-card">
        <div class="card-body p-4">
            <h5 class="text-center mb-4">STUDENT ATTENDANCE SYSTEM</h5>
            <div class="text-center mb-4">
                <img src="img/logo/attnlg.jpg" style="width:100px;height:100px">
            </div>

            <?php if($errorMsg) { ?>
                <div class="alert alert-danger text-center"><?php echo $errorMsg; ?></div>
            <?php } ?>

            <form method="POST" class="user">
                <div class="form-group">
                    <select required name="userType" class="form-control mb-3">
                        <option value="">--Select User Role--</option>
                        <option value="Administrator">Administrator</option>
                        <option value="ClassTeacher">ClassTeacher</option>
                        <option value="Student">Student</option>
                    </select>
                </div>
                <div class="form-group">
                    <input type="text" class="form-control" name="username" placeholder="Email / Admission No" required>
                </div>
                <div class="form-group input-group">
                    <input type="password" class="form-control" name="password" placeholder="Enter Password" id="password" required>
                    <div class="input-group-append">
                        <span class="input-group-text" onclick="togglePassword()"><i class="fas fa-eye"></i></span>
                    </div>
                </div>
                <input type="submit" name="login" class="btn btn-success btn-block" value="Login">
            </form>
        </div>
    </div>
</div>

<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="vendor/jquery-easing/jquery.easing.min.js"></script>
<script>
    function togglePassword() {
        let pw = document.getElementById("password");
        pw.type = pw.type === "password" ? "text" : "password";
    }
</script>
</body>
</html>
