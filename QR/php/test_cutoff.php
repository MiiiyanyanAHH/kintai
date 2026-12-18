
<?php

// 共通設定ファイルを読み込む
require_once __DIR__ . '/../../common/attendance_config.php';

// テストする打刻時刻
$testTimes = [
    '2026-12-18 03:59:59',
    '2026-12-18 04:00:00',
    '2026-12-18 04:00:01'
];

echo "<h2>勤務日切り替えテスト</h2>";

foreach ($testTimes as $attendanceTime) {

    // 勤務日を取得
    $targetDate = getWorkDate($attendanceTime);

    // 勤務日の開始時刻を取得
    $startTime = getWorkStartTime($targetDate);

    // 勤務日の終了時刻を取得
    $endTime = getWorkEndTime($startTime);

    echo "<hr>";

    echo "打刻時刻：" . $attendanceTime . "<br>";
    echo "勤務日：" . $targetDate . "<br>";
    echo "開始時刻：" . $startTime . "<br>";
    echo "終了時刻：" . $endTime . "<br>";
}

?>
