


<?php
////////// 勤怠管理システムの共通設定 //////////

//ATTENDANCE_CUTOFF_HOUR	切り替え時刻を管理
//getWorkDate()	          打刻日時から勤務日を判定
//getWorkStartTime()	    勤務日の開始時刻を取得
//getWorkEndTime()	      勤務日の終了時刻を取得

// タイムゾーン設定
date_default_timezone_set('Asia/Tokyo');

// 勤務日切り替え時刻
define('ATTENDANCE_CUTOFF_HOUR', 4);


// 勤務日を判定する関数
function getWorkDate($attendanceTime) {

    // 打刻日時から切り替え時刻と1秒を引く
    $targetDate = date(
        'Y-m-d',
        strtotime(
            $attendanceTime . ' -' . ATTENDANCE_CUTOFF_HOUR . ' hours -1 second'
        )
    );

    return $targetDate;
}


// 勤務日の開始時刻を取得する関数
function getWorkStartTime($targetDate) {

    return $targetDate . sprintf(
        ' %02d:00:01',
        ATTENDANCE_CUTOFF_HOUR
    );
}


// 勤務日の終了時刻を取得する関数
function getWorkEndTime($startTime) {

    // 開始時刻から1日後の日付を取得
    $nextDate = date(
        'Y-m-d',
        strtotime($startTime . ' +1 day')
    );

    return $nextDate . sprintf(
        ' %02d:00:01',
        ATTENDANCE_CUTOFF_HOUR
    );
}
?>
