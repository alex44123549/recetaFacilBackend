<?php

declare(strict_types=1);

namespace App\Models;

use App\Db;
use RedBeanPHP\R;

/**
 * Tablas rfrecetas, rfrecipes y colecciones (antes RecetasRepository). Mismas consultas y mismas respuestas.
 * Las consultas que ya fallaban siguen igual a propósito (ver el LEEME).
 */
class RecetasModel
{
    /** El usuario sale de la sesión, no del cuerpo de la petición. */
    public function createReceta($idRecipe, string $idUsuario): array
    {
        try {
            Db::conectar();
            $receta = R::dispense('rfrecetas');
            $receta->_id_recipe = $idRecipe;
            $receta->_id_usuario = $idUsuario;
            R::store($receta);

            return ['Code' => 201, 'Message' => 'Receta creada correctamente'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function findAllSaves($idUsuario): array
    {
        try {
            Db::conectar();
            $recetas = R::getAll(
                'SELECT rfre.id , rfri._title as _nombre, rfri._ingredients as _ingredientes,rfri._directions as Instrucciones,rfre._fecha_registro FROM rfrecetas rfre INNER JOIN rfrecipes rfri ON rfre._id_recipe = rfri.id WHERE rfre._guardada = \'1\' and rfre._id_usuario=? limit 5000',
                [$idUsuario]
            );
            if (empty($recetas)) {
                return ['Code' => 404, 'Message' => 'La Receta no existe'];
            }

            return ['Code' => 200, 'Message' => 'Recetas seleccionadas con exito', 'Data' => $recetas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function findAllCollection($idUsuario): array
    {
        try {
            Db::conectar();
            $recetas = R::getAll(
                "SELECT col.id,col._nombre, count(col._nombre) as 'Cantidad de Recetas' ,col._fecha_registro
                from rfcoleccionrecetas_details det INNER JOIN rfcoleccionrecetas col ON
                col.id = det.id_collect_recipe INNER JOIN rfrecetas rfref ON rfref.id = det.id_recipe
                where col._id_usuario = ? and rfref._guardada = 1 GROUP by col.id, col._nombre, col._fecha_registro;",
                [$idUsuario]
            );
            if (empty($recetas)) {
                return ['Code' => 404, 'Message' => 'La Receta no existe'];
            }

            return ['Code' => 200, 'Message' => 'Recetas seleccionadas con exito', 'Data' => $recetas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    /** Sigue sin guardar nombre ni usuario (estaba así). */
    public function createCollection($idReceta): array
    {
        try {
            Db::conectar();
            $coleccion = R::dispense('rfcoleccionrecetas');
            $coleccion->_id_receta = $idReceta;
            R::store($coleccion);

            return ['Code' => 201, 'Message' => 'Coleccion creada correctamente'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function viewStatusWeek($initDate, $endDate, $idUsuario): array
    {
        try {
            Db::conectar();
            $filas = R::getAll(
                "SELECT COUNT(*)AS CANTIDAD , DATE_FORMAT(_FECHA_REGISTRO,'%Y-%m-%d') AS DIA FROM rfrecetas rfre INNER JOIN rfrecipes rfri ON rfre._id_recipe = rfri.id where _FECHA_REGISTRO BETWEEN ? AND NOW() and rfre._id_usuario = ? GROUP BY DATE_FORMAT(_FECHA_REGISTRO,'%Y-%m-%d')",
                [$initDate, $idUsuario]
            );
            if (!$filas) {
                return ['Code' => 404, 'Message' => 'Sin Datos', 'data' => [['CANTIDAD' => '0']]];
            }

            return ['Code' => 200, 'Message' => 'Datos extraidos', 'data' => $filas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    /** Sigue fallando: usa el alias rfre, que no existe en esta consulta (estaba así). */
    public function viewStatusWeekCollection($initDate, $endDate, $idUsuario): array
    {
        try {
            Db::conectar();
            $filas = R::getAll(
                "SELECT COUNT(*)AS CANTIDAD  , DATE_FORMAT(_FECHA_REGISTRO,'%Y-%m-%d') AS DIA FROM rfcoleccionrecetas where _FECHA_REGISTRO BETWEEN ? AND NOW() and rfre._id_usuario = ? GROUP BY DATE_FORMAT(_FECHA_REGISTRO,'%Y-%m-%d')",
                [$initDate, $idUsuario]
            );
            if (!$filas) {
                return ['Code' => 404, 'Message' => 'Sin Datos', 'data' => [['CANTIDAD' => '0']]];
            }

            return $filas;
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function viewStatusToday($initDate, $endDate, $idUsuario): array
    {
        try {
            Db::conectar();
            $filas = R::getAll(
                'SELECT COUNT(*)AS CANTIDAD FROM rfrecetas where _FECHA_REGISTRO BETWEEN ? AND ? and _id_usuario = ? ',
                [$initDate, $endDate, $idUsuario]
            );
            if (!$filas) {
                return ['Code' => 404, 'Message' => 'Sin Datos', 'data' => [['CANTIDAD' => '0']]];
            }

            return ['Code' => 200, 'Message' => 'Datos extraidos', 'data' => $filas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    /** Consulta con parámetros (antes recibía el SQL ya armado con los valores pegados). */
    public function consultar(string $sql, array $parametros): array
    {
        try {
            Db::conectar();
            $filas = R::getAll($sql, $parametros);
            if (!$filas) {
                return ['Code' => 404, 'Message' => 'Sin Datos'];
            }

            return ['Code' => 200, 'Message' => 'Datos extraidos', 'data' => $filas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function ultimate_recets(int $limite, $idUsuario): array
    {
        try {
            Db::conectar();
            $recetas = R::getAll(
                'SELECT rfre.id , rfri._title as _nombre, rfri._ingredients as _ingredientes,rfre._fecha_registro ,rfri._directions as Instrucciones FROM rfrecetas rfre INNER JOIN rfrecipes rfri ON rfre._id_recipe = rfri.id WHERE rfre._guardada = 0 AND rfre._id_usuario = ? ORDER BY _FECHA_REGISTRO DESC LIMIT ' . $limite,
                [$idUsuario]
            );
            if (!$recetas) {
                return ['Code' => 404, 'Message' => 'Sin Datos'];
            }

            return ['Code' => 200, 'Message' => 'Datos extraidos', 'data' => $recetas];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    /** Solo cambia una receta del mismo usuario; la ajena responde igual que una inexistente. */
    public function updateReceta($valor, $id, string $idUsuario): array
    {
        try {
            Db::conectar();
            $receta = R::findOne('rfrecetas', 'id=? AND _id_usuario=?', [$id, $idUsuario]);
            if (!$receta) {
                return ['Code' => 404, 'Message' => 'Receta no existente'];
            }
            $receta->_guardada = $valor;
            R::store($receta);

            return [
                'Code' => 200,
                'Message' => ($valor == 1) ? 'Receta guardada exitosamente' : 'Receta Eliminada Exitosamente',
            ];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }
}
