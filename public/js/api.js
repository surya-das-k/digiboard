/**
 * DigiAPI — thin fetch wrapper shared by dashboard.html and login.html.
 * Keeps the JWT in localStorage and centralizes error handling so pages
 * stay focused on rendering.
 */
const DigiAPI = (() => {
  const TOKEN_KEY = "digiboard_token";
  const EMAIL_KEY = "digiboard_email";

  function getToken() {
    return localStorage.getItem(TOKEN_KEY);
  }

  function setSession(token, email) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(EMAIL_KEY, email);
  }

  function clearSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(EMAIL_KEY);
  }

  function getEmail() {
    return localStorage.getItem(EMAIL_KEY);
  }

  async function request(path, options = {}) {
    const headers = options.headers || {};
    headers["Content-Type"] = "application/json";
    const token = getToken();
    if (token) headers["Authorization"] = `Bearer ${token}`;

    const res = await fetch(path, { ...options, headers });

    if (res.status === 401) {
      clearSession();
      if (!location.pathname.endsWith("login.html")) {
        window.location.href = "login.html";
      }
      throw new Error("Session expired. Please sign in again.");
    }

    let data = null;
    try {
      data = await res.json();
    } catch (_) {
      /* no body */
    }

    if (!res.ok) {
      throw new Error((data && data.error) || `Request failed (${res.status})`);
    }
    return data;
  }

  async function login(email, password) {
    const data = await request("/api/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });
    setSession(data.token, data.email);
    return data;
  }

  function logout() {
    clearSession();
    window.location.href = "login.html";
  }

  const notices = {
    list: (activeOnly = false) =>
      request(`/api/notices${activeOnly ? "?active=true" : ""}`),
    create: (payload) =>
      request("/api/notices", { method: "POST", body: JSON.stringify(payload) }),
    update: (id, payload) =>
      request(`/api/notices/${id}`, { method: "PUT", body: JSON.stringify(payload) }),
    remove: (id) => request(`/api/notices/${id}`, { method: "DELETE" }),
    toggle: (id) => request(`/api/notices/${id}/toggle`, { method: "PATCH" }),
  };

  return { getToken, setSession, clearSession, getEmail, login, logout, notices, request };
})();
