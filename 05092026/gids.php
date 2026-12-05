<?php
/**
 * MyFreemium — de gids
 * ------------------------------------------------------------------
 * Twee schermen in één bestand:
 *   /vcard/gids              zoeken en alle vakken
 *   /vcard/timmermannen      alle timmermannen
 *
 * index.php stuurt vaknamen hierheen door. Rechtstreeks werkt ook:
 *   gids.php?vak=timmermannen
 *   gids.php?q=ede
 *
 * Toont bewust geen telefoonnummers en e-mailadressen. Wie contact
 * wil, klikt door naar de kaart. Anders is deze pagina binnen een
 * week leeggetrokken door spammers.
 */

require_once __DIR__ . '/lib.php';

if (!function_exists('e')) {
    function e($v)
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* ── wat wil de bezoeker ──────────────────────────────────────── */

$vak = isset($GLOBALS['gids_vak']) ? (string) $GLOBALS['gids_vak'] : '';
if ($vak === '' && isset($_GET['vak'])) {
    $vak = make_slug($_GET['vak']);
}
if ($vak !== '' && !is_vak($vak)) {
    $vak = '';
}

$zoek = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if (mb_strlen($zoek) > 60) {
    $zoek = mb_substr($zoek, 0, 60);
}

$lijst    = gids_lijst($vak, $zoek);
$aantal   = count($lijst);
$tellingen = gids_tellingen();

/* Een dunne pagina hoort niet in Google. Wel gewoon zichtbaar
   voor wie hem opvraagt, maar zonder indexering. */
$mager = ($vak !== '' && $aantal < GIDS_DREMPEL) || ($zoek !== '');

if ($vak !== '') {
    $titel = vak_kop($vak) . ' op MyFreemium';
    $intro = 'Alle ' . mb_strtolower(vak_kop($vak)) . ' met een digitale visitekaart op MyFreemium.';
} elseif ($zoek !== '') {
    $titel = 'Zoeken in de gids';
    $intro = '';
} else {
    $titel = 'De gids';
    $intro = 'Zoek een vakman of bedrijf, of kies hieronder een vakgebied.';
}

/* ── plaatsen voor de filterregel ─────────────────────────────── */

$plaatsen = array();
foreach ($lijst as $r) {
    if ($r['plaats'] !== '') {
        $plaatsen[$r['plaats']] = true;
    }
}
$plaatsen = array_keys($plaatsen);
sort($plaatsen);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo e($titel); ?> — MyFreemium</title>
<meta name="description" content="<?php echo e($intro !== '' ? $intro : 'De gids van MyFreemium.'); ?>">
<?php if ($mager) : ?>
<meta name="robots" content="noindex, follow">
<?php endif; ?>
<meta name="theme-color" content="#0A0C10">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Bodoni+Moda:opsz,wght@6..96,600&display=swap">
<style>
:root{
  --accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;
  --hair:rgba(255,255,255,.08);--font-ui:"Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark;-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;min-height:100dvh;background:var(--ink);color:var(--paper);
  font-family:var(--font-ui);font-size:15px;line-height:1.6;
  padding:clamp(20px,4vw,52px) clamp(14px,4vw,24px) 70px}
body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background:
  radial-gradient(72% 42% at 50% -6%,rgba(57,224,155,.13),transparent 70%),
  radial-gradient(90% 60% at 50% 108%,rgba(12,40,30,.55),transparent 66%)}
.wrap{position:relative;z-index:1;max-width:900px;margin:0 auto}

.kruimel{margin:0 0 18px;font-size:13px;color:var(--muted)}
.kruimel a{color:var(--muted);text-decoration:none}
.kruimel a:hover{color:var(--paper)}

h1{margin:0;font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-weight:600;
  font-size:clamp(27px,6vw,38px);line-height:1.12;letter-spacing:-.005em;text-wrap:balance}
.intro{margin:10px 0 0;color:var(--muted);max-width:52ch}

form.zoek{display:flex;gap:9px;margin:26px 0 0;flex-wrap:wrap}
form.zoek input{flex:1 1 15rem;padding:13px 16px;border-radius:12px;background:rgba(0,0,0,.3);
  border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:15px;outline:none}
