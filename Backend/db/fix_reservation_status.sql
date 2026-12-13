-- Run once on savoure_db.
ALTER TABLE reservations
  MODIFY status ENUM('pending','upcoming','declined','cancelled','past') NOT NULL DEFAULT 'pending';

-- Requests already saved with a blank status become pending again
UPDATE reservations SET status = 'pending' WHERE status = '';