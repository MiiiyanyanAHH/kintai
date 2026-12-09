<!--QR再発行確認モーダルと、確定モーダル-->



<!--QRコードを再発行していいか確認するモーダル-->
<div id="reissue_checkmodal" class="modal" hidden>
  <div class="modal-content">

    <h2>QRコード再発行</h2>

    <h3>QRコードを再発行しますか？</h3>
    <p>再発行すると、現在のQRコードは使用できなくなります</p>

    <div class="modal-btn">

      <!-- キャンセルボタン -->
      <button type="button" id="qr_reissue_cancel" class="r_no">キャンセル</button>

      <!-- 再発行ボタン -->
      <button type="button" id="qr_reissue_confirm" class="r_OK">再発行</button>
    </div>
  </div>
</div>

<!--ここから再発行確定して表示するモーダル-------------------->

<!-- QRコード再発行完了モーダル -->
<div id="reissue_complete_modal" class="modal" hidden>
  <div class="modal-content">

    <h2>QRコードを再発行しました！</h2>

    <!-- 新しいQRコードを表示する場所 -->
    <div id="new_qrcode"></div>

    <button type="button" class="print-btn" id="print-btn" onclick="window.print();">印刷</button>
    
    <button type="button" id="qr_reissue_close" class="r_OK">
      閉じる
    </button>

  </div>
</div>