//権限を変更しますかのモーダル。はい・いいえの動き
//キャンセルで閉じる。

// 権限変更の確認モーダル
//各モーダル・ボタンの取得
const openAuthorityBtn = document.getElementById('open_modalbtn');//最初の権限変更ボタン
const authorityConfirmModal = document.getElementById('authority_confirm_modal');//権限変更するの確認モーダル
const cancelAuthorityBtn = document.getElementById('cancel_authority');//確認キャンセル
const nextAuthorityBtn = document.getElementById('next_authority');//確認後OK


const SelectAuthorityModal = document.getElementById('authority_Select');//選択モーダル
const SelectAuthorityNO = document.getElementById('cancel_Authorityselect');//選択キャンセル

//権限変更フォーム
const authorityForm = document.getElementById('authority-form');

//アカウント発行完了モーダル
const accountModal = document.getElementById('authority_account_modal');
const accountEmployeeName = document.getElementById('account-employee-name');//社員の名前
const accountAdminId = document.getElementById('account-admin-id');//発行したID
const accountPassword = document.getElementById('authority-admin-password');//パスワード

// パスワード表示ボタン
const passwordViewBtn = document.getElementById('authority-password-view');

// コピー用ボタン
const adminIdCopyBtn = document.getElementById('authority-id-copy');
const passwordCopyBtn = document.getElementById('authority-password-copy');

// アカウント発行完了モーダルの閉じるボタン
const accountCloseBtn = document.getElementById('authority-account-close');

//変更後の通知トースト
const Authoritytoast = document.getElementById('Authority_toast');



// 権限変更ボタンを押したとき
if (openAuthorityBtn) {
    openAuthorityBtn.addEventListener('click', () => {
        authorityConfirmModal.hidden = false;
    });
}

// 確認モーダルのキャンセルを押したとき
if (cancelAuthorityBtn) {
    cancelAuthorityBtn.addEventListener('click', () => {
        authorityConfirmModal.hidden = true;
    });
}

//権限変更ボタン➤はいをおしたとき

if (nextAuthorityBtn) {
    nextAuthorityBtn.addEventListener('click', () => {
        SelectAuthorityModal.hidden = false;
    });
}

//権限の選択モーダルでキャンセルをおした場合
if (SelectAuthorityNO) {
    SelectAuthorityNO.addEventListener('click', () => {
        SelectAuthorityModal.hidden = true;
        authorityConfirmModal.hidden = true;
    });
}










// 権限変更フォームを送信したとき
if (authorityForm) {

    authorityForm.addEventListener('submit', (event) => {

        // 通常のフォーム送信を止める
        event.preventDefault();

        // フォームの入力データを取得
        const formData = new FormData(authorityForm);

        // PHPへ送信
        fetch(authorityForm.action, {
            method: 'POST',
            body: formData
        })

            .then(response => {

                // JSONデータを取得
                return response.json();
            })

            .then(data => {

                // 更新に失敗した場合
                if (!data.success) {
                    alert(data.message);
                    return;
                }

                // 権限選択モーダルを閉じる
                SelectAuthorityModal.hidden = true;
                authorityConfirmModal.hidden = true;


                // アカウントが新規発行された場合
                if (data.account_issued) {

                    // 社員名を表示
                    accountEmployeeName.textContent = data.employee_name;

                    // 管理者IDを表示
                    // accountAdminId.textContent = data.admin_id;
                       accountAdminId.value = data.admin_id;

                    // パスワードを設定
                    accountPassword.value = data.password;

                    // パスワードを非表示にする
                    accountPassword.type = 'password';

                    // 完了モーダルを表示
                    accountModal.hidden = false;

                } else {

                    // アカウント発行がない場合はアラートを表示
                    alert('権限の変更が完了しました。');

                    // 画面を再読み込みして最新の情報を表示
                    window.location.reload();
                }

            })

            .catch(error => {
                console.error('エラー：', error);
                alert('権限の変更に失敗しました。');
            });

    });
}


// パスワード表示・非表示
if (passwordViewBtn && accountPassword) {

    passwordViewBtn.addEventListener('click', () => {

        if (accountPassword.type === 'password') {
            accountPassword.type = 'text';
        } else {
            accountPassword.type = 'password';
        }
    });

}

// =====================================
// 管理者ID・パスワードのコピー機能
// =====================================


// 管理者IDをコピー
if (adminIdCopyBtn && accountAdminId) {

    adminIdCopyBtn.addEventListener('click', async () => {

        try {

            // 管理者IDをクリップボードにコピー
            await navigator.clipboard.writeText(accountAdminId.value);

            alert('管理者IDをコピーしました。');

        } catch (error) {

            console.error('コピーエラー：', error);
            alert('管理者IDのコピーに失敗しました。');

        }

    });

}


// パスワードをコピー
if (passwordCopyBtn && accountPassword) {

    passwordCopyBtn.addEventListener('click', async () => {

        try {

            // パスワードをクリップボードにコピー
            await navigator.clipboard.writeText(accountPassword.value);

            alert('パスワードをコピーしました。');

        } catch (error) {

            console.error('コピーエラー：', error);
            alert('パスワードのコピーに失敗しました。');

        }

    });

}


// アカウント発行完了モーダルを閉じる
if (accountCloseBtn && accountModal) {

    accountCloseBtn.addEventListener('click', () => {

        accountModal.hidden = true;

        // 最新の権限情報を表示
        window.location.reload();

    });

}

