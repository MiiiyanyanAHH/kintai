

<?php
//////////csvデータとしてダウンロード//////////

// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

// 勤怠データを取得・整理する関数を読み込む
require_once __DIR__ . '/prepare_attendance_data.php';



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


   //勤怠データを取得・整理する
   $attendanceList = prepareAttendanceData($pdo, $startDate, $endDate);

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
