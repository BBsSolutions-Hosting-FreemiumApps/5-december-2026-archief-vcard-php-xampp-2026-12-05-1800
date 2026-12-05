<?php
/**
 * MyFreemium — bestaande kaarten inlezen
 * ------------------------------------------------------------------
 * Eenmalig hulpje. Loopt door data/*.json, laat zien welke kaarten
 * nog geen administratie hebben, en laat je per regel kiezen wat
 * ermee moet gebeuren.
 *
 * Verwijdert nooit iets. Opruimen betekent verplaatsen naar
 * data/_prullenbak/, dus je kunt altijd terug.
 *
 * Verwijder dit bestand van de server zodra je klaar bent.
 */

require __DIR__ . '/lib.php';
session_start();

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

define('PRULLENBAK', CARD_DIR . '/_prullenbak');

/* ── inloggen, zelfde wachtwoord als klanten.php ───────────────── */

if (empty($_SESSION['mf_admin'])) {
    $melding = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['ww'])) {
        if (password_verify((string) $_POST['ww'], ADMIN_HASH)) {
            $_SESSION['mf_admin'] = true;
            header('Location: import.php');
            exit;
        }
        usleep(400000);
        $melding = 'Dat wachtwoord klopt niet.';
    }
    ?>
    <!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Inloggen</title><style>
      html{color-scheme:dark}
      body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0A0C10;color:#F1ECE3;
        font:400 15px/1.6 ui-sans-serif,system-ui,-apple-system,sans-serif;padding:24px}
      form{width:100%;max-width:20rem}h1{margin:0 0 16px;font-size:18px;font-weight:500}
      input{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.3);
        border:1px solid rgba(255,255,255,.1);color:#F1ECE3;font-size:15px;box-sizing:border-box}
      button{width:100%;margin:10px 0 0;padding:13px;border:0;border-radius:11px;background:#39E09B;
        color:#04170F;font-size:15px;font-weight:600;cursor:pointer}
      p{margin:10px 0 0;font-size:13px;color:#FF8A8A}
    </style></head><body><form method="post"><h1>Kaarten inlezen</h1>
      <input type="password" name="ww" placeholder="Wachtwoord" autofocus required>
      <button type="submit">Inloggen</button>
      <?php if ($melding !== '') : ?><p><?php echo e($melding); ?></p><?php endif; ?>
    </form></body></html>
    <?php
    exit;
}

ensure_dirs();

/* ══════════════════════════════════════════════════════════════════
   Gegevens uit een oude kaart vissen
   ══════════════════════════════════════════════════════════════════ */

function raad_veld(array $card, $veld)
{
    if (!empty($card[$veld])) {
        return (string) $card[$veld];
    }
    /* Oude kaarten hadden alleen knoppen, geen losse velden. */
    foreach ((array) ($card['buttons'] ?? array()) as $b) {
        $url = (string) ($b['url'] ?? '');
        if ($veld === 'email' && stripos($url, 'mailto:') === 0) {
            $stuk = explode('?', substr($url, 7));
            return rawurldecode($stuk[0]);
        }
        if ($veld === 'phone' && stripos($url, 'tel:') === 0) {
            return rawurldecode(substr($url, 4));
        }
        if ($veld === 'website' && stripos($url, 'http') === 0
            && !preg_match('#(wa\.me|whatsapp|maps|facebook|instagram|linkedin|tiktok|youtube)#i', $url)) {
            return $url;
        }
    }
    return '';
}

/** Gokt het pakket op basis van de naam. Jij mag het overrulen. */
function raad_pakket($slug)
{
    if (preg_match('/^\d+$/', $slug)) {
        return 'gratis';
    }
    return substr_count($slug, '-') >= 1 ? 'twee_namen' : 'een_naam';
}

/** Ziet er dit uit als testrommel? Alleen een suggestie. */
function lijkt_test($slug, array $card)
{
    if (preg_match('/^\d+$/', $slug)) {
        return true;
    }
    if (preg_match('/(test|proef|asdf|qwerty|dsf|mnm|nieuwd)/i', $slug)) {
        return true;
    }
    if (trim((string) ($card['name'] ?? '')) === '') {
        return true;
    }
    return false;
}

/* ══════════════════════════════════════════════════════════════════
   Verwerken
   ══════════════════════════════════════════════════════════════════ */

$flash = array();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['rijen'])) {
    $geimporteerd = 0;
    $opgeruimd    = 0;

    foreach ((array) $_POST['rijen'] as $ruw => $keuze) {
        $slug = make_slug($ruw);
        $pad  = CARD_DIR . '/' . $slug . '.json';
        if ($slug === '' || !is_file($pad)) {
            continue;
        }
        $actie = isset($keuze['actie']) ? (string) $keuze['actie'] : 'over';

        if ($actie === 'prullenbak') {
            if (!is_dir(PRULLENBAK)) {
                @mkdir(PRULLENBAK, 0755, true);
            }
            if (@rename($pad, PRULLENBAK . '/' . $slug . '.json')) {
                $opgeruimd++;
            }
            continue;
        }

        if ($actie !== 'import' || admin_load($slug) !== null) {
            continue;
        }

        $card = json_load($pad);
        if ($card === null) {
            continue;
        }

        $pakketKey = isset($keuze['pakket']) ? (string) $keuze['pakket'] : 'gratis';
        $pakket    = package_get($pakketKey);
        if ($pakket === null) {
            $pakket    = package_get('gratis');
            $pakketKey = 'gratis';
        }

        $start = isset($keuze['start']) ? trim((string) $keuze['start']) : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $start = date('Y-m-d', (int) filemtime($pad));
        }

        $rec = array(
            'slug'             => $slug,
            'naam'             => (string) ($card['name'] ?? $slug),
            'email'            => raad_veld($card, 'email'),
            'telefoon'         => raad_veld($card, 'phone'),
            'pakket'           => $pakketKey,
            'prijs_jaar1'      => (float) $pakket['jaar1'],
            'prijs_jaar2'      => (float) $pakket['jaar2'],
            'betaald'          => $pakket['jaar1'] <= 0 || !empty($keuze['betaald']),
            'reclame'          => !isset($card['toon_reclame']) || (bool) $card['toon_reclame'],
            'aangebracht_door' => '',
            'bewerk_token'     => make_token(),
            'start'            => $start,
            'jaren'            => 1,
            'url'              => $pakketKey === 'gratis'
                ? CARD_BASE . $slug
                : 'https://' . $slug . '.myfreemium.app',
            'aangemeld_op'     => $start . ' 00:00',
            'ip'               => '',
            'ingelezen'        => date('Y-m-d H:i'),
        );

        if (admin_save($slug, $rec)) {
            $geimporteerd++;
        }
    }

    if ($geimporteerd) {
        $flash[] = $geimporteerd . ' ' . ($geimporteerd === 1 ? 'kaart' : 'kaarten') . ' ingelezen. Ze staan nu in je klantoverzicht.';
    }
    if ($opgeruimd) {
        $flash[] = $opgeruimd . ' ' . ($opgeruimd === 1 ? 'bestand' : 'bestanden') . ' verplaatst naar data/_prullenbak/. Nog niets weg, je kunt ze daar terughalen.';
    }
    if (!$flash) {
        $flash[] = 'Er is niets gewijzigd.';
    }
}

