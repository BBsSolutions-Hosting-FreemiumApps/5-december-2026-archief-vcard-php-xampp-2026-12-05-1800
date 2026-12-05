<?php
/**
 * MyFreemium — klantoverzicht
 * ------------------------------------------------------------------
 * Wie loopt wanneer af, wie moet nog betalen, wie heeft korting
 * opgebouwd. Achter een wachtwoord, dus zet ADMIN_HASH in lib.php.
 */

require __DIR__ . '/lib.php';
session_start();

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ── inloggen ─────────────────────────────────────────────────── */

if (isset($_GET['uit'])) {
    session_destroy();
    header('Location: klanten.php');
    exit;
}

if (empty($_SESSION['mf_admin'])) {
    $melding = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['ww'])) {
        if (password_verify((string) $_POST['ww'], ADMIN_HASH)) {
            $_SESSION['mf_admin'] = true;
            header('Location: klanten.php');
            exit;
        }
        usleep(400000);
        $melding = 'Dat wachtwoord klopt niet.';
    }
    ?>
    <!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex"><title>Inloggen</title>
    <style>
      html{color-scheme:dark}
      body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0A0C10;color:#F1ECE3;
        font:400 15px/1.6 ui-sans-serif,system-ui,-apple-system,sans-serif;padding:24px}
      form{width:100%;max-width:20rem}
      h1{margin:0 0 16px;font-size:18px;font-weight:500}
      input{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.3);
        border:1px solid rgba(255,255,255,.1);color:#F1ECE3;font-size:15px;box-sizing:border-box}
      button{width:100%;margin:10px 0 0;padding:13px;border:0;border-radius:11px;background:#39E09B;
        color:#04170F;font-size:15px;font-weight:600;cursor:pointer}
      p{margin:10px 0 0;font-size:13px;color:#FF8A8A}
    </style></head><body>
    <form method="post"><h1>Klantoverzicht</h1>
      <input type="password" name="ww" placeholder="Wachtwoord" autofocus required>
      <button type="submit">Inloggen</button>
      <?php if ($melding !== '') : ?><p><?php echo e($melding); ?></p><?php endif; ?>
    </form></body></html>
    <?php
    exit;
}

/* ── acties ───────────────────────────────────────────────────── */

$flash = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['actie'], $_POST['slug'])) {
    $slug = make_slug($_POST['slug']);
    $rec  = admin_load($slug);
    if ($rec !== null) {
        switch ($_POST['actie']) {
            case 'betaald':
                $rec['betaald'] = empty($rec['betaald']);
                admin_save($slug, $rec);
                $flash = $slug . ' staat nu op ' . ($rec['betaald'] ? 'betaald' : 'nog niet betaald') . '.';
                break;

            case 'verleng':
                $rec['jaren'] = (int) ($rec['jaren'] ?? 1) + 1;
                $rec['betaald'] = true;
                admin_save($slug, $rec);
                $flash = $slug . ' is verlengd tot ' . (expiry_of($rec) ? expiry_of($rec)->format('j-n-Y') : '?') . '.';
                break;

            case 'reclame':
                $rec['reclame'] = empty($rec['reclame']);
                admin_save($slug, $rec);
                $card = json_load(CARD_DIR . '/' . $slug . '.json');
                if ($card !== null) {
                    $card['toon_reclame'] = (bool) $rec['reclame'];
                    json_save(CARD_DIR . '/' . $slug . '.json', $card);
                }
                $flash = 'De regel onderaan bij ' . $slug . ' staat nu ' . ($rec['reclame'] ? 'aan' : 'uit') . '.';
                break;

            case 'link_mail':
                if (empty($rec['bewerk_token'])) {
                    $rec['bewerk_token'] = make_token();
                    admin_save($slug, $rec);
                }
                $link = edit_url($slug, $rec['bewerk_token']);
                @mail((string) ($rec['email'] ?? ''), 'Je bewerklink voor je vCard',
                    "Hoi " . ($rec['naam'] ?? '') . ",\n\nHier is de link waarmee je je kaart kunt aanpassen:\n\n"
                    . $link . "\n\nBewaar hem goed en stuur hem niet door.\n\nGroet,\nMyFreemium\n",
                    "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");
                $flash = 'De bewerklink is gemaild naar ' . ($rec['email'] ?? '?') . '.';
                break;

            case 'pauze':
                $rec['zichtbaar'] = !kaart_zichtbaar($rec);
                admin_save($slug, $rec);
                $card = json_load(CARD_DIR . '/' . $slug . '.json');
                if ($card !== null) {
                    $card['zichtbaar'] = (bool) $rec['zichtbaar'];
                    json_save(CARD_DIR . '/' . $slug . '.json', $card);
                }
                $flash = $slug . ' staat nu ' . ($rec['zichtbaar'] ? 'online' : 'op pauze') . '.';
                break;

            case 'gids':
                $rec['in_gids'] = empty($rec['in_gids']);
                admin_save($slug, $rec);
                $flash = empty($rec['vak']) && $rec['in_gids']
                    ? $slug . ' staat aan voor de gids, maar heeft nog geen vakgebied. Zonder vak verschijnt hij nergens.'
                    : $slug . ' staat nu ' . ($rec['in_gids'] ? 'in' : 'niet in') . ' de gids.';
                break;

            case 'link_nieuw':
                $rec['bewerk_token'] = make_token();
                admin_save($slug, $rec);
                $flash = 'Nieuwe bewerklink voor ' . $slug . '. De oude werkt nu niet meer. Mail hem even door.';
                break;
        }
    }
}

