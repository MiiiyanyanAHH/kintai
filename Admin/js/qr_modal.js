//QRコードを表示するモーダルの動き

const qrModal = document.getElementById('qr_modal');//QR表示モーダル
const qrShowButton = document.getElementById('QR_show');//QRコード表示のボタン
const qrCloseButton = document.getElementById('qr_close'); // QRコード表示を閉じるボタン

const QR_reset = document.getElementById('QR_reset');//QRコード再発行ボタン
const reissue_modal = document.getElementById('reissue_checkmodal'); //QR再発行確認モーダル
const qr_reissue_cancel = document.getElementById('qr_reissue_cancel'); //QR再発行キャンセルボタン
const qr_reissue_confirm = document.getElementById('qr_reissue_confirm'); //QR再発行確定ボタン
const reissue_complete_modal = document.getElementById('reissue_complete_modal');//QR再発行モーダル
const qr_reissue_close = document.getElementById('qr_reissue_close');//QRコードの再発行が終わって、閉じるボタン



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


// QR表示モーダルの閉じるボタンを押したとき
if (qrCloseButton) {
  qrCloseButton.addEventListener('click', () => {
    qrModal.hidden = true;
  });
}

//--------------ここから再発行モーダル----------------


// QRコード再発行ボタンを押したとき
if (QR_reset) {
  QR_reset.addEventListener('click', () => {
    reissue_modal.hidden = false;
  });
}

// QR発行モーダルの閉じるボタンを押したとき
if (qr_reissue_cancel) {
  qr_reissue_cancel.addEventListener('click', () => {
    reissue_modal.hidden = true;
  });
}


//再発行しますか、に「再発行」をおしたとき

if (qr_reissue_confirm && reissue_modal && reissue_complete_modal) {
  qr_reissue_confirm.addEventListener('click', () => {

    // PHPに送るデータを取得
    const employeeId = qrShowButton.dataset.employeeId;

    // PHPへデータを送信
    fetch('qr_reissue.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: 'employee_id=' + encodeURIComponent(employeeId)
    })
      .then(response => response.json())
      .then(data => {

        // 更新成功したら新しいQRコードを作成
        if (data.success) {

          // ここで新しいQRコードを作成する！
          // QRコードの文字列を作成
          const qrDate = data.qr_date;
          const qrData = employeeId + ',' + qrDate;

          // 前回のQRコードを削除
          document.getElementById('new_qrcode').innerHTML = '';

          // 新しいQRコードを生成
          const qrCODE = new QRCode('new_qrcode', {
            text: qrData,
            width: 170,
            height: 170,
            correctLevel: QRCode.CorrectLevel.H
          });

          // 次回「QRコード表示」を押したとき用に日付も更新しておく
          qrShowButton.dataset.qrDate = data.qr_date;

          // モーダルを切り替える
          reissue_modal.hidden = true;
          reissue_complete_modal.hidden = false;


        }

      });

  });
}
//再発行完了後、閉じるボタン
if (qr_reissue_close) {
  qr_reissue_close.addEventListener('click', () => {
    reissue_complete_modal.hidden = true;
  });
}








