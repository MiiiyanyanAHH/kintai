

<?php
////////////退職処理//////////////

// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

//退職日手続きのDB更新
header('Content-Type: application/json; charset=utf-8');


try {

//DB接続
$pdo = new PDO(
  'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
  'root',
  ''
);

//エラー発生時に例外を発生させる
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);



  //社員IDを取得
  $employeeId = $_POST['employee_id'];
  //入力された日付取得
  $retireDate = $_POST['retire_date'];


  //入力チェック
  if($employeeId === '' || $retireDate == ''){
    throw new Exception('必要なデータがありません。');
  }

  //トランザクション開始
  $pdo->beginTransaction();


  //退職日を追加
  $sql = "UPDATE employees
            SET retire_date = :retire_date
            WHERE employee_id = :employee_id";

  $stmt = $pdo->prepare($sql);

  $stmt->bindValue(':retire_date', $retireDate);
  $stmt->bindValue(':employee_id', $employeeId);

  $stmt->execute();

  //アカウントを無効化
  $sql = "UPDATE administrators
  SET active = 0
  WHERE employee_id = :employee_id";

  $stmt = $pdo->prepare($sql);
  $stmt->bindValue(':employee_id',$employeeId);
  $stmt->execute();

  //DB更新を確定
  $pdo->commit();

  //成功を返す
  echo json_encode([
    'success'=> true
  ]);

} catch (Throwable $e) {
  //エラーが発生したら更新を取り消す
  if(isset($pdo)&& $pdo->inTransaction()){
    $pdo->rollBack();
  }

  //失敗を返す
  http_response_code(500);

  //PHPからJavaScriptにJSON形式のエラーを渡す
  echo json_encode([
    'success'=> false,
    'message'=> '退職日の登録に失敗しました。'
  ]);
}


?>