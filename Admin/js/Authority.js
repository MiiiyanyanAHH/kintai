//権限を変更しますかのモーダル。はい・いいえの動き
//キャンセルで閉じる。

// 権限変更の確認モーダル
const openAuthorityBtn = document.getElementById('open_modalbtn');
const authorityConfirmModal = document.getElementById('authority_confirm_modal');
const cancelAuthorityBtn = document.getElementById('cancel_authority');//確認キャンセル
const nextAuthorityBtn = document.getElementById('next_authority');//確認後OK
const SelectAuthorityModal = document.getElementById('authority_Select');//選択モーダル
const SelectAuthorityNO = document.getElementById('cancel_Authorityselect');//選択キャンセル

//変更後の通知トースト
const Authoritytoast = document.getElementById('Authority_toast');



// 権限変更ボタンを押したとき
if (openAuthorityBtn) {
    openAuthorityBtn.addEventListener('click', () => {
        authorityConfirmModal.hidden = false;
    });
}

// キャンセルを押したとき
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

// トーストを3秒後に消す
if (Authoritytoast) {
    setTimeout(() => {
        Authoritytoast.remove();
    }, 3000);
}
