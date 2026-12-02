<?php
    
      // データベースに接続
      $pdo = new PDO('mysql:host=localhost;dbname=kinta_db;charset=utf8','root','');

      // 選択された年月を取得する
      // まだ年月が送られていない場合は、空欄にする
      $month = $_GET['month'] ?? "";

      // 年月の形式を確認する
      if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        exit('年月の指定が正しくありません。');
      }

      // 年と月を取り出す
      $year = date('Y', strtotime($month));
      $monthnumber = date('n', strtotime($month));

      /* 月の初日と翌月の初日を取得する [月末の日付を計算する代わりに、翌月の1日を取得してその日の前のデータを選ぶ。] */
      $startDate = $month. '-01';
      $endDate = date('Y-m-d', strtotime($startDate. '+1month'));

      /*  出勤予定と退勤予定の時刻と、出退勤ログテーブルから実際の出退勤時刻を取得するSQL */
      $sql = "
        SELECT e.employee_id,
               e.employee_name,
               a.work_date,
               a.start_plan,
               a.end_plan,
               a.work_type,

        Max(
          /* CASE WHENは、出勤の打刻だった場合だけ、その時刻を取り出す */
          CASE
              WHEN l.time_type = '出勤' /* 打刻区分を確認  */
              THEN DATE_FORMAT(l.time_stamp, '%H:%i') /*TIME()は秒数も表示されるため、DATE_FORMAT()に変更*/
          END
        ) AS start_time ,/* 取得した時刻に start_time という名前を付ける */

        Max(
          CASE
              WHEN l.time_type = '退勤'
              THEN DATE_FORMAT(l.time_stamp, '%H:%i') 
          END
        ) AS end_time,

        /* 修正前の出勤・退勤時刻を取得するSQLを追加 */

        MAX(
          CASE
              WHEN l.time_type = '出勤'
              THEN l.time_stamp
          END
        ) AS original_start_timestamp,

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
                a.work_date ";

      // SQLを実行する準備(データベースから勤怠データを取得する処理を書く)
      $stmt = $pdo->prepare($sql);

      // 検索期間を渡してして実行
      $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
      ]);

      // SQLで取得した通常の勤怠情報を配列に保存
      $attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // 管理者が追加・修正した勤怠情報を取得するSQL
      $sql = "
        SELECT d.detail_id,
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

                ORDER BY d.detail_id DESC";
      
       // SQLを実行する準備(データベースから勤怠データを取得する処理を書く)
      $stmt = $pdo->prepare($sql);

      // 検索期間を渡してして実行
      $stmt->execute([
        ':start_date' => $startDate,
        ':end_date' => $endDate
      ]);
      
      // 管理者が追加・修正した勤怠情報を配列に保存
      $detailsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // 2つの日時が同じかどうかを確認する(通常の勤怠情報と管理者の修正データの「修正前の時刻」が一致しているか確認するための処理)
      $sameTimestamp = function($a,$b) {
        // 両方NULLの場合は同じと判断
        if(empty($a) && empty($b)) {
          return true;
        }
        // 片方だけNULLの場合は違うと判断
        if(empty($a) || empty($b)) {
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
          if ($row['employee_id'] !== $detail['employee_id'] || $row['work_date'] !== $detail['work_date']) {
            continue;
          }
          // 修正前の出勤時刻と、退勤時刻を確認
          if (!$sameTimestamp($row['original_start_timestamp'], $detail['original_start_timestamp']) || 
                    !$sameTimestamp($row['original_end_timestamp'], $detail['original_end_timestamp'])) {
            continue;
          }
          // 修正後の勤怠情報を反映
          $row['start_time'] = $detail['start_time'];
          $row['end_time'] = $detail['end_time'];
          $row['work_type'] = $detail['work_type'];

          // 一致する修正データが見つかったので次の行へ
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
        $attendanceList[] = ['employee_id' => $detail['employee_id'],
                             'employee_name' => $detail['employee_name'],
                             'work_date' => $detail['work_date'],
                             'start_plan' => null,
                             'end_plan' => null,
                             'start_time' => $detail['start_time'],
                             'end_time' => $detail['end_time'],
                             'work_type' => $detail['work_type']];
      }

       // 社員ID・勤務日・出勤時刻の順番に並び替え
      usort($attendanceList, function($a,$b) {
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

      // 選択された年月を使って、ダウンロードするCSVファイルの名前を作成
      $filename = 'kintakun_' .$month. '.CSV';

      // CSVファイルとしてダウンロードする
      // ブラウザに、これから送信するデータがUTF-8のCSV形式であることを伝えている
      header('Content-Type: text/csv; charset=UTF-8'); 
      // ブラウザにファイルをダウンロードするように指示(attachment)し、ダウンロード時のファイル名を指定(filename)
      header('Content-Disposition: attachment; filename="' .$filename. '"');

      // CSVの出力先を指定[fopen()を使って、ブラウザにCSVデータを送るための出力先を、書き込みモードで開く]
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
      ], ',', '"', ''); // ','←列を区切る文字  '"'←囲み文字  ''←空文字指定

     // 統合した勤怠情報を1件ずつ取り出す
     foreach ($attendanceList as $row) {
        // 取り出した勤怠情報をCSV形式の1行として出力する
        fputcsv($output, [$row['employee_id'],
                          $row['employee_name'],
                          $row['work_date'],
                          substr($row['start_plan'] ?? '', 0, 5),
                          substr($row['end_plan'] ?? '', 0, 5),
                          $row['start_time'],
                          $row['end_time'],
                          $row['work_type']
        ]);
      }

      // CSVファイルを閉じる
      fclose($output);

      exit;
?>