-- Migration to update consultation status enum to include additional statuses
ALTER TABLE `consultation` MODIFY COLUMN `status` enum('scheduled','accepted','confirmed','attended','completed','cancelled') NOT NULL DEFAULT 'scheduled';
