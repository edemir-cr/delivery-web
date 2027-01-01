<?php
class PedidoController {
    public function index(): void {
        $u = exigir_login(); $passos = Pedido::STATUS;
        if (conferir_post() && admin() && isset($passos[$_POST['status'] ?? ''])) {
            Pedido::mudarStatus((int)$_POST['id'], $_POST['status']);
            ir('index.php?r=pedidos');
        }
        $lista = Pedido::listar(admin() ? null : $u['id']);
        require __DIR__ . '/../Views/pedidos.php';
    }
}
