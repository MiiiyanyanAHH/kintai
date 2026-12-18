--社員テーブルテストデータ
INSERT INTO employees
(employee_id, employee_name, hire_date, qr_date, retire_date)
VALUES
('E00001', '佐藤　美咲', '2015-04-01', '2015-04-01', NULL),
('E00002', '比嘉　健太', '2016-04-01', '2016-04-01', NULL),
('E00003', '田中　翔太', '2017-04-01', '2017-04-01', NULL),
('E00004', '新垣　結衣', '2018-04-01', '2018-04-01', NULL),
('E00005', '鈴木　大輔', '2018-10-01', '2018-10-01', NULL),
('E00006', '仲宗根　愛', '2019-01-07', '2019-01-07', NULL),
('E00007', '高橋　悠真', '2019-04-01', '2019-04-01', NULL),
('E00008', '金城　美月', '2019-07-01', '2019-07-01', NULL),
('E00009', '伊藤　拓海', '2020-01-15', '2020-01-15', NULL),
('E00010', '玉城　さくら', '2020-04-01', '2020-04-01', NULL),
('E00011', '山本　直樹', '2020-10-01', '2020-10-01', NULL),
('E00012', '宮城　琉生', '2021-04-01', '2021-04-01', NULL),
('E00013', '小林　彩花', '2021-07-15', '2021-07-15', NULL),
('E00014', '大城　拓海', '2021-10-01', '2021-10-01', NULL),
('E00015', '上原　彩乃', '2022-04-01', '2022-04-01', NULL),
('E00016', '島袋　琉斗', '2022-10-01', '2022-10-01', NULL);
-- ('E00017', '中村　玲奈', '2023-04-01', '2023-04-01', NULL),
-- ('E00018', '上原　海斗', '2024-04-01', '2024-04-01', NULL),
-- ('E00019', '斎藤　千尋', '2024-10-01', '2024-10-01', NULL),
-- ('E00020', '島袋　陽菜', '2025-04-01', '2025-04-01', NULL);

--管理者テーブルテストデータ
INSERT INTO administrators
(employee_id, admin_id, password, active, authority)
VALUES
('E00001', 'ADM7K2P', 'wVMNdib1', 1, 0),
('E00002', 'ADM9X4M', '2kM0&2xR', 1, 0),
('E00003', 'ADM3B8Q', 'KbPc94E6', 1, 0),
('E00004', 'ADM6T1R', 'Z3L7bcwQ', 1, 0),
('E000014','ADMYSFA', 'NTA9Lhot', 1, 0),

('E00005', 'ADM2W5N', 'nDdpbc1r', 1, 1),
('E00007', 'ADM8C3J', 'LQxvXDC4', 1, 1),
('E00009', 'ADM4H9L', 'It#4VxRG', 1, 1),
('E00011', 'ADM5F2D', 'CyEiNx7y', 1, 1),
('E00013', 'ADM1Y7K', 'lSGlK!E3', 1, 1),
('E00015', 'ADMWQU2', '&vrZCfy7', 1, 1),
-- ('E00017', 'ADM6N8B', '39EwH$f7', 1, 1),
-- ('E00019', 'ADM7J4X', '5pfA8d3U', 1, 1),
-- ('E00020', 'ADM3L9W', 'A8mK2pQ5', 1, 1);




--勤怠テーブルと出退勤ログテーブル20名分（9/1～10/15）

-- きんたくん デモ用シフト・打刻データ自動生成
-- MariaDB 10.4対応 / 対象期間：2026-09-01 ～ 2026-10-15
-- administrators登録あり＝管理者・正社員（週5日程度）
-- administrators登録なし＝アルバイト（週3日程度）
-- 既存のattendance / attendance_logsは入れ替わります。必要なら先にバックアップ！

DROP TEMPORARY TABLE IF EXISTS tmp_demo_days;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_ranked;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_attendance;

-- 1. 日付を自動生成
CREATE TEMPORARY TABLE tmp_demo_days AS
WITH RECURSIVE d AS (
    SELECT DATE('2026-09-01') AS work_date
    UNION ALL
    SELECT work_date + INTERVAL 1 DAY
    FROM d
    WHERE work_date < '2026-10-15'
)
SELECT work_date FROM d;
-- 2. 社員ごと・週ごとにランダムな出勤順位を付ける
CREATE TEMPORARY TABLE tmp_demo_ranked AS
SELECT
    e.employee_id,
    d.work_date,
    ROW_NUMBER() OVER (
        PARTITION BY e.employee_id, YEARWEEK(d.work_date, 1)
        ORDER BY RAND()
    ) AS rn
