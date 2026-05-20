<?php
require_once __DIR__ . '/config/session.php';
require_login();

$page_title = 'Summary Report';
$sy_rows = $pdo->query("SELECT DISTINCT school_year FROM enrollment_data ORDER BY school_year DESC")->fetchAll();
$sy_list  = array_column($sy_rows, 'school_year');
$sel_sy   = $_GET['sy'] ?? ($sy_list[0] ?? '2025-2026');

// Fetch Grade stats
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

// Generate specific insights for JHS and SHS
$jhs_insights = [];
$shs_insights = [];

foreach($grade_stats as $gs){
    $e = (int)$gs['enroll'];
    $g_rate = $e > 0 ? round($gs['drops']/$e*100,1) : 0;
    $r_rate = $e > 0 ? round($gs['reps']/$e*100,1) : 0;
    
    $insights = [];
    if($g_rate > 10){
        $insights[] = "High Dropout Alert: {$g_rate}% ({$gs['drops']} students). Investigation and intervention programs are highly recommended.";
    } elseif ($g_rate > 0 && $g_rate <= 10) {
        $insights[] = "Dropout rate is at {$g_rate}%, which is within monitorable levels.";
    }
    
    if($r_rate > 8){
        $is_shs = ($gs['level_type'] === 'Senior High');
        $word1 = $is_shs ? 'Irregular' : 'Repeater';
        $word2 = $is_shs ? 'irregulars' : 'repeaters';
        $insights[] = "High {$word1} Rate: {$r_rate}% ({$gs['reps']} students). Review of academic support and remedial classes recommended.";
    } elseif ($r_rate > 0 && $r_rate <= 8) {
        $is_shs = ($gs['level_type'] === 'Senior High');
        $word1 = $is_shs ? 'Irregular' : 'Repeater';
        $insights[] = "{$word1} rate is at {$r_rate}%, which is within acceptable levels.";
    }
    
    if($e > 0 && $gs['drops'] == 0 && $gs['reps'] == 0){
        $is_shs = ($gs['level_type'] === 'Senior High');
        $word2 = $is_shs ? 'irregulars' : 'repeaters';
        $insights[] = "Excellent Performance: 0 {$word2}, 0 dropouts! Document and replicate best practices.";
    }
    
    if(!empty($insights)){
        if($gs['level_type'] === 'Junior High') {
            $jhs_insights[] = ['grade' => $gs['grade_name'], 'notes' => $insights];
        } else {
            $shs_insights[] = ['grade' => $gs['grade_name'], 'notes' => $insights];
        }
    }
}
if(empty($jhs_insights)) $jhs_insights[] = ['grade' => 'Overall JHS', 'notes' => ['All KPIs are within acceptable ranges. No critical issues detected.']];
if(empty($shs_insights)) $shs_insights[] = ['grade' => 'Overall SHS', 'notes' => ['All KPIs are within acceptable ranges. No critical issues detected.']];

