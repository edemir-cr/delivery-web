<?php
class Pedido {
    const STATUS = ['recebido' => 'Recebido', 'preparando' => 'Preparando', 'saiu' => 'Saiu para entrega', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];

    /** Preço e estoque vêm sempre do banco, nunca do navegador. */
    public static function criar(int $usuario, array $itens, string $endereco): int {
        db()->beginTransaction();
        try {
            $total = 0; $linhas = [];
            foreach ($itens as $id => $n) {
                $p = q('SELECT id,nome,preco,estoque FROM produtos WHERE id=? FOR UPDATE', [(int)$id])->fetch();
                if (!$p || $p['estoque'] < $n) throw new DomainException('Sem estoque suficiente de ' . ($p['nome'] ?? 'um item') . '.');
                $total += $p['preco'] * $n; $linhas[] = [$p['id'], $n, $p['preco']];
            }
            q('INSERT INTO pedidos (usuario_id,origem,endereco,total) VALUES (?,"delivery",?,?)', [$usuario, mb_substr($endereco, 0, 200), $total]);
            $pid = (int)db()->lastInsertId();
            foreach ($linhas as [$id, $n, $preco]) {
                q('INSERT INTO pedido_itens VALUES (?,?,?,?)', [$pid, $id, $n, $preco]);
                q('UPDATE produtos SET estoque=estoque-? WHERE id=?', [$n, $id]);
            }
            db()->commit();
            return $pid;
        } catch (Throwable $x) { db()->rollBack(); throw $x; }
    }

    public static function mudarStatus(int $id, string $novo): void {
        db()->beginTransaction();
        $antes = q('SELECT status FROM pedidos WHERE id=? FOR UPDATE', [$id])->fetchColumn();
        if ($antes && $antes !== 'cancelado') {
            q('UPDATE pedidos SET status=? WHERE id=?', [$novo, $id]);
            if ($novo === 'cancelado') q('UPDATE produtos p JOIN pedido_itens i ON i.produto_id=p.id SET p.estoque=p.estoque+i.qtd WHERE i.pedido_id=?', [$id]);
        }
        db()->commit();
    }

    /** Administrador vê todos; cliente vê só os próprios. */
    public static function listar(?int $usuario): array {
        $sql = 'SELECT p.*, u.nome cliente, (SELECT GROUP_CONCAT(CONCAT(i.qtd,"x ",pr.nome) SEPARATOR ", ") FROM pedido_itens i JOIN produtos pr ON pr.id=i.produto_id WHERE i.pedido_id=p.id) itens FROM pedidos p LEFT JOIN usuarios u ON u.id=p.usuario_id';
        return ($usuario === null ? q("$sql ORDER BY p.id DESC LIMIT 100") : q("$sql WHERE p.usuario_id=? ORDER BY p.id DESC LIMIT 50", [$usuario]))->fetchAll();
    }
}
