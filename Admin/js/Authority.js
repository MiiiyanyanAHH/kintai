//権限を変更しますかのモーダル。はい・いいえの動き
//キャンセルで閉じる。

// 権限変更の確認モーダル
const openAuthorityBtn = document.getElementById('open_modalbtn');
const authorityConfirmModal = document.getElementById('authority_confirm_modal');
const cancelAuthorityBtn = document.getElementById('cancel_authority');
const nextAuthorityBtn = document.getElementById('next_authority');
const SelectAuthorityModal = document.getElementById('authority_Select');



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


