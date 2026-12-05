# Vaknamen voor de gids

## Regels die ik heb aangehouden

Meervoud, want de pagina toont meerdere mensen. Kleine letters, geen accenten, geen apostrofs. Streepje waar het echt nodig is. Het woord dat iemand zelf zou intikken, niet de vakterm die alleen jij kent (dus `loodgieters`, niet `sanitair-installateurs`).

## De lijst

**Bouw en klussen**
`timmermannen` · `loodgieters` · `elektriciens` · `stukadoors` · `schilders` · `dakdekkers` · `metselaars` · `tegelzetters` · `glaszetters` · `stratenmakers` · `voegers` · `installateurs` · `aannemers` · `klusbedrijven` · `isolatiebedrijven`

**Huis en tuin**
`hoveniers` · `boomverzorgers` · `schoonmakers` · `glazenwassers` · `verhuizers` · `stoffeerders` · `keukenbouwers` · `zonnepanelen`

**Verzorging en uiterlijk**
`kappers` · `schoonheidsspecialisten` · `nagelstylisten` · `pedicures` · `masseurs` · `barbiers`

**Gezondheid en sport**
`fysiotherapeuten` · `dietisten` · `personal-trainers` · `yogadocenten` · `tandartsen`

**Auto en vervoer**
`autobedrijven` · `fietsenmakers` · `taxibedrijven` · `koeriers` · `rijscholen` · `autopoetsers`

**Eten en drinken**
`bakkers` · `slagers` · `traiteurs` · `foodtrucks` · `restaurants` · `catering`

**Zakelijk en advies**
`boekhouders` · `makelaars` · `hypotheekadviseurs` · `advocaten` · `coaches` · `administratiekantoren`

**Creatief en media**
`fotografen` · `videografen` · `webdesigners` · `tekstschrijvers` · `drukkerijen` · `djs`

**Dieren**
`dierenartsen` · `hondentrimmers` · `hondenuitlaatservices`

Dat zijn er 62. Reserveer ze allemaal, publiceer er straks veel minder (zie onderaan).

## Plakken in lib.php

Dit vervangt de bestaande `$RESERVED`-regel. De systeemnamen die er al in stonden zijn behouden.

```php
$RESERVED = array(
    /* systeem */
    'admin', 'api', 'app', 'assets', 'beheer', 'bewerk', 'blog', 'cdn', 'check',
    'contact', 'create', 'css', 'data', 'dashboard', 'deals', 'demo', 'docs',
    'email', 'ftp', 'gids', 'help', 'img', 'import', 'index', 'js', 'klanten',
    'login', 'mail', 'myfreemium', 'new', 'nieuw', 'over', 'pricing', 'prijzen',
    'privacy', 'root', 'save', 'save_card', 'static', 'support', 'test', 'upload',
    'user', 'vak', 'vb', 'vcard', 'voorbeeld', 'voorwaarden', 'wachtwoord', 'www',
    'zoek', 'zoeken',

    /* bouw en klussen */
    'timmermannen', 'loodgieters', 'elektriciens', 'stukadoors', 'schilders',
    'dakdekkers', 'metselaars', 'tegelzetters', 'glaszetters', 'stratenmakers',
    'voegers', 'installateurs', 'aannemers', 'klusbedrijven', 'isolatiebedrijven',

    /* huis en tuin */
    'hoveniers', 'boomverzorgers', 'schoonmakers', 'glazenwassers', 'verhuizers',
    'stoffeerders', 'keukenbouwers', 'zonnepanelen',

    /* verzorging */
    'kappers', 'schoonheidsspecialisten', 'nagelstylisten', 'pedicures',
    'masseurs', 'barbiers',

    /* gezondheid en sport */
    'fysiotherapeuten', 'dietisten', 'personal-trainers', 'yogadocenten', 'tandartsen',

    /* auto en vervoer */
    'autobedrijven', 'fietsenmakers', 'taxibedrijven', 'koeriers', 'rijscholen',
    'autopoetsers',

    /* eten en drinken */
    'bakkers', 'slagers', 'traiteurs', 'foodtrucks', 'restaurants', 'catering',

    /* zakelijk */
    'boekhouders', 'makelaars', 'hypotheekadviseurs', 'advocaten', 'coaches',
    'administratiekantoren',

    /* creatief */
    'fotografen', 'videografen', 'webdesigners', 'tekstschrijvers', 'drukkerijen', 'djs',

    /* dieren */
    'dierenartsen', 'hondentrimmers', 'hondenuitlaatservices',
);
```

## Publiceer ze niet allemaal

Reserveren en publiceren zijn twee verschillende dingen. Reserveer alle 62 vandaag, zodat niemand ze kan claimen. Maar zet een vakpagina pas online als er minstens drie kaarten in staan.

Een pagina "Metselaars op MyFreemium" met nul resultaten is slecht voor Google en nog slechter voor een bezoeker, die ziet dat je gids leeg is en wegklikt. Met vijftien klanten en 62 categorieën heb je 62 dode pagina's. Met een drempel van drie heb je er misschien twee die er goed uitzien, en die groeien vanzelf mee.

## Twee dingen over privacy

Een doorzoekbare gids met namen, telefoonnummers en adressen is iets anders dan een kaart die je zelf rondstuurt. Je publiceert dan persoonsgegevens in een index. Daarom is jouw eigen idee van een aanvinkoptie precies goed, met twee aanvullingen: laat het standaard **uit** staan en laat mensen het aanvinken, niet andersom. En zorg dat eruit stappen net zo makkelijk is als erin.

Zet op de vakpagina zelf geen telefoonnummers en e-mailadressen, alleen naam, bedrijf, plaats en een link naar de kaart. Een lijst met honderden nummers wordt binnen een week leeggetrokken door spammers, en dan is jouw gids de bron van hun ellende.
