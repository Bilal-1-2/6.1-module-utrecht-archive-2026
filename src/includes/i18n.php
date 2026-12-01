<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Alle tekstsleutels die de bezoekersapplicatie gebruikt, met uitleg voor het CMS. */
const TEKST_SLEUTELS = [
    'app_titel'          => 'Titel van de applicatie',
    'intro_titel'        => 'Start-pop-up: titel',
    'intro_tekst'        => 'Start-pop-up: uitleg (lege regel = nieuwe alinea)',
    'knop_start'         => 'Knop: starten',
    'knop_sluiten'       => 'Knop: sluiten',
    'knop_vorige'        => 'Knop: vorige stop',
    'knop_volgende'      => 'Knop: volgende stop',
    'knop_afspelen'      => 'Knop: afspelen',
    'knop_pauze'         => 'Knop: pauzeren',
    'knop_geluid_aan'    => 'Knop: geluid staat aan',
    'knop_geluid_uit'    => 'Knop: geluid staat uit',
    'knop_ondertitels'   => 'Knop: ondertitels',
    'knop_colofon'       => 'Knop: info / colofon',
    'knop_hulp'          => 'Knop: hulp',
    'knop_meer'          => 'Hotspotknop: tik voor meer',
    'knop_luister'       => 'Knop: geluid bij stop afspelen',
    'knop_nog_hier'      => 'Knop: ik ben er nog',
    'label_hoofdstuk'    => 'Label vóór de naam van het hoofdstuk',
    'label_kaart'        => 'Label van de mini-map',
    'label_tijdlijn'     => 'Label van de tijdlijn',
    'sleep_hint'         => 'Hint: slepen over de video',
    'reset_melding'      => 'Waarschuwing vóór automatische reset',
    'colofon_titel'      => 'Colofon: titel',
    'colofon_tekst'      => 'Colofon: tekst (lege regel = nieuwe alinea)',
    'fout_video'         => 'Melding als de video niet kan worden afgespeeld',
    'label_afbeelding'   => 'Label bij afbeeldingen in een stop ({n} = nummer, {totaal} = aantal)',
    'label_bron'         => 'Bronvermelding onder afbeeldingen',
];

function languages(bool $activeOnly = true): array
{
    $sql = 'SELECT id, code, naam, is_standaard, actief FROM talen' . ($activeOnly ? ' WHERE actief = 1' : '') . ' ORDER BY volgorde, naam';
    return q($sql)->fetchAll();
}

function default_language(): ?array
{
    return q('SELECT id, code, naam FROM talen WHERE is_standaard = 1 AND actief = 1 LIMIT 1')->fetch()
        ?: q('SELECT id, code, naam FROM talen WHERE actief = 1 ORDER BY volgorde LIMIT 1')->fetch()
        ?: null;
}

function language_by_code(string $code): ?array
{
    return q('SELECT id, code, naam FROM talen WHERE code = ? AND actief = 1', [$code])->fetch() ?: null;
}
