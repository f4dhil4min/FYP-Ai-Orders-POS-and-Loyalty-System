  </div> <!-- end d-flex -->

  <footer class="border-top text-center text-muted py-3 small bg-white">
    © <?= date('Y') ?> Ai-Orders System — All rights reserved
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>


  <script>
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('closeSidebar');
    const mainContent = document.querySelector('.main-content');

    // 👉 Create overlay for mobile/tablet
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    // Toggle sidebar open/close
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        mainContent.classList.toggle('expanded');
        overlay.classList.toggle('show');
      });
    }

    // Close button (inside sidebar)
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('show');
      });
    }

    // Click overlay to close sidebar
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('active');
      overlay.classList.remove('show');
    });

    // Close sidebar automatically on window resize (desktop switch)
    window.addEventListener('resize', () => {
      if (window.innerWidth > 991) {
        sidebar.classList.remove('active');
        overlay.classList.remove('show');
      }
    });
  </script>

    <!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>


</body>
</html>