/* ══════════════════════════════════════════════════════════════════
   Wat staat er nog open
   ══════════════════════════════════════════════════════════════════ */

$open = array();
$al   = 0;
foreach ((array) glob(CARD_DIR . '/*.json') as $pad) {
    $slug = basename($pad, '.json');
    if ($slug === '' || $slug[0] === '_') {
        continue;
    }
    if (admin_load($slug) !== null) {
        $al++;
        continue;
    }
    $card = json_load($pad);
    if ($card === null) {
        continue;
    }
    $open[$slug] = array(
        'card'  => $card,
        'naam'  => trim((string) ($card['name'] ?? '')),
        'email' => raad_veld($card, 'email'),
        'tel'   => raad_veld($card, 'phone'),
        'datum' => date('Y-m-d', (int) filemtime($pad)),
        'test'  => lijkt_test($slug, $card),
    );
}
ksort($open);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Kaarten inlezen — MyFreemium</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&display=swap">
<style>
:root{--accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;--hair:rgba(255,255,255,.08)}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;background:var(--ink);color:var(--paper);
  font:400 14px/1.55 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;padding:24px 20px 70px}
.wrap{max-width:1080px;margin:0 auto}
header{display:flex;align-items:baseline;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:0 0 4px}
h1{margin:0;font-size:20px;font-weight:500}
header a{color:var(--muted);font-size:13px;text-decoration:none}
header a:hover{color:var(--paper)}
.lede{margin:0 0 20px;color:var(--muted);font-size:13.5px;max-width:70ch}
.flash{margin:0 0 18px;padding:12px 15px;border-radius:11px;font-size:13.5px;
  background:rgba(57,224,155,.1);border:1px solid rgba(57,224,155,.25);color:#B9F3D6}
table{width:100%;border-collapse:collapse;font-size:13.5px}
th{text-align:left;font-weight:500;color:var(--muted);font-size:12.5px;
  padding:0 12px 9px 0;border-bottom:1px solid var(--hair)}
td{padding:12px 12px 12px 0;border-bottom:1px solid var(--hair);vertical-align:top}
.slug{font-weight:500}
.sub{display:block;font-size:12px;color:var(--muted);margin:2px 0 0}
.tag{display:inline-block;margin:0 0 0 6px;padding:2px 8px;border-radius:7px;font-size:11px;
  background:rgba(255,180,84,.14);color:#F8CE8F}
select,input[type=date]{padding:7px 9px;border-radius:9px;background:rgba(0,0,0,.3);
  border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:12.5px}
.keuze{display:grid;gap:5px}
.keuze label{display:flex;align-items:center;gap:7px;font-size:12.5px;color:#C0C6CE;cursor:pointer}
.keuze input[type=radio]{accent-color:var(--accent);margin:0}
.betaald{display:flex;align-items:center;gap:7px;font-size:12.5px;color:#C0C6CE;margin:6px 0 0}
.betaald input{accent-color:var(--accent);margin:0}
.balk{position:sticky;bottom:0;margin:22px 0 0;padding:16px 0 0;background:var(--ink);
  border-top:1px solid var(--hair);display:flex;gap:14px;align-items:center;flex-wrap:wrap}
button[type=submit]{padding:13px 26px;border:0;border-radius:12px;cursor:pointer;background:var(--accent);
  color:#04170F;font-family:inherit;font-size:15px;font-weight:600}
.balk span{font-size:12.5px;color:var(--muted)}
.klaar{margin:40px 0;text-align:center;color:var(--muted)}
.uitleg{margin:26px 0 0;padding:16px 18px;border-radius:12px;background:rgba(255,255,255,.03);
  border:1px solid var(--hair);font-size:12.5px;color:var(--muted);max-width:64ch}
.uitleg b{color:#C7CCD4;font-weight:500}
@media (max-width:820px){
  thead{display:none}
  tr{display:block;padding:16px 0;border-bottom:1px solid var(--hair)}
  td{display:block;border:0;padding:4px 0}
}
</style>
</head>
<body>
<div class="wrap">

<header>
  <h1>Kaarten inlezen</h1>
  <a href="klanten.php">Naar het klantoverzicht</a>
</header>
<p class="lede">Deze kaarten staan wel in <code>data/</code> maar hebben nog geen administratie. Zonder administratie tellen ze niet mee voor de aanbrengkorting, krijgen ze geen verlengherinnering en verschijnen ze niet in je overzicht.
  <?php if ($al > 0) : ?>Er <?php echo $al === 1 ? 'is' : 'zijn'; ?> er al <?php echo $al; ?> ingelezen.<?php endif; ?>
</p>

<?php foreach ($flash as $f) : ?>
  <p class="flash"><?php echo e($f); ?></p>
<?php endforeach; ?>

<?php if (empty($open)) : ?>
  <p class="klaar">Niets meer te doen. Elke kaart in <code>data/</code> heeft administratie.<br>
    Je kunt <code>import.php</code> nu van de server halen.</p>
<?php else : ?>

<form method="post">
<table>
<thead><tr>
  <th>Kaart</th><th>Gevonden gegevens</th><th>Pakket</th><th>Startdatum</th><th>Wat doen we ermee</th>
</tr></thead>
<tbody>
<?php foreach ($open as $slug => $r) : ?>
<tr>
  <td data-label="Kaart">
    <span class="slug"><?php echo e($slug); ?></span>
    <?php if ($r['test']) : ?><span class="tag">lijkt een test</span><?php endif; ?>
    <span class="sub"><?php echo e($r['naam'] !== '' ? $r['naam'] : 'geen naam ingevuld'); ?></span>
  </td>

  <td data-label="Gegevens">
    <?php echo e($r['email'] !== '' ? $r['email'] : '—'); ?>
    <span class="sub"><?php echo e($r['tel'] !== '' ? $r['tel'] : 'geen nummer'); ?></span>
    <?php if ($r['email'] === '') : ?>
      <span class="sub">zonder e-mail kun je geen herinnering sturen</span>
    <?php endif; ?>
  </td>

  <td data-label="Pakket">
    <select name="rijen[<?php echo e($slug); ?>][pakket]">
      <?php $gok = raad_pakket($slug); foreach (packages() as $k => $p) : ?>
        <option value="<?php echo e($k); ?>"<?php echo $k === $gok ? ' selected' : ''; ?>>
          <?php echo e($p['naam']); ?> (<?php echo e(euro($p['jaar1'])); ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <label class="betaald">
      <input type="checkbox" name="rijen[<?php echo e($slug); ?>][betaald]" value="1" checked>
      eerste jaar is voldaan
    </label>
  </td>

  <td data-label="Startdatum">
    <input type="date" name="rijen[<?php echo e($slug); ?>][start]" value="<?php echo e($r['datum']); ?>">
    <span class="sub">bepaalt wanneer hij afloopt</span>
  </td>

  <td data-label="Actie">
    <div class="keuze">
      <label><input type="radio" name="rijen[<?php echo e($slug); ?>][actie]" value="import"
             <?php echo $r['test'] ? '' : 'checked'; ?>> Inlezen als klant</label>
      <label><input type="radio" name="rijen[<?php echo e($slug); ?>][actie]" value="over"> Laat maar staan</label>
      <label><input type="radio" name="rijen[<?php echo e($slug); ?>][actie]" value="prullenbak"
             <?php echo $r['test'] ? 'checked' : ''; ?>> Naar de prullenbak</label>
    </div>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="balk">
  <button type="submit">Uitvoeren</button>
  <span><?php echo count($open); ?> kaarten open. Je kunt dit zo vaak draaien als je wilt.</span>
</div>
</form>
<?php endif; ?>

<p class="uitleg">
  <b>Wat er gebeurt.</b> Inlezen maakt een bestand in je admin-map met pakket, startdatum en een verse bewerklink.
  De kaart zelf blijft precies zoals hij is. Naar de prullenbak betekent verplaatsen naar <code>data/_prullenbak/</code>,
  dus die adressen geven een 404 maar de bestanden zijn er nog. Er wordt nooit iets verwijderd.
  <br><br>
  <b>Daarna.</b> De ingelezen klanten hebben nog geen bewerklink ontvangen. Stuur die per klant via de knop
  "Bewerklink mailen" in het klantoverzicht, of laat het en wacht tot iemand erom vraagt.
  <br><br>
  <b>Tot slot.</b> Haal dit bestand van de server als je klaar bent. Het hoort niet permanent online te staan.
</p>

</div>
</body>
</html>
