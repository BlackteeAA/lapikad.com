-- Removes the รับน้อง demo dataset (sql/demo_rubnong_seed.sql):
-- the 6 events (their check-ins, joins, links and staff cascade, including the
-- random check-ins given to real students) and every demo.rubnong.* account.
START TRANSACTION;
DELETE FROM events WHERE created_by IN (SELECT id FROM (SELECT id FROM users WHERE email LIKE 'demo.rubnong.%@lapikad.test') x);
DELETE FROM users WHERE email LIKE 'demo.rubnong.%@lapikad.test';
COMMIT;
