<?php
/* Geeft de geheime link van het beheer op deze computer. */
declare(strict_types=1);
const EIGEN_COMPUTER = true;
require __DIR__ . '/../kern/site.php';
echo 'http://127.0.0.1:4173/beheer/?', opslag()->sleutel(), "\n";
