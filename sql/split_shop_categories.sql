-- Splits the old catch-all shop category "ร้านค้า/ร้านอาหาร" into sub-categories
-- (see www/_categories.php) so the places page can filter e.g. "ร้านอาหาร".
-- Guesses from the shop name/description; anything that doesn't match stays
-- "ร้านค้า/ร้านอาหาร" and can be changed by an admin in admin_places.php.
-- Safe to run more than once. Order matters: cafés first (their descriptions
-- often mention food), then bakeries, then restaurants.

UPDATE places SET category = 'คาเฟ่/เครื่องดื่ม'
WHERE category = 'ร้านค้า/ร้านอาหาร'
  AND (CONCAT(name, ' ', IFNULL(description, '')) LIKE '%คาเฟ่%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%กาแฟ%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%เครื่องดื่ม%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%cafe%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%coffee%');

UPDATE places SET category = 'ขนม/เบเกอรี่'
WHERE category = 'ร้านค้า/ร้านอาหาร'
  AND (CONCAT(name, ' ', IFNULL(description, '')) LIKE '%เบเกอรี่%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ขนม%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%เค้ก%');

UPDATE places SET category = 'ร้านอาหาร'
WHERE category = 'ร้านค้า/ร้านอาหาร'
  AND (CONCAT(name, ' ', IFNULL(description, '')) LIKE '%อาหาร%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ก๋วยเตี๋ยว%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ตามสั่ง%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ส้มตำ%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%หมูกระทะ%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ชาบู%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ข้าวมัน%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ข้าวต้ม%');

UPDATE places SET category = 'ร้านค้า/ของฝาก'
WHERE category = 'ร้านค้า/ร้านอาหาร'
  AND (CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ของฝาก%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ของที่ระลึก%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%ผ้าไหม%'
    OR CONCAT(name, ' ', IFNULL(description, '')) LIKE '%หัตถกรรม%');
