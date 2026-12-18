// ============================================
// ملف: main.js
// الوصف: سكريبت القائمة الجانبية والتفاعلات العامة
// ============================================

// انتظار تحميل الصفحة بالكامل
document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // إدارة القوائم الفرعية (submenu)
    // ========================================
    const toggleButtons = document.querySelectorAll('.toggle-btn');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const submenu = this.nextElementSibling;
            
            // إذا كانت القائمة الحالية نشطة، نغلقها فقط
            if (this.classList.contains('active')) {
                this.classList.remove('active');
                if (submenu && submenu.classList.contains('submenu')) {
                    submenu.classList.remove('active');
                }
            } else {
                // نغلق جميع القوائم المفتوحة أولاً (اختياري)
                toggleButtons.forEach(btn => {
                    btn.classList.remove('active');
                    const sm = btn.nextElementSibling;
                    if (sm && sm.classList.contains('submenu')) {
                        sm.classList.remove('active');
                    }
                });
                
                // نفتح القائمة الحالية
                this.classList.add('active');
                if (submenu && submenu.classList.contains('submenu')) {
                    submenu.classList.add('active');
                }
            }
        });
    });

    // ========================================
    // تمييز الرابط النشط (إذا لم يكن الزر)
    // ========================================
    const currentPage = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.sidebar-menu a');
    
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
            
            // فتح القائمة الأصل إذا كان الرابط داخل submenu
            const parentLi = link.closest('li');
            if (parentLi && parentLi.closest('.submenu')) {
                const parentButton = parentLi.closest('li').parentElement.previousElementSibling;
                if (parentButton && parentButton.classList.contains('toggle-btn')) {
                    parentButton.classList.add('active');
                    parentButton.nextElementSibling.classList.add('active');
                }
            }
        }
    });

    // ========================================
    // إغلاق القائمة الجانبية على الجوال عند النقر خارجها
    // ========================================
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.querySelector('.mobile-menu-btn');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
        });
    }
    
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 1024) {
            if (sidebar && !sidebar.contains(event.target) && menuToggle && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });

    // ========================================
    // إغلاق القائمة عند تغيير حجم النافذة (إذا أصبحت أكبر من 1024)
    // ========================================
    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            if (sidebar) sidebar.classList.remove('mobile-open');
        }
    });

    // ========================================
    // دالة مساعدة لتبديل حالة القائمة الجانبية (للأزرار الخارجية)
    // ========================================
    window.toggleSidebar = function() {
        if (sidebar) {
            sidebar.classList.toggle('mobile-open');
        }
    };

}); // نهاية DOMContentLoaded



