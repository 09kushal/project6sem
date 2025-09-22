<?php
// ----------------- ERROR REPORTING -----------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../Includes/dbcon.php';
include '../Includes/session.php';

$statusMsg = "";

//------------------------SAVE--------------------------------------------------
if (isset($_POST['save'])) {
    $className = $_POST['className'];

    // Determine which database connection to use based on the class name
    switch ($className) {
        case '6':
            $dbConnection = $conn['sas_6'];
            break;
        case '7':
            $dbConnection = $conn['sas_seven'];
            break;
        case '8':
            $dbConnection = $conn['sas_eight'];
            break;
        case '9':
        case '10':
        case '11':
        case '12':
            $dbConnection = $conn['sas_other'];
            break;
        default:
            $dbConnection = $conn['sas_other'];
            break;
    }

    if ($dbConnection) {
        // Check if the class already exists
        $query = mysqli_query($dbConnection, "SELECT * FROM tblclass WHERE className ='$className'");
        $ret = mysqli_fetch_array($query);

        if ($ret > 0) {
            $statusMsg = "<div class='alert alert-danger' style='margin-right:700px;'>This Class Already Exists!</div>";
        } else {
            // Insert into the determined database
            $query = mysqli_query($dbConnection, "INSERT INTO tblclass(className) VALUES('$className')");

            if ($query) {
                $statusMsg = "<div class='alert alert-success'  style='margin-right:700px;'>Created Successfully!</div>";
            } else {
                $statusMsg = "<div class='alert alert-danger' style='margin-right:700px;'>An error Occurred: " . mysqli_error($dbConnection) . "</div>";
            }
        }
    } else {
        $statusMsg = "<div class='alert alert-danger'>Database connection not found!</div>";
    }
}

//--------------------EDIT------------------------------------------------------
if (isset($_GET['Id']) && isset($_GET['action']) && $_GET['action'] == "edit") {
    $Id = $_GET['Id'];
    $dbKey = $_GET['dbKey'] ?? 'sas_6';

    if (isset($conn[$dbKey])) {
        $dbConnection = $conn[$dbKey];
        $query = mysqli_query($dbConnection, "SELECT * FROM tblclass WHERE Id ='$Id'");
        $row = mysqli_fetch_array($query);
    } else {
        $row = null;
        echo "<div class='alert alert-danger'>Database connection not found for editing!</div>";
    }

    //------------UPDATE-----------------------------
    if (isset($_POST['update'])) {
        $className = $_POST['className'];

        switch ($className) {
            case '6':
                $dbConnection = $conn['sas_6'];
                break;
            case '7':
                $dbConnection = $conn['sas_seven'];
                break;
            case '8':
                $dbConnection = $conn['sas_eight'];
                break;
            case '9':
            case '10':
            case '11':
            case '12':
                $dbConnection = $conn['sas_other'];
                break;
            default:
                $dbConnection = $conn['sas_other'];
                break;
        }

        if ($dbConnection) {
            $query = mysqli_query($dbConnection, "UPDATE tblclass SET className='$className' WHERE Id='$Id'");

            if ($query) {
                echo "<script type='text/javascript'>window.location='createClass.php';</script>";
            } else {
                $statusMsg = "<div class='alert alert-danger'>An error Occurred: " . mysqli_error($dbConnection) . "</div>";
            }
        } else {
            $statusMsg = "<div class='alert alert-danger'>Database connection not found for update!</div>";
        }
    }
}

