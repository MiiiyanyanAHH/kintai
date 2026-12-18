



<?php
// 勤怠管理システムの共通設定を読み込む
  require_once __DIR__ . '/../../common/attendance_config.php';

$data = json_decode(file_get_contents("php://input"),true);

$employeeId = $data["employeeId"];
$qrIssueDate = $data["qrIssueDate"];

//データベースから社員IDと識別日を検索
$pdo = new PDO('mysql:host=localhost;dbname=kinta_db;charset=utf8','root','');
$sql=$pdo->prepare('select * from employees where employee_id=? and qr_date=?');
$sql->execute([$employeeId,$qrIssueDate]);
  //検索結果をresultへ
  $result = $sql->fetch();

  //データが取れた場合
  if($result){
    //退職日を検索しNULLだったらログテーブルを検索
    if($result["retire_date"] == NULL){
        //タイムゾーン設定
        //date_default_timezone_set('Asia/Tokyo');
        //ログテーブルを検索。社員IDと今日の日付と一致するログがあるか。(ここのコードを修正)
        //$sql=$pdo->prepare('select * from attendance_logs where employee_id=? and DATE(time_stamp)=? order by time_stamp desc limit 1');
        //$sql->execute([$employeeId,date('Y-m-d')]);
        //$todayLog = $sql->fetch();

        // 打刻日時を定義（実際に打刻した時間）テスト終わったらこれに戻す
        $attendanceTime = date('Y-m-d H:i:s');

        // 打刻日時を定義(テスト用)
        //$attendanceTime = '2026-11-26 04:00:01';

       // 打刻日時から4時間1秒引いて、勤務日を判定する
        //$targetDate = date('Y-m-d', strtotime($attendanceTime . ' -4 hours -1 second'));

        // 勤怠日の開始時刻(午前4時1秒)
        //$startTime = $targetDate . ' 04:00:01';

        // 開始時刻の日付から1日後の日付を取得する
        //$nextDate = date('Y-m-d', strtotime($startTime . ' +1 day'));
        // 翌日の午前4時00分01秒を終了時刻に設定する
        //$endTime = $nextDate . ' 04:00:01';
        // 38行目～47行目を下記の3行に変更

        // 勤務日を取得する
            $targetDate = getWorkDate($attendanceTime);

        // 勤務日の開始時刻を取得する
            $startTime = getWorkStartTime($targetDate);

        // 勤務日の終了時刻を取得する
            $endTime = getWorkEndTime($startTime);

        // QRコードを読み取った社員の、勤務日の最新の打刻ログを検索する
        $sql = $pdo->prepare('select * from attendance_logs where employee_id=? and
        time_stamp >= ? and time_stamp < ? order by time_stamp desc limit 1');
        // 社員ID・勤務開始時刻・勤務終了時刻を指定して検索する
        $sql->execute([$employeeId, $startTime, $endTime]);
        // 検索結果（最新の打刻ログ）を取得する
        $todayLog = $sql->fetch();
        
        if($todayLog == false){
            //対象社員の当日の打刻データがなかった場合
            // "出勤しました";
            $sql= $pdo->prepare('insert into attendance_logs (employee_id, time_stamp, time_type) values(?,?,?)');
            $sql->execute([
            $employeeId, $attendanceTime, "出勤"
            ]);
            //出勤画面を返す
            echo json_encode([
            "page" => "http://localhost/kintai/QR/php/shukin_complete.php",
                      "time" => date( "H:i", strtotime($attendanceTime))
            ]);
          
        } else {
          //対象社員の当日の打刻データが見つかった場合
          //現在時間（秒）-直近の打刻時間（秒）
          //テスト終わったらこれに戻す。↓
            $time = time() - strtotime($todayLog["time_stamp"]) ;

          //テスト用の打刻時刻と直近の打刻時間の差を計算
          //$time = strtotime($attendanceTime) - strtotime($todayLog["time_stamp"]) ; 

            //5分以内であれば
            if( $time >= 0 && $time <= 300){
            //データベースに登録しない
            //重複画面表示
            echo json_encode([
            "page" => "http://localhost/kintai/QR/php/tyouhuku.php",
            //既に登録されているログ
            "time" => date( "H:i", strtotime($todayLog["time_stamp"]))
            ]);

            }else {
                  //5分以上経過済み,直前が出勤だった場合
                  if($todayLog["time_type"] == "出勤"){
                  
                      // "退勤しました";
                      $sql= $pdo->prepare('insert into attendance_logs (employee_id, time_stamp, time_type) values(?,?,?)');
                      $sql->execute([
                      $employeeId, $attendanceTime, "退勤"
                      ]);
                      //退勤画面を返す
                      echo json_encode([
                      "page" => "http://localhost/kintai/QR/php/taikin_complete.php",
                      "time" => date( "H:i", strtotime($attendanceTime))
                      ]);
                  //5分以上経過済み,直前が退勤だった場合
                 } else if ($todayLog["time_type"] == "退勤"){
                      
                      // "出勤しました";
                      $sql= $pdo->prepare('insert into attendance_logs (employee_id, time_stamp, time_type) values(?,?,?)');
                      $sql->execute([
                            $employeeId, $attendanceTime, "出勤"
                      ]);
                      //出勤画面を返す
                      echo json_encode([
                      "page" => "http://localhost/kintai/QR/php/shukin_complete.php",
                      "time" => date( "H:i", strtotime($attendanceTime))
                      ]);
                 } 
        }
      }
    } else {
        //無効なIDです画面を返す（退職済み）
        echo json_encode([
        "page" => "http://localhost/kintai/QR/php/mukouQR.php"
        ]);
    }
  } else {
      //無効なIDです画面を返す（登録されてない、関係ないQRデーター）
      echo json_encode([
      "page" => "http://localhost/kintai/QR/php/mukouQR.php"
      ]);
  }


?>

