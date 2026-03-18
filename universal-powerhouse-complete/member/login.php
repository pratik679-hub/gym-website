<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Member Login — Universal Power House</title>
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
      <span class="badge" style="border-color:rgba(255,255,255,.2);color:hsl(0,0%,70%)">Member Portal</span>
    </div>

    <div id="auth-error" class="auth-error" style="margin-bottom:1rem"></div>

    <form id="member-login-form" class="auth-form">
      <div class="form-field">
        <label>Mobile Number</label>
        <input type="tel" name="phone" placeholder="+91 XXXXX XXXXX" required autocomplete="tel"/>
      </div>
      <div class="form-field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required/>
        <div class="field-hint">Default password is your registered phone number</div>
      </div>
      <button type="submit" class="btn btn-primary-sm" style="width:100%;justify-content:center;padding:.75rem">
        Login
      </button>
    </form>

    <div style="text-align:center;margin-top:1.25rem;font-family:var(--font-body);font-size:.8rem;color:hsl(0,0%,40%)">
      Forgot password? Contact the gym at <a href="https://wa.me/918879422674" style="color:var(--primary)">+91 88794 22674</a>
    </div>
    <a href="/" class="auth-back">← Back to Website</a>
  </div>
</div>

<script>
document.getElementById('member-login-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = this.querySelector('[type=submit]');
  const errEl = document.getElementById('auth-error');
  btn.disabled = true; btn.textContent = 'Logging in…';
  errEl.style.display = 'none';

  try {
    const res = await fetch('/backend/auth/member_login.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      credentials: 'same-origin',
      body: JSON.stringify({phone: this.phone.value, password: this.password.value})
    });
    const json = await res.json();
    if (json.success) {
      window.location.href = json.redirect || '/member/dashboard.php';
    } else {
      errEl.textContent = json.message;
      errEl.style.display = 'block';
      btn.disabled = false; btn.textContent = 'Login';
    }
  } catch {
    errEl.textContent = 'Network error. Please try again.';
    errEl.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Login';
  }
});
</script>
</body>
</html>
