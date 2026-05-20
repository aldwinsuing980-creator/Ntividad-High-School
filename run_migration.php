<?php
try {
  $pdo = new PDO('mysql:host=localhost;dbname=natividad_hs_db;charset=utf8mb4','root','');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $sqls = [
    "ALTER TABLE enrollment_data ADD COLUMN male_count INT NOT NULL DEFAULT 0 AFTER bosy_enrollment, ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count",
    "ALTER TABLE repeaters_data ADD COLUMN male_count INT NOT NULL DEFAULT 0 AFTER repeaters_count, ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count",
    "ALTER TABLE dropouts_data ADD COLUMN male_count INT NOT NULL DEFAULT 0 AFTER dropouts_count, ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count",
  ];
  foreach($sqls as $sql){
    try { $pdo->exec($sql); echo "OK: added columns\n"; }
    catch(PDOException $e){ echo "SKIP (column may already exist): ".$e->getMessage()."\n"; }
  }
  echo "Migration complete.\n";
} catch(PDOException $e){ echo "FAIL: ".$e->getMessage()."\n"; }
