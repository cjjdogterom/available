<?php
/* Maakt alle pagina's opnieuw. Gebruik, vanuit de hoofdmap:  php bouw/maak_site.php
   Op de hosting is dit niet nodig: daar doet het beheer dit zelf bij het inloggen en na elke wijziging. */
declare(strict_types=1);
require __DIR__ . '/../kern/site.php';

geheime_sleutel();  // maakt prive/geheime-link.txt als die er nog niet is
echo publiceer(), " pagina's gewijzigd\n";
