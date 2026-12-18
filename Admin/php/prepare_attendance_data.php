
<?php
///////////(csv用）勤怠データを取得・整理する関数//////////

// 勤怠管理システムの共通設定を読み込む
require_once __DIR__ . '/../../common/attendance_config.php';

// 勤怠データを取得・整理する関数
function prepareAttendanceData($pdo, $startDate, $endDate) {

    // 共通設定から勤務日切り替え時刻を取得する
    $cutoffHour = ATTENDANCE_CUTOFF_HOUR;

    // 通常の勤怠情報と、予定のない打刻情報を取得する
    $sql = "
    SELECT
        e.employee_id,
        e.employee_name,
        base.work_date,
        base.start_plan,
        base.end_plan,
        base.work_type,

        /* 出勤時刻 */
        l.start_time,

        /* 退勤時刻 */
        l.end_time,

        /* 修正前の出勤日時 */
        l.original_start_time_stamp,

        /* 修正前の退勤日時 */
        l.original_end_time_stamp

    FROM (

        /* ① 勤務予定がある勤怠を取得 */
        SELECT
            a.employee_id,
            a.work_date,
            a.start_plan,
            a.end_plan,
            a.work_type

        FROM attendance AS a

        WHERE a.work_date >= :attendance_start
            AND a.work_date < :attendance_end

        UNION ALL

        /* ② 勤務予定がなく、打刻だけある日を取得 */
        SELECT
            log_days.employee_id,
            log_days.work_date,
            NULL AS start_plan,
            NULL AS end_plan,
            '通常勤務' AS work_type

        FROM (
            SELECT
                employee_id,
                DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) AS work_date

            FROM attendance_logs

            WHERE DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) >= :log_start
                AND DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) < :log_end

            GROUP BY
                employee_id,
                DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND)

        ) AS log_days

        /* 同じ日に勤務予定がある場合は除外 */
        LEFT JOIN attendance AS a
            ON log_days.employee_id = a.employee_id
            AND log_days.work_date = a.work_date

        WHERE a.employee_id IS NULL

    ) AS base

    /* 社員情報を結び付ける */
    INNER JOIN employees AS e
        ON base.employee_id = e.employee_id

    /* 打刻情報を勤務日ごとにまとめて結び付ける */
    LEFT JOIN (

        SELECT
            employee_id,
            DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) AS work_date,

            MAX(
                CASE
                    WHEN time_type = '出勤'
                    THEN DATE_FORMAT(time_stamp, '%H:%i')
                END
            ) AS start_time,

            MAX(
                CASE
                    WHEN time_type = '退勤'
                    THEN DATE_FORMAT(time_stamp, '%H:%i')
                END
            ) AS end_time,

            MAX(
                CASE
                    WHEN time_type = '出勤'
                    THEN time_stamp
                END
            ) AS original_start_time_stamp,

            MAX(
                CASE
                    WHEN time_type = '退勤'
                    THEN time_stamp
                END
            ) AS original_end_time_stamp

        FROM attendance_logs

        WHERE DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) >= :summary_start
            AND DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND) < :summary_end

        GROUP BY
            employee_id,
            DATE(time_stamp - INTERVAL {$cutoffHour} HOUR - INTERVAL 1 SECOND)

    ) AS l
        ON base.employee_id = l.employee_id
        AND base.work_date = l.work_date

    ORDER BY
        e.employee_id,
        base.work_date
    ";

    // SQLを実行する準備
    $stmt = $pdo->prepare($sql);

    // 対象年月を指定して実行
    $stmt->execute([
        ':attendance_start' => $startDate,
        ':attendance_end' => $endDate,
        ':log_start' => $startDate,
        ':log_end' => $endDate,
        ':summary_start' => $startDate,
        ':summary_end' => $endDate
    ]);

    // 通常の勤怠情報を配列に保存
    $attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    // attendance_detailsテーブルから管理者が追加・修正した勤怠情報を取得する
    $sql = "
        SELECT
            d.detail_id,
            d.employee_id,
            e.employee_name,
            d.work_date,
            d.start_time,
            d.end_time,
            d.work_type,
            d.original_start_timestamp,
            d.original_end_timestamp,
            d.operation_type

        FROM attendance_details AS d

        /* 社員情報を結び付ける */
        INNER JOIN employees AS e
            ON d.employee_id = e.employee_id

        /* 指定した年月の削除されていないデータを取得する */
        WHERE d.work_date >= :start_date
            AND d.work_date < :end_date
            AND d.is_deleted = 0

        /* 詳細IDの大きい順に並べる */
        ORDER BY d.detail_id DESC
    ";

    // SQLを実行する準備をする
    $stmt = $pdo->prepare($sql);

    // 年月の範囲を指定して実行する
    $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    // 管理者による勤怠情報を配列に保存する
    $detailsList = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    // 通常の勤怠データと管理者が修正したデータの、修正前の日時が一致するか確認する
    $sameTimestamp = function ($a, $b) {

        // 両方NULLの場合は同じと判断する
        if (empty($a) && empty($b)) {
            return true;
        }

        // 片方だけNULLの場合は異なると判断する
        if (empty($a) || empty($b)) {
            return false;
        }

        return strtotime($a) === strtotime($b);
    };


    // 通常の勤怠情報に管理者の修正内容を反映する
    foreach ($attendanceList as &$row) {

        foreach ($detailsList as $detail) {

            // 修正データ以外は対象外
            if ($detail['operation_type'] !== '修正') {
                continue;
            }

            // 社員IDと勤務日を確認する
            if (
                $row['employee_id'] !== $detail['employee_id'] ||
                $row['work_date'] !== $detail['work_date']
            ) {
                continue;
            }

            // 修正前の出勤日時と退勤日時が一致するか確認する
            if (
                !$sameTimestamp(
                    $row['original_start_time_stamp'],
                    $detail['original_start_timestamp']
                ) ||
                !$sameTimestamp(
                    $row['original_end_time_stamp'],
                    $detail['original_end_timestamp']
                )
            ) {
                continue;
            }

            // 管理者が修正した内容を反映する
            $row['start_time'] = $detail['start_time'];
            $row['end_time'] = $detail['end_time'];
            $row['work_type'] = $detail['work_type'];

            // 対応する修正が見つかったので終了する
            break;
        }
    }

    // foreachで使用した参照を解除する
    unset($row);


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    // 管理者が追加した勤怠情報を追加する
    foreach ($detailsList as $detail) {

        // 追加データ以外は対象外
        if ($detail['operation_type'] !== '追加') {
            continue;
        }

        // 表示用の勤怠データを作成する
        $attendanceList[] = [
            'employee_id' => $detail['employee_id'],
            'employee_name' => $detail['employee_name'],
            'work_date' => $detail['work_date'],

            // 管理者の追加分には勤務予定がないため空欄にする
            'start_plan' => null,
            'end_plan' => null,

            'start_time' => $detail['start_time'],
            'end_time' => $detail['end_time'],
            'work_type' => $detail['work_type']
        ];
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    // 勤怠情報が要確認かどうか判定する
    foreach ($attendanceList as &$row) {

        // 出勤・退勤時刻を取得する
        $startTime = $row['start_time'] ?? '';
        $endTime = $row['end_time'] ?? '';

        // 出勤・退勤の有無を確認する
        $hasStartTime = !empty($startTime);
        $hasEndTime = !empty($endTime);

        // 勤務予定が登録されているか確認する
        $hasSchedule = (
            !empty($row['start_plan']) ||
            !empty($row['end_plan'])
        );

        // 勤務区分を取得する
        $workType = $row['work_type'] ?? '';

        // 初期状態は通常とする
        $row['is_attention'] = false;

        // ① 欠勤なのに打刻がある場合
        if ($workType === '欠勤') {

            if ($hasStartTime || $hasEndTime) {
                $row['is_attention'] = true;
            }

        // ② 有給なのに出勤・退勤時刻がそろっていない場合
        } elseif ($workType === '有給') {

            if (!$hasStartTime || !$hasEndTime) {
                $row['is_attention'] = true;
            }

        // ③ 勤務予定があるのに出勤・退勤時刻がそろっていない場合
        } elseif ($hasSchedule) {

            if (!$hasStartTime || !$hasEndTime) {
                $row['is_attention'] = true;
            }

        // ④ 勤務予定がないのに打刻がある場合
        } elseif ($hasStartTime || $hasEndTime) {

            $row['is_attention'] = true;
        }
    }

    // foreachで使用した参照を解除する
    unset($row);


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    // 表示順を整理する
    usort($attendanceList, function ($a, $b) {

        // 社員ID順に並べる
        $result = strcmp($a['employee_id'], $b['employee_id']);

        if ($result !== 0) {
            return $result;
        }

        // 勤務日順に並べる
        $result = strcmp($a['work_date'], $b['work_date']);

        if ($result !== 0) {
            return $result;
        }

        // 出勤時刻順に並べる
        return strcmp(
            $a['start_time'] ?? '',
            $b['start_time'] ?? ''
        );
    });

    // 取得した勤怠情報を返す
    return $attendanceList;
}
