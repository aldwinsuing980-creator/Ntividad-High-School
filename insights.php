<?php
require_once __DIR__ . '/config/session.php';
require_login();

$page_title = 'Management Insights';
$breadcrumb = 'Insights';

$sy_rows = $pdo->query("SELECT DISTINCT school_year FROM enrollment_data ORDER BY school_year DESC")->fetchAll();
$sy_list  = array_column($sy_rows, 'school_year');
$sel_sy   = $_GET['sy'] ?? ($sy_list[0] ?? '2025-2026');

// ── Data collection ──────────────────────────────────────────
$total_enroll_q = $pdo->prepare("SELECT COALESCE(SUM(bosy_enrollment),0) FROM enrollment_data WHERE school_year=?");
$total_enroll_q->execute([$sel_sy]); $total_enroll = (int)$total_enroll_q->fetchColumn();

$total_drop_q = $pdo->prepare("SELECT COALESCE(SUM(dropouts_count),0) FROM dropouts_data WHERE school_year=?");
$total_drop_q->execute([$sel_sy]); $total_dropouts = (int)$total_drop_q->fetchColumn();

$total_rep_q = $pdo->prepare("SELECT COALESCE(SUM(repeaters_count),0) FROM repeaters_data WHERE school_year=?");
$total_rep_q->execute([$sel_sy]); $total_repeaters = (int)$total_rep_q->fetchColumn();

$dropout_rate  = $total_enroll > 0 ? round($total_dropouts/$total_enroll*100,2) : 0;
$repeater_rate = $total_enroll > 0 ? round($total_repeaters/$total_enroll*100,2) : 0;

