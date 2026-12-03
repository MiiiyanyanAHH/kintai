<!--権限を変更していいか確認するモーダル-->
<!--変更する権限を選択するモーダル-->
<!DOCTYPE html>
<html lang="ja">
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

    <h2>権限の変更</h2>

    <p>
      <span class="role-title">権限</span><br>
      <label><input type="radio" name="role" value="0" required>管理者<br></label>
      <label><input type="radio" name="role" value="1">正社員<br></label>
      <label><input type="radio" name="role" value="2">非正規雇用<br></label>
    </p>

    <!-- キャンセルボタン -->
    <button type="button" id="cancel_Authorityselect" class="btn-accountNO">キャンセル</button>
    <!---登録するボタン-->
    <button type="button" id="OK_Authorityselect" class="btn-accountOK">登録する</button>


  </div>
</div>

</html>