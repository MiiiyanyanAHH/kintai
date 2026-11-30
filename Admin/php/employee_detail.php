
<?php
// データベースに接続
$pdo = new PDO(
    'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
    'root',
    ''
);

try{
//エラー発生したら例外発生させる。
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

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


}catch(PDOException $e){
  //エラー発生時の処理
  echo "接続失敗:".$e->getMessage();
  exit();
}
?>





<!DOCTYPE html>
<html lang="ja">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>社員詳細</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/employee_detail.css">
  </head>

<body>
  <main class="container">
  <a href="employee_kanri.php" class="back-link">← 戻る</a>

  <h1>社員情報詳細</h1>
  
  <div class="kihon">
    <h2>基本情報</h2>
      <div class="prof">
        <img src="../../image/aicon.png" alt="アイコン" class="profile-icon">

        <div class="prof-text">
          <p>社員ID</p>
          <span class="employeeid"> 
                 <?= htmlspecialchars($employees['employee_id']) ?>
          </span>

          <p>氏名</p>
          <span class="employeeid"> 
                 <?= htmlspecialchars($employees['employee_name']) ?>
          </span>

          <p>権限</p>
          <p>入社日</p>
        </div>

      </div>
  </div>

  <div class="kanri">
    <h2>管理者権限</h2>
  </div>

  <div class="sis">
    <h2>システム機能</h2>
  </div>

  <div class="taisyoku">
    <h2>退職手続き</h2>
  </div>

  </main>
  <?php include('footer.php'); ?>
</body>

</html>