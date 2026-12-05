<?php
/**
 * MyFreemium — klantoverzicht (MULTILINGUAL VERSION)
 * ------------------------------------------------------------------
 * Wie loopt wanneer af, wie moet nog betalen, wie heeft korting
 * opgebouwd. Achter een wachtwoord, dus zet ADMIN_HASH in lib.php.
 *
 * CHANGES:
 * - All hardcoded strings moved to lang/nl.php and lang/en.php
 * - Supports NL and EN via language selection
 * - Uses t() function for all UI text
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
        $melding = t('klanten.login.error');
    }
    ?>
    <!DOCTYPE html><html lang="<?php echo e(lang_current()); ?>"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex"><title><?php echo e(t('klanten.login.title')); ?></title>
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
    <form method="post"><h1><?php echo e(t('klanten.header.title')); ?></h1>
      <input type="password" name="ww" placeholder="<?php echo e(t('klanten.login.label')); ?>" autofocus required>
      <button type="submit"><?php echo e(t('klanten.login.button')); ?></button>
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
                $flash = t('klanten.flash.' . ($rec['betaald'] ? 'paid' : 'unpaid'), ['slug' => $slug]);
                break;

            case 'verleng':
                $rec['jaren'] = (int) ($rec['jaren'] ?? 1) + 1;
                $rec['betaald'] = true;
                admin_save($slug, $rec);
                $date = (expiry_of($rec) ? expiry_of($rec)->format('j-n-Y') : '?');
                $flash = t('klanten.flash.extended', ['slug' => $slug, 'date' => $date]);
                break;

            case 'reclame':
                $rec['reclame'] = empty($rec['reclame']);
                admin_save($slug, $rec);
                $card = json_load(CARD_DIR . '/' . $slug . '.json');
                if ($card !== null) {
                    $card['toon_reclame'] = (bool) $rec['reclame'];
                    json_save(CARD_DIR . '/' . $slug . '.json', $card);
                }
                $flash = t('klanten.flash.' . ($rec['reclame'] ? 'ads_on' : 'ads_off'), ['slug' => $slug]);
                break;

            case 'link_mail':
                if (empty($rec['bewerk_token'])) {
                    $rec['bewerk_token'] = make_token();
                    admin_save($slug, $rec);
                }
                $link = edit_url($slug, $rec['bewerk_token']);
                @mail((string) ($rec['email'] ?? ''), t('save.link_head'),
                    "Hoi " . ($rec['naam'] ?? '') . ",\n\n" . t('save.link_sub', ['email' => $rec['email']]) . "\n\n"
                    . $link . "\n\n" . t('save.link_sub_footer') . "\n\nGroet,\n" . t('app.name') . "\n",
                    "From: MyFreemium <no-reply@myfreemium.app>\r\nContent-Type: text/plain; charset=utf-8\r\n");
                $flash = t('klanten.flash.link_emailed', ['email' => ($rec['email'] ?? '?')]);
                break;

            case 'pauze':
                $rec['zichtbaar'] = !kaart_zichtbaar($rec);
                admin_save($slug, $rec);
                $card = json_load(CARD_DIR . '/' . $slug . '.json');
                if ($card !== null) {
                    $card['zichtbaar'] = (bool) $rec['zichtbaar'];
                    json_save(CARD_DIR . '/' . $slug . '.json', $card);
                }
                $flash = t('klanten.flash.' . ($rec['zichtbaar'] ? 'resumed' : 'paused'), ['slug' => $slug]);
                break;

            case 'gids':
                $rec['in_gids'] = empty($rec['in_gids']);
                admin_save($slug, $rec);
                if (empty($rec['vak']) && $rec['in_gids']) {
                    $flash = t('klanten.flash.gids_no_trade', ['slug' => $slug]);
                } else {
                    $flash = t('klanten.flash.' . ($rec['in_gids'] ? 'gids_on' : 'gids_off'), ['slug' => $slug]);
                }
                break;

            case 'link_nieuw':
                $rec['bewerk_token'] = make_token();
                admin_save($slug, $rec);
                $flash = t('klanten.flash.link_replaced', ['slug' => $slug]);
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
<html lang="<?php echo e(lang_current()); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo e(t('klanten.header.title')); ?> — MyFreemium</title>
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
.leads-blok{margin:8px 0 0;padding:10px 0 0;border-top:1px solid var(--hair)}
.leads-blok summary{cursor:pointer;font-size:13px;color:var(--muted);user-select:none;padding:4px 0}
.leads-blok summary:hover{color:var(--paper)}
.lead-rij{display:grid;grid-template-columns:1fr 1fr;gap:4px 14px;padding:10px 0;border-bottom:1px solid var(--hair);font-size:13px}
.lead-rij:last-child{border:0}
.lead-naam{font-weight:500;color:var(--paper)}
.lead-tijd{font-size:12px;color:var(--muted);text-align:right}
.lead-contact{color:var(--muted);font-size:12.5px}
.lead-contact a{color:var(--accent);text-decoration:none}
.lead-bericht{grid-column:1/-1;font-size:12.5px;color:#BEC4CC;padding:8px 10px;background:rgba(255,255,255,.03);border-radius:8px}
.badge{display:inline-block;padding:2px 8px;border-radius:7px;font-size:11px;font-weight:500;background:rgba(57,224,155,.14);color:#8DEEC0;margin-left:8px}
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
  <h1><?php echo e(t('klanten.header.title')); ?></h1>
  <span><a href="gids.php" target="_blank" rel="noopener"><?php echo e(t('klanten.header.directory')); ?></a> &nbsp; <a href="?uit=1"><?php echo e(t('klanten.header.logout')); ?></a></span>
</header>

<p class="stats">
  <span><b><?php echo count($klanten); ?></b> <?php echo e(t('klanten.stats.cards')); ?></span>
  <span><b><?php echo $aantalBetaald; ?></b> <?php echo e(t('klanten.stats.paid')); ?></span>
  <?php if ($openstaand > 0) : ?><span><?php echo e(t('klanten.stats.outstanding')); ?> <b><?php echo e(euro($openstaand)); ?></b></span><?php endif; ?>
</p>

<?php if ($flash !== '') : ?><p class="flash"><?php echo e($flash); ?></p><?php endif; ?>

<?php if (empty($klanten)) : ?>
  <p class="leeg"><?php echo e(t('klanten.empty')); ?></p>
<?php else : ?>
<table>
<thead><tr>
  <th><?php echo e(t('klanten.table.customer')); ?></th>
  <th><?php echo e(t('klanten.table.package')); ?></th>
  <th><?php echo e(t('klanten.table.status')); ?></th>
  <th><?php echo e(t('klanten.table.expires')); ?></th>
  <th><?php echo e(t('klanten.table.payment')); ?></th>
  <th><?php echo e(t('klanten.table.referred')); ?></th>
  <th><?php echo e(t('klanten.table.renewal')); ?></th>
  <th><?php echo e(t('klanten.table.actions')); ?></th>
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
  <td data-label="<?php echo e(t('klanten.table.customer')); ?>">
    <span class="slug"><a href="<?php echo e($rec['url'] ?? '#'); ?>" target="_blank" rel="noopener"><?php echo e($slug); ?></a></span>
    <span class="sub"><?php echo e($rec['naam'] ?? ''); ?></span>
    <span class="sub"><?php echo e($rec['email'] ?? ''); ?></span>
  </td>

  <td data-label="<?php echo e(t('klanten.table.package')); ?>">
    <?php echo e($pak !== null ? $pak['naam'] : ($rec['pakket'] ?? '?')); ?>
    <span class="sub"><?php echo e(euro($rec['prijs_jaar1'] ?? 0)); ?> <?php echo e(t('klanten.payment.first_year')); ?></span>
  </td>

  <td data-label="<?php echo e(t('klanten.table.status')); ?>">
    <?php if (kaart_zichtbaar($rec)) : ?>
      <span class="pill ok"><?php echo e(t('klanten.status.online')); ?></span>
    <?php else : ?>
      <span class="pill wacht"><?php echo e(t('klanten.status.paused')); ?></span>
    <?php endif; ?>
    <?php if (in_gids($rec)) : ?>
      <span class="sub"><?php echo e(t('klanten.status.in_gids', ['vak' => vak_label($rec['vak'])])); ?></span>
    <?php elseif (!empty($rec['in_gids'])) : ?>
      <span class="sub"><?php echo e(t('klanten.status.gids_no_trade')); ?></span>
    <?php endif; ?>
  </td>

  <td data-label="<?php echo e(t('klanten.table.expires')); ?>">
    <?php if ($eind === null) : ?>
      <span class="nul"><?php echo e(t('klanten.status.unknown')); ?></span>
    <?php else : ?>
      <?php echo e($eind->format('j-n-Y')); ?>
      <span class="sub">
        <?php if ($dagen < 0) : ?>
          <span class="pill rood"><?php echo e(t('klanten.status.days_expired', ['n' => abs((int) $dagen)])); ?></span>
        <?php elseif ($dagen <= 35) : ?>
          <span class="pill wacht"><?php echo e(t('klanten.status.days_left', ['n' => (int) $dagen])); ?></span>
        <?php else : ?>
          <?php echo e(t('klanten.status.days_left', ['n' => (int) $dagen])); ?>
        <?php endif; ?>
      </span>
    <?php endif; ?>
  </td>

  <td data-label="<?php echo e(t('klanten.table.payment')); ?>">
    <?php if ($gratis) : ?>
      <span class="pill stil"><?php echo e(t('klanten.payment.free')); ?></span>
    <?php elseif ($betaald) : ?>
      <span class="pill ok"><?php echo e(t('klanten.payment.paid')); ?></span>
    <?php else : ?>
      <span class="pill wacht"><?php echo e(t('klanten.payment.open')); ?></span>
    <?php endif; ?>
  </td>

  <td data-label="<?php echo e(t('klanten.table.referred')); ?>">
    <?php if (!empty($rec['aangebracht_door'])) : ?>
      <?php echo e(t('klanten.referral.by', ['name' => $rec['aangebracht_door']])); ?>
    <?php else : ?>
      <span class="nul">—</span>
    <?php endif; ?>
    <?php if (count($ref['geldig']) || count($ref['open'])) : ?>
      <span class="sub">
        <?php echo e(t('klanten.referral.referred', ['n' => count($ref['geldig'])])); ?>
        <?php if (count($ref['open'])) : ?>, <?php echo e(t('klanten.referral.pending', ['n' => count($ref['open'])])); ?><?php endif; ?>
      </span>
    <?php endif; ?>
  </td>

  <td data-label="<?php echo e(t('klanten.table.renewal')); ?>">
    <?php if ($verl === null || $gratis) : ?>
      <span class="nul">—</span>
    <?php elseif ($verl['korting'] > 0) : ?>
      <span class="korting"><?php echo e(euro($verl['te_betalen'])); ?></span>
      <span class="sub"><?php echo e(t('klanten.payment.discount', ['pct' => (int) $verl['korting']])); ?> <?php echo e(euro($verl['basis'])); ?></span>
    <?php else : ?>
      <?php echo e(euro($verl['basis'])); ?>
      <span class="sub"><?php echo e(t('klanten.payment.no_discount')); ?></span>
    <?php endif; ?>
  </td>

  <td data-label="<?php echo e(t('klanten.table.actions')); ?>">
    <?php if (!$gratis) : ?>
      <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
        <button type="submit" name="actie" value="betaald"><?php echo $betaald ? e(t('klanten.action.toggle_paid')) : e(t('klanten.action.mark_paid')); ?></button></form>
    <?php endif; ?>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="verleng"><?php echo e(t('klanten.action.extend')); ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="reclame"><?php echo empty($rec['reclame']) ? e(t('klanten.action.ads_on')) : e(t('klanten.action.ads_off')); ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="pauze"><?php echo kaart_zichtbaar($rec) ? e(t('klanten.action.pause')) : e(t('klanten.action.resume')); ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="gids"><?php echo empty($rec['in_gids']) ? e(t('klanten.action.gids_on')) : e(t('klanten.action.gids_off')); ?></button></form>
    <form class="inline" method="post"><input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="link_mail"><?php echo e(t('klanten.action.email_link')); ?></button></form>
    <form class="inline" method="post" onsubmit="return confirm('<?php echo e(t('klanten.action.new_link_confirm')); ?>')">
      <input type="hidden" name="slug" value="<?php echo e($slug); ?>">
      <button type="submit" name="actie" value="link_nieuw"><?php echo e(t('klanten.action.new_link')); ?></button></form>
  </td>
</tr>
<?php
$leadPad2 = CARD_DIR . '/leads/' . $slug . '.json';
if (is_file($leadPad2)) :
    $leads2 = array_reverse((array) json_decode((string) file_get_contents($leadPad2), true));
    $nieuwAantal2 = count(array_filter($leads2, function($l) { return empty($l['gelezen']); }));
?>
<tr>
  <td colspan="8" style="padding:0 0 8px 0;border:0">
    <details class="leads-blok">
      <summary>
        <?php echo count($leads2); ?> <?php echo count($leads2) !== 1 ? e(t('klanten.leads.count_plural')) : e(t('klanten.leads.count')); ?>
        <?php if ($nieuwAantal2 > 0) : ?><span class="badge"><?php echo $nieuwAantal2; ?> <?php echo e(t('klanten.leads.new')); ?></span><?php endif; ?>
      </summary>
      <?php foreach ($leads2 as $lead2) : ?>
        <div class="lead-rij">
          <span class="lead-naam"><?php echo e($lead2['naam'] ?? ''); ?></span>
          <span class="lead-tijd"><?php echo e($lead2['ontvangen'] ?? ''); ?></span>
          <span class="lead-contact">
            <?php
            $contact_parts = array();
            if (!empty($lead2['email'])) $contact_parts[] = '<a href="mailto:' . e($lead2['email']) . '">' . e($lead2['email']) . '</a>';
            if (!empty($lead2['tel']))   $contact_parts[] = '<a href="tel:' . e(preg_replace('/\s+/','',$lead2['tel'])) . '">' . e($lead2['tel']) . '</a>';
            echo implode(' &nbsp;·&nbsp; ', $contact_parts);
            ?>
          </span>
          <span></span>
          <?php if (!empty($lead2['bericht'])) : ?><span class="lead-bericht"><?php echo e($lead2['bericht']); ?></span><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </details>
  </td>
</tr>
<?php endif; ?>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<p class="uitleg">
  <b><?php echo e(t('klanten.help.title')); ?></b> <?php echo e(t('klanten.help.text', ['max' => (int) (REFERRAL_STEP * REFERRAL_MAX)])); ?>
</p>

</div>
</body>
</html>
