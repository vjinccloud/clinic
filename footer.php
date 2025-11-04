            </div><!-- /.content-area -->
            <footer>
                <!-- 版权信息已移除 -->
            </footer>
    </main><!-- /.main-content -->
</div><!-- /.page-wrapper -->

<script>
// 侧边栏切换功能
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('push');
        });
    }
});
</script>
</body>
</html> 