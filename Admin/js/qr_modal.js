//QRコードを表示するモーダルの動き

const qrModal = document.getElementById('qr_modal');//モーダル自体
const qrShowButton = document.getElementById('QR_show');//QRコード表示のボタン
const qrCloseButton = document.getElementById('qr_close'); // 閉じるボタン




// QRコード表示ボタンを押したとき
if (qrShowButton && qrModal) {
  qrShowButton.addEventListener('click', () => {

    // 社員番号とQR発行日を取得.HTMLでボタンに情報をいれたから。
    const employeeId = qrShowButton.dataset.employeeId;
    const qrDate = qrShowButton.dataset.qrDate;

    // QRコードの文字列を作成
    const qrData = employeeId + ',' + qrDate;

    // 前回表示したQRコードを削除
    document.getElementById('qrcode').innerHTML = '';

    var qrCODE = new QRCode('qrcode', {
      text: qrData,
      width: 170,
      height: 170,
      correctLevel: QRCode.CorrectLevel.H
    });

    // モーダルを表示
    qrModal.hidden = false;
  });
}



// 閉じるボタンを押したとき
if (qrCloseButton) {
  qrCloseButton.addEventListener('click', () => {
    qrModal.hidden = true;
  });
}


