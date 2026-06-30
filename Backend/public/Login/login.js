const togglePassword = document.querySelector('#togglePassword');
const password = document.getElementById('password');
const API_BASE = 'http://127.0.0.1:8000/api';

togglePassword.addEventListener('click', function () {
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);
    const icon = this.querySelector('i');
    icon.classList.toggle('bi-eye');
    icon.classList.toggle('bi-eye-slash');
});

document.getElementById('loginForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const form = e.target;
    const email = document.getElementById('email').value;
    const pass = document.getElementById('password').value;
    const role = document.getElementById('userRole').value;
    const loginBtn = form.querySelector('button[type="submit"]');

    if (!form.checkValidity()) {
        e.stopPropagation();
        form.classList.add('was-validated');
        return;
    }

    const loginData = {
        email: email,
        password: pass,
        role: role
    };

    loginBtn.disabled = true;
    loginBtn.textContent = 'Signing in...';

    fetch(API_BASE + '/auth/login', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(loginData)
    })
        .then(async (res) => {
            const payload = await res.json();
            if (!res.ok) throw new Error(payload.message || 'Login failed');

            localStorage.setItem('authToken', payload.token);
            localStorage.setItem('currentUser', JSON.stringify(payload.user));

            const roleFromDB = payload.user.role;
            console.log("DEBUG: The exact role string is: '" + roleFromDB + "'");

            const cleanRole = roleFromDB.trim().toLowerCase();
            console.log("DEBUG: Cleaned role is: '" + cleanRole + "'");

            if (cleanRole === 'candidate') {
                console.log("Match found! Going to Candidate...");
                window.location.href = '../Candidate/index.html';
            } else if (cleanRole === 'hr' || cleanRole === 'admin' || cleanRole === 'hr_admin') {
                console.log("Match found! Going to HR...");
                window.location.href = '../HR/Dashboard/dashboard.html';
            } else if (cleanRole === 'interviewer') {
                console.log("Match found! Going to Interviewer...");
                window.location.href = '../Interviewer/index.html';
            } else {
                console.error("NO MATCH! You are here because role is: " + cleanRole);
                alert("Your role is [" + cleanRole + "], and I don't know where to send you!");
                window.location.href = '../Login/login.html';
            }
        })
        .catch((err) => {
            alert(err.message || 'Login failed. Please try again.');
        })
        .finally(() => {
            loginBtn.disabled = false;
            loginBtn.textContent = 'Sign in';
        });
})