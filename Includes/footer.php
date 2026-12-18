<!-- نافذة التنبيهات -->
<div class="alert" id="alertMsg">✅ تمت العملية بنجاح</div>

<!-- <script src="../assets/js/main.js"></script> -->

<script>
    
// دوال مشتركة مثل toggleSidebar وإغلاق القوائم
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('mobile-open');
}

// إغلاق القائمة عند النقر خارجها
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.querySelector('.mobile-menu-btn');
    if (window.innerWidth <= 1024 && !sidebar.contains(event.target) && event.target !== menuToggle) {
        sidebar.classList.remove('mobile-open');
    }
});

// إظهار رسالة تنبيه إذا وجدت
<?php if (isset($_SESSION['alert'])): ?>
    showAlert('<?php echo addslashes($_SESSION['alert']['message']); ?>', '<?php echo $_SESSION['alert']['type']; ?>');
    <?php unset($_SESSION['alert']); ?>
<?php endif; ?>

function showAlert(message, type = 'success') {
    const alert = document.getElementById('alertMsg');
    alert.textContent = message;
    alert.className = 'alert';
    if (type === 'error') alert.classList.add('error');
    alert.classList.add('show');
    setTimeout(() => alert.classList.remove('show'), 3000);
}
</script>
</body>
</html>