$klanten = admin_all();

/* sorteren op resterende dagen, aflopers bovenaan */
uasort($klanten, function ($a, $b) {
    $da = days_left($a);
    $db = days_left($b);
    $da = $da === null ? 99999 : $da;
    $db = $db === null ? 99999 : $db;
    return $da <=> $db;
});

$aantalBetaald = 0;
$openstaand    = 0.0;
foreach ($klanten as $k) {
    if (!empty($k['betaald'])) {
        $aantalBetaald++;
    } elseif (($k['prijs_jaar1'] ?? 0) > 0) {
        $openstaand += (float) $k['prijs_jaar1'];
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Klanten — MyFreemium</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&display=swap">
<style>
:root{--accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;--hair:rgba(255,255,255,.08)}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;background:var(--ink);color:var(--paper);
  font:400 14px/1.55 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;padding:24px 20px 60px}
.wrap{max-width:1080px;margin:0 auto}
header{display:flex;align-items:baseline;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:0 0 6px}
h1{margin:0;font-size:20px;font-weight:500}
header a{color:var(--muted);font-size:13px;text-decoration:none}
header a:hover{color:var(--paper)}
.stats{display:flex;gap:22px;flex-wrap:wrap;margin:0 0 22px;font-size:13px;color:var(--muted)}
.stats b{color:var(--paper);font-weight:500}
.flash{margin:0 0 20px;padding:11px 15px;border-radius:11px;font-size:13.5px;
  background:rgba(57,224,155,.1);border:1px solid rgba(57,224,155,.25);color:#B9F3D6}

table{width:100%;border-collapse:collapse;font-size:13.5px}
th{text-align:left;font-weight:500;color:var(--muted);font-size:12.5px;
  padding:0 12px 9px 0;border-bottom:1px solid var(--hair)}
td{padding:13px 12px 13px 0;border-bottom:1px solid var(--hair);vertical-align:top}
tr:last-child td{border-bottom:0}
.slug{font-weight:500}
.slug a{color:var(--paper);text-decoration:none}
.slug a:hover{color:var(--accent)}
.sub{display:block;font-size:12px;color:var(--muted);margin:2px 0 0}
.pill{display:inline-block;padding:3px 9px;border-radius:8px;font-size:11.5px;font-weight:500;white-space:nowrap}
.pill.ok{background:rgba(57,224,155,.14);color:#8DEEC0}
.pill.wacht{background:rgba(255,180,84,.14);color:#F8CE8F}
.pill.stil{background:rgba(255,255,255,.06);color:var(--muted)}
.pill.rood{background:rgba(255,120,120,.14);color:#FFAFAF}
.korting{font-weight:600;color:var(--accent)}
.nul{color:var(--muted)}
form.inline{display:inline}
button{padding:6px 11px;margin:0 4px 4px 0;border:0;border-radius:8px;cursor:pointer;
  background:rgba(255,255,255,.07);color:#C7CCD4;
  font-family:inherit;font-size:12px;font-weight:500}
button:hover{background:rgba(255,255,255,.13);color:var(--paper)}
.leeg{margin:40px 0;text-align:center;color:var(--muted)}
.uitleg{margin:26px 0 0;padding:16px 18px;border-radius:12px;background:rgba(255,255,255,.03);
  border:1px solid var(--hair);font-size:12.5px;color:var(--muted);max-width:60ch}
.uitleg b{color:#C7CCD4;font-weight:500}
@media (max-width:760px){
  thead{display:none}
  tr{display:block;padding:14px 0;border-bottom:1px solid var(--hair)}
  td{display:flex;justify-content:space-between;gap:14px;border:0;padding:3px 0}
  td::before{content:attr(data-label);color:var(--muted);font-size:12px;flex:none}
}
</style>
</head>
<body>
<div class="wrap">

<header>
  <h1>Klanten</h1>
  <span><a href="gids.php" target="_blank" rel="noopener">De gids</a> &nbsp; <a href="?uit=1">Uitloggen</a></span>
</header>

<p class="stats">
  <span><b><?php echo count($klanten); ?></b> kaarten</span>
  <span><b><?php echo $aantalBetaald; ?></b> betaald</span>
  <?php if ($openstaand > 0) : ?><span>openstaand <b><?php echo e(euro($openstaand)); ?></b></span><?php endif; ?>
</p>

<?php if ($flash !== '') : ?><p class="flash"><?php echo e($flash); ?></p><?php endif; ?>

<?php if (empty($klanten)) : ?>
  <p class="leeg">Nog geen klanten. Zodra iemand het formulier invult, staat hij hier.</p>
<?php else : ?>
<table>
<thead><tr>
  <th>Klant</th><th>Pakket</th><th>Status</th><th>Loopt af</th><th>Betaling</th>
  <th>Aangebracht</th><th>Verlenging</th><th>Doen</th>
</tr></thead>
<tbody>
<?php foreach ($klanten as $slug => $rec) :
    $pak    = package_get($rec['pakket'] ?? '');
    $dagen  = days_left($rec);
    $eind   = expiry_of($rec);
    $ref    = referrals_of($slug);
    $verl   = renewal_price($slug);
    $betaald = !empty($rec['betaald']);
    $gratis = $pak !== null && $pak['jaar1'] <= 0;
?>
<tr>
  <td data-label="Klant">
    <span class="slug"><a href="<?php echo e($rec['url'] ?? '#'); ?>" target="_blank" rel="noopener"><?php echo e($slug); ?></a></span>
    <span class="sub"><?php echo e($rec['naam'] ?? ''); ?></span>
    <span class="sub"><?php echo e($rec['email'] ?? ''); ?></span>
  </td>

  <td data-label="Pakket">
    <?php echo e($pak !== null ? $pak['naam'] : ($rec['pakket'] ?? '?')); ?>
    <span class="sub"><?php echo e(euro($rec['prijs_jaar1'] ?? 0)); ?> eerste jaar</span>
  </td>

  <td data-label="Status">
    <?php if (kaart_zichtbaar($rec)) : ?>
      <span class="pill ok">online</span>
    <?php else : ?>
      <span class="pill wacht">pauze</span>
    <?php endif; ?>
    <?php if (in_gids($rec)) : ?>
      <span class="sub">in de gids als <?php echo e(vak_label($rec['vak'])); ?></span>
    <?php elseif (!empty($rec['in_gids'])) : ?>
      <span class="sub">gids aan, maar geen vakgebied</span>
    <?php endif; ?>
  </td>

  <td data-label="Loopt af">
    <?php if ($eind === null) : ?>
      <span class="nul">onbekend</span>
    <?php else : ?>
      <?php echo e($eind->format('j-n-Y')); ?>
      <span class="sub">
        <?php if ($dagen < 0) : ?>
          <span class="pill rood"><?php echo abs((int) $dagen); ?> dagen verlopen</span>
        <?php elseif ($dagen <= 35) : ?>
          <span class="pill wacht">nog <?php echo (int) $dagen; ?> dagen</span>
        <?php else : ?>
          nog <?php echo (int) $dagen; ?> dagen
        <?php endif; ?>
      </span>
    <?php endif; ?>
  </td>

  <td data-label="Betaling">
    <?php if ($gratis) : ?>
      <span class="pill stil">gratis</span>
    <?php elseif ($betaald) : ?>
      <span class="pill ok">betaald</span>
    <?php else : ?>
      <span class="pill wacht">open</span>
    <?php endif; ?>
  </td>

  <td data-label="Aangebracht">
    <?php if (!empty($rec['aangebracht_door'])) : ?>
      door <?php echo e($rec['aangebracht_door']); ?>
    <?php else : ?>
      <span class="nul">—</span>
    <?php endif; ?>
    <?php if (count($ref['geldig']) || count($ref['open'])) : ?>
      <span class="sub">
        bracht <?php echo count($ref['geldig']); ?> betaalde aan<?php
        if (count($ref['open'])) {
            echo ', ' . count($ref['open']) . ' nog niet meegeteld';
        } ?>
      </span>
    <?php endif; ?>
  </td>

  <td data-label="Verlenging">
    <?php if ($verl === null || $gratis) : ?>
      <span class="nul">—</span>
    <?php elseif ($verl['korting'] > 0) : ?>
      <span class="korting"><?php echo e(euro($verl['te_betalen'])); ?></span>
      <span class="sub"><?php echo (int) $verl['korting']; ?>% korting op <?php echo e(euro($verl['basis'])); ?></span>
    <?php else : ?>
      <?php echo e(euro($verl['basis'])); ?>
      <span class="sub">geen korting</span>
    <?php endif; ?>
  </td>

  <td data-label="Doen">
    <?php if (!$gratis) : ?>
      <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
        <button type="submit" name="actie" value="betaald"><?php echo $betaald ? 'Zet op open' : 'Betaald'; ?></button></form>
    <?php endif; ?>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="verleng">Jaar erbij</button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="reclame"><?php echo empty($rec['reclame']) ? 'Regel aan' : 'Regel eraf'; ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="pauze"><?php echo kaart_zichtbaar($rec) ? 'Pauzeren' : 'Weer online'; ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="gids"><?php echo empty($rec['in_gids']) ? 'In de gids' : 'Uit de gids'; ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="link_mail">Bewerklink mailen</button></form>
    <form class="inline" method="post" onsubmit="return confirm('De oude bewerklink werkt daarna niet meer. Doorgaan?')">
      <input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="link_nieuw">Nieuwe link</button></form>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<p class="uitleg">
  <b>Hoe de korting wordt geteld.</b> Een aanbreng telt pas mee als de nieuwe klant een betaald pakket heeft
  én op betaald staat. Daarom zie je soms "nog niet meegeteld": die persoon moet eerst de factuur voldoen.
  Twee geldige aanbrengingen is het maximum, dus <?php echo (int) (REFERRAL_STEP * REFERRAL_MAX); ?>% korting.
  De kolom Verlenging rekent dat live door, dus wat daar staat is wat je moet factureren.
</p>

</div>
</body>
</html>
