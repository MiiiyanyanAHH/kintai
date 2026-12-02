//アカウントの有効化と無効化のモーダルの動き


//無効化モーダル
const disableBtn = document.getElementById('disable_modalbtn');
const disableModal = document.getElementById('disable_modal');
const disableNO = document.getElementById('cancel_disable');

// 有効化モーダル
const enableBtn = document.getElementById('enable_modalbtn');
const enableModal = document.getElementById('enable_modal');
const enableNO = document.getElementById('cancel_enable');

//トースト
const toast = document.getElementById('toast');

//無効化ボタンが存在する場合
if (disableBtn && disableModal) {
    disableBtn.addEventListener('click', () => {
        disableModal.hidden = false;
    });
}

// 無効化キャンセル
if (disableNO && disableModal) {
    disableNO.addEventListener('click', () => {
        disableModal.hidden = true;
    });
}

// 有効化ボタンが存在する場合
if (enableBtn && enableModal) {
    enableBtn.addEventListener('click', () => {
        enableModal.hidden = false;
    });
}

// 有効化キャンセル
if (enableNO && enableModal) {
    enableNO.addEventListener('click', () => {
        enableModal.hidden = true;
    });
}


// トーストを3秒後に消す
if (toast) {
    setTimeout(() => {
        toast.remove();
    }, 3000);
}
