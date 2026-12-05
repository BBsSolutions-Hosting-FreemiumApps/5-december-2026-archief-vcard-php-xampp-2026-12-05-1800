<?php
require __DIR__ . '/lib.php';

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* Bij een afgekeurde inzending stuurt save_card.php terug met ?fout= en
   de eerder ingevulde waarden in de sessie, zodat niemand alles opnieuw hoeft te typen. */
session_start();
$fout = isset($_SESSION['mf_fout']) ? (array) $_SESSION['mf_fout'] : array();
$oud  = isset($_SESSION['mf_oud']) ? (array) $_SESSION['mf_oud'] : array();
unset($_SESSION['mf_fout'], $_SESSION['mf_oud']);

function old($key, $default = '')
{
    global $oud;
    return isset($oud[$key]) ? $oud[$key] : $default;
}

$pakketten = packages();
$taal      = lang_current();
$token = bin2hex(random_bytes(16));
$_SESSION['mf_token'] = $token;
?>
<!DOCTYPE html>
<html lang="<?php echo e($taal); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo th('create.title'); ?> — MyFreemium</title>
<meta name="description" content="<?php echo th('create.lede'); ?>">
<meta name="theme-color" content="#0A0C10">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Bodoni+Moda:opsz,wght@6..96,600&display=swap">
<style>
:root{
  --accent:#39E09B;
  --accent-hi:#8df0c6;
  --accent-lo:#1f9c68;
  --ink:#0A0C10;
  --paper:#F1ECE3;
  --muted:#9AA0AA;
  --hair:rgba(255,255,255,.09);
  --field:rgba(0,0,0,.28);
  --danger:#FF8A8A;
  --font-ui:"Archivo",ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark;-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;min-height:100dvh;background:var(--ink);color:var(--paper);
  font-family:var(--font-ui);font-size:15px;line-height:1.6;
  padding:clamp(16px,4vw,48px) clamp(14px,4vw,24px);
  padding-bottom:max(clamp(16px,4vw,48px),env(safe-area-inset-bottom))}
body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background:
  radial-gradient(70% 44% at 50% -6%,rgba(57,224,155,.14),transparent 70%),
  radial-gradient(90% 60% at 50% 108%,rgba(12,40,30,.6),transparent 66%)}

/* ── layout ────────────────────────────────────────────────── */
.wrap{position:relative;z-index:1;width:100%;max-width:960px;margin:0 auto}

/* header: titel + lede naast elkaar op groot scherm */
.kop{display:grid;gap:0}
.lede{margin:10px 0 0;color:var(--muted);max-width:60ch}

/* 2-koloms op breed scherm: USPs + form naast elkaar */
.page-grid{display:grid;gap:40px;margin:28px 0 0}
@media (min-width:760px){
  .page-grid{grid-template-columns:1fr 1fr;align-items:start}
}

form{margin:0}
fieldset{margin:0 0 26px;padding:0;border:0}
legend{padding:0;margin:0 0 4px;font-size:16px;font-weight:500}
.legend-sub{margin:0 0 14px;font-size:13px;color:var(--muted)}

