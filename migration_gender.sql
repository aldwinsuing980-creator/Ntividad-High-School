-- ============================================================
-- MIGRATION: Add male/female breakdown columns
-- Run this in phpMyAdmin → natividad_hs_db → SQL tab
-- ============================================================
USE natividad_hs_db;

ALTER TABLE enrollment_data
  ADD COLUMN male_count   INT NOT NULL DEFAULT 0 AFTER bosy_enrollment,
  ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count;

ALTER TABLE repeaters_data
  ADD COLUMN male_count   INT NOT NULL DEFAULT 0 AFTER repeaters_count,
  ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count;

ALTER TABLE dropouts_data
  ADD COLUMN male_count   INT NOT NULL DEFAULT 0 AFTER dropouts_count,
  ADD COLUMN female_count INT NOT NULL DEFAULT 0 AFTER male_count;
