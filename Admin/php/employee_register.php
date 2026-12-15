

<?php
//////////退職者一覧画面//////////

// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';


//POST送信された場合
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //空か、nullかチェック。セッション側のトークンと、フォームから送られてきた
    // トークンが一致しているか確認。hashは比較処理の時間が一定。＝＝よりアリ
    if (
        empty($_SESSION['POST_TOKEN']) ||
        !isset($_POST['POST_TOKEN']) ||
        //ポストのトークンはHTMLでコピーしたやつ
        !hash_equals($_SESSION['POST_TOKEN'], $_POST['POST_TOKEN'])
    ) {
        //トークンが不正なら
        header('Refresh: 3; URL=employee_kanri.php');

        echo 'すでに登録済みか、無効な操作です。<br>';
        echo '3秒後に社員一覧へ戻ります。';
        exit;
    }

    //使用済トークン削除
    unset($_SESSION['POST_TOKEN']);
} else {
    //初めて画面を開いたときにトークンを発行。binで16進数文字列へ（人間が読みやすいように）
    // 初めてはGETでアクセスするからここでトークンがつくられる。
    $_SESSION['POST_TOKEN'] = bin2hex(random_bytes(32));
}




//データベースに接続する.
$pdo = new PDO(
    'mysql:host=localhost;dbname=kinta_db;charset=utf8mb4',
    'root',
    ''
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);


//フォームから送信されたデータを受け取る
$employee_name = $_POST['employee_name'] ?? '';
$hire_date = $_POST['hire_date'] ?? '';
$role = $_POST['role'] ?? '';

//フォームからPOST送信されたら
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        //トランザクション開始
        $pdo->beginTransaction();

        // 社員IDの最大番号を取得する。
        //ID二文字目以降を文字列→数値→一番大きい値取得
        $sql = "SELECT MAX(CAST(SUBSTRING(employee_id, 2) AS UNSIGNED))
                    FROM employees";
        //このsqlの指示を使ってDB実行命令。
        $stmt = $pdo->query($sql);

        // 取得した番号を変数に入れる。取得した単位をintにして代入。
        $last_number = (int)$stmt->fetchColumn();

        /* 次の社員IDを作る。最大番号に１をたして、頭にE追加。ゼロ埋めID作成。
                2引数➤全体を5桁に 3➤0埋め 4➤左埋め*/
        $employee_id = 'E' . str_pad((string)($last_number + 1), 5, '0', STR_PAD_LEFT);

        // QRコードの発行日を入社年月日に設定する
        $qr_date = $hire_date;


        // 社員情報を登録するSQL
        $sql = "INSERT INTO employees
                    (employee_id, employee_name, hire_date, qr_date)
                    VALUES
                    (:employee_id, :employee_name, :hire_date, :qr_date)";

        // SQLを準備する
        $stmt = $pdo->prepare($sql);

        // データを登録する
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':employee_name' => $employee_name,
            ':hire_date' => $hire_date,
            ':qr_date' => $qr_date
        ]);

        //管理者か正社員の場合。ADM+大文字英数（全35種）ランダムでＩＤ生成
        if ($role == 0 || $role == 1) {
            $id = array_merge(range('A', 'Z'), range('0', '9'));
            $random_id = "ADM";
            //ランダム4文字追加
            for ($i = 0; $i < 4; $i++) {
                $random = rand(0, 35);
                $random_id = $random_id . $id[$random];
            }
            //パスワード生成
            $ps = array_merge(range('A', 'Z'), range('a', 'z'), range('0', '9'), range('!', '&'));
            $random_ps = "";
            //ランダム8文字（英字（大小）数字記号）()
            for ($i = 0; $i < 8; $i++) {
                $random = rand(0, 67);
                $random_ps = $random_ps . $ps[$random];
            }


            //有効１、権限を変数へ
            $active = 1;
            $authority = $role;
            //管理者テーブルにデータを新しく追加。値を登録
            $admin = "INSERT INTO administrators(employee_id, admin_id, password, active,authority)
            VALUES
            (:employee_id, :admin_id, :password, :active, :authority)";

            //$adminに入っているSQL文の実行準備
            $admin =  $pdo->prepare($admin);

            // データを登録する
            //左側はプレースホルダ
            $admin->execute([
                ':employee_id' => $employee_id,
                ':admin_id'    => $random_id,
                ':password'    => $random_ps,
                ':active'      => $active,
                ':authority'   => $authority,
            ]);
        }

        //トランザクションコミット
        $pdo->commit();
    } catch (Exception $e) {
        //ロールバック（登録を一からやり直させる）
        $pdo->rollBack();
        // 3秒後に元の登録画面（このファイル自身）に戻す
        header('Refresh: 3; URL=employee_register.php');
        echo '登録に失敗しました。<br>';
        echo '3秒後に登録画面へ戻ります。';
        exit;
    }

    // データをセッション（一時保存箱）に入れておく
    $_SESSION['employee'] = [
        'id' => $employee_id,
        'name' => $employee_name,
        'date' => $qr_date,
        'admin_id' => $random_id ?? null,
        'password' => $random_ps ?? null
    ];
    //Locatinヘッダーで遷移先を指定
    header('Location: qr_hakkou.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>新規社員登録</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/employee_register.css">
</head>

<body>
    <a href="../../Admin/php/employee_kanri.php" class="backbutton">←戻る</a>
    <main class="container">
        <div class="register-card">
        <h1>新規社員登録</h1>

        <form action="" method="post">
            <label for="employee_name">社員名</label><!--名前入力欄-->
            <!--英字、ひらがな、カタカナ、漢字のみ受け付け。ユニコードで-->
            <input type="text" id="employee_name" name="employee_name" placeholder="例）山田 太郎"
                pattern="[a-zA-Z\u3040-\u309F\u30A0-\u30FF\u4E00-\u9FFF々]+　[a-zA-Z\u3040-\u309F\u30A0-\u30FF\u4E00-\u9FFF々]+$"
                title="苗字と名前の間に全角スペースを入れてください。数字や記号は使用できません。" required>

            <label for="hire_date">入社年月日</label>
            <input type="date" id="hire_date" name="hire_date" required><!--日付選択入力欄。typeをdateにしてカレンダー表示-->

            <p class="role-group">
                <span class="role-title">権限</span>

                <label class="role-option">
                    <input type="radio" name="role" value="0" required>
                    管理者
                </label>

                <label class="role-option">
                    <input type="radio" name="role" value="1">
                    正社員
                </label>

                <label class="role-option">
                    <input type="radio" name="role" value="2">
                    非正規雇用
                </label>
            </p>

            <button type="submit" id="QR_new">登録する</button>
            <!--登録ボタン押すとセッションのトークンがフォーム側のトークンにコピーされる。-->
            <input type="hidden" name="POST_TOKEN" value="<?php echo $_SESSION["POST_TOKEN"]; ?>" />

        </form>
        </div>
    </main>
    <?php include('footer.php'); ?>
</body>

</html>