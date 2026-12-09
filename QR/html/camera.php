<!---->
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../css/camera.css">
  <link rel="stylesheet" href="../../Admin/css/common.css">
  <link rel="stylesheet" href="../css/responsive.css" media="screen and (min-width:1600px)">
  <title>QR読み取り画面</title>
</head>

<body>
  <!-- 上部：戻るボタン・タイトル・説明文 -->
  <header id="header">
    <a href="../../Admin/php/home.php" class="backbutton">←戻る</a>
    <div class="title-area">
      <img src="../../image/kintalogo.png" alt="きんたくんロゴ" class="logo">
      <h1 id="title">勤怠管理システム　きんたくん</h1>
    </div>
    <div class="header-status">
      <span class="status-lamp"></span>
      <span>QRコード読み取り待機中</span>
    </div>
  </header>
      
  <main id="main-container">
    <!--左側：時計エリア-->
    <section class="clock-container">
      <div id="today-date"></div>
      <div class="clock-title">現在時刻</div>
      <div id="current-time">10:48:32</div>
      <div class="clock-line"></div>
      <!--アナログ時計 -->
      <div class="analog-clock">
        <analog-clock 
          size="260"
          face-color="#ffffff"
          rim-color="#b8e5da"
          marker-color="#075d50"
          minute-marker-color="#b8e5da"
          hour-hand-color="#075d50"
          minute-hand-color="#075d50"
          second-hand-color="#55bea7"
          centre-cap-color="#075d50">
        </analog-clock>
      </div>
    </section>

    <!-- 右側：QRコード読み取りエリア -->
    <section class="qr-container">
      <div class="camera-status">
        <img src="../../image/qr-icon.png" alt="qrアイコン" class="qr-icon">
        <span>QRコードをかざしてください</span>
      </div>
      <div id="t_css">
        <div id="wrapper">
          <!--QR読み込みのためのカメラ映像を表示するvideo要素-->
          <video id="video" autoplay muted playsinline></video>
          <!--要素をもとにカメラ映像を表示するcanvas要素-->
          <canvas id="camera-canvas"></canvas>
          <!--QRコードの周りに赤枠を表示するためのcanvas要素-->
          <canvas id="rect-canvas"></canvas>
        </div>
      </div>
      <div class="camera-guide">
        <span class="info-icon">i</span>
        <span>QRを読み取ると、打刻が完了します</span>
      </div>
    </section>  
  </main>

  <!-- フッター -->
    <?php include __DIR__ . '/../../Admin/php/footer.php'; ?>

  <!-- 打刻結果表示 -->
    <iframe id="result-frame"></iframe>

  <!-- javaScriopt -->
    <script src="../../Admin/js/clock.js"></script>
    <script src="../js/analog-clock.js"></script>
    <script src="../js/jsQR.js"></script>
    <script src="../js/qr.js"></script>
</body>
</html>
