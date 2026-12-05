<?php
/**
 * MyFreemium — zelftest
 * ------------------------------------------------------------------
 * Zoekt uit waarom het aanmeldformulier vastloopt.
 *
 * Dit bestand laadt lib.php pas aan het eind, zodat de uitslag ook
 * zichtbaar blijft als daar iets mis mee is.
 *
 * Toont geen wachtwoorden of klantgegevens. Haal het toch van de
 * server als je klaar bent.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$dir = __DIR__;
$r   = array();   // [gelukt, kop, uitleg]

function ok(&$r, $kop, $uitleg = '')
{
    $r[] = array(true, $kop, $uitleg);
}
function nee(&$r, $kop, $uitleg = '')
{
    $r[] = array(false, $kop, $uitleg);
}
function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ── 1. PHP ───────────────────────────────────────────────────── */

if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    ok($r, 'PHP ' . PHP_VERSION, 'Nieuw genoeg.');
} else {
    nee($r, 'PHP ' . PHP_VERSION, 'Te oud. Zet in je hostingpaneel PHP 7.4 of hoger aan.');
}

/* ── 2. Sessies, de meest waarschijnlijke boosdoener ──────────── */

$sesPad = ini_get('session.save_path');
$sesPad = $sesPad !== '' ? $sesPad : sys_get_temp_dir();

if (@session_start()) {
    $_SESSION['mf_test'] = 'werkt';
    session_write_close();
    session_start();
    if (isset($_SESSION['mf_test']) && $_SESSION['mf_test'] === 'werkt') {
        ok($r, 'Sessies werken', 'Waarden blijven bewaard tussen aanvragen.');
    } else {
        nee($r, 'Sessies bewaren niets',
            'De sessie start wel maar vergeet direct alles. Dit is precies waarom je formulier terugkomt zonder melding. Map: ' . e($sesPad));
    }
} else {
    nee($r, 'Sessies starten niet', 'Map: ' . e($sesPad) . '. Vraag je hosting om schrijfrechten daar.');
}

if (is_dir($sesPad) && !is_writable($sesPad)) {
    nee($r, 'Sessiemap is niet beschrijfbaar', e($sesPad));
}

/* ── 3. De bestanden ──────────────────────────────────────────── */

$verwacht = array(
    'lib.php'       => 18380,
    'create.php'    => 16530,
    'save_card.php' => 12710,
    'bewerk.php'    => 17700,
    'klanten.php'   => 13830,
    'index.php'     => 45550,
    'import.php'    => 15530,
);

foreach ($verwacht as $bestand => $grootte) {
    $pad = $dir . '/' . $bestand;
    if (!is_file($pad)) {
        nee($r, $bestand . ' ontbreekt', 'Dit bestand moet in deze map staan.');
        continue;
    }
    $echt = filesize($pad);
    $af   = abs($echt - $grootte);
    if ($af < 400) {
        ok($r, $bestand, number_format($echt / 1000, 2, ',', '.') . ' KB, klopt.');
    } else {
        nee($r, $bestand . ' is een oude versie',
            'Nu ' . number_format($echt / 1000, 2, ',', '.') . ' KB, verwacht ongeveer '
            . number_format($grootte / 1000, 2, ',', '.') . ' KB. Upload de nieuwste.');
    }
}

foreach (array('lib (1).php', 'save_card (1).php', 'create (1).php', 'wachtwoord.php') as $rommel) {
    if (is_file($dir . '/' . $rommel)) {
        nee($r, $rommel . ' staat er nog', 'Verwijder dit bestand.');
    }
}

/* ── 4. Dubbele functies, de klassieke fatale fout ────────────── */

