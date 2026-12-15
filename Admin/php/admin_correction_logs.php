

<?php
///////////管理者修正ログ画面//////////

 // 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';
?>


<!DOCTYPE html>
<html lang="ja">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理者ダッシュボード</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/correction_logs.css">
    <link rel="stylesheet" href="../css/kanri_menu.css">
  </head>

  <body>
    
     <?php include('kanri_header.php'); ?>
     <?php include('kanri_sidebar.php'); ?>

    <main class="container">
      <h1>管理者修正ログ</h1>
      <hr>

      <div id="table_scroll">
          <table class="table_1">
              <thead>
                <tr>
                  <th>変更日時</th>
                  <th>変更者ID</th>
                  <th>対象社員ID</th>
                  <th>対象日付</th>
                  <th>変更項目</th>
                  <th>変更後の値</th>
                  <th>操作種別</th>
                </tr>
              </thead>
              <?php 
              
                  $pdo = new PDO('mysql:host=localhost;dbname=kinta_db;charset=utf8','root','');
                  $sql = $pdo->prepare('
                  
                  SELECT
                    correction_logs.changed_at, 
                    correction_logs.admin_id, 
                    correction_logs.employee_id, 
                    correction_logs.work_date,
                    correction_logs.changed_item, 
                    correction_logs.new_value, 
                    correction_logs.operation_type 
                    FROM correction_logs 
                  ORDER BY correction_logs.changed_at DESC
                  ');
                  //correction_logs テーブルからデータを取得
                  //更新日時
                  //変更者ID
                  //対象社員ID
                  //変更項目
                  //変更後の値
                  //操作種別

                  $sql->execute();

                    while($row = $sql->fetch(PDO::FETCH_ASSOC)){  
                          
                          echo '<tr>';
                          echo '<td>' . htmlspecialchars($row['changed_at']) . '</td>';
                          echo '<td>' . htmlspecialchars($row['admin_id']) . '</td>';
                          echo '<td>' . htmlspecialchars($row['employee_id']) . '</td>';
                          echo '<td>'. htmlspecialchars($row['work_date']).'</td>';
                          echo '<td>' . htmlspecialchars($row['changed_item']) . '</td>';
                          echo '<td>' .htmlspecialchars($row['new_value']) . '</td>';
                          echo '<td>' . htmlspecialchars($row['operation_type']) . '</td>';
                          echo '</tr>';
                    }
                
              ?>
          </table>
       </div>
    </main>   
    
    <?php include('footer.php'); ?>
    <!-- <a href="admin_dashboard_log.php" class="back-link">&larr; 戻る</a> -->
     <script src="../js/kanri_menu.js"></script>
  </body>

</html>