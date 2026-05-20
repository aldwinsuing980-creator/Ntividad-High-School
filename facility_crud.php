<?php
require_once __DIR__ . '/../config/session.php';
require_login();
if(!has_role('Admin','Encoder')) json_response(['success'=>false,'message'=>'Access denied.'],403);

$data   = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$type   = $data['type'] ?? 'classroom';

try {
    if ($type === 'seats') {
        if ($action === 'add') {
            $s=$pdo->prepare("INSERT INTO seats_data (grade_level_id,strand_id,available_seats,school_year) VALUES(?,?,?,?)");
            $s->execute([(int)$data['grade_level_id'],($data['strand_id']!==''?(int)$data['strand_id']:null),(int)$data['available_seats'],clean($data['school_year']??'')]);
            log_activity($pdo,current_user_id(),"Added seats record",'Facilities');
            json_response(['success'=>true,'message'=>'Seats record added.']);
        } elseif ($action === 'edit') {
            $s=$pdo->prepare("UPDATE seats_data SET grade_level_id=?,strand_id=?,available_seats=?,school_year=? WHERE id=?");
            $s->execute([(int)$data['grade_level_id'],($data['strand_id']!==''?(int)$data['strand_id']:null),(int)$data['available_seats'],clean($data['school_year']??''),(int)$data['id']]);
            log_activity($pdo,current_user_id(),"Updated seats record ID:{$data['id']}",'Facilities');
            json_response(['success'=>true,'message'=>'Seats record updated.']);
        }
    } else {
        // classroom
        if ($action === 'add') {
            $s=$pdo->prepare("INSERT INTO classrooms (room_code,length_m,width_m,is_functional,notes) VALUES(?,?,?,?,?)");
            $s->execute([clean($data['room_code']??''),(float)$data['length_m'],(float)$data['width_m'],(int)$data['is_functional'],clean($data['notes']??'')]);
            log_activity($pdo,current_user_id(),"Added classroom: ".clean($data['room_code']??''),'Facilities');
            json_response(['success'=>true,'message'=>'Classroom added.']);
        } elseif ($action === 'edit') {
            $s=$pdo->prepare("UPDATE classrooms SET room_code=?,length_m=?,width_m=?,is_functional=?,notes=? WHERE id=?");
            $s->execute([clean($data['room_code']??''),(float)$data['length_m'],(float)$data['width_m'],(int)$data['is_functional'],clean($data['notes']??''),(int)$data['id']]);
            log_activity($pdo,current_user_id(),"Updated classroom ID:{$data['id']}",'Facilities');
            json_response(['success'=>true,'message'=>'Classroom updated.']);
        }
    }
    json_response(['success'=>false,'message'=>'Unknown action.'],400);
} catch(PDOException $e){
    json_response(['success'=>false,'message'=>'DB error: '.$e->getMessage()],500);
}
