<?php
/**
 * MyFreemium — diagnostics v2
 * Toont de exacte PHP-fout die de 500 veroorzaakt.
 * Verwijder dit bestand zodra je klaar bent.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

echo "<pre style='background:#111;color:#eee;padding:20px;font:13px monospace;'>";
echo "PHP " . PHP_VERSION . "\n\n";

/* Stap 1: bestaat lib.php? */
$lib = __DIR__ . '/lib.php';
if (!is_file($lib)) {
    echo "FOUT: lib.php bestaat niet\n";
    exit;
}
echo "lib.php gevonden: " . number_format(filesize($lib)) . " bytes\n";

/* Stap 2: bevat lib.php de taalfuncties? */
$src = file_get_contents($lib);
$nodig = array('function t(', 'function th(', 'function lang_current(',
               'function vakken(', 'function gids_lijst(', 'deals.myfreemium.app');
foreach ($nodig as $n) {
    echo (strpos($src, $n) !== false ? "OK  " : "MIST") . " $n\n";
}

/* Stap 3: lib.php inladen en de fout opvangen */
echo "\n--- lib.php laden ---\n";
try {
    require $lib;
    echo "lib.php geladen zonder fout\n";
} catch (Throwable $e) {
    echo "FOUT: " . $e->getMessage() . " op regel " . $e->getLine() . "\n";
    exit;
}

/* Stap 4: taalfuncties testen */
echo "\nlang_current(): " . lang_current() . "\n";
echo "t('create.title'): " . t('create.title') . "\n";
echo "euro(2.00): " . euro(2.00) . "\n";
echo "is_vak('timmermannen'): " . (is_vak('timmermannen') ? 'ja' : 'nee') . "\n";

/* Stap 5: lang-bestanden */
echo "\n--- lang/ ---\n";
$langDir = __DIR__ . '/lang/';
if (!is_dir($langDir)) {
    echo "FOUT: map lang/ bestaat niet\n";
} else {
    foreach (glob($langDir . '*.php') as $f) {
        echo "OK  " . basename($f) . " (" . number_format(filesize($f)) . " bytes)\n";
    }
}

/* Stap 6: create.php op dubbele functies */
echo "\n--- functiebotsingen ---\n";
$lib_fn = array();
preg_match_all('/^\s*function\s+(\w+)\s*\(/m', $src, $m);
foreach ($m[1] as $n) { $lib_fn[$n] = true; }

foreach (array('create.php','save_card.php','bewerk.php','klanten.php','import.php') as $f) {
    $pad = __DIR__ . '/' . $f;
    if (!is_file($pad)) { echo "ONTBREEKT $f\n"; continue; }
    $s2 = file_get_contents($pad);
    preg_match_all('/^\s*function\s+(\w+)\s*\(/m', $s2, $m2);
    $bots = array_filter($m2[1], function($n) use ($lib_fn) {
        return isset($lib_fn[$n]) && $n !== 'str_starts_with' && $n !== 'e';
    });
    if ($bots) {
        echo "BOTSING $f: " . implode(', ', $bots) . "\n";
    } else {
        echo "OK  $f\n";
    }
}

echo "\n--- klaar ---\n";
echo "</pre>";
