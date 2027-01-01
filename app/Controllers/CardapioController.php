<?php
class CardapioController {
    public function index(): void {
        $erro = '';
        if (conferir_post()) {
            $u = exigir_login(); $end = trim($_POST['endereco'] ?? '');
            $itens = array_filter(array_map('intval', (array)($_POST['qtd'] ?? [])), fn($n) => $n > 0 && $n <= 50);
            if (!$itens || $end === '') $erro = 'Escolha pelo menos um item e informe o endereço.';
            else try { ir('index.php?r=pedidos&novo=' . Pedido::criar($u['id'], $itens, $end)); }
            catch (DomainException $x) { $erro = $x->getMessage(); }
        }
        $menu = Produto::porCategoria();
        require __DIR__ . '/../Views/cardapio.php';
    }
}
