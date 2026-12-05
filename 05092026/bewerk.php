<?php
/**
 * MyFreemium — klant wijzigt zijn eigen kaart (MULTILINGUAL VERSION)
 * ------------------------------------------------------------------
 * Geen accounts en geen wachtwoorden. Elke klant heeft één geheime
 * link, en die link is het bewijs dat hij de eigenaar is.
 *
 *   bewerk.php                      → "stuur mij mijn link"
 *   bewerk.php?u=slug&k=token       → het wijzigformulier
 *
 * CHANGES:
 * - All hardcoded strings moved to lang/nl.php and lang/en.php
 * - Supports NL and EN via language selection
 * - Uses t() function for all UI text
 */

require __DIR__ . '/lib.php';

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

ensure_dirs();

$slug  = make_slug(isset($_GET['u']) ? $_GET['u'] : '');
$token = isset($_GET['k']) ? (string) $_GET['k'] : '';
$fout  = array();
$gelukt = false;
$mailMelding = '';

/* ══════════════════════════════════════════════════════════════════
   A. Zonder geldige link: alleen "stuur mij mijn bewerklink"
   ══════════════════════════════════════════════════════════════════ */

if (!token_ok($slug, $token)) {

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['herstel_email'])) {
        $zoek = strtolower(trim((string) $_POST['herstel_email']));

        /* Simpele rem: één verzoek per minuut per bezoeker. */
        $stempel = sys_get_temp_dir() . '/mf-link-' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (is_file($stempel) && (time() - (int) filemtime($stempel)) < 60) {
            $mailMelding = t('bewerk.restore.rate_limit');
        } else {
            @touch($stempel);
            foreach (admin_all() as $rec) {
                if (strtolower((string) ($rec['email'] ?? '')) !== $zoek || empty($rec['bewerk_token'])) {
                    continue;
                }
                $link = edit_url($rec['slug'], $rec['bewerk_token']);
                $body = t('bewerk.restore.email_body', [
                    'naam' => ($rec['naam'] ?? ''),
                    'link' => $link,
                    'url' => ($rec['url'] ?? '')
                ]);
                @mail($rec['email'], t('bewerk.restore.email_subject'), $body,
                      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");
            }
            /* Altijd hetzelfde antwoord, of het adres nu bestaat of niet.
               Anders kan iemand uitvissen wie er klant bij je is. */
            $mailMelding = t('bewerk.restore.success');
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="<?php echo e(lang_current()); ?>"><head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title><?php echo e(t('bewerk.restore.title')); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Bodoni+Moda:opsz,wght@6..96,600&display=swap">
    <style>
      :root{--accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#9AA0AA;--hair:rgba(255,255,255,.09)}
      *,*::before,*::after{box-sizing:border-box}
      html{color-scheme:dark}
      body{margin:0;min-height:100vh;min-height:100dvh;background:var(--ink);color:var(--paper);
        font:400 15px/1.65 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;
        display:grid;place-items:center;padding:clamp(16px,5vw,48px)}
      body::before{content:"";position:fixed;inset:0;pointer-events:none;
        background:radial-gradient(70% 44% at 50% -6%,rgba(57,224,155,.13),transparent 70%)}
      .box{position:relative;width:100%;max-width:26rem}
      h1{margin:0 0 10px;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
        font-size:clamp(24px,5.4vw,30px);line-height:1.15}
      p{margin:0 0 18px;color:#C0C6CE;font-size:14px}
      label{display:block;margin:0 0 6px;font-size:13px;font-weight:500;color:#C7CCD4}
      input{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.28);
        border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:15px;outline:none}
      input:focus{border-color:var(--accent)}
      button{width:100%;margin:12px 0 0;padding:14px;border:0;border-radius:12px;cursor:pointer;
        background:var(--accent);color:#04170F;font-family:inherit;font-size:15.5px;font-weight:600}
      .melding{margin:18px 0 0;padding:13px 15px;border-radius:11px;font-size:13.5px;
        background:rgba(57,224,155,.09);border:1px solid rgba(57,224,155,.22);color:#B9F3D6}
    </style></head><body>
    <div class="box">
      <h1><?php echo e(t('bewerk.restore.title')); ?></h1>
      <p><?php echo e(t('bewerk.restore.subtitle')); ?></p>
      <form method="post">
        <label for="herstel_email"><?php echo e(t('field.email')); ?></label>
        <input type="email" id="herstel_email" name="herstel_email" placeholder="jan@smitmedia.nl" required autocomplete="email">
        <button type="submit"><?php echo e(t('bewerk.restore.button')); ?></button>
      </form>
      <?php if ($mailMelding !== '') : ?>
        <p class="melding"><?php echo e($mailMelding); ?></p>
      <?php endif; ?>
    </div></body></html>
    <?php
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   B. Met geldige link: wijzigen
   ══════════════════════════════════════════════════════════════════ */

$rec  = admin_load($slug);
$card = json_load(CARD_DIR . '/' . $slug . '.json');
if ($card === null) {
    $card = array('name' => $rec['naam'] ?? '');
}
$form = card_to_form($card);
$form['vak']       = (string) ($rec['vak'] ?? '');
$form['in_gids']   = !empty($rec['in_gids']) ? '1' : '';
$form['zichtbaar'] = kaart_zichtbaar((array) $rec) ? '1' : '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    foreach ($form as $k => $_) {
        $form[$k] = isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
    }

    $vak = make_slug($form['vak']);
    if ($vak !== '' && !is_vak($vak)) {
        $vak = '';
    }
    $form['vak'] = $vak;
    if ($form['in_gids'] !== '' && $vak === '') {
        $fout['vak'] = t('gids.trade_needed');
    }

    $nieuw = build_card($form, $fout);

    if (empty($fout)) {
        /* Alles wat niet via dit formulier gaat, blijft staan:
           logo, achtergrond, openingstijden en de reclameregel. */
        $behoud = array('avatar', 'logo', 'background', 'cover', 'hours', 'hours_text',
                        'timezone', 'font', 'toon_reclame', 'save_label', 'save_hint');
        foreach ($behoud as $k) {
            if (isset($card[$k])) {
                $nieuw[$k] = $card[$k];
            }
        }

        /* index.php kan lib.php niet inladen, dus de pauzestand moet
           ook in het kaartbestand zelf staan. */
        $nieuw['zichtbaar'] = ($form['zichtbaar'] !== '');

        if (json_save(CARD_DIR . '/' . $slug . '.json', $nieuw)) {
            $gelukt = true;
            $card   = $nieuw;

            /* E-mailadres gewijzigd? Dan de administratie bij, en een
               berichtje naar het oude adres. Zo merkt de eigenaar het
               als iemand anders met de link aan de haal gaat. */
            $oudMail = (string) ($rec['email'] ?? '');
            if ($rec !== null && strcasecmp($oudMail, $nieuw['email']) !== 0) {
                if ($oudMail !== '') {
                    $emailBody = t('bewerk.email.changed', [
                        'slug' => $slug,
                        'email' => $nieuw['email']
                    ]);
                    @mail($oudMail, t('bewerk.email.changed_subject'),
                        $emailBody,
                        "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");
                }
                $rec['email'] = $nieuw['email'];
            }
            if ($rec !== null) {
                $rec['naam']         = $nieuw['name'];
                $rec['bedrijf']      = isset($nieuw['company']) ? $nieuw['company'] : '';
                $rec['plaats']       = isset($nieuw['city']) ? $nieuw['city'] : '';
                $rec['vak']          = $form['vak'];
                $rec['in_gids']      = $form['in_gids'] !== '';
                $rec['zichtbaar']    = $form['zichtbaar'] !== '';
                $rec['gewijzigd_op'] = date('Y-m-d H:i');
                admin_save($slug, $rec);

                /* Gids-status ook in het kaartbestand, anders ziet index.php het niet. */
                $nieuw['in_gids']  = ($form['in_gids'] !== '');
                $nieuw['gids_vak'] = $form['vak'];
            }
        } else {
            $fout['algemeen'] = t('bewerk.error.save');
        }
    }
}

$kaartUrl = $rec['url'] ?? (CARD_BASE . $slug);
?>
<!DOCTYPE html>
<html lang="<?php echo e(lang_current()); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?php echo e(t('bewerk.title')); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Bodoni+Moda:opsz,wght@6..96,600&display=swap">
<style>
:root{--accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#9AA0AA;
  --hair:rgba(255,255,255,.09);--danger:#FF8A8A}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;min-height:100vh;min-height:100dvh;background:var(--ink);color:var(--paper);
  font:400 15px/1.6 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;
  padding:clamp(16px,4vw,48px) clamp(14px,4vw,24px) 60px}
body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;
  background:radial-gradient(70% 40% at 50% -6%,rgba(57,224,155,.12),transparent 70%)}
.wrap{position:relative;z-index:1;width:100%;max-width:620px;margin:0 auto}
h1{margin:0;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
  font-size:clamp(25px,5.4vw,32px);line-height:1.15}
.lede{margin:9px 0 0;color:var(--muted);font-size:14px}
.lede a{color:var(--accent);text-decoration:none;word-break:break-all}

.melding{margin:22px 0 0;padding:13px 16px;border-radius:12px;font-size:14px;
  background:rgba(57,224,155,.1);border:1px solid rgba(57,224,155,.25);color:#B9F3D6}
.melding.slecht{background:rgba(255,120,120,.1);border-color:rgba(255,120,120,.28);color:#FFC9C9}

form{margin:26px 0 0}
fieldset{margin:0 0 24px;padding:0;border:0}
legend{padding:0;margin:0 0 12px;font-size:16px;font-weight:500}
label{display:block;margin:0 0 6px;font-size:13px;font-weight:500;color:#C7CCD4}
.opt{font-weight:400;color:var(--muted)}
input,textarea{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.28);
  border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:15px;outline:none;
  transition:border-color .18s ease}
input:focus,textarea:focus{border-color:var(--accent)}
input::placeholder,textarea::placeholder{color:#5F6672}
textarea{resize:vertical;min-height:80px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field{margin:0 0 14px}
.help{margin:6px 0 0;font-size:12px;color:var(--muted)}
.err{margin:6px 0 0;font-size:12.5px;color:var(--danger)}
.field.bad input,.field.bad textarea{border-color:var(--danger)}
.legend-sub{margin:0 0 14px;font-size:13px;color:var(--muted)}
select{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.28);
  border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:15px;outline:none}
select:focus{border-color:var(--accent)}
.schakel{display:flex;gap:11px;align-items:flex-start;margin:6px 0 0}
.schakel input{width:18px;height:18px;margin:3px 0 0;flex:none;accent-color:var(--accent)}
.schakel label{margin:0;font-size:14px;font-weight:400;color:#C7CCD4;cursor:pointer}
.pauze{margin:12px 0 0;padding:12px 15px;border-radius:11px;font-size:13px;
  background:rgba(255,180,84,.1);border:1px solid rgba(255,180,84,.28);color:#F8CE8F}
.vast{margin:0;padding:15px 17px;border-radius:12px;background:rgba(255,255,255,.035);
  border:1px solid var(--hair);font-size:13px;color:#B6BCC4}
.vast b{color:#D6DAE0;font-weight:500}
button[type=submit]{width:100%;padding:16px;border:0;border-radius:14px;cursor:pointer;
  background:var(--accent);color:#04170F;font-family:inherit;font-size:16.5px;font-weight:600}
button[type=submit]:active{transform:scale(.99)}
.foot{margin:16px 0 0;font-size:12px;color:#6E747D;text-align:center}
.terug{margin:24px 0 0;padding-top:18px;border-top:1px solid var(--hair);
  display:flex;gap:18px;flex-wrap:wrap;justify-content:center;font-size:13px}
.terug a{color:var(--accent);text-decoration:none}
.terug a:hover{text-decoration:underline}
:where(a,button,input,textarea):focus-visible{outline:2px solid #8df0c6;outline-offset:2px}
@media (max-width:520px){.row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrap">

<h1><?php echo e(t('bewerk.title')); ?></h1>
<p class="lede"><?php echo e(t('bewerk.lede')); ?> <a href="<?php echo e($kaartUrl); ?>" target="_blank" rel="noopener"><?php echo e($kaartUrl); ?></a></p>

<?php if ($gelukt) : ?>
  <p class="melding"><?php echo e(t('bewerk.success')); ?></p>
<?php endif; ?>
<?php if (!empty($fout['algemeen'])) : ?>
  <p class="melding slecht"><?php echo e($fout['algemeen']); ?></p>
<?php elseif (!empty($fout)) : ?>
  <p class="melding slecht"><?php echo e(t('err.something')); ?></p>
<?php endif; ?>

<form method="post">

<fieldset>
  <legend><?php echo e(t('bewerk.section.who')); ?></legend>
  <div class="row">
    <div class="field<?php echo !empty($fout['name']) ? ' bad' : ''; ?>">
      <label for="name"><?php echo e(t('field.name')); ?></label>
      <input type="text" id="name" name="name" value="<?php echo e($form['name']); ?>" required>
      <?php if (!empty($fout['name'])) : ?><p class="err"><?php echo e($fout['name']); ?></p><?php endif; ?>
    </div>
    <div class="field">
      <label for="role"><?php echo e(t('field.role')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="role" name="role" value="<?php echo e($form['role']); ?>" placeholder="<?php echo e(t('bewerk.placeholder.role')); ?>">
    </div>
  </div>
  <div class="row">
    <div class="field">
      <label for="company"><?php echo e(t('field.company')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="company" name="company" value="<?php echo e($form['company']); ?>">
    </div>
    <div class="field<?php echo !empty($fout['brand']) ? ' bad' : ''; ?>">
      <label for="brand"><?php echo e(t('field.brand')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="brand" name="brand" value="<?php echo e($form['brand']); ?>" placeholder="#39E09B" autocapitalize="none" spellcheck="false">
      <?php if (!empty($fout['brand'])) : ?><p class="err"><?php echo e($fout['brand']); ?></p><?php endif; ?>
      <p class="help"><?php echo e(t('field.brand_help')); ?></p>
    </div>
  </div>
  <div class="field">
    <label for="bio"><?php echo e(t('field.bio')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
    <textarea id="bio" name="bio" maxlength="120"><?php echo e($form['bio']); ?></textarea>
    <p class="help"><?php echo e(t('bewerk.help.bio')); ?></p>
  </div>
</fieldset>

<fieldset>
  <legend><?php echo e(t('bewerk.section.contact')); ?></legend>
  <div class="row">
    <div class="field<?php echo !empty($fout['phone']) ? ' bad' : ''; ?>">
      <label for="phone"><?php echo e(t('field.phone')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="tel" id="phone" name="phone" value="<?php echo e($form['phone']); ?>">
      <?php if (!empty($fout['phone'])) : ?><p class="err"><?php echo e($fout['phone']); ?></p><?php endif; ?>
    </div>
    <div class="field<?php echo !empty($fout['email']) ? ' bad' : ''; ?>">
      <label for="email"><?php echo e(t('field.email')); ?></label>
      <input type="email" id="email" name="email" value="<?php echo e($form['email']); ?>" required>
      <?php if (!empty($fout['email'])) : ?><p class="err"><?php echo e($fout['email']); ?></p><?php endif; ?>
      <p class="help"><?php echo e(t('bewerk.help.email')); ?></p>
    </div>
  </div>
  <div class="row">
    <div class="field<?php echo !empty($fout['whatsapp']) ? ' bad' : ''; ?>">
      <label for="whatsapp"><?php echo e(t('field.whatsapp')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="tel" id="whatsapp" name="whatsapp" value="<?php echo e($form['whatsapp']); ?>">
      <?php if (!empty($fout['whatsapp'])) : ?><p class="err"><?php echo e($fout['whatsapp']); ?></p><?php endif; ?>
    </div>
    <div class="field<?php echo !empty($fout['website']) ? ' bad' : ''; ?>">
      <label for="website"><?php echo e(t('field.website')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="url" id="website" name="website" value="<?php echo e($form['website']); ?>" autocapitalize="none">
      <?php if (!empty($fout['website'])) : ?><p class="err"><?php echo e($fout['website']); ?></p><?php endif; ?>
    </div>
  </div>
  <div class="row">
    <div class="field">
      <label for="address"><?php echo e(t('field.address')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="address" name="address" value="<?php echo e($form['address']); ?>">
      <p class="help"><?php echo e(t('field.address_help')); ?></p>
    </div>
    <div class="field">
      <label for="plaats"><?php echo e(t('field.city')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="plaats" name="plaats" value="<?php echo e($form['plaats']); ?>" placeholder="<?php echo e(t('bewerk.placeholder.city')); ?>">
      <p class="help"><?php echo e(t('field.city_help')); ?></p>
    </div>
  </div>
  <div class="row">
    <div class="field">
      <label for="extra_label"><?php echo e(t('field.extra_label')); ?> <span class="opt"><?php echo e(t('optional')); ?></span></label>
      <input type="text" id="extra_label" name="extra_label" value="<?php echo e($form['extra_label']); ?>" placeholder="<?php echo e(t('bewerk.placeholder.extra_label')); ?>">
    </div>
    <div class="field<?php echo !empty($fout['extra_link']) ? ' bad' : ''; ?>">
      <label for="extra_link"><?php echo e(t('field.extra_link')); ?></label>
      <input type="url" id="extra_link" name="extra_link" value="<?php echo e($form['extra_link']); ?>" autocapitalize="none">
      <?php if (!empty($fout['extra_link'])) : ?><p class="err"><?php echo e($fout['extra_link']); ?></p><?php endif; ?>
    </div>
  </div>
</fieldset>

<fieldset>
  <legend><?php echo e(t('gids.legend')); ?></legend>
  <p class="legend-sub"><?php echo e(t('bewerk.gids.subtitle')); ?></p>
  <div class="field<?php echo !empty($fout['vak']) ? ' bad' : ''; ?>">
    <label for="vak"><?php echo e(t('gids.trade')); ?></label>
    <select id="vak" name="vak">
      <option value=""><?php echo e(t('gids.trade_none')); ?></option>
      <?php foreach (vakken() as $groepNaam => $groep) : ?>
        <optgroup label="<?php echo e($groepNaam); ?>">
          <?php foreach ($groep as $vslug => $vlabel) : ?>
            <option value="<?php echo e($vslug); ?>"<?php echo $form['vak'] === $vslug ? ' selected' : ''; ?>><?php echo e($vlabel); ?></option>
          <?php endforeach; ?>
        </optgroup>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($fout['vak'])) : ?><p class="err"><?php echo e($fout['vak']); ?></p><?php endif; ?>
  </div>
  <div class="schakel">
    <input type="checkbox" id="in_gids" name="in_gids" value="1" <?php echo $form['in_gids'] !== '' ? 'checked' : ''; ?>>
    <label for="in_gids"><?php echo e(t('gids.optin_short')); ?></label>
  </div>
  <?php if ($form['in_gids'] !== '' && $form['vak'] !== '') : ?>
    <p class="help" style="margin-top:8px"><?php echo e(t('gids.listed_on', ['vak' => vak_kop($form['vak'])])); ?></p>
  <?php endif; ?>
</fieldset>

<fieldset>
  <legend><?php echo e(t('bewerk.section.pause')); ?></legend>
  <p class="legend-sub"><?php echo e(t('bewerk.pause.subtitle')); ?></p>
  <div class="schakel">
    <input type="checkbox" id="zichtbaar" name="zichtbaar" value="1" <?php echo $form['zichtbaar'] !== '' ? 'checked' : ''; ?>>
    <label for="zichtbaar"><?php echo e(t('bewerk.pause.toggle')); ?></label>
  </div>
  <?php if ($form['zichtbaar'] === '') : ?>
    <p class="pauze"><?php echo e(t('bewerk.pause.notice', ['url' => e($kaartUrl)])); ?></p>
  <?php endif; ?>
</fieldset>

<p class="vast">
  <b><?php echo e(t('bewerk.fixed.title')); ?></b> <?php echo e(t('bewerk.fixed.text')); ?>
</p>

<button type="submit" style="margin-top:22px"><?php echo e(t('shared.save')); ?></button>
<p class="foot"><?php echo e(t('bewerk.footer')); ?></p>
<div class="terug">
  <a href="<?php echo e($kaartUrl); ?>" target="_blank" rel="noopener"><?php echo e(t('shared.view_card')); ?></a>
  <a href="create.php"><?php echo e(t('shared.back_to_create')); ?></a>
  <a href="mailto:info@myfreemium.app"><?php echo e(t('shared.ask')); ?></a>
</div>

</form>
</div>
</body>
</html>
