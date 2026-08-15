<?php
// /admin/includes/footer.php
?>
        </main> <!-- Cierre del main content -->
    </div> <!-- Cierre del wrapper -->
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Feather Icons -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        // Activar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
        
        // Inicializar feather icons
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace();
        });
        
        // Mostrar mensajes flash
        <?php if ($flash_message = get_flash_message('success')): ?>
        alertify.success('<?= e($flash_message) ?>');
        <?php endif; ?>
        
        <?php if ($flash_message = get_flash_message('error')): ?>
        alertify.error('<?= e($flash_message) ?>');
        <?php endif; ?>
    </script>
    
    <script src="../assets/js/admin_script.js"></script>
</body>
</html>