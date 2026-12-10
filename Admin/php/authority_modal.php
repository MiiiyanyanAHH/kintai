<?php
/**
*@var array $employees
*/
?>

<!--権限を変更していいか確認するモーダル-->
<!--変更する権限を選択するモーダル-->

<!--確認モーダル-->
<div id="authority_confirm_modal" class="modal" hidden>
  <div class="modal-content">

    <h2>権限の変更</h2>

    <p>権限を変更します。</p>
    <p>よろしいですか？</p>

    <div class="modal-btn">

      <!-- キャンセルボタン -->
      <button type="button" id="cancel_authority" class="btn-accountNO">キャンセル</button>

      <!-- 次のモーダルへ進むボタン -->
      <button type="button" id="next_authority" class="btn-accountOK">はい</button>
    </div>
  </div>
</div>

<!--変更する権限を選択するモーダル-->

<div id="authority_Select" class="modal" hidden>
  <div class="modal-content">

    <h2>新しい権限の選択</h2>

    <form action="Update_authority.php" method="POST" id="authority-form">
      <!--誰の権限を変更するか-->
      <input type="hidden" name="employee_id"
        value="<?= htmlspecialchars($employees['employee_id']) ?>">

      <p>
        <span class="role-title">権限</span><br>
        <label><input type="radio" name="role" value="0" required>管理者<br></label>
        <label><input type="radio" name="role" value="1">正社員<br></label>
        <label><input type="radio" name="role" value="2">非正規雇用<br></label>
      </p>

      <!-- キャンセルボタン -->
      <button type="button" id="cancel_Authorityselect" class="btn-accountNO">キャンセル</button>
      <!---登録するボタン-->
      <button type="submit" id="OK_Authorityselect" class="btn-accountOK">登録する</button>
    </form>

  </div>
</div>











<!--アカウント発行完了モーダル-->
<div id="authority_account_modal" class="modal" hidden>
    <div class="modal-content">

        <div class="modal-title">
            <p class="title">アカウント発行完了</p>
            <p class="modal-subtitle">管理者アカウントを発行しました</p>
        </div>

        <p class="employee-name">
            対象社員：
            <span id="account-employee-name"></span>
        </p>

        <!--管理者ID-->
        <div class="account-item">
            <p class="label">管理者ID</p>
            <p class="value" id="account-admin-id"></p>
        </div>

        <!--パスワード-->
        <div class="account-item">
            <p class="label">パスワード</p>

            <div class="account-input-wrap">
                <input
                    type="password"
                    id="authority-admin-password"
                    class="account-input"
                    readonly
                >

                <button
                    type="button"
                    class="eye-button"
                    id="authority-password-view">
                    👀
                </button>
            </div>
        </div>

        <div class="message">
            <p class="k">ご確認ください</p>
            <p>発行した管理者IDとパスワードを、対象の社員に伝えてください。</p>
        </div>

        <button type="button" id="authority-account-close">
            閉じる
        </button>

    </div>
</div>