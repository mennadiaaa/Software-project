-- Run once on savoure_db. Lets declined orders be stored separately from served ones.
ALTER TABLE orders
  MODIFY status ENUM('pending','preparing','ready','served','declined') DEFAULT 'pending';