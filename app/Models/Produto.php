<?php
class Produto {
    public static function porCategoria(): array {
        $menu = [];
        foreach (q('SELECT * FROM produtos ORDER BY categoria,nome') as $p) $menu[$p['categoria']][] = $p;
        return $menu;
    }
}
