AUTH.guard(['candidate']);

const API_BASE = "http://127.0.0.1:8000/api";
const _currentUser = AUTH.user();
const SESSION = { userId: _currentUser?.id || _currentUser?.userId || null };

let questions = [];
let currentIndex = 0;
let answers = {};
let timeLeft = 45 * 60;
let timerId = null;
let currentAssessmentId = null;

async function safeFetch(path, defaultVal = []) {
    try {
        const token = localStorage.getItem('authToken');
        const res = await fetch(API_BASE + path, {
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            }
        });
        if (!res.ok) return defaultVal;
        const data = await res.json();
        return data;
    } catch (e) {
        console.error(`[API Error] ${path}:`, e);
        return defaultVal;
    }
}

function showPage(pageId, navElement = null) {
    document.querySelectorAll('main.page').forEach(p => p.classList.remove('active'));
    const target = document.getElementById(`page-${pageId}`);
    if (target) {
        target.classList.add('active');
        window.scrollTo(0, 0);
    }
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
    if (navElement) navElement.classList.add('active');

    const bc = document.getElementById('breadcrumb-text');
    if (bc) bc.textContent = pageId.charAt(0).toUpperCase() + pageId.slice(1);
}

async function loadJobs() {
    const jobsBox = document.getElementById('jobs-list');
    if (!jobsBox) return;

    jobsBox.innerHTML = '<div style="text-align:center;padding:40px;">Loading...</div>';

    const data = await safeFetch('/jobs', {});
    const allJobs = Array.isArray(data) ? data : (data.jobs || []);

    if (allJobs.length === 0) {
        jobsBox.innerHTML = '<div style="text-align:center;padding:40px;">No jobs found.</div>';
        return;
    }

    jobsBox.innerHTML = allJobs.map(j => {
        const title = j.job_title || j.title || j.job_post_title || j.position || j.name || "Job #" + j.id;

        const id = j.id || j.job_id;
        const company = j.company || 'Recruit AI';

        return `
        <div class="card" style="margin-bottom:12px;padding:18px 20px;display:flex;justify-content:space-between;align-items:center;border-radius:12px;box-shadow:0 2px 5px rgba(0,0,0,0.1);">
            <div>
                <h3 style="margin:0;font-size:16px;color:#1e293b;">${title}</h3>
                <p style="color:#64748b;margin:4px 0;font-size:13px;">${company}</p>
            </div>
            <button class="btn btn-primary" onclick="openApplyModal('${id}','${title.replace(/'/g, "\\'")}')">Apply Now</button>
        </div>`;
    }).join('');
}
function closeApplyModal() {
    const modal = document.getElementById('apply-modal');
    if (modal) modal.style.display = 'none';
}

