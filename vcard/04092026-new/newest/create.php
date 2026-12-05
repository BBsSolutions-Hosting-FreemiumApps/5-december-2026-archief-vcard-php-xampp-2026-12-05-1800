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
$token = bin2hex(random_bytes(16));
$_SESSION['mf_token'] = $token;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Maak je digitale visitekaart — MyFreemium</title>
<meta name="description" content="Vul je gegevens in en je digitale visitekaart staat binnen een minuut online.">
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

.wrap{position:relative;z-index:1;width:100%;max-width:620px;margin:0 auto}

h1{margin:0;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
  font-size:clamp(26px,5.6vw,34px);line-height:1.15;letter-spacing:-.005em}
.lede{margin:10px 0 0;color:var(--muted);max-width:46ch}

form{margin:30px 0 0}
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
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field{margin:0 0 14px}
.help{margin:6px 0 0;font-size:12px;color:var(--muted)}
.err{margin:6px 0 0;font-size:12.5px;color:var(--danger)}
.field.bad input,.field.bad select{border-color:var(--danger)}

/* pakketkeuze */
.plans{display:grid;gap:10px}
.plan{position:relative;display:block;cursor:pointer}
.plan input{position:absolute;opacity:0;width:1px;height:1px}
.plan__box{display:block;padding:15px 16px;border-radius:14px;background:rgba(255,255,255,.04);
  border:1px solid var(--hair);transition:border-color .18s ease,background .18s ease}
