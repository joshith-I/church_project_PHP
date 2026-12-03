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