$gezien = array();
$dubbel = array();
foreach (array('lib.php', 'save_card.php', 'bewerk.php', 'create.php', 'klanten.php', 'import.php') as $bestand) {
    $pad = $dir . '/' . $bestand;
    if (!is_file($pad)) {
        continue;
    }
    $inhoud = (string) file_get_contents($pad);
    preg_match_all('/^\s*function\s+(\w+)\s*\(/m', $inhoud, $m);
    foreach ($m[1] as $naam) {
        if ($naam === 'str_starts_with') {
            continue;   /* die staat achter een function_exists, dat mag */
        }
        if (isset($gezien[$naam]) && $gezien[$naam] !== $bestand && $bestand !== 'lib.php') {
            $dubbel[] = $naam . ' staat in ' . $gezien[$naam] . ' én in ' . $bestand;
        }
        if (!isset($gezien[$naam])) {
            $gezien[$naam] = $bestand;
        }
    }
}
/* alleen botsingen met lib.php zijn fataal */
$fataal = array();
if (is_file($dir . '/lib.php')) {
    preg_match_all('/^\s*function\s+(\w+)\s*\(/m', (string) file_get_contents($dir . '/lib.php'), $ml);
    $libFuncs = array_diff($ml[1], array('str_starts_with'));
    foreach (array('save_card.php', 'bewerk.php', 'create.php', 'klanten.php', 'import.php') as $bestand) {
        $pad = $dir . '/' . $bestand;
        if (!is_file($pad)) {
            continue;
        }
        preg_match_all('/^\s*function\s+(\w+)\s*\(/m', (string) file_get_contents($pad), $mb);
        $bots = array_intersect($libFuncs, array_diff($mb[1], array('str_starts_with')));
        foreach ($bots as $naam) {
            $fataal[] = $bestand . ' hergebruikt ' . $naam . '()';
        }
    }
}
if (empty($fataal)) {
    ok($r, 'Geen dubbele functies', 'Geen botsing tussen lib.php en de rest.');
} else {
    nee($r, 'Dubbele functies, dit geeft een wit scherm',
        implode('. ', $fataal) . '. Upload de nieuwste versie van dat bestand.');
}

/* ── 5. Mappen en rechten ─────────────────────────────────────── */

foreach (array('data' => $dir . '/data', 'data/admin' => $dir . '/data/admin') as $naam => $pad) {
    if (!is_dir($pad)) {
        nee($r, 'Map ' . $naam . ' bestaat niet', e($pad));
    } elseif (!is_writable($pad)) {
        nee($r, 'Map ' . $naam . ' is niet beschrijfbaar', 'Zet de rechten op 755 of 775.');
    } else {
        ok($r, 'Map ' . $naam, 'Bestaat en is beschrijfbaar.');
    }
}

/* ── 6. lib.php inladen, als laatste ──────────────────────────── */

$libOk = false;
if (is_file($dir . '/lib.php')) {
    require $dir . '/lib.php';
    $libOk = true;
    ok($r, 'lib.php geladen', 'Geen fout bij het inlezen.');

    if (defined('ADMIN_HASH')) {
        $h = ADMIN_HASH;
        if ($h === 'ZET-HIER-JE-HASH' || strpos($h, 'VERVANG') !== false) {
            nee($r, 'ADMIN_HASH staat nog op de voorbeeldwaarde', 'Je kunt nergens inloggen tot je hem vervangt.');
        } elseif (strpos($h, '$2y$') === 0 && strlen($h) === 60) {
            ok($r, 'ADMIN_HASH', 'Ziet eruit als een geldige hash.');
        } else {
            nee($r, 'ADMIN_HASH klopt niet', 'Een bcrypt-hash begint met $2y$ en is 60 tekens lang.');
        }
    }
    if (defined('ADMIN_DIR')) {
        $binnen = strpos(ADMIN_DIR, $dir) === 0;
        ok($r, 'ADMIN_DIR', e(ADMIN_DIR) . ($binnen ? ' (staat in je webroot, je .htaccess moet .json blokkeren)' : ' (buiten de webroot, netjes)'));
    }
}

$aantalFout = 0;
foreach ($r as $rij) {
    if (!$rij[0]) {
        $aantalFout++;
    }
}

/* ── 7. Sessie-heen-en-weer testen ────────────────────────────── */

$rondje = '';
if (isset($_POST['proef'])) {
    if (isset($_SESSION['mf_proef']) && hash_equals((string) $_SESSION['mf_proef'], (string) $_POST['proef'])) {
        $rondje = 'goed';
    } else {
        $rondje = 'mis';
    }
}
$proef = bin2hex(random_bytes(8));
$_SESSION['mf_proef'] = $proef;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Zelftest — MyFreemium</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&display=swap">
<style>
:root{--goed:#57C98A;--slecht:#FF8A8A;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;--hair:rgba(255,255,255,.08)}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;background:var(--ink);color:var(--paper);
  font:400 14.5px/1.6 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;padding:26px 20px 70px}
