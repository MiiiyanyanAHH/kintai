

<?php
//////////管理者ダッシュボード画面//////////

// 勤怠管理システムの共通設定を読み込む
require_once __DIR__ . '/../../common/attendance_config.php';

// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

// データベースに接続
$pdo = new PDO('mysql:host=localhost; dbname=kinta_db; charset=utf8mb4', 'root', '',
      [    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
           PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
      ]);

// セッションからログイン者の社員番号を取得
$employee_id = $_SESSION['employee_id'] ?? '';

// 社員番号からログイン者の氏名を取得
$sql = "SELECT employee_name
        FROM employees
        WHERE employee_id = :employee_id";

$stmt = $pdo->prepare($sql);
$stmt->execute(['employee_id' => $employee_id]);

// 検索結果から氏名を取得
$loginUser = $stmt->fetch();

// 今日の勤務日を取得する(ここを修正しました)
//$now = new DateTime('now', new DateTimeZone('Asia/Tokyo'));
//$now->modify('-4 hours -1 second'); // 4時間1秒前に設定
//$workDate = $now->format('Y-m-d');

// 現在の日時を取得する
$attendanceTime = date('Y-m-d H:i:s');

// 共通関数を使って今日の勤務日を取得する
$workDate = getWorkDate($attendanceTime);

// 勤務日の開始時刻を取得する
$startTime = getWorkStartTime($workDate);

// 勤務日の終了時刻を取得する
$endTime = getWorkEndTime($startTime);

// 今日の勤務予定者を取得するSQL
$sql = "SELECT 
              a.employee_id, 
              e.employee_name, 
              a.start_plan, 
              a.end_plan,

        (SELECT l.time_type
         FROM attendance_logs l
         WHERE l.employee_id = a.employee_id
               AND l.time_stamp >= :start_time1
               AND l.time_stamp < :end_time1
         ORDER BY l.time_stamp DESC LIMIT 1) AS latest_time_type,

        (SELECT DATE_FORMAT(l.time_stamp, '%H:%i')
         FROM attendance_logs l
         WHERE l.employee_id = a.employee_id
               AND l.time_stamp >= :start_time2
               AND l.time_stamp < :end_time2
               AND l.time_type = '出勤'
         ORDER BY l.time_stamp DESC LIMIT 1) AS attendance_time

        FROM attendance a
        INNER JOIN employees e ON a.employee_id = e.employee_id
        WHERE a.work_date = :work_date
        ORDER BY a.start_plan ASC";

// SQLを実行する
$stmt = $pdo->prepare($sql);
$stmt->execute([
    'start_time1' => $startTime,
    'end_time1' => $endTime,
    'start_time2' => $startTime,
    'end_time2' => $endTime,
    'work_date' => $workDate
]);


// 今日の勤務予定者をすべて取得
$todaySchedule = $stmt->fetchAll();

// 出勤中と未出勤の人数を初期化
$workingCount = 0;
$notWorkingCount = 0;

// 本日の出勤者を保存する配列
$todayAttendance = [];

// 勤務予定者を1人ずつ確認する
foreach ($todaySchedule as $schedule) {
    if ($schedule['latest_time_type'] === '出勤') {
        $workingCount++;
        // 本日の出勤者を配列に追加する
        $todayAttendance[] = [
            'employee_id' => $schedule['employee_id'],
            'employee_name' => $schedule['employee_name'],
            'attendance_time' => $schedule['attendance_time']
        ];
    } else if ($schedule['latest_time_type'] === null) {
        $notWorkingCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理者ダッシュボード</title>

    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/admin_dashboard.css">
    <link rel="stylesheet" href="../css/kanri_menu.css">
</head>

<body>
    
    <?php include('kanri_header.php'); ?>
    <?php include('kanri_sidebar.php'); ?>

    <main class="dashboard-main">
        <!-- 中央のメインコンテンツ -->
        <section class="dashboard-content">

            <!-- 上段：時計とログイン者情報 -->
            <div class="top-area">





            <!-- 時計・日付 -->
                <div class="clock-card">

                    <analog-clock
                        class="clock-circle"
                        size="150"
                        face-color="#FAFDFB"
                        rim-color="#B8CFC1"
                        marker-color="#356B57"
                        minute-marker-color="#9BB7A8"
                        hour-hand-color="#315B49"
                        minute-hand-color="#356B57"
                        second-hand-color="#C77D53"
                        centre-cap-color="#356B57">
                    </analog-clock>

                    <div class="clock-info">
                        <p id="today-date"></p>
                        <p id="current-time"></p>
                    </div>

                </div>


                <!-- 時計・日付 -->
                <!-- <div class="clock-card"> -->

                    <!-- <div class="clock-circle"> -->
                        <!-- <span>⌚</span> -->
                    <!-- </div> -->

                    <!-- <div class="clock-info"> -->
                        <!-- <p id="today-date"></p> -->
                        <!-- <p id="current-time"></p> -->
                    <!-- </div> -->

                <!-- </div> -->


                <!-- ログイン者情報・本日の出勤状況 -->
                <div class="profile-card">

                    <div class="login-info">

                        <p class="login-label">● ログイン中</p>

                        <h2>
                            <?= htmlspecialchars($loginUser['employee_name'] ?? '未登録', ENT_QUOTES, 'UTF-8') ?>
                        </h2>

                        <p class="authority-label">
                            正社員・管理者
                        </p>

                    </div>

                    <!-- 本日の出勤状況 -->
                    <div class="attendance-status">

                        <h3>本日の出勤状況</h3>

                        <div class="status-item">
                            <span>✓ 出勤中</span>
                            <strong><?= $workingCount ?> 名</strong>
                        </div>

                        <div class="status-item">
                            <span>◷ 未出勤</span>
                            <strong><?= $notWorkingCount ?> 名</strong>
                        </div>

                    </div>

                </div>

            </div>


            <!-- 中段：出勤者一覧と出勤予定一覧 -->
            <div class="attendance-area">

                <!-- 本日の出勤者 -->
                <div class="attendance-card">
                    <div class="card-heading green-heading">
                        ✓ 本日の出勤者
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>社員番号</th>
                                <th>氏名</th>
                                <th>出勤時刻</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($todayAttendance as $attendance): ?>
                            <tr>
                                <td><?= htmlspecialchars($attendance['employee_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($attendance['employee_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($attendance['attendance_time'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>


                <!-- 出勤予定の方 -->
                <div class="attendance-card">
                    <div class="card-heading orange-heading">
                        ▦ 出勤予定の方
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>社員番号</th>
                                <th>氏名</th>
                                <th>予定出勤時刻</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($todaySchedule as $schedule): ?>
                            <tr>
                                <td><?= htmlspecialchars($schedule['employee_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($schedule['employee_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(substr($schedule['start_plan'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                </div>

            </div>
        </section>
    </main>


    <?php include('footer.php'); ?>


  

    <!-- </script> -->
    <script src="../../Admin/js/clock.js"></script>
   <script src="../../QR/js/analog-clock.js"></script>
    <script src="../js/kanri_menu.js"></script>
</body>
</html>
