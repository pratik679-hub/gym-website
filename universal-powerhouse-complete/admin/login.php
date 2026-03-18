<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Login — Universal Power House</title>
<meta name="robots" content="noindex, nofollow"/>
<link rel="stylesheet" href="/assets/css/style.css"/>
<link rel="stylesheet" href="/assets/css/admin.css"/>
</head>
<body>
<div class="auth-page">
  <div class="glass-card auth-card">
    <div class="auth-logo">
      <span class="line1">UNIVERSAL</span>
      <span class="line2">POWER HOUSE</span>
      <span class="badge">Admin Panel</span>
    </div>

    <div id="auth-error" class="auth-error" style="margin-bottom:1rem"></div>

    <form id="admin-login-form" class="auth-form">
      <div class="form-field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="admin@uphgym.com" required autocomplete="email"/>
      </div>
      <div class="form-field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password"/>
      </div>
      <button type="submit" class="btn btn-primary-sm" style="width:100%;justify-content:center;padding:.75rem">
        Sign In
      </button>
    </form>

    <a href="/" class="auth-back">← Back to Website</a>
  </div>
</div>

<script>
document.getElementById('admin-login-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = this.querySelector('[type=submit]');
  const errEl = document.getElementById('auth-error');
  btn.disabled = true; btn.textContent = 'Signing in…';
  errEl.style.display = 'none';

  const data = { email: this.email.value, password: this.password.value };
  try {
    const res = await fetch('/backend/auth/admin_login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(data)
    });
    const json = await res.json();
    if (json.success) {
      window.location.href = json.redirect || '/admin/dashboard.php';
    } else {
      errEl.textContent = json.message;
      errEl.style.display = 'block';
      btn.disabled = false; btn.textContent = 'Sign In';
    }
  } catch {
    errEl.textContent = 'Network error. Please try again.';
    errEl.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Sign In';
  }
});
</script>
</body>
</html>
