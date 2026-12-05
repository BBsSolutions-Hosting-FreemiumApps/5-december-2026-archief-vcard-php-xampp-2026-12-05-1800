<?php
/**
 * MyFreemium — aanmeldverwerking
 */
require __DIR__ . '/lib.php';
session_start();

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function post($k) { return isset($_POST[$k]) ? trim((string)$_POST[$k]) : ''; }
function terug(array $fout, array $oud) {
    $_SESSION['mf_fout'] = $fout;
    $_SESSION['mf_oud']  = $oud;
    header('Location: create.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Location: create.php'); exit; }

ensure_dirs();
$taal = lang_current();

$velden = array('pakket','username','name','role','company','brand','phone','email',
                'whatsapp','website','address','plaats','bio','extra_label','extra_link',
                'vak','in_gids','aangebracht_door','akkoord');
$oud = array();
foreach ($velden as $k) { $oud[$k] = post($k); }

$fout = array();

if (post('bedrijfsnaam2') !== '') { header('Location: create.php'); exit; }
if (post('token') === '' || !isset($_SESSION['mf_token']) || !hash_equals($_SESSION['mf_token'], post('token'))) {
    terug(array('algemeen' => t('create.expired')), $oud);
}
unset($_SESSION['mf_token']);

$pakketKey = post('pakket');
$pakket    = package_get($pakketKey);
if ($pakket === null) { $fout['pakket'] = t('create.pack_pick'); }

$slug = make_slug(post('username'));
$prob = slug_problem($slug);
if ($prob !== null) {
    $fout['username'] = $prob;
} elseif ($pakket !== null && $pakketKey !== 'gratis' && strpos($slug, '-') !== false) {
    $fout['username'] = t('err.slug_hyphen', array('voorstel' => str_replace('-', '', $slug)));
}

$card = build_card($oud, $fout);

$vak    = make_slug(post('vak'));
$inGids = post('in_gids') !== '';
if ($vak !== '' && !is_vak($vak)) { $vak = ''; }
if ($inGids && $vak === '') { $fout['vak'] = t('gids.trade_needed'); }

$door = make_slug(post('aangebracht_door'));
if ($door !== '') {
    if ($door === $slug) { $fout['aangebracht_door'] = t('ref.self'); $door = ''; }
    elseif (admin_load($door) === null) { $fout['aangebracht_door'] = t('ref.unknown'); $door = ''; }
}
if (post('akkoord') === '') { $fout['akkoord'] = t('create.consent_needed'); }
if (!empty($fout)) { terug($fout, $oud); }

$card['toon_reclame'] = true;
$card['zichtbaar']    = true;
$card['in_gids']      = $inGids;
$card['gids_vak']     = $vak;

if (!json_save(CARD_DIR . '/' . $slug . '.json', $card)) {
    terug(array('algemeen' => t('err.write')), $oud);
}

$nu    = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));
$token = make_token();

$rec = array(
    'slug'             => $slug,
    'naam'             => $card['name'],
    'email'            => $card['email'],
    'telefoon'         => isset($card['phone']) ? $card['phone'] : '',
    'pakket'           => $pakketKey,
    'prijs_jaar1'      => (float) $pakket['jaar1'],
    'prijs_jaar2'      => (float) $pakket['jaar2'],
    'betaald'          => $pakket['jaar1'] <= 0,
    'reclame'          => true,
    'aangebracht_door' => $door,
    'bewerk_token'     => $token,
    'start'            => $nu->format('Y-m-d'),
    'jaren'            => 1,
    'zichtbaar'        => true,
    'in_gids'          => $inGids,
    'vak'              => $vak,
    'bedrijf'          => isset($card['company']) ? $card['company'] : '',
    'plaats'           => isset($card['city']) ? $card['city'] : '',
    'url'              => card_url($slug, $pakketKey),
    'aangemeld_op'     => $nu->format('Y-m-d H:i'),
    'ip'               => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
);
admin_save($slug, $rec);

$bewerkLink = edit_url($slug, $token);
$eind       = expiry_of($rec);

