<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http;
use App\Models\RecetasModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * POST /Reports/home   { date_init, date_end, today }: el resumen del panel.
 * Mismos cálculos que antes; solo cambió que los valores van como parámetros y no pegados al SQL.
 * Lo que ya fallaba sigue fallando (división por cero sin recetas, colecciones del día): ver el LEEME.
 */
class ReportesController
{
    public function __construct(private RecetasModel $modelo)
    {
    }

    public function inicio(Request $request, Response $response): Response
    {
        try {
            $idUsuario = $request->getAttribute('user_id');
            $datos = Http::cuerpo($request);
            if (!isset($datos['date_init']) || !isset($datos['date_end']) || !isset($datos['today'])) {
                return Http::json($response, ['Code' => 401, 'Message' => 'Datos incompletos o corruptos']);
            }
            $desde = $datos['date_init'];

            $semana = $this->modelo->viewStatusWeek($desde, $datos['date_end'], $idUsuario);
            $hoy = $this->modelo->viewStatusToday($datos['today'] . ' 00:00:00', $datos['today'] . ' 23:59:59', $idUsuario);
            $coleccionesHoy = $this->modelo->viewStatusWeekCollection($datos['today'] . ' 00:00:00', $datos['today'] . ' 23:59:59', $idUsuario);
            $todasRecetas = $this->modelo->consultar('SELECT COUNT(*)AS CANTIDAD FROM rfrecetas where _id_usuario = ?', [$idUsuario]);
            $todasColecciones = $this->modelo->consultar('SELECT COUNT(*)AS CANTIDAD FROM rfcoleccionrecetas where _id_usuario = ?', [$idUsuario]);
            $coleccionesSemana = $this->modelo->consultar(
                'SELECT COUNT(*)AS CANTIDAD  FROM rfcoleccionrecetas where _FECHA_REGISTRO BETWEEN ? AND NOW() AND _id_usuario = ?',
                [$desde, $idUsuario]
            );
            $recetasSemana = $this->modelo->consultar(
                'SELECT COUNT(*)AS CANTIDAD  FROM rfrecetas where _FECHA_REGISTRO BETWEEN ? AND NOW() and _id_usuario = ?',
                [$desde, $idUsuario]
            );
            $top5 = $this->modelo->ultimate_recets(5, $idUsuario);
            $porEstado = $this->modelo->consultar(
                'SELECT count(CASE WHEN _guardada = 0 THEN _guardada END) as SIN_GUARDAR,count(CASE WHEN _guardada = 1 THEN _guardada END) as GUARDADA from rfrecetas where _id_usuario = ?',
                [$idUsuario]
            );

            $reports['statusWeek'] = $semana;
            $reports['today'] = $hoy['data'][0]['CANTIDAD'];
            $reports['collections'] = $coleccionesHoy[0]['CANTIDAD'] ?? ($coleccionesHoy['data'][0]['CANTIDAD'] ?? null);
            $reports['rf_all_Week'] = $recetasSemana['data'][0]['CANTIDAD'];
            $reports['rf_top_5'] = $top5['data'] ?? 0;
            $reports['rf_all_week_collections'] = ($coleccionesSemana['Code'] === 404) ? 0 : $coleccionesSemana['data'][0]['CANTIDAD'];
            $reports['rf_all_Week_percent'] = ($todasRecetas['Code'] === 404) ? 0 : round(($reports['rf_all_Week'] * 100) / (($todasRecetas['data'][0]['CANTIDAD'] === 0) ? 1 : $todasRecetas['data'][0]['CANTIDAD']), 1);
            $reports['rf_all_'] = ($todasRecetas['Code'] === 404) ? 0 : round(($reports['today'] * 100) / (($todasRecetas['data'][0]['CANTIDAD'] === 0) ? 1 : $todasRecetas['data'][0]['CANTIDAD']), 1);
            $reports['rf_collect_today'] = ($todasColecciones['Code'] === 404) ? 0 : round(($reports['collections'] * 100) / (($todasColecciones['data'][0]['CANTIDAD'] == 0) ? 1 : $todasColecciones['data'][0]['CANTIDAD']), 1);
            $reports['rf_all_week_collections_percent'] = ($coleccionesSemana['Code'] === 404) ? 0 : round(($reports['rf_all_week_collections'] * 100) / (($todasColecciones['data'][0]['CANTIDAD'] == 0) ? 1 : $todasColecciones['data'][0]['CANTIDAD']), 1);
            $reports['rf_recipes_per_status'] = $porEstado['data'];

            return Http::json($response, $reports);
        } catch (\Exception $e) {
            return Http::json($response, $e);
        }
    }
}