async function submitApplication() {
    const btn = document.querySelector('#apply-modal .btn-primary');
    const fileInput = document.getElementById('cv-file');
    const jobId = document.getElementById('modal-job-id').value;

    if (!fileInput?.files[0]) return alert('Please upload your CV first!');
    if (!jobId) return alert('Job ID is missing. Cannot apply.');

    if (btn) { btn.disabled = true; btn.textContent = 'Uploading...'; }

    const formData = new FormData();
    formData.append('job_post_id', jobId);
    formData.append('job_requisition_id', jobId);
    formData.append('cv', fileInput.files[0]);

    try {
        const res = await fetch(`${API_BASE}/submit-application`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('authToken'),
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await res.json();

        if (res.ok) {
            alert('✅ Application sent successfully!');
            closeApplyModal();
            await init();
        } else {
            const errorMessage = data.errors
                ? Object.values(data.errors).flat().join('\n')
                : (data.message || 'Unknown server error.');
            alert(`❌ Submission failed: ${errorMessage}`);
        }
    } catch (e) {
        alert('❌ Network error during upload. Is your backend server running?');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Submit Application'; }
    }
    if (res.ok) {
        alert('✅ Application sent successfully!');
        closeApplyModal();
        await refreshDashboard();
    }
}

async function loadMonitorProgress() {
    const list = document.getElementById('progress-list');
    if (!list) return;

    const data = await safeFetch('/my-applications', []);
    const apps = Array.isArray(data) ? data : (data.applications || []);

    if (apps.length === 0) {
        list.innerHTML = '<div style="padding:20px;text-align:center;">No applications yet.</div>';
        return;
    }

    list.innerHTML = apps.map(app => `
        <div class="card mb-3" style="padding:15px; display:flex; justify-content:space-between; align-items:center; border-left:4px solid #2563eb;">
            <div><strong>Position ID: ${app.job_requisition_id || app.id}</strong><br><small>Status: ${app.status}</small></div>
            <button class="btn btn-sm btn-primary" onclick="selectJobForExam('${app.job_requisition_id || app.id}')">Take Exam</button>
        </div>`).join('');
}

function selectJobForExam(jobId) {
    localStorage.setItem('currentApplyingJobId', jobId);
    showPage('assessment');
}


function renderQuestion() {
    const container = document.getElementById('question-display-area');
    const q = questions[currentIndex];

    if (!container || !q) return;

    container.innerHTML = `
        <div style="background:#fff; padding:20px; border-radius:10px;">
            <h4 style="color:#1e293b;">Question ${currentIndex + 1}:</h4>
            <p style="font-size:18px; margin:15px 0;">${q.content || q.question_text}</p>
            <textarea id="q-text" class="form-control" style="width:100%; height:150px; padding:15px;" 
                      placeholder="Type your answer here..." 
                      oninput="saveTempAnswer(${q.id})">${answers[q.id] || ''}</textarea>
        </div>
    `;
    updateUI();
}

function saveTempAnswer(qId) {
    answers[qId] = document.getElementById('q-text').value;
}

function nextQuestion() {
    if (currentIndex < questions.length - 1) { currentIndex++; renderQuestion(); }
}

function prevQuestion() {
    if (currentIndex > 0) { currentIndex--; renderQuestion(); }
}

function startTimer() {
    if (timerId) clearInterval(timerId);
    timerId = setInterval(() => {
        let mins = Math.floor(timeLeft / 60);
        let secs = timeLeft % 60;
        const el = document.getElementById('asm-timer');
        if (el) el.innerText = `⏱️ ${mins}:${secs < 10 ? '0' : ''}${secs}`;
        if (timeLeft <= 0) { clearInterval(timerId); submitAssessment(); }
        timeLeft--;
    }, 1000);
}
async function startExam() {
    const jobId = localStorage.getItem('currentApplyingJobId');
    if (!jobId) return alert("Select job first!");

    const activeBtn = document.querySelector('.diff-btn.active');
    const difficulty = activeBtn ? activeBtn.innerText.toLowerCase() : 'medium';

    try {
        const response = await fetch(`${API_BASE}/questions?difficulty=${difficulty}&job_id=${jobId}`, {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('authToken')}`, 'Accept': 'application/json' }
        });
        const data = await response.json();

        if (data && (data.questions || Array.isArray(data))) {
            questions = Array.isArray(data) ? data : data.questions;
            currentAssessmentId = data.assessment_id || data.id;
            localStorage.setItem('active_assessment_id', currentAssessmentId);

            document.getElementById('question-display-intro').style.display = 'none';
            document.getElementById('question-display-area').style.display = 'block';

            currentIndex = 0;
            renderQuestion();
            startTimer();

            document.addEventListener('visibilitychange', tabSpy);
            window.addEventListener('blur', focusSpy);

            console.log(" Proctoring Active.");
        }
    } catch (e) {
        alert("❌ Error loading exam.");
    }
}

async function submitAssessment() {
    const btn = document.getElementById('submit-asm-btn');

    const finalId = currentAssessmentId || localStorage.getItem('active_assessment_id');

    if (!finalId) {
        return alert("❌ Error: No active session found. Please restart the exam.");
    }

    if (btn) { btn.disabled = true; btn.textContent = "Submitting..."; }

    try {
        const res = await fetch(`${API_BASE}/proctoring/submit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                assessment_id: finalId,
                answers: answers,
                job_id: localStorage.getItem('currentApplyingJobId')
            })
        });

        if (res.ok) {
            alert("✅ Assessment submitted successfully!");
            localStorage.removeItem('active_assessment_id');
            window.location.reload();
        } else {
            const errorData = await res.json();
            alert("❌ Submission failed: " + (errorData.message || "Server Error"));
        }
    } catch (e) {
        alert("❌ Network Error.");
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = "Submit Assessment"; }
    }
}

function requestExtension() {
    const p = document.getElementById('extension-panel');
    if (p) p.style.display = 'block';
}

