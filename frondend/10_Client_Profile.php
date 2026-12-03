<?php
session_start();
require_once '../backend/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: 02_Login_Role.html");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] == 'ADMIN') {
    header("Location: 18_Admin_Dashboard.html");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] == 'FREELANCER') {
    header("Location: 13_Freelancer_Dashboard.html");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] != 'CLIENT') {
    header("Location: 02_Login_Role.html");
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT u.full_name, c.company_name, c.industry, c.company_address, c.verified_status, c.total_spent
        FROM USERS u
        JOIN CLIENTS c ON u.user_id = c.client_id
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$client = $stmt->fetch();

if (!$client) {
    header("Location: 02_Login_Role.html");
    exit;
}

$projSql = "SELECT COUNT(*) AS project_count FROM PROJECTS WHERE client_id = ?";
$projStmt = $conn->prepare($projSql);
$projStmt->execute([$user_id]);
$projRow = $projStmt->fetch();
$projectCount = intval($projRow['project_count']);
?>
<!DOCTYPE html>
<html lang="en">
<!--
  Page: 10_Client_Profile.html
  Part: Part A (Accounts and start)
  Purpose: Client organization profile and account overview showing company details and project activity.
  Database tables: CLIENTS
-->
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zelance - Organization Profile &amp; Billing</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700;9..144,800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/zelance.css">
</head>
<body>

  <!-- Top Navigation Bar -->
  <header class="top-nav">
    <a href="01_Home_Landing.html" class="brand-wrap" aria-label="Zelance Home">
      <img src="images/zelance_logo.png" alt="Zelance" class="zelance-brand-logo">
    </a>
    <nav class="nav-links">
      <a href="11_Client_Post_Project.html" class="nav-link">+ Post Project</a>
      <a href="12_Client_Review_Proposals.html" class="nav-link">Review Proposals</a>
      <a href="10_Client_Profile.php" class="nav-link active">Profile</a>
      <div class="user-pill">
        <div class="user-avatar-circle"><?php echo strtoupper(substr($client['full_name'], 0, 2)); ?></div>
        <span><?php echo htmlspecialchars($client['full_name']); ?></span>
      </div>
      <a href="../backend/logout.php" class="nav-link">Log Out</a>
    </nav>
  </header>

  <!-- Main Content Stage -->
  <main class="stage-container">
    <div class="page-header-row">
      <p class="section-eyebrow">Enterprise Account</p>
      <h1 class="page-title">Organization Profile &amp; Billing</h1>
      <p class="page-subtext">Manage organization identity, billing contacts, and project expenditures.</p>
    </div>

    <!-- KPI Statistics Grid -->
    <div class="kpi-grid mb-24">
      <div class="kpi-card">
        <span class="kpi-label">Total Platform Spend</span>
        <div class="kpi-num">LKR <?php echo number_format($client['total_spent'], 2); ?></div>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Projects Funded</span>
        <div class="kpi-num"><?php echo $projectCount; ?> <?php echo ($projectCount == 1) ? 'Project' : 'Projects'; ?></div>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Verification Status</span>
        <div class="kpi-num text-success"><?php echo htmlspecialchars($client['verified_status']); ?></div>
      </div>
    </div>

    <!-- Company Details Card -->
    <!-- Connecting database here: this form saves company_name, contact_person, and industry into the CLIENTS table for this client_id. -->
    <div class="form-card">
      <h2 class="title card-title-sm">Company Details</h2>
      <form method="post" action="../backend/save_client_profile.php">
        <div class="grid-2col">
          <div class="form-group">
            <label class="label">Company Name</label>
            <div class="input-box">
            <input type="text" name="company_name" value="<?php echo htmlspecialchars($client['company_name']); ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label class="label">Industry Sector</label>
            <div class="input-box">
            <input type="text" name="industry" value="<?php echo htmlspecialchars($client['industry']); ?>" required>
            </div>
          </div>
        </div>

        <div class="grid-2col mt-12">
          <div class="form-group">
            <label class="label">Headquarters Location</label>
            <div class="input-box">
            <input type="text" name="headquarters" value="<?php echo htmlspecialchars($client['company_address']); ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="label">Contact Person</label>
            <div class="input-box">
            <input type="text" name="contact_person" value="<?php echo htmlspecialchars($client['full_name']); ?>" required>
            </div>
          </div>
        </div>

        <div class="form-actions mt-20">
          <button type="submit" class="btn-terracotta">Save Profile Updates</button>
          <a href="11_Client_Post_Project.html" class="btn-secondary">Post New Project Advertisement</a>
        </div>
      </form>
    </div>
  </main>

</body>
</html>
