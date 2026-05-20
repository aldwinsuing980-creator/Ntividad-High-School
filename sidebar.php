<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$nav = [
  ['dashboard',      'bi-speedometer2',       'Dashboard',          'Overview & KPIs'],
  ['data_entry',     'bi-pencil-square',      'Data Entry',         'Enter Existing Data'],
  ['enrollment',     'bi-person-lines-fill',  'Enrollment',         'BOSY Data & Trends'],
  ['facilities',     'bi-building',           'Facilities',         'Classrooms & Seats'],
  ['human_resources','bi-people-fill',        'Human Resources',    'Teachers & Staffing'],
  ['insights',       'bi-lightbulb-fill',     'Insights',           'AI Recommendations'],
  ['activity_logs',  'bi-clock-history',      'Activity Logs',      'Audit Trail'],
];
$admin_only = ['activity_logs'];
$encoder_visible = ['data_entry','enrollment','facilities','human_resources'];
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <img src="assets/img/school-logo.png" onerror="this.src='https://ui-avatars.com/api/?name=NHS&background=fff&color=0F4C81&size=40'"
         alt="NHS" width="40" height="40" style="border-radius:50%;">
    <div class="brand-text">
      <span class="brand-name">Natividad HS</span>
      <span class="brand-sub">Analytics Dashboard</span>
    </div>
  </div>
  <div class="sidebar-divider"></div>
  <ul class="sidebar-nav">
    <?php foreach($nav as [$page, $icon, $label, $sub]): ?>
      <?php if(in_array($page,$admin_only) && !has_role('Admin')): continue; endif; ?>
      <?php if(defined('FEATURE_DATA_ENTRY') && !FEATURE_DATA_ENTRY && in_array($page, ['data_entry', 'enrollment'])): continue; endif; ?>
      <li>
        <a href="<?=$page?>.php" class="sidebar-link <?=$current_page===$page?'active':''?>">
          <i class="bi <?=$icon?> sidebar-icon"></i>
          <span class="sidebar-label">
            <span class="label-main"><?=$label?></span>
            <span class="label-sub"><?=$sub?></span>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sidebar-footer">
    <div class="sidebar-divider"></div>
    <a href="logout.php" class="sidebar-link text-danger-soft">
      <i class="bi bi-box-arrow-right sidebar-icon"></i>
      <span class="sidebar-label"><span class="label-main">Logout</span></span>
    </a>
  </div>
</aside>
