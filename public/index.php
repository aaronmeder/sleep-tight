<?php
declare(strict_types=1);
require __DIR__ . '/../lib/app.php';

$setup = needs_setup();
$authed = !$setup && is_authed();
if ($authed) refresh_session();
$v = fn(string $f) => $f . '?v=' . filemtime(__DIR__ . '/' . $f);
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#14111a">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<title>Sleep Tight</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/icon-180.png">
<link rel="stylesheet" href="<?= $v('assets/app.css') ?>">
</head>
<body>
<?= icon_sprite() ?>

<?php if (!$authed): ?>
<main class="auth">
  <form id="auth" data-mode="<?= $setup ? 'setup' : 'login' ?>" class="card">
    <h1>Sleep Tight</h1>
    <p class="muted"><?= $setup ? 'First run: choose a username and a password (min. 8 characters).' : 'Log in to continue.' ?></p>
    <input type="text" id="user" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false"
           placeholder="Username" aria-label="Username" maxlength="50" required autofocus
           value="<?= $setup ? htmlspecialchars(setting('username') ?? '') : '' ?>">
    <input type="password" id="pw" name="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" placeholder="Password" aria-label="Password" required>
    <button class="primary"><?= $setup ? 'Set password' : 'Log in' ?></button>
    <p class="error" id="authErr" role="alert"></p>
  </form>
</main>
<?php else: ?>

<main id="view-log" hidden>
  <header class="week">
    <label class="datebtn">
      <span id="dateTitle"></span>
      <small id="dateSub"></small>
      <input type="date" id="datePick" aria-label="Pick date">
    </label>
    <div class="week-row">
      <button id="prev" class="icon" aria-label="Previous week">‹</button>
      <div class="week-days" id="week"></div>
      <button id="next" class="icon" aria-label="Next week">›</button>
    </div>
  </header>

  <div id="logBody">
  <section class="card">
    <div class="row">
      <h2>Sleep</h2>
      <output class="big" id="hoursOut"></output>
    </div>
    <div class="slide">
      <button class="step" data-step="hours" data-d="-0.25" aria-label="15 minutes less">−</button>
      <input type="range" id="hours" min="0" max="14" step="0.25" aria-label="Hours of sleep">
      <button class="step" data-step="hours" data-d="0.25" aria-label="15 minutes more">+</button>
    </div>
  </section>

  <section class="card">
    <div class="row">
      <h2>Quality <span id="qualityWord"></span></h2>
      <output class="big" id="qualityOut"></output>
    </div>
    <div class="slide">
      <button class="step" data-step="quality" data-d="-5" aria-label="5 percent less">−</button>
      <input type="range" id="quality" min="1" max="100" step="1" aria-label="Perceived sleep quality">
      <button class="step" data-step="quality" data-d="5" aria-label="5 percent more">+</button>
    </div>
  </section>

  <section class="card">
    <div class="row">
      <h2>Breaks</h2>
      <div class="counter">
        <button class="step" data-step="breaks" data-d="-1" aria-label="One break less">−</button>
        <output class="big" id="breaksOut"></output>
        <button class="step" data-step="breaks" data-d="1" aria-label="One break more">+</button>
      </div>
    </div>
  </section>

  <section class="card" id="concernsBox" hidden>
    <h2>Main concerns</h2><div class="chips" data-group="concerns"></div>
  </section>

  <section class="card">
    <h2>Clothing</h2><div class="chips connected" data-group="clothing"></div>
    <h2>Day before</h2><div class="chips" data-group="day"></div>
    <h2>Evening before</h2><div class="chips" data-group="evening"></div>
    <h2>Specifics</h2><div class="chips" data-group="specifics"></div>
  </section>

  <section class="card acts-card">
    <div class="row">
      <h2>Activities <small id="actsDay"></small></h2>
      <button class="link" data-edit-acts>Edit</button>
    </div>
    <div id="acts"></div>
  </section>

  <section class="field">
    <textarea id="note" rows="2" maxlength="2000" placeholder=" "></textarea>
    <label for="note">Note</label>
  </section>

  <button id="del" class="link danger" hidden>Delete this night</button>
  </div>
</main>

