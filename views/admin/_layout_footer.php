<?php
// views/admin/_layout_footer.php
// Incluir al final de cada vista admin
?>
    </main>
</div><!-- fin .a-layout -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleInline(id) {
    const el = document.getElementById(id);
    el.classList.toggle('open');
    if (el.classList.contains('open')) {
        const first = el.querySelector('input:not([type=hidden]),select,textarea');
        if (first) first.focus();
    }
}
function filtrar(q, tablaId) {
    document.querySelectorAll('#' + tablaId + ' tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
    });
}
</script>
</body>
</html>