//------------------------DELETE------------------------------------------------
if (isset($_GET['Id']) && isset($_GET['action']) && $_GET['action'] == "delete" && isset($_GET['dbKey'])) {
    $Id = $_GET['Id'];
    $dbKey = $_GET['dbKey'];

    if (isset($conn[$dbKey])) {
        $dbConnection = $conn[$dbKey];
        $query = mysqli_query($dbConnection, "DELETE FROM tblclass WHERE Id='$Id'");

        if ($query) {
            echo "<script type='text/javascript'>
                    alert('Record deleted successfully');
                    window.location='createClass.php';
                  </script>";
        } else {
            echo "<div class='alert alert-danger'>An error occurred while deleting the record: " . mysqli_error($dbConnection) . "</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>Invalid database selected!</div>";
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
    <?php include 'includes/title.php'; ?>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>
<script>
    // Fade out the status message after 2 seconds
    setTimeout(function(){
        var msg = document.getElementById('statusMsg');
        if(msg) {
            msg.style.opacity = "0"; // fade out
            setTimeout(function(){ msg.style.display = "none"; }, 500); // remove after fade
        }
    }, 2000); // 2000ms = 2 seconds
</script>

<body id="page-top">
<div id="wrapper">
    <?php include "Includes/sidebar.php"; ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include "Includes/topbar.php"; ?>
            <div class="container-fluid" id="container-wrapper">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Create Class</h1>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Create Class</li>
                    </ol>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <!-- CREATE CLASS FORM -->
                        <div class="card mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Create Class</h6>
                                <?php if($statusMsg): ?>
    <div id="statusMsg" style="transition: opacity 0.5s ease;"><?php echo $statusMsg; ?></div>
<?php endif; ?>

                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <div class="form-group row mb-3">
                                        <div class="col-xl-6">
                                            <label class="form-control-label">Class Name<span class="text-danger ml-2">*</span></label>
                                            <select class="form-control" name="className" id="classSelect" required>
                                                <option value="">Select Class</option>
                                                <option value="6" <?= (isset($row['className']) && $row['className']=='6')?'selected':''; ?>>6</option>
                                                <option value="7" <?= (isset($row['className']) && $row['className']=='7')?'selected':''; ?>>7</option>
                                                <option value="8" <?= (isset($row['className']) && $row['className']=='8')?'selected':''; ?>>8</option>
                                                <option value="9" <?= (isset($row['className']) && $row['className']=='9')?'selected':''; ?>>9</option>
                                                <option value="10" <?= (isset($row['className']) && $row['className']=='10')?'selected':''; ?>>10</option>
                                                <option value="11" <?= (isset($row['className']) && $row['className']=='11')?'selected':''; ?>>11</option>
                                                <option value="12" <?= (isset($row['className']) && $row['className']=='12')?'selected':''; ?>>12</option>
                                            </select>
                                        </div>
                                    </div>
                                    <?php if (isset($Id)) { ?>
                                        <button type="submit" name="update" class="btn btn-warning">Update</button>
                                    <?php } else { ?>
                                        <button type="submit" name="save" class="btn btn-primary">Save</button>
                                    <?php } ?>
                                </form>
                            </div>
                        </div>

                        <!-- ALL CLASSES TABLE -->
                        <div class="card mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">All Classes</h6>
                            </div>
                            <div class="table-responsive p-3">
                                <table class="table align-items-center table-flush table-hover" id="dataTableHover">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Class Name</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $allClasses = [];
                                    $databases = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

                                    foreach ($databases as $dbKey) {
                                        if (isset($conn[$dbKey]) && $conn[$dbKey]) {
                                            $result = $conn[$dbKey]->query("SELECT * FROM tblclass");
                                            if ($result) {
                                                while ($rowClass = $result->fetch_assoc()) {
                                                    $rowClass['dbKey'] = $dbKey;
                                                    $allClasses[] = $rowClass;
                                                }
                                            } else {
                                                echo "Query failed on $dbKey: ".$conn[$dbKey]->error;
                                            }
                                        } else {
                                            echo "Database connection not found for $dbKey<br>";
                                        }
                                    }

                                    $sn = 0;
                                    foreach ($allClasses as $class) {
                                        $sn++;
                                        echo "
                                        <tr>
                                            <td>$sn</td>
                                            <td>{$class['className']}</td>
                                            <td><a href='?action=edit&Id={$class['Id']}&dbKey={$class['dbKey']}'><i class='fas fa-fw fa-edit'></i>Edit</a></td>
                                            <td><a href='?action=delete&Id={$class['Id']}&dbKey={$class['dbKey']}'><i class='fas fa-fw fa-trash'></i>Delete</a></td>
                                        </tr>";
                                    }
                                    ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include "Includes/footer.php"; ?>
        </div>
    </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="js/ruang-admin.min.js"></script>
<script src="../vendor/datatables/jquery.dataTables.min.js"></script>
<script src="../vendor/datatables/dataTables.bootstrap4.min.js"></script>
</body>
</html>
