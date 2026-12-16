<?php

declare(strict_types=1);
?>
            </main>
        </div>
    </div>

    <div id="adminToastContainer" class="admin-toast-container" aria-live="polite"></div>

    <script>
    (function () {
      var sidebar = document.getElementById('adminSidebar');
      var openBtn = document.getElementById('adminSidebarOpen');
      var closeBtn = document.getElementById('adminSidebarClose');
      if (openBtn && sidebar) openBtn.addEventListener('click', function () { sidebar.classList.add('is-open'); });
      if (closeBtn && sidebar) closeBtn.addEventListener('click', function () { sidebar.classList.remove('is-open'); });
    })();
    </script>
</body>
</html>
