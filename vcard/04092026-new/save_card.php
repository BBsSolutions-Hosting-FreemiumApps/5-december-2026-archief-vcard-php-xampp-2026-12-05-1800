<?php
/**
 * MyFreemium — verwerking van het aanmeldformulier
 * ------------------------------------------------------------------
 * Schrijft twee bestanden per klant:
 *   data/<slug>.json    de kaart zelf, wat index.php uitleest
 *   admin/<slug>.json   pakket, prijs, aanbrenger, vervaldatum
 *
 * De administratie staat apart, zodat er nooit per ongeluk een
 * e-mailadres of prijsafspraak op de publieke kaart belandt.
 */

require __DIR__ . '/lib.php';
session_start();

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function terug(array $fout, array $oud)
{
    $_SESSION['mf_fout'] = $fout;
    $_SESSION['mf_oud']  = $oud;
    header('Location: create.php');
    exit;
}

function post($key)
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: create.php');
    exit;
}

ensure_dirs();

$oud = array();
foreach (array('pakket', 'username', 'name', 'role', 'company', 'brand', 'phone', 'email',
               'whatsapp', 'website', 'address', 'bio', 'extra_label', 'extra_link',
               'aangebracht_door', 'akkoord') as $k) {
    $oud[$k] = post($k);
}

$fout = array();

/* ── spam en dubbele inzending ─────────────────────────────────── */

if (post('bedrijfsnaam2') !== '') {
    /* honeypot gevuld: stil laten doodlopen */
    header('Location: create.php');
    exit;
}
if (post('token') === '' || !isset($_SESSION['mf_token']) || !hash_equals($_SESSION['mf_token'], post('token'))) {
    $fout['algemeen'] = 'Je formulier was verlopen. Controleer je gegevens en verstuur nog een keer.';
    terug($fout, $oud);
}
unset($_SESSION['mf_token']);

/* ── pakket ────────────────────────────────────────────────────── */

$pakketKey = post('pakket');
$pakket    = package_get($pakketKey);
if ($pakket === null) {
    $fout['pakket'] = 'Kies een pakket.';
}

/* ── adres ─────────────────────────────────────────────────────── */

$slug = make_slug(post('username'));
$prob = slug_problem($slug);
if ($prob !== null) {
    $fout['username'] = $prob;
} elseif ($pakket !== null) {
    $woorden = slug_woorden($slug);
    if ($pakketKey === 'een_naam' && $woorden > 1) {
        $fout['username'] = 'Bij dit pakket hoort één naam zonder streepje. Kies bijvoorbeeld "' . e(str_replace('-', '', $slug)) . '".';
    } elseif ($pakketKey === 'twee_namen' && $woorden > 2) {
        $fout['username'] = 'Bij dit pakket horen maximaal twee namen met één streepje ertussen.';
    }
}

/* ── naam en e-mail ───────────────────────────────────────────── */

$name = post('name');
if ($name === '') {
    $fout['name'] = 'Vul je naam in.';
} elseif (mb_strlen($name) > 70) {
    $fout['name'] = 'Dat is wel een lange naam. Maximaal 70 tekens.';
}

$email = post('email');
if ($email === '') {
    $fout['email'] = 'Vul je e-mailadres in.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $fout['email'] = 'Dit e-mailadres klopt niet. Controleer het even.';
}

/* ── telefoon ─────────────────────────────────────────────────── */

function norm_tel($raw)
{
    $t = preg_replace('/[^\d+]/', '', (string) $raw);
    if ($t === '' || $t === null) {
        return '';
    }
    if (str_starts_with($t, '00')) {
        $t = '+' . substr($t, 2);
    } elseif (str_starts_with($t, '0')) {
        $t = '+31' . substr($t, 1);
    } elseif (!str_starts_with($t, '+')) {
        $t = '+31' . $t;
    }
    return $t;
}

$phone = post('phone');
if ($phone !== '') {
    $phone = norm_tel($phone);
    if (strlen(preg_replace('/\D/', '', $phone)) < 9) {
        $fout['phone'] = 'Dit telefoonnummer lijkt niet compleet.';
    }
}

$whatsapp = post('whatsapp');
if ($whatsapp !== '') {
    $whatsapp = ltrim(norm_tel($whatsapp), '+');
    if (strlen($whatsapp) < 9) {
        $whatsapp = '';
    }
}

