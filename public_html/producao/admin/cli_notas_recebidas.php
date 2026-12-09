<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Somente CLI.');
}

$argumentos = $argv;
$metodo = isset($argumentos[1]) ? $argumentos[1] : 'buscar';
$parametros = array_slice($argumentos, 2);

$_SERVER['argv'] = array_merge(array(__FILE__, 'Cli_notas_recebidas', $metodo), $parametros);
$argv = $_SERVER['argv'];
$argc = count($argv);

require __DIR__.'/index.php';
