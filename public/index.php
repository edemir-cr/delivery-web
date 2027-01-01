<?php // Front controller: recebe a rota e chama o controlador
require __DIR__ . '/../includes/lib.php';
foreach (glob(__DIR__ . '/../app/{Models,Controllers}/*.php', GLOB_BRACE) as $f) require $f;
$rotas = ['cardapio' => 'CardapioController@index', 'pedidos' => 'PedidoController@index'];
[$classe, $metodo] = explode('@', $rotas[$_GET['r'] ?? 'cardapio'] ?? $rotas['cardapio']);
(new $classe)->$metodo();