// Per-grade dropout
$grade_drop_q = $pdo->prepare("
  SELECT gl.grade_name, gl.level_type, COALESCE(SUM(e.bosy_enrollment),0) as enroll, COALESCE(SUM(d.dropouts_count),0) as drops,
         COALESCE(SUM(r.repeaters_count),0) as reps
  FROM grade_levels gl
  LEFT JOIN enrollment_data e ON e.grade_level_id=gl.id AND e.school_year=?
  LEFT JOIN dropouts_data d  ON d.grade_level_id=gl.id AND d.school_year=?
  LEFT JOIN repeaters_data r ON r.grade_level_id=gl.id AND r.school_year=?
  GROUP BY gl.id ORDER BY gl.id
");
$grade_drop_q->execute([$sel_sy,$sel_sy,$sel_sy]);
$grade_stats = $grade_drop_q->fetchAll();

// Seats
$seat_q = $pdo->prepare("SELECT COALESCE(SUM(available_seats),0) FROM seats_data WHERE school_year=?");
$seat_q->execute([$sel_sy]); $total_seats = (int)$seat_q->fetchColumn();
$seat_ratio  = $total_enroll > 0 ? round($total_seats/$total_enroll*100,1) : 0;

// Classrooms area
$cls_q = $pdo->query("SELECT COALESCE(SUM(CASE WHEN is_functional=1 THEN total_area ELSE 0 END),0) as area, COUNT(*) as total, SUM(is_functional) as func FROM classrooms");
$cls   = $cls_q->fetch();
$area_per_student = $total_enroll > 0 ? round((float)$cls['area']/$total_enroll,2) : 0;
$util_pct = $cls['total'] > 0 ? round($cls['func']/$cls['total']*100,1) : 0;

// Science teachers
$sci_q = $pdo->prepare("SELECT COALESCE(SUM(teacher_count),0) FROM teachers_per_area WHERE learning_area LIKE '%Science%' AND school_year=?");
$sci_q->execute([$sel_sy]); $sci_count = (int)$sci_q->fetchColumn();

// Enrollment trend (3 years)
$trend_q = $pdo->query("SELECT school_year, SUM(bosy_enrollment) as total FROM enrollment_data GROUP BY school_year ORDER BY school_year ASC");
$trend   = $trend_q->fetchAll();
$last3   = array_slice($trend, -3);
$forecast_growth = 0; $forecast_next = 0;
if(count($last3) >= 2){
    $vals   = array_column($last3,'total');
    $growth = 0;
    for($i=1;$i<count($vals);$i++) $growth += ($vals[$i]-$vals[$i-1])/$vals[$i-1]*100;
    $forecast_growth = round($growth/(count($vals)-1),1);
    $forecast_next   = round(end($vals)*(1+$forecast_growth/100));
}

// Generate insights
$insights = [];

// Scenario 1: High dropout per grade
foreach($grade_stats as $gs){
    $g_rate = $gs['enroll']>0 ? round($gs['drops']/$gs['enroll']*100,1) : 0;
    if($g_rate > 10){
        $insights[] = [
            'type'  => 'alert-type',
            'icon'  => '⚠️',
            'label' => 'HIGH DROPOUT ALERT',
            'title' => "{$gs['grade_name']} — High Dropout Rate",
            'body'  => "{$gs['grade_name']} shows a high dropout rate of {$g_rate}% ({$gs['drops']} students). Investigation and student intervention programs are highly recommended. Consider counseling services, family outreach, and financial assistance programs.",
        ];
    }
}

// Scenario 2: Overcrowding
if($seat_ratio < 90){
    $shortage = $total_enroll - $total_seats;
    $insights[] = [
        'type'  => 'facility',
        'icon'  => '🏗️',
        'label' => 'FACILITY ALERT',
        'title' => 'Overcrowding Detected — Seat Shortage',
        'body'  => "Seat sufficiency ratio is {$seat_ratio}% ({$shortage} seats short). Additional classrooms or shifting schedules are recommended. Current enrollment: ".number_format($total_enroll).", Available seats: ".number_format($total_seats).".",
    ];
}
if($area_per_student < 1.0 && $area_per_student > 0){
    $insights[] = [
        'type'  => 'facility',
        'icon'  => '🏗️',
        'label' => 'SPACE CONCERN',
        'title' => 'Floor Area Below DepEd Standard',
        'body'  => "Floor area per student is {$area_per_student} sqm, below the DepEd standard of 1.4 sqm/student. Classroom utilization is at {$util_pct}%. Review room scheduling and consider additional infrastructure.",
    ];
}

// Scenario 3: Science understaffed
if($sci_count < 2){
    $insights[] = [
        'type'  => 'resource',
        'icon'  => '👩‍🏫',
        'label' => 'STAFFING GAP',
        'title' => 'Science Learning Area — Understaffed',
        'body'  => "Science Learning Area has only {$sci_count} teacher(s). This may affect learning quality and increase teaching load. Hiring additional Science personnel is strongly advised to meet curriculum standards.",
    ];
}
// Check all areas with count=1
$understaffed_q = $pdo->prepare("SELECT learning_area, teacher_count FROM teachers_per_area WHERE teacher_count=1 AND school_year=?");
$understaffed_q->execute([$sel_sy]);
foreach($understaffed_q->fetchAll() as $u){
    if(stripos($u['learning_area'],'Science')===false){
        $insights[] = [
            'type'  => 'resource',
            'icon'  => '👨‍🏫',
            'label' => 'STAFFING NOTE',
            'title' => "{$u['learning_area']} — Minimum Staffing",
            'body'  => "{$u['learning_area']} has only 1 teacher, which represents minimum coverage. This may pose risks if the teacher is absent. Consider designating a backup or co-teacher.",
        ];
    }
}

// Scenario 4: Perfect grade
foreach($grade_stats as $gs){
    if($gs['enroll']>0 && $gs['drops']==0 && $gs['reps']==0){
        $insights[] = [
            'type'  => 'success',
            'icon'  => '🎉',
            'label' => 'ACADEMIC SUCCESS',
            'title' => "{$gs['grade_name']} — Excellent Performance",
            'body'  => "{$gs['grade_name']} shows excellent performance with 0 repeaters and 0 dropouts this S.Y. {$sel_sy}. Document and replicate best practices to other grade levels.",
        ];
    }
}

// Scenario 5: Enrollment forecast
if($forecast_growth > 0 && $forecast_next > 0){
    $insights[] = [
        'type'  => 'forecast',
        'icon'  => '📈',
        'label' => 'PREDICTIVE FORECAST',
        'title' => 'Enrollment Growth Projected',
        'body'  => "Based on the last 3 school years, enrollment has grown by an average of {$forecast_growth}% annually. Projected total enrollment for next school year: approximately ".number_format($forecast_next)." students. Prepare additional classrooms, teaching staff, and learning materials.",
    ];
} elseif($forecast_growth < 0){
    $insights[] = [
        'type'  => 'alert-type',
        'icon'  => '📉',
        'label' => 'DECLINING ENROLLMENT',
        'title' => 'Enrollment Decline Observed',
        'body'  => "Enrollment has been declining by ".abs($forecast_growth)."% annually on average. Projected enrollment next year: approximately ".number_format($forecast_next)." students. Investigate causes and implement recruitment or retention strategies.",
    ];
}

// Repeater rate insight
if($repeater_rate > 8){
    $insights[] = [
        'type'  => 'alert-type',
        'icon'  => '🔄',
        'label' => 'HIGH REPEATER RATE',
        'title' => 'Above-Average Repeater Rate Detected',
        'body'  => "Overall repeater rate is {$repeater_rate}%, which is above the acceptable threshold of 5%. Review academic support programs, remedial classes, and learning continuity plans to address non-promotion causes.",
    ];
}

if(empty($insights)){
    $insights[] = [
        'type'  => 'success',
        'icon'  => '✅',
        'label' => 'ALL GOOD',
        'title' => 'No Critical Issues Detected',
        'body'  => "All KPIs for S.Y. {$sel_sy} are within acceptable ranges. Continue monitoring and maintaining current performance standards.",
    ];
}

include 'includes/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div class="section-header mb-0">
    <h1 class="section-title"><i class="bi bi-lightbulb-fill me-2 text-primary-nhs"></i>Management Insights & Recommendations</h1>
    <p class="section-sub">AI-generated analytics for S.Y. <?= htmlspecialchars($sel_sy) ?> — <?= count($insights) ?> insight(s) generated</p>
  </div>
  <button class="btn-primary-nhs" onclick="exportToPDF('insightExport','NHS_Insights_<?= $sel_sy ?>.pdf')">
    <i class="bi bi-file-earmark-pdf"></i> Export PDF
  </button>
</div>

<!-- Summary KPIs -->
<div class="row g-3 mb-4">
  <?php
    $summary_kpis = [
      ['label'=>'Total Enrollment','value'=>number_format($total_enroll),'icon'=>'bi-people-fill','color'=>'navy'],
      ['label'=>'Dropout Rate','value'=>$dropout_rate.'%','icon'=>'bi-person-dash-fill','color'=>$dropout_rate>10?'red':($dropout_rate>5?'yellow':'green')],
      ['label'=>'Repeater Rate','value'=>$repeater_rate.'%','icon'=>'bi-arrow-repeat','color'=>$repeater_rate>8?'red':($repeater_rate>3?'yellow':'green')],
      ['label'=>'Seat Sufficiency','value'=>$seat_ratio.'%','icon'=>'bi-chair-fill','color'=>$seat_ratio>=100?'green':($seat_ratio>=90?'yellow':'red')],
      ['label'=>'Area / Student','value'=>$area_per_student.' sqm','icon'=>'bi-grid-3x3','color'=>$area_per_student>=1.4?'green':($area_per_student>=1.0?'yellow':'red')],
      ['label'=>'Forecast Growth','value'=>($forecast_growth>=0?'+':'').$forecast_growth.'%','icon'=>'bi-graph-up-arrow','color'=>$forecast_growth>0?'green':($forecast_growth==0?'yellow':'red')],
    ];
    foreach($summary_kpis as $kpi):
  ?>
  <div class="col-sm-6 col-md-4 col-xl-2">
    <div class="kpi-card kpi-info">
      <div class="kpi-icon <?= $kpi['color'] ?> mb-2"><i class="bi <?= $kpi['icon'] ?>"></i></div>
      <div class="kpi-value" style="font-size:1.3rem"><?= $kpi['value'] ?></div>
      <div class="kpi-label"><?= $kpi['label'] ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Insights -->
<div id="insightExport">
  <?php foreach($insights as $ins): ?>
  <div class="insight-card <?= $ins['type'] ?>">
    <div class="d-flex align-items-start gap-3">
      <div class="insight-icon"><?= $ins['icon'] ?></div>
      <div class="flex-grow-1">
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="insight-title"><?= htmlspecialchars($ins['title']) ?></span>
          <span class="kpi-badge badge-neutral" style="font-size:.68rem"><?= htmlspecialchars($ins['label']) ?></span>
        </div>
        <div class="insight-body"><?= htmlspecialchars($ins['body']) ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Prescriptive Recommendations Panel -->
  <?php
    // Gather dynamic variables for action plan
    $high_drop_grades = [];
    $high_rep_grades = [];
    $perfect_grades = [];
    foreach($grade_stats as $gs){
        $e = (int)$gs['enroll'];
        $d_pct = $e > 0 ? ($gs['drops'] / $e * 100) : 0;
        $r_pct = $e > 0 ? ($gs['reps'] / $e * 100) : 0;
        if($d_pct > 10) {
            $high_drop_grades[] = htmlspecialchars($gs['grade_name']) . " (" . round($d_pct, 1) . "% rate)";
        }
        if($r_pct > 8) {
            $high_rep_grades[] = htmlspecialchars($gs['grade_name']) . " (" . round($r_pct, 1) . "% rate)";
        }
        if($e > 0 && $gs['drops'] == 0 && $gs['reps'] == 0) {
            $perfect_grades[] = htmlspecialchars($gs['grade_name']);
        }
    }

    // Understaffed learning areas
    $understaffed_areas = [];
    $understaffed_q = $pdo->prepare("SELECT learning_area, teacher_count FROM teachers_per_area WHERE teacher_count <= 1 AND school_year=?");
    $understaffed_q->execute([$sel_sy]);
    foreach($understaffed_q->fetchAll() as $u){
        $understaffed_areas[] = htmlspecialchars($u['learning_area']) . " (" . $u['teacher_count'] . " staff)";
    }

    // Academic Interventions
    $academic_bullets = [];
    if (!empty($high_rep_grades)) {
        $academic_bullets[] = "Implement targeted remedial classes and subject counseling specifically for <strong>" . implode(', ', $high_rep_grades) . "</strong> due to high non-promotion rates.";
        $academic_bullets[] = "Launch a Peer-Tutoring program and student study circles to improve subject mastery in high-risk levels.";
    } else {
        $academic_bullets[] = "Maintain current academic coaching systems and continue active tracking of student milestones.";
    }
    if (!empty($perfect_grades)) {
        $academic_bullets[] = "Document and replicate best practices from <strong>" . implode(', ', $perfect_grades) . "</strong> to other grade levels to maintain 100% promotion.";
    }
    $academic_bullets[] = "Conduct quarterly academic performance reviews per learning area to detect early learning gaps.";
    $academic_bullets[] = "Strengthen early warning systems for students at risk of non-promotion.";

    // Retention Programs
    $retention_bullets = [];
    if (!empty($high_drop_grades)) {
        $retention_bullets[] = "Mobilize the Parent-Teacher Association (PTA) to conduct urgent home visitations for at-risk students in <strong>" . implode(', ', $high_drop_grades) . "</strong>.";
        $retention_bullets[] = "Coordinate with local social workers (DSWD) to provide counseling and basic financial assistance/supplies specifically targeting students in <strong>" . implode(', ', $high_drop_grades) . "</strong>.";
    } else {
        $retention_bullets[] = "Establish a Student Care and Peer Support Group to continue maintaining Natividad HS's low dropout rate.";
    }
    $retention_bullets[] = "Implement flexible learning options (modular/blended) for students with chronic absenteeism due to family or health situations.";
    $retention_bullets[] = "Launch a school-feeding or local livelihood linkage program to combat hunger and economic challenges of learners.";

    // Facilities Planning
    $facilities_bullets = [];
    if ($seat_ratio < 100) {
        $shortage = $total_enroll - $total_seats;
        $facilities_bullets[] = "Submit an urgent request to the DepEd Division Office / Special Education Fund (SEF) for the procurement of <strong>" . number_format($shortage) . " additional student seats</strong>.";
    } else {
        $facilities_bullets[] = "Establish a regular seat inventory and repair schedule to maintain the current 100% seat sufficiency.";
    }
    if ($area_per_student < 1.4 && $area_per_student > 0) {
        $facilities_bullets[] = "Draft and submit infrastructure development proposals for additional academic buildings to meet the DepEd standard of 1.4 sqm/student (currently at <strong>" . $area_per_student . " sqm/student</strong>).";
    } else {
        $facilities_bullets[] = "Optimize layout planning for active learning spaces and science labs.";
    }
    $non_func = (int)$cls['total'] - (int)$cls['func'];
    if ($non_func > 0) {
        $facilities_bullets[] = "Rehabilitate and repair the <strong>" . $non_func . " non-functional classroom(s)</strong> to bring them back to service.";
    }
    $facilities_bullets[] = "Explore double-shifting schedules if classroom space becomes extremely constrained during peak enrollment periods.";

    // Human Resource Development
    $jhs_enroll = 0;
    foreach($grade_stats as $r) {
        if($r['level_type'] === 'Junior High') {
            $jhs_enroll += (int)$r['enroll'];
        }
    }
    $shs_enroll = $total_enroll - $jhs_enroll;

    $jhs_teachers_q = $pdo->prepare("SELECT COALESCE(SUM(teacher_count),0) FROM teachers_per_grade WHERE school_year=?");
    $jhs_teachers_q->execute([$sel_sy]);
    $jhs_teachers = (int)$jhs_teachers_q->fetchColumn();

    $shs_teachers_q = $pdo->prepare("SELECT COALESCE(SUM(teacher_count),0) FROM teachers_per_area WHERE level_type='Senior High' AND school_year=?");
    $shs_teachers_q->execute([$sel_sy]);
    $shs_teachers = (int)$shs_teachers_q->fetchColumn();

    $hr_bullets = [];
    if (!empty($understaffed_areas)) {
        $hr_bullets[] = "Prioritize requesting additional plantilla items from DepEd Division for understaffed learning areas: <strong>" . implode(', ', $understaffed_areas) . "</strong>.";
    } else {
        $hr_bullets[] = "Continue balancing teaching loads across all departments and maintain existing plantilla roster.";
    }
    $jhs_ratio_val = $jhs_teachers > 0 ? round($jhs_enroll / $jhs_teachers, 1) : 0;
    if ($jhs_ratio_val > 35) {
        $hr_bullets[] = "Deploy auxiliary/volunteer teachers or implement team-teaching strategies to ease the JHS teacher-student ratio of <strong>1:" . $jhs_ratio_val . "</strong>.";
    }
    $shs_ratio_val = $shs_teachers > 0 ? round($shs_enroll / $shs_teachers, 1) : 0;
    if ($shs_ratio_val > 35) {
        $hr_bullets[] = "Explore hiring specialized part-time practitioners to support the high SHS teacher-student ratio of <strong>1:" . $shs_ratio_val . "</strong>.";
    }
    $hr_bullets[] = "Conduct focused In-Service Training (INSET) for the workforce to expand multi-grade and co-teaching competencies.";
  ?>
  <div class="chart-card mt-4">
    <div class="chart-card-title"><i class="bi bi-clipboard2-check me-2 text-primary-nhs"></i>Prescriptive Action Plan</div>
    <div class="chart-card-sub">Data-driven recommendations dynamically tailored for school year <strong><?= htmlspecialchars($sel_sy) ?></strong></div>
    <div class="row g-3 mt-1">
      <div class="col-md-6">
        <div class="p-3 rounded-3 h-100" style="background:#f0f7ff;border-left:3px solid #0F4C81">
          <div class="fw-600 mb-2 text-dark"><i class="bi bi-1-circle-fill text-primary-nhs me-2"></i>Academic Interventions</div>
          <ul class="mb-0 small text-muted ps-3">
            <?php foreach($academic_bullets as $bullet): ?>
              <li class="mb-1"><?= $bullet ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 h-100" style="background:#f0fff4;border-left:3px solid #16a34a">
          <div class="fw-600 mb-2 text-dark"><i class="bi bi-2-circle-fill text-success me-2"></i>Retention Programs</div>
          <ul class="mb-0 small text-muted ps-3">
            <?php foreach($retention_bullets as $bullet): ?>
              <li class="mb-1"><?= $bullet ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 h-100" style="background:#fffbf0;border-left:3px solid #d97706">
          <div class="fw-600 mb-2 text-dark"><i class="bi bi-3-circle-fill text-warning me-2"></i>Facilities Planning</div>
          <ul class="mb-0 small text-muted ps-3">
            <?php foreach($facilities_bullets as $bullet): ?>
              <li class="mb-1"><?= $bullet ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 h-100" style="background:#f8f0ff;border-left:3px solid #7c3aed">
          <div class="fw-600 mb-2 text-dark"><i class="bi bi-4-circle-fill text-purple me-2" style="color:#7c3aed"></i>Human Resource Development</div>
          <ul class="mb-0 small text-muted ps-3">
            <?php foreach($hr_bullets as $bullet): ?>
              <li class="mb-1"><?= $bullet ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if(isset($_GET['autoexport']) && $_GET['autoexport'] == 1): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        exportToPDF('insightExport','NHS_Summary_Report_<?= htmlspecialchars($sel_sy) ?>.pdf');
    }, 800);
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
