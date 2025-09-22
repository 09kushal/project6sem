<?php
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Function to get the correct database connection based on admission number
function getDatabaseConnection($conn, $admissionNumber) {
    $databases = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];
    foreach ($databases as $dbKey) {
        $query = "SELECT * FROM tblstudents WHERE admissionNumber = '$admissionNumber'";
        $result = $conn[$dbKey]->query($query);
        if ($result && $result->num_rows > 0) {
            return $conn[$dbKey];
        }
    }
    return null;
}

// Check if admissionNumber is set in the session
if (isset($_SESSION['admissionNumber'])) {
    $admissionNumber = $_SESSION['admissionNumber'];
    $selectedConn = getDatabaseConnection($conn, $admissionNumber);

    if ($selectedConn) {
        $query = "SELECT * FROM tblstudents WHERE admissionNumber = '$admissionNumber'";
        $rs = $selectedConn->query($query);
        $num = $rs->num_rows;
        $rows = $rs->fetch_assoc();
        $fullName = $rows['firstName'] . " " . $rows['lastName'];
    } else {
        $fullName = "Unknown Student";
    }
} else {
    $fullName = "Guest"; // or redirect to login page
}
?>

<nav class="navbar navbar-expand navbar-light bg-gradient-primary topbar mb-4 static-top">
  <button id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3">
    <i class="fa fa-bars"></i>
  </button>
  <div class="text-white big" style="margin-left:100px;"></div>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item dropdown no-arrow">
      <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button" data-toggle="dropdown"
        aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-search fa-fw"></i>
      </a>
      <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
        aria-labelledby="searchDropdown">
        <form class="navbar-search">
          <div class="input-group">
            <input type="text" class="form-control bg-light border-1 small" placeholder="What do you want to look for?"
              aria-label="Search" aria-describedby="basic-addon2" style="border-color: #3f51b5;">
            <div class="input-group-append">
              <button class="btn btn-primary" type="button">
                <i class="fas fa-search fa-sm"></i>
              </button>
            </div>
          </div>
        </form>
      </div>
    </li>

    
  <!-- ✅ Notifications Bell -->
  <li class="nav-item dropdown no-arrow mx-1">
    <?php
    $studentNotifs = [];
    $result = $conn[$_SESSION['db']]->query("SELECT * FROM feedback WHERE student_id = ".$_SESSION['userId']." ORDER BY created_at DESC LIMIT 5");
    if ($result) {
        $studentNotifs = $result->fetch_all(MYSQLI_ASSOC);
    }
    ?>
    <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button" data-toggle="dropdown">
      <i class="fas fa-bell fa-fw"></i>
      <span class="badge badge-danger badge-counter"><?php echo count($studentNotifs); ?></span>
    </a>
    <div class="dropdown-menu dropdown-menu-right shadow">
      <h6 class="dropdown-header">Your Notifications</h6>
      <?php if (count($studentNotifs) > 0): ?>
        <?php foreach($studentNotifs as $fb): ?>
          <a class="dropdown-item">Feedback: <?php echo $fb['message']; ?></a>
        <?php endforeach; ?>
      <?php else: ?>
        <a class="dropdown-item">No new feedback</a>
      <?php endif; ?>
    </div>
  </li>
    <div class="topbar-divider d-none d-sm-block"></div>
    <li class="nav-item dropdown no-arrow">
      <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown"
        aria-haspopup="true" aria-expanded="false">
        <img class="img-profile rounded-circle" src="img/user-icn.png" style="max-width: 60px">
        <span class="ml-2 d-none d-lg-inline text-white small"><b>Welcome <?php echo $fullName; ?></b></span>
      </a>
      <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="logout.php">
          <i class="fas fa-power-off fa-fw mr-2 text-danger"></i>
          Logout
        </a>
      </div>
    </li>
  </ul>
</nav>