.plan:hover .plan__box{background:rgba(255,255,255,.07)}
.plan input:checked + .plan__box{border-color:var(--accent);background:rgba(57,224,155,.09)}
.plan input:focus-visible + .plan__box{outline:2px solid var(--accent-hi);outline-offset:2px}
.plan__top{display:flex;align-items:baseline;justify-content:space-between;gap:12px}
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
@media (max-width:520px){.row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrap">

<h1>Je digitale visitekaart</h1>
<p class="lede">Vul je gegevens in, kies een adres, en de kaart staat direct online. Eén tik en jouw gegevens staan in de telefoon van de ander.</p>
<p class="lede" style="margin-top:12px">Heb je al een kaart? Maak hier geen nieuwe aan, maar <a href="bewerk.php" style="color:var(--accent)">pas je bestaande kaart aan</a>. Ben je je persoonlijke link kwijt, dan stuur ik hem daar opnieuw.</p>

<?php if (!empty($fout['algemeen'])) : ?>
  <p class="note" style="border-color:rgba(255,138,138,.4);color:#FFC9C9;margin:22px 0 0">
    <?php echo e($fout['algemeen']); ?>
  </p>
<?php endif; ?>

<form action="save_card.php" method="post" novalidate>
<input type="hidden" name="token" value="<?php echo e($token); ?>">
<div class="hp"><label for="bedrijfsnaam2">Laat dit veld leeg</label>
  <input type="text" id="bedrijfsnaam2" name="bedrijfsnaam2" tabindex="-1" autocomplete="off"></div>

<fieldset>
  <legend>Kies je pakket</legend>
  <p class="legend-sub">Alle pakketten stoppen na een jaar tenzij je zelf verlengt. Er wordt nooit automatisch afgeschreven.</p>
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
            <span class="plan__prijs"><?php echo e(euro($p['jaar1'])); ?><?php echo $p['jaar1'] > 0 ? ' <span class="opt">1e jaar</span>' : ''; ?></span>
          </span>
          <span class="plan__url"><?php echo e($p['voorbeeld']); ?></span>
          <span class="plan__uitleg"><?php echo e($p['omschrijving']); ?></span>
          <span class="plan__jaar2">Verlengen na het eerste jaar: <?php echo e(euro($p['jaar2'])); ?> per jaar.</span>
        </span>
      </label>
    <?php endforeach; ?>
  </div>
  <?php if (!empty($fout['pakket'])) : ?><p class="err"><?php echo e($fout['pakket']); ?></p><?php endif; ?>
</fieldset>

<fieldset>
  <legend>Je adres</legend>
  <p class="legend-sub">Kleine letters, cijfers en streepjes. Dit staat straks op je kaartje en in je e-mailsignatuur, dus houd het kort.</p>
  <div class="field<?php echo !empty($fout['username']) ? ' bad' : ''; ?>">
    <label for="username">Gewenste naam</label>
    <input type="text" id="username" name="username" value="<?php echo e(old('username')); ?>"
           placeholder="jan-smit" autocapitalize="none" autocomplete="off" spellcheck="false" required>
    <?php if (!empty($fout['username'])) : ?><p class="err"><?php echo e($fout['username']); ?></p><?php endif; ?>
    <p class="preview" id="preview">Je kaart komt op <b id="previewUrl">—</b></p>
  </div>
</fieldset>

<fieldset>
  <legend>Wat er op de kaart komt</legend>
  <p class="legend-sub">Alles behalve je naam en e-mailadres mag je leeg laten. Wat leeg blijft, verschijnt niet op de kaart.</p>

  <div class="row">
    <div class="field<?php echo !empty($fout['name']) ? ' bad' : ''; ?>">
      <label for="name">Volledige naam</label>
      <input type="text" id="name" name="name" value="<?php echo e(old('name')); ?>" placeholder="Jan Smit" autocomplete="name" required>
      <?php if (!empty($fout['name'])) : ?><p class="err"><?php echo e($fout['name']); ?></p><?php endif; ?>
    </div>
    <div class="field">
      <label for="role">Functie <span class="opt">optioneel</span></label>
      <input type="text" id="role" name="role" value="<?php echo e(old('role')); ?>" placeholder="Eigenaar">
    </div>
  </div>

  <div class="row">
    <div class="field">
      <label for="company">Bedrijfsnaam <span class="opt">optioneel</span></label>
      <input type="text" id="company" name="company" value="<?php echo e(old('company')); ?>" placeholder="Smit Media" autocomplete="organization">
    </div>
    <div class="field">
      <label for="brand">Huisstijlkleur <span class="opt">optioneel</span></label>
      <input type="text" id="brand" name="brand" value="<?php echo e(old('brand')); ?>" placeholder="#39E09B" autocapitalize="none" spellcheck="false">
      <p class="help">Eén hexcode kleurt de hele kaart.</p>
    </div>
  </div>

  <div class="row">
    <div class="field<?php echo !empty($fout['phone']) ? ' bad' : ''; ?>">
      <label for="phone">Telefoonnummer <span class="opt">optioneel</span></label>
      <input type="tel" id="phone" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="06 12 34 56 78" autocomplete="tel">
      <?php if (!empty($fout['phone'])) : ?><p class="err"><?php echo e($fout['phone']); ?></p><?php endif; ?>
    </div>
    <div class="field<?php echo !empty($fout['email']) ? ' bad' : ''; ?>">
      <label for="email">E-mailadres</label>
      <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="jan@smitmedia.nl" autocomplete="email" required>
      <?php if (!empty($fout['email'])) : ?><p class="err"><?php echo e($fout['email']); ?></p><?php endif; ?>
      <p class="help">Hier stuur ik je verlengherinnering naartoe.</p>
    </div>
  </div>

  <div class="row">
    <div class="field">
      <label for="whatsapp">WhatsApp-nummer <span class="opt">optioneel</span></label>
      <input type="tel" id="whatsapp" name="whatsapp" value="<?php echo e(old('whatsapp')); ?>" placeholder="06 12 34 56 78">
    </div>
    <div class="field<?php echo !empty($fout['website']) ? ' bad' : ''; ?>">
      <label for="website">Website <span class="opt">optioneel</span></label>
      <input type="url" id="website" name="website" value="<?php echo e(old('website')); ?>" placeholder="https://smitmedia.nl" autocapitalize="none">
      <?php if (!empty($fout['website'])) : ?><p class="err"><?php echo e($fout['website']); ?></p><?php endif; ?>
    </div>
  </div>

  <div class="row">
    <div class="field">
      <label for="address">Adres <span class="opt">optioneel</span></label>
      <input type="text" id="address" name="address" value="<?php echo e(old('address')); ?>" placeholder="Voorbeeldstraat 1, 6711 AA Ede">
      <p class="help">Vul je dit in, dan krijgt je kaart een routeknop.</p>
    </div>
    <div class="field">
      <label for="plaats">Plaats <span class="opt">optioneel</span></label>
      <input type="text" id="plaats" name="plaats" value="<?php echo e(old('plaats')); ?>" placeholder="Ede">
      <p class="help">Alleen voor de gids, zodat mensen je in de buurt vinden.</p>
    </div>
  </div>

  <div class="field">
    <label for="bio">Eén regel over jou <span class="opt">optioneel</span></label>
    <textarea id="bio" name="bio" maxlength="120" placeholder="Alles voor bedrukking en promotie"><?php echo e(old('bio')); ?></textarea>
    <p class="help">Maximaal 120 tekens. Deze regel staat groot onder je naam.</p>
  </div>

  <div class="row">
    <div class="field">
      <label for="extra_label">Extra knop <span class="opt">optioneel</span></label>
      <input type="text" id="extra_label" name="extra_label" value="<?php echo e(old('extra_label')); ?>" placeholder="Offerte aanvragen">
    </div>
    <div class="field<?php echo !empty($fout['extra_link']) ? ' bad' : ''; ?>">
      <label for="extra_link">Link van die knop</label>
      <input type="url" id="extra_link" name="extra_link" value="<?php echo e(old('extra_link')); ?>" placeholder="https://smitmedia.nl/offerte" autocapitalize="none">
      <?php if (!empty($fout['extra_link'])) : ?><p class="err"><?php echo e($fout['extra_link']); ?></p><?php endif; ?>
    </div>
  </div>
</fieldset>

<fieldset>
  <legend>In de gids?</legend>
  <p class="legend-sub">MyFreemium heeft een gids waarin mensen op vakgebied en plaats zoeken. Meedoen is gratis en niet verplicht. Je kunt het later altijd aan- of uitzetten.</p>

  <div class="field">
    <label for="vak">Je vakgebied <span class="opt">optioneel</span></label>
    <select id="vak" name="vak">
      <option value="">Kies je vakgebied</option>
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
    <label for="in_gids">Zet mij in de gids. Er komen alleen mijn naam, bedrijf, plaats en vakgebied te staan, met een link naar mijn kaart. Mijn telefoonnummer en e-mailadres komen daar niet op.</label>
  </div>
</fieldset>

<fieldset>
  <legend>Ben je aangebracht?</legend>
  <p class="legend-sub">Heeft een bestaande klant je hierop gewezen? Vul dan zijn of haar adres in. Die krijgt <?php echo (int) REFERRAL_STEP; ?>% korting op de eigen verlenging, jij betaalt gewoon de normale prijs.</p>
  <div class="field<?php echo !empty($fout['aangebracht_door']) ? ' bad' : ''; ?>">
    <label for="aangebracht_door">Naam van degene die je aanbracht <span class="opt">optioneel</span></label>
    <input type="text" id="aangebracht_door" name="aangebracht_door" value="<?php echo e(old('aangebracht_door')); ?>"
           placeholder="jan-smit" autocapitalize="none" autocomplete="off" spellcheck="false">
    <?php if (!empty($fout['aangebracht_door'])) : ?><p class="err"><?php echo e($fout['aangebracht_door']); ?></p><?php endif; ?>
  </div>
  <p class="note">Zelf korting verdienen kan ook. Brengt iemand via jou een <b>betaald</b> pakket af, dan gaat er <?php echo (int) REFERRAL_STEP; ?>% van je eigen verlenging af. Bij twee is dat <?php echo (int) (REFERRAL_STEP * REFERRAL_MAX); ?>%, en dat is het maximum. Je hoort dit terug in je verlengmail.</p>
</fieldset>

<div class="check">
  <input type="checkbox" id="akkoord" name="akkoord" value="1" <?php echo old('akkoord') ? 'checked' : ''; ?> required>
  <label for="akkoord">Ik snap dat de kaart na een jaar stopt als ik niet verleng, en dat er niets automatisch wordt afgeschreven.</label>
</div>
<?php if (!empty($fout['akkoord'])) : ?><p class="err" style="margin:-8px 0 16px"><?php echo e($fout['akkoord']); ?></p><?php endif; ?>

<button type="submit">Kaart aanmaken</button>
<p class="foot">Je gegevens gebruik ik alleen voor je kaart en de verlengherinnering.</p>

</form>
</div>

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
})();
</script>
</body>
</html>
