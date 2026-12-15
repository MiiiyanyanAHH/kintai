


<!-- //////////サイドバーのメニュー内容//////////// -->

<aside class="kanri-sidebar" id="kanri-sidebar">

    <nav class="kanri-sidebar-menu">

        <!-- ホーム -->
        <a href="admin_dashboard.php" class="kanri-sidebar-link">
            <span>⌂</span> ホーム
        </a>

        <!-- 月別勤怠修正 -->
        <a href="shusei.php" class="kanri-sidebar-link">
            <span>▦</span> 月別勤怠修正
        </a>

        <!-- ログのサブメニュー -->
        <div class="kanri-menu-group">

            <button type="button"
                    class="kanri-sidebar-link kanri-submenu-button"
                    id="kanri-log-button"
                    aria-expanded="false">
                <span>▤</span>
                ログ
                <span class="submenu-arrow">▼</span>
            </button>

            <div class="kanri-submenu" id="kanri-log-submenu">

                <a href="attendance_logs.php" class="kanri-submenu-link">
                    ー　出退勤ログ
                </a>

                <a href="admin_correction_logs.php" class="kanri-submenu-link">
                    ー　管理者修正ログ
                </a>

            </div>
        </div>

        <!-- CSV出力 -->
        <a href="csv_export.php" class="kanri-sidebar-link">
            <span>⇩</span> CSV出力
        </a>

        <!-- 社員管理（権限0のみ表示） -->
        <?php if (isset($_SESSION['authority']) && $_SESSION['authority'] == 0): ?>
            <a href="employee_kanri.php" class="kanri-sidebar-link">
                <span>⚙</span> 社員管理
            </a>
        <?php endif; ?>

    </nav>

    <!-- ログアウト -->
    <div class="kanri-sidebar-bottom">
        <a href="logout.php" class="kanri-sidebar-link logout-link">
            <span>↪</span> ログアウト
        </a>
    </div>

</aside>
