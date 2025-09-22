<?php
error_reporting(E_ALL);
include '../Includes/dbcon.php';
include '../Includes/session.php';

$statusMsg = "";

// Combine classes from multiple databases
$allClasses = [];
$databases = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

foreach ($databases as $dbKey) {
    $query = "SELECT c.* FROM tblclass c";
    $result = $conn[$dbKey]->query($query);
    while ($row = $result->fetch_assoc()) {
        $row['dbKey'] = $dbKey;
        $allClasses[] = $row;
    }
}

//------------------------SAVE--------------------------------------------------
if (isset($_POST['save'])) {
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $email = trim($_POST['emailAddress']);
    $phone = trim($_POST['phoneNo']);
    $classId = $_POST['classId'];
    $password = $_POST['password'];
    $dateCreated = date("Y-m-d");
    $dbKey = $_POST['dbKey'];
    $classArmId = 1; // Default to 1 to prevent NOT NULL error

    // Form validation
    if (!preg_match("/^[0-9]{1,10}$/", $phone)) {
        $statusMsg = "<div class='alert alert-danger'>Phone number must be max 10 digits!</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $statusMsg = "<div class='alert alert-danger'>Invalid email address!</div>";
    } elseif (!isset($conn[$dbKey])) {
        $statusMsg = "<div class='alert alert-danger'>Invalid database selection!</div>";
    } else {
        $selectedConn = $conn[$dbKey];

        // Check duplicate email
        $stmt = $selectedConn->prepare("SELECT * FROM tblclassteacher WHERE emailAddress = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $statusMsg = "<div class='alert alert-danger'>Email already exists!</div>";
        } else {
            // Insert
            $stmt = $selectedConn->prepare("INSERT INTO tblclassteacher(firstName,lastName,emailAddress,password,phoneNo,classId,classArmId,dateCreated) VALUES(?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssiis", $firstName, $lastName, $email, $password, $phone, $classId, $classArmId, $dateCreated);

            if ($stmt->execute()) {
                $statusMsg = "<div class='alert alert-success'>Created Successfully!</div>";
            } else {
                $statusMsg = "<div class='alert alert-danger'>Error: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
    }
}

//--------------------------------EDIT-------------------------------------------------------------
if (isset($_GET['Id']) && isset($_GET['action']) && $_GET['action'] == "edit") {
    $Id = $_GET['Id'];
    $dbKey = $_GET['dbKey'];

    if (isset($conn[$dbKey])) {
        $stmt = $conn[$dbKey]->prepare("SELECT * FROM tblclassteacher WHERE Id = ?");
        $stmt->bind_param("i", $Id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if (isset($_POST['update'])) {
            $firstName = trim($_POST['firstName']);
            $lastName = trim($_POST['lastName']);
            $email = trim($_POST['emailAddress']);
            $phone = trim($_POST['phoneNo']);
            $classId = $_POST['classId'];

            if (!preg_match("/^[0-9]{1,10}$/", $phone)) {
                $statusMsg = "<div class='alert alert-danger'>Phone number must be max 10 digits!</div>";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $statusMsg = "<div class='alert alert-danger'>Invalid email address!</div>";
            } else {
                $stmt = $conn[$dbKey]->prepare("UPDATE tblclassteacher SET firstName=?, lastName=?, emailAddress=?, phoneNo=?, classId=? WHERE Id=?");
                $stmt->bind_param("ssssii", $firstName, $lastName, $email, $phone, $classId, $Id);
                if ($stmt->execute()) {
                    header("Location: createClassTeacher.php");
                    exit();
                } else {
                    $statusMsg = "<div class='alert alert-danger'>Error: " . $stmt->error . "</div>";
                }
                $stmt->close();
            }
        }
    } else {
        $statusMsg = "<div class='alert alert-danger'>Invalid database selection.</div>";
    }
}

//--------------------------------DELETE------------------------------------------------------------------
if (isset($_GET['Id']) && isset($_GET['action']) && $_GET['action'] == "delete") {
    $Id = $_GET['Id'];
    $dbKey = $_GET['dbKey'];

    if (isset($conn[$dbKey])) {
        $selectedConn = $conn[$dbKey];
        $stmt = $selectedConn->prepare("DELETE FROM tblclassteacher WHERE Id=?");
        $stmt->bind_param("i", $Id);
        if ($stmt->execute()) {
            header("Location: createClassTeacher.php");
            exit();
        } else {
            $statusMsg = "<div class='alert alert-danger'>Error deleting: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        $statusMsg = "<div class='alert alert-danger'>Invalid database selection.</div>";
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
<script>
function updateDbKey() {
    var classIdSelect = document.getElementById("classId");
    var selectedOption = classIdSelect.options[classIdSelect.selectedIndex];
    var dbKey = selectedOption.getAttribute("data-dbkey");
    document.getElementById("dbKey").value = dbKey;
}
</script>
</head>
<body id="page-top">
<div id="wrapper">
<?php include "Includes/sidebar.php"; ?>
<div id="content-wrapper" class="d-flex flex-column">
<div id="content">
<?php include "Includes/topbar.php"; ?>

<div class="container-fluid" id="container-wrapper">
<h1 class="h3 mb-4 text-gray-800">Create Class Teachers</h1>
<div class="card mb-4">
<div class="card-header"><h6>Create Class Teachers</h6><?php echo $statusMsg; ?></div>
<div class="card-body">
<form method="post">
<div class="form-group row">
<div class="col-xl-6">
<label>First Name<span class="text-danger">*</span></label>
<input type="text" class="form-control" name="firstName" required value="<?php echo isset($row['firstName'])?$row['firstName']:''; ?>">
</div>
<div class="col-xl-6">
<label>Last Name<span class="text-danger">*</span></label>
<input type="text" class="form-control" name="lastName" required value="<?php echo isset($row['lastName'])?$row['lastName']:''; ?>">
</div>
</div>
<div class="form-group row">
<div class="col-xl-6">
<label>Email<span class="text-danger">*</span></label>
<input type="email" class="form-control" name="emailAddress" required value="<?php echo isset($row['emailAddress'])?$row['emailAddress']:''; ?>">
</div>
<div class="col-xl-6">
<label>Phone<span class="text-danger">*</span></label>
<input type="text" class="form-control" name="phoneNo" required value="<?php echo isset($row['phoneNo'])?$row['phoneNo']:''; ?>">
</div>
<div class="col-xl-6">
<label>Password<span class="text-danger">*</span></label>
<input type="password" class="form-control" name="password" required value="<?php echo isset($row['password'])?$row['password']:''; ?>">
</div>
</div>
<div class="form-group">
<label>Select Class<span class="text-danger">*</span></label>
<select class="form-control" name="classId" id="classId" onchange="updateDbKey()" required>
<option value="">--Select Class--</option>
<?php
foreach($allClasses as $class) {
    echo '<option value="'.$class['Id'].'" data-dbkey="'.$class['dbKey'].'">'.$class['className'].'</option>';
}
?>
</select>
<input type="hidden" name="dbKey" id="dbKey">
</div>
<button type="submit" name="<?php echo isset($row)?'update':'save'; ?>" class="btn btn-primary"><?php echo isset($row)?'Update':'Save'; ?></button>
</form>
</div>
</div>

<!-- Display all class teachers -->
<div class="card mb-4">
<div class="card-header"><h6>All Class Teachers</h6></div>
<div class="table-responsive p-3">
<table class="table table-hover">
<thead>
<tr>
<th>#</th>
<th>First Name</th>
<th>Last Name</th>
<th>Email</th>
<th>Phone</th>
<th>Class</th>
<th>Edit</th>
<th>Delete</th>
</tr>
</thead>
<tbody>
<?php
$sn=0;
foreach($databases as $dbKey){
    $query = "SELECT t.Id,t.firstName,t.lastName,t.emailAddress,t.phoneNo,c.className FROM tblclassteacher t INNER JOIN tblclass c ON t.classId=c.Id";
    $result = $conn[$dbKey]->query($query);
    while($r = $result->fetch_assoc()){
        $sn++;
        echo "<tr>
        <td>{$sn}</td>
        <td>{$r['firstName']}</td>
        <td>{$r['lastName']}</td>
        <td>{$r['emailAddress']}</td>
        <td>{$r['phoneNo']}</td>
        <td>{$r['className']} <span class='badge badge-info'>{$dbKey}</span></td>
        <td><a href='?action=edit&Id={$r['Id']}&dbKey={$dbKey}' class='btn btn-sm btn-warning'>Edit</a></td>
        <td><a href='?action=delete&Id={$r['Id']}&dbKey={$dbKey}' onclick='return confirm(\"Delete this teacher?\");' class='btn btn-sm btn-danger'>Delete</a></td>
        </tr>";
    }
}
if($sn===0){
    echo "<tr><td colspan='8' class='text-center'>No records found!</td></tr>";
}
?>
</tbody>
</table>
</div>
</div>

</div>
<?php include "Includes/footer.php"; ?>
</div>
</div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="js/ruang-admin.min.js"></script>
</body>
</html>
