-- Loyalty points: run ONCE on savoure_db (phpMyAdmin > SQL tab).

ALTER TABLE users
  ADD COLUMN loyalty_points INT NOT NULL DEFAULT 0 AFTER role;

ALTER TABLE orders
  ADD COLUMN subtotal        DECIMAL(10,2) NULL          AFTER total,           -- price before points credit
  ADD COLUMN discount        DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal,   -- EGP credit used (total = subtotal - discount)
  ADD COLUMN points_redeemed INT NOT NULL DEFAULT 0      AFTER discount,
  ADD COLUMN points_settled  TINYINT(1) NOT NULL DEFAULT 0 AFTER points_redeemed; -- 1 once points were awarded (served) or refunded (declined)

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    order_id   INT NULL,
    type       ENUM('earn','redeem','refund') NOT NULL,
    points     INT NOT NULL,                      -- signed: earn +, redeem -, refund +
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lt_user (user_id, created_at),
    CONSTRAINT fk_lt_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_lt_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- OPTIONAL: give points for orders that were ALREADY served before this feature existed.
-- Uncomment and run once if you want that (skip it if you only want points from now on).
   UPDATE users u
    JOIN (SELECT user_id, FLOOR(SUM(total)) AS pts FROM orders
           WHERE status = 'served' AND user_id IS NOT NULL GROUP BY user_id) s ON s.user_id = u.id
    SET u.loyalty_points = u.loyalty_points + s.pts;
    UPDATE orders SET points_settled = 1 WHERE status IN ('served','declined');
