<?php
/**
 * Toont de ruwe HTML die index.php genereert voor bmob.
 * Zo zien we of het gids-blok er wel of niet in zit.
 * Verwijder na gebruik.
 */
ob_start();
$_GET['u'] = 'bmob';
$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'nl-NL';
include __DIR__ . '/index.php';
$html = ob_get_clean();

// Zoek het gids-blok in de output
$pos = strpos($html, 'info-box');
echo "<pre style='font:13px monospace;background:#111;color:#eee;padding:20px'>";
if ($pos !== false) {
    echo "GEVONDEN op positie $pos:\n\n";
    echo htmlspecialchars(substr($html, max(0,$pos-100), 600));
} else {
    echo "INFO-BOX NIET GEVONDEN IN DE HTML OUTPUT\n\n";
    // Zoek de credit-regel
    $pos2 = strpos($html, 'credit');
    if ($pos2 !== false) {
        echo "Credit-blok omgeving:\n";
        echo htmlspecialchars(substr($html, max(0,$pos2-200), 400));
    }
}
echo "</pre>";