/* mail naar klant */
$klantMail = $card['name'] . ",\n\n"
    . t('save.title') . "\n" . $rec['url'] . "\n\n"
    . t('save.link_head') . ":\n" . $bewerkLink . "\n\n"
    . t('save.expiry_body', array('datum' => ($eind ? $eind->format('d-m-Y') : ''), 'prijs' => euro($pakket['jaar2']), 'email' => $card['email'])) . "\n\n"
    . "MyFreemium\n";
@mail($card['email'], t('save.title') . ' — MyFreemium', $klantMail,
      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");

/* mail naar jezelf */
$eigenMail = "Nieuwe kaart: {$slug}\n\n"
    . "Naam:    {$card['name']}\n"
    . "Email:   {$card['email']}\n"
    . "Pakket:  {$pakket['naam']} (" . euro($pakket['jaar1']) . " eerste jaar)\n"
    . "Betaald: " . ($rec['betaald'] ? 'ja' : 'nee') . "\n"
    . "Aangebracht door: " . ($door !== '' ? $door : 'niemand') . "\n"
    . "Adres:   {$rec['url']}\n";
@mail('info@myfreemium.app', 'Nieuwe vCard: ' . $slug, $eigenMail,
      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");

$moetNog = $pakket['jaar1'] > 0;
?>
<!DOCTYPE html>
<html lang="<?php echo e($taal); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?php echo th('save.title'); ?> — MyFreemium</title>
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
  background:radial-gradient(70% 44% at 50% -6%,rgba(57,224,155,.16),transparent 70%)}
.box{position:relative;width:100%;max-width:540px}
.mark{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;
  background:rgba(57,224,155,.14);box-shadow:inset 0 0 0 1px rgba(57,224,155,.35);margin:0 0 20px}
.mark svg{width:20px;height:20px;color:var(--accent)}
h1{margin:0 0 10px;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
  font-size:clamp(25px,5.4vw,32px);line-height:1.15}
p{margin:0 0 14px;color:#C7CCD4}
.url{display:block;margin:20px 0 0;padding:16px 18px;border-radius:14px;
  background:rgba(57,224,155,.08);border:1px solid rgba(57,224,155,.22);
  color:var(--accent);font-size:16px;font-weight:500;text-decoration:none;word-break:break-all}
.sleutel{margin:12px 0 0;padding:16px 18px;border-radius:14px;
  background:rgba(255,255,255,.04);border:1px solid var(--hair)}
.sleutel h2{margin:0 0 6px;font-size:14px;font-weight:500}
.sleutel p{margin:0 0 10px;font-size:13px;color:var(--muted)}
.sleutel code{display:block;padding:11px 13px;border-radius:10px;background:rgba(0,0,0,.4);
  font:12px/1.5 ui-monospace,SFMono-Regular,Menlo,monospace;color:#BFE9D5;word-break:break-all}
.knoppen{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 0}
.btn{padding:9px 14px;border:0;border-radius:9px;cursor:pointer;text-decoration:none;
  display:inline-flex;align-items:center;gap:6px;
  background:rgba(255,255,255,.08);color:#C7CCD4;
  font:500 12.5px/1 "Archivo",ui-sans-serif,system-ui,sans-serif}
.btn:hover{background:rgba(255,255,255,.14);color:var(--paper)}
.list{margin:20px 0 0;padding:18px 20px;border-radius:14px;
  background:rgba(255,255,255,.035);border:1px solid var(--hair);font-size:13.5px;color:#BEC4CC}
.list h2{margin:0 0 4px;font-size:13px;font-weight:500;color:var(--paper)}
.list section{margin:0 0 14px;padding:0 0 14px;border-bottom:1px solid var(--hair)}
.list section:last-child{margin:0;padding:0;border:0}
.list a{color:var(--accent);text-decoration:none}
.terug{margin:24px 0 0;padding:16px 0 0;border-top:1px solid var(--hair);
  display:flex;gap:18px;flex-wrap:wrap;font-size:13px}
.terug a{color:var(--accent);text-decoration:none}
.talen{display:flex;gap:4px;justify-content:flex-end;margin:0 0 18px}
.taal{padding:6px 11px;border-radius:9px;text-decoration:none;font-size:12px;font-weight:600;
  letter-spacing:.03em;color:var(--muted);background:rgba(255,255,255,.04);
  border:1px solid var(--hair);transition:background .18s ease,color .18s ease}
.taal:hover{background:rgba(255,255,255,.09);color:var(--paper)}
.taal.aan{background:rgba(57,224,155,.13);border-color:rgba(57,224,155,.3);color:var(--accent)}
</style>
</head>
<body>
<div class="box">

<?php if (count(langs()) > 1) : ?>
  <nav class="talen">
    <?php foreach (langs() as $code) : ?>
      <?php if ($code === $taal) : ?>
        <span class="taal aan"><?php echo e(strtoupper($code)); ?></span>
      <?php else : ?>
        <a class="taal" href="<?php echo e(lang_url($code)); ?>"><?php echo e(strtoupper($code)); ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>

  <div class="mark">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round">
      <path d="m4.8 12.6 4.6 4.6L19.2 7.4"/>
    </svg>
  </div>

  <h1><?php echo th('save.title'); ?></h1>
  <p><?php echo th('save.lede'); ?></p>

  <a class="url" href="<?php echo e($rec['url']); ?>" target="_blank" rel="noopener">
    <?php echo e($rec['url']); ?>
  </a>

  <div class="sleutel">
    <h2><?php echo th('save.link_head'); ?></h2>
    <p><?php echo th('save.link_sub', array('email' => $card['email'])); ?></p>
    <code id="link"><?php echo e($bewerkLink); ?></code>
    <div class="knoppen">
      <button class="btn" type="button" id="kopieer">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
        <?php echo th('save.copy'); ?>
      </button>
      <a class="btn" href="<?php echo e($bewerkLink); ?>" target="_blank" rel="noopener">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
        <?php echo th('save.open_edit'); ?>
      </a>
    </div>
  </div>

  <div class="list">
    <?php if ($moetNog) : ?>
      <section>
        <h2><?php echo th('save.payment'); ?></h2>
        <?php echo th('save.payment_body', array('prijs' => euro($pakket['jaar1']))); ?>
      </section>
    <?php endif; ?>

    <section>
      <h2><?php echo th('save.expiry'); ?></h2>
      <?php echo th('save.expiry_body', array(
          'datum' => ($eind ? $eind->format('d-m-Y') : ''),
          'prijs' => euro($pakket['jaar2']),
          'email' => e($card['email']),
      )); ?>
    </section>

    <?php if ($moetNog) : ?>
      <section>
        <h2><?php echo th('save.ads'); ?></h2>
        <?php echo th('save.ads_body'); ?>
      </section>
    <?php endif; ?>

    <section>
      <h2><?php echo th('save.referral'); ?></h2>
      <?php echo t('save.referral_body', array(
          'pct'  => (int) REFERRAL_STEP,
          'max'  => (int) (REFERRAL_STEP * REFERRAL_MAX),
          'slug' => e($slug),
      )); ?>
    </section>

    <?php if ($inGids && $vak !== '') : ?>
      <section>
        <h2><?php echo th('save.in_gids'); ?></h2>
        <?php echo t('save.in_gids_body', array(
            'vak_url'   => e($vak),
            'vak_label' => e(vak_kop($vak)),
        )); ?>
      </section>
    <?php endif; ?>

    <?php if ($door !== '') : ?>
      <section><?php echo th('save.referred_by', array('door' => e($door))); ?></section>
    <?php endif; ?>
  </div>

  <div class="terug">
    <a href="create.php"><?php echo th('shared.back_to_create'); ?></a>
    <a href="bewerk.php"><?php echo th('shared.to_edit'); ?></a>
    <a href="mailto:info@myfreemium.app"><?php echo th('save.questions'); ?> info@myfreemium.app</a>
  </div>
</div>

<script>
(function () {
  var b = document.getElementById('kopieer');
  var orig = b.textContent.trim();
  b.addEventListener('click', function () {
    var t = document.getElementById('link').textContent.trim();
    if (navigator.clipboard) {
      navigator.clipboard.writeText(t).then(function () {
        b.textContent = '<?php echo e(t('save.copied')); ?>';
        setTimeout(function () { b.textContent = orig; }, 2200);
      });
    }
  });
})();
</script>
</body>
</html>
