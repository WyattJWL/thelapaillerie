-- ============================================================
-- THE LAPAILLERIE FAMILY — Schéma Base de Données
-- MySQL / MariaDB | UTF-8 | PDO-ready
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ------------------------------------------------------------
-- TABLE : users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`                    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `username`              VARCHAR(50)      NOT NULL UNIQUE,
  `email`                 VARCHAR(255)     NOT NULL UNIQUE,
  `password_hash`         VARCHAR(255)     NOT NULL,
  `role`                  ENUM('admin','famille','user') NOT NULL DEFAULT 'user',

  -- Onboarding / First Step
  `first_step_done`       TINYINT(1)       NOT NULL DEFAULT 0,
  `first_name`            VARCHAR(100)     DEFAULT NULL,
  `last_name`             VARCHAR(100)     DEFAULT NULL,
  `age`                   TINYINT UNSIGNED DEFAULT NULL,
  `newsletter_consent`    TINYINT(1)       NOT NULL DEFAULT 0,
  `cgu_accepted`          TINYINT(1)       NOT NULL DEFAULT 0,
  `cgu_accepted_at`       DATETIME         DEFAULT NULL,

  -- Sécurité
  `must_change_password`  TINYINT(1)       NOT NULL DEFAULT 0,
  `email_verified`        TINYINT(1)       NOT NULL DEFAULT 0,
  `email_token`           VARCHAR(64)      DEFAULT NULL,

  -- RGPD
  `rgpd_consent`          TINYINT(1)       NOT NULL DEFAULT 0,
  `rgpd_consent_at`       DATETIME         DEFAULT NULL,
  `data_deletion_request` TINYINT(1)       NOT NULL DEFAULT 0,
  `data_deletion_at`      DATETIME         DEFAULT NULL,

  `created_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login_at`         DATETIME         DEFAULT NULL,

  PRIMARY KEY (`id`),
  INDEX `idx_email`    (`email`),
  INDEX `idx_username` (`username`),
  INDEX `idx_role`     (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : pages
-- Stocke les pages dynamiques créées par l'admin
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pages` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `slug`          VARCHAR(100)  NOT NULL UNIQUE COMMENT 'Nom du sous-dossier (ex: wyatt)',
  `title`         VARCHAR(255)  NOT NULL,
  `meta_desc`     VARCHAR(320)  DEFAULT NULL,

  -- Contenu : soit formulaire structuré, soit code brut
  `content_type`  ENUM('structured','raw_html') NOT NULL DEFAULT 'structured',
  `content_json`  LONGTEXT      DEFAULT NULL COMMENT 'JSON pour le formulaire structuré',
  `content_raw`   LONGTEXT      DEFAULT NULL COMMENT 'HTML/PHP brut (stocké, exécuté via include sécurisé)',

  `is_published`  TINYINT(1)    NOT NULL DEFAULT 0,
  `created_by`    INT UNSIGNED  NOT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE INDEX `idx_slug` (`slug`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : page_assignments
-- Lie une page à un ou plusieurs membres "famille"
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `page_assignments` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_id`    INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `assigned_at` DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `assigned_by` INT UNSIGNED NOT NULL,

  PRIMARY KEY (`id`),
  UNIQUE INDEX `idx_page_user` (`page_id`, `user_id`),
  FOREIGN KEY (`page_id`)    REFERENCES `pages`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : articles (blog)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `articles` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `page_id`     INT UNSIGNED  DEFAULT NULL COMMENT 'Page parente optionnelle',
  `author_id`   INT UNSIGNED  NOT NULL,
  `slug`        VARCHAR(150)  NOT NULL UNIQUE,
  `title`       VARCHAR(255)  NOT NULL,
  `excerpt`     TEXT          DEFAULT NULL,
  `body`        LONGTEXT      NOT NULL,
  `cover_image` VARCHAR(500)  DEFAULT NULL,
  `is_published` TINYINT(1)  NOT NULL DEFAULT 0,
  `published_at` DATETIME     DEFAULT NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`page_id`)   REFERENCES `pages`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : audit_log (traçabilité RGPD)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  DEFAULT NULL,
  `action`     VARCHAR(100)  NOT NULL COMMENT 'Ex: login, register, page_create, consent_update',
  `context`    TEXT          DEFAULT NULL COMMENT 'JSON de contexte',
  `ip_address` VARCHAR(45)   DEFAULT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  INDEX `idx_user`   (`user_id`),
  INDEX `idx_action` (`action`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Compte admin initial (mot de passe : admin123 | DOIT être changé)
-- IMPORTANT : must_change_password = 1
-- ------------------------------------------------------------
INSERT INTO `users`
  (`username`, `email`, `password_hash`, `role`, `must_change_password`, `email_verified`, `first_step_done`)
VALUES
  (
    'Wyatt',
    'admin@thelapaillerie.fr',
    -- Généré via password_hash('admin123', PASSWORD_BCRYPT)
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    1,  -- Obligation de changer le mot de passe
    1,
    0   -- First step non complété
  );
