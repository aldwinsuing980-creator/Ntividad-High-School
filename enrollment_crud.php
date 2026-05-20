<?php
require_once __DIR__ . '/../config/session.php';
require_login();
if(!has_role('Admin','Encoder')) { json_response(['success'=>false,'message'=>'Access denied.'],403); }

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

try {
    if($action === 'add'){
        $sy = trim($data['school_year'] ?? '');
        if($sy === 'new') $sy = trim($data['new_sy'] ?? '');

        // Insert enrollment
        $stmt = $pdo->prepare("INSERT INTO enrollment_data (grade_level_id,strand_id,semester,bosy_enrollment,school_year) VALUES(?,?,?,?,?)");
        $stmt->execute([
            (int)($data['grade_level_id']??0),
            ($data['strand_id']!==''?((int)$data['strand_id']):null),
            clean($data['semester']??'Full Year'),
            (int)($data['bosy_enrollment']??0),
            $sy
        ]);
        $eid = $pdo->lastInsertId();

        // Upsert repeaters
        if(isset($data['repeaters_count'])){
            $r=$pdo->prepare("INSERT INTO repeaters_data (grade_level_id,strand_id,repeaters_count,school_year) VALUES(?,?,?,?)
                ON DUPLICATE KEY UPDATE repeaters_count=VALUES(repeaters_count)");
            $r->execute([(int)$data['grade_level_id'],($data['strand_id']!==''?(int)$data['strand_id']:null),(int)$data['repeaters_count'],$sy]);
        }
        // Upsert dropouts
        if(isset($data['dropouts_count'])){
            $d=$pdo->prepare("INSERT INTO dropouts_data (grade_level_id,strand_id,dropouts_count,school_year) VALUES(?,?,?,?)
                ON DUPLICATE KEY UPDATE dropouts_count=VALUES(dropouts_count)");
            $d->execute([(int)$data['grade_level_id'],($data['strand_id']!==''?(int)$data['strand_id']:null),(int)$data['dropouts_count'],$sy]);
        }
        log_activity($pdo, current_user_id(), "Added enrollment record (ID:{$eid}) for S.Y. {$sy}", 'Enrollment');
        json_response(['success'=>true,'message'=>'Enrollment record added successfully.']);

    } elseif($action === 'edit'){
        $id = (int)($data['id']??0);
        if(!$id) json_response(['success'=>false,'message'=>'Invalid record ID.'],400);

        $stmt = $pdo->prepare("UPDATE enrollment_data SET grade_level_id=?,strand_id=?,semester=?,bosy_enrollment=?,school_year=? WHERE id=?");
        $stmt->execute([
            (int)$data['grade_level_id'],
            ($data['strand_id']!==''?(int)$data['strand_id']:null),
            clean($data['semester']??'Full Year'),
            (int)$data['bosy_enrollment'],
            clean($data['school_year']??''),
            $id
        ]);
        log_activity($pdo, current_user_id(), "Updated enrollment record ID:{$id}", 'Enrollment');
        json_response(['success'=>true,'message'=>'Record updated successfully.']);
    } else {
        json_response(['success'=>false,'message'=>'Unknown action.'],400);
    }
} catch(PDOException $e){
    json_response(['success'=>false,'message'=>'DB error: '.$e->getMessage()],500);
}
