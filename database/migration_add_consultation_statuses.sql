ALTER TABLE consultation MODIFY COLUMN status ENUM('scheduled', 'accepted', 'confirmed', 'attended', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled';
