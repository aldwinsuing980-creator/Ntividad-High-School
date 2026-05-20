<?php
require_once __DIR__ . '/config/session.php';
require_login();

if (defined('FEATURE_DATA_ENTRY') && !FEATURE_DATA_ENTRY) {
    http_response_code(403);
    die('Data entry feature is currently disabled.');
}

$page_title = 'Enrollment Management';
$breadcrumb = 'Enrollment';

$sy_rows = $pdo->query("SELECT DISTINCT school_year FROM enrollment_data ORDER BY school_year DESC")->fetchAll();
$sy_list = array_column($sy_rows, 'school_year');
$selected_sy = $_GET['sy'] ?? ($sy_list[0] ?? '2025-2026');

// Fetch grade levels
$grades = $pdo->query("SELECT * FROM grade_levels ORDER BY id")->fetchAll();
$strands = $pdo->query("SELECT * FROM strands ORDER BY strand_name")->fetchAll();

// Main enrollment table
$q = $pdo->prepare("
  SELECT e.id, gl.grade_name, gl.level_type, s.strand_code, e.semester,
         e.bosy_enrollment, e.school_year,
         COALESCE(r.repeaters_count,0) AS repeaters,
         COALESCE(d.dropouts_count,0)  AS dropouts
  FROM enrollment_data e
  JOIN grade_levels gl ON gl.id=e.grade_level_id
  LEFT JOIN strands s  ON s.id=e.strand_id
  LEFT JOIN repeaters_data r ON r.grade_level_id=e.grade_level_id
      AND (r.strand_id IS NULL OR r.strand_id=e.strand_id) AND r.school_year=e.school_year
  LEFT JOIN dropouts_data d ON d.grade_level_id=e.grade_level_id
      AND (d.strand_id IS NULL OR d.strand_id=e.strand_id) AND d.school_year=e.school_year
  WHERE e.school_year=?
  ORDER BY gl.id, e.strand_id, e.semester
");
$q->execute([$selected_sy]);
$records = $q->fetchAll();

include 'includes/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div class="section-header mb-0">
    <h1 class="section-title"><i class="bi bi-person-lines-fill me-2 text-primary-nhs"></i>Enrollment Management</h1>
    <p class="section-sub">BOSY Enrollment, Repeaters & Dropouts — S.Y. <?= htmlspecialchars($selected_sy) ?></p>
  </div>
  <?php if(has_role('Admin','Encoder')): ?>
  <button class="btn-primary-nhs" data-bs-toggle="modal" data-bs-target="#enrollModal">
    <i class="bi bi-plus-circle"></i> Add Record
  </button>
  <?php endif; ?>
</div>

<div class="data-card">
  <div class="data-card-header">
    <span class="data-card-title">Enrollment Records</span>
    <div class="d-flex gap-2">
      <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search..." style="width:200px">
    </div>
  </div>
  <div class="table-responsive">
    <table class="nhs-table" id="enrollTable">
      <thead>
        <tr>
          <th>#</th><th>Grade Level</th><th>Type</th><th>Strand</th>
          <th>Semester</th><th>Enrollment</th><th>Repeaters</th>
          <th>Dropouts</th><th>Rep.Rate</th><th>Drop.Rate</th>
          <?php if(has_role('Admin','Encoder')): ?><th>Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach($records as $i => $row):
          $enr = (int)$row['bosy_enrollment'];
          $rep = (int)$row['repeaters'];
          $drp = (int)$row['dropouts'];
          $rr  = $enr > 0 ? round($rep/$enr*100,1) : 0;
          $dr  = $enr > 0 ? round($drp/$enr*100,1) : 0;
          $status_cls = ($dr == 0 && $rr == 0) ? 'badge-good' : ($dr > 10 ? 'badge-danger' : 'badge-warn');
        ?>
        <tr>
          <td class="text-muted"><?= $i+1 ?></td>
          <td class="fw-600"><?= htmlspecialchars($row['grade_name']) ?></td>
          <td><span class="kpi-badge badge-info"><?= $row['level_type'] ?></span></td>
          <td><?= htmlspecialchars($row['strand_code'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['semester']) ?></td>
          <td class="fw-600"><?= number_format($enr) ?></td>
          <td><?= number_format($rep) ?></td>
          <td><?= number_format($drp) ?></td>
          <td><span class="kpi-badge <?= $rr>8?'badge-danger':($rr>3?'badge-warn':'badge-good') ?>"><?= $rr ?>%</span></td>
          <td><span class="kpi-badge <?= $status_cls ?>"><?= $dr ?>%</span></td>
          <?php if(has_role('Admin','Encoder')): ?>
          <td>
            <button class="btn btn-sm btn-outline-primary me-1" onclick="editEnroll(<?= htmlspecialchars(json_encode($row)) ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteRecord(<?= $row['id'] ?>,'enrollment_data','Enrollment')">
              <i class="bi bi-trash"></i>
            </button>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($records)): ?>
        <tr><td colspan="11" class="text-center text-muted py-4">No records found for S.Y. <?= htmlspecialchars($selected_sy) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD/EDIT MODAL -->
<?php if(has_role('Admin','Encoder')): ?>
<div class="modal fade" id="enrollModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="enrollModalTitle"><i class="bi bi-plus-circle me-2"></i>Add Enrollment Record</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="enrollForm" onsubmit="submitEnroll(event)">
        <div class="modal-body">
          <input type="hidden" id="enrollId" name="id">
          <input type="hidden" name="action" id="enrollAction" value="add">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Grade Level *</label>
              <select name="grade_level_id" id="fGrade" class="form-select" required onchange="toggleStrand()">
                <?php foreach($grades as $g): ?>
                <option value="<?=$g['id']?>" data-type="<?=$g['level_type']?>"><?= htmlspecialchars($g['grade_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6" id="strandRow">
              <label class="form-label">Strand <span class="text-muted">(SHS only)</span></label>
              <select name="strand_id" id="fStrand" class="form-select">
                <option value="">— None / JHS —</option>
                <?php foreach($strands as $st): ?>
                <option value="<?=$st['id']?>"><?= htmlspecialchars($st['strand_code'].' — '.$st['strand_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Semester *</label>
              <select name="semester" id="fSemester" class="form-select">
                <option value="Full Year">Full Year (JHS)</option>
                <option value="1st Sem">1st Semester</option>
                <option value="2nd Sem">2nd Semester</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">BOSY Enrollment *</label>
              <input type="number" name="bosy_enrollment" id="fEnroll" class="form-control" min="0" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">School Year *</label>
              <select name="school_year" id="fSY" class="form-select" required>
                <?php foreach($sy_list as $sy): ?>
                <option value="<?=$sy?>" <?=$sy===$selected_sy?'selected':''?>><?=$sy?></option>
                <?php endforeach; ?>
                <option value="new">+ Add New S.Y.</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Repeaters</label>
              <input type="number" name="repeaters_count" id="fRep" class="form-control" min="0" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Dropouts</label>
              <input type="number" name="dropouts_count" id="fDrop" class="form-control" min="0" value="0">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-nhs"><i class="bi bi-save me-1"></i>Save Record</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
document.getElementById('searchInput').addEventListener('input', function(){
  const q = this.value.toLowerCase();
  document.querySelectorAll('#enrollTable tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

function toggleStrand(){
  const sel = document.getElementById('fGrade');
  const type = sel.options[sel.selectedIndex]?.dataset.type;
  const sRow = document.getElementById('strandRow');
  const semSel = document.getElementById('fSemester');
  if(type === 'Senior High'){
    sRow.style.display='';
    semSel.value='1st Sem';
  } else {
    sRow.style.display='none';
    document.getElementById('fStrand').value='';
    semSel.value='Full Year';
  }
}
toggleStrand();

function editEnroll(row){
  document.getElementById('enrollModalTitle').innerHTML='<i class="bi bi-pencil me-2"></i>Edit Enrollment Record';
  document.getElementById('enrollAction').value='edit';
  document.getElementById('enrollId').value=row.id;
  document.getElementById('fGrade').value=row.grade_level_id;
  document.getElementById('fStrand').value=row.strand_id||'';
  document.getElementById('fSemester').value=row.semester;
  document.getElementById('fEnroll').value=row.bosy_enrollment;
  document.getElementById('fSY').value=row.school_year;
  document.getElementById('fRep').value=row.repeaters;
  document.getElementById('fDrop').value=row.dropouts;
  toggleStrand();
  new bootstrap.Modal(document.getElementById('enrollModal')).show();
}

async function submitEnroll(e){
  e.preventDefault();
  const fd=new FormData(e.target);
  const data=Object.fromEntries(fd);
  showSpinner();
  try{
    const r=await fetch('ajax/enrollment_crud.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
    const res=await r.json();
    hideSpinner();
    if(res.success){
      toastSuccess(res.message);
      bootstrap.Modal.getInstance(document.getElementById('enrollModal'))?.hide();
      setTimeout(()=>location.reload(),800);
    } else toastError(res.message||'Error occurred');
  } catch(err){ hideSpinner(); toastError('Request failed'); }
}

function deleteRecord(id, table, label){
  confirmAction(`Are you sure you want to delete this ${label} record? This will affect historical reports.`)
    .then(r=>{
      if(!r.isConfirmed) return;
      showSpinner();
      fetch('ajax/delete_record.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,table})})
        .then(r=>r.json()).then(res=>{
          hideSpinner();
          if(res.success){toastSuccess(res.message);setTimeout(()=>location.reload(),800);}
          else toastError(res.message);
        }).catch(()=>{hideSpinner();toastError('Request failed');});
    });
}
</script>
<?php include 'includes/footer.php'; ?>
