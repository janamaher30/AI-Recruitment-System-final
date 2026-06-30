AUTH.guard(['hr', 'hr_admin', 'admin']);

const API_BASE = 'http://127.0.0.1:8000/api';

const currentUser = AUTH.user();
if (currentUser) {
    const welcomeEl = document.querySelector('h4.fw-bold');
    if (welcomeEl) welcomeEl.textContent = `Welcome back, ${currentUser.name}!`;
}

document.querySelectorAll('[data-logout], .logout-link').forEach(el => {
    el.addEventListener('click', () => AUTH.logout());
});


async function loadNotifications() {
    console.log("تم إيقاف التنبيهات مؤقتاً لتشغيل الصفحة.");
    const countEl = document.getElementById('notif-count');
    if (countEl) countEl.textContent = '0';
    const panel = document.getElementById('notif-panel');
    if (panel) panel.innerHTML = '<div class="p-3 text-muted small">No new notifications</div>';
}

function openNotifications() {
    const panel = document.getElementById('notif-panel');
    if (panel) panel.classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', loadNotifications);
async function loadDashboardJobs() {
    try {
        const response = await fetch(`${API_BASE}/jobs`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Accept': 'application/json'
            }
        });

        const jobs = await response.json();
        const container = document.getElementById('jobs-list-container');

        if (!container) return;

        if (!jobs || jobs.length === 0) {
            container.innerHTML = '<p class="p-5 text-center text-muted">No active jobs found.</p>';
            return;
        }

        container.innerHTML = jobs.map(job => `
            <div class="job-item p-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-1">${job.title}</h6> 
                    <small class="text-muted">Remote • ${job.salary || 'Negotiable'}</small>
                </div>
                <div>
                    <span class="badge bg-light text-primary border me-3">Active</span>
                    <button class="btn btn-outline-primary btn-sm rounded-3 view-job-btn" data-id="${job.id}">
                        View Details
                    </button>              
                </div>
            </div>
        `).join('');

    } catch (error) {
        console.error('Error loading jobs:', error);
        document.getElementById('jobs-list-container').innerHTML = '<p class="p-5 text-center text-danger">Failed to load jobs.</p>';
    }
}
document.addEventListener('DOMContentLoaded', loadDashboardJobs);
async function loadStats() {
    try {
        const response = await fetch(`${API_BASE}/total-offers`);
        const data = await response.json();

        const candidatesEl = document.getElementById('total-candidates');
        if (candidatesEl) candidatesEl.textContent = data.total || 0;
    } catch (e) {
        console.log("Stats failed to load");
    }
}
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.view-job-btn');
    if (!btn) return;

    const jobId = btn.dataset.id;

    window.location.href = `/admin/jobs/${jobId}`;
});
document.addEventListener('DOMContentLoaded', loadStats);