label{display:block;margin:0 0 6px;font-size:13px;font-weight:500;color:#C7CCD4}
.opt{font-weight:400;color:var(--muted)}
input[type=text],input[type=email],input[type=tel],input[type=url],textarea,select{
  width:100%;padding:12px 14px;border-radius:11px;
  background:var(--field);border:1px solid var(--hair);color:var(--paper);
  font-family:var(--font-ui);font-size:15px;outline:none;
  transition:border-color .18s ease,background .18s ease}
input:focus,textarea:focus,select:focus{border-color:var(--accent);background:rgba(0,0,0,.4)}
input::placeholder,textarea::placeholder{color:#5F6672}
textarea{resize:vertical;min-height:84px}
/* twee kolommen per rij in formulier, één op smal */
.row{display:grid;grid-template-columns:1fr;gap:14px}
@media (min-width:480px){.row{grid-template-columns:1fr 1fr}}
.field{margin:0 0 14px}
.help{margin:6px 0 0;font-size:12px;color:var(--muted)}
.err{margin:6px 0 0;font-size:12.5px;color:var(--danger)}
.field.bad input,.field.bad select{border-color:var(--danger)}

/* pakketkeuze: 1 kolom mobiel, 3 kolommen desktop */
.plans{display:grid;gap:10px;grid-template-columns:1fr}
@media (min-width:760px){.plans{grid-template-columns:repeat(3,1fr)}}
.plan{position:relative;display:block;cursor:pointer}
.plan input{position:absolute;opacity:0;width:1px;height:1px}
.plan__box{display:block;padding:15px 16px;border-radius:14px;background:rgba(255,255,255,.04);
  border:1px solid var(--hair);transition:border-color .18s ease,background .18s ease;height:100%}
.plan:hover .plan__box{background:rgba(255,255,255,.07)}
.plan input:checked + .plan__box{border-color:var(--accent);background:rgba(57,224,155,.09)}
.plan input:focus-visible + .plan__box{outline:2px solid var(--accent-hi);outline-offset:2px}
.plan__top{display:flex;align-items:baseline;justify-content:space-between;gap:12px;flex-wrap:wrap}
.plan__naam{font-weight:500}
.plan__prijs{font-weight:600;white-space:nowrap}
.plan__url{display:block;margin:5px 0 0;font-size:12.5px;color:var(--accent);word-break:break-all}
.plan__uitleg{display:block;margin:7px 0 0;font-size:12.5px;color:var(--muted)}
.plan__jaar2{display:block;margin:7px 0 0;font-size:12px;color:#7E858F}

/* url-voorbeeld */
.preview{margin:12px 0 0;padding:12px 14px;border-radius:11px;
  background:rgba(57,224,155,.07);border:1px solid rgba(57,224,155,.18);
  font-size:13.5px;word-break:break-all}
.preview b{color:var(--accent);font-weight:600}

/* korting */
.note{margin:0;padding:14px 16px;border-radius:12px;background:rgba(255,255,255,.035);
  border:1px solid var(--hair);font-size:13px;color:#C0C6CE}
.note b{color:var(--paper);font-weight:500}

.check{display:flex;gap:11px;align-items:flex-start;margin:0 0 16px;font-size:13px;color:#C0C6CE}
.check input{width:18px;height:18px;margin:2px 0 0;flex:none;accent-color:var(--accent)}
.check label{margin:0;font-size:13px;font-weight:400;color:inherit}

button[type=submit]{
  width:100%;padding:16px;border:0;border-radius:15px;cursor:pointer;
  background:linear-gradient(168deg,var(--accent-hi),var(--accent) 46%,var(--accent-lo));
  color:#04170F;font-family:var(--font-ui);font-size:16.5px;font-weight:600;letter-spacing:-.01em;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 10px 26px -12px rgba(57,224,155,.5);
  transition:transform .12s ease}
button[type=submit]:active{transform:scale(.99)}
.foot{margin:16px 0 0;font-size:12px;color:#6E747D;text-align:center}
.hp{position:absolute;left:-9999px}
:where(a,button,input,select,textarea):focus-visible{outline:2px solid var(--accent-hi);outline-offset:2px}

/* voordelen-lijst: 1 kolom mobiel, 2 kolommen tablet+ */
.usps{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr;gap:10px}
@media (min-width:760px){.usps{grid-template-columns:1fr}}
.usps li{display:flex;align-items:flex-start;gap:12px;padding:13px 15px;border-radius:12px;
  background:rgba(57,224,155,.05);border:1px solid rgba(57,224,155,.12);font-size:13.5px;color:#C3C8D0;line-height:1.5}
.usps strong{color:var(--paper)}
.usp-ico{flex:none;font-size:17px;line-height:1.4}

/* sticky-kolom op desktop: USPs + uitleg linksbovenaan vastzetten */
@media (min-width:760px){
  .zijkant{position:sticky;top:32px}
}

</style>
</head>
<body>
<div class="wrap">

<?php if (count(langs()) > 1) : ?>
  <nav class="talen" aria-label="<?php echo th('lang.choose'); ?>">
    <?php foreach (langs() as $code) : ?>
      <?php if ($code === $taal) : ?>
        <span class="taal aan" aria-current="true"><?php echo e(strtoupper($code)); ?></span>
      <?php else : ?>
        <a class="taal" href="<?php echo e(lang_url($code)); ?>" hreflang="<?php echo e($code); ?>"
           title="<?php echo e(lang_naam($code)); ?>"><?php echo e(strtoupper($code)); ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>

<div class="page-grid">

  <!-- LINKER KOLOM: kop + voordelen (sticky op desktop) -->
  <aside class="zijkant">
    <h1><?php echo th('create.title'); ?></h1>
    <p class="lede"><?php echo th('create.lede'); ?></p>
    <p class="lede" style="margin-top:12px"><?php echo th('create.have_one'); ?> <a href="bewerk.php" style="color:var(--accent)"><?php echo th('create.have_one_link'); ?></a>. <?php echo th('create.have_one_tail'); ?></p>

    <ul class="usps">
      <li>
        <span class="usp-ico">⚡</span>
        <span><strong>Snel live</strong> — Binnen 3 à 4 dagen staat je kaart online. Naam en e-mail zijn de enige harde vereisten.</span>
      </li>
      <li>
        <span class="usp-ico">🔒</span>
        <span><strong>Nooit verrast</strong> — Contracten verlopen na één jaar automatisch. Wij schrijven niets af.</span>
      </li>
      <li>
        <span class="usp-ico">📋</span>
        <span><strong>Gratis businessgids</strong> — Klanten vinden jou op vakgebied en locatie, zonder dat we je telefoonnummer of e-mail tonen.</span>
      </li>
      <li>
        <span class="usp-ico">🎁</span>
        <span><strong>Verdien je kaart terug</strong> — 1 betalende tip = 35% korting. 2 tips = gratis upgrade of een jaar op onze kosten.</span>
      </li>
    </ul>
  </aside>

  <!-- RECHTER KOLOM: het formulier -->
  <div>
    <?php if (!empty($fout['algemeen'])) : ?>
      <p class="note" style="border-color:rgba(255,138,138,.4);color:#FFC9C9;margin:0 0 20px">
        <?php echo e($fout['algemeen']); ?>
      </p>
    <?php endif; ?>

    <form action="save_card.php" method="post" novalidate>
    <input type="hidden" name="token" value="<?php echo e($token); ?>">
    <div class="hp"><label for="bedrijfsnaam2"><?php echo th('create.leave_empty'); ?></label>
      <input type="text" id="bedrijfsnaam2" name="bedrijfsnaam2" tabindex="-1" autocomplete="off"></div>

    <fieldset>
      <legend><?php echo th('create.pack_legend'); ?></legend>
      <p class="legend-sub"><?php echo th('create.pack_sub'); ?></p>
      <div class="plans">
        <?php $eerste = true; foreach ($pakketten as $key => $p) :
            $gekozen = old('pakket', $eerste ? $key : '') === $key; $eerste = false; ?>
          <label class="plan">
            <input type="radio" name="pakket" value="<?php echo e($key); ?>"
                   data-jaar1="<?php echo e(number_format($p['jaar1'], 2, '.', '')); ?>"
                   data-vorm="<?php echo e($key); ?>"
                   <?php echo $gekozen ? 'checked' : ''; ?>>
            <span class="plan__box">
              <span class="plan__top">
                <span class="plan__naam"><?php echo e($p['naam']); ?></span>
                <span class="plan__prijs"><?php echo e(euro($p['jaar1'])); ?><?php echo $p['jaar1'] > 0 ? ' <span class="opt">' . th('shared.first_year') . '</span>' : ''; ?></span>
              </span>
              <span class="plan__url"><?php echo e($p['voorbeeld']); ?></span>
              <span class="plan__uitleg"><?php echo e($p['omschrijving']); ?></span>
              <span class="plan__jaar2"><?php echo th('create.pack_renew', array('prijs' => euro($p['jaar2']))); ?></span>
            </span>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($fout['pakket'])) : ?><p class="err"><?php echo e($fout['pakket']); ?></p><?php endif; ?>
    </fieldset>

    <fieldset>
      <legend><?php echo th('create.addr_legend'); ?></legend>
      <p class="legend-sub"><?php echo th('create.addr_sub'); ?></p>
      <div class="field<?php echo !empty($fout['username']) ? ' bad' : ''; ?>">
        <label for="username"><?php echo th('create.addr_label'); ?></label>
        <input type="text" id="username" name="username" value="<?php echo e(old('username')); ?>"
               placeholder="jan-smit" autocapitalize="none" autocomplete="off" spellcheck="false" required>
        <?php if (!empty($fout['username'])) : ?><p class="err"><?php echo e($fout['username']); ?></p><?php endif; ?>
        <p class="preview" id="preview"><?php echo th('create.addr_preview'); ?> <b id="previewUrl">—</b></p>
      </div>
    </fieldset>

    <fieldset>
      <legend><?php echo th('create.card_legend'); ?></legend>
      <p class="legend-sub"><?php echo th('create.card_sub'); ?></p>

      <!-- VERPLICHTE VELDEN EERST -->
      <div class="row">
        <div class="field<?php echo !empty($fout['name']) ? ' bad' : ''; ?>">
          <label for="name"><?php echo th('field.name'); ?></label>
          <input type="text" id="name" name="name" value="<?php echo e(old('name')); ?>" placeholder="Jan Smit" autocomplete="name" required>
          <?php if (!empty($fout['name'])) : ?><p class="err"><?php echo e($fout['name']); ?></p><?php endif; ?>
        </div>
      </div>
    </fieldset>

    <!-- ALLE OPTIONELE VELDEN IN APARTE SECTIE -->
    <fieldset>
      <legend><?php echo th('create.card_legend'); ?> <span class="opt"><?php echo th('optional'); ?></span></legend>
      <p class="legend-sub"><?php echo th('create.card_sub'); ?></p>

      <!-- EMAIL EN TELEFOON: VERPLICHT IN TE VULLEN, MAAR OPTIONEEL ZICHTBAAR OP KAART -->
      <div class="row">
        <div class="field<?php echo !empty($fout['email']) ? ' bad' : ''; ?>">
          <label for="email"><?php echo th('field.email'); ?></label>
          <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="jan@smitmedia.nl" autocomplete="email" required>
          <?php if (!empty($fout['email'])) : ?><p class="err"><?php echo e($fout['email']); ?></p><?php endif; ?>
          <p class="help"><?php echo th('field.email_help'); ?></p>
          <div class="check" style="margin-top:8px">
            <input type="checkbox" id="show_email" name="show_email" value="1" <?php echo old('show_email') ? 'checked' : ''; ?>>
            <label for="show_email"><?php echo th('create.show_on_card'); ?></label>
          </div>
        </div>
        <div class="field<?php echo !empty($fout['phone']) ? ' bad' : ''; ?>">
          <label for="phone"><?php echo th('field.phone'); ?></label>
          <input type="tel" id="phone" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="06 12 34 56 78" autocomplete="tel" required>
          <?php if (!empty($fout['phone'])) : ?><p class="err"><?php echo e($fout['phone']); ?></p><?php endif; ?>
          <div class="check" style="margin-top:8px">
            <input type="checkbox" id="show_phone" name="show_phone" value="1" <?php echo old('show_phone') ? 'checked' : ''; ?>>
            <label for="show_phone"><?php echo th('create.show_on_card'); ?></label>
          </div>
        </div>
      </div>
      <?php if (!empty($fout['visibility'])) : ?><p class="err" style="margin:0 0 14px"><?php echo e($fout['visibility']); ?></p><?php endif; ?>

      <div class="row">
        <div class="field">
          <label for="role"><?php echo th('field.role'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="role" name="role" value="<?php echo e(old('role')); ?>" placeholder="Eigenaar">
        </div>
        <div class="field">
          <label for="company"><?php echo th('field.company'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="company" name="company" value="<?php echo e(old('company')); ?>" placeholder="Smit Media" autocomplete="organization">
        </div>
      </div>

      <div class="row">
        <div class="field">
          <label for="brand"><?php echo th('field.brand'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="brand" name="brand" value="<?php echo e(old('brand')); ?>" placeholder="#39E09B" autocapitalize="none" spellcheck="false">
          <p class="help"><?php echo th('field.brand_help'); ?></p>
        </div>
        <div class="field">
          <label for="whatsapp"><?php echo th('field.whatsapp'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="tel" id="whatsapp" name="whatsapp" value="<?php echo e(old('whatsapp')); ?>" placeholder="06 12 34 56 78">
        </div>
      </div>

      <div class="row">
        <div class="field<?php echo !empty($fout['website']) ? ' bad' : ''; ?>">
          <label for="website"><?php echo th('field.website'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="url" id="website" name="website" value="<?php echo e(old('website')); ?>" placeholder="https://smitmedia.nl" autocapitalize="none">
          <?php if (!empty($fout['website'])) : ?><p class="err"><?php echo e($fout['website']); ?></p><?php endif; ?>
        </div>
        <div class="field">
          <!-- spacer -->
        </div>
      </div>

      <div class="row">
        <div class="field">
          <label for="address"><?php echo th('field.address'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="address" name="address" value="<?php echo e(old('address')); ?>" placeholder="Voorbeeldstraat 1, 6711 AA Ede">
          <p class="help"><?php echo th('field.address_help'); ?></p>
        </div>
        <div class="field">
          <label for="plaats"><?php echo th('field.city'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="plaats" name="plaats" value="<?php echo e(old('plaats')); ?>" placeholder="Ede">
          <p class="help"><?php echo th('field.city_help'); ?></p>
        </div>
      </div>

      <div class="field">
        <label for="bio"><?php echo th('field.bio'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
        <textarea id="bio" name="bio" maxlength="120" placeholder="Alles voor bedrukking en promotie"><?php echo e(old('bio')); ?></textarea>
        <p class="help"><?php echo th('field.bio_help'); ?></p>
      </div>

      <div class="row">
        <div class="field">
          <label for="extra_label"><?php echo th('field.extra_label'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
          <input type="text" id="extra_label" name="extra_label" value="<?php echo e(old('extra_label')); ?>" placeholder="Offerte aanvragen">
        </div>
        <div class="field<?php echo !empty($fout['extra_link']) ? ' bad' : ''; ?>">
          <label for="extra_link"><?php echo th('field.extra_link'); ?></label>
          <input type="url" id="extra_link" name="extra_link" value="<?php echo e(old('extra_link')); ?>" placeholder="https://smitmedia.nl/offerte" autocapitalize="none">
          <?php if (!empty($fout['extra_link'])) : ?><p class="err"><?php echo e($fout['extra_link']); ?></p><?php endif; ?>
        </div>
      </div>
    </fieldset>

    <fieldset>
      <legend><?php echo th('gids.legend'); ?> <span class="opt"><?php echo th('optional'); ?></span></legend>
      <p class="legend-sub"><?php echo th('gids.sub'); ?></p>

      <div class="field">
        <label for="vak"><?php echo th('gids.trade'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
        <select id="vak" name="vak">
          <option value=""><?php echo th('gids.trade_pick'); ?></option>
          <?php foreach (vakken() as $groepNaam => $groep) : ?>
            <optgroup label="<?php echo e($groepNaam); ?>">
              <?php foreach ($groep as $vslug => $vlabel) : ?>
                <option value="<?php echo e($vslug); ?>"<?php echo old('vak') === $vslug ? ' selected' : ''; ?>><?php echo e($vlabel); ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="check" style="margin-top:14px">
        <input type="checkbox" id="in_gids" name="in_gids" value="1" <?php echo old('in_gids') ? 'checked' : ''; ?>>
        <label for="in_gids"><?php echo th('gids.optin'); ?></label>
      </div>
    </fieldset>

    <fieldset>
      <legend><?php echo th('ref.legend'); ?> <span class="opt"><?php echo th('optional'); ?></span></legend>
      <p class="legend-sub"><?php echo th('ref.sub', array('pct' => (int) REFERRAL_STEP)); ?></p>
      <div class="field<?php echo !empty($fout['aangebracht_door']) ? ' bad' : ''; ?>">
        <label for="aangebracht_door"><?php echo th('ref.label'); ?> <span class="opt"><?php echo th('optional'); ?></span></label>
        <input type="text" id="aangebracht_door" name="aangebracht_door" value="<?php echo e(old('aangebracht_door')); ?>"
               placeholder="jan-smit" autocapitalize="none" autocomplete="off" spellcheck="false">
        <?php if (!empty($fout['aangebracht_door'])) : ?><p class="err"><?php echo e($fout['aangebracht_door']); ?></p><?php endif; ?>
      </div>
      <p class="note"><?php echo t('ref.earn', array('pct' => (int) REFERRAL_STEP, 'max' => (int) (REFERRAL_STEP * REFERRAL_MAX))); ?></p>
    </fieldset>

    <div class="check">
      <input type="checkbox" id="akkoord" name="akkoord" value="1" <?php echo old('akkoord') ? 'checked' : ''; ?> required>
      <label for="akkoord"><?php echo th('create.consent'); ?></label>
    </div>
    <?php if (!empty($fout['akkoord'])) : ?><p class="err" style="margin:-8px 0 16px"><?php echo e($fout['akkoord']); ?></p><?php endif; ?>

    <button type="submit"><?php echo th('create.submit'); ?></button>
    <p class="foot"><?php echo th('create.privacy'); ?></p>

    </form>
  </div><!-- /rechter kolom -->

</div><!-- /page-grid -->
</div><!-- /wrap -->

<script>
(function () {
  var user = document.getElementById('username');
  var out = document.getElementById('previewUrl');
  var radios = document.querySelectorAll('input[name=pakket]');

  function slug(v) {
    return v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9-]+/g, '-').replace(/-{2,}/g, '-').replace(/^-|-$/g, '');
  }
  function gekozen() {
    for (var i = 0; i < radios.length; i++) {
      if (radios[i].checked) { return radios[i].value; }
    }
    return 'gratis';
  }
  function render() {
    var s = slug(user.value);
    if (!s) { out.textContent = '—'; return; }
    out.textContent = gekozen() === 'gratis'
      ? 'myfreemium.app/vcard/' + s
      : s + '.myfreemium.app';
  }
  user.addEventListener('input', render);
  Array.prototype.forEach.call(radios, function (r) { r.addEventListener('change', render); });
  render();

  /* Streepjes tellen zodat de pakketkeuze en het adres bij elkaar passen. */
  user.addEventListener('blur', function () {
    var s = slug(user.value);
    if (s) { user.value = s; render(); }
  });

  /* Email en telefoon: niet allebei tegelijk onzichtbaar */
  var showEmail = document.getElementById('show_email');
  var showPhone = document.getElementById('show_phone');

  function validateVisibility() {
    if (!showEmail.checked && !showPhone.checked) {
      alert('Minstens één van email of telefoon moet zichtbaar zijn op je kaart.');
      return false;
    }
    return true;
  }

  showEmail.addEventListener('change', function() {
    if (!validateVisibility()) {
      showEmail.checked = true;
    }
  });
  showPhone.addEventListener('change', function() {
    if (!validateVisibility()) {
      showPhone.checked = true;
    }
  });

  var form = document.querySelector('form');
  form.addEventListener('submit', function(e) {
    if (!validateVisibility()) {
      e.preventDefault();
    }
  });
})();
</script>
</body>
</html>
