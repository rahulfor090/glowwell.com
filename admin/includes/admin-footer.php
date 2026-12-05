<?php
/**
 * Glowwell.com — Admin Panel Footer
 */
?>
    </div> <!-- Close main-content -->

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- CKEditor 5 CDN for Rich Text Fields -->
    <script src="https://cdn.ckeditor.com/ckeditor5/38.0.0/classic/ckeditor.js"></script>
    
    <script>
        // 1. Mobile Sidebar Toggle Button Interaction
        const mobileBtn = document.getElementById('mobile-toggle-btn');
        const sidebar = document.querySelector('.sidebar');
        if (mobileBtn && sidebar) {
            mobileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                sidebar.classList.toggle('active');
            });
            // Click outside sidebar on mobile closes it
            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 992 && !sidebar.contains(e.target) && e.target !== mobileBtn) {
                    sidebar.classList.remove('active');
                }
            });
        }

        // 2. Initialize Rich Text CKEditor on textareas with 'rich-editor' class
        document.querySelectorAll('textarea.rich-editor').forEach(editorEl => {
            ClassicEditor
                .create(editorEl, {
                    toolbar: [ 'heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo' ]
                })
                .catch(error => {
                    console.error('Error loading CKEditor:', error);
                });
        });
    </script>
</body>
</html>
