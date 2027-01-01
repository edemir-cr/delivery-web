<?php topo('Cardápio', 'uva'); if ($erro) echo '<p class="aviso">' . e($erro) . '</p>'; ?>
<form method="post" id="pedido" class="loja"><?= campo_token() ?><div>
<?php foreach ($menu as $cat => $ps): ?><h2><?= e($cat) ?></h2><div class="grade"><?php foreach ($ps as $p): ?>
<div class="cartao"><h3><?= e($p['nome']) ?></h3><p><?= e($p['descricao']) ?></p><strong><?= rs($p['preco']) ?></strong>
<?php if ($p['estoque'] > 0): ?><div class="qtd"><button type="button" data-passo="-1" aria-label="Tirar um">−</button><input name="qtd[<?= $p['id'] ?>]" value="0" type="number" min="0" max="<?= min(50, $p['estoque']) ?>" data-preco="<?= $p['preco'] ?>" aria-label="Quantidade de <?= e($p['nome']) ?>"><button type="button" data-passo="1" aria-label="Somar um">+</button></div>
<?php else: ?><p class="aviso">Esgotado</p><?php endif ?></div><?php endforeach ?></div><?php endforeach ?></div>
<aside class="cartao"><h2>Seu pedido</h2><p class="total" id="total">R$ 0,00</p><label>Endereço de entrega<input name="endereco" maxlength="200" required></label>
<?= usuario() ? '<button>Fazer pedido</button>' : '<a class="botao" href="entrar.php">Entre para pedir</a>' ?></aside></form><?php
fim();
