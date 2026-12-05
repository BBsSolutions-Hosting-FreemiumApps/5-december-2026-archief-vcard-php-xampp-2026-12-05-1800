<?php
/**
 * MyFreemium — wachtwoordhash maken
 * ------------------------------------------------------------------
 * Gebruik dit één keer om de waarde voor ADMIN_HASH in lib.php te
 * maken, en haal het daarna van de server.
 *
 * Dit bestand slaat niets op en wijzigt niets. Het rekent alleen een
 * hash uit en laat die zien.
 */

$hash = '';
$fout = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $ww = isset($_POST['ww']) ? (string) $_POST['ww'] : '';
    if (strlen($ww) < 10) {
        $fout = 'Kies iets van minstens 10 tekens. Dit wachtwoord beschermt de gegevens van al je klanten.';
    } else {
        $hash = password_hash($ww, PASSWORD_DEFAULT);
    }
}

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title>Wachtwoordhash maken</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&display=swap">
<style>
:root{--accent:#39E09B;--ink:#0A0C10;--paper:#F1ECE3;--muted:#8E949E;--hair:rgba(255,255,255,.09)}
*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;min-height:100vh;background:var(--ink);color:var(--paper);
  font:400 15px/1.65 "Archivo",ui-sans-serif,system-ui,-apple-system,sans-serif;
  display:grid;place-items:center;padding:clamp(16px,5vw,48px)}
.box{width:100%;max-width:34rem}
h1{margin:0 0 10px;font-size:20px;font-weight:500}
p{margin:0 0 16px;color:#C0C6CE;font-size:14px}
label{display:block;margin:0 0 6px;font-size:13px;font-weight:500;color:#C7CCD4}
input{width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.3);
  border:1px solid var(--hair);color:var(--paper);font-family:inherit;font-size:15px;outline:none}
input:focus{border-color:var(--accent)}
button{margin:12px 0 0;padding:13px 24px;border:0;border-radius:11px;cursor:pointer;
  background:var(--accent);color:#04170F;font-family:inherit;font-size:15px;font-weight:600}
.uit{margin:24px 0 0;padding:18px 20px;border-radius:13px;
  background:rgba(57,224,155,.07);border:1px solid rgba(57,224,155,.22)}
.uit h2{margin:0 0 8px;font-size:14px;font-weight:500}
code{display:block;padding:13px 15px;border-radius:10px;background:rgba(0,0,0,.45);
  font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;color:#BFE9D5;
  word-break:break-all;line-height:1.6}
.kopieer{margin:12px 0 0;padding:9px 15px;border:0;border-radius:9px;cursor:pointer;
  background:rgba(255,255,255,.08);color:#C7CCD4;font-family:inherit;font-size:12.5px;font-weight:500}
.kopieer:hover{background:rgba(255,255,255,.14);color:var(--paper)}
.fout{margin:16px 0 0;padding:12px 15px;border-radius:11px;font-size:13.5px;
  background:rgba(255,120,120,.1);border:1px solid rgba(255,120,120,.28);color:#FFC9C9}
.let{margin:22px 0 0;padding:15px 17px;border-radius:12px;background:rgba(255,255,255,.035);
  border:1px solid var(--hair);font-size:12.5px;color:var(--muted)}
.let b{color:#C7CCD4;font-weight:500}
</style>
</head>
<body>
<div class="box">

<h1>Wachtwoordhash maken</h1>
<p>Kies een wachtwoord voor je klantoverzicht. Je krijgt er een hash van terug die je in <code style="display:inline;padding:2px 6px">lib.php</code> plakt. Het wachtwoord zelf wordt nergens opgeslagen.</p>

<form method="post">
  <label for="ww">Wachtwoord</label>
  <input type="text" id="ww" name="ww" autocomplete="off" autofocus required
         placeholder="minstens 10 tekens">
  <button type="submit">Maak de hash</button>
</form>

<?php if ($fout !== '') : ?>
  <p class="fout"><?php echo e($fout); ?></p>
<?php endif; ?>

<?php if ($hash !== '') : ?>
<div class="uit">
  <h2>Plak deze regel in lib.php</h2>
  <code id="regel">define('ADMIN_HASH', '<?php echo e($hash); ?>');</code>
  <button class="kopieer" type="button" id="kopieer">Kopieer de regel</button>
</div>
<?php endif; ?>

<p class="let">
  <b>Daarna.</b> Vervang in lib.php de regel die begint met <code style="display:inline;padding:2px 6px">define('ADMIN_HASH'</code>
  door de regel hierboven, upload lib.php opnieuw, en haal dit bestand van de server.
  Zolang wachtwoord.php online staat kan iedereen die het adres kent er hashes mee maken.
  Dat is op zich niet gevaarlijk, maar het hoort er niet te staan.
</p>

</div>

<script>
var k = document.getElementById('kopieer');
if (k) {
  k.addEventListener('click', function () {
    var t = document.getElementById('regel').textContent;
    if (navigator.clipboard) {
      navigator.clipboard.writeText(t).then(function () {
        k.textContent = 'Gekopieerd';
        setTimeout(function () { k.textContent = 'Kopieer de regel'; }, 2200);
      });
    }
  });
}
</script>
</body>
</html>