function submitExtensionRequest(mins) {
    timeLeft += (mins * 60);
    alert(`Added ${mins} minutes to your exam!`);
    const p = document.getElementById('extension-panel');
    if (p) p.style.display = 'none';
}

function updateUI() {
    const cur = document.getElementById('q-current'), tot = document.getElementById('q-total');
    if (cur) cur.innerText = currentIndex + 1;
    if (tot) tot.innerText = questions.length;
    const fill = document.getElementById('asm-progress-fill');
    if (fill && questions.length > 0) fill.style.width = ((currentIndex + 1) / questions.length * 100) + '%';
}

async function refreshDashboard() {
    const data = await safeFetch(`/candidate/dashboard?candidateId=${SESSION.userId}`, {});
    const stats = data.stats || {};

    const map = {
        'stat-applied': stats.applied || 0,
        'stat-interviews': stats.interviews || 0,
        'stat-assessments': stats.assessments || 0
    };

    for (const [id, val] of Object.entries(map)) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    updateBadges(stats);
    updateProgressBar(stats);
}


function updateBadges(stats) {
    console.log("البيانات اللي واصلة للعدادات:", stats);

    const badges = {
        'badge-jobs': stats.applied_count || stats.applied || 0,
        'badge-interviews': stats.interviews_count || stats.interviews || 0
    };

    for (const [id, val] of Object.entries(badges)) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = val;
            console.log(`تم تحديث ${id} للقيمة: ${val}`);
        }
    }
}
async function init() {
    const u = AUTH.user();
    if (u) {
        if (document.getElementById('user-name')) document.getElementById('user-name').textContent = u.name;
        if (document.getElementById('profile-name-big')) document.getElementById('profile-name-big').textContent = u.name;
        if (document.getElementById('profile-email-big')) document.getElementById('profile-email-big').textContent = u.email;

        await Promise.allSettled([
            loadJobs(),
            loadMonitorProgress(),
            refreshDashboard(),
            loadInterviews(),
            loadOffers(),
            updateNotifications(),
            loadFeedback(),
            loadOnboarding(),
            loadUserProfile(),
        ]);

        setTimeout(() => {
            refreshOffersOnly();
        }, 1000);
    }
}

document.addEventListener('DOMContentLoaded', init);
async function loadInterviews() {
    const mainList = document.getElementById('interview-list');
    const dashboardList = document.getElementById('dashboard-interviews-list');
    if (!mainList && !dashboardList) return;

    try {
        const response = await safeFetch('/interviews');
        const interviews = response.interviews || (Array.isArray(response) ? response : []);

        const html = interviews.length > 0 ? interviews.map(itv => `
            <div style="margin-bottom:12px; padding:12px; border-left:4px solid #2563eb; background:#f8fafc; border-radius:0 8px 8px 0;">
                <div style="font-weight:600; color:#1e293b;">${itv.job_title || 'Position'}</div>
                <div style="font-size:12px; color:#64748b;">📅 ${itv.interview_date || 'TBD'}</div>
            </div>
        `).join('') : '<p style="text-align:center; color:#94a3b8;">No upcoming interviews.</p>';

        if (mainList) mainList.innerHTML = html;
        if (dashboardList) dashboardList.innerHTML = html;

    } catch (error) {
        console.error("Critical Error:", error);
    }
}

document.addEventListener('DOMContentLoaded', loadInterviews);