FROM employees e
CROSS JOIN tmp_demo_days d
WHERE e.retire_date IS NULL;
-- 3. シフトを自動作成
CREATE TEMPORARY TABLE tmp_demo_attendance AS
SELECT
    x.employee_id,
    x.work_date,
    CASE
        WHEN x.is_part = 1 AND DAYOFWEEK(x.work_date) NOT IN (1, 7) THEN
            CASE x.shift_no
                WHEN 0 THEN '17:00:00' WHEN 1 THEN '18:00:00'
                WHEN 2 THEN '19:00:00' WHEN 3 THEN '20:00:00'
                ELSE '22:00:00'
            END
        WHEN x.is_part = 1 THEN
            CASE x.shift_no
                WHEN 0 THEN '09:00:00' WHEN 1 THEN '10:00:00'
                WHEN 2 THEN '11:00:00' WHEN 3 THEN '13:00:00'
                WHEN 4 THEN '15:00:00' WHEN 5 THEN '17:00:00'
                ELSE '19:00:00'
            END
        ELSE
            CASE x.shift_no
                WHEN 0 THEN '09:00:00' WHEN 1 THEN '10:00:00'
                WHEN 2 THEN '12:00:00' WHEN 3 THEN '14:00:00'
                WHEN 4 THEN '17:00:00'
                ELSE '18:00:00'
            END
    END AS start_plan,
    CASE
        WHEN x.is_part = 1 AND DAYOFWEEK(x.work_date) NOT IN (1, 7) THEN
            CASE x.shift_no
                WHEN 0 THEN '22:00:00' WHEN 1 THEN '23:00:00'
                WHEN 2 THEN '00:00:00' WHEN 3 THEN '01:00:00'
                ELSE '03:00:00'
            END
        WHEN x.is_part = 1 THEN
            CASE x.shift_no
                WHEN 0 THEN '17:00:00' WHEN 1 THEN '18:00:00'
                WHEN 2 THEN '19:00:00' WHEN 3 THEN '21:00:00'
                WHEN 4 THEN '23:00:00' WHEN 5 THEN '01:00:00'
                ELSE '03:00:00'
            END
        ELSE
            CASE x.shift_no
                WHEN 0 THEN '18:00:00' WHEN 1 THEN '19:00:00'
                WHEN 2 THEN '21:00:00' WHEN 3 THEN '23:00:00'
                WHEN 4 THEN '02:00:00'
                ELSE '03:00:00'
            END
    END AS end_plan,
    CASE
        WHEN x.work_rand < 0.025 THEN '有給休暇'
        WHEN x.work_rand < 0.045 THEN '欠勤'
        ELSE '通常勤務'
    END AS work_type
FROM (
    SELECT
        r.employee_id,
        r.work_date,
        CASE WHEN a.employee_id IS NULL THEN 1 ELSE 0 END AS is_part,
        CASE
            WHEN a.employee_id IS NULL AND DAYOFWEEK(r.work_date) NOT IN (1, 7)
                THEN FLOOR(RAND() * 5)
            WHEN a.employee_id IS NULL
                THEN FLOOR(RAND() * 7)
            ELSE FLOOR(RAND() * 6)
        END AS shift_no,
        RAND() AS work_rand
    FROM tmp_demo_ranked r
    LEFT JOIN administrators a ON a.employee_id = r.employee_id
    WHERE r.rn <= CASE
        WHEN a.employee_id IS NULL THEN 3
        ELSE 5
    END
) x;

-- 4. 既存データを入れ替えて勤務予定を登録
START TRANSACTION;

DELETE FROM attendance_logs;
DELETE FROM attendance;

INSERT INTO attendance
(employee_id, work_date, start_plan, end_plan, work_type)
SELECT employee_id, work_date, start_plan, end_plan, work_type
FROM tmp_demo_attendance;

-- 5. 通常勤務だけ、予定時刻から少しずらした打刻を自動生成
-- 出勤：予定時刻から0～15分後
INSERT INTO attendance_logs (employee_id, time_stamp, time_type)
SELECT
    employee_id,
    DATE_ADD(TIMESTAMP(work_date, start_plan), INTERVAL FLOOR(RAND() * 16) MINUTE),
    '出勤'