include 'includes/header.php';
?>
<!-- Make a clean container for the PDF -->
<div id="summaryReportExport" style="background:#fff; padding:40px; border-radius:10px; max-width: 1000px; margin: 0 auto;">
    <div class="text-center mb-5">
        <h2 style="color:#0F4C81; font-weight:800; font-size: 2.2rem; margin-bottom: 5px;">Natividad High School</h2>
        <h4 style="color:#333; font-weight:600;">Summary of Report</h4>
        <p class="text-muted" style="font-size: 1.1rem;">School Year: <?= htmlspecialchars($sel_sy) ?></p>
    </div>

    <!-- JHS Section -->
    <h4 style="color:#0F4C81; border-bottom:2px solid #0F4C81; padding-bottom:8px; margin-bottom: 20px; font-weight:700;">Junior High School</h4>
    <table class="nhs-table w-100 mb-3" style="font-size:1rem;">
      <thead style="background-color: #f1f5f9; border-bottom: 2px solid #0F4C81;">
        <tr>
          <th style="color:#0F4C81; font-weight:bold;">Grade Level</th><th style="color:#0F4C81; font-weight:bold;">Enrollment</th>
          <th style="color:#0F4C81; font-weight:bold;">Repeaters</th><th style="color:#0F4C81; font-weight:bold;">Dropouts</th><th style="color:#0F4C81; font-weight:bold;">Rep. Rate</th><th style="color:#0F4C81; font-weight:bold;">Drop. Rate</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($grade_stats as $row): if($row['level_type'] !== 'Junior High') continue; 
              $e = $row['enroll']; $r_rate = $e > 0 ? round($row['reps']/$e*100,1) : 0; $d_rate = $e > 0 ? round($row['drops']/$e*100,1) : 0;
        ?>
        <tr>
          <td class="fw-600"><?= htmlspecialchars($row['grade_name']) ?></td>
          <td><?= number_format($e) ?></td>
          <td><?= number_format($row['reps']) ?></td>
          <td><?= number_format($row['drops']) ?></td>
          <td><?= $r_rate ?>%</td>
          <td><?= $d_rate ?>%</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    
    <div class="p-4 mb-5" style="background:#f8fafc; border-left:5px solid #1a6bb5; border-radius:8px;">
        <h5 class="fw-bold mb-3" style="color:#1a6bb5;"><i class="bi bi-lightbulb-fill me-2"></i>Junior High School Insights</h5>
        <ul class="mb-0 text-dark" style="font-size:0.95rem; line-height: 1.6;">
            <?php foreach($jhs_insights as $ins): ?>
                <?php foreach($ins['notes'] as $n): ?>
                    <li class="mb-1"><strong><?= $ins['grade'] ?>:</strong> <?= $n ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- SHS Section -->
    <h4 style="color:#0F4C81; border-bottom:2px solid #0F4C81; padding-bottom:8px; margin-bottom: 20px; font-weight:700;">Senior High School</h4>
    <table class="nhs-table w-100 mb-3" style="font-size:1rem;">
      <thead style="background-color: #f1f5f9; border-bottom: 2px solid #0F4C81;">
        <tr>
          <th style="color:#0F4C81; font-weight:bold;">Grade Level</th><th style="color:#0F4C81; font-weight:bold;">Enrollment</th>
          <th style="color:#0F4C81; font-weight:bold;">Irregular</th><th style="color:#0F4C81; font-weight:bold;">Dropouts</th><th style="color:#0F4C81; font-weight:bold;">Irr. Rate</th><th style="color:#0F4C81; font-weight:bold;">Drop. Rate</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($grade_stats as $row): if($row['level_type'] !== 'Senior High') continue; 
              $e = $row['enroll']; $r_rate = $e > 0 ? round($row['reps']/$e*100,1) : 0; $d_rate = $e > 0 ? round($row['drops']/$e*100,1) : 0;
        ?>
        <tr>
          <td class="fw-600"><?= htmlspecialchars($row['grade_name']) ?></td>
          <td><?= number_format($e) ?></td>
          <td><?= number_format($row['reps']) ?></td>
          <td><?= number_format($row['drops']) ?></td>
          <td><?= $r_rate ?>%</td>
          <td><?= $d_rate ?>%</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    
    <div class="p-4" style="background:#f8fafc; border-left:5px solid #1a6bb5; border-radius:8px;">
        <h5 class="fw-bold mb-3" style="color:#1a6bb5;"><i class="bi bi-lightbulb-fill me-2"></i>Senior High School Insights</h5>
        <ul class="mb-0 text-dark" style="font-size:0.95rem; line-height: 1.6;">
            <?php foreach($shs_insights as $ins): ?>
                <?php foreach($ins['notes'] as $n): ?>
                    <li class="mb-1"><strong><?= $ins['grade'] ?>:</strong> <?= $n ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        exportToPDF('summaryReportExport', 'NHS_Summary_Report_<?= htmlspecialchars($sel_sy) ?>.pdf');
    }, 800);
});
</script>

<?php include 'includes/footer.php'; ?>
