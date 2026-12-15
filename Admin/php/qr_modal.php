


<!--//////////QRコードを表示するモーダル///////////-->

<!-- QRコード表示モーダル -->
<div id="qr_modal" class="modal" hidden>
  <div class="modal-content qr-display-content">

    <h2>QRコード</h2>

    <!-- QRコード表示場所 -->
    <div class="qr-code" id="qrcode"></div>

    <p class="success-message">
      登録済みのQRコードです。
    </p>

    <div class="qr-modal-buttons">
      <button type="button" class="print-btn" id="print-btn"
        onclick="window.print();">
        印刷
      </button>

      <button type="button" id="qr_close">
        閉じる
      </button>
    </div>

  </div>
</div>