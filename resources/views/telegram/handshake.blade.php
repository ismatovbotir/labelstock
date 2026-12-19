{{-- The web app opened straight on a seller page without a session yet (a "My Stock" button, an expired session): send
     Telegram's signed initData once (POST /tg/session), then reload. Outside Telegram it only says where to open it. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>LabelStock</title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<style>
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #15181b; color: #fff; font: 15px/1.45 system-ui, sans-serif; text-align: center; }
  .box { max-width: 320px; padding: 24px; }
  .spin { width: 28px; height: 28px; margin: 0 auto 14px; border: 3px solid #3a4046; border-top-color: #e8531b; border-radius: 50%; animation: s 1s linear infinite; }
  @keyframes s { to { transform: rotate(360deg); } }
  #out { display: none; color: #c9ced3; }
</style>
</head>
<body>
<div class="box">
  <div class="spin" id="spin"></div>
  <p id="out">{{ __('Open LabelStock from the bot in Telegram: press “My Stock” there.') }}</p>
</div>
<script>
  (function () {
    var tg = window.Telegram && window.Telegram.WebApp;
    function fail() { document.getElementById('spin').style.display = 'none'; document.getElementById('out').style.display = 'block'; }
    if (!tg || !tg.initData) { fail(); return; }
    tg.ready(); tg.expand();
    try { tg.setHeaderColor('#15181B'); } catch (e) {}
    fetch(@json(route('tg.session')), { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
      body: JSON.stringify({ initData: tg.initData }) })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      // Only once: a second visit without a seller identity is a plain 403, never a loop.
      .then(function (d) { if (d.role === 'seller') { location.replace(@json($target)); } else { location.replace(@json(route('tg.home'))); } })
      .catch(fail);
  })();
</script>
</body>
</html>
