<?php

declare(strict_types=1);

/** Router for `php -S`: records the request so a test can read it. */
file_put_contents((string) getenv('COLLECTOR_LOG'), json_encode([
    'path' => $_SERVER['REQUEST_URI'],
    'headers' => getallheaders(),
    'body' => file_get_contents('php://input'),
]));

header('Content-Type: application/json');

echo '{}';
