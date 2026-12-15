

<?php
////////////ログアウト画面///////////

//  管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

// ログアウトボタンが押された場合
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // セッション情報を削除
    $_SESSION = [];

    // セッションCookieを削除
    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // セッションを破棄
    session_destroy();

    // ログイン画面へ移動
    header('Location: kanri_login.php');
    exit;
}

?>



<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログアウト確認</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/logout.css">
</head>
<body>

    <main class="container">
        <div class="message">
            <h1>ログアウトしますか？</h1>
            <p>再度ログインが必要になります</p>
            <div class="buttons">
            <a href="admin_dashboard.php" class="cancel-btn">キャンセル</a>
            <form action="logout.php" method = "post">
            <button type = "submit" class = "logout-btn">ログアウト</button>
            </form>
        </div>

        </div>

        
        
    </main>
<?php include('footer.php');?>
</body>
</html>