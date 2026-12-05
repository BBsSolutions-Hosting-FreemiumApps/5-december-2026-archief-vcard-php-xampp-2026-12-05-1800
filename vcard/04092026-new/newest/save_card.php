<?php
/**
 * MyFreemium — verwerking van het aanmeldformulier
 * ------------------------------------------------------------------
 * Schrijft twee bestanden per klant:
 *   data/<slug>.json    de kaart zelf, wat index.php uitleest
 *   <ADMIN_DIR>/<slug>.json   pakket, prijs, aanbrenger, bewerklink
 *
 * Het opschonen van de velden gebeurt in lib.php, zodat een
 * aanmelding en een latere wijziging via bewerk.php exact
 * hetzelfde worden behandeld.
 */

require __DIR__ . '/lib.php';
session_start();

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post($key)
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
}

function terug(array $fout, array $oud)
{
    $_SESSION['mf_fout'] = $fout;
    $_SESSION['mf_oud']  = $oud;
    header('Location: create.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: create.php');
    exit;
}

ensure_dirs();

$velden = array('pakket', 'username', 'name', 'role', 'company', 'brand', 'phone', 'email',
                'whatsapp', 'website', 'address', 'plaats', 'bio', 'extra_label', 'extra_link',
                'vak', 'in_gids', 'aangebracht_door', 'akkoord');
$oud = array();
foreach ($velden as $k) {
    $oud[$k] = post($k);
}

$fout = array();

/* ── spam en verlopen formulier ───────────────────────────────── */

if (post('bedrijfsnaam2') !== '') {
    header('Location: create.php');
    exit;
}
if (post('token') === '' || !isset($_SESSION['mf_token']) || !hash_equals($_SESSION['mf_token'], post('token'))) {
    terug(array('algemeen' => 'Je formulier was verlopen. Controleer je gegevens en verstuur nog een keer.'), $oud);
}
unset($_SESSION['mf_token']);

/* ── pakket ───────────────────────────────────────────────────── */

$pakketKey = post('pakket');
$pakket    = package_get($pakketKey);
if ($pakket === null) {
    $fout['pakket'] = 'Kies een pakket.';
}

/* ── adres ────────────────────────────────────────────────────── */

$slug = make_slug(post('username'));
$prob = slug_problem($slug);
if ($prob !== null) {
    $fout['username'] = $prob;
} elseif ($pakketKey !== 'gratis' && strpos($slug, '-') !== false) {
    /* Een streepje mag technisch wel in een subdomein, maar het maakt
       het adres lastig door te geven aan de telefoon. */
    $fout['username'] = 'Voor een subdomein is een naam zonder streepje handiger. Kies bijvoorbeeld "'
        . str_replace('-', '', $slug) . '".';
}

/* ── de kaart zelf ────────────────────────────────────────────── */

$card = build_card($oud, $fout);

/* ── gids ─────────────────────────────────────────────────────── */

$vak    = make_slug(post('vak'));
$inGids = post('in_gids') !== '';
if ($vak !== '' && !is_vak($vak)) {
    $vak = '';
}
if ($inGids && $vak === '') {
    $fout['vak'] = 'Kies een vakgebied, anders weet ik niet op welke gidspagina je thuishoort.';
}

/* ── aanbrenger ───────────────────────────────────────────────── */

$door = make_slug(post('aangebracht_door'));
if ($door !== '') {
    if ($door === $slug) {
        $fout['aangebracht_door'] = 'Je kunt jezelf niet aanbrengen.';
        $door = '';
    } elseif (admin_load($door) === null) {
        $fout['aangebracht_door'] = 'Dit adres ken ik niet. Controleer de spelling of laat het veld leeg.';
        $door = '';
    }
}

if (post('akkoord') === '') {
    $fout['akkoord'] = 'Vink dit aan om verder te gaan.';
}

if (!empty($fout)) {
    terug($fout, $oud);
}

/* ── wegschrijven ─────────────────────────────────────────────── */

$card['toon_reclame'] = true;
$card['zichtbaar']    = true;

