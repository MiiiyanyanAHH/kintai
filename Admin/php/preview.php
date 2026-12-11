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

<?php
      // セッションを開始する(ページを移動してもログイン情報などを引き継ぐための仕組み)
      // 管理者がログインしているかどうかを確認するときなどに使う
      session_start();
?>

<?php 
      // データベースに接続(PHPからMySQLに接続する処理)
      $pdo = new PDO('mysql:host=localhost;dbname=kinta_db;charset=utf8','root','',[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

      // CSV出力画面で選択された年月を取得する(CSV出力画面で「2026年11月」を選んだ場合、preview.php?month=2026-11という形で年月が送られてくる。
      // その2026-11 を $month に保存している)、 ?? ""はまだ年月が送られていない場合は、空欄にする
      //
      $month = $_GET['month'] ?? "";

      // 年月が正しい形式になっているか確認
      if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        exit('年月の指定が正しくありません。');
      }

      // 年と月を取り出す($month が 2026-11 の場合、 $year は 2026、$monthnumber は 11 になる)
      $year = date('Y', strtotime($month));
      $monthnumber = date('n', strtotime($month));

      // 月の初日と翌月の初日を取得する [月末の日付を計算する代わりに、翌月の1日を取得してその日の前のデータを選ぶ。] 
      $startDate = $month. '-01';
      $endDate = date('Y-m-d', strtotime($startDate. '+1month'));

      // 通常の勤怠情報を取得(attendanceテーブルから、社員ID、社員名、勤務日、出勤予定、退勤予定、勤務区分を取得 ) 
      $sql = "
        SELECT e.employee_id,
               e.employee_name,
               a.work_date,
               a.start_plan,
               a.end_plan,
               a.work_type,

        /* 出勤時刻を取得する (出勤の打刻データを探して、時刻だけを取り出し、start_timeという名前で取得する)*/
        /* CASEで出勤と退勤を分ける理由:出勤と退勤のデータを区別して、それぞれ別の時刻として取得するため*/
        Max(
          CASE
               -- 打刻区分が「出勤」の場合
              WHEN l.time_type = '出勤'
               -- 打刻時刻から時・分だけを取得する
              THEN DATE_FORMAT(l.time_stamp, '%H:%i')
          END
        )AS start_time,  -- 取得した出勤時刻にstart_timeという名前を付ける

        /* 退勤時刻を取得する */
        Max(
          CASE
              -- 打刻区分が「退勤」の場合
              WHEN l.time_type = '退勤'
               -- 打刻時刻から時・分だけを取得する
              THEN DATE_FORMAT(l.time_stamp, '%H:%i')
          END
        )AS end_time,  -- 取得した退勤時刻にend_timeという名前を付ける

        /* 修正前の出勤日時を取得する */
        MAX(
          CASE
              -- 打刻区分が「出勤」の場合
              WHEN l.time_type = '出勤'
               -- 年月日・時・分・秒を含む元の打刻日時を取得する
              THEN l.time_stamp 
          END
        )AS original_start_time_stamp, -- 修正前の出勤日時に名前を付ける

        /* 修正前の退勤日時を取得する(QRコードで最初に打刻した退勤日時を取得) */
        MAX(
          CASE
          -- 打刻区分が「退勤」の場合
              WHEN l.time_type = '退勤'
           -- 年月日・時・分・秒を含む元の打刻日時を取得する
              THEN l.time_stamp
          END
        )AS original_end_time_stamp -- 修正前の退勤日時に名前を付ける

        -- 勤怠テーブルを基準にしてデータを取得する
        FROM attendance AS a

        -- attendance と employees の2つのテーブルを結び付けている(社員IDが同じデータ同士を結び付ける)
        INNER JOIN employees AS e
              ON a.employee_id = e.employee_id

        -- LEFT JOIN を使って、勤怠情報に打刻ログを結び付けている(社員IDが同じこと、勤務日が同じことを条件にして結び付ける)
        LEFT JOIN attendance_logs AS l
              ON a.employee_id = l.employee_id
        AND DATE(l.time_stamp - INTERVAL 4 HOUR - INTERVAL 1 SECOND) = a.work_date

        -- 取得する勤務日の範囲を指定する(例えば11月分なら、開始日：2026-11-01、終了日：2026-12-01 これで11月1日から11月30日までのデータを取得できる)
        WHERE a.work_date >= :start_date
        AND a.work_date < :end_date

        GROUP BY
                e.employee_id,
                e.employee_name,
                a.work_date,
                a.start_plan,
                a.end_plan,
                a.work_type

        -- 表示する順番を指定する(e.employee_id：社員ID順, a.work_date：勤務日順)   
        ORDER BY
                e.employee_id,
                a.work_date";
      
      // SQLを実行する準備(データベースから勤怠データを取得する処理を書く)
      $stmt = $pdo->prepare($sql);

      // 年月の範囲を指定して実行
      $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
      ]);

      // 通常の勤怠情報を配列にする(先ほど実行したSQLで取得した勤怠情報を、PHPで扱える配列に変換している)
      $attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);  
      
      // attendance_details テーブルから,管理者が追加・修正した勤怠情報を取得する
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

            -- 3つの条件を指定(指定した開始日以降であること、指定した終了日より前であること、削除されていないこと)
            WHERE d.work_date >= :start_date
            AND d.work_date < :end_date
            AND d.is_deleted = 0

            -- 新しく登録されたデータが先に来る並び順
            ORDER BY d.detail_id DESC";

      $stmt = $pdo->prepare($sql);
      $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
      ]);

      // 管理者による勤怠情報を取得(取得した管理者の勤怠情報を $detailsList という配列に保存)
      $detailsList = $stmt ->fetchAll(PDO::FETCH_ASSOC);

      // CSVプレビューに反映済みの、[月別勤怠修正画面の]勤怠詳細ID(detail_id)を記録する配列
      $usedDetailIds = [];

      // 通常の勤怠データと管理者が修正したデータの、修正前の日時が一致するか確認する
      // $sameTimestamp(2つの日時が同じかどうかを確認する処理を入れておく変数)
      $sameTimestamp = function($a,$b) {
        // 両方NULLの場合は同じと判断
        if(empty($a) && empty($b)) {
          return true;
        }

        // 片方だけNULLの場合は異なる
        if(empty($a) || empty($b)) {
          return false;
        }

        return strtotime($a) === strtotime($b);
      };

      // 通常の勤怠情報を1件ずつ確認($attendanceList：通常の勤怠情報,$detailsList：管理者が追加・修正した勤怠情報)
      foreach($attendanceList as &$row) {
        foreach($detailsList as $detail) {
          // 修正データ以外は対象外
          if($detail['operation_type'] !== '修正') {
            continue;
          } 
          
          // 社員IDと勤務日を確認
          if($row['employee_id'] !== $detail['employee_id'] || $row['work_date'] !== $detail['work_date']) {
            continue;
          }

          // 修正前の出勤時刻と退勤時刻が同じかどうかを確認
          if(!$sameTimestamp($row['original_start_time_stamp'], $detail['original_start_timestamp']) || !$sameTimestamp($row['original_end_time_stamp'], $detail['original_end_timestamp'])) {
            continue;
          }

          // 管理者が修正した内容を反映
          $row['start_time'] = $detail['start_time'];
          $row['end_time'] = $detail['end_time'];
          $row['work_type'] = $detail['work_type'];

        // 反映した修正IDを記録
        $usedDetailIds[] = $detail['detail_id'];

        // 対応する修正が見つかったので終了
        break;

        }
      }

      unset($row); // 

      /* 管理者が追加した勤怠情報を追加 */
      // 管理者による追加・未反映の修正を確認
      foreach($detailsList as $detail) {
        // すでに通常の勤怠に反映したものは除外
        if(in_array($detail['detail_id'],$usedDetailIds)) {
          continue;
        }

        // 表示用の勤怠データを作成
        $attendanceList[] = [
          'employee_id' => $detail['employee_id'],
          'employee_name' => $detail['employee_name'],
           'work_date' => $detail['work_date'],

        // 管理者追加分には勤務予定がないため空欄
        'start_plan' => null,
        'end_plan' => null,

        'start_time' => $detail['start_time'],
        'end_time' => $detail['end_time'],
        'work_type' => $detail['work_type']
          ];

      }

      /*表示順を整理 */
      usort($attendanceList, function($a,$b) {
        // 社員ID順
        $result = strcmp($a['employee_id'],$b['employee_id']);

        if($result !== 0) {
          return $result;
        }

        // 勤務日順
        $result = strcmp($a['work_date'],$b['work_date']);

        if($result !== 0) {
          return $result;
        }

        // 出勤時刻順
        return strcmp($a['start_time'] ?? '', $b['start_time'] ??  '');
      
      });
?>

<body>
    <a href="../../Admin/php/csv_export.php" class="backbutton">←戻る</a>

    <?php include('kanri_header.php'); ?>
    <?php include('kanri_sidebar.php'); ?>

  <main class="container">
    <div>
 

      <p><?= $year ?>年<?= $monthnumber ?>月 プレビュー</p>                          

<div class="table-scroll">      
  <table class="preview-table">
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
   <?php include('footer.php'); ?> 
   <script src="../js/kanri_menu.js"></script>
</body>
</html>