loadInterviews();
async function loadFeedback() {
    try {
        const u = AUTH.user();
        const res = await safeFetch(`/candidate-feedback?candidateId=${u.userId}`);

        console.log("Feedback Data Arrived:", res);


        const barsContainer = document.getElementById('competency-bars');
        if (barsContainer) {
            barsContainer.innerHTML = res.scores.length > 0 ? res.scores.map(s => `
                <div style="margin-bottom:15px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                        <span style="font-weight:600;">${s.skill_name}</span>
                        <span style="color:#2563eb;">${s.score}%</span>
                    </div>
                    <div style="background:#e2e8f0; height:8px; border-radius:10px; overflow:hidden;">
                        <div style="background:#2563eb; width:${s.score}%; height:100%;"></div>
                    </div>
                </div>
            `).join('') : '<p>No scores evaluated yet.</p>';
        }

        const gapContainer = document.getElementById('gap-list');
        if (gapContainer) {
            gapContainer.innerHTML = res.gaps.length > 0 ? res.gaps.map(g => `
                <div style="background:#fff7ed; border:1px solid #ffedd5; padding:12px; border-radius:8px; margin-bottom:10px;">
                    <span style="color:#9a3412; font-weight:500;">⚠️ ${g.skill_name}</span>
                </div>
            `).join('') : '<p>No gaps identified.</p>';
        }

        const commentsContainer = document.getElementById('interviewer-comments');
        if (commentsContainer) {
            commentsContainer.innerHTML = res.comments.length > 0 ? res.comments.map(c => `
                <div style="border-left:4px solid #2563eb; padding-left:15px; margin-bottom:20px; background:#f8fafc; padding:15px; border-radius:0 8px 8px 0;">
                    <div style="font-weight:700; color:#1e293b;">${c.interviewer_name}</div>
                    <p style="color:#64748b; font-style:italic; margin-top:8px;">"${c.comment}"</p>
                </div>
            `).join('') : '<p>No interviewer comments yet.</p>';
        }

    } catch (error) {
        console.error("Feedback loading failed:", error);
    }
}
async function updateNotifications() {
    const dashboardBox = document.getElementById('dashboard-notes');
    const mainBox = document.getElementById('main-notes-list');
    const badge = document.getElementById('badge-notifs');

    try {
        const u = AUTH.user();
        const res = await safeFetch(`/notifications?candidateId=${u.userId}`);
        const notes = res.notifications || [];

        if (notes.length === 0) {
            const empty = '<div style="text-align:center; padding:40px; color:#94a3b8;">No notifications yet. ✨</div>';
            if (dashboardBox) dashboardBox.innerHTML = empty;
            if (mainBox) mainBox.innerHTML = empty;
            return;
        }

        const html = notes.map(n => {
            let icon = '🔔', bgColor = '#ebf5ff', iconColor = '#3b82f6';
            if (n.type === 'OFFER') { icon = '🎉'; bgColor = '#f0fdf4'; iconColor = '#10b981'; }
            if (n.type === 'INTERVIEW') { icon = '📅'; bgColor = '#fffbeb'; iconColor = '#f59e0b'; }
            if (n.type === 'SYSTEM') { icon = '🛡️'; bgColor = '#fef2f2'; iconColor = '#ef4444'; }

            return `
                <div class="notif-item">
                    <div class="notif-icon-box" style="background-color: ${bgColor}; color: ${iconColor};">
                        ${icon}
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:700; color:#1e293b; font-size:14px; margin-bottom:3px;">${n.message}</div>
                        <div style="font-size:11px; color:#94a3b8;">${new Date(n.created_at).toLocaleString('en-GB')}</div>
                    </div>
                </div>
            `;
        }).join('');

        if (dashboardBox) dashboardBox.innerHTML = html;
        if (mainBox) mainBox.innerHTML = html;

        if (badge) {
            badge.textContent = notes.length;
            badge.style.display = 'block';
        }
    } catch (e) { console.error("Error updating notifications:", e); }
}
async function loadOffers() {
    const list = document.getElementById('offer-list');
    if (!list) return;

    try {
        const response = await safeFetch('/offers');
        const offers = response.offers || [];

        if (offers.length === 0) {
            list.innerHTML = `<p style="text-align:center; padding:20px;">No offer letters found yet.</p>`;
            return;
        }

        list.innerHTML = offers.map(off => `
            <div class="card" style="margin-bottom:15px; border-left:5px solid #10b981; background:white; padding:15px; border-radius:8px;">
                <h3 style="font-size:16px; color:#1e293b;">${off.job_title} - Offer Letter</h3>
                <p style="margin:5px 0; color:#64748b;">Status: <strong style="color:#10b981;">${off.status}</strong></p>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                    <span style="font-weight:600; color:#1e293b;">Salary: ${off.salary}</span>
                    <button class="btn btn-primary" style="background:#10b981; border:none;">Download PDF</button>
                </div>
            </div>
        `).join('');
    } catch (e) {
        console.error("Error loading offers:", e);
    }
}
async function refreshOffersOnly() {
    try {
        const u = AUTH.user();
        if (!u || (!u.userId && !u.id)) {
            console.error("User ID missing in SESSION!");
            return;
        }

        const id = u.userId || u.id;
        console.log("Fetching offers for ID:", id);

        const res = await safeFetch(`/total-offers?candidateId=${id}`);
        console.log("API Response for Offers:", res);

        const count = res.total || 0;

        const dashboardOffers = document.getElementById('stat-offers');
        if (dashboardOffers) dashboardOffers.textContent = count;

        const sidebarBadge = document.getElementById('badge-offer');
        if (sidebarBadge) sidebarBadge.textContent = count;

        const checklistContainer = document.getElementById('pre-onboarding-checklist');
        if (checklistContainer) {
            if (count > 0) {
                console.log("Offers found, loading onboarding tasks...");
                await loadOnboarding();
            } else {
                checklistContainer.innerHTML = `
                    <div style="text-align:center; padding:20px; color:#64748b;">
                        <p>No pre-onboarding tasks assigned yet.</p>
                    </div>`;
            }
        }

    } catch (e) {
        console.error("Offers Update Failed:", e);
    }
}
async function loadOnboarding() {
    const listPage = document.getElementById('onboarding-list');
    const dashboardPreview = document.getElementById('dashboard-onboarding-preview');
    if (!listPage && !dashboardPreview) return;

    try {
        const u = AUTH.user();
        const id = u.userId || u.id;

        const res = await safeFetch(`/onboarding-tasks?candidateId=${id}`);
        const tasks = res.tasks || [];

        const completedCount = tasks.filter(t => t.status === 'Completed').length;
        const totalCount = tasks.length;
        const pct = totalCount > 0 ? Math.round((completedCount / totalCount) * 100) : 0;

        if (tasks.length === 0) {
            const emptyMsg = '<p class="text-muted text-center" style="padding:20px;">No tasks assigned yet.</p>';
            if (listPage) listPage.innerHTML = emptyMsg;
            if (dashboardPreview) dashboardPreview.innerHTML = emptyMsg;
            return;
        }

        const tasksHtml = tasks.map(task => `
            <div class="onboarding-card" 
                 onclick="toggleTaskStatus(${task.id}, '${task.status}')"
                 style="display:flex; align-items:center; gap:15px; padding:12px; border: 1px solid ${task.status === 'Completed' ? '#10b981' : '#e2e8f0'}; border-radius:12px; cursor:pointer; background: white; margin-bottom:10px;">
                <div style="width:20px; height:20px; border-radius:5px; border:2px solid ${task.status === 'Completed' ? '#10b981' : '#cbd5e1'}; background:${task.status === 'Completed' ? '#10b981' : 'transparent'}; display:flex; align-items:center; justify-content:center; color:white; font-size:12px;">
                    ${task.status === 'Completed' ? '✓' : ''}
                </div>
                <div style="flex:1; font-size:14px; color:#1e293b; ${task.status === 'Completed' ? 'text-decoration:line-through; color:#94a3b8;' : ''}">
                    ${task.task_name}
                </div>
            </div>
        `).join('');

        if (dashboardPreview) {
            dashboardPreview.innerHTML = tasksHtml;
        }

        if (listPage) {
            listPage.innerHTML = `<h3>Progress: ${pct}%</h3>` + tasksHtml;
        }

    } catch (error) {
        console.error("Failed to load onboarding:", error);
        if (dashboardPreview) dashboardPreview.innerHTML = "Error loading tasks.";
    }
}
async function toggleTaskStatus(taskId, currentStatus) {
    const newStatus = currentStatus === 'Completed' ? 'applied' : 'Completed';

    console.log("Updating database...");

    try {
        const response = await fetch(`${API_BASE}/update-onboarding-task`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ id: taskId, status: newStatus })
        });

        if (response.ok) {
            await loadOnboarding();
        }
    } catch (e) {
        alert("Connection lost. Could not update task.");
    }
}

