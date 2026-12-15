

<?php
////////////csvプレビュー画面//////////

// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

// 勤怠データを取得・整理する関数を読み込む
require_once __DIR__ . '/prepare_attendance_data.php';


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


//関数呼び出し 勤怠データを取得・整理する
$attendanceList = prepareAttendanceData($pdo, $startDate, $endDate);

// 要確認の勤怠データの件数を数える
$attentionCount = 0;

foreach ($attendanceList as $row) {
    if (!empty($row['is_attention'])) {
        $attentionCount++;
    }
}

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
                        onclick="<?= $attentionCount > 0 ? "return confirm('要確認の勤怠データが {$attentionCount} 件あります。このままCSVを出力しますか？');" : '' ?>"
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

                            <tr class="<?= !empty($row['is_attention']) ? 'status-check' : '' ?>">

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
