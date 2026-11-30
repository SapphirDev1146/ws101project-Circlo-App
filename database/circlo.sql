-- Circlo database for XAMPP / phpMyAdmin
-- Import this file, then open http://localhost/CircloApp/

CREATE DATABASE IF NOT EXISTS circlo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE circlo_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs, donation_offers, assistance_requests, disaster_incidents,
  handovers, item_requests, items, categories, email_verifications, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name         VARCHAR(120) NOT NULL,
  email             VARCHAR(190) NOT NULL UNIQUE,
  password_hash     VARCHAR(255) NOT NULL,
  zone              VARCHAR(20)  NULL,
  role              ENUM('member','admin') NOT NULL DEFAULT 'member',
  account_status    ENUM('active','deactivated') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role_status (role, account_status)
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  verification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         BIGINT UNSIGNED NOT NULL,
  code_hash       VARCHAR(255) NOT NULL,
  attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  sent_at         DATETIME NOT NULL,
  expires_at      DATETIME NOT NULL,
  used_at         DATETIME NULL,
  CONSTRAINT fk_verif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_verif_user (user_id, sent_at)
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(40)  NOT NULL UNIQUE,
  slug          VARCHAR(60)  NOT NULL UNIQUE,
  icon          VARCHAR(40)  NOT NULL DEFAULT 'tag',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE items (
  item_id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id       BIGINT UNSIGNED NOT NULL,
  category_id    INT UNSIGNED NOT NULL,
  title          VARCHAR(80)  NOT NULL,
  description    VARCHAR(500) NULL,
  listing_type   ENUM('give','lend') NOT NULL,
  quantity       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  zone           VARCHAR(20)  NOT NULL,
  image_path     VARCHAR(255) NULL,
  listing_status ENUM('available','reserved','given','lent','hidden') NOT NULL DEFAULT 'available',
  hidden_reason  ENUM('removed_by_owner','hidden_by_admin') NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_owner    FOREIGN KEY (owner_id)    REFERENCES users(user_id),
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
  INDEX idx_items_browse (listing_status, category_id, listing_type, zone),
  INDEX idx_items_owner (owner_id)
) ENGINE=InnoDB;