async function reportViolation(type) {
    const assessmentId = localStorage.getItem('active_assessment_id');
    const token = localStorage.getItem('authToken');

    if (!assessmentId || !token) return;

    console.warn(`🚨 CAUGHT: ${type}`);

    try {
        const response = await fetch(`${API_BASE}/proctoring/violation`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({
                assessmentId: assessmentId,
                type: type
            })
        });

        if (response.ok) {
            alert("🚨 CRITICAL VIOLATION: Cheating detected! Your application has been FAILED.");
            window.location.href = "index.html";
        } else {
            const err = await response.json();
            console.error("Server rejected violation:", err.message);
        }
    } catch (e) {
        console.error("Network Error during report:", e);
    }
}
function tabSpy() {
    if (document.visibilityState === 'hidden') {
        reportViolation('Tab Switched / Minimized');
    }
}
function loadUserProfile() {
    const u = AUTH.user();
    if (!u) return;

    if (document.getElementById('profile-fullname')) document.getElementById('profile-fullname').value = u.name || "";
    if (document.getElementById('profile-email')) document.getElementById('profile-email').value = u.email || "";

    if (document.getElementById('profile-name-big')) document.getElementById('profile-name-big').textContent = u.name;
    if (document.getElementById('profile-email-big')) document.getElementById('profile-email-big').textContent = u.email;

    loadSkills();
    loadCredentials();
} function saveProfile() {
    const newName = document.getElementById('profile-fullname').value;
    const newPhone = document.getElementById('profile-phone').value;
    const newLocation = document.getElementById('profile-location').value;

    if (document.getElementById('profile-name-big')) document.getElementById('profile-name-big').textContent = newName;
    if (document.getElementById('user-name')) document.getElementById('user-name').textContent = newName;

    alert("✅ Profile updated successfully (Locally)!");
    console.log("New Profile Data:", { newName, newPhone, newLocation });
} let mySkills = ['Cybersecurity', 'PHP', 'JavaScript', 'Networking'];

