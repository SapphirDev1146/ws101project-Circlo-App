CREATE DATABASE IF NOT EXISTS circlo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE circlo_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs, donation_offers, assistance_requests, disaster_incidents,
  item_verifications, item_request_events, handovers, item_requests, items, categories,
  email_verifications, users;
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
  pickup_spot    VARCHAR(120) NOT NULL,
  image_path     VARCHAR(255) NULL,
  listing_status ENUM('available','reserved','given','lent','hidden') NOT NULL DEFAULT 'available',
  hidden_reason  ENUM('removed_by_owner','hidden_by_admin') NULL,
  verified_at    DATETIME NULL,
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

CREATE TABLE item_request_events (
  event_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  BIGINT UNSIGNED NOT NULL,
  status      ENUM('pending','accepted','declined','completed','cancelled') NOT NULL,
  actor_id    BIGINT UNSIGNED NULL,
  note        VARCHAR(160) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reqevent_request FOREIGN KEY (request_id) REFERENCES item_requests(request_id) ON DELETE CASCADE,
  CONSTRAINT fk_reqevent_actor   FOREIGN KEY (actor_id)   REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_reqevent_request (request_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE item_verifications (
  verification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id         BIGINT UNSIGNED NOT NULL,
  requested_by    BIGINT UNSIGNED NOT NULL,
  reason          ENUM('authenticity','condition','safety','ownership') NOT NULL,
  details         VARCHAR(500) NOT NULL,
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  review_note     VARCHAR(300) NULL,
  reviewed_by     BIGINT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_itemver_item      FOREIGN KEY (item_id)      REFERENCES items(item_id),
  CONSTRAINT fk_itemver_requester FOREIGN KEY (requested_by) REFERENCES users(user_id),
  CONSTRAINT fk_itemver_reviewer  FOREIGN KEY (reviewed_by)  REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_itemver_status (status, created_at),
  INDEX idx_itemver_item (item_id)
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
  status          ENUM('pending','in_progress','resolved','declined') NOT NULL DEFAULT 'pending',
  review_note     VARCHAR(300) NULL,
  reviewed_by     BIGINT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_assist_requester FOREIGN KEY (requester_id) REFERENCES users(user_id),
  CONSTRAINT fk_assist_incident  FOREIGN KEY (incident_id)  REFERENCES disaster_incidents(incident_id) ON DELETE SET NULL,
  CONSTRAINT fk_assist_reviewer  FOREIGN KEY (reviewed_by)  REFERENCES users(user_id) ON DELETE SET NULL,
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
  photo_path  VARCHAR(255) NULL,
  status      ENUM('pending','accepted','delivered','declined') NOT NULL DEFAULT 'pending',
  review_note VARCHAR(300) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_offer_request FOREIGN KEY (request_id) REFERENCES assistance_requests(request_id),
  CONSTRAINT fk_offer_donor   FOREIGN KEY (donor_id)   REFERENCES users(user_id),
  CONSTRAINT fk_offer_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_offer_status (status)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  activity_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    BIGINT UNSIGNED NULL,
  action      VARCHAR(100) NOT NULL,
  entity_type ENUM('items','requests','incidents','donations','admin','account','verifications') NOT NULL,
  entity_id   BIGINT UNSIGNED NULL,
  details     VARCHAR(500) NULL,
  ip_address  VARCHAR(45)  NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_actor FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_log_created (created_at),
  INDEX idx_log_entity (entity_type, entity_id),
  INDEX idx_log_actor (actor_id, created_at)
) ENGINE=InnoDB;

INSERT INTO categories (category_id, category_name, slug, icon) VALUES
(1, 'Furniture', 'furniture', 'armchair'),
(2, 'Appliances', 'appliances', 'plug'),
(3, 'Kitchen', 'kitchen', 'cooking-pot'),
(4, 'Clothing', 'clothing', 'shirt'),
(5, 'Books and school', 'books-school', 'book-open'),
(6, 'Baby and kids', 'baby-kids', 'baby'),
(7, 'Tools', 'tools', 'wrench');