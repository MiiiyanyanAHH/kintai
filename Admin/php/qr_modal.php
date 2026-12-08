<!--QRコードを表示するモーダル-->


<div id="qr_modal" class="modal" hidden>
  <div class="modal-content">

    <h1>QRコード</h1>


    <div class="qr-code" id="qrcode"></div>

    <p class="success-message">QRコードを発行しました。</p>
    <div class="qr-code" id="qrcode">
            
        </div>


    <button type="button" class="print-btn" id = "print-btn" onclick="window.print();">印刷</button>

    <button type="button" id = "qr_close">閉じる</button>