.wrap{max-width:760px;margin:0 auto}
h1{margin:0 0 6px;font-size:20px;font-weight:500}
.samen{margin:0 0 24px;font-size:14px;color:var(--muted)}
.samen b{color:var(--paper);font-weight:500}
.rij{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--hair)}
.rij:last-child{border:0}
.bol{width:8px;height:8px;border-radius:50%;flex:none;margin:8px 0 0}
.bol.j{background:var(--goed)}
.bol.n{background:var(--slecht)}
.kop{font-weight:500}
.kop.n{color:var(--slecht)}
.uit{display:block;font-size:13px;color:var(--muted);margin:2px 0 0}
.proef{margin:28px 0 0;padding:18px 20px;border-radius:13px;background:rgba(255,255,255,.035);
  border:1px solid var(--hair)}
.proef h2{margin:0 0 6px;font-size:15px;font-weight:500}
.proef p{margin:0 0 12px;font-size:13.5px;color:var(--muted)}
button{padding:11px 20px;border:0;border-radius:10px;cursor:pointer;background:#39E09B;
  color:#04170F;font-family:inherit;font-size:14px;font-weight:600}
.vonnis{margin:14px 0 0;padding:12px 15px;border-radius:10px;font-size:13.5px}
.vonnis.j{background:rgba(87,201,138,.12);border:1px solid rgba(87,201,138,.3);color:#B9F3D6}
.vonnis.n{background:rgba(255,120,120,.1);border:1px solid rgba(255,120,120,.3);color:#FFC9C9}
.slot{margin:26px 0 0;padding:16px 18px;border-radius:12px;background:rgba(255,255,255,.03);
  border:1px solid var(--hair);font-size:12.5px;color:var(--muted)}
.slot b{color:#C7CCD4;font-weight:500}
</style>
</head>
<body>
<div class="wrap">

<h1>Zelftest</h1>
<p class="samen">
  <?php if ($aantalFout === 0) : ?>
    Alles in orde. <b>Geen problemen gevonden.</b>
  <?php else : ?>
    <b><?php echo $aantalFout; ?> <?php echo $aantalFout === 1 ? 'punt' : 'punten'; ?></b> die aandacht nodig hebben. Die staan hieronder in rood.
  <?php endif; ?>
</p>

<?php foreach ($r as $rij) : ?>
  <div class="rij">
    <span class="bol <?php echo $rij[0] ? 'j' : 'n'; ?>"></span>
    <span>
      <span class="kop <?php echo $rij[0] ? '' : 'n'; ?>"><?php echo $rij[1]; ?></span>
      <?php if ($rij[2] !== '') : ?><span class="uit"><?php echo $rij[2]; ?></span><?php endif; ?>
    </span>
  </div>
<?php endforeach; ?>

<div class="proef">
  <h2>De echte proef</h2>
  <p>Dit doet precies wat je aanmeldformulier doet: een waarde in de sessie zetten, een formulier versturen en kijken of hij er aan de andere kant nog is. Gaat dit mis, dan is dat de oorzaak van je vastlopende formulier.</p>
  <form method="post">
    <input type="hidden" name="proef" value="<?php echo e($proef); ?>">
    <button type="submit">Verstuur de proef</button>
  </form>
  <?php if ($rondje === 'goed') : ?>
    <p class="vonnis j">Gelukt. De sessie overleeft een formulierverzending, dus daar ligt het niet.</p>
  <?php elseif ($rondje === 'mis') : ?>
    <p class="vonnis n">Mislukt. De sessie is onderweg kwijtgeraakt. Dit is de oorzaak: je aanmeldformulier keurt daardoor elke inzending af en stuurt je terug naar een leeg formulier zonder melding. Neem contact op met je hosting over de sessieopslag.</p>
  <?php endif; ?>
</div>

<p class="slot">
  <b>Zie je hierboven alles groen én slaagt de proef, maar hangt je formulier nog steeds?</b>
  Kijk dan in het foutenlogboek van je hostingpaneel. Zoek naar het tijdstip waarop je het formulier verstuurde.
  De regel die daar staat vertelt precies wat er misgaat.
  <br><br>
  <b>Haal dit bestand van de server</b> als je klaar bent.
</p>

</div>
</body>
</html>
