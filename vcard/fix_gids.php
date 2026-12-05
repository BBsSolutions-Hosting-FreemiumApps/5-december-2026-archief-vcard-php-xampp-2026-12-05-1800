<?php
/**
 * Eenmalig fix-script: zet in_gids en gids_vak in een kaartbestand.
 * Verwijder dit bestand na gebruik.
 *
 * Gebruik: fix_gids.php?u=bensmetlist&vak=aannemers
 */
require __DIR__ . '/lib.php';

$slug = make_slug(isset($_GET['u']) ? $_GET['u'] : '');
$vak  = make_slug(isset($_GET['vak']) ? $_GET['vak'] : '');
$aan  = isset($_GET['aan']) ? (int) $_GET['aan'] : 1;

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if ($slug === '' || !is_file(CARD_DIR . '/' . $slug . '.json')) {
    die('<p style="font:16px sans-serif;padding:20px;color:red">Kaart niet gevonden: ' . e($slug) . '</p><p style="font:13px sans-serif;padding:0 20px">Beschikbare vakken: ' . implode(', ', vak_slugs()) . '</p>');
}
if ($vak !== '' && !is_vak($vak)) {
    die('<p style="font:16px sans-serif;padding:20px;color:red">Ongeldig vak: ' . e($vak) . '</p><p style="font:13px sans-serif;padding:0 20px">Kies uit: ' . implode(', ', vak_slugs()) . '</p>');
}

$card = json_load(CARD_DIR . '/' . $slug . '.json');
$card['in_gids']  = (bool) $aan;
$card['gids_vak'] = $vak;

if (json_save(CARD_DIR . '/' . $slug . '.json', $card)) {
    echo '<p style="font:16px sans-serif;padding:20px;color:green">Opgeslagen. <b>' . e($slug) . '</b> staat nu ';
    echo $aan ? 'in de gids als <b>' . e($vak) . '</b>' : 'niet in de gids';
    echo '.</p>';
    echo '<p style="font:14px sans-serif;padding:0 20px"><a href="' . e(CARD_BASE . $slug) . '">Open de kaart</a> om het te controleren.</p>';
} else {
    echo '<p style="font:16px sans-serif;padding:20px;color:red">Opslaan mislukt.</p>';
}

$rec = admin_load($slug);
if ($rec !== null) {
    $rec['in_gids'] = (bool) $aan;
    $rec['vak']     = $vak;
    admin_save($slug, $rec);
    echo '<p style="font:13px sans-serif;padding:0 20px;color:#999">Admin-record ook bijgewerkt.</p>';
}