/* ── urls ─────────────────────────────────────────────────────── */

function norm_url($raw)
{
    $u = trim((string) $raw);
    if ($u === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $u)) {
        $u = 'https://' . ltrim($u, '/');
    }
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : false;
}

$website = norm_url(post('website'));
if ($website === false) {
    $fout['website'] = 'Deze website-url klopt niet. Begin met https://';
    $website = '';
}

$extraLabel = post('extra_label');
$extraLink  = norm_url(post('extra_link'));
if ($extraLink === false) {
    $fout['extra_link'] = 'Deze link klopt niet. Begin met https://';
    $extraLink = '';
}
if ($extraLabel !== '' && $extraLink === '') {
    $fout['extra_link'] = 'Je gaf de knop een naam maar nog geen link.';
}
if ($extraLink !== '' && $extraLabel === '') {
    $extraLabel = 'Meer info';
}

/* ── kleur ────────────────────────────────────────────────────── */

$brand = strtolower(post('brand'));
if ($brand !== '') {
    if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/', $brand, $m)) {
        $h = $m[1];
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        $brand = '#' . $h;
    } else {
        $brand = '';
    }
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

/* ── akkoord ──────────────────────────────────────────────────── */

if (post('akkoord') === '') {
    $fout['akkoord'] = 'Vink dit aan om verder te gaan.';
}

if (!empty($fout)) {
    terug($fout, $oud);
}

/* ══════════════════════════════════════════════════════════════════
   De kaart zelf
   ══════════════════════════════════════════════════════════════════ */

$card = array();
$card['name'] = $name;
if (post('role') !== '') {
    $card['role'] = post('role');
}
if (post('company') !== '') {
    $card['company'] = post('company');
}
if (post('bio') !== '') {
    $card['bio'] = mb_substr(post('bio'), 0, 120);
}
if ($brand !== '') {
    $card['brand'] = $brand;
}
if ($phone !== '') {
    $card['phone'] = $phone;
}
$card['email'] = $email;
if ($website !== '') {
    $card['website'] = $website;
}
if ($whatsapp !== '') {
    $card['whatsapp'] = $whatsapp;
}
$address = post('address');
if ($address !== '') {
    $card['address'] = $address;
}

/* Knoppen opbouwen uit wat er is ingevuld. */
$buttons = array();
if ($phone !== '') {
    $buttons[] = array('label' => 'Bellen', 'icon' => 'fas fa-phone', 'url' => 'tel:' . $phone);
}
$buttons[] = array('label' => 'Mail', 'icon' => 'fas fa-envelope', 'url' => 'mailto:' . $email);
if ($website !== '') {
    $buttons[] = array('label' => 'Website', 'icon' => 'fas fa-globe', 'url' => $website);
}
if ($address !== '') {
    $buttons[] = array(
        'label' => 'Route',
        'icon'  => 'fas fa-map-marker-alt',
        'url'   => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address),
    );
}
if ($whatsapp !== '') {
    $buttons[] = array('label' => 'WhatsApp', 'icon' => 'fab fa-whatsapp', 'url' => 'https://wa.me/' . $whatsapp);
}
if ($extraLink !== '') {
    $buttons[] = array('label' => $extraLabel, 'icon' => 'fas fa-file', 'url' => $extraLink);
}
$card['buttons'] = $buttons;

/* Reclame staat aan in het eerste jaar. Bij een betaald pakket mag hij
   er vanaf het tweede jaar af, dat zet je in klanten.php om. */
$card['toon_reclame'] = true;

if (!json_save(CARD_DIR . '/' . $slug . '.json', $card)) {
    $fout['algemeen'] = 'Ik kon de kaart niet wegschrijven. Mail me even, dan zet ik hem met de hand klaar.';
    terug($fout, $oud);
}

/* ══════════════════════════════════════════════════════════════════
   De administratie
   ══════════════════════════════════════════════════════════════════ */

$nu = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));

$rec = array(
    'slug'             => $slug,
    'naam'             => $name,
    'email'            => $email,
    'telefoon'         => $phone,
    'pakket'           => $pakketKey,
    'prijs_jaar1'      => (float) $pakket['jaar1'],
    'prijs_jaar2'      => (float) $pakket['jaar2'],
    'betaald'          => $pakket['jaar1'] <= 0,   /* gratis pakket staat meteen op betaald */
    'reclame'          => true,
    'aangebracht_door' => $door,
    'start'            => $nu->format('Y-m-d'),
    'jaren'            => 1,
    'url'              => $pakketKey === 'gratis'
        ? CARD_BASE . $slug
        : 'https://' . $slug . '.myfreemium.app',
    'aangemeld_op'     => $nu->format('Y-m-d H:i'),
    'ip'               => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
);

