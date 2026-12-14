<?php
// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';


// データベースに接続する
$pdo = new PDO(
    'mysql:host=localhost;dbname=kinta_db;charset=utf8',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);


// CSV出力画面で選択された年月を取得する
$month = $_GET['month'] ?? "";

// 年月が正しい形式になっているか確認する
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    exit('年月の指定が正しくありません。');
}

// 年と月を取り出す
$year = date('Y', strtotime($month));
$monthnumber = date('n', strtotime($month));

// 月の初日と翌月の初日を取得する
$startDate = $month . '-01';
$endDate = date('Y-m-d', strtotime($startDate . '+1 month'));


// 通常の勤怠情報を取得する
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
        ) AS original_start_time_stamp,

        /* 修正前の退勤日時を取得する */
        MAX(
            CASE
                WHEN l.time_type = '退勤'
                THEN l.time_stamp
            END
        ) AS original_end_time_stamp

    FROM attendance AS a

    /* 社員情報を結び付ける */
    INNER JOIN employees AS e
        ON a.employee_id = e.employee_id

    /* 打刻ログを結び付ける */
    LEFT JOIN attendance_logs AS l
        ON a.employee_id = l.employee_id
        AND DATE(l.time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND) = a.work_date

    /* 指定した年月の勤怠情報を取得する */
    WHERE a.work_date >= :start_date
        AND a.work_date < :end_date

    GROUP BY
        e.employee_id,
        e.employee_name,
        a.work_date,
        a.start_plan,
        a.end_plan,
        a.work_type

    /* 社員ID順、勤務日順に並べる */
    ORDER BY
        e.employee_id,
        a.work_date
";

// SQLを実行する準備をする
$stmt = $pdo->prepare($sql);

// 年月の範囲を指定して実行する
$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

// 通常の勤怠情報を配列に保存する
$attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);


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
?>


<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/preview.css">
    <link rel="stylesheet" href="../css/kanri_menu.css">

    <title>プレビュー</title>
</head>

<body>

    <!-- 管理者ヘッダー -->
    <?php include('kanri_header.php'); ?>

    <!-- 管理者サイドメニュー -->
    <?php include('kanri_sidebar.php'); ?>


    <!-- メイン部分 -->
    <main class="container">

        <div>

            <!-- プレビュータイトルと各ボタン -->
            <div class="preview-heading">

                <!-- 戻るボタン -->
                <a href="../../Admin/php/csv_export.php" class="backbutton">
                    ←戻る
                </a>

                <!-- プレビュー画面のタイトル -->
                <p><?= $year ?>年<?= $monthnumber ?>月 プレビュー</p>

                <!-- CSV出力ボタン -->
                <a
                    href="csv_download.php?month=<?= urlencode($month) ?>"
                    class="csv-download-button"
                >

                    <!-- ダウンロードアイコン -->
                    <span class="download-icon">
                        <span></span>
                    </span>

                    <!-- ボタンの文字 -->
                    CSV出力

                </a>

            </div>


            <!-- 勤怠データのスクロール部分 -->
            <div class="table-scroll">

                <table class="preview-table">

                    <!-- テーブルの見出し -->
                    <thead>
                        <tr>
                            <th>社員ID</th>
                            <th>社員名</th>
                            <th>日付</th>
                            <th>出勤予定</th>
                            <th>退勤予定</th>
                            <th>出勤</th>
                            <th>退勤</th>
                            <th>勤務区分</th>
                        </tr>
                    </thead>


                    <!-- 勤怠データの表示 -->
                    <tbody>

                        <?php foreach ($attendanceList as $row): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($row['employee_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['employee_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['work_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row['start_plan'] ?? '', 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row['end_plan'] ?? '', 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row['start_time'] ?? '', 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row['end_time'] ?? '', 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['work_type'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>


    <!-- フッター -->
    <?php include('footer.php'); ?>

    <!-- ハンバーガーメニューの動作 -->
    <script src="../js/kanri_menu.js"></script>

</body>
</html>
