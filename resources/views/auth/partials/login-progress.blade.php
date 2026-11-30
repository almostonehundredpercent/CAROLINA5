<div class="login-progress-overlay" data-login-overlay hidden role="status" aria-live="polite">
<section class="login-progress-card"><h2>Signing you in</h2><p>Checking your account securely…</p>
<ol><li class="is-done">Sign-in details submitted</li><li class="is-active">Authenticating account<span class="login-progress-dots" aria-hidden="true">…</span></li><li>Open your workspace</li></ol>
<p data-login-wait>Keep this page open while we verify your account.</p>
</section></div>
<style>
.login-progress-overlay[hidden]{display:none}
.login-progress-overlay{position:fixed;inset:0;z-index:10000;display:grid;place-items:center;padding:20px;background:#21170eb3;backdrop-filter:blur(6px)}
.login-progress-card{box-sizing:border-box;width:min(100%,400px);padding:28px;border-radius:18px;background:#fffaf3;color:#30241b;box-shadow:0 20px 60px #0004}
.login-progress-card h2{margin:0 0 8px;font:750 1.6rem/1.25 inherit}
.login-progress-card p{font-size:.9rem;line-height:1.5}
.login-progress-card ol{list-style:none;padding:0;margin:24px 0;display:grid;gap:16px}
.login-progress-card li{display:flex;align-items:center;gap:10px;opacity:.5;font-weight:650}
.login-progress-card li::before{content:"";width:17px;height:17px;border:2px solid #b8a18a;border-radius:5px;flex:none}
.login-progress-card .is-done,.login-progress-card .is-active{opacity:1}
.login-progress-card .is-done::before{background:#307044;border-color:#307044}
.login-progress-card .is-active::before{border-color:#b9650b;animation:login-pulse 1.2s ease-in-out infinite}
html.dark-mode .login-progress-card{background:#2c2018;color:#fff1e1}
@keyframes login-pulse{50%{background:#c9790055}}
@media(prefers-reduced-motion:reduce){.login-progress-card .is-active::before{animation:none}}
</style>
<script>
(() => {
const form=document.querySelector('[data-login-progress]'),overlay=document.querySelector('[data-login-overlay]');
let timeout;
form.addEventListener('submit',event=>{
 if(event.defaultPrevented||!form.checkValidity())return;
 overlay.hidden=false;
 timeout=setTimeout(()=>{overlay.querySelector('[data-login-wait]').textContent='The server is taking longer than usual. Please wait for the sign-in result.';},12000);
});
window.addEventListener('pageshow',()=>{overlay.hidden=true;clearTimeout(timeout);});
})();
</script>