admin_save($slug, $rec);

/* ── melding naar jezelf ──────────────────────────────────────── */

$bericht = "Nieuwe kaart: {$slug}\n\n"
    . "Naam:      {$name}\n"
    . "E-mail:    {$email}\n"
    . "Pakket:    {$pakket['naam']} (" . euro($pakket['jaar1']) . " eerste jaar)\n"
    . "Betaald:   " . ($rec['betaald'] ? 'ja' : 'nee, factuur sturen') . "\n"
    . "Aangebracht door: " . ($door !== '' ? $door : 'niemand') . "\n"
    . "Adres:     {$rec['url']}\n";
@mail('info@myfreemium.app', 'Nieuwe vCard: ' . $slug, $bericht,
      "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");

$prijs   = $pakket['jaar1'];
$moetNog = $prijs > 0;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Je kaart staat online — MyFreemium</title>
<meta name="robots" content="noindex">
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
.box{position:relative;width:100%;max-width:520px}
.mark{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;
  background:rgba(57,224,155,.14);box-shadow:inset 0 0 0 1px rgba(57,224,155,.35);margin:0 0 20px}
.mark svg{width:20px;height:20px;color:var(--accent)}
h1{margin:0 0 10px;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
  font-size:clamp(25px,5.4vw,32px);line-height:1.15}
p{margin:0 0 14px;color:#C7CCD4}
.url{display:block;margin:20px 0;padding:16px 18px;border-radius:14px;
  background:rgba(57,224,155,.08);border:1px solid rgba(57,224,155,.22);
  color:var(--accent);font-size:16px;font-weight:500;text-decoration:none;word-break:break-all}
.list{margin:22px 0 0;padding:18px 20px;border-radius:14px;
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
  <p>Hij is meteen bruikbaar. Open hem op je telefoon, tik op de knop bovenaan en kijk of je gegevens goed in je contacten landen.</p>

  <a class="url" href="<?php echo e($rec['url']); ?>"><?php echo e($rec['url']); ?></a>

  <div class="list">
    <?php if ($moetNog) : ?>
      <p><b>Betaling.</b> Je krijgt binnen een dag een factuur van <?php echo e(euro($prijs)); ?> voor het eerste jaar. Je kaart blijft in de tussentijd gewoon staan.</p>
    <?php endif; ?>
    <p><b>Na een jaar.</b> Op <?php echo e(expiry_of($rec) ? expiry_of($rec)->format('j-n-Y') : ''); ?> stopt de kaart, tenzij je verlengt voor <?php echo e(euro($pakket['jaar2'])); ?> per jaar. Er wordt niets automatisch afgeschreven. Je krijgt een maand vooraf een herinnering op <?php echo e($email); ?>.</p>
    <?php if ($pakket['jaar1'] > 0) : ?>
      <p><b>De regel onderaan.</b> Vanaf het tweede jaar mag mijn naam eronder weg, zonder extra kosten. Even mailen is genoeg.</p>
    <?php endif; ?>
    <p><b>Korting verdienen.</b> Brengt iemand via jou een betaald pakket af, dan gaat er <?php echo (int) REFERRAL_STEP; ?>% van je verlenging af. Bij twee is dat <?php echo (int) (REFERRAL_STEP * REFERRAL_MAX); ?>%, het maximum. Laat ze bij het aanmelden <b><?php echo e($slug); ?></b> invullen bij "aangebracht door".</p>
    <?php if ($door !== '') : ?>
      <p><b>Aangebracht door <?php echo e($door); ?>.</b> Dat is geregistreerd. Zodra je betaling binnen is, krijgt die korting op de eigen verlenging.</p>
    <?php endif; ?>
  </div>

  <p style="margin:22px 0 0;font-size:13px;color:var(--muted)">Iets verkeerd ingevuld? Mail <a href="mailto:info@myfreemium.app">info@myfreemium.app</a> en ik pas het aan.</p>
</div>
</body>
</html>
