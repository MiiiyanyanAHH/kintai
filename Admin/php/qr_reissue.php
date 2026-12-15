

<?php
//////////QRコード再発行のため、QRコード識別日更新する処理////////////

session_start();
header('Content-Type: application/json; charset=utf-8');

//DB接続
$pdo = new PDO(
  'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
  'root',
  ''
);

//エラー発生時に例外を発生させる
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try{
//社員IDを取得
$employeeId = $_POST['employee_id'];
//今日の日付取得
date_default_timezone_set('Asia/Tokyo');
$today = date('Y-m-d');

//QR発行日を更新
$sql = "UPDATE employees SET qr_date = :qr_date WHERE employee_id = :employee_id";
$stmt = $pdo->prepare($sql);

//プレースホルダに値を設定
$stmt->bindValue(':qr_date', $today, PDO::PARAM_STR);
$stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_STR);

$stmt->execute();

// DB更新が成功したら、更新したQR発行日を返す
echo json_encode([
    'success' => true,
    'employee_id' => $employeeId,
    'qr_date' => $today
]);
exit;

}catch (PDOException $e) {
    echo 'エラーが発生しました：' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

?>