SET NAMES utf8mb4;
-- OPTIONAL. Import AFTER schema.sql, only if you want the 3 announcements that are
-- currently written inside static/JS/announcements.js to appear in the new database.
-- They are marked published; the feast notice is pinned. They are inserted oldest-first
-- (parish announcements, then Holy Mass, then the feast) so that the order on the page
-- matches the old page: when two announcements have the same date, the newest entry shows first.
INSERT INTO announcements (category_id, title_en, title_ta, body_en, body_ta, status, is_pinned, publish_date, expiry_date, published_at)
VALUES
((SELECT id FROM announcement_categories WHERE slug='general'),
 'Parish Announcements', 'பங்கின் அறிவிப்புகள்',
 'Parishioners are requested to follow official church announcements for the latest information.',
 'சமீபத்திய தகவல்களுக்கு ஆலயத்தின் அதிகாரப்பூர்வ அறிவிப்புகளைப் பின்பற்றுமாறு பங்கு மக்களைக் கேட்டுக்கொள்கிறோம்.',
 'published', 0, '2026-10-23', '2026-11-30', NOW()),
((SELECT id FROM announcement_categories WHERE slug='mass'),
 'Holy Mass Schedule', 'திருப்பலி  நேரம்',
 'Please contact the parish office to confirm the current Holy Mass timings.',
 'தற்போதைய திருப்பலி  நேரங்களை உறுதிப்படுத்த ஆலய அலுவலகத்தைத் தொடர்புகொள்ளவும்.',
 'published', 0, '2026-10-23', NULL, NOW()),
((SELECT id FROM announcement_categories WHERE slug='event'),
 'Upcoming Parish Feast', 'வரவிருக்கும் பங்குத் திருவிழா ',
 'Please check with the parish office for the confirmed feast schedule and celebration details.',
 'திருவிழா வின் உறுதிப்படுத்தப்பட்ட நிகழ்ச்சி நிரல் மற்றும் விவரங்களுக்கு பங்குத் தந்தையிடம் அல்லது ஆலய அலுவலகத்தில் விசாரிக்கவும்.',
 'published', 1, '2026-10-23', '2026-12-31', NOW());
