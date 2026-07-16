-- ============================================================
-- Parcel Delivery Management System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS parcel_delivery_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE parcel_delivery_system;

-- ------------------------------------------------------------
-- users
-- Holds login credentials for both admins and riders.
-- Rider-specific fields live in the "riders" table.
-- ------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    role           ENUM('admin', 'rider') NOT NULL DEFAULT 'rider',
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    phone          VARCHAR(20)  DEFAULT NULL,
    profile_photo  VARCHAR(255) DEFAULT NULL,
    account_status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- riders
-- Extended profile + live status for users with role = 'rider'
-- ------------------------------------------------------------
CREATE TABLE riders (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id               INT UNSIGNED NOT NULL UNIQUE,
    vehicle_type          VARCHAR(50)  DEFAULT NULL,
    vehicle_plate_number  VARCHAR(30)  DEFAULT NULL,
    availability_status   ENUM('online', 'offline') NOT NULL DEFAULT 'offline',
    current_latitude      DECIMAL(10,7) DEFAULT NULL,
    current_longitude     DECIMAL(10,7) DEFAULT NULL,
    last_location_update  DATETIME DEFAULT NULL,
    total_deliveries      INT UNSIGNED NOT NULL DEFAULT 0,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- parcels
-- ------------------------------------------------------------
CREATE TABLE parcels (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_number     VARCHAR(30) NOT NULL UNIQUE,
    sender_name         VARCHAR(100) NOT NULL,
    sender_phone        VARCHAR(20)  NOT NULL,
    sender_address      VARCHAR(255) NOT NULL,
    receiver_name       VARCHAR(100) NOT NULL,
    receiver_phone      VARCHAR(20)  NOT NULL,
    receiver_address    VARCHAR(255) NOT NULL,
    parcel_description  VARCHAR(255) DEFAULT NULL,
    weight_kg           DECIMAL(6,2) DEFAULT NULL,
    cod_amount          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status              ENUM('pending', 'out_for_delivery', 'delivered', 'failed') NOT NULL DEFAULT 'pending',
    rider_id            INT UNSIGNED DEFAULT NULL,
    created_by          INT UNSIGNED NOT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_parcels_rider   FOREIGN KEY (rider_id)   REFERENCES riders(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_creator FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE RESTRICT,
    INDEX idx_parcels_status (status),
    INDEX idx_parcels_rider (rider_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- parcel_status_history
-- Full audit trail of every status change on a parcel
-- ------------------------------------------------------------
CREATE TABLE parcel_status_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id   INT UNSIGNED NOT NULL,
    status      ENUM('pending', 'out_for_delivery', 'delivered', 'failed') NOT NULL,
    remarks     VARCHAR(500) DEFAULT NULL,
    updated_by  INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_parcel FOREIGN KEY (parcel_id)  REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user   FOREIGN KEY (updated_by) REFERENCES users(id)   ON DELETE RESTRICT,
    INDEX idx_history_parcel (parcel_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- rider_locations
-- Time-series GPS pings, used to reconstruct route history
-- ------------------------------------------------------------
CREATE TABLE rider_locations (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rider_id    INT UNSIGNED NOT NULL,
    latitude    DECIMAL(10,7) NOT NULL,
    longitude   DECIMAL(10,7) NOT NULL,
    accuracy    DECIMAL(6,2) DEFAULT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_locations_rider FOREIGN KEY (rider_id) REFERENCES riders(id) ON DELETE CASCADE,
    INDEX idx_locations_rider_time (rider_id, recorded_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- delivery_photos
-- Proof-of-delivery images captured by the rider
-- ------------------------------------------------------------
CREATE TABLE delivery_photos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id    INT UNSIGNED NOT NULL,
    rider_id     INT UNSIGNED NOT NULL,
    photo_path   VARCHAR(255) NOT NULL,
    remarks      VARCHAR(500) DEFAULT NULL,
    uploaded_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photos_parcel FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_photos_rider  FOREIGN KEY (rider_id)  REFERENCES riders(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- activity_logs
-- General audit log for logins, status toggles, admin actions
-- ------------------------------------------------------------
CREATE TABLE activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED DEFAULT NULL,
    action      VARCHAR(100) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    ip_address  VARCHAR(45) DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_logs_user (user_id),
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Seed data: one admin account + two sample riders
-- Default password for all seeded accounts is: Password123!
-- (hash generated with PHP password_hash, bcrypt)
-- ------------------------------------------------------------
INSERT INTO users (username, password, role, full_name, email, phone) VALUES
('admin',   '$2y$10$vaxu1alOSj49OjXDK0qPGus37nipQJuhXkZuU6flS6be7pshlsxR.', 'admin', 'System Administrator', 'admin@parceltrack.local', '0100000000'),
('rider01', '$2y$10$vaxu1alOSj49OjXDK0qPGus37nipQJuhXkZuU6flS6be7pshlsxR.', 'rider', 'Ahmad Faizal', 'ahmad.faizal@parceltrack.local', '0111111111'),
('rider02', '$2y$10$vaxu1alOSj49OjXDK0qPGus37nipQJuhXkZuU6flS6be7pshlsxR.', 'rider', 'Siti Nur Aisyah', 'siti.aisyah@parceltrack.local', '0122222222');

INSERT INTO riders (user_id, vehicle_type, vehicle_plate_number) VALUES
(2, 'Motorcycle', 'WXY 1234'),
(3, 'Van', 'VBZ 5678');
