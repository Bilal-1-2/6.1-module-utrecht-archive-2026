<?php
/**
 * Inhoud uit "Bronmateriaal_en_info.pdf" van Het Utrechts Archief, klaar om te importeren.
 *
 * - Nederlandse teksten: letterlijk uit het bronmateriaal, behalve waar 'eigen_tekst' => true
 *   (daar gaf het bronmateriaal alleen een titel; die tekst moet door HUA worden gecontroleerd).
 * - Engelse teksten: vertaling door de maker, ter controle door HUA.
 * - Tijdstippen: afgestemd op de film reel_668688640594552.mp4 (3:03), een fragment uit
 *   "Utrecht, zooals u het niet kent" (Polygoon, 1929). De boot vaart van de Gaardbrug
 *   naar het noorden en eindigt onder de Stadhuisbrug.
 * - Kaart: schematisch, noorden boven (0–100).
 * - Afbeeldingen: verkleinde kopieën (max. 1600 px) in database/bronmateriaal/.
 *   'bron' is de link uit het bronmateriaal, in dezelfde volgorde als de bestandsnummers.
 */
declare(strict_types=1);

$HUA = 'https://hetutrechtsarchief.nl/beeld/';

return [
    'video' => [
        'bestand' => __DIR__ . '/../img-vid/reel_668688640594552.mp4',
        'naam'    => 'oudegracht-1929.mp4',
        'titel'   => 'Een vaart door de Utrechtsche grachten (1929)',
        'duur'    => 182.8,
        // Ondertitels: de film is stil, op de openingstitel na. Voor Engelstalige bezoekers wordt die vertaald.
        'ondertitels' => [
            'en' => "WEBVTT\n\n00:00:00.000 --> 00:00:03.600\nA trip along the canals of Utrecht\nand the typical \"wharves\" beside them.\n",
        ],
    ],

    'afbeeldingen' => [
        'hua-1-1.jpg'  => ['bron' => $HUA . 'E154E77CBAE1BBADE0538F04000A554F',
            'nl' => 'Uitzicht vanaf de Gaardbrug over de Oudegracht, met fietsen en bloembakken op de brugleuning.',
            'en' => 'View from the Gaardbrug along the Oudegracht, with bicycles and flower boxes on the bridge railing.'],
        'hua-1-2.jpg'  => ['bron' => $HUA . '0B35692A2EFE5C49924AB82E3B6FEA43',
            'nl' => 'Doorkijk onder een brugboog naar de verlichte Oudegracht in de avond.',
            'en' => 'View through a bridge arch towards the illuminated Oudegracht in the evening.'],
        'hua-1a.jpg'   => ['bron' => $HUA . '17304FEB14DD50B580B52031DBDAE08C',
            'nl' => 'Zwart-witfoto van een werf met een trap en de deuren van werfkelders onder de straat.',
            'en' => 'Black-and-white photo of a wharf with steps and the doors of wharf cellars beneath the street.'],
        'hua-1b.jpg'   => ['bron' => $HUA . 'FF48325FF02695B5E0538F04000A4889',
            'nl' => 'Hoekpand met Café De Postillon bij de Gaardbrug.',
            'en' => 'Corner building with Café De Postillon near the Gaardbrug.'],
        'hua-1c1.jpg'  => ['bron' => $HUA . 'B92A187339A5B6C3E0534701000ABA07',
            'nl' => 'Smalle Oudegracht met hoge grachtenpanden die in het water weerspiegelen.',
            'en' => 'Narrow stretch of the Oudegracht with tall canal houses reflected in the water.'],
        'hua-1c2.jpg'  => ['bron' => $HUA . '74208D558E535B50BA7C6690258D82BD',
            'nl' => 'Ingekleurde ansichtkaart: Utrecht, Oudegracht met Maartensbrug.',
            'en' => 'Hand-coloured postcard: Utrecht, Oudegracht with the Maartensbrug.'],
        'hua-1c3.jpg'  => ['bron' => $HUA . 'FCC5D27D5122834BE0538F04000A363D',
            'nl' => 'Werfmuur met ingangen van werfkelders vlak boven het water.',
            'en' => 'Wharf wall with entrances to wharf cellars just above the water.'],
        'hua-1c4.jpg'  => ['bron' => $HUA . '914585185317B66CE0534701000A4FFB',
            'nl' => 'De Oudegracht met een brug op de achtergrond en auto\'s op de straat langs het water.',
            'en' => 'The Oudegracht with a bridge in the background and cars on the street along the water.'],
        'hua-1c5.jpg'  => ['bron' => $HUA . 'E7B5AE826B105025BA2D34396DA909A1',
            'nl' => 'Oude kleurenfoto van de Oudegracht met werven, een brug en oude auto\'s langs de gracht.',
            'en' => 'Old colour photo of the Oudegracht with wharves, a bridge and vintage cars along the canal.'],
        'hua-2-1.jpg'  => ['bron' => $HUA . 'C744769E072555D49E2E03E92DBCB604',
            'nl' => 'De Maartensbrug met twee bogen, weerspiegeld in het stille water.',
            'en' => 'The Maartensbrug with its two arches, reflected in the still water.'],
        'hua-2-2.jpg'  => ['bron' => $HUA . '62665B8EA2525EC3A01EDA19075CF809',
            'nl' => 'De bogen van de Maartensbrug van dichtbij, met fietsen op de brug.',
            'en' => 'Close-up of the arches of the Maartensbrug, with bicycles on the bridge.'],
        'hua-2-3.jpg'  => ['bron' => $HUA . 'B2BD88E3DE5B2173E0534701000A486F',
            'nl' => 'Zwart-witfoto van een man op een volgeladen schuit onder de boog van de Maartensbrug.',
            'en' => 'Black-and-white photo of a man on a loaded barge under the arch of the Maartensbrug.'],
        'hua-2-4.jpg'  => ['bron' => $HUA . '9196B3E9A5CA84CCE0534701000AE217',
            'nl' => 'De Oudegracht bij de Maartensbrug in de schemering, met verlichte gevels.',
            'en' => 'The Oudegracht near the Maartensbrug at dusk, with lit-up facades.'],
        'hua-2-5.jpg'  => ['bron' => $HUA . '40B5CB65EE7835E2E0638F04000A82E2',
            'nl' => 'Een rondvaartboot vaart onder de brug door, met rode bloemen op de voorgrond.',
            'en' => 'A canal tour boat passes under the bridge, with red flowers in the foreground.'],
        'hua-2a.jpg'   => ['bron' => $HUA . '72DD2DCB9BAC546FBBBCF5C1111CC735',
            'nl' => 'Zwart-witfoto van steigers bij werkzaamheden aan een werf en brug aan de Vismarkt.',
            'en' => 'Black-and-white photo of scaffolding during work on a wharf and bridge at the Vismarkt.'],
        'hua-3-1.jpg'  => ['bron' => $HUA . '452C4EF2E0F15EDA9ACADF86F8E57F51',
            'nl' => 'Schilderij van de Vismarkt met de Kalisbrug en het overdekte afslaghuisje op de brug.',
            'en' => 'Painting of the Vismarkt with the Kalisbrug and the covered auction stall on the bridge.'],
        'hua-3-2.jpg'  => ['bron' => $HUA . 'B92F162A1FAB12C0E0534701000A2676',
            'nl' => 'Terrassen vol mensen op de Vismarkt.',
            'en' => 'Busy terraces on the Vismarkt.'],
        'hua-3-4.jpg'  => ['bron' => $HUA . 'B92C390A7BF7CB12E0534701000AB712',
            'nl' => 'Rondvaartboot bij de Kalisbrug, met terrassen op de werf.',
            'en' => 'Canal tour boat near the Kalisbrug, with terraces on the wharf.'],
        'hua-5-1.jpg'  => ['bron' => $HUA . 'AA8056D41AB75229B8D85A70192C714D',
            'nl' => 'Zwart-witfoto van de boog van de Stadhuisbrug en de werf eronder.',
            'en' => 'Black-and-white photo of the arch of the Stadhuisbrug and the wharf beneath it.'],
        'hua-5-2.jpg'  => ['bron' => $HUA . 'E368FFAC3A8A51798AB601A94CEAB7AE',
            'nl' => 'Werf met bomen in herfstkleuren bij de Stadhuisbrug.',
            'en' => 'Wharf with trees in autumn colours near the Stadhuisbrug.'],
        'hua-5-3.jpg'  => ['bron' => $HUA . 'DB73D181F47BBAE0E0538F04000AC07C',
            'nl' => 'Terrassen op de werf onder het stadhuis, met een boom in herfstkleuren.',
            'en' => 'Terraces on the wharf below the city hall, with a tree in autumn colours.'],
        'hua-5-4.jpg'  => ['bron' => $HUA . 'B92BB223D89518E0E0534701000A7B09',
            'nl' => 'Het witte stadhuis aan de Stadhuisbrug, met bootjes en terrassen op de werf.',
            'en' => 'The white city hall at the Stadhuisbrug, with boats and terraces on the wharf.'],
    ],

    'stops' => [
        [
            'tijd' => 4, 'x' => 66.4, 'y' => 96.7,
            'kort' => ['nl' => 'Start', 'en' => 'Start'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => [],
            'nl' => ['titel' => 'Een vaart over de Oudegracht',
                'tekst' => "Tussen de Gaardbrug en de Bezembrug ligt een bijzonder stuk van de Utrechtse Oudegracht. Je vindt er historische bruggen, oude handelshuizen, werfkelders en sporen van het middeleeuwse handelsleven. Een aantal plekken worden tijdens het boottochtje uitgelicht.\n\nDe beelden komen uit de film ‘Utrecht, zooals u het niet kent’ uit 1929."],
            'en' => ['titel' => 'A trip along the Oudegracht',
                'tekst' => "Between the Gaardbrug and the Bezembrug lies a special stretch of Utrecht’s Oudegracht. Here you will find historic bridges, old merchants’ houses, wharf cellars and traces of medieval trade. Several places are highlighted during the boat trip.\n\nThe footage comes from the 1929 film ‘Utrecht, zooals u het niet kent’ (Utrecht as you don’t know it)."],
        ],
        [
            'tijd' => 12, 'x' => 65.1, 'y' => 87.9,
            'kort' => ['nl' => 'Gaardbrug', 'en' => 'Gaardbrug'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-1-1.jpg', 'hua-1-2.jpg'],
            'nl' => ['titel' => 'De Gaardbrug',
                'tekst' => "De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd.\n\nVanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken."],
            'en' => ['titel' => 'The Gaardbrug',
                'tekst' => "The Gaardbrug is one of the bridges over Utrecht’s Oudegracht. It takes its name from the former bishop’s garden, which was also called the ‘gaard’.\n\nFrom the bridge you can see the Oudegracht and the Dom Tower, which makes it a popular spot for taking photos."],
        ],
        [
            'tijd' => 28, 'x' => 64.3, 'y' => 84.4,
            'kort' => ['nl' => 'Werfkelders', 'en' => 'Wharf cellars'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-1a.jpg'],
            'nl' => ['titel' => 'De middeleeuwse werven en werfkelders',
                'tekst' => "Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water.\n\nHandelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad."],
            'en' => ['titel' => 'The medieval wharves and wharf cellars',
                'tekst' => "Along the canal you can see the unusual combination of a raised street and a lower wharf by the water.\n\nMerchants used the wharf cellars to store goods and to unload them straight from the ships. This is how the Oudegracht grew into an important trade route through the city."],
        ],
        [
            'tijd' => 42, 'x' => 63.3, 'y' => 81.1,
            'kort' => ['nl' => 'De Postillon', 'en' => 'De Postillon'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-1b.jpg'],
            'eigen_tekst' => true,
            'nl' => ['titel' => 'Café De Postillon',
                'tekst' => "Bij de Gaardbrug, op Oudegracht 148, staat het hoekpand van Café De Postillon."],
            'en' => ['titel' => 'Café De Postillon',
                'tekst' => "Near the Gaardbrug, at Oudegracht 148, stands the corner building of Café De Postillon."],
        ],
        [
            'tijd' => 62, 'x' => 57.3, 'y' => 64.5,
            'kort' => ['nl' => 'Lijnmarkt', 'en' => 'Lijnmarkt'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-1c2.jpg', 'hua-1c5.jpg', 'hua-1c3.jpg'],
            'eigen_tekst' => true,
            'nl' => ['titel' => 'Lijnmarkt en Lichte Gaard',
                'tekst' => "Na de Gaardbrug vaar je langs de Lijnmarkt en de Lichte Gaard.\n\nOp de oude foto’s en ansichtkaarten zie je hoe de huizen, werven en werfkelders langs dit stuk van de gracht er vroeger uitzagen."],
            'en' => ['titel' => 'Lijnmarkt and Lichte Gaard',
                'tekst' => "After the Gaardbrug you pass the Lijnmarkt and the Lichte Gaard.\n\nThe old photos and postcards show what the houses, wharves and wharf cellars along this stretch of the canal used to look like."],
        ],
        [
            'tijd' => 78, 'x' => 48.2, 'y' => 45.9,
            'kort' => ['nl' => 'Maartensbrug', 'en' => 'Maartensbrug'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-2-3.jpg', 'hua-2-1.jpg', 'hua-2-2.jpg'],
            'nl' => ['titel' => 'De Maartensbrug',
                'tekst' => "De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein.\n\nDe eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht."],
            'en' => ['titel' => 'The Maartensbrug',
                'tekst' => "The Maartensbrug is the oldest bridge over Utrecht’s Oudegracht. It was originally called the Borchbrug, because it led to the bishop’s castle where Domplein is today.\n\nThe first stone bridge was built in 1404 and widened in 1906 to make room for growing traffic and the horse-drawn tram. Its current name refers to Saint Martin, the patron saint of Utrecht."],
        ],
        [
            'tijd' => 106, 'x' => 41.7, 'y' => 35.5,
            'kort' => ['nl' => 'Vismarkt', 'en' => 'Fish market'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-2a.jpg'],
            'nl' => ['titel' => 'De Vismarkt',
                'tekst' => "De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld.\n\nDit deel van de gracht ontleent zijn naam dan ook aan de markt."],
            'en' => ['titel' => 'The Vismarkt',
                'tekst' => "The Vismarkt (Fish Market) is the oldest market in Utrecht. For centuries, fish has been traded on the stretch of the Oudegracht between the Stadhuisbrug and the Maartensbrug.\n\nThat is why this part of the canal is named after the market."],
        ],
        [
            'tijd' => 113, 'x' => 38.0, 'y' => 25.8,
            'kort' => ['nl' => 'Kalisbrug', 'en' => 'Kalisbrug'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-3-1.jpg', 'hua-3-4.jpg', 'hua-3-2.jpg'],
            'nl' => ['titel' => 'De Kalisbrug',
                'tekst' => "De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan.\n\nDe vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970."],
            'en' => ['titel' => 'The Kalisbrug',
                'tekst' => "The Kalisbrug, also called the Visbrug (Fish Bridge), was an important part of the Vismarkt and served as the fish auction. Once enough fish had been brought in, the town crier announced the sale.\n\nThe fish was kept fresh in fish cages hanging in the canal and sold from fish stalls on the bridge. The traditional fish market disappeared in the early 20th century, but fishmongers remained active in the shops on the Vismarkt for a long time. The last traditional fish shop closed in 1970."],
        ],
        [
            'tijd' => 135, 'x' => 31.8, 'y' => 10.2,
            'kort' => ['nl' => 'Stadhuisbrug', 'en' => 'Stadhuisbrug'],   // naam op de kaart (max. 15 tekens)
            'afbeeldingen' => ['hua-5-4.jpg', 'hua-5-1.jpg', 'hua-5-3.jpg'],
            'nl' => ['titel' => 'De Stadhuisbrug en het stadhuis',
                'tekst' => "De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw.\n\nDe brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug."],
            'en' => ['titel' => 'The Stadhuisbrug and the city hall',
                'tekst' => "The Stadhuisbrug owes its name to Utrecht’s city hall, which stands right next to the bridge. The city council has been based here since the 14th century.\n\nThe bridge was created in the 16th century, when two existing bridges, the Broodbrug and the Huidenbrug, were joined together and vaulted over. The square this created was used for public announcements of the city council’s decisions and later became known as the Stadhuisbrug."],
        ],
    ],

    // Vaste teksten die bij deze inhoud horen (overschrijven de voorbeeldteksten).
    'teksten' => [
        'nl' => [
            'app_titel'        => 'De Oudegracht',
            'intro_titel'      => 'Vaar mee over de Oudegracht',
            'intro_tekst'      => "Vaar mee van de Gaardbrug naar het stadhuis, in een film uit 1929.\n\nGebruik de pijlen of sleep over het beeld om door de film te gaan. Tik op de gouden knop om oude foto’s en het verhaal van die plek te bekijken.",
            'colofon_tekst'    => "Het Utrechts Archief bewaart en beheert archieven en collecties over de geschiedenis van Utrecht en omgeving, en maakt die toegankelijk voor iedereen.\n\nFilm: fragment uit ‘Utrecht, zooals u het niet kent’ (Polygoon, 1929). Foto’s, schilderijen en ansichtkaarten: collectie Het Utrechts Archief.\n\nDeze interactieve applicatie over de Oudegracht is gemaakt voor de expositie van Het Utrechts Archief.\n\nOntwerp en ontwikkeling: Bilal Darwish, Grafisch Lyceum Utrecht (2026).",
            'label_afbeelding' => 'Afbeelding {n} van {totaal}',
            'label_bron'       => 'Beeld: Het Utrechts Archief',
        ],
        'en' => [
            'app_titel'        => 'The Oudegracht',
            'intro_titel'      => 'Sail along the Oudegracht',
            'intro_tekst'      => "Sail from the Gaardbrug to the city hall, in a film from 1929.\n\nUse the arrows or drag across the picture to move through the film. Tap the gold button to see old photos and the story of that place.",
            'colofon_tekst'    => "Het Utrechts Archief (Utrecht Archives) preserves and manages archives and collections about the history of Utrecht and its surroundings, and makes them accessible to everyone.\n\nFilm: fragment from ‘Utrecht, zooals u het niet kent’ (Polygoon, 1929). Photos, paintings and postcards: collection of Het Utrechts Archief.\n\nThis interactive application about the Oudegracht was made for the exhibition at Het Utrechts Archief.\n\nDesign and development: Bilal Darwish, Grafisch Lyceum Utrecht (2026).",
            'label_afbeelding' => 'Image {n} of {totaal}',
            'label_bron'       => 'Image: Het Utrechts Archief',
        ],
    ],
];
