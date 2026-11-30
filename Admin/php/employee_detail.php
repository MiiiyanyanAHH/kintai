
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
<!--戻ると題名横並び-->
<div class="page-header">
  <a href="employee_kanri.php" class="back-link">← 戻る</a>
  <h1>社員情報詳細</h1>
</div>
<!--左右2列のレイアウト-->
  <div class="detail-grid">

  <div class="kihon">
    <h2>基本情報</h2>
      <div class="prof">
        <div class="con">
        <img src="../../image/icon_user.png" alt="アイコン" class="profile-icon">

         <div class="prof-text">

          <div class = "con">
            <p>社員ID</p>
            <span class="employeeid"> 
                 <?= htmlspecialchars($employees['employee_id']) ?>
            </span>
          </div>

          <div class = "con">
            <p>氏名</p>
            <span class="employeename"> 
                 <?= htmlspecialchars($employees['employee_name']) ?>
            </span>
          </div>

          <div class = "con">
           <p>権限</p>
           <span class="employeeauthority"> 
              <!--数字からその数字に合った文字へ変更-->
             <?php
               $authorityNames = "";
             if($employees['authority'] !== null){

               switch((int)$employees['authority']){
                case 0:
                  $authorityNames = "管理者";
                  break;
                case 1:
                  $authorityNames = "正社員";
                  break;
               }
               }else{
                $authorityNames = "非正規雇用";
               }
             ?>
                 <?= htmlspecialchars($authorityNames) ?>
           </span>
          </div>
          

            <div class = "con">
              <p>入社日</p>
              <span class="hire_date"> 
                  <?= !empty($employees['hire_date']) ? htmlspecialchars(date('Y/n/j', strtotime($employees['hire_date']))) : '' ?>
                  <!--👆日付出力形式変える！-->
              </span>
            </div>

          </div>

        </div>
      </div>
  </div>

  <div class="kanri">
    <h2>管理者権限</h2>

        <div class = "con">
          <p>管理者ID：</p>
            <span class="AdminId"> 
                  <?php
                  if ($employees['admin_id'] === null) {
                  $admin_id = "未登録";
                  } else {
                  $admin_id = $employees['admin_id'];
                  }
                  ?>
                  <?= htmlspecialchars($admin_id) ?>
            </span>
        </div>

        <div class = "con">
          <p>パスワード：</p>
          <span class="AdminPs"> 
             <?php
               if ($employees['password'] === null) {
               $password = "未登録";
               } else {
               $password = $employees['password'];
               }
             ?>
              <?= htmlspecialchars($password) ?>
          </span>
          </div>
              <!--👆nullなら未登録と出力-->

          <div>
          <button type="button" id = "open_modalbtn" class="btn_primary">権限を変更</button>
          </div>
                </div>


  </div>

  <div class="sis">
    <h2>システム機能</h2>
    <div class = "QR_area">
        <div>
          <button type="button" id = "QR_show" class="QR_show">QRコード表示</button>
        </div>

        <div>
          <button type="button" id = "QR_reset" class="QR_reset">QRコード再発行</button>
        </div>
    </div>

  </div>

  <div class="taisyoku">
    <h2>退職手続き</h2>
    <p>退職日</p>
    <input type="date" id="hire_date" name="hire_date" required><!--日付選択入力欄。typeをdateにしてカレンダー表示-->
    <button type="submit" id="QR_new">登録</button>


  </div>

  </main>
  <?php include('footer.php'); ?>
</body>

</html>