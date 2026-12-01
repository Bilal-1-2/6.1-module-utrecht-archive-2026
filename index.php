<?php
// Gemak voor de lokale Docker-omgeving: de projectmap doorsturen naar de applicatie.
// Op de echte server is src/public de document root en wordt dit bestand niet gebruikt.
header('Location: src/public/', true, 302);
