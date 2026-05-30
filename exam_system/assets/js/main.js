// ExamVault - Main JavaScript
// Owner: Abu Rahul Nafis, ECE, RUET

document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.4s ease';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });

    // Confirm delete buttons
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // Mobile sidebar toggle
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    // Fade-in elements
    document.querySelectorAll('.card, .stat-card').forEach((el, i) => {
        el.style.animationDelay = `${i * 0.05}s`;
        el.classList.add('fade-in');
    });
});

// Exam Timer
function startExamTimer(totalSeconds, onExpire) {
    const timerEl = document.getElementById('examTimer');
    const timerWidget = document.querySelector('.timer-widget');
    if (!timerEl) return;

    let remaining = totalSeconds;

    const interval = setInterval(() => {
        if (remaining <= 0) {
            clearInterval(interval);
            if (onExpire) onExpire();
            return;
        }
        remaining--;

        const h = Math.floor(remaining / 3600);
        const m = Math.floor((remaining % 3600) / 60);
        const s = remaining % 60;

        if (h > 0) {
            timerEl.textContent = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        } else {
            timerEl.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        }

        // Warning at 5 minutes
        if (remaining === 300 && timerWidget) {
            timerWidget.classList.add('danger');
            showToast('⚠️ 5 minutes remaining!', 'warning');
        }

        // Danger at 1 minute
        if (remaining === 60) {
            showToast('🚨 Only 1 minute left!', 'danger');
        }
    }, 1000);

    return interval;
}

// Toast notifications
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = `
            position: fixed; top: 20px; right: 20px; z-index: 9999;
            display: flex; flex-direction: column; gap: 10px;
        `;
        document.body.appendChild(container);
    }

    const colors = { info: '#4f8ef7', success: '#10b981', warning: '#f59e0b', danger: '#ef4444' };
    const toast = document.createElement('div');
    toast.style.cssText = `
        background: #141b2d; border: 1px solid ${colors[type] || colors.info};
        color: #e8eaf6; padding: 12px 18px; border-radius: 10px;
        font-family: 'Space Grotesk', sans-serif; font-size: 14px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.4);
        animation: fadeIn 0.3s ease; max-width: 300px;
        border-left: 3px solid ${colors[type] || colors.info};
    `;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// Question navigation for exam
function goToQuestion(num) {
    document.querySelectorAll('.question-block').forEach(q => q.style.display = 'none');
    const target = document.getElementById('q-' + num);
    if (target) {
        target.style.display = 'block';
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.querySelectorAll('.q-nav-btn').forEach(btn => btn.classList.remove('current'));
    const navBtn = document.querySelector(`.q-nav-btn[data-q="${num}"]`);
    if (navBtn) navBtn.classList.add('current');
    window.currentQuestion = num;
}

// Mark answer in navigation
function markAnswered(num) {
    const btn = document.querySelector(`.q-nav-btn[data-q="${num}"]`);
    if (btn) {
        btn.classList.remove('current');
        btn.classList.add('answered');
    }
}

// Prevent copy-paste in exam
function enableExamSecurity() {
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('copy', e => e.preventDefault());
    document.addEventListener('keydown', e => {
        if (e.ctrlKey && ['c','v','u','a','s'].includes(e.key.toLowerCase())) {
            e.preventDefault();
        }
    });
    // Detect tab switch
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            fetch(SITE_URL + '/student/log_event.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({event: 'tab_switch', attempt_id: window.attemptId})
            });
            showToast('⚠️ Tab switching detected!', 'danger');
        }
    });
}

// Confirm before leaving exam
function enableLeaveWarning() {
    window.addEventListener('beforeunload', e => {
        e.preventDefault();
        e.returnValue = '';
    });
}
