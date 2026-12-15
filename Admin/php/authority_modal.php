

<?php
//////////社員管理で使用するモーダル一覧//////////

/**
 * @var array $employees
 */
?>

<!-- =====================================
     権限変更の確認モーダル
===================================== -->

<div id="authority_confirm_modal" class="modal" hidden>
    <div class="modal-content">

        <h2>権限の変更</h2>

        <p>権限を変更します。</p>
        <p>よろしいですか？</p>

        <div class="modal-btn">

            <!-- キャンセルボタン -->
            <button type="button" id="cancel_authority" class="btn-accountNO">
                いいえ
            </button>

            <!-- 次のモーダルへ進むボタン -->
            <button type="button" id="next_authority" class="btn-accountOK">
                はい
            </button>

        </div>
    </div>
</div>


<!-- =====================================
     変更する権限を選択するモーダル
===================================== -->

<div id="authority_Select" class="modal" hidden>
    <div class="modal-content">

        <h2>新しい権限の選択</h2>

        <form action="Update_authority.php" method="POST" id="authority-form">

            <input type="hidden" name="employee_id"
                value="<?= htmlspecialchars($employees['employee_id']) ?>">

            <p class="role-description">
                変更後の権限を選択してください
            </p>

            <div class="role-options">

                <label class="role-option">
                    <input type="radio" name="role" value="0" required>
                    <span>管理者</span>
                </label>

                <label class="role-option">
                    <input type="radio" name="role" value="1">
                    <span>正社員</span>
                </label>

                <label class="role-option">
                    <input type="radio" name="role" value="2">
                    <span>非正規雇用</span>
                </label>

            </div>

            <div class="modal-btn">

                <button type="button" id="cancel_Authorityselect"
                    class="btn-accountNO">
                    キャンセル
                </button>

                <button type="submit" id="OK_Authorityselect"
                    class="btn-accountOK">
                    登録する
                </button>

            </div>

        </form>

    </div>
</div>


<!-- =====================================
     アカウント発行完了モーダル
===================================== -->

<div id="authority_account_modal" class="modal account-result-modal" hidden>
    <div class="modal-content account-result-content">

        <!-- タイトル -->
        <div class="account-result-title">
            <p class="account-result-heading">アカウント発行完了</p>
            <p class="account-result-subtitle">管理者アカウントを発行しました</p>
        </div>

        <!-- 対象社員 -->
        <p class="account-result-employee">
            対象社員：
            <span id="account-employee-name"></span>
        </p>


        <!-- 管理者ID -->
        <div class="account-result-item">

            <p class="account-result-label">管理者ID</p>

            <div class="account-result-input-wrap">

                <!-- 発行された管理者ID -->
                <input
                    type="text"
                    id="account-admin-id"
                    class="account-result-input"
                    readonly
                >

                <!-- 管理者IDコピー -->
                <button
                    type="button"
                    class="account-result-copy"
                    id="authority-id-copy">
                    📋
                </button>

            </div>
        </div>


        <!-- パスワード -->
        <div class="account-result-item">

            <p class="account-result-label">パスワード</p>

            <div class="account-result-input-wrap">

                <!-- 発行されたパスワード -->
                <input
                    type="password"
                    id="authority-admin-password"
                    class="account-result-input"
                    readonly
                >

                <!-- パスワード表示・非表示 -->
                <button
                    type="button"
                    class="account-result-eye"
                    id="authority-password-view">
                    👀
                </button>

                <!-- パスワードコピー -->
                <button
                    type="button"
                    class="account-result-copy"
                    id="authority-password-copy">
                    📋
                </button>

            </div>
        </div>


        <!-- 注意事項 -->
        <div class="account-result-message">

            <p class="account-result-message-title">
                ご確認ください
            </p>

            <p class="account-result-message-text">
                発行した管理者IDとパスワードを、対象の社員に伝えてください。
            </p>

        </div>


        <!-- 閉じるボタン -->
        <button
            type="button"
            id="authority-account-close"
            class="btn-accountOK">
            閉じる
        </button>

    </div>
</div>