if (!json_save(CARD_DIR . '/' . $slug . '.json', $card)) {
    terug(array('algemeen' => 'Ik kon de kaart niet wegschrijven. Mail info@myfreemium.app, dan zet ik hem met de hand klaar.'), $oud);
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

/* ── mail naar de klant met zijn bewerklink ───────────────────── */

$klantMail = "Hoi {$card['name']},\n\n"
    . "Je digitale visitekaart staat online:\n{$rec['url']}\n\n"
    . "Wil je later iets aanpassen, gebruik dan deze persoonlijke link:\n{$bewerkLink}\n\n"
    . "Bewaar hem goed. Iedereen met deze link kan je kaart wijzigen, dus stuur hem niet door.\n"
    . "Kwijt? Vraag een nieuwe aan op " . CARD_BASE . "bewerk.php\n\n"
    . "Je kaart stopt op " . (expiry_of($rec) ? expiry_of($rec)->format('j-n-Y') : '') . " tenzij je verlengt.\n"
    . "Er wordt niets automatisch afgeschreven. Je krijgt vooraf een herinnering.\n\n"
    . "Groet,\nMyFreemium\n";
@mail($card['email'], 'Je vCard staat online', $klantMail,
      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");

/* ── melding naar jezelf ──────────────────────────────────────── */

$eigenMail = "Nieuwe kaart: {$slug}\n\n"
    . "Naam:    {$card['name']}\n"
    . "E-mail:  {$card['email']}\n"
    . "Pakket:  {$pakket['naam']} (" . euro($pakket['jaar1']) . " eerste jaar)\n"
    . "Betaald: " . ($rec['betaald'] ? 'ja' : 'nee, factuur sturen') . "\n"
    . "Aangebracht door: " . ($door !== '' ? $door : 'niemand') . "\n"
    . "Adres:   {$rec['url']}\n";
@mail('info@myfreemium.app', 'Nieuwe vCard: ' . $slug, $eigenMail,
      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");

$moetNog = $pakket['jaar1'] > 0;
$eind    = expiry_of($rec);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title>Je kaart staat online — MyFreemium</title>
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
.sleutel h2{margin:0 0 6px;font-size:14px;font-weight:500;color:var(--paper)}
.sleutel p{margin:0 0 10px;font-size:13px;color:var(--muted)}
.sleutel code{display:block;padding:11px 13px;border-radius:10px;background:rgba(0,0,0,.4);
  font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:#BFE9D5;
  word-break:break-all;line-height:1.5}
.knoppen{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0 0}
.kopieer{padding:9px 14px;border:0;border-radius:9px;cursor:pointer;text-decoration:none;
  display:inline-flex;align-items:center;
  background:rgba(255,255,255,.08);color:#C7CCD4;font-family:inherit;font-size:12.5px;font-weight:500}
.kopieer:hover{background:rgba(255,255,255,.14);color:var(--paper)}
.terug{margin:24px 0 0;padding-top:18px;border-top:1px solid var(--hair);
  display:flex;gap:18px;flex-wrap:wrap;font-size:13px}
.terug a{color:var(--accent);text-decoration:none}
.terug a:hover{text-decoration:underline}
.list{margin:20px 0 0;padding:18px 20px;border-radius:14px;
  background:rgba(255,255,255,.035);border:1px solid var(--hair);font-size:13.5px;color:#BEC4CC}
.list b{color:var(--paper);font-weight:500}
.list p{margin:0 0 10px}
.list p:last-child{margin:0}
a{color:var(--accent)}
</style>
</head>
<body>
<div class="box">
  <div class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
    stroke-linecap="round" stroke-linejoin="round"><path d="m4.8 12.6 4.6 4.6L19.2 7.4"/></svg></div>

  <h1>Je kaart staat online</h1>
  <p>Open hem op je telefoon, tik op de knop bovenaan en kijk of je gegevens goed in je contacten landen.</p>

  <a class="url" href="<?php echo e($rec['url']); ?>" target="_blank" rel="noopener"><?php echo e($rec['url']); ?></a>

  <div class="sleutel">
    <h2>Je persoonlijke bewerklink</h2>
    <p>Hiermee pas je je kaart later zelf aan. Bewaar hem, want er is geen wachtwoord: wie deze link heeft, kan je kaart wijzigen. Ik heb hem ook naar <?php echo e($card['email']); ?> gestuurd.</p>
    <code id="link"><?php echo e($bewerkLink); ?></code>
    <div class="knoppen">
      <button class="kopieer" type="button" id="kopieer">Kopieer de link</button>
      <a class="kopieer" href="<?php echo e($bewerkLink); ?>" target="_blank" rel="noopener">Open de bewerkpagina</a>
    </div>
  </div>

  <div class="list">
    <?php if ($moetNog) : ?>
      <p><b>Betaling.</b> Je krijgt binnen een dag een factuur van <?php echo e(euro($pakket['jaar1'])); ?> voor het eerste jaar. Je kaart blijft in de tussentijd gewoon staan.</p>
    <?php endif; ?>
    <p><b>Na een jaar.</b> Op <?php echo e($eind ? $eind->format('j-n-Y') : ''); ?> stopt de kaart, tenzij je verlengt voor <?php echo e(euro($pakket['jaar2'])); ?> per jaar. Er wordt niets automatisch afgeschreven.</p>
    <?php if ($moetNog) : ?>
      <p><b>De regel onderaan.</b> Vanaf het tweede jaar mag mijn naam eronder weg, zonder extra kosten.</p>
    <?php endif; ?>
    <p><b>Korting verdienen.</b> Brengt iemand via jou een betaald pakket af, dan gaat er <?php echo (int) REFERRAL_STEP; ?>% van je verlenging af. Bij twee is dat <?php echo (int) (REFERRAL_STEP * REFERRAL_MAX); ?>%, het maximum. Laat ze bij het aanmelden <b><?php echo e($slug); ?></b> invullen bij "aangebracht door".</p>
    <?php if ($inGids && $vak !== '') : ?>
      <p><b>Je staat in de gids</b> onder <a href="<?php echo e($vak); ?>"><?php echo e(vak_kop($vak)); ?></a>. Wil je er weer uit, dan zet je dat uit op je bewerkpagina.</p>
    <?php endif; ?>
    <?php if ($door !== '') : ?>
      <p><b>Aangebracht door <?php echo e($door); ?>.</b> Dat is geregistreerd.</p>
    <?php endif; ?>
  </div>

  <div class="terug">
    <a href="create.php">Nog een kaart aanmaken</a>
    <a href="bewerk.php">Je kaart later aanpassen</a>
    <a href="mailto:info@myfreemium.app">Een vraag stellen</a>
  </div>
</div>

<script>
document.getElementById('kopieer').addEventListener('click', function () {
  var t = document.getElementById('link').textContent.trim();
  var b = this;
  if (navigator.clipboard) {
    navigator.clipboard.writeText(t).then(function () {
      b.textContent = 'Gekopieerd';
      setTimeout(function () { b.textContent = 'Kopieer de link'; }, 2200);
    });
  }
});
</script>
</body>
</html>
