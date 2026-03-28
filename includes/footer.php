 

<script>
    document.getElementById("toggleSidebar").onclick = function () {
        document.getElementById("sidebarMenu").classList.toggle("sidebar-collapsed");
        document.querySelector(".content-wrapper")?.classList.toggle("content-collapsed");
    };
</script>

<footer style="text-align:center; padding:10px; background:#e0e0e0; margin-top:20px;">
    Finance ERP © <?= date("Y"); ?>
</footer>

</body>
</html>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
