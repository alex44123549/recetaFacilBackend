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
    public function createReceta($idRecipe, string $idUsuario, $guardada = 0): array
    {
        try {
            $estadoGuardada = filter_var($guardada, FILTER_VALIDATE_INT);
            if (!is_numeric($idRecipe) || (int) $idRecipe <= 0 || !in_array($estadoGuardada, [0, 1], true)) {
                return ['Code' => 400, 'Message' => 'Los datos de la receta no son válidos'];
            }

            Db::conectar();
            if (!R::findOne('rfrecipes', 'id = ?', [(int) $idRecipe])) {
                return ['Code' => 404, 'Message' => 'La receta del catálogo no existe'];
            }

            $receta = R::findOne('rfrecetas', '_id_recipe = ? AND _id_usuario = ?', [(int) $idRecipe, $idUsuario]);
            if ($receta) {
                $receta->_guardada = $estadoGuardada;
                R::store($receta);

                return ['Code' => 200, 'Message' => 'Receta guardada exitosamente'];
            }

            $receta = R::dispense('rfrecetas');
            $receta->_id_recipe = (int) $idRecipe;
            $receta->_id_usuario = $idUsuario;
            $receta->_guardada = $estadoGuardada;
            R::store($receta);

            return ['Code' => 201, 'Message' => 'Receta guardada exitosamente'];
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
            $colecciones = R::getAll(
                "SELECT col.id, col._nombre, col._fecha_registro,
                    COUNT(DISTINCT det.id_recipe) AS `Cantidad de Recetas`
                FROM rfcoleccionrecetas col
                LEFT JOIN rfcoleccionrecetas_details det ON det.id_collect_recipe = col.id
                WHERE col._id_usuario = ?
                GROUP BY col.id, col._nombre, col._fecha_registro
                ORDER BY col._fecha_registro DESC, col.id DESC",
                [$idUsuario]
            );

            return ['Code' => 200, 'Message' => 'Colecciones obtenidas', 'Data' => $colecciones];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function createCollection(string $nombre, string $idUsuario): array
    {
        try {
            $nombre = trim($nombre);
            if ($nombre === '' || mb_strlen($nombre) > 191) {
                return ['Code' => 400, 'Message' => 'El nombre debe tener entre 1 y 191 caracteres'];
            }

            Db::conectar();
            if (R::findOne('rfcoleccionrecetas', '_nombre = ? AND _id_usuario = ?', [$nombre, $idUsuario])) {
                return ['Code' => 409, 'Message' => 'Ya tienes una colección con ese nombre'];
            }

            $coleccion = R::dispense('rfcoleccionrecetas');
            $coleccion->_nombre = $nombre;
            $coleccion->_id_usuario = $idUsuario;
            R::store($coleccion);

            return [
                'Code' => 201,
                'Message' => 'Colección creada correctamente',
                'Data' => ['id' => (int) $coleccion->id, '_nombre' => $nombre],
            ];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function viewCollection($idColeccion, string $idUsuario): array
    {
        try {
            if (!is_numeric($idColeccion) || (int) $idColeccion <= 0) {
                return ['Code' => 400, 'Message' => 'El identificador de la colección no es válido'];
            }

            Db::conectar();
            $coleccion = R::findOne(
                'rfcoleccionrecetas',
                'id = ? AND _id_usuario = ?',
                [(int) $idColeccion, $idUsuario]
            );
            if (!$coleccion) {
                return ['Code' => 404, 'Message' => 'La colección no existe'];
            }

            $recetas = R::getAll(
                'SELECT rfre.id, rfri._title AS _nombre, rfri._ingredients AS _ingredientes,
                    rfri._directions AS Instrucciones, rfre._fecha_registro
                FROM rfcoleccionrecetas_details det
                INNER JOIN rfrecetas rfre ON rfre.id = det.id_recipe
                INNER JOIN rfrecipes rfri ON rfri.id = rfre._id_recipe
                WHERE det.id_collect_recipe = ? AND rfre._id_usuario = ?
                ORDER BY rfre._fecha_registro DESC, rfre.id DESC',
                [(int) $idColeccion, $idUsuario]
            );

            return [
                'Code' => 200,
                'Message' => 'Colección obtenida',
                'Collection' => ['id' => (int) $coleccion->id, '_nombre' => $coleccion->_nombre],
                'Data' => $recetas,
            ];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function addRecipeToCollection($idColeccion, $idReceta, string $idUsuario): array
    {
        try {
            if (!is_numeric($idColeccion) || (int) $idColeccion <= 0 ||
                !is_numeric($idReceta) || (int) $idReceta <= 0) {
                return ['Code' => 400, 'Message' => 'Los identificadores no son válidos'];
            }

            Db::conectar();
            $coleccion = R::findOne(
                'rfcoleccionrecetas',
                'id = ? AND _id_usuario = ?',
                [(int) $idColeccion, $idUsuario]
            );
            if (!$coleccion) {
                return ['Code' => 404, 'Message' => 'La colección no existe'];
            }

            $receta = R::findOne(
                'rfrecetas',
                'id = ? AND _id_usuario = ? AND _guardada = 1',
                [(int) $idReceta, $idUsuario]
            );
            if (!$receta) {
                return ['Code' => 404, 'Message' => 'La receta guardada no existe'];
            }

            $detalle = R::findOne(
                'rfcoleccionrecetas_details',
                'id_collect_recipe = ? AND id_recipe = ?',
                [(int) $idColeccion, (int) $idReceta]
            );
            if ($detalle) {
                return ['Code' => 200, 'Message' => 'La receta ya está en esta colección'];
            }

            // INSERT directo: R::dispense solo acepta tipos [a-z0-9] y esta tabla lleva guion bajo
            // ("Invalid bean type: rfcoleccionrecetas_details").
            R::exec(
                'INSERT INTO rfcoleccionrecetas_details (id_collect_recipe, id_recipe) VALUES (?, ?)',
                [(int) $idColeccion, (int) $idReceta]
            );

            return ['Code' => 201, 'Message' => 'Receta agregada a la colección'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function removeRecipeFromCollection($idColeccion, $idReceta, string $idUsuario): array
    {
        try {
            if (!is_numeric($idColeccion) || (int) $idColeccion <= 0 ||
                !is_numeric($idReceta) || (int) $idReceta <= 0) {
                return ['Code' => 400, 'Message' => 'Los identificadores no son válidos'];
            }

            Db::conectar();
            $coleccion = R::findOne(
                'rfcoleccionrecetas',
                'id = ? AND _id_usuario = ?',
                [(int) $idColeccion, $idUsuario]
            );
            if (!$coleccion) {
                return ['Code' => 404, 'Message' => 'La colección no existe'];
            }

            $detalle = R::findOne(
                'rfcoleccionrecetas_details',
                'id_collect_recipe = ? AND id_recipe = ?',
                [(int) $idColeccion, (int) $idReceta]
            );
            if (!$detalle) {
                return ['Code' => 404, 'Message' => 'La receta no pertenece a esta colección'];
            }

            R::trash($detalle);

            return ['Code' => 200, 'Message' => 'Receta retirada de la colección'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function deleteCollection($idColeccion, string $idUsuario): array
    {
        $transaccionIniciada = false;
        try {
            if (!is_numeric($idColeccion) || (int) $idColeccion <= 0) {
                return ['Code' => 400, 'Message' => 'El identificador de la colección no es válido'];
            }

            Db::conectar();
            $coleccion = R::findOne(
                'rfcoleccionrecetas',
                'id = ? AND _id_usuario = ?',
                [(int) $idColeccion, $idUsuario]
            );
            if (!$coleccion) {
                return ['Code' => 404, 'Message' => 'La colección no existe'];
            }

            R::begin();
            $transaccionIniciada = true;
            R::exec('DELETE FROM rfcoleccionrecetas_details WHERE id_collect_recipe = ?', [(int) $idColeccion]);
            R::trash($coleccion);
            R::commit();
            $transaccionIniciada = false;

            return ['Code' => 200, 'Message' => 'Colección eliminada'];
        } catch (\Exception $e) {
            if ($transaccionIniciada) {
                R::rollback();
            }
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
