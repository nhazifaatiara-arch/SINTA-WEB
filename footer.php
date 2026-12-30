<?php
// includes/footer.php
$year = (int) date('Y');
$appName = defined('APP_NAME') ? APP_NAME : 'SINTA';
?>
        </div>
    </div>

    <footer class="mt-auto border-t border-butter-300 bg-butter-100/90 px-6 py-4 text-xs text-cocoa-700">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 sm:flex-row">
            <p class="font-medium text-cocoa-900">
                <?= e($appName) ?> &mdash; Sistem Informasi Tugas Akhir
            </p>
            <p class="text-cocoa-600">
                &copy; <?= $year > 2026 ? '2026&ndash;' . $year : '2026' ?> &middot; Tema Butter Yellow &amp; Cocoa
            </p>
        </div>
    </footer>
</body>
</html>