CREATE TABLE item_requests (
  request_id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id      BIGINT UNSIGNED NOT NULL,
  requester_id BIGINT UNSIGNED NOT NULL,
  message      VARCHAR(300) NOT NULL,
  pickup_date  DATE NULL,
  status       ENUM('pending','accepted','declined','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_req_item      FOREIGN KEY (item_id)      REFERENCES items(item_id),
  CONSTRAINT fk_req_requester FOREIGN KEY (requester_id) REFERENCES users(user_id),
  INDEX idx_req_item_status (item_id, status),
  INDEX idx_req_requester (requester_id)
) ENGINE=InnoDB;

CREATE TABLE handovers (
  handover_id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id    BIGINT UNSIGNED NOT NULL UNIQUE,
  handover_date DATE NOT NULL,
  outcome       ENUM('given','lent') NOT NULL,
  return_date   DATE NULL,
  place         VARCHAR(80)  NULL,
  notes         VARCHAR(300) NULL,
  returned_at   DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_handover_request FOREIGN KEY (request_id) REFERENCES item_requests(request_id)
) ENGINE=InnoDB;

CREATE TABLE disaster_incidents (
  incident_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reported_by     BIGINT UNSIGNED NOT NULL,
  incident_type   ENUM('flood','fire','typhoon','earthquake','other') NOT NULL,
  zone            VARCHAR(20)  NOT NULL,
  incident_date   DATE NOT NULL,
  people_affected SMALLINT UNSIGNED NULL,
  description     VARCHAR(1000) NOT NULL,
  contact_number  VARCHAR(16)  NOT NULL,
  photo_path      VARCHAR(255) NULL,
  status          ENUM('reported','verified','rejected','resolved') NOT NULL DEFAULT 'reported',
  review_note     VARCHAR(300) NULL,
  reviewed_by     BIGINT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_inc_reporter FOREIGN KEY (reported_by) REFERENCES users(user_id),
  CONSTRAINT fk_inc_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_inc_status_type (status, incident_type)
) ENGINE=InnoDB;

CREATE TABLE assistance_requests (
  request_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id    BIGINT UNSIGNED NOT NULL,
  incident_id     BIGINT UNSIGNED NULL,
  need            VARCHAR(80)  NOT NULL,
  quantity_text   VARCHAR(40)  NOT NULL,
  incident_type   ENUM('flood','fire','typhoon','earthquake','other') NOT NULL,
  people          TINYINT UNSIGNED NOT NULL,
  zone            VARCHAR(20)  NOT NULL,
  urgency         ENUM('high','medium','low') NOT NULL,
  details         VARCHAR(500) NULL,
  status          ENUM('pending','in_progress','resolved') NOT NULL DEFAULT 'pending',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_assist_requester FOREIGN KEY (requester_id) REFERENCES users(user_id),
  CONSTRAINT fk_assist_incident  FOREIGN KEY (incident_id)  REFERENCES disaster_incidents(incident_id) ON DELETE SET NULL,
  INDEX idx_assist_order (status, urgency, created_at)
) ENGINE=InnoDB;

CREATE TABLE donation_offers (
  offer_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  BIGINT UNSIGNED NOT NULL,
  donor_id    BIGINT UNSIGNED NOT NULL,
  offer       VARCHAR(80)  NOT NULL,
  quantity    SMALLINT UNSIGNED NOT NULL,
  delivery    ENUM('drop-off','pick-up') NOT NULL,
  ready_date  DATE NOT NULL,
  note        VARCHAR(300) NULL,
  status      ENUM('pending','accepted','delivered') NOT NULL DEFAULT 'pending',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_offer_request FOREIGN KEY (request_id) REFERENCES assistance_requests(request_id),
  CONSTRAINT fk_offer_donor   FOREIGN KEY (donor_id)   REFERENCES users(user_id),
  INDEX idx_offer_status (status)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  activity_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    BIGINT UNSIGNED NULL,
  action      VARCHAR(100) NOT NULL,
  entity_type ENUM('items','requests','incidents','donations','admin') NOT NULL,
  entity_id   BIGINT UNSIGNED NULL,
  details     VARCHAR(500) NULL,
  ip_address  VARCHAR(45)  NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_actor FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_log_created (created_at),
  INDEX idx_log_entity (entity_type, entity_id)
) ENGINE=InnoDB;

-- Password for every sample account: Circlo123
INSERT INTO users (user_id, full_name, email, password_hash, zone, role, account_status, email_verified_at, created_at) VALUES
(1, 'Liza Ramos', 'admin@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-1', 'admin', 'active', '2026-03-01 09:00:00', '2026-03-01 09:00:00'),
(2, 'Maria Santos', 'maria@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-3', 'member', 'active', '2026-03-12 10:00:00', '2026-03-12 10:00:00'),
(3, 'Ana Cruz', 'ana@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-3', 'member', 'active', '2026-04-02 10:00:00', '2026-04-02 10:00:00'),
(4, 'Jun Reyes', 'jun@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-2', 'member', 'active', '2026-04-08 10:00:00', '2026-04-08 10:00:00'),
(5, 'Ben Tan', 'ben@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-4', 'member', 'active', '2026-05-01 10:00:00', '2026-05-01 10:00:00'),
(6, 'Rosa Uy', 'rosa@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-1', 'member', 'active', '2026-05-04 10:00:00', '2026-05-04 10:00:00'),
(7, 'Paolo Lim', 'paolo@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-2', 'member', 'active', '2026-06-01 10:00:00', '2026-06-01 10:00:00'),
(8, 'Carlo Diaz', 'carlo@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-5', 'member', 'deactivated', '2026-06-15 10:00:00', '2026-06-15 10:00:00'),
(9, 'Elena Ramos', 'elena@circlo.test', '$2y$10$3XF1/gb1LKYG4dIzN0r7VOV4fx5oBeFUhKbQf26fu744wHYRQiNTC', 'zone-2', 'member', 'active', '2026-07-01 10:00:00', '2026-07-01 10:00:00');

INSERT INTO categories (category_id, category_name, slug, icon) VALUES
(1, 'Furniture', 'furniture', 'armchair'),
(2, 'Appliances', 'appliances', 'plug'),
(3, 'Kitchen', 'kitchen', 'cooking-pot'),
(4, 'Clothing', 'clothing', 'shirt'),
(5, 'Books and school', 'books-school', 'book-open'),
(6, 'Baby and kids', 'baby-kids', 'baby'),
(7, 'Tools', 'tools', 'wrench');

INSERT INTO items (item_id, owner_id, category_id, title, description, listing_type, quantity, zone, listing_status, created_at) VALUES
(1, 2, 1, 'Study table', 'Wooden, fits a small room.', 'give', 1, 'zone-3', 'available', '2026-11-25 09:00:00'),
(2, 2, 2, 'Electric fan', 'Stand fan with three speeds. Works well.', 'lend', 1, 'zone-1', 'available', '2026-11-24 09:00:00'),
(3, 7, 3, 'Rice cooker', 'Cooks up to 5 cups. Inner pot included.', 'give', 1, 'zone-2', 'available', '2026-11-23 09:00:00'),
(4, 3, 4, 'Kids'' raincoats, set of 3', 'Sizes 4 to 8, yellow and blue.', 'give', 3, 'zone-5', 'available', '2026-11-22 09:00:00'),
(5, 9, 1, 'Plastic chairs, set of 4', 'Good for parties and meetings.', 'lend', 4, 'zone-2', 'available', '2026-11-22 11:00:00'),
(6, 4, 5, 'Grade 5 textbooks', 'Math, Science and English, 2025 edition.', 'give', 3, 'zone-4', 'available', '2026-11-21 09:00:00'),
(7, 5, 7, 'Power drill', 'Cordless, with two batteries and bits.', 'lend', 1, 'zone-1', 'available', '2026-11-20 09:00:00'),
(8, 6, 6, 'Baby stroller', 'Folds flat. Rain cover included.', 'give', 1, 'zone-3', 'available', '2026-11-19 09:00:00'),
(9, 1, 3, 'Cooking pots, set of 3', 'Stainless steel, small to large.', 'give', 3, 'zone-4', 'available', '2026-11-18 09:00:00'),
(10, 5, 7, 'Folding ladder', 'Six steps, aluminum, light to carry.', 'lend', 1, 'zone-5', 'available', '2026-11-17 09:00:00'),
(11, 3, 4, 'School uniforms, size 10', 'Two sets, washed and ironed.', 'give', 2, 'zone-1', 'available', '2026-11-16 09:00:00'),
(12, 6, 1, 'Bookshelf', 'Five shelves, light wood.', 'give', 1, 'zone-2', 'available', '2026-11-15 09:00:00'),
(13, 2, 6, 'Baby clothes, bundle', 'Washed clothes for a baby, sizes 6 to 12 months.', 'give', 1, 'zone-3', 'reserved', '2026-11-14 09:00:00'),
(14, 2, 4, 'Umbrellas', 'Two compact umbrellas.', 'lend', 2, 'zone-3', 'lent', '2026-11-12 09:00:00'),
(15, 2, 1, 'Plastic storage boxes', 'Three boxes with lids.', 'give', 3, 'zone-3', 'given', '2026-11-10 09:00:00');

INSERT INTO item_requests (request_id, item_id, requester_id, message, pickup_date, status, created_at) VALUES
(1, 2, 3, 'Can I borrow it for two weeks? Our fan broke.', '2026-11-28', 'pending', '2026-11-26 18:02:00'),
(2, 1, 4, 'For my son''s schoolwork. I can pick it up this weekend.', '2026-11-29', 'pending', '2026-11-25 15:00:00'),
(3, 13, 1, 'These would help a lot, thank you!', '2026-11-24', 'accepted', '2026-11-22 12:00:00'),
(4, 15, 8, 'For our evacuation supplies.', '2026-11-18', 'completed', '2026-11-16 12:00:00'),
(5, 3, 2, 'Our cooker stopped working. I can pick it up after class.', '2026-11-28', 'pending', '2026-11-26 10:00:00'),
(6, 7, 2, 'I need it for a weekend repair, then I can return it.', '2026-11-27', 'accepted', '2026-11-20 14:00:00'),
(7, 12, 2, 'Would this fit a small bedroom?', '2026-11-20', 'declined', '2026-11-15 16:00:00');

INSERT INTO handovers (request_id, handover_date, outcome, place, notes, created_at) VALUES
(4, '2026-11-18', 'given', 'Barangay hall', 'Handed over three boxes.', '2026-11-18 16:00:00');

INSERT INTO disaster_incidents (incident_id, reported_by, incident_type, zone, incident_date, people_affected, description, contact_number, status, review_note, reviewed_by, reviewed_at, created_at) VALUES
(1, 2, 'flood', 'zone-3', '2026-11-27', 20, 'Floodwater reached knee height on Mabini Street. Six houses are flooded and families moved to the barangay hall.', '+639171234567', 'reported', NULL, NULL, NULL, '2026-11-27 08:00:00'),
(2, 5, 'fire', 'zone-4', '2026-11-26', 8, 'A kitchen fire spread to two rooms. The family is staying with relatives.', '+639181112233', 'reported', NULL, NULL, NULL, '2026-11-26 11:05:00'),
(3, 6, 'typhoon', 'zone-1', '2026-11-25', 15, 'Roofs were damaged along the river. Households need water and tarps.', '+639191234567', 'reported', NULL, NULL, NULL, '2026-11-25 09:30:00'),
(4, 2, 'flood', 'zone-3', '2026-11-24', 20, 'Earlier flood report for Zone 3. Families are still in the hall.', '+639171234567', 'verified', 'Called the reporter. The flood is real.', 1, '2026-11-24 18:00:00', '2026-11-24 09:00:00'),
(5, 2, 'fire', 'zone-2', '2026-11-10', 5, 'A small fire last week. The family has a place to stay now.', '+639171234567', 'resolved', 'Help already arrived.', 1, '2026-11-12 10:00:00', '2026-11-10 09:00:00'),
(6, 2, 'typhoon', 'zone-1', '2026-11-02', 4, 'Report could not be confirmed with the barangay.', '+639171234567', 'rejected', 'Could not confirm this report.', 1, '2026-11-03 10:00:00', '2026-11-02 09:00:00');

INSERT INTO assistance_requests (request_id, requester_id, incident_id, need, quantity_text, incident_type, people, zone, urgency, details, status, created_at) VALUES
(1, 6, 3, 'Food containers for evacuees', '40 containers', 'flood', 20, 'zone-3', 'high', 'Families at the hall need containers for cooked food.', 'in_progress', '2026-11-26 08:00:00'),
(2, 3, NULL, 'Drinking water for 15 households', '60 gallons', 'typhoon', 15, 'zone-1', 'high', 'The water line is still down.', 'pending', '2026-11-27 07:00:00'),
(3, 5, 2, 'Blankets for a family of 8', '10 blankets', 'fire', 8, 'zone-2', 'medium', 'Nights are cold in the temporary room.', 'in_progress', '2026-11-24 08:00:00'),
(4, 4, NULL, 'Hygiene kits for the evacuation center', '30 hygiene kits', 'flood', 30, 'zone-3', 'medium', 'Soap, toothbrushes and towels.', 'pending', '2026-11-25 08:00:00'),
(5, 3, NULL, 'School supplies for children', '12 school kits', 'flood', 12, 'zone-4', 'low', 'Notebooks and pencils so classes can continue.', 'pending', '2026-11-21 08:00:00'),
(6, 9, NULL, 'Mattresses for a family of 5', '3 mattresses', 'fire', 5, 'zone-5', 'low', 'They are sleeping on the floor.', 'pending', '2026-11-22 08:00:00'),
(7, 2, NULL, 'Drinking water for 4 people', '4 gallons', 'typhoon', 4, 'zone-1', 'high', 'Our container is empty.', 'pending', '2026-11-27 09:00:00'),
(8, 2, 5, 'Blankets for 3 children', '3 blankets', 'fire', 3, 'zone-2', 'medium', 'Already received.', 'resolved', '2026-11-11 09:00:00');

INSERT INTO donation_offers (offer_id, request_id, donor_id, offer, quantity, delivery, ready_date, note, status, created_at) VALUES
(1, 3, 2, 'Blankets', 10, 'drop-off', '2026-11-28', 'Clean blankets from our cabinet.', 'pending', '2026-11-26 16:00:00'),
(2, 1, 4, 'Food containers', 15, 'drop-off', '2026-11-27', 'Plastic containers with lids.', 'pending', '2026-11-26 16:30:00'),
(3, 1, 2, 'Food containers', 20, 'pick-up', '2026-11-27', 'Can be picked up in Zone 3.', 'accepted', '2026-11-21 10:00:00'),
(4, 2, 1, 'Gallons of water', 6, 'drop-off', '2026-11-28', 'Sealed gallons.', 'pending', '2026-11-27 11:00:00'),
(5, 5, 2, 'School kits', 5, 'drop-off', '2026-11-22', 'Notebooks, pencils and crayons.', 'delivered', '2026-11-12 10:00:00');

INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, details, created_at) VALUES
(2, 'Posted an item', 'items', 1, 'Study table', '2026-11-25 09:14:00'),
(3, 'Requested an item', 'requests', 1, 'Electric fan', '2026-11-26 18:02:00'),
(4, 'Offered a donation', 'donations', 2, '15 food containers', '2026-11-26 16:30:00'),
(5, 'Reported an incident', 'incidents', 2, 'Fire · Zone 4', '2026-11-26 11:05:00'),
(1, 'Verified an incident', 'admin', 4, 'Flood · Zone 3', '2026-11-25 20:12:00'),
(1, 'Changed a status', 'admin', 1, 'Food containers for evacuees → In progress', '2026-11-27 08:40:00'),
(2, 'Recorded a handover', 'requests', 4, 'Plastic storage boxes given', '2026-11-18 16:10:00');
