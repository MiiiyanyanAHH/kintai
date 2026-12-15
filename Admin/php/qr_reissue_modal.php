


<!--///////////QR再発行確認モーダルと、確定モーダル//////////-->

<!-- QRコード再発行確認モーダル -->
<div id="reissue_checkmodal" class="modal" hidden>
  <div class="modal-content">

    <h2>QRコード再発行</h2>

    <h3>QRコードを再発行しますか？</h3>
    <p>再発行すると、現在のQRコードは使用できなくなります</p>

    <div class="modal-btn">

      <button type="button" id="qr_reissue_cancel" class="r_no">
        キャンセル
      </button>

      <button type="button" id="qr_reissue_confirm" class="r_OK">
        再発行
      </button>

    </div>
  </div>
</div>


<!-- QRコード再発行完了モーダル -->
<div id="reissue_complete_modal" class="modal" hidden>
  <div class="modal-content qr-reissue-content">

    <h2>QRコード再発行完了</h2>

    <!-- 印刷する範囲 -->
    <div class="qr-reissue-print-area">

      <!-- 新しいQRコードを表示する場所 -->
      <div id="new_qrcode" class="qr-code"></div>

    </div>

    <div class="qr-reissue-buttons">

      <button
        type="button"
        class="print-btn"
        id="print-reissue-btn"
        onclick="window.print();">
        印刷
      </button>

      <button
        type="button"
        id="qr_reissue_close"
        class="r_OK">
        閉じる
      </button>

    </div>

  </div>
</div>