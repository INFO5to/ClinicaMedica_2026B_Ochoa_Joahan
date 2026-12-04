<?php
// Copia opcional: database.php no se publica. También se admiten variables de entorno.
return [
    'host'=>getenv('CLINICA_DB_HOST') ?: '127.0.0.1',
    'port'=>(int)(getenv('CLINICA_DB_PORT') ?: 3306),
    'username'=>getenv('CLINICA_DB_USER') ?: 'root',
    'password'=>getenv('CLINICA_DB_PASSWORD') === false ? '' : getenv('CLINICA_DB_PASSWORD'),
    'database'=>getenv('CLINICA_DB_DATABASE') ?: 'softwarekush_demo',
];
