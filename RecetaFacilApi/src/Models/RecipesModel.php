<?php

declare(strict_types=1);

namespace App\Models;

use App\Db;
use RedBeanPHP\R;

class RecipesModel
{
    public function __construct()
    {
        Db::conectar();
    }

    public function obtenerRecetas($ingrediente): array
    {
        $search = "%%{$ingrediente}%%";

        $ingredients = R::getAll(
            "SELECT DISTINCT jt.item
                FROM rfrecipes r
                CROSS JOIN JSON_TABLE(
                    r._ner,
                    '$[*]' COLUMNS (
                        item VARCHAR(255) PATH '$'
                    )
                ) AS jt
                WHERE jt.item LIKE ?
                ORDER BY jt.item ASC",
            ["%{$search}%"]
        );
        return $ingredients;
    }

    public function obtenerRecipes($ingredientes): array
    {
        $ingredientes = array_map('trim', explode(',', $ingredientes));

        $placeholders = implode(',', array_fill(0, count($ingredientes), '?'));

        return R::getAll(
            "SELECT DISTINCT *
        FROM rfrecipes r
        CROSS JOIN JSON_TABLE(
            r._ner,
            '$[*]' COLUMNS (
                item VARCHAR(255) PATH '$'
            )
        ) AS jt
        WHERE jt.item IN ($placeholders)
        ORDER BY jt.item ASC",
            $ingredientes
        );
    }
}