FROM tmp_demo_attendance
WHERE work_type = '通常勤務'

UNION ALL

-- 退勤：予定時刻の前後18分。03:00閉店シフトは03:00より前
SELECT
    employee_id,
    DATE_ADD(
        TIMESTAMP(
            DATE_ADD(work_date, INTERVAL (end_plan <= start_plan) DAY),
            end_plan
        ),
        INTERVAL (
            CASE
                WHEN end_plan = '03:00:00' THEN -(FLOOR(RAND() * 18) + 1)
                ELSE FLOOR(RAND() * 37) - 18
            END
        ) MINUTE
    ),
    '退勤'
FROM tmp_demo_attendance
WHERE work_type = '通常勤務';

COMMIT;

-- 6. 登録結果の確認
SELECT COUNT(*) AS attendance_count FROM attendance;
SELECT COUNT(*) AS attendance_logs_count FROM attendance_logs;

SELECT employee_id, COUNT(*) AS scheduled_days
FROM attendance
GROUP BY employee_id
ORDER BY employee_id;







-- きんたくん 2026年12月分シフト・打刻データ自動生成
-- MariaDB 10.4対応
-- 既存の9～10月分などは残し、2026年12月分だけを入れ替えます。
-- administrators登録あり＝管理者・正社員（週5日程度）
-- administrators登録なし＝アルバイト（週3日程度）
-- 営業時間：09:00～翌03:00 / 勤務日切替：04:00:01
-- 実行前に必要なデータをバックアップしてください。

DROP TEMPORARY TABLE IF EXISTS tmp_dec_days;
DROP TEMPORARY TABLE IF EXISTS tmp_dec_ranked;
DROP TEMPORARY TABLE IF EXISTS tmp_dec_attendance;

-- 1. 12月の日付を生成
CREATE TEMPORARY TABLE tmp_dec_days AS
WITH RECURSIVE d AS (
    SELECT DATE('2026-12-01') AS work_date
    UNION ALL
    SELECT work_date + INTERVAL 1 DAY
    FROM d
    WHERE work_date < '2026-12-31'
)
SELECT work_date FROM d;
-- 2. 社員ごと・週ごとにランダムな出勤順位を付ける
CREATE TEMPORARY TABLE tmp_dec_ranked AS
SELECT
    e.employee_id,
    d.work_date,
    ROW_NUMBER() OVER (
        PARTITION BY e.employee_id, YEARWEEK(d.work_date, 1)
        ORDER BY RAND()
    ) AS rn
FROM employees e
CROSS JOIN tmp_dec_days d
WHERE e.retire_date IS NULL;

