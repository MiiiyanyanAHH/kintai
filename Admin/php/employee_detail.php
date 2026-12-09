<!--詳細画面。無効化確認モーダル-->


<?php

session_start();

// CSRFトークン生成
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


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


    <div class="detail-grid">

      <!-- 左列 -->
      <div class="left-col">

        <!-- 基本情報カード -->
        <section class="card kihon">

          <div class="kihon">
            <h2>基本情報</h2>
            <div class="prof">
              <div class="con">
                <img src="../../image/icon_user.png" alt="アイコン" class="profile-icon">

                <div class="prof-text">

                  <div class="con">
                    <p>社員ID</p>
                    <span class="employeeid">
                      <?= htmlspecialchars($employees['employee_id']) ?>
                    </span>
                  </div>

                  <div class="con">
                    <p>氏名</p>
                    <span class="employeename">
                      <?= htmlspecialchars($employees['employee_name']) ?>
                    </span>
                  </div>

                  <div class="con">
                    <p>権限</p>

                    <span class="employee_authority">
                      <!--数字からその数字に合った文字へ変更-->
                      <?php
                      $authorityNames = "";
                      if ($employees['authority'] !== null) {

                        switch ((int)$employees['authority']) {
                          case 0:
                            $authorityNames = "管理者";
                            break;
                          case 1:
                            $authorityNames = "正社員";
                            break;

                          default:
                            $authorityNames = "非正規雇用";
                        }
                      } else {
                        $authorityNames = "非正規雇用";
                      }
                      ?>

                      <?= htmlspecialchars($authorityNames) ?>
                    </span>

                  </div>


                  <div class="con">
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
        </section>


        <!--管理者権限カード-->
        <section class="card kanri">
          <div class="kanri">
            <h2>管理者権限</h2>

            <div class="con">
              <p>管理者ID：</p>
              <span class="AdminId">
                <?php
                if ($employees['authority'] == 2) {
                  $admin_id = "未登録";
                } elseif ($employees['admin_id'] === null) {
                  $admin_id = "未登録";
                } elseif ($employees['active'] == 0) {
                  $admin_id = "無効化済み";
                } else {
                  $admin_id = $employees['admin_id'];
                }
                ?>
                <?= htmlspecialchars($admin_id) ?>
              </span>
            </div>

            <div class="con">
              <p>パスワード：</p>
              <span class="AdminPs">
                <?php
                if ($employees['authority'] == 2) {
                  $password = "未登録";
                } elseif ($employees['password'] === null) {
                  $password = "未登録";
                } elseif ($employees['active'] == 0) {
                  $password = "無効化済み";
                } else {
                  $password = $employees['password'];
                }
                ?>
                <?= htmlspecialchars($password) ?>
              </span>
            </div>
            <!--👆nullなら未登録と出力-->

            <div>
              <button type="button" id="open_modalbtn" class="btn-outline">権限を変更</button>
              <?php if (isset($_GET['status']) && $_GET['status'] === 'auth_success'): ?>
                <div class="toast-authority" id="Authority_toast">
                  権限の変更が完了しました
                </div>
              <?php endif; ?>



              <!--もしIDがヌルじゃないかつ非正規じゃないなら、管理者アカウントを無効化or有効化へ変更するボタン（activ有効１、無効0)-->
              <?php if (
                $employees['admin_id'] !== null
                && $employees['authority'] != 2
              ): ?>

                <?php if ($employees['active'] == 0): ?>

                  <button type="button" class="btn-acount" id="enable_modalbtn">
                    アカウントを有効化
                  </button>

                <?php elseif ($employees['active'] == 1): ?>

                  <button type="button" class="btn-acount" id="disable_modalbtn">
                    アカウントを無効化
                  </button>

                <?php endif; ?>
              <?php endif; ?>

              <!--🔵無効化していいか確認用モーダル-->
              <div id="disable_modal" class="modal" hidden>
                <div class="modal-content">
                  <h2>アカウントの無効化</h2>

                  <p>アカウントを無効化します</p>
                  <p>無効化すると、このアカウントは使用できなくなります</p>
                  <p>本当によろしいですか？</p>

                  <div class="modal-btn">
                    <button type="button" id="cancel_disable" class="btn-accountNO">
                      キャンセル
                    </button>

                    <form action="account_disable.php" method="POST">
                      <input type="hidden" name="admin_id" value="<?= htmlspecialchars($employees['admin_id'])  ?>">

                      <input type="hidden" name="employee_id"
                        value="<?= htmlspecialchars($employees['employee_id']) ?>">

                      <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                      <button type="submit" class="btn-accountOK">
                        はい
                      </button>
                    </form>
                    <!--🌏もし無効かつパスとIDが存在しているならパスを***で表示しようかな🌏-->
                  </div>
                </div>
              </div>




              <!--🔴有効化していいか確認用モーダル-->
              <div id="enable_modal" class="modal" hidden>
                <div class="modal-content">
                  <h2>アカウントの有効化</h2>

                  <p>アカウントを有効化します</p>
                  <p>よろしいですか？</p>

                  <div class="modal-btn">
                    <button type="button" id="cancel_enable" class="btn-accountNO">
                      キャンセル
                    </button>

                    <form action="account_enable.php" method="POST">
                      <input type="hidden" name="admin_id" value="<?= htmlspecialchars($employees['admin_id'])  ?>">

                      <input type="hidden" name="employee_id"
                        value="<?= htmlspecialchars($employees['employee_id']) ?>">

                      <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                      <button type="submit" class="btn-accountOK">
                        はい
                      </button>
                    </form>
                  </div>
                </div>
              </div>


              


            </div>
          </div>
        </section>

      </div>





      <!-- 右列 -->

      <div class="right-col">


        <!-- システム機能カード -->
        <section class="card sis">
          <div class="sis">
            <h2>システム機能</h2>
            <div class="QR_area">
              <div>
                <!--表示ボタンを押してDBから社員IDとQR識別日を取得する-->
                <button type="button" id="QR_show" class="QR_gr"
                  data-employee-id="<?= htmlspecialchars($employees['employee_id'], ENT_QUOTES, 'UTF-8') ?>"
                  data-qr-date="<?= htmlspecialchars($employees['qr_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  QRコード表示</button>
              </div>


              <div>
                <button type="button" id="QR_reset" class="QR_gr">QRコード再発行</button>
              </div>
            </div>

          </div>
        </section>

        <!-- 退職手続きカード -->
        <section class="card taisyoku">

          <h2>退職手続き</h2>
          <p class="form-label">退職日</p>
          <form action="" method="post" class="retire-form">

            <input type="hidden" name="employee_id" id="retire_employee_id"
              value="<?= htmlspecialchars($employees['employee_id'], ENT_QUOTES, 'UTF-8') ?>">

            <input type="date" id="retire_date" name="retire_date" class="date-input" required><!--日付選択入力欄。typeをdateにしてカレンダー表示-->

            <button type="button" id="retire_register" class="btn-green">登録</button>

          </form>


        </section>

      </div>
    </div>

  </main>
  <?php include('footer.php'); ?>
  <?php include('authority_modal.php'); ?>
  <?php include('qr_modal.php'); ?>
  <?php include('qr_reissue_modal.php'); ?>
  <?php include('retire_modal.php'); ?>
  <script src="../js/account_control.js"></script>
  <script src="../js/Authority.js"></script>
  <script src="../js/retire.js"></script>
  <!-- QRコード作成の外部ライブラリ読み込み -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="../js/qr_modal.js"></script>


<?php
$show_complete = (($_GET['status'] ?? '') === 'successE');
?>


              <!--アカウントを有効化しましたのアラート-->
<?php if ($show_complete): ?>
  <script>
    window.addEventListener('load', function() {
      // 0.1秒（100ミリ秒）だけ待ってからアラートを出す
      setTimeout(function() {
        alert('アカウントを有効化しました。');

        const url = new URL(window.location);
        url.searchParams.delete('status');
        history.replaceState(null, '', url);
      }, 100);
    });
  </script>
<?php endif; ?>


<!--無効化アラート-->
<?php
$show_disable_complete = (($_GET['status'] ?? '') === 'success');
?>
<?php if ($show_disable_complete): ?>
  <script>
    window.addEventListener('load', function() {
      setTimeout(function() {
        alert('アカウントを無効化しました。');

        const url = new URL(window.location);
        url.searchParams.delete('status');
        history.replaceState(null, '', url);
      }, 100);
    });
  </script>
<?php endif; ?>



</body>

</html>