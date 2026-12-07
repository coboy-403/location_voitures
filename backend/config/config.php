<?php

date_default_timezone_set('Africa/Casablanca');

define('APP_NAME', 'Location Voitures');

define('BASE_URL', 'http://localhost/location_voitures');

define('UPLOAD_VEHICULES', __DIR__ . '/../uploads/vehicules/');

define('UPLOAD_DEPART', __DIR__ . '/../uploads/depart/');

define('UPLOAD_RETOUR', __DIR__ . '/../uploads/retour/');

define('UPLOAD_DEGATS', __DIR__ . '/../uploads/degats/');

define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);

define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);