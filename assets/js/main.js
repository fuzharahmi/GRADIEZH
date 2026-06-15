// =============================================
// GRADIEZH - Main JavaScript
// =============================================

// --- Loading Screen ---
window.addEventListener('load', function() {
    setTimeout(function() {
        const loader = document.querySelector('.loading-screen');
        if (loader) loader.classList.add('hide');
    }, 800);
});

// --- Generate Stars ---
function generateStars() {
    const container = document.querySelector('.stars');
    if (!container) return;
    for (let i = 0; i < 80; i++) {
        const star = document.createElement('span');
        const size = Math.random() * 3 + 1;
        star.style.cssText = `width:${size}px;height:${size}px;top:${Math.random()*100}%;left:${Math.random()*100}%;animation-delay:${Math.random()*3}s;animation-duration:${2+Math.random()*3}s`;
        container.appendChild(star);
    }
}
document.addEventListener('DOMContentLoaded', generateStars);

// --- Toast Notification ---
function showToast(message, type = 'info') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = { success: '✅', error: '❌', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    toast.innerHTML = `<span>${icons[type]||''}</span><span>${message}</span>`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// --- Form Validation ---
function validateNotEmpty(input, label) {
    if (!input.value.trim()) {
        showToast(`${label} tidak boleh kosong!`, 'error');
        input.focus();
        return false;
    }
    return true;
}

// --- Sidebar Active ---
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav a').forEach(function(link) {
        const href = link.getAttribute('href');
        if (href === currentPage) link.classList.add('active');
    });
});

// --- Mobile Sidebar Toggle ---
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) sidebar.classList.toggle('open');
}
