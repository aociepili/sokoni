<?php

// Adresse de duka-api, sans « / » final.
// En ligne, définir la variable d'environnement DUKA_API_URL (ex. SetEnv DUKA_API_URL https://api.exemple.com/api dans .htaccess).
define('API_URL', rtrim(getenv('DUKA_API_URL') ?: 'http://localhost/duka-api/api', '/'));

// Taux de change en ligne : service gratuit, sans clé, mis à jour une fois par jour. Il demande de citer sa source (rates/index.php).
define('ONLINE_RATES_URL', getenv('DUKA_RATES_URL') ?: 'https://open.er-api.com/v6/latest/USD');
