
DROP DATABASE IF EXISTS savoure_db;
CREATE DATABASE savoure_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE savoure_db;

-- -----------------------------------------------------------
-- TABLE: users
-- -----------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100),
    last_name     VARCHAR(100),
    email         VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','staff','customer') DEFAULT 'customer',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: restaurants
-- -----------------------------------------------------------
CREATE TABLE restaurants (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    cuisine     VARCHAR(255),
    category    ENUM('Egyptian','French','International') DEFAULT 'International',
    address     VARCHAR(500),
    hours       VARCHAR(100),
    rating      DECIMAL(2,1) DEFAULT 5.0,
    description TEXT,
    image_url   TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: staff_assignments
-- -----------------------------------------------------------
CREATE TABLE staff_assignments (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    restaurant_id INT NOT NULL,
    assigned_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_staff_restaurant (user_id, restaurant_id),
    CONSTRAINT fk_sa_user       FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
    CONSTRAINT fk_sa_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: menu_sections
-- -----------------------------------------------------------
CREATE TABLE menu_sections (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    name          VARCHAR(255),
    icon          VARCHAR(100),
    sort_order    INT DEFAULT 0,
    CONSTRAINT fk_ms_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: menu_items
-- -----------------------------------------------------------
CREATE TABLE menu_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    section_id   INT NOT NULL,
    name         VARCHAR(255) NOT NULL,
    description  TEXT,
    price        DECIMAL(10,2) NOT NULL,
    is_available TINYINT(1) DEFAULT 1,
    sort_order   INT DEFAULT 0,
    CONSTRAINT fk_mi_section FOREIGN KEY (section_id) REFERENCES menu_sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: tables
-- -----------------------------------------------------------
CREATE TABLE tables (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    table_number  INT NOT NULL,
    seats         INT NOT NULL,
    status        ENUM('free','reserved','occupied') DEFAULT 'free',
    UNIQUE KEY uq_table_number (restaurant_id, table_number),
    CONSTRAINT fk_tbl_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: reservations
-- -----------------------------------------------------------
CREATE TABLE reservations (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ref_code      VARCHAR(20) UNIQUE NOT NULL,
    user_id       INT NULL,
    restaurant_id INT NOT NULL,
    date          DATE NOT NULL,
    start_hour    TINYINT NOT NULL,
    end_hour      TINYINT NOT NULL,
    guests        INT NOT NULL DEFAULT 1,
    seating       ENUM('Indoor','Outdoor') NULL,
    notes         TEXT,
    status        ENUM('upcoming','cancelled','past') DEFAULT 'upcoming',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_res_user       FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE SET NULL,
    CONSTRAINT fk_res_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: orders
-- -----------------------------------------------------------
CREATE TABLE orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    table_id      INT NULL,
    user_id       INT NULL,
    type          ENUM('dine-in','pickup') DEFAULT 'dine-in',
    status        ENUM('pending','preparing','ready','served') DEFAULT 'pending',
    total         DECIMAL(10,2),
    pickup_time   VARCHAR(50) NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ord_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    CONSTRAINT fk_ord_table      FOREIGN KEY (table_id)      REFERENCES tables(id)      ON DELETE SET NULL,
    CONSTRAINT fk_ord_user       FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TABLE: order_items
-- -----------------------------------------------------------
CREATE TABLE order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    menu_item_id INT NULL,
    name         VARCHAR(255),
    price        DECIMAL(10,2),
    qty          INT DEFAULT 1,
    CONSTRAINT fk_oi_order     FOREIGN KEY (order_id)     REFERENCES orders(id)     ON DELETE CASCADE,
    CONSTRAINT fk_oi_menuitem  FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================================
-- SEED DATA
-- ============================================================

-- -----------------------------------------------------------
-- Restaurants
-- -----------------------------------------------------------
INSERT INTO restaurants (id, name, cuisine, category, address, hours, rating, description, image_url) VALUES
(1, 'The Revolving Restaurant', 'International', 'International',
 'Cairo Tower, Zamalek, Cairo',
 '12:00 PM - 12:00 AM', 4.9,
 'Dine high above Cairo with a 360° panoramic view as the restaurant slowly revolves around the iconic Cairo Tower.',
 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80'),

(2, 'Le Petite Chef', 'French', 'French',
 'Four Seasons Hotel Nile Plaza, Garden City, Cairo',
 '05:00 PM - 11:00 PM', 4.8,
 'An extraordinary dining experience featuring the world-famous miniature chef show projected directly onto your table, paired with an exquisite French tasting menu.',
 'https://images.unsplash.com/photo-1550966871-3ed3cdb5ed0c?auto=format&fit=crop&w=800&q=80'),

(3, 'Mo Bistro', 'Egyptian', 'Egyptian',
 '22 El Gezira St, Zamalek, Cairo',
 '10:00 AM - 11:30 PM', 4.7,
 'A beloved Zamalek neighbourhood bistro blending authentic Egyptian flavours with a modern, welcoming atmosphere.',
 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=800&q=80');

-- -----------------------------------------------------------
-- Users — Admin
-- -----------------------------------------------------------
INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES
('System', 'Admin', 'admin@savoure.com', MD5('AdminSecurePass123!'), 'admin');

-- Users — Staff  (IDs will be 2-5)
INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES
('Nour',    'Khalil',  'nour.khalil@revolvingrestaurant.com', MD5('Password123!'), 'staff'),
('Tarek',   'Mansour', 'tarek.mansour@lepetitechef.com',      MD5('Password123!'), 'staff'),
('Pierre',  'Dubois',  'pierre.dubois@lepetitechef.com',      MD5('Password123!'), 'staff'),
('Michael', 'Ross',    'michael.ross@mobistro.com',           MD5('Password123!'), 'staff');

-- Users — Customers (IDs will be 6-9)
INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES
('Sarah',   'Hassan',  'sarah.hassan@example.com',   MD5('CustomerPass123!'), 'customer'),
('Youssef', 'Ali',     'youssef.ali@example.com',    MD5('CustomerPass123!'), 'customer'),
('Alice',   'Johnson', 'alice.johnson@example.com',  MD5('CustomerPass123!'), 'customer'),
('David',   'Smith',   'david.smith@example.com',    MD5('CustomerPass123!'), 'customer');

-- -----------------------------------------------------------
-- Staff assignments
-- -----------------------------------------------------------
INSERT INTO staff_assignments (user_id, restaurant_id) VALUES
(2, 1),  -- Nour   → The Revolving Restaurant
(3, 2),  -- Tarek  → Le Petite Chef
(4, 2),  -- Pierre → Le Petite Chef
(5, 3);  -- Michael→ Mo Bistro

-- -----------------------------------------------------------
-- Menu sections
-- -----------------------------------------------------------
-- Restaurant 1 — The Revolving Restaurant
INSERT INTO menu_sections (id, restaurant_id, name, icon, sort_order) VALUES
(1,  1, 'Starters',      'utensils',     1),
(2,  1, 'Mains',         'chef-hat',     2),
(3,  1, 'Desserts',      'cake',         3),
(4,  1, 'Tasting Menu',  'star',         4),
-- Restaurant 2 — Le Petite Chef
(5,  2, 'The Petit Chef Experience', 'magic',   1),
(6,  2, 'Add-Ons',                   'plus',    2),
-- Restaurant 3 — Mo Bistro
(7,  3, 'Soups & Starters', 'soup',      1),
(8,  3, 'Mains',            'utensils',  2),
(9,  3, 'Desserts',         'cake',      3);

-- -----------------------------------------------------------
-- Menu items
-- -----------------------------------------------------------
-- Restaurant 1: Starters (section 1)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(1, 'Crab Bisque',                 'Rich bisque with fresh crab & cream',                620.00, 1),
(1, 'Wild Mushroom Velouté',       'Velvety wild mushroom soup with truffle oil',         540.00, 2),
(1, 'Grilled Shrimp & Coconut Sauce', 'Juicy shrimp with aromatic coconut sauce',        780.00, 3);

-- Restaurant 1: Mains (section 2)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(2, 'Dry-Aged Rib Eye Steak', '300g prime rib eye, roasted potatoes',                  1650.00, 1),
(2, 'Pan-Seared Sea Bass',    'Atlantic sea bass, lemon butter, seasonal greens',       1180.00, 2),
(2, 'Duck Breast',            'Confit duck breast, orange glaze, dauphinoise potatoes', 1380.00, 3),
(2, 'Chicken Risotto',        'Creamy Arborio risotto with grilled chicken & parmesan',  950.00, 4),
(2, 'Grilled Salmon',         'Norwegian salmon fillet, herb crust, asparagus',         1120.00, 5);

-- Restaurant 1: Desserts (section 3)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(3, 'Chocolate Fondant', 'Warm chocolate fondant with vanilla ice cream', 420.00, 1),
(3, 'Apple Tart',        'Classic French tarte Tatin with caramel sauce',  380.00, 2);

-- Restaurant 1: Tasting Menu (section 4)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(4, '3-Course Tasting Menu', 'Starter, main & dessert from our seasonal menu', 1800.00, 1),
(4, '4-Course Tasting Menu', 'Amuse-bouche, starter, main & dessert',          2200.00, 2);

-- Restaurant 2: The Petit Chef Experience (section 5)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(5, 'Classic Menu',     'The iconic miniature chef show with 4-course French dinner',   2500.00, 1),
(5, 'Premium Menu',     'Enhanced experience with premium ingredients & wine pairing',   3500.00, 2),
(5, 'Vegetarian Menu',  'Full Petit Chef show with vegetarian 4-course dinner',          2500.00, 3);

-- Restaurant 2: Add-Ons (section 6)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(6, 'Celebration Cake', 'Custom celebration cake delivered to your table', 1000.00, 1);

-- Restaurant 3: Soups & Starters (section 7)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(7, 'Mo''s Bistro Almond Soup', 'Creamy Egyptian almond soup with spiced croutons', 195.00, 1),
(7, 'Chicken Mushroom Soup',   'Hearty chicken & mushroom soup with fresh herbs',    255.00, 2),
(7, 'Shrimp Cocktail',         'Classic shrimp cocktail with Marie Rose sauce',       420.00, 3);

-- Restaurant 3: Mains (section 8)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(8, 'Lamb Shank',          'Slow-braised lamb shank with saffron rice',               890.00, 1),
(8, 'Mushroom Risotto',    'Creamy risotto with wild mushrooms & truffle oil',         520.00, 2),
(8, 'Steak Flank',         'Grilled flank steak with chimichurri & fries',            780.00, 3),
(8, 'Chinese Beef Noodles','Wok-tossed beef noodles in savory soy-ginger sauce',      580.00, 4);

-- Restaurant 3: Desserts (section 9)
INSERT INTO menu_items (section_id, name, description, price, sort_order) VALUES
(9, 'Tiramisu', 'Classic Italian tiramisu with mascarpone & espresso', 290.00, 1);

-- -----------------------------------------------------------
-- Tables (12 per restaurant, seat pattern: 2,4,2,6,4,2,8,4,2,4,6,2)
-- -----------------------------------------------------------
-- Restaurant 1
INSERT INTO tables (restaurant_id, table_number, seats) VALUES
(1,1,2),(1,2,4),(1,3,2),(1,4,6),(1,5,4),(1,6,2),
(1,7,8),(1,8,4),(1,9,2),(1,10,4),(1,11,6),(1,12,2);
-- Restaurant 2
INSERT INTO tables (restaurant_id, table_number, seats) VALUES
(2,1,2),(2,2,4),(2,3,2),(2,4,6),(2,5,4),(2,6,2),
(2,7,8),(2,8,4),(2,9,2),(2,10,4),(2,11,6),(2,12,2);
-- Restaurant 3
INSERT INTO tables (restaurant_id, table_number, seats) VALUES
(3,1,2),(3,2,4),(3,3,2),(3,4,6),(3,5,4),(3,6,2),
(3,7,8),(3,8,4),(3,9,2),(3,10,4),(3,11,6),(3,12,2);

-- -----------------------------------------------------------
-- Sample reservations (~6 per restaurant)
-- -----------------------------------------------------------
-- Restaurant 1 — The Revolving Restaurant
INSERT INTO reservations (ref_code, user_id, restaurant_id, date, start_hour, end_hour, guests, seating, notes, status) VALUES
('RSV-001', 6, 1, '2026-12-05', 19, 21, 2, 'Indoor',  'Window seat preferred',           'upcoming'),
('RSV-002', 7, 1, '2026-12-06', 20, 22, 4, 'Indoor',  'Anniversary dinner, surprise cake','upcoming'),
('RSV-003', 8, 1, '2026-12-07', 18, 20, 2, 'Indoor',  NULL,                              'upcoming'),
('RSV-004', 9, 1, '2026-11-20', 19, 21, 6, 'Indoor',  'Birthday celebration',            'past'),
('RSV-005', 6, 1, '2026-11-15', 20, 22, 2, 'Indoor',  NULL,                              'past'),
('RSV-006', 7, 1, '2026-12-10', 21, 23, 4, 'Indoor',  'Late dinner',                     'upcoming');

-- Restaurant 2 — Le Petite Chef
INSERT INTO reservations (ref_code, user_id, restaurant_id, date, start_hour, end_hour, guests, seating, notes, status) VALUES
('RSV-007', 6, 2, '2026-12-05', 18, 21, 2, 'Indoor',  'First visit, excited!',           'upcoming'),
('RSV-008', 8, 2, '2026-12-08', 19, 22, 4, 'Indoor',  'Please note nut allergy',         'upcoming'),
('RSV-009', 9, 2, '2026-12-09', 17, 20, 2, 'Indoor',  NULL,                              'upcoming'),
('RSV-010', 7, 2, '2026-11-22', 18, 21, 4, 'Indoor',  NULL,                              'past'),
('RSV-011', 9, 2, '2026-11-28', 19, 22, 2, 'Indoor',  'Vegetarian menu requested',       'past'),
('RSV-012', 6, 2, '2026-12-15', 18, 21, 6, 'Indoor',  'Corporate event',                 'upcoming');

-- Restaurant 3 — Mo Bistro
INSERT INTO reservations (ref_code, user_id, restaurant_id, date, start_hour, end_hour, guests, seating, notes, status) VALUES
('RSV-013', 7, 3, '2026-12-04', 13, 15, 2, 'Outdoor', 'Brunch outing',                   'upcoming'),
('RSV-014', 8, 3, '2026-12-06', 19, 21, 4, 'Indoor',  NULL,                              'upcoming'),
('RSV-015', 9, 3, '2026-12-07', 20, 22, 6, 'Outdoor', 'Large group, garden seating',     'upcoming'),
('RSV-016', 6, 3, '2026-11-18', 12, 14, 2, 'Indoor',  NULL,                              'past'),
('RSV-017', 7, 3, '2026-11-25', 19, 21, 4, 'Outdoor', NULL,                              'past'),
('RSV-018', 8, 3, '2026-12-20', 20, 22, 2, 'Indoor',  'Special dietary requirements',    'upcoming');
