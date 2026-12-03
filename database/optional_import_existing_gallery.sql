SET NAMES utf8mb4;
-- OPTIONAL. Import AFTER schema.sql if you want the four sections of the old gallery page and its one
-- working photograph (images/feast1.jpeg, already copied to uploads/gallery/legacy-feast1.jpeg).
-- The other 25 pictures of the old page never existed on disk, so they are not imported:
-- upload real ones in the dashboard (Gallery photos).
INSERT INTO gallery_categories (name_en, name_ta, sort_order) VALUES
  ('Church Interior', 'ஆலய உட்புறம்', 1),
  ('Church Exterior', 'ஆலய வெளிப்புறம்', 2),
  ('Feast / Festival', 'திருவிழா', 3),
  ('Christmas', 'கிறிஸ்துமஸ்', 4);
INSERT INTO gallery_photos (category_id, filename, title, alt_en, alt_ta, sort_order, status)
SELECT id, 'legacy-feast1.jpeg', 'Church Feast', 'Church Feast', 'ஆலயத் திருவிழா', 1, 'published'
FROM gallery_categories WHERE name_en = 'Feast / Festival';
