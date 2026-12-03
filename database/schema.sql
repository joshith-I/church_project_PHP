-- ============================================================
-- St. Joseph's Church, Kalimar - database schema
-- MySQL 8.0+ / MariaDB 10.4+. Import with phpMyAdmin (Import tab)
-- AFTER creating an empty database named e.g. church_kalimar
-- (utf8mb4_unicode_ci). This file does NOT create the database,
-- because shared hosting usually does not allow that.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Roles ----------
CREATE TABLE roles (
  id        TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug      VARCHAR(20)  NOT NULL,
  name_en   VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (id, slug, name_en) VALUES
  (1, 'super_admin', 'Super Admin'),
  (2, 'admin',       'Admin'),
  (3, 'editor',      'Editor');

-- ---------- Administrators ----------
CREATE TABLE admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id       TINYINT UNSIGNED NOT NULL,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(190) NOT NULL,
  full_name     VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,            -- password_hash() output only, never plain text
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,  -- 0 = deactivated (cannot log in)
  last_login_at DATETIME NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username),
  UNIQUE KEY uq_admins_email (email),
  KEY ix_admins_role (role_id),
  CONSTRAINT fk_admins_role    FOREIGN KEY (role_id)    REFERENCES roles (id),
  CONSTRAINT fk_admins_creator FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Login rate limiting ----------
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address   VARCHAR(45) NOT NULL,
  username     VARCHAR(50) NOT NULL DEFAULT '',
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_attempts_ip_time   (ip_address, attempted_at),
  KEY ix_attempts_user_time (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Settings (also holds the installer lock) ----------
CREATE TABLE settings (
  setting_key   VARCHAR(60)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL DEFAULT '',
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (setting_key, setting_value) VALUES ('installed', '0');

-- ---------- Announcement categories (editable in dashboard) ----------
CREATE TABLE announcement_categories (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug       VARCHAR(60)  NOT NULL,
  name_en    VARCHAR(120) NOT NULL,
  name_ta    VARCHAR(120) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_anncat_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The four categories already used on the live site, with the existing translations.
INSERT INTO announcement_categories (slug, name_en, name_ta, sort_order) VALUES
  ('mass',    'Mass & Prayer',   'திருப்பலி  மற்றும் ஜெபம்', 1),
  ('event',   'Events & Feasts', 'விழாக்கள்',               2),
  ('meeting', 'Meetings',        'கூட்டங்கள்',              3),
  ('general', 'General Notices', 'பொது அறிவிப்புகள்',        4);

-- ---------- Announcements ----------
-- One shared PDF per announcement (used for both English and Tamil).
-- Expiry: expiry_date is INCLUSIVE and NULL means "never expires".
-- The public page filters in PHP using today's date in Asia/Kolkata.
-- Expired rows are never deleted automatically.
CREATE TABLE announcements (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id      INT UNSIGNED NOT NULL,
  title_en         VARCHAR(200) NOT NULL,
  title_ta         VARCHAR(200) NOT NULL DEFAULT '',
  body_en          TEXT NOT NULL,
  body_ta          TEXT NOT NULL,
  status           ENUM('draft','published') NOT NULL DEFAULT 'draft',
  is_pinned        TINYINT(1) NOT NULL DEFAULT 0,
  publish_date     DATE NOT NULL,
  expiry_date      DATE NULL,
  pdf_stored_name  VARCHAR(80)  NULL,   -- random server-side name, e.g. 3f9a...c1.pdf
  pdf_original_name VARCHAR(190) NULL,  -- only used as a download label, never as a path
  pdf_size         INT UNSIGNED NULL,
  created_by       INT UNSIGNED NULL,
  updated_by       INT UNSIGNED NULL,
  published_by     INT UNSIGNED NULL,
  published_at     DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ann_pdf (pdf_stored_name),
  KEY ix_ann_public (status, publish_date, expiry_date),
  KEY ix_ann_category (category_id),
  KEY ix_ann_creator (created_by),
  CONSTRAINT chk_ann_dates CHECK (expiry_date IS NULL OR expiry_date >= publish_date),
  CONSTRAINT fk_ann_category  FOREIGN KEY (category_id)  REFERENCES announcement_categories (id),
  CONSTRAINT fk_ann_creator   FOREIGN KEY (created_by)   REFERENCES admins (id) ON DELETE SET NULL,
  CONSTRAINT fk_ann_updater   FOREIGN KEY (updated_by)   REFERENCES admins (id) ON DELETE SET NULL,
  CONSTRAINT fk_ann_publisher FOREIGN KEY (published_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Gallery categories (unlimited, created in dashboard) ----------
CREATE TABLE gallery_categories (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_en        VARCHAR(120) NOT NULL,
  name_ta        VARCHAR(120) NOT NULL DEFAULT '',
  description_en VARCHAR(500) NOT NULL DEFAULT '',
  description_ta VARCHAR(500) NOT NULL DEFAULT '',
  sort_order     INT NOT NULL DEFAULT 0,
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_galcat_name (name_en),
  KEY ix_galcat_sort (sort_order),
  CONSTRAINT fk_galcat_creator FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Gallery photographs ----------
-- ON DELETE RESTRICT: the database itself refuses to delete a category that still
-- has photos, so photos can never be orphaned. The dashboard asks the user to
-- reassign or delete the photos first.
CREATE TABLE gallery_photos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  filename    VARCHAR(80)  NOT NULL,            -- random server-side name
  title       VARCHAR(160) NOT NULL DEFAULT '',
  caption_en  VARCHAR(300) NOT NULL DEFAULT '',
  caption_ta  VARCHAR(300) NOT NULL DEFAULT '',
  alt_en      VARCHAR(200) NOT NULL DEFAULT '',
  alt_ta      VARCHAR(200) NOT NULL DEFAULT '',
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  uploaded_by INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_galphoto_file (filename),
  KEY ix_galphoto_list (category_id, status, sort_order),
  KEY ix_galphoto_uploader (uploaded_by),
  CONSTRAINT fk_galphoto_category FOREIGN KEY (category_id) REFERENCES gallery_categories (id) ON DELETE RESTRICT,
  CONSTRAINT fk_galphoto_uploader FOREIGN KEY (uploaded_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Church leadership (exactly four fixed positions) ----------
-- honorific_key reuses the existing translations (hon.rev / hon.mr / hon.mrs), so the
-- title still switches language automatically. Only the name is typed per language.
-- photo_filename NULL = use the fallback image shown on the site today.
CREATE TABLE leadership (
  id             TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_key   ENUM('parish_priest','assistant_head','secretary','treasurer') NOT NULL,
  honorific_key  VARCHAR(20) NOT NULL DEFAULT '',
  name_en        VARCHAR(120) NOT NULL,
  name_ta        VARCHAR(120) NOT NULL DEFAULT '',
  phone          VARCHAR(30)  NOT NULL DEFAULT '',
  photo_filename VARCHAR(80)  NULL,
  updated_by     INT UNSIGNED NULL,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_leadership_position (position_key),
  CONSTRAINT fk_leadership_updater FOREIGN KEY (updated_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting values copied from the current contact.html. Tamil names are left empty
-- on purpose: the Super Admin types the correct Tamil spelling in the dashboard.
-- Until then the English name is shown in both languages.
INSERT INTO leadership (position_key, honorific_key, name_en, phone) VALUES
  ('parish_priest',  'hon.rev', 'Shajan Cecil',     '+91 9182736450'),
  ('assistant_head', 'hon.mr',  'Rajan',            '+91 9182736450'),
  ('secretary',      'hon.mrs', 'Asmi',             '+91 9182736450'),
  ('treasurer',      'hon.mr',  'Sibin Prabhakar',  '+91 9182736450');

-- ---------- Activity log ----------
CREATE TABLE activity_log (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id    INT UNSIGNED NULL,
  action      VARCHAR(40)  NOT NULL,     -- e.g. login, announcement.publish
  entity_type VARCHAR(40)  NOT NULL DEFAULT '',
  entity_id   INT UNSIGNED NULL,
  details     VARCHAR(255) NOT NULL DEFAULT '',
  ip_address  VARCHAR(45)  NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_log_admin (admin_id),
  KEY ix_log_time (created_at),
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- ABOUT PAGE: "Priests and Sisters from Our Parish" and "Priest History"
-- Bilingual (English + Tamil) records managed in the admin dashboard.
-- Safe to run on an existing website database: it only creates what is missing
-- and only inserts the starting content when the tables are still empty.
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS about_sections (
  section_key      ENUM('parish_vocations','priest_history') NOT NULL,
  heading_en       VARCHAR(200) NOT NULL,
  heading_ta       VARCHAR(200) NOT NULL DEFAULT '',
  intro_en         TEXT NOT NULL,
  intro_ta         TEXT NOT NULL,
  present_label_en VARCHAR(60)  NOT NULL DEFAULT 'Present',   -- shown instead of an end date when the priest is still serving
  present_label_ta VARCHAR(60)  NOT NULL DEFAULT '',
  updated_by       INT UNSIGNED NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (section_key),
  CONSTRAINT fk_aboutsec_updater FOREIGN KEY (updated_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Priests and sisters who come from the parish
CREATE TABLE IF NOT EXISTS parish_vocations (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_en        VARCHAR(160) NOT NULL,
  name_ta        VARCHAR(160) NOT NULL DEFAULT '',
  photo_filename VARCHAR(80)  NULL,                 -- NULL = the default picture
  alt_en         VARCHAR(200) NOT NULL DEFAULT '',
  alt_ta         VARCHAR(200) NOT NULL DEFAULT '',
  sort_order     INT NOT NULL DEFAULT 0,
  status         ENUM('draft','published','hidden') NOT NULL DEFAULT 'draft',
  created_by     INT UNSIGNED NULL,
  updated_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_vocations_list (status, sort_order),
  KEY ix_vocations_creator (created_by),
  CONSTRAINT fk_vocations_creator FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL,
  CONSTRAINT fk_vocations_updater FOREIGN KEY (updated_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parish priests of the past and present, with service dates (end_date NULL = still serving)
CREATE TABLE IF NOT EXISTS priest_history (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_en        VARCHAR(160) NOT NULL,
  name_ta        VARCHAR(160) NOT NULL DEFAULT '',
  photo_filename VARCHAR(80)  NULL,
  alt_en         VARCHAR(200) NOT NULL DEFAULT '',
  alt_ta         VARCHAR(200) NOT NULL DEFAULT '',
  start_date     DATE NOT NULL,
  end_date       DATE NULL,
  sort_order     INT NOT NULL DEFAULT 0,
  status         ENUM('draft','published','hidden') NOT NULL DEFAULT 'draft',
  created_by     INT UNSIGNED NULL,
  updated_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pthistory_list (status, sort_order),
  KEY ix_pthistory_creator (created_by),
  CONSTRAINT chk_pthistory_dates CHECK (end_date IS NULL OR end_date >= start_date),
  CONSTRAINT fk_pthistory_creator FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL,
  CONSTRAINT fk_pthistory_updater FOREIGN KEY (updated_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting content copied from the existing about.html (English and Tamil exactly as visitors saw them).
-- Photographs are left empty on purpose: the default picture is used until you upload real photos.
INSERT IGNORE INTO about_sections (section_key, heading_en, heading_ta, intro_en, intro_ta, present_label_en, present_label_ta) VALUES
('parish_vocations', 'Priests and Sisters from Our Parish', 'எங்கள் மண்ணின் மைந்தர்கள்', 'We have had {count} priests and sisters', 'எங்கள் ஆலயத்தில் {count} தந்தையர்கள் உள்ளனர்.', 'Present', ''),
('priest_history', 'Priest History', 'முன்னாள் பங்கு தந்தையர்கள்', 'We have had {count} parish priests serving our church over the years. Each priest has contributed to the spiritual growth and development of our parish community.', 'பல ஆண்டுகளாக எங்கள் ஆலயத்தில் {count} பங்குத் தந்தையர்கள் பணியாற்றியுஉள்ளனர். ஒவ்வொரு தந்தையரும் எங்கள் பங்குச் சமூகத்தின் ஆன்மீக வளர்ச்சிக்கும் முன்னேற்றத்திற்கும் பங்களிப்பு செய்துஉள்ளனர்.', 'Present', '');

INSERT INTO parish_vocations (name_en, name_ta, alt_en, alt_ta, sort_order, status)
SELECT v.* FROM (
    SELECT 'Sr. Thangam' AS name_en, 'அருட்சகோதரி. தங்கம்' AS name_ta, 'Priest' AS alt_en, '' AS alt_ta, 1 AS sort_order, 'published' AS status
    UNION ALL SELECT 'Sr. Aasir Mary', 'அருட்சகோதரி. ஆசீர் மேரி', 'Parish priest', 'பங்குத் தந்தை', 2, 'published'
    UNION ALL SELECT 'Rev. Fr. Gino Mathew', 'அருட்தந்தை. ஜினோ மேத்தியூ', 'Parish priest', 'பங்குத் தந்தை', 3, 'published'
    UNION ALL SELECT 'Rev. Fr. Albert Raj', 'அருட்தந்தை. ஆல்பட் ராஜ்', 'Parish priest', 'பங்குத் தந்தை', 4, 'published'
    UNION ALL SELECT 'Sr. Johncy', 'அருட்சகோதரி. ஜான்சி', 'Parish priest', 'பங்குத் தந்தை', 5, 'published'
) AS v WHERE NOT EXISTS (SELECT 1 FROM parish_vocations);

INSERT INTO priest_history (name_en, name_ta, alt_en, alt_ta, start_date, end_date, sort_order, status)
SELECT v.* FROM (
    SELECT 'Rev. Fr. Arul devadason' AS name_en, 'அருத்தந்தை அருள் தேவதாசன்' AS name_ta, 'Parish priest' AS alt_en, 'பங்குத் தந்தை' AS alt_ta, '1997-05-14' AS start_date, '2002-06-03' AS end_date, 1 AS sort_order, 'published' AS status
    UNION ALL SELECT 'Rev. Fr. Susai Marian', 'அருத்தந்தை சூசை மரியான்', 'Parish priest', 'பங்குத் தந்தை', '2002-06-03', '2005-11-27', 2, 'published'
    UNION ALL SELECT 'Rev. Fr. Santiyagu', 'அருத்தந்தை சந்தியாகு', 'Parish priest', 'பங்குத் தந்தை', '2005-11-27', '2008-05-19', 3, 'published'
    UNION ALL SELECT 'Rev. Fr. Chellaiyan', 'அருத்தந்தை செல்லையன்', 'Parish priest', 'பங்குத் தந்தை', '2008-05-19', '2013-06-06', 4, 'published'
    UNION ALL SELECT 'Rev. Fr. Maria Gladston', 'அருத்தந்தை மரிய கிளாட்ஸ்டன்', 'Parish priest', 'பங்குத் தந்தை', '2013-06-06', '2018-05-16', 5, 'published'
    UNION ALL SELECT 'Rev. Fr. Nithya Sahayam', 'அருத்தந்தை நித்திய சகாயம்', 'Parish priest', 'பங்குத் தந்தை', '2018-05-16', '2021-06-02', 6, 'published'
    UNION ALL SELECT 'Rev. Fr. John Augustus', 'அருத்தந்தை ஜாண் அகஸ்டஸ்', 'Parish priest', 'பங்குத் தந்தை', '2021-06-02', '2026-06-29', 7, 'published'
) AS v WHERE NOT EXISTS (SELECT 1 FROM priest_history);

