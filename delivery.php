<?php require __DIR__ . '/lib.php'; $erro = '';
if (conferir_post()) {
  $u = exigir_login(); $end = trim($_POST['endereco'] ?? '');
  $itens = array_filter(array_map('intval', (array)($_POST['qtd'] ?? [])), fn($n) => $n > 0 && $n <= 50);
  if (!$itens || $end === '') $erro = 'Escolha pelo menos um item e informe o endereço.';
  else try { db()->beginTransaction(); $total = 0; $linhas = [];
    foreach ($itens as $id => $n) { // preço e estoque vêm sempre do banco, nunca do navegador
      $p = q('SELECT id,nome,preco,estoque FROM produtos WHERE id=? FOR UPDATE', [(int)$id])->fetch();
      if (!$p || $p['estoque'] < $n) throw new RuntimeException('Sem estoque suficiente de ' . ($p['nome'] ?? 'um item') . '.');
      $total += $p['preco'] * $n; $linhas[] = [$p['id'], $n, $p['preco']]; }
    q('INSERT INTO pedidos (usuario_id,origem,endereco,total) VALUES (?,"delivery",?,?)', [$u['id'], mb_substr($end, 0, 200), $total]);
    $pid = db()->lastInsertId();
    foreach ($linhas as [$id, $n, $preco]) { q('INSERT INTO pedido_itens VALUES (?,?,?,?)', [$pid, $id, $n, $preco]); q('UPDATE produtos SET estoque=estoque-? WHERE id=?', [$n, $id]); }
    db()->commit(); ir('pedidos.php?novo=' . $pid);
  } catch (RuntimeException $x) { db()->rollBack(); $erro = $x instanceof PDOException ? 'Não foi possível salvar o pedido.' : $x->getMessage(); }
}
$menu = []; foreach (q('SELECT * FROM produtos ORDER BY categoria,nome') as $p) $menu[$p['categoria']][] = $p;
topo('Cardápio', 'uva'); if ($erro) echo '<p class="aviso">' . e($erro) . '</p>'; ?>
<form method="post" id="pedido" class="loja"><?= campo_token() ?><div>
<?php foreach ($menu as $cat => $ps): ?><h2><?= e($cat) ?></h2><div class="grade"><?php foreach ($ps as $p): ?>
<div class="cartao"><h3><?= e($p['nome']) ?></h3><p><?= e($p['descricao']) ?></p><strong><?= rs($p['preco']) ?></strong>
<?php if ($p['estoque'] > 0): ?><div class="qtd"><button type="button" data-passo="-1" aria-label="Tirar um">−</button><input name="qtd[<?= $p['id'] ?>]" value="0" type="number" min="0" max="<?= min(50, $p['estoque']) ?>" data-preco="<?= $p['preco'] ?>" aria-label="Quantidade de <?= e($p['nome']) ?>"><button type="button" data-passo="1" aria-label="Somar um">+</button></div>
<?php else: ?><p class="aviso">Esgotado</p><?php endif ?></div><?php endforeach ?></div><?php endforeach ?></div>
<aside class="cartao"><h2>Seu pedido</h2><p class="total" id="total">R$ 0,00</p><label>Endereço de entrega<input name="endereco" maxlength="200" required></label>
<?= usuario() ? '<button>Fazer pedido</button>' : '<a class="botao" href="entrar.php">Entre para pedir</a>' ?></aside></form><?php fim();
