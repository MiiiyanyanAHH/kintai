
<!--POSTで社員IDと新しい権限設定をうけとって,DBに登録して画面戻す。-->

<?php

session_start();

// 1. POSTデータの受け取り
$employee_id = $_POST['employee_id'] ?? '';
$new_role    = $_POST['role'] ?? ''; // 0:管理者, 1:正社員, 2:非正規雇用

// 値が空なら戻す（安全対策）
if ($employee_id === '' || $new_role === '') {
    header("Location: employee_detail.php?id=" . urlencode($employee_id));
    exit();
}

$new_role = (int)$new_role;

//DB接続
$pdo = new PDO(
  'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
  'root',
  '',
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

try{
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
    header("Location:employee_detail.php?id=" .urlencode($employee_id));
    exit();
  }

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
            $ps = array_merge(range( 'A', 'Z'), range( 'a', 'z'), range( '0', '9'),range( '!', '&'));
            $random_ps="";
            //ランダム8文字（英字（大小）数字記号）()
            for($i = 0;$i<8;$i++){
                $random = rand( 0 , 67 );
                $random_ps = $random_ps . $ps[ $random ];
            }



  $insertSql = "INSERT INTO administrators (employee_id, admin_id, password, active, authority)
                      VALUES (:employee_id, :admin_id, :password, 1, :authority)";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([
            ':employee_id' => $employee_id,
            ':admin_id'    => $random_id,
            ':password'    => $random_ps,
            ':authority'   => $new_role
            ]);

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

  $pdo->commit();

  // 5. 完了トースト用のパラメータをつけてリダイレクト
    header("Location: employee_detail.php?id=" . urlencode($employee_id) . "&status=auth_success");
    exit();

}catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // echo "エラーが発生しました：" . $e->getMessage();
    echo "エラーメッセージ：" . $e->getMessage();
    echo "<br>";
    echo "エラー発生行：" . $e->getLine();
    exit();
}
    

?>