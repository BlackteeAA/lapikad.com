-- Judge accounts (4 users, role = 'user'), students of Kuchinarai school, class M.5/14, no. 1-4
-- Login: abc / def / ghi / jkl   Password: 123456
-- Safe to re-run: existing accounts are not duplicated, only updated.
-- Comments are kept ASCII-only on purpose: phpMyAdmin mis-splits statements
-- when comments contain Thai text.

SET NAMES utf8mb4;
SET @pw = '$6$pNlJqQue/CkCHg91$aWlLFnYoF1Rs3e02bDMrciXPl4nzD9NgN/TpcDLQIKj3bHJLIX42b/YDp.1bfQcUPhFgi6Uru/M0SVWaToa.U/';

INSERT INTO users (name, student_name, class_room, student_no, email, password_hash, role)
SELECT * FROM (
  SELECT 'abc' AS name, 'หลอด หรรษา' AS student_name, 'ม.5/14' AS class_room, '1' AS student_no,
         'judge.abc@lapikad.test' AS email, @pw AS password_hash, 'user' AS role
  UNION ALL SELECT 'def', 'เทียน แท่งไฟ', 'ม.5/14', '2', 'judge.def@lapikad.test', @pw, 'user'
  UNION ALL SELECT 'ghi', 'อั๋น หอยข่า', 'ม.5/14', '3', 'judge.ghi@lapikad.test', @pw, 'user'
  UNION ALL SELECT 'jkl', 'ปอม มี่', 'ม.5/14', '4', 'judge.jkl@lapikad.test', @pw, 'user'
) AS j
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = j.email);

SET @school = (SELECT id FROM schools WHERE TRIM(REPLACE(name, 'โรงเรียน', '')) = 'กุฉินารายณ์' ORDER BY id LIMIT 1);

UPDATE users SET
  school_id = COALESCE(@school, school_id),
  school_role = IF(@school IS NULL, school_role, 'student'),
  class_room = 'ม.5/14',
  student_no = CASE email
    WHEN 'judge.abc@lapikad.test' THEN '1'
    WHEN 'judge.def@lapikad.test' THEN '2'
    WHEN 'judge.ghi@lapikad.test' THEN '3'
    WHEN 'judge.jkl@lapikad.test' THEN '4'
  END
WHERE email LIKE 'judge.%@lapikad.test';

SELECT @school AS school_id_found, id, name, student_name, class_room, student_no, school_id, school_role
FROM users WHERE email LIKE 'judge.%@lapikad.test' ORDER BY student_no;

-- Remove all 4 accounts:
-- DELETE FROM users WHERE email LIKE 'judge.%@lapikad.test';
