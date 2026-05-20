<?php
// includes/header.php
// Usage: include at top of every page AFTER session check
// Variables expected: $page_title (string)
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$school_years_raw = $pdo->query("SELECT DISTINCT school_year FROM enrollment_data ORDER BY school_year DESC")->fetchAll();
$school_years = array_column($school_years_raw, 'school_year');
$selected_sy  = $_GET['sy'] ?? ($school_years[0] ?? '2025-2026');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="description" content="Natividad High School Performance Analytics Dashboard — Data-driven school management.">
<title><?= htmlspecialchars($page_title ?? 'Dashboard') ?> — Natividad HS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main-content" id="mainContent">
  <!-- Top Navbar -->
  <nav class="top-navbar d-flex align-items-center justify-content-between px-4">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm btn-icon" id="sidebarToggle" title="Toggle Sidebar">
        <i class="bi bi-list fs-5"></i>
      </button>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
          <?php if(isset($breadcrumb)): ?>
          <li class="breadcrumb-item active"><?= htmlspecialchars($breadcrumb) ?></li>
          <?php endif; ?>
        </ol>
      </nav>
    </div>
    <div class="d-flex align-items-center gap-3">
      <!-- School Year Filter -->
      <form method="GET" class="d-flex align-items-center gap-2" id="syForm">
        <?php foreach($_GET as $k=>$v): if($k==='sy') continue; ?>
          <input type="hidden" name="<?=htmlspecialchars($k)?>" value="<?=htmlspecialchars($v)?>">
        <?php endforeach; ?>
        <label class="mb-0 text-muted small fw-500">S.Y.</label>
        <select name="sy" id="globalSY" class="form-select form-select-sm sy-select" onchange="this.form.submit()">
          <?php foreach($school_years as $sy): ?>
          <option value="<?=$sy?>" <?=$sy===$selected_sy?'selected':''?>><?=$sy?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <!-- User Dropdown -->
      <div class="dropdown">
        <button class="btn btn-sm d-flex align-items-center gap-2 user-btn" data-bs-toggle="dropdown">
          <div class="avatar-sm"><?= strtoupper(substr($_SESSION['full_name']??'U',0,1)) ?></div>
          <span class="d-none d-md-inline small fw-600"><?= htmlspecialchars($_SESSION['full_name']??'User') ?></span>
          <i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
          <li><span class="dropdown-item-text small text-muted">
            <i class="bi bi-shield-check me-1"></i><?= htmlspecialchars($_SESSION['user_role']??'') ?>
          </span></li>
          <li><hr class="dropdown-divider my-1"></li>
          <li><a class="dropdown-item small" href="logout.php">
            <i class="bi bi-box-arrow-right me-2 text-danger"></i>Sign Out
          </a></li>
        </ul>
      </div>
    </div>
  </nav>
  <!-- Page Body -->
  <div class="page-body p-4">
