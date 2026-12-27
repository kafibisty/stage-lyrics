</main>

<?php if (empty($hide_navbar)): ?>
<footer class="footer">
    <p>&copy; <?= date('Y') ?> <strong>StageLyrics</strong> — লাইভ পারফর্মারদের জন্য তৈরি 🎶</p>
</footer>
<?php endif; ?>

<script>
// মোবাইল মেনু টগল
const menuToggle = document.getElementById('menuToggle');
const navLinks = document.getElementById('navLinks');
if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', () => {
        navLinks.classList.toggle('open');
        menuToggle.textContent = navLinks.classList.contains('open') ? '✕' : '☰';
    });
}

// সাকসেস অ্যালার্ট ৫ সেকেন্ড পর অটোমেটিক ফেড হয়ে চলে যাবে
document.querySelectorAll('.alert-success').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 4500);
});
</script>

<div id="toastContainer" class="toast-container"></div>

<script>
function showToast(msg, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = msg;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.4s ease';
        setTimeout(() => toast.remove(), 400);
    }, 3500);
}

// সাধারণ অ্যালার্টগুলোকে ফ্লোটিং টোস্টে রূপান্তর
document.querySelectorAll('.alert-success, .alert-error').forEach(el => {
    const isErr = el.classList.contains('alert-error');
    showToast(el.textContent.trim(), isErr ? 'error' : 'success');
    el.style.display = 'none';
});

// Service Worker রেজিস্ট্রেশন (PWA + অফলাইন মোড)
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('./sw.js').catch(() => {});
}

// নেট চলে গেলে বা আসলে নোটিফিকেশন
window.addEventListener('offline', () => showToast('📡 ইন্টারনেট বিচ্ছিন্ন — অফলাইন মোড চালু!', 'error'));
window.addEventListener('online', () => showToast('🌐 ইন্টারনেট সংযুক্ত হয়েছে!', 'success'));
</script>


</body>
</html>