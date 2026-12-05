<?php
/**
 * MyFreemium — zelftest v3
 * Verwijder dit bestand na gebruik.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$dir = __DIR__;
$r   = [];

function ok(&$r, $k, $u = '') { $r[] = [true,  $k, $u]; }
function nee(&$r, $k, $u = '') { $r[] = [false, $k, $u]; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }

/* PHP-versie */
version_compare(PHP_VERSION,'7.4.0','>=')
    ? ok($r,'PHP '.PHP_VERSION)
    : nee($r,'PHP '.PHP_VERSION,'Minimaal 7.4 vereist.');

/* Sessies */
if (@session_start()) {
    $_SESSION['mf_t'] = 'ok';
    session_write_close();
    session_start();
    isset($_SESSION['mf_t']) && $_SESSION['mf_t'] === 'ok'
        ? ok($r,'Sessies werken')
        : nee($r,'Sessies bewaren niets','Formulieren mislukken. Neem contact op met hosting.');
} else {
    nee($r,'Sessies starten niet');
}

/* Bestanden — check op inhoud */
$check = [
    'lib.php'       => ["function t(",         'taalfuncties'],
    'vakken.php'    => ['timmermannen',         'de vakkenlijst'],
    'gids.php'      => ['gids_lijst',           'de gids'],
    'index.php'     => ['IN DE GIDS',           'het gids-blok'],
    'create.php'    => ["th('create.title')",   'de taalsleutels'],
    'save_card.php' => ['$card[\'in_gids\']',  'gids-opslag'],
    'bewerk.php'    => ['Je kaart pauzeren',    'de pauzeschakelaar'],
    'klanten.php'   => ['value="pauze"',        'pauze-knop'],
    'import.php'    => ['PRULLENBAK',           'het importscript'],
];
foreach ($check as $f => [$zoek, $naam]) {
    $pad = $dir.'/'.$f;
    if (!is_file($pad)) {
        nee($r, $f.' ontbreekt', 'Hoort in /vcard/');
    } elseif (strpos(file_get_contents($pad), $zoek) === false) {
        nee($r, $f.' is een oude versie', "Mist: $naam — upload nieuwste versie.");
    } else {
        ok($r, $f, number_format(filesize($pad)/1000, 2, ',', '.').' KB');
    }
}

/* Overblijfselen */
$rommel = ['wachtwoord.php','fix_gids.php','fix_alle_gids.php','forceer_gids.php',
           'patch_index.php','fix_nu.php','definitief.php','debug_bmob.php',
           'test_save.php','test_index.php','test_gids.php','toon_html.php',
           'check_save2.php','check_benniedom.php','fix_benniedom.php','reset-opcache.php'];
foreach ($rommel as $rom) {
    if (is_file($dir.'/'.$rom)) {
        nee($r, $rom.' staat er nog', 'Verwijder dit bestand.');
    }
}

/* Mappen */
foreach (['data' => $dir.'/data', 'data/admin' => $dir.'/data/admin', 'lang' => $dir.'/lang'] as $naam => $pad) {
    if (!is_dir($pad))          nee($r, "Map $naam bestaat niet");
    elseif (!is_writable($pad)) nee($r, "Map $naam niet beschrijfbaar", 'Rechten 755.');
    else                        ok($r,  "Map $naam");
}

/* lang-bestanden */
foreach (['en','nl'] as $code) {
    $pad = $dir.'/lang/'.$code.'.php';
    if (!is_file($pad)) { nee($r, "lang/$code.php ontbreekt"); continue; }
    preg_match_all("/^\s*'([\w.]+)'\s*=>/m", file_get_contents($pad), $m);
    $n = count($m[1]);
    $n >= 100
        ? ok($r,  "lang/$code.php", "$n sleutels")
        : nee($r, "lang/$code.php te weinig sleutels", "Gevonden: $n, verwacht ≥ 100.");
}

/* lib.php inladen */
if (is_file($dir.'/lib.php')) {
    require $dir.'/lib.php';
    ok($r,'lib.php geladen');
    if (defined('ADMIN_HASH')) {
        $h = ADMIN_HASH;
        (strpos($h,'ZET-HIER') !== false || strpos($h,'VERVANG') !== false)
            ? nee($r,'ADMIN_HASH','Nog de voorbeeldwaarde. Inloggen werkt niet.')
            : ok($r,'ADMIN_HASH','Hash aanwezig.');
    }
    if (defined('ADMIN_DIR')) ok($r,'ADMIN_DIR', e(ADMIN_DIR));

    /* Dubbele functies */
    $libFn = [];
    preg_match_all('/^\s*function\s+(\w+)\s*\(/m', file_get_contents($dir.'/lib.php'), $lm);
    foreach ($lm[1] as $fn) { $libFn[$fn] = true; }
    $fataal = [];
    foreach (['save_card.php','bewerk.php','create.php','klanten.php','import.php'] as $f) {
        $pad = $dir.'/'.$f;
        if (!is_file($pad)) continue;
        preg_match_all('/^\s*function\s+(\w+)\s*\(/m', file_get_contents($pad), $bm);
        foreach ($bm[1] as $fn) {
            if (isset($libFn[$fn]) && $fn !== 'str_starts_with' && $fn !== 'e') {
                $fataal[] = "$f: $fn()";
            }
        }
    }
    empty($fataal)
        ? ok($r,'Geen dubbele functies')
        : nee($r,'Dubbele functies', implode(', ', $fataal));
}

