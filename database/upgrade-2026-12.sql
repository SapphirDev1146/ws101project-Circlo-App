-- Circlo upgrade, December 2026: timelines, verification, reviews, donation photos.
--
-- Run this ONCE on a database that was created from an older circlo.sql.
-- It keeps every existing row. (A fresh install only needs circlo.sql.)
--
-- XAMPP:        C:\xampp\php\php.exe database\upgrade.php
-- InfinityFree: phpMyAdmin → choose your database → SQL tab → paste this file → Go.
--               Remove the "USE circlo_db;" line first: your database has another name.

USE circlo_db;

-- Sign-in events and item verification get their own areas in the activity log.
ALTER TABLE activity_logs
  MODIFY entity_type ENUM('items','requests','incidents','donations','admin','account','verifications') NOT NULL,
  ADD INDEX idx_log_actor (actor_id, created_at);

UPDATE activity_logs SET entity_type = 'account'
  WHERE action IN ('Failed login', 'Created an account', 'Verified an email');

-- Items: when an admin verified the item.
ALTER TABLE items
  ADD COLUMN verified_at DATETIME NULL AFTER hidden_reason;

-- Help requests: admins can decline, with a note and who reviewed it.
ALTER TABLE assistance_requests
  MODIFY status ENUM('pending','in_progress','resolved','declined') NOT NULL DEFAULT 'pending',
  ADD COLUMN review_note VARCHAR(300) NULL AFTER status,
  ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER review_note,
  ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
  ADD CONSTRAINT fk_assist_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Donation offers: a photo of the item, and admin review.
ALTER TABLE donation_offers
  ADD COLUMN photo_path VARCHAR(255) NULL AFTER note,
  MODIFY status ENUM('pending','accepted','delivered','declined') NOT NULL DEFAULT 'pending',
  ADD COLUMN review_note VARCHAR(300) NULL AFTER status,
  ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER review_note,
  ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
  ADD CONSTRAINT fk_offer_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Every status change of an item request, with its time.
CREATE TABLE IF NOT EXISTS item_request_events (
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

-- Owners ask admins to verify an item.
CREATE TABLE IF NOT EXISTS item_verifications (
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

-- Give existing requests a starting history: when they were sent, and their
-- current status at the time it last changed.
INSERT INTO item_request_events (request_id, status, actor_id, created_at)
  SELECT request_id, 'pending', requester_id, created_at FROM item_requests;
INSERT INTO item_request_events (request_id, status, actor_id, created_at)
  SELECT request_id, status, NULL, updated_at FROM item_requests WHERE status <> 'pending';
