<?php
// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

    // データベースに接続
    $pdo = new PDO(
        'mysql:host=localhost;dbname=kinta_db;charset=utf8',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 選択された年月を取得する
    $month = $_GET['month'] ?? "";

    // 年月の形式を確認する
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        exit('年月の指定が正しくありません。');
    }

    // 年と月を取り出す
    $year = date('Y', strtotime($month));
    $monthnumber = date('n', strtotime($month));

    // 月の初日と翌月の初日を取得する
    $startDate = $month . '-01';
    $endDate = date('Y-m-d', strtotime($startDate . '+1month'));


    /* 通常の勤怠情報を取得するSQL */
    $sql = "
        SELECT
            e.employee_id,
            e.employee_name,
            a.work_date,
            a.start_plan,
            a.end_plan,
            a.work_type,

            /* 出勤時刻を取得する */
            MAX(
                CASE
                    WHEN l.time_type = '出勤'
                    THEN DATE_FORMAT(l.time_stamp, '%H:%i')
                END
            ) AS start_time,

            /* 退勤時刻を取得する */
            MAX(
                CASE
                    WHEN l.time_type = '退勤'
                    THEN DATE_FORMAT(l.time_stamp, '%H:%i')
                END
            ) AS end_time,

            /* 修正前の出勤日時を取得する */
            MAX(
                CASE
                    WHEN l.time_type = '出勤'
                    THEN l.time_stamp
                END
            ) AS original_start_timestamp,

            /* 修正前の退勤日時を取得する */
            MAX(
                CASE
                    WHEN l.time_type = '退勤'
                    THEN l.time_stamp
                END
            ) AS original_end_timestamp

        FROM attendance AS a

        INNER JOIN employees AS e
            ON a.employee_id = e.employee_id

        LEFT JOIN attendance_logs AS l
            ON a.employee_id = l.employee_id
            AND DATE(l.time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND) = a.work_date

        WHERE a.work_date >= :start_date
            AND a.work_date < :end_date

        GROUP BY
            e.employee_id,
            e.employee_name,
            a.work_date,
            a.start_plan,
            a.end_plan,
            a.work_type

        ORDER BY
            e.employee_id,
            a.work_date
    ";

    // SQLを実行する準備
    $stmt = $pdo->prepare($sql);

    // 検索期間を指定して実行
    $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    // 通常の勤怠情報を配列に保存
    $attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // 管理者が追加・修正した勤怠情報を取得するSQL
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

        INNER JOIN employees AS e
            ON d.employee_id = e.employee_id

        WHERE d.work_date >= :start_date
            AND d.work_date < :end_date
            AND d.is_deleted = 0

        ORDER BY d.detail_id DESC
    ";

    // SQLを実行する準備
    $stmt = $pdo->prepare($sql);

    // 検索期間を指定して実行
    $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    // 管理者が追加・修正した勤怠情報を配列に保存
    $detailsList = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // 2つの日時が同じかどうかを確認する
    $sameTimestamp = function($a, $b) {

        // 両方NULLの場合は同じと判断
        if (empty($a) && empty($b)) {
            return true;
        }

        // 片方だけNULLの場合は異なると判断
        if (empty($a) || empty($b)) {
            return false;
        }

        // 日時を比較する
        return strtotime($a) === strtotime($b);
    };


    // 通常の勤怠情報を1件ずつ確認
    foreach ($attendanceList as &$row) {

        // 管理者が追加・修正した勤怠情報を1件ずつ確認
        foreach ($detailsList as $detail) {

            // 修正データ以外は対象外
            if ($detail['operation_type'] !== '修正') {
                continue;
            }

            // 社員IDと勤務日を確認
            if (
                $row['employee_id'] !== $detail['employee_id'] ||
                $row['work_date'] !== $detail['work_date']
            ) {
                continue;
            }

            // 修正前の出勤時刻と退勤時刻が同じかどうかを確認
            if (
                !$sameTimestamp($row['original_start_timestamp'], $detail['original_start_timestamp']) ||
                !$sameTimestamp($row['original_end_timestamp'], $detail['original_end_timestamp'])
            ) {
                continue;
            }

            // 管理者が修正した内容を反映
            $row['start_time'] = $detail['start_time'];
            $row['end_time'] = $detail['end_time'];
            $row['work_type'] = $detail['work_type'];

            // 対応する修正が見つかったので終了
            break;
        }
    }

    // foreachで使用した参照を解除
    unset($row);


    // 管理者が追加した勤怠情報を1件ずつ確認
    foreach ($detailsList as $detail) {

        // 追加データ以外は対象外
        if ($detail['operation_type'] !== '追加') {
            continue;
        }

        // 通常の勤怠情報に新しい行として追加
        $attendanceList[] = [
            'employee_id' => $detail['employee_id'],
            'employee_name' => $detail['employee_name'],
            'work_date' => $detail['work_date'],
            'start_plan' => null,
            'end_plan' => null,
            'start_time' => $detail['start_time'],
            'end_time' => $detail['end_time'],
            'work_type' => $detail['work_type']
        ];
    }


    // 社員ID・勤務日・出勤時刻の順番に並び替え
    usort($attendanceList, function($a, $b) {

        // 社員IDを比較
        $result = strcmp($a['employee_id'], $b['employee_id']);

        if ($result !== 0) {
            return $result;
        }

        // 勤務日を比較
        $result = strcmp($a['work_date'], $b['work_date']);

        if ($result !== 0) {
            return $result;
        }

        // 出勤時刻を比較
        return strcmp($a['start_time'] ?? '', $b['start_time'] ?? '');
    });


    // ダウンロードするCSVファイルの名前を作成
    $filename = 'kintakun_' . $month . '.CSV';

    // CSVファイルとしてダウンロードする
    header('Content-Type: text/csv; charset=UTF-8');

    // ダウンロード時のファイル名を指定
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // CSVの出力先を指定
    $output = fopen('php://output', 'w');

    // Excelで日本語が文字化けしないようにBOMを付ける
    fwrite($output, "\xEF\xBB\xBF");

    // CSVの見出しを出力
    fputcsv($output, [
        '社員ID',
        '社員名',
        '日付',
        '出勤予定',
        '退勤予定',
        '出勤',
        '退勤',
        '勤務区分'
    ], ',', '"', '');

    // 統合した勤怠情報を1件ずつ取り出す
    foreach ($attendanceList as $row) {

        // 勤怠情報をCSV形式の1行として出力する
        fputcsv($output, [
            $row['employee_id'],
            $row['employee_name'],
            $row['work_date'],
            substr($row['start_plan'] ?? '', 0, 5),
            substr($row['end_plan'] ?? '', 0, 5),
            $row['start_time'] ?? '',
            $row['end_time'] ?? '',
            $row['work_type'] ?? ''
        ]);
    }

    // CSVファイルを閉じる
    fclose($output);

    exit;

?>
