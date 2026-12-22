

<?php
//////////管理者のログイン状態や権限を確認するファイル///////////

// PHPのタイムゾーンを日本時間に設定
date_default_timezone_set('Asia/Tokyo');


// セッションがまだ開始されていない場合だけ、セッションを開始する
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログアウト後にブラウザの戻るボタンを押しても、前の管理者画面が表示されないようにする
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// セッションにログイン情報が保存されているか確認する
// 管理者ID・社員番号・権限のいずれかがない場合はログイン画面へ戻す
if (
    empty($_SESSION['admin_id']) ||
    empty($_SESSION['employee_id']) ||
    !isset($_SESSION['authority'])
) {
    header('Location: kanri_login.php');
    exit;
}

try {
    // データベースに接続する
    $pdo = new PDO(
        'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
        'root',
        '',
        [
            // データベースの処理でエラーが発生したときに、例外を発生させる
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // SQLの検索結果をカラム名（項目名）を使って取り出せる形式にする
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );


    // データベースに保存されている管理者情報を検索する
    // 管理者IDと社員番号が一致し、有効な管理者アカウントであるか確認する
    // 権限が0（管理者）または1（正社員）の場合のみ許可する
    $sql = "SELECT admin_id, employee_id, authority, active
            FROM administrators
            WHERE admin_id = :admin_id
            AND employee_id = :employee_id
            AND active = 1
            AND authority IN (0, 1)";

    // SQL文を準備する
    $stmt = $pdo->prepare($sql);

    // セッションに保存されている管理者IDと社員番号をSQLに渡して実行する
    $stmt->execute([
        'admin_id' => $_SESSION['admin_id'],
        'employee_id' => $_SESSION['employee_id']
    ]);


    // 検索結果から管理者情報を1件取得する
    $admin = $stmt->fetch();

    // 管理者情報が取得できなかった場合
    // アカウントが無効、権限がない、または登録情報が一致しないと判断する
    if (!$admin) {
        // セッションに保存されているログイン情報をすべて削除する
        $_SESSION = [];

        // セッションIDを保存しているCookieが有効な場合
        if (ini_get('session.use_cookies')) {
            // 現在のセッションCookieの設定情報を取得する
            $params = session_get_cookie_params();

            // ブラウザに保存されているセッションCookieを削除する
            setcookie(
                session_name(),
                '',
                time() - 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // サーバー側のセッション情報を破棄する
        session_destroy();

        // ログイン画面へ戻す
        header('Location: kanri_login.php');
        exit;
    }

    // データベースで確認した最新の権限情報をセッションに保存する
    $_SESSION['authority'] = $admin['authority'];


} catch (PDOException $e) {
    // データベース関連のエラー内容を記録する
    error_log($e->getMessage());

    // セッションに保存されているログイン情報を削除する
    $_SESSION = [];

    // セッションを破棄してログイン状態を終了する
    session_destroy();

    // ログイン画面へ戻す
    header('Location: kanri_login.php');
    exit;
}
