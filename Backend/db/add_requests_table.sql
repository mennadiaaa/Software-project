
+-- Run once on savoure_db.
CREATE TABLE IF NOT EXISTS requests (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL UNIQUE,
    message        TEXT NOT NULL,
    status         ENUM('pending','answered') NOT NULL DEFAULT 'pending',
    reply          TEXT NULL,
    replied_by     INT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answered_at    DATETIME NULL,
    CONSTRAINT fk_req_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_req_staff       FOREIGN KEY (replied_by)     REFERENCES users(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add requests for reservations that already have a special request
INSERT IGNORE INTO requests (reservation_id, message, created_at)
SELECT id, TRIM(notes), created_at FROM reservations
 WHERE notes IS NOT NULL AND TRIM(notes) <> '';