</div> <!-- Close main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Global fix for dropdown z-index
document.addEventListener('DOMContentLoaded', function() {
    // Ensure all dropdown menus appear above everything
    var style = document.createElement('style');
    style.innerHTML = `
        .dropdown-menu {
            z-index: 10000 !important;
        }
        .modal {
            z-index: 10050 !important;
        }
        .modal-backdrop {
            z-index: 10040 !important;
        }
    `;
    document.head.appendChild(style);
});
</script>
</body>
</html>