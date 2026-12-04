        </main>
    </div>

    <!-- Scripts -->
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // Sidebar Toggle for Mobile views
        function toggleSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
        
        // Auto-initialize all table tags marked with .admin-table
        $(document).ready(function() {
            if ($('.admin-table').length > 0) {
                $('.admin-table').DataTable({
                    responsive: true,
                    pageLength: 10,
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search records..."
                    }
                });
            }

            // Auto-inject CSRF token to all POST forms in the admin panel
            const csrfToken = '<?= get_csrf_token() ?>';
            document.querySelectorAll('form').forEach(form => {
                if (form.getAttribute('method')?.toUpperCase() === 'POST' && !form.querySelector('input[name="csrf_token"]')) {
                    const input = document.createElement('input');
                    input.setAttribute('type', 'hidden');
                    input.setAttribute('name', 'csrf_token');
                    input.setAttribute('value', csrfToken);
                    form.appendChild(input);
                }
            });
        });
    </script>
</body>
</html>