function loadSkills() {
    const list = document.getElementById('skill-tag-list');
    if (!list) return;

    list.innerHTML = mySkills.map((skill, index) => `
        <div class="skill-tag" style="display:inline-flex; align-items:center; gap:8px; background:#ebf5ff; color:#2563eb; padding:5px 12px; border-radius:20px; font-size:12px; font-weight:600; margin:5px;">
            ${skill}
            <span onclick="removeSkill(${index})" style="cursor:pointer; color:#94a3b8;">×</span>
        </div>
    `).join('');
}

function addSkill() {
    const input = document.getElementById('new-skill-input');
    if (input.value.trim() !== "") {
        mySkills.push(input.value.trim());
        input.value = "";
        loadSkills();
    }
}

function removeSkill(index) {
    mySkills.splice(index, 1);
    loadSkills();
}

function loadCredentials() {
    const list = document.getElementById('credential-list');
    if (list) list.innerHTML = '<p style="color:#94a3b8; font-size:13px;">No credentials uploaded yet.</p>';
}

function focusSpy() {
    reportViolation('Window Focus Lost');
}
async function handleLogout() {
    try {
        const token = localStorage.getItem('authToken');

        await fetch(`${API_BASE}/logout`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });
    } catch (e) {
        console.log("Logged out from frontend only.");
    } finally {
        localStorage.removeItem('authToken');
        localStorage.removeItem('userData');
        localStorage.clear();

        alert("🚪 Logged out successfully!");
        window.location.href = "../";
    }
}
function updateProgressBar(stats) {
    let progress = 0;

    if ((stats.applied_count || stats.applied) > 0) progress += 25;
    if ((stats.assessments_count || stats.assessments) > 0) progress += 25;
    if ((stats.interviews_count || stats.interviews) > 0) progress += 25;
    if ((stats.offers_count || stats.offers) > 0) progress = 100;

    if (progress > 100) progress = 100;

    const bar = document.getElementById('sidebar-progress-fill');
    const text = document.getElementById('sidebar-progress-pct');

    if (bar) {
        bar.style.width = progress + '%';
    }
    if (text) {
        text.textContent = progress + '% complete';
    }
}

window.handleLogout = handleLogout;
document.addEventListener('DOMContentLoaded', init);

window.startExam = startExam;
window.loadInterviews = loadInterviews;
window.nextQuestion = nextQuestion;
window.prevQuestion = prevQuestion;
window.submitAssessment = submitAssessment;
window.requestExtension = requestExtension;
window.submitExtensionRequest = submitExtensionRequest;
window.showPage = showPage;
window.openApplyModal = openApplyModal;
window.closeApplyModal = closeApplyModal;
window.submitApplication = submitApplication;
window.selectJobForExam = selectJobForExam;
window.setDifficulty = (level, btn) => {
    document.querySelectorAll('.diff-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
};
function openApplyModal(jobId, jobTitle) {
    const modal = document.getElementById('apply-modal');
    const titleEl = document.getElementById('modal-job-title');
    const idInput = document.getElementById('modal-job-id');

    if (modal && titleEl && idInput) {
        titleEl.textContent = jobTitle;
        idInput.value = jobId;
        modal.style.display = 'block';
    } else {
        console.error("عناصر المودال مش موجودة في الـ HTML!");
    }
}