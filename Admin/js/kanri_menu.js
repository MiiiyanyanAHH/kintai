// ハンバーガーボタンを取得
const menuButton = document.getElementById('kanri-menu-button');

// サイドメニューを取得
const sidebar = document.getElementById('kanri-sidebar');

// 背景を取得
const overlay = document.getElementById('kanri-overlay');

// 必要なHTMLが存在する場合だけ処理する
if (menuButton && sidebar && overlay) {

    // メニューを開閉する関数
    function toggleMenu() {

        // サイドメニューの表示状態を切り替える
        sidebar.classList.toggle('open');

        // 背景の表示状態を切り替える
        overlay.classList.toggle('show');

        // 現在の開閉状態を取得
        const isOpen = sidebar.classList.contains('open');

        // ボタンの状態を更新
        menuButton.setAttribute('aria-expanded', isOpen);

        menuButton.setAttribute(
            'aria-label',
            isOpen ? 'メニューを閉じる' : 'メニューを開く'
        );
    }

    // ボタンを押したとき
    menuButton.addEventListener('click', toggleMenu);

    // 背景を押したとき
    overlay.addEventListener('click', toggleMenu);

    // Escキーを押したとき
    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            toggleMenu();
        }

    });


// ログのサブメニューを取得
const logButton = document.getElementById('kanri-log-button');
const logSubmenu = document.getElementById('kanri-log-submenu');

// ログボタンを押したとき
if (logButton && logSubmenu) {

    logButton.addEventListener('click', function() {

        // サブメニューの開閉を切り替える
        logSubmenu.classList.toggle('open');

        // ボタンの見た目も切り替える
        logButton.classList.toggle('open');

        // 開閉状態を取得
        const isOpen = logSubmenu.classList.contains('open');

        // 開閉状態を設定
        logButton.setAttribute('aria-expanded', isOpen);

    });

}


}
