

<?php
//// 社員の権限を変更し、必要に応じて管理者アカウントを新しく発行する処理//////

// POSTで社員IDと新しい権限設定を受け取って、DBに登録する。

session_start();

header('Content-Type: application/json; charset=utf-8');

// 1. POSTデータの受け取り
$employee_id = $_POST['employee_id'] ?? '';
$new_role    = $_POST['role'] ?? ''; // 0:管理者, 1:正社員, 2:非正規雇用

if (
    $employee_id === '' ||
    !in_array($new_role, ['0', '1', '2'], true)
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => '入力内容が正しくありません。'
    ]);

    exit();
}


$new_role = (int)$new_role;






try{

//DB接続
$pdo = new PDO(
  'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
  'root',
  '',
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);



  //現在の権限と管理者データの有無を確認する
  $sql = "SELECT admin_id,authority FROM administrators WHERE employee_id = :employee_id";//SQL文を作成

  $stmt = $pdo->prepare($sql);//実行する準備。接続待機

  $stmt->execute([':employee_id'=> $employee_id]);//実行。：のプレースホルダに値を設定

  $current = $stmt->fetch(PDO::FETCH_ASSOC);


  //現在の権限を判定（レコードなし、またはnullなら「２：非正規雇用」
  $current_role = ($current && $current['authority'] !== null)//三項演算子
  ? (int)$current['authority']//trueの場合
  :2;//falseの場合


  //パターン１（同じ権限を選んだ場合）
  if($current_role === $new_role){
    echo json_encode([
            'success' => true,
            'account_issued' => false
        ]);
        exit();
  }

  // アカウント発行情報
    $random_id = null;
    $random_ps = null;
    $accountIssued = false;


  //念のためトランザクション開始
  $pdo->beginTransaction();








  //パターン２：非正規(2)から管理者か正社員(0or1)になる場合（かつ一度も0か1になったことない）
  if($current_role === 2 && ($new_role === 0 || $new_role === 1) && !$current){


  //管理者ID発行
  $id = array_merge(range( 'A', 'Z'), range( '0', '9'));

            $random_id="ADM";


            //ランダム4文字追加
            for($i = 0;$i<4;$i++){
                $random = rand( 0 , 35 );
                $random_id = $random_id . $id[ $random ];
            }


            //パスワード発行
            $ps = array_merge(
                range( 'A', 'Z'),
                 range( 'a', 'z'), 
                 range( '0', '9'),
                 range( '!', '&')
                 );


            $random_ps="";

            //ランダム8文字（英字（大小）数字記号）()
            for($i = 0;$i<8;$i++){
                $random = rand( 0 , 67 );
                $random_ps = $random_ps . $ps[ $random ];
            }


//administratorsに新規登録

  $insertSql = "INSERT INTO administrators (employee_id, admin_id, password, active, authority)
                      VALUES (:employee_id, :admin_id, :password, 1, :authority)";

        $insertStmt = $pdo->prepare($insertSql);

        $insertStmt->execute([
            ':employee_id' => $employee_id,
            ':admin_id'    => $random_id,
            ':password'    => $random_ps,
            ':authority'   => $new_role
            ]);

            $accountIssued = true;

  }else{

    //パターン３：すでにレコードある場合（管理者➤正社員、または非正規への変更）
    $updateSql = "UPDATE administrators 
                      SET authority = :authority
                      WHERE employee_id = :employee_id";

        $updateStmt = $pdo->prepare($updateSql);

        $updateStmt->execute([
            ':authority'   => $new_role,
            ':employee_id' => $employee_id
        ]);
  }

 // DB更新を確定
  $pdo->commit();

 // 社員名を取得
    $nameSql = "SELECT employee_name
                FROM employees
                WHERE employee_id = :employee_id";
 $nameStmt = $pdo->prepare($nameSql);

  $nameStmt->execute([
        ':employee_id' => $employee_id
    ]);

    $employee_name = $nameStmt->fetchColumn();
     // JavaScriptに結果を返す
    echo json_encode([
        'success' => true,
        'account_issued' => $accountIssued,
        'employee_name' => $accountIssued ? $employee_name : null,
        'admin_id' => $random_id,
        'password' => $random_ps
    ]);



}catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => '権限の変更に失敗しました。'
    ]);
}
    

?>