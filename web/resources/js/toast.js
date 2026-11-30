export function showToast({ type = 'info', title, message, duration = 4000 } = {}) {
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    const colors = {
        success: 'border-l-success-500 bg-success-50',
        error:   'border-l-danger-500 bg-danger-50',
        warning: 'border-l-warning-500 bg-warning-50',
        info:    'border-l-primary-500 bg-primary-50',
    };

    const toast = document.createElement('div');
    toast.setAttribute('data-toast', '');
    toast.className = `pointer-events-auto flex items-start gap-3 p-4 bg-white rounded-lg shadow-lg border border-slate-200 border-l-4 ${colors[type]} transition-all duration-300 translate-x-0 opacity-100`;
    toast.innerHTML = `
        <div class="flex-1 text-sm">
            <p class="font-semibold text-slate-900">${icons[type]} ${title}</p>
            ${message ? `<p class="text-slate-600 mt-0.5">${message}</p>` : ''}
        </div>
        <button onclick="this.closest('[data-toast]').remove()" class="ml-auto text-slate-400 hover:text-slate-600">✕</button>
    `;

    const container = document.getElementById('toast-container');
    if (container) {
        container.appendChild(toast);
        setTimeout(() => toast.remove(), duration);
    }
}

// Auto-show flash messages from Laravel session
document.addEventListener('DOMContentLoaded', () => {
    const flashes = document.querySelectorAll('[data-session-flash]');
    flashes.forEach(el => {
        showToast({ type: el.dataset.type, title: el.dataset.message });
    });
});