/* Sessie-proef */
$proef  = bin2hex(random_bytes(8));
$_SESSION['mf_proef'] = $proef;
$rondje = '';
if (isset($_POST['proef'])) {
    $rondje = (isset($_SESSION['mf_proef2']) && hash_equals($_SESSION['mf_proef2'], $_POST['proef']))
        ? 'goed' : 'mis';
}
$_SESSION['mf_proef2'] = $proef;

$fouten = count(array_filter($r, fn($x) => !$x[0]));
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Zelftest — MyFreemium</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&display=swap">
<style>
:root{--g:#57C98A;--r:#FF8A8A;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;--hair:rgba(255,255,255,.08)}
*{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;background:var(--ink);color:var(--paper);
  font:400 14.5px/1.6 "Archivo",ui-sans-serif,system-ui,sans-serif;padding:26px 20px 70px}
.wrap{max-width:760px;margin:0 auto}
h1{margin:0 0 6px;font-size:20px;font-weight:500}
.samen{margin:0 0 24px;font-size:14px;color:var(--muted)}
.samen b{color:var(--paper)}
.rij{display:flex;gap:12px;padding:11px 0;border-bottom:1px solid var(--hair)}
.bol{width:8px;height:8px;border-radius:50%;flex:none;margin:7px 0 0}
.j{background:var(--g)}.n{background:var(--r)}
.kop{font-weight:500}.kop.n{color:var(--r)}
.uit{display:block;font-size:13px;color:var(--muted);margin:2px 0 0}
.proef{margin:28px 0 0;padding:18px 20px;border-radius:13px;
  background:rgba(255,255,255,.035);border:1px solid var(--hair)}
.proef h2{margin:0 0 6px;font-size:15px;font-weight:500}
.proef p{margin:0 0 12px;font-size:13.5px;color:var(--muted)}
button{padding:11px 20px;border:0;border-radius:10px;cursor:pointer;
  background:#39E09B;color:#04170F;font-family:inherit;font-size:14px;font-weight:600}
.vonnis{margin:14px 0 0;padding:12px 15px;border-radius:10px;font-size:13.5px}
.vj{background:rgba(87,201,138,.12);border:1px solid rgba(87,201,138,.3);color:#B9F3D6}
.vn{background:rgba(255,120,120,.1);border:1px solid rgba(255,120,120,.3);color:#FFC9C9}
.slot{margin:26px 0 0;padding:16px 18px;border-radius:12px;
  background:rgba(255,255,255,.03);border:1px solid var(--hair);font-size:12.5px;color:var(--muted)}
</style>
</head>
<body>
<div class="wrap">
<h1>Zelftest</h1>
<p class="samen">
<?php if ($fouten === 0) : ?>
  <b>Alles in orde.</b> Geen problemen gevonden.
<?php else : ?>
  <b><?= $fouten ?> <?= $fouten === 1 ? 'punt' : 'punten' ?></b> die aandacht nodig hebben.
<?php endif; ?>
</p>

<?php foreach ($r as [$ok, $kop, $uit]) : ?>
<div class="rij">
  <span class="bol <?= $ok ? 'j' : 'n' ?>"></span>
  <span>
    <span class="kop <?= $ok ? '' : 'n' ?>"><?= e($kop) ?></span>
    <?php if ($uit !== '') : ?><span class="uit"><?= e($uit) ?></span><?php endif; ?>
  </span>
</div>
<?php endforeach; ?>

<div class="proef">
  <h2>Sessie-proef</h2>
  <p>Doet precies wat het aanmeldformulier doet. Mislukt dit, dan keert elk formulier leeg terug zonder melding.</p>
  <form method="post">
    <input type="hidden" name="proef" value="<?= e($proef) ?>">
    <button type="submit">Verstuur de proef</button>
  </form>
  <?php if ($rondje === 'goed') : ?>
    <p class="vonnis vj">Gelukt — sessies werken correct.</p>
  <?php elseif ($rondje === 'mis') : ?>
    <p class="vonnis vn">Mislukt — sessies gaan verloren. Neem contact op met je hosting.</p>
  <?php endif; ?>
</div>

<p class="slot"><b>Haal dit bestand van de server</b> als je klaar bent met controleren.</p>
</div>
</body>
</html>