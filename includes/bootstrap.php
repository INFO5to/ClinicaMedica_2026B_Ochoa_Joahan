<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $error) {
    error_log((string) $error);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "Operación fallida: " . $error->getMessage() . PHP_EOL); exit(1); }
    http_response_code(500);
    mostrarMensaje('No se pudo completar la operación. Revisa que MySQL esté iniciado en XAMPP. Los detalles se guardaron en el registro de errores de Apache.');
});
function conectar(): mysqli {
    $local=__DIR__.'/../config/database.php';
    $config=require (is_file($local) ? $local : __DIR__.'/../config/database.example.php');
    foreach (['host'=>'HOST','username'=>'USER','password'=>'PASSWORD','database'=>'DATABASE','port'=>'PORT'] as $key=>$suffix) {
        $value=getenv('CLINICA_DB_'.$suffix);
        if ($value!==false) { $config[$key]=$value; }
    }
    $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['database'], (int)($config['port'] ?? 3306));
    $conn->set_charset('utf8mb4');
    return $conn;
}
function mostrarMensaje(string $message): void {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Sistema Admin</title><body><main style="max-width:650px;margin:60px auto;font-family:Arial,sans-serif;line-height:1.6"><h1>Sistema Admin</h1><p>';
    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '</p><a href="/softwarekush/pages/proyecto.php">Volver al panel</a> · <a href="/softwarekush/index.php">Ir al inicio</a></main></body></html>';
}
