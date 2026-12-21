

<?php
/////////////勤怠追加処理  使わない/////////////
// 管理者のログイン状態や権限を確認するファイルを読み込む
require_once __DIR__ . '/admin_auth.php';

header('Content-Type: application/json; charset=utf-8');

// ログイン中の管理者IDを取得
$admin_id = $_SESSION['admin_id'] ?? '';

// 管理者ログイン確認
if (empty($admin_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'ログイン情報を確認できません。'
    ]);
    exit;
}

try {
    // JavaScriptから送られたデータを受け取る
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        throw new Exception('送信データが正しくありません。');
    }

    $employee_id = $data['employee_id'] ?? '';
    $work_date = $data['work_date'] ?? '';
    $start_time = $data['start_time'] ?? '';
    $end_time = $data['end_time'] ?? '';
    $work_type = $data['work_type'] ?? '';

    // 必須項目を確認
    if (
        $employee_id === '' ||
        $work_date === '' ||
        $work_type === ''
    ) {
        throw new Exception('必須項目を入力してください。');
    }

    // 空欄の時刻はNULLにする
    $start_time = $start_time !== '' ? $start_time : null;
    $end_time = $end_time !== '' ? $end_time : null;

    // 勤怠詳細テーブルに追加
    $stmt = $pdo->prepare(
        "INSERT INTO attendance_details (
            employee_id,
            work_date,
            start_time,
            end_time,
            work_type,
            original_start_timestamp,
            original_end_timestamp,
            operation_type,
            admin_id
        ) VALUES (?, ?, ?, ?, ?, NULL, NULL, '追加', ?)"
    );

    $stmt->execute([
        $employee_id,
        $work_date,
        $start_time,
        $end_time,
        $work_type,
        $admin_id
    ]);

    // 追加したデータのIDを取得
    $detail_id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => '勤怠を追加しました。',
        'detail_id' => $detail_id
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
