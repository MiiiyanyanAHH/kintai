
<!--アカウント無効化の処理。DBへ登録して画面へ戻す。-->

<?php

session_start();




// データベースに接続
$pdo = new PDO(
  'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
  'root',
  ''
);

try {
  //エラー発生したら例外発生させる。
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // URLから社員番号を取得
  $employee_id = $_GET['id'] ?? '';

  $sql = "SELECT e.employee_id,e.employee_name,e.hire_date,e.qr_date,e.retire_date,a.admin_id,a.password,a.active,a.authority
        FROM employees AS e
        LEFT JOIN administrators AS a
        ON e.employee_id = a.employee_id
        WHERE e.employee_id = :employee_id";

  $stmt = $pdo->prepare($sql);

  // 社員番号を渡して実行
  $stmt->execute([
    ':employee_id' => $employee_id
  ]);

  $employees = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  //エラー発生時の処理
  echo "接続失敗:" . $e->getMessage();
  exit();
}
?>

<?php
$admin_id = $_POST['admin_id'] ?? '';
$employee_id = $_POST['employee_id'] ?? '';

// アカウントを無効化するSQL
$sql = "UPDATE administrators
        SET active = 0
        WHERE admin_id = :admin_id
        AND employee_id = :employee_id";


// SQLを準備する
$stmt = $pdo->prepare($sql);

// データを渡して実行する
$stmt->execute([
    ':admin_id' => $admin_id,
    ':employee_id' => $employee_id
]);

//URLの後ろにsuccessをつけて戻す
header("Location: employee_detail.php?id=" . urlencode($employee_id) . "&status=success");
exit();

?>