<main id="view-stats">
  <header class="datebar">
    <button class="icon" id="statsBack" aria-label="Back to sleep stats" hidden>‹</button>
    <h1 id="statsTitle">Stats</h1>
    <button class="icon" id="statsMore" aria-haspopup="dialog" aria-label="More stats"><svg class="ic"><use href="#i-dots-three"/></svg></button>
  </header>

  <div class="group" id="statsSleep">
  <section class="tiles" id="tiles"></section>

  <section class="card daysbox" id="daysBox" aria-label="Logged days, tap a day to log or edit it">
    <div class="days" id="days"></div>
    <div class="cal" id="cal" hidden></div>
  </section>

  <section class="card">
    <div class="row">
      <h2>Nights</h2>
      <div class="seg" id="range">
        <button data-n="14">14d</button><button data-n="30">30d</button><button data-n="90">90d</button>
      </div>
    </div>
    <div class="readout" id="readout"></div>
    <div id="chart"></div>
  </section>

  <section class="card">
    <h2>Influences</h2>
    <p class="muted small">Average quality on nights with a tag vs. nights without it, in points.</p>
    <div id="impact"></div>
  </section>
  </div>

  <div class="group" id="statsAct" hidden>
  <section class="tiles" id="actTiles"></section>
  <button class="item tonal" id="logToday"><svg class="ic"><use href="#i-plus"/></svg><span></span></button>
  <section class="card" id="actBox">
    <div id="actCal"></div>
    <p class="legend"><span><i class="k1"></i>Once</span><span><i class="k2"></i>More than once</span><span>Tap a day to log or change it</span></p>
  </section>
  </div>
</main>

<button id="save" class="fab" hidden><svg class="ic"><use href="#i-floppy-disk"/></svg><span id="saveLabel">Save</span></button>

<nav class="tabs" aria-label="Main">
  <div class="tabs-in">
    <button data-view="log"><span class="pill"><svg class="ic"><use href="#i-bed"/></svg></span>Log</button>
    <button data-view="stats" class="on"><span class="pill"><svg class="ic"><use href="#i-chart-bar"/></svg></span>Stats</button>
    <button id="openMenu" aria-haspopup="dialog"><span class="pill"><svg class="ic"><use href="#i-dots-three"/></svg></span>More</button>
  </div>
</nav>

<dialog id="menu" class="sheet" aria-label="More">
  <a class="item" href="api.php?a=export">Export CSV</a>
  <button class="item" data-edit-acts>Activities</button>
  <button class="item" id="openSettings">Settings</button>
  <button class="item" id="logout">Log out</button>
</dialog>

<dialog id="statsMenu" class="sheet" aria-label="Stats views"></dialog>

<dialog id="actsEdit" class="sheet" aria-labelledby="actsTitle">
  <h1 id="actsTitle">Activities</h1>
  <p class="muted small">Habits you log per day, each with its own month view under Stats. One that may affect your sleep can also sit on the sleep screen, next to the day and evening tags.</p>
  <div id="actsList"></div>
  <button class="item" id="actAdd"><svg class="ic"><use href="#i-plus"/></svg>Add activity</button>
  <button class="primary" id="actsSave">Done</button>
</dialog>

<dialog id="dayLog" class="sheet" aria-labelledby="dayLogTitle">
  <h1 id="dayLogTitle"></h1>
  <div id="dayLogBody"></div>
  <button class="item" data-close>Done</button>
</dialog>

<dialog id="settings" class="sheet" aria-labelledby="settingsTitle">
  <h1 id="settingsTitle">Settings</h1>
  <h2>Sync token</h2>
  <p class="muted small">Lets <code>bin/sync</code> and <code>bin/migrate --remote</code> reach this site. Keep it private.</p>
  <code id="token" class="secret"></code>
  <button class="item" id="copyToken">Copy token</button>
  <button class="item" data-close>Close</button>
</dialog>
<?php endif ?>

<script>
window.TAGS = <?= json_encode(TAGS) ?>; window.ICONS = <?= json_encode(ICONS) ?>;
window.PARTS = <?= json_encode(ACTIVITY_PARTS) ?>;
<?php if ($authed): ?>
window.ACTIVITIES = <?= json_encode(activities(), JSON_HEX_TAG) ?>; window.ICON_CHOICES = <?= json_encode(icon_choices()) ?>;
<?php endif ?>
</script>
<script src="<?= $v('assets/app.js') ?>"></script>
</body>
</html>
