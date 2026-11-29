-- Fill in lat/lng for Kuchinarai places that were seeded without coordinates
-- (sql/demo_kuchinarai_seed.sql). Only rows that still have no lat/lng are touched,
-- so coordinates an admin already set in admin_places.php are kept.
-- Comments are ASCII-only on purpose (phpMyAdmin mis-splits statements with Thai comments).
--
-- Sources:
--   Phu Nam Chan fish fossil museum : Google Maps pin linked from kalasingeopark.ksu.ac.th (matches Plus Code M259+GCJ)
--   Tham Fa Mue Daeng (red-hand cave): Fine Arts Dept. archaeology DB, archaeology.sac.or.th/archaeology/272
--   Wat Sim Na Ko                    : ONEP cultural sites DB, culturalenvi.onep.go.th/site/detail/1260
--   Ang Loeng Siw (reservoir)        : Kalasin culture office, m-culture.in.th/album/131138
--   Nong Hang handicraft centre      : APPROX - centre of Ban Nong Hang village (wikicommunity.sac.or.th/community/34)
--   Phu Pha Wua park + Tat Sung/Tat Yao waterfalls: APPROX - about 200 m north of Ban Khok Kong
--                                      (wikicommunity.sac.or.th/community/33); no exact pin found
--   Wat Samakkhitham Bua Khao        : NOT FOUND - set it in admin_places.php from Google Maps

SET NAMES utf8mb4;

UPDATE places SET lat = 16.658838, lng = 104.018528 WHERE name = 'ภูน้ำจั้น (แหล่งฟอสซิลปลาโบราณ)' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.549975, lng = 104.132448 WHERE name = 'ถ้ำฝ่ามือแดง' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.583656, lng = 104.063640 WHERE name = 'วัดสิมนาโก' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.538333, lng = 104.055000 WHERE name = 'อ่างเลิงซิว' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.584097, lng = 104.108213 WHERE name = 'ศูนย์หัตถกรรมผู้ไทยหนองห้าง' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.533500, lng = 104.189900 WHERE name = 'วนอุทยานภูผาวัว' AND (lat IS NULL OR lng IS NULL);
UPDATE places SET lat = 16.533500, lng = 104.189900 WHERE name = 'น้ำตกตาดสูง และน้ำตกตาดยาว' AND (lat IS NULL OR lng IS NULL);

-- Everything that still has no location (check these in Google Maps and set them in admin_places.php)
SELECT id, name, location_text FROM places WHERE lat IS NULL OR lng IS NULL ORDER BY id;
