            </div><!-- End content-area -->
        </main><!-- End main-content -->
    </div><!-- End app-layout -->
    
    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>
    
    <!-- Scripts -->
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
            document.body.style.overflow = document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
        }
        
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('show');
            document.body.style.overflow = '';
        }
        
        // Close sidebar on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSidebar();
            }
        });
        
        // Close sidebar when clicking on a link (mobile)
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    closeSidebar();
                }
            });
        });
    </script>
    
    <!-- Footer Copyright -->
    <footer class="app-footer">
        <p>&copy; <?= date('Y') ?> nyiptatech. All rights reserved.</p>
    </footer>
</body>
</html>
