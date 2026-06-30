const _API_BASE = "/admin/api";
let selectedInterviewId = null;


function updateInterviewDate() {
    const newDate = document.getElementById('rescheduleDate').value;
    const newTime = document.getElementById('rescheduleTime').value;

    if (!newDate || !newTime || !selectedInterviewId) {
        alert('Please select both date and time.');
        return;
    }

    AUTH.fetch(`${_API_BASE}/interviews/reschedule`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            interviewId: selectedInterviewId,
            date: newDate,
            time: newTime
        })
    })
        .then(async (res) => {
            if (!res) return;
            if (res.ok) {
                alert('Interview rescheduled successfully!');
                const modalEl = document.getElementById('rescheduleModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                location.reload();
            } else {
                const error = await res.json();
                throw new Error(error.message || 'Update failed');
            }
        })
        .catch(err => alert('Error: ' + err.message));
}

document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('interviewsTableBody');
    if (!tbody) {
        console.error("Element #interviewsTableBody not found!");
        return;
    }

    if (typeof AUTH !== 'undefined') {
        AUTH.guard(['hr', 'hr_admin', 'admin']);
    } else {
        console.error("AUTH library is missing!");
    }

    AUTH.fetch(`${_API_BASE}/interviews`)
        .then(async (res) => {
            if (!res) return;
            const payload = await res.json();
            const interviews = payload.interviews || [];

            if (interviews.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted">No upcoming interviews found.</td></tr>';
                return;
            }

            tbody.innerHTML = interviews.map(interview => {
                const id = interview.interviewId || interview.id;
                return `
                <tr data-interview-id="${id}">
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(interview.candidateName)}&background=random" 
                                 class="candidate-img me-3" style="width: 40px; height: 40px; border-radius: 50%;">
                            <div>
                                <div class="fw-bold text-dark">${interview.candidateName}</div>
                                <div class="x-small text-muted">${interview.role || 'Candidate'}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-soft-info text-info rounded-pill px-3">${interview.type || 'Technical'}</span></td>
                    <td class="fw-600">${interview.scheduled_at || 'TBD'}</td>
                    <td class="text-muted">${interview.interviewerName || 'Not Assigned'}</td>
                    <td><div class="ai-badge">${interview.score || '--'}</div></td>
                    <td><span class="status-pill status-interview">${interview.status}</span></td>
                    <td class="text-end pe-4">
                        <button class="btn btn-light btn-sm border reschedule-trigger" 
                                data-bs-toggle="modal" 
                                data-bs-target="#rescheduleModal" 
                                data-id="${id}">
                            <i class="bi bi-calendar-event text-primary"></i>
                        </button>
                    </td>
                </tr>`;
            }).join('');

            tbody.addEventListener('click', function (e) {
                const btn = e.target.closest('.reschedule-trigger');
                if (btn) {
                    selectedInterviewId = btn.getAttribute('data-id');
                }
            });
        })
        .catch(err => {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load data: ${err.message}</td></tr>`;
        });
});