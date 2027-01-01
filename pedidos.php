<?php require __DIR__ . '/lib.php'; $u = exigir_login(); $passos = ['recebido' => 'Recebido', 'preparando' => 'Preparando', 'saiu' => 'Saiu para entrega', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];
if (conferir_post() && admin() && isset($passos[$_POST['status'] ?? ''])) {
  db()->beginTransaction(); $id = (int)$_POST['id']; $novo = $_POST['status'];
  $antes = q('SELECT status FROM pedidos WHERE id=? FOR UPDATE', [$id])->fetchColumn();
  if ($antes && $antes !== 'cancelado') { q('UPDATE pedidos SET status=? WHERE id=?', [$novo, $id]);
    if ($novo === 'cancelado') q('UPDATE produtos p JOIN pedido_itens i ON i.produto_id=p.id SET p.estoque=p.estoque+i.qtd WHERE i.pedido_id=?', [$id]); }
  db()->commit(); ir('pedidos.php');
}
$sql = 'SELECT p.*, u.nome cliente, (SELECT GROUP_CONCAT(CONCAT(i.qtd,"x ",pr.nome) SEPARATOR ", ") FROM pedido_itens i JOIN produtos pr ON pr.id=i.produto_id WHERE i.pedido_id=p.id) itens FROM pedidos p LEFT JOIN usuarios u ON u.id=p.usuario_id';
$lista = admin() ? q("$sql ORDER BY p.id DESC LIMIT 100") : q("$sql WHERE p.usuario_id=? ORDER BY p.id DESC LIMIT 50", [$u['id']]);
topo(admin() ? 'Painel de pedidos' : 'Meus pedidos'); if (isset($_GET['novo'])) echo '<p class="ok">Pedido enviado.</p>'; $n = 0; ?>
<div class="grade"><?php foreach ($lista as $p): $n++ ?><article class="cartao"><h3>Pedido <?= $p['id'] ?> <span class="etiqueta <?= e($p['status']) ?>"><?= e($passos[$p['status']]) ?></span></h3>
<p><?= e($p['itens']) ?></p><p><?= e($p['origem'] === 'balcao' ? 'Balcão' : $p['endereco']) ?><?= admin() && $p['cliente'] ? ' (' . e($p['cliente']) . ')' : '' ?></p><strong><?= rs($p['total']) ?></strong>
<?php if (admin() && $p['status'] !== 'cancelado'): ?><form method="post" class="linha"><?= campo_token() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><select name="status" aria-label="Novo status"><?php foreach ($passos as $k => $v) echo '<option value="' . $k . '"' . ($k === $p['status'] ? ' selected' : '') . '>' . $v . '</option>'; ?></select><button>Atualizar</button></form><?php endif ?></article><?php endforeach ?></div>
<?php if (!$n) echo '<p>Nenhum pedido ainda. <a href="delivery.php">Abrir o cardápio</a></p>'; fim();