-- 3. 出勤日とシフト時刻をランダムに決める
CREATE TEMPORARY TABLE tmp_dec_attendance AS
SELECT
    x.employee_id,
    x.work_date,
    CASE
        WHEN x.is_part = 1 AND DAYOFWEEK(x.work_date) NOT IN (1, 7) THEN
            CASE x.shift_no
                WHEN 0 THEN '17:00:00' WHEN 1 THEN '18:00:00'
                WHEN 2 THEN '19:00:00' WHEN 3 THEN '20:00:00'
                ELSE '22:00:00'
            END
        WHEN x.is_part = 1 THEN
            CASE x.shift_no
                WHEN 0 THEN '09:00:00' WHEN 1 THEN '10:00:00'
                WHEN 2 THEN '11:00:00' WHEN 3 THEN '13:00:00'
                WHEN 4 THEN '15:00:00' WHEN 5 THEN '17:00:00'
                ELSE '19:00:00'
            END
        ELSE
            CASE x.shift_no
                WHEN 0 THEN '09:00:00' WHEN 1 THEN '10:00:00'
                WHEN 2 THEN '12:00:00' WHEN 3 THEN '14:00:00'
                WHEN 4 THEN '17:00:00'
                ELSE '18:00:00'
            END
    END AS start_plan,
    CASE
        WHEN x.is_part = 1 AND DAYOFWEEK(x.work_date) NOT IN (1, 7) THEN
            CASE x.shift_no
                WHEN 0 THEN '22:00:00' WHEN 1 THEN '23:00:00'
                WHEN 2 THEN '00:00:00' WHEN 3 THEN '01:00:00'
                ELSE '03:00:00'
            END
        WHEN x.is_part = 1 THEN
            CASE x.shift_no
                WHEN 0 THEN '17:00:00' WHEN 1 THEN '18:00:00'
                WHEN 2 THEN '19:00:00' WHEN 3 THEN '21:00:00'
                WHEN 4 THEN '23:00:00' WHEN 5 THEN '01:00:00'
                ELSE '03:00:00'
            END
        ELSE
            CASE x.shift_no
                WHEN 0 THEN '18:00:00' WHEN 1 THEN '19:00:00'
                WHEN 2 THEN '21:00:00' WHEN 3 THEN '23:00:00'
                WHEN 4 THEN '02:00:00'
                ELSE '03:00:00'
            END
    END AS end_plan,
    CASE
        WHEN x.work_rand < 0.025 THEN '有給休暇'
        WHEN x.work_rand < 0.045 THEN '欠勤'
        ELSE '通常勤務'
    END AS work_type
    FROM (
    SELECT
        r.employee_id,
        r.work_date,
        CASE WHEN a.employee_id IS NULL THEN 1 ELSE 0 END AS is_part,
        CASE
            WHEN a.employee_id IS NULL AND DAYOFWEEK(r.work_date) NOT IN (1, 7)
                THEN FLOOR(RAND() * 5)
            WHEN a.employee_id IS NULL
                THEN FLOOR(RAND() * 7)
            ELSE FLOOR(RAND() * 6)
        END AS shift_no,
        RAND() AS work_rand
    FROM tmp_dec_ranked r
    LEFT JOIN administrators a ON a.employee_id = r.employee_id
    WHERE r.rn <= CASE
        WHEN a.employee_id IS NULL THEN 3
        ELSE 5
    END
) x;

-- 4. 12月分だけ削除して、勤務予定を登録
START TRANSACTION;
DELETE FROM attendance_logs
WHERE DATE(time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND)
      BETWEEN '2026-12-01' AND '2026-12-31';

DELETE FROM attendance
WHERE work_date BETWEEN '2026-12-01' AND '2026-12-31';

INSERT INTO attendance
(employee_id, work_date, start_plan, end_plan, work_type)
SELECT employee_id, work_date, start_plan, end_plan, work_type
FROM tmp_dec_attendance;

-- 5. 通常勤務だけ、予定時刻から少しずらしたQR打刻を登録
-- 出勤：予定時刻から0～15分後
INSERT INTO attendance_logs (employee_id, time_stamp, time_type)
SELECT
    employee_id,
    DATE_ADD(TIMESTAMP(work_date, start_plan), INTERVAL FLOOR(RAND() * 16) MINUTE),
    '出勤'
FROM tmp_dec_attendance
WHERE work_type = '通常勤務'

UNION ALL
-- 退勤：予定時刻の前後18分。03:00閉店シフトは03:00より前
SELECT
    employee_id,
    DATE_ADD(
        TIMESTAMP(
            DATE_ADD(work_date, INTERVAL (end_plan <= start_plan) DAY),
            end_plan
        ),
        INTERVAL (
            CASE
                WHEN end_plan = '03:00:00' THEN -(FLOOR(RAND() * 18) + 1)
                ELSE FLOOR(RAND() * 37) - 18
            END
        ) MINUTE
    ),
    '退勤'
FROM tmp_dec_attendance
WHERE work_type = '通常勤務';

COMMIT;

-- 6. 登録結果を確認
SELECT COUNT(*) AS december_attendance_count
FROM attendance
WHERE work_date BETWEEN '2026-12-01' AND '2026-12-31';

SELECT COUNT(*) AS december_attendance_logs_count
FROM attendance_logs
WHERE DATE(time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND)
      BETWEEN '2026-12-01' AND '2026-12-31';

SELECT employee_id, COUNT(*) AS scheduled_days
FROM attendance
WHERE work_date BETWEEN '2026-12-01' AND '2026-12-31'
GROUP BY employee_id
ORDER BY employee_id;

--の後に間違えて出退勤のログもはいってるから👇も一緒にやること
START TRANSACTION;

DELETE FROM attendance_logs
WHERE DATE(time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND)
      BETWEEN '2026-12-01' AND '2026-12-31';

COMMIT;

--これをやったら好きにログつくってOK