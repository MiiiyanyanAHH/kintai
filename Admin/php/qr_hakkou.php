<?php
session_start();

$admin_id = null;
$password = null;


// セッションから社員情報を受け取る
$employee = $_SESSION['employee'] ?? null;

// 受け取ったデータを変数に入れる
if ($employee !== null) {
    $employee_id = $employee['id'];
    $employee_name = $employee['name'];
    $qr_date = $employee['date'];
    $admin_id = $employee['admin_id'];
    $password = $employee['password'];
}

?>


<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRコード発行</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/qr_hakkou.css">
</head>
<body>
    <script>
    //phpの値をJSON形式へ（QRコードの文字列作成）
    const employeeId = <?= json_encode($employee_id) ?>;
    const qrDate = <?= json_encode($qr_date) ?>;
    const qrData = employeeId + ',' + qrDate;
</script>

    <a href="employee_kanri.php" class="back-link">← 戻る</a>

    <main class="container">

        <div class="employee-info">
            <p>社員ID：<?= htmlspecialchars($employee_id, ENT_QUOTES, 'UTF-8') ?></p>
            <p>社員名：<?= htmlspecialchars($employee_name, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <h1>QRコード発行</h1>
        <div class="qr-code" id="qrcode">
            
        </div>
        <p class="success-message">QRコードを発行しました。</p>
        <button type="button" class="print-btn" onclick="window.print();">印刷</button>

    </main>

    <?php include('footer.php'); ?>

<!--QRコード作成の外部ライブラリ読み込み-->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>  
<script src="../js/qr_hakkou.js"></script>



<?php if(!empty($admin_id)):?>
<!--ここからモーダル-->





<!-- アカウント発行完了モーダル -->
<div id="myModal" class="modal account-result-modal">
  <div class="account-result-content">

    <!-- 閉じるボタン -->
    <span class="close-button account-result-close">×</span>

    <!-- タイトル -->
    <div class="account-result-title">
      <p class="account-result-heading">アカウント発行完了</p>
      <p class="account-result-subtitle">
        管理者アカウントを発行しました
      </p>
    </div>

    <!-- 対象社員 -->
    <p class="account-result-employee">
      対象社員：
      <?= htmlspecialchars($employee_name, ENT_QUOTES, 'UTF-8') ?>
    </p>

     
        <!-- 管理者ID -->
        <div class="account-item">
            <p class="label">管理者ID</p>

            <div class="account-input-wrap">
                <input type="text"
                       id="admin-id"
                       class="account-input"
                       value="<?= htmlspecialchars($admin_id, ENT_QUOTES, 'UTF-8') ?>"
                       readonly>

                <button type="button"
                        class="copy-button"
                        onclick="copyAccount('admin-id')">
                    📋
                </button>
            </div>
        </div>

        <!-- パスワード -->
        <div class="account-item">
            <p class="label">パスワード</p>

            <div class="account-input-wrap">
                <input type="password"
                       id="admin-password"
                       class="account-input"
                       value="<?= htmlspecialchars($password, ENT_QUOTES, 'UTF-8') ?>"
                       readonly>

                <button type="button"
                        class="eye-button"
                        onclick="passwordview()">
                    👀
                </button>

                <button type="button"
                        class="copy-button"
                        onclick="copyAccount('admin-password')">
                    📋
                </button>
            </div>
        </div>

        <!-- コピー完了メッセージ -->
        <p id="copy-message" class="copy-message" aria-live="polite"></p>

        <div class="message">
            <p class="k">ご確認ください</p>
            <p>発行した管理者IDとパスワードを、対象の社員に伝えてください。</p>
        </div>
  </div>
</div>








<!--JS.モーダル設定-->
<script>

var modal = document.getElementById("myModal");
var closeButton = document.querySelector(".close-button");

// モーダルを表示
window.onload = function() {
    setTimeout(function() {
        modal.style.display = "flex";
    }, 0);
}

// 閉じるボタン
closeButton.onclick = function() {
    modal.style.display = "none";
}

// モーダルの外側をクリックしたとき
window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none";
    }
}

// パスワードの表示・非表示
function passwordview() {

    const passwordInput = document.getElementById("admin-password");

    if (passwordInput.type == "password") {
        passwordInput.type = "text";
    } else {
        passwordInput.type = "password";
    }
}


// 管理者ID・パスワードをコピーする
async function copyAccount(inputId) {

    // コピーする入力欄を取得
    const input = document.getElementById(inputId);

    // コピー完了メッセージを取得
    const message = document.getElementById("copy-message");

    try {
        // 入力欄の値をコピーする
        await navigator.clipboard.writeText(input.value);

        // コピーした項目に合わせてメッセージを変更
        if (inputId === "admin-id") {
            message.textContent = "管理者IDをコピーしました。";
        } else {
            message.textContent = "パスワードをコピーしました。";
        }

    } catch (error) {

        // コピーに失敗した場合
        message.textContent = "コピーできませんでした。";
    }
}


</script>
<?php endif; ?>

</body>
</html>