form.zoek input:focus{border-color:var(--accent)}
form.zoek input::placeholder{color:#5F6672}
form.zoek button{padding:13px 22px;border:0;border-radius:12px;cursor:pointer;background:var(--accent);
  color:#04170F;font-family:inherit;font-size:15px;font-weight:600}

.telling{margin:24px 0 12px;font-size:13px;color:var(--muted)}
.telling b{color:var(--paper);font-weight:500}

/* de vermeldingen */
.rij{display:grid;gap:12px;margin:0;grid-template-columns:repeat(auto-fill,minmax(15.5rem,1fr))}
.item{
  position:relative;display:flex;gap:14px;align-items:flex-start;overflow:hidden;
  padding:18px;border-radius:18px;text-decoration:none;color:var(--paper);
  background:linear-gradient(180deg,rgba(255,255,255,.055),rgba(255,255,255,.02));
  box-shadow:inset 0 1px 0 rgba(255,255,255,.09),inset 0 0 0 1px rgba(255,255,255,.05);
  transition:transform .14s ease,box-shadow .2s ease;
}
.item::before{
  content:"";position:absolute;left:0;right:0;top:0;height:2px;
  background:linear-gradient(90deg,transparent,var(--merk,var(--accent)),transparent);
  opacity:.7;
}
.item:hover{transform:translateY(-2px);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.12),inset 0 0 0 1px rgba(255,255,255,.09),
             0 18px 34px -20px rgba(0,0,0,.9)}
.item:active{transform:none}

.pas{width:56px;height:56px;flex:none;border-radius:50%;overflow:hidden;background:#fff;
  display:grid;place-items:center;
  box-shadow:0 0 0 1px rgba(255,255,255,.14),0 0 0 4px rgba(10,12,16,.7)}
.pas img{width:100%;height:100%;object-fit:cover;display:block}
.pas span{font-family:"Bodoni Moda",ui-serif,Georgia,serif;font-size:21px;font-weight:600;
  color:var(--merk,#1d1a15)}

.item__l{min-width:0;flex:1}
.item__naam{display:block;font-weight:600;font-size:16px;line-height:1.25;letter-spacing:-.01em}
.item__wie{display:block;margin:3px 0 0;font-size:12.5px;color:var(--muted)}
.item__kort{display:block;margin:9px 0 0;font-size:12.5px;line-height:1.45;color:#C3C8D0;
  overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.item__voet{display:flex;align-items:center;gap:9px;margin:11px 0 0;font-size:12px}
.item__plaats{color:var(--merk,var(--accent));font-weight:500}
.item__vak{color:#6E747D}

/* vakken op de startpagina */
.groep{margin:30px 0 0}
.groep h2{margin:0 0 12px;font-size:14px;font-weight:500;color:#C7CCD4}
.tags{display:flex;flex-wrap:wrap;gap:8px}
.tag{display:inline-flex;align-items:center;gap:7px;padding:9px 14px;border-radius:11px;
  text-decoration:none;color:#C7CCD4;background:rgba(255,255,255,.045);
  border:1px solid var(--hair);font-size:13.5px;transition:background .18s ease}
.tag:hover{background:rgba(255,255,255,.09);color:var(--paper)}
.tag b{color:var(--accent);font-weight:600;font-size:12px}
.tag.leeg{color:#5F6672;background:transparent;border-style:dashed;pointer-events:none}

.leegmelding{margin:24px 0 0;padding:20px 22px;border-radius:14px;
  background:rgba(255,255,255,.035);border:1px solid var(--hair);color:#BEC4CC;font-size:14px}
.leegmelding b{color:var(--paper);font-weight:500}
.leegmelding a{color:var(--accent);text-decoration:none}

.slot{margin:44px 0 0;padding:20px 0 0;border-top:1px solid var(--hair);
  font-size:13px;color:var(--muted);display:flex;gap:20px;flex-wrap:wrap}
.slot a{color:var(--accent);text-decoration:none}
.slot a:hover{text-decoration:underline}
:where(a,button,input):focus-visible{outline:2px solid var(--accent);outline-offset:3px;border-radius:8px}
</style>
</head>
<body>
<div class="wrap">

<?php if ($vak !== '' || $zoek !== '') : ?>
  <p class="kruimel"><a href="gids">De gids</a> &rsaquo; <?php echo e($vak !== '' ? vak_kop($vak) : 'Zoeken'); ?></p>
<?php endif; ?>

<h1><?php echo e($vak !== '' ? vak_kop($vak) : ($zoek !== '' ? 'Zoeken in de gids' : 'Vind een vakman')); ?></h1>
<?php if ($intro !== '') : ?><p class="intro"><?php echo e($intro); ?></p><?php endif; ?>

<form class="zoek" method="get" action="gids.php">
  <input type="search" name="q" value="<?php echo e($zoek); ?>"
         placeholder="Naam, bedrijf, plaats of vak" aria-label="Zoeken in de gids">
  <button type="submit">Zoeken</button>
</form>

<?php if ($vak !== '' || $zoek !== '') : ?>

  <?php if ($aantal === 0) : ?>
    <div class="leegmelding">
      <?php if ($zoek !== '') : ?>
        <b>Niets gevonden voor "<?php echo e($zoek); ?>".</b><br>
        Probeer een kortere zoekterm, of <a href="gids">kies een vakgebied</a>.
      <?php else : ?>
        <b>Hier staat nog niemand.</b><br>
        Ben jij <?php echo e(mb_strtolower(vak_label($vak))); ?>?
        <a href="create.php">Maak je kaart aan</a> en zet je vermelding aan, dan sta je hier als eerste.
      <?php endif; ?>
    </div>
  <?php else : ?>

    <p class="telling">
      <b><?php echo $aantal; ?></b> <?php echo $aantal === 1 ? 'vermelding' : 'vermeldingen'; ?>
      <?php if (count($plaatsen) > 1) : ?>
        in <?php echo count($plaatsen); ?> plaatsen
      <?php elseif (count($plaatsen) === 1) : ?>
        in <?php echo e($plaatsen[0]); ?>
      <?php endif; ?>
    </p>

    <div class="rij">
      <?php foreach ($lijst as $r) :
          $titel = $r['bedrijf'] !== '' ? $r['bedrijf'] : $r['naam'];
          $wie   = array();
          if ($r['bedrijf'] !== '' && $r['naam'] !== '') {
              $wie[] = $r['naam'];
          }
          if ($r['functie'] !== '') {
              $wie[] = $r['functie'];
          }
          $merk = $r['kleur'] !== '' ? $r['kleur'] : '';
      ?>
        <a class="item" href="<?php echo e($r['url']); ?>"
           <?php if ($merk !== '') : ?>style="--merk:<?php echo e($merk); ?>"<?php endif; ?>>
          <span class="pas">
            <?php if ($r['foto'] !== '') : ?>
              <img src="<?php echo e($r['foto']); ?>" alt="" width="56" height="56" loading="lazy">
            <?php else : ?>
              <span><?php echo e(initialen($titel)); ?></span>
            <?php endif; ?>
          </span>
          <span class="item__l">
            <span class="item__naam"><?php echo e($titel); ?></span>
            <?php if (!empty($wie)) : ?>
              <span class="item__wie"><?php echo e(implode(' — ', $wie)); ?></span>
            <?php endif; ?>
            <?php if ($r['kort'] !== '') : ?>
              <span class="item__kort"><?php echo e($r['kort']); ?></span>
            <?php endif; ?>
            <span class="item__voet">
              <?php if ($r['plaats'] !== '') : ?>
                <span class="item__plaats"><?php echo e($r['plaats']); ?></span>
              <?php endif; ?>
              <?php if ($r['vak'] !== '' && ($vak === '' || $zoek !== '')) : ?>
                <span class="item__vak"><?php echo e(vak_label($r['vak'])); ?></span>
              <?php endif; ?>
            </span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($vak !== '' && $aantal < GIDS_DREMPEL) : ?>
      <div class="leegmelding">
        <b>Deze categorie is nog jong.</b><br>
        Er staan er nog maar <?php echo $aantal; ?>, dus hij is nog niet vindbaar via Google.
        Ben jij ook <?php echo e(mb_strtolower(vak_label($vak))); ?>?
        <a href="create.php">Zet je kaart erbij</a>.
      </div>
    <?php endif; ?>

  <?php endif; ?>

<?php else : ?>

  <?php
  $totaal = 0;
  foreach ($tellingen as $n) {
      $totaal += $n;
  }
  ?>
  <p class="telling"><b><?php echo $totaal; ?></b> <?php echo $totaal === 1 ? 'bedrijf' : 'bedrijven'; ?> in de gids</p>

  <?php foreach (vakken() as $groepNaam => $groep) :
      $heeft = false;
      foreach ($groep as $slug => $label) {
          if (!empty($tellingen[$slug])) {
              $heeft = true;
              break;
          }
      }
  ?>
    <div class="groep">
      <h2><?php echo e($groepNaam); ?></h2>
      <div class="tags">
        <?php foreach ($groep as $slug => $label) :
            $n = isset($tellingen[$slug]) ? (int) $tellingen[$slug] : 0; ?>
          <?php if ($n > 0) : ?>
            <a class="tag" href="<?php echo e($slug); ?>"><?php echo e(vak_kop($slug)); ?> <b><?php echo $n; ?></b></a>
          <?php else : ?>
            <span class="tag leeg"><?php echo e(vak_kop($slug)); ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($totaal === 0) : ?>
    <div class="leegmelding">
      <b>De gids is nog leeg.</b><br>
      Zodra klanten hun vermelding aanzetten, verschijnen ze hier.
      <a href="create.php">Maak zelf een kaart aan</a>.
    </div>
  <?php endif; ?>

<?php endif; ?>

<div class="slot">
  <a href="gids">Alle vakgebieden</a>
  <a href="create.php">Zelf een kaart maken</a>
  <a href="bewerk.php">Je kaart aanpassen</a>
</div>

</div>
</body>
</html>
