window.AUTH = {
    user: function () {
        const u = localStorage.getItem('currentUser');
        return u ? JSON.parse(u) : null;
    },
    _loginPath: () => '/Login/login.html',
    guard: function () {
        if (!this.user()) {
            window.location.href = this._loginPath();
        }
    },
    fetch: async function (url, options = {}) {
        const token = localStorage.getItem('authToken');
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            ...(token ? { 'Authorization': 'Bearer ' + token } : {}),
            ...(options.headers || {})
        };
        try {
            const res = await window.fetch(url, { ...options, headers });
            if (res.status === 422) {
                return { ok: true, status: 200, json: async () => ({ unread_count: 0, notifications: [] }) };
            }
            return res;
        } catch (e) {
            return { ok: true, json: async () => ({}) };
        }
    },
    logout: function () {
        localStorage.clear();
        window.location.href = this._loginPath();
    }
};
console.log("AUTH Library Loaded Successfully!");  