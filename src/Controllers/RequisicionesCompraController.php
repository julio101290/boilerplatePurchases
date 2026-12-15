<?php

namespace julio101290\boilerplatepurchases\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use julio101290\boilerplatepurchases\Models\ComprasRelacionesModel;
use julio101290\boilerplatepurchases\Models\RequisicionesCompraDetModel;
use julio101290\boilerplatepurchases\Models\RequisicionesCompraModel;
use julio101290\boilerplatepurchases\Services\ComprasAuditService;

class RequisicionesCompraController extends BaseController
{
    use ResponseTrait;

    protected RequisicionesCompraModel $reqModel;
    protected RequisicionesCompraDetModel $reqDetModel;
    protected ComprasRelacionesModel $relacionesModel;
    protected ComprasAuditService $audit;
    protected $db;

    public function __construct()
    {
        $this->reqModel        = new RequisicionesCompraModel();
        $this->reqDetModel     = new RequisicionesCompraDetModel();
        $this->relacionesModel = new ComprasRelacionesModel();
        $this->audit           = new ComprasAuditService();
        $this->db              = \Config\Database::connect();
    }

    /**
     * Listado principal (vista) y fuente AJAX para DataTables server-side.
     */
    public function index()
    {
        $empresas    = $this->getAuthorizedEmpresas();
        $empresasIds = array_map('intval', array_column($empresas, 'id'));

        if ($this->request->isAJAX()) {
            return $this->datatableResponse($empresasIds);
        }

        $data = [
            'title'    => lang('compras.requisiciones.title'),
            'subtitle' => lang('compras.requisiciones.subtitle'),
            'empresas' => $empresas,
            'fecha'    => date('Y-m-d'),
            'usuario'  => $this->getCurrentUserInfo(),
            'permisos' => [
                'ver'          => $this->can('requisiciones-compra-permission'),
                'crear'        => $this->can('requisiciones-compra-create'),
                'actualizar'   => $this->can('requisiciones-compra-update'),
                'borrar'       => $this->can('requisiciones-compra-delete'),
                'aprobar'      => $this->can('requisiciones-compra-approve'),
                'log'          => $this->can('requisiciones-compra-log'),
                'mapa'         => $this->can('compras-mapa-relaciones'),
                'crearCot'     => $this->can('cotizaciones-compra-create'),
                'crearOrden'   => $this->can('ordenes-compra-create'),
            ],
        ];

        return view('julio101290\boilerplatepurchases\Views\requisiciones\index', $data);
    }

    /**
     * Consulta ficha completa (encabezado + partidas) para editar o ver detalle.
     */
    public function getRequisicion()
    {
        $id = (int) $this->request->getPost('idRequisicion');
        if ($id <= 0) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->reqModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $lineas = $this->reqDetModel->getByRequisicion($id);

        // Enriquecer nombre del proveedor sugerido si aplica
        $doc['nombreProveedorSugerido'] = '';
        if (!empty($doc['idProveedorSugerido']) && $this->db->tableExists('proveedores')) {
            $prov = $this->db->table('proveedores')
                ->select("id, codigo, COALESCE(NULLIF(nombreComercial, ''), razonSocial, '') AS nombre")
                ->where('id', (int) $doc['idProveedorSugerido'])
                ->get()
                ->getRowArray();

            if ($prov) {
                $doc['nombreProveedorSugerido'] = trim(($prov['codigo'] ? '[' . $prov['codigo'] . '] ' : '') . $prov['nombre']);
            }
        }

        $doc['lineas'] = $lineas;

        return $this->respond($doc);
    }

    /**
     * Crear o actualizar Requisición de Compra (maestro-detalle en transacción).
     */
    public function save()
    {
        $post = $this->request->getPost();
        $id   = (int) ($post['idRequisicion'] ?? 0);

        // Validar permiso
        if ($id === 0 && !$this->can('requisiciones-compra-create')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }
        if ($id > 0 && !$this->can('requisiciones-compra-update')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $idEmpresa   = (int) ($post['idEmpresa'] ?? 0);
        $empresasIds = $this->getAuthorizedEmpresaIds();
        if ($idEmpresa <= 0 || !in_array($idEmpresa, $empresasIds, true)) {
            return $this->failValidationErrors(lang('compras.msg.msg_company_required'));
        }

        // Decodificar partidas
        $rawLines = $post['lineas'] ?? '[]';
        $lines    = is_string($rawLines) ? json_decode($rawLines, true) : $rawLines;
        if (!is_array($lines) || empty($lines)) {
            return $this->failValidationErrors(lang('compras.msg.msg_lines_required'));
        }

        $userInfo = $this->getCurrentUserInfo();

        // Validar estado editable si es actualización
        $beforeHeader = null;
        $beforeLines  = [];
        if ($id > 0) {
            $beforeHeader = $this->reqModel->find($id);
            if (!$beforeHeader || !in_array((int) $beforeHeader['idEmpresa'], $empresasIds, true)) {
                return $this->failNotFound(lang('compras.msg.msg_get_fail'));
            }

            if (in_array($beforeHeader['estatus'], ['ordenada', 'cerrada', 'cancelada'], true)) {
                return $this->failValidationErrors(lang('compras.msg.msg_cannot_edit_status'));
            }

            $beforeLines = $this->reqDetModel->getByRequisicion($id);
        }

        // Recalcular partidas y totales del lado del servidor
        $cleanLines        = [];
        $subtotalEstimado  = 0.0;
        $descuentoEstimado = 0.0;
        $impuestosEstimado = 0.0;
        $totalEstimado     = 0.0;
        $lineNumber        = 1;

        foreach ($lines as $item) {
            $desc = trim((string) ($item['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }

            $qty       = max(0.0001, (float) ($item['cantidadSolicitada'] ?? 1));
            $price     = max(0.0, (float) ($item['precioEstimado'] ?? 0));
            $discPct   = max(0.0, min(100.0, (float) ($item['porcentajeDescuento'] ?? 0)));
            $ivaPct    = max(0.0, min(100.0, (float) ($item['porcentajeIVA'] ?? 16)));

            $bruto     = $qty * $price;
            $impDesc   = round($bruto * ($discPct / 100), 4);
            $subLinea  = round($bruto - $impDesc, 4);
            $impIva    = round($subLinea * ($ivaPct / 100), 4);
            $totLinea  = round($subLinea + $impIva, 4);

            $subtotalEstimado  += $subLinea;
            $descuentoEstimado += $impDesc;
            $impuestosEstimado += $impIva;
            $totalEstimado     += $totLinea;

            $cleanLines[] = [
                'id'                  => !empty($item['id']) ? (int) $item['id'] : 0,
                'numeroLinea'         => $lineNumber++,
                'tipoLinea'           => in_array(($item['tipoLinea'] ?? 'articulo'), ['articulo', 'servicio', 'texto'], true) ? $item['tipoLinea'] : 'articulo',
                'idProducto'          => !empty($item['idProducto']) ? (int) $item['idProducto'] : null,
                'codigoProducto'      => trim((string) ($item['codigoProducto'] ?? '')) ?: null,
                'descripcion'         => mb_substr($desc, 0, 512),
                'especificaciones'    => trim((string) ($item['especificaciones'] ?? '')) ?: null,
                'marcaSugerida'       => trim((string) ($item['marcaSugerida'] ?? '')) ?: null,
                'unidadMedida'        => trim((string) ($item['unidadMedida'] ?? 'PZA')) ?: 'PZA',
                'claveUnidadSAT'      => trim((string) ($item['claveUnidadSAT'] ?? '')) ?: null,
                'claveProdServSAT'    => trim((string) ($item['claveProdServSAT'] ?? '')) ?: null,
                'cantidadSolicitada'  => $qty,
                'precioEstimado'      => $price,
                'porcentajeDescuento' => $discPct,
                'importeDescuento'    => $impDesc,
                'porcentajeIVA'       => $ivaPct,
                'importeIVA'          => $impIva,
                'subtotal'            => $subLinea,
                'total'               => $totLinea,
                'idAlmacen'           => !empty($item['idAlmacen']) ? (int) $item['idAlmacen'] : (!empty($post['idAlmacenDestino']) ? (int) $post['idAlmacenDestino'] : null),
                'centroCosto'         => trim((string) ($item['centroCosto'] ?? ($post['centroCosto'] ?? ''))) ?: null,
                'proyectoObra'        => trim((string) ($item['proyectoObra'] ?? ($post['proyectoObra'] ?? ''))) ?: null,
                'fechaRequerida'      => !empty($item['fechaRequerida']) ? $item['fechaRequerida'] : (!empty($post['fechaNecesaria']) ? $post['fechaNecesaria'] : null),
                'idProveedorSugerido' => !empty($item['idProveedorSugerido']) ? (int) $item['idProveedorSugerido'] : (!empty($post['idProveedorSugerido']) ? (int) $post['idProveedorSugerido'] : null),
                'notasLinea'          => trim((string) ($item['notasLinea'] ?? '')) ?: null,
            ];
        }

        if (empty($cleanLines)) {
            return $this->failValidationErrors(lang('compras.msg.msg_lines_required'));
        }

        // Determinar estatus solicitado
        $accionGuardar = trim((string) ($post['accionGuardar'] ?? 'borrador'));
        $estatus       = $beforeHeader['estatus'] ?? 'borrador';
        if ($accionGuardar === 'enviar_aprobacion' && in_array($estatus, ['borrador', 'rechazada'], true)) {
            $estatus = 'pendiente_aprobacion';
        } elseif ($id === 0) {
            $estatus = ($accionGuardar === 'enviar_aprobacion') ? 'pendiente_aprobacion' : 'borrador';
        }

        $headerData = [
            'idEmpresa'           => $idEmpresa,
            'idSucursal'          => !empty($post['idSucursal']) ? (int) $post['idSucursal'] : null,
            'idAlmacenDestino'    => !empty($post['idAlmacenDestino']) ? (int) $post['idAlmacenDestino'] : null,
            'fechaDocumento'      => !empty($post['fechaDocumento']) ? $post['fechaDocumento'] : date('Y-m-d'),
            'fechaNecesaria'      => !empty($post['fechaNecesaria']) ? $post['fechaNecesaria'] : null,
            'fechaVencimiento'    => !empty($post['fechaVencimiento']) ? $post['fechaVencimiento'] : null,
            'idSolicitante'       => !empty($post['idSolicitante']) ? (int) $post['idSolicitante'] : $userInfo['id'],
            'nombreSolicitante'   => trim((string) ($post['nombreSolicitante'] ?? '')) ?: $userInfo['name'],
            'departamento'        => trim((string) ($post['departamento'] ?? '')) ?: null,
            'centroCosto'         => trim((string) ($post['centroCosto'] ?? '')) ?: null,
            'proyectoObra'        => trim((string) ($post['proyectoObra'] ?? '')) ?: null,
            'idProveedorSugerido' => !empty($post['idProveedorSugerido']) ? (int) $post['idProveedorSugerido'] : null,
            'prioridad'           => in_array(($post['prioridad'] ?? 'normal'), ['baja', 'normal', 'alta', 'urgente'], true) ? $post['prioridad'] : 'normal',
            'tipoCompra'          => in_array(($post['tipoCompra'] ?? 'articulos'), ['articulos', 'servicios', 'activos', 'obra', 'mixto'], true) ? $post['tipoCompra'] : 'articulos',
            'moneda'              => strtoupper(trim((string) ($post['moneda'] ?? 'MXN'))) ?: 'MXN',
            'tipoCambio'          => max(0.000001, (float) ($post['tipoCambio'] ?? 1)),
            'subtotalEstimado'    => round($subtotalEstimado, 4),
            'descuentoEstimado'   => round($descuentoEstimado, 4),
            'impuestosEstimado'   => round($impuestosEstimado, 4),
            'totalEstimado'       => round($totalEstimado, 4),
            'estatus'             => $estatus,
            'lugarEntrega'        => trim((string) ($post['lugarEntrega'] ?? '')) ?: null,
            'justificacion'       => trim((string) ($post['justificacion'] ?? '')) ?: null,
            'observaciones'       => trim((string) ($post['observaciones'] ?? '')) ?: null,
            'adjuntoUrl'          => trim((string) ($post['adjuntoUrl'] ?? '')) ?: null,
            'idUsuarioModifico'   => $userInfo['id'],
        ];

        $this->db->transBegin();

        try {
            if ($id === 0) {
                $serie  = strtoupper(trim((string) ($post['serie'] ?? 'REQ'))) ?: 'REQ';
                $folio  = $this->reqModel->getNextFolio($idEmpresa, $serie);

                $headerData['uuid']              = $this->generateUuidV4();
                $headerData['serie']             = $folio['serie'];
                $headerData['folio']             = $folio['folio'];
                $headerData['codigo']            = $folio['codigo'];
                $headerData['estatusAprobacion'] = 'pendiente';
                $headerData['idUsuarioCreo']     = $userInfo['id'];

                if (!$this->reqModel->insert($headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->reqModel->errors()));
                }
                $id = (int) $this->reqModel->getInsertID();

                foreach ($cleanLines as $line) {
                    unset($line['id']);
                    $line['idRequisicion']     = $id;
                    $line['cantidadCotizada']  = 0;
                    $line['cantidadOrdenada']  = 0;
                    $line['cantidadPendiente'] = $line['cantidadSolicitada'];
                    $line['estatusLinea']      = 'abierta';
                    $this->reqDetModel->insert($line);
                }

                $afterHeader = $this->reqModel->find($id);
                $afterLines  = $this->reqDetModel->getByRequisicion($id);

                $this->audit->record(
                    'requisicion',
                    $id,
                    'CREAR',
                    sprintf('Se creó el Pedido de Compra %s con %d partida(s). Total estimado: %s %s', $afterHeader['codigo'], count($afterLines), $afterHeader['moneda'], number_format((float) $afterHeader['totalEstimado'], 2)),
                    $this->audit->diffHeader([], $afterHeader, RequisicionesCompraModel::getFieldLabels())
                );
            } else {
                if ($estatus === 'pendiente_aprobacion' && ($beforeHeader['estatusAprobacion'] ?? '') === 'rechazada') {
                    $headerData['estatusAprobacion'] = 'pendiente';
                    $headerData['motivoRechazo']     = null;
                }

                if (!$this->reqModel->update($id, $headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->reqModel->errors()));
                }

                // Mapa de líneas existentes para preservar cantidades ya cotizadas/ordenadas
                $existingMap = [];
                foreach ($beforeLines as $bLine) {
                    $existingMap[(int) $bLine['id']] = $bLine;
                }

                $keptIds = [];
                foreach ($cleanLines as $line) {
                    $lineId = (int) $line['id'];
                    unset($line['id']);
                    $line['idRequisicion'] = $id;

                    if ($lineId > 0 && isset($existingMap[$lineId])) {
                        $prevOrd                   = (float) $existingMap[$lineId]['cantidadOrdenada'];
                        $line['cantidadPendiente'] = max(0, $line['cantidadSolicitada'] - $prevOrd);
                        $line['estatusLinea']      = ($line['cantidadPendiente'] <= 0.0001) ? 'cerrada' : ($prevOrd > 0 ? 'parcial' : 'abierta');

                        $this->reqDetModel->update($lineId, $line);
                        $keptIds[] = $lineId;
                    } else {
                        $line['cantidadCotizada']  = 0;
                        $line['cantidadOrdenada']  = 0;
                        $line['cantidadPendiente'] = $line['cantidadSolicitada'];
                        $line['estatusLinea']      = 'abierta';

                        $this->reqDetModel->insert($line);
                        $keptIds[] = (int) $this->reqDetModel->getInsertID();
                    }
                }

                // Soft-delete de partidas removidas (solo si no tienen cantidad ordenada)
                foreach ($existingMap as $oldId => $oldLine) {
                    if (!in_array($oldId, $keptIds, true)) {
                        if ((float) $oldLine['cantidadOrdenada'] > 0) {
                            throw new \RuntimeException('No se puede eliminar la partida #' . $oldLine['numeroLinea'] . ' porque ya tiene cantidades en Orden de Compra.');
                        }
                        $this->reqDetModel->delete($oldId);
                    }
                }

                $afterHeader = $this->reqModel->find($id);
                $afterLines  = $this->reqDetModel->getByRequisicion($id);

                $cambios = array_merge(
                    $this->audit->diffHeader($beforeHeader, $afterHeader, RequisicionesCompraModel::getFieldLabels()),
                    $this->audit->diffLines($beforeLines, $afterLines, 'cantidadSolicitada', 'precioEstimado')
                );

                $this->audit->record(
                    'requisicion',
                    $id,
                    'ACTUALIZAR',
                    sprintf('Se actualizó el Pedido de Compra %s (%d cambio(s) detectado(s)).', $afterHeader['codigo'], count($cambios)),
                    $cambios
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Error al confirmar la transacción en base de datos.');
            }

            $this->db->transCommit();

            return $this->respond([
                'status'  => 'ok',
                'id'      => $id,
                'codigo'  => $afterHeader['codigo'] ?? '',
                'message' => ($beforeHeader === null)
                    ? lang('compras.msg.msg_insert')
                    : lang('compras.msg.msg_update'),
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->fail($e->getMessage(), 400);
        }
    }

    /**
     * Cambio de estatus: enviar_aprobacion | aprobar | rechazar | cancelar | cerrar
     */
    public function changeStatus()
    {
        $id     = (int) $this->request->getPost('idRequisicion');
        $accion = trim((string) $this->request->getPost('accion'));
        $motivo = trim((string) $this->request->getPost('motivo'));

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $before      = $this->reqModel->find($id);

        if (!$before || !in_array((int) $before['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $userInfo = $this->getCurrentUserInfo();
        $updates  = ['idUsuarioModifico' => $userInfo['id']];
        $resumen  = '';

        switch ($accion) {
            case 'enviar_aprobacion':
                if (!$this->can('requisiciones-compra-update') && !$this->can('requisiciones-compra-create')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'pendiente_aprobacion';
                $updates['estatusAprobacion'] = 'pendiente';
                $resumen                      = 'Documento enviado a aprobación.';
                break;

            case 'aprobar':
                if (!$this->can('requisiciones-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'aprobada';
                $updates['estatusAprobacion'] = 'aprobada';
                $updates['idAprobador']       = $userInfo['id'];
                $updates['fechaAprobacion']   = date('Y-m-d H:i:s');
                $updates['motivoRechazo']     = null;
                $resumen                      = 'Requisición aprobada por ' . $userInfo['name'] . '.';
                break;

            case 'rechazar':
                if (!$this->can('requisiciones-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'rechazada';
                $updates['estatusAprobacion'] = 'rechazada';
                $updates['idAprobador']       = $userInfo['id'];
                $updates['fechaAprobacion']   = date('Y-m-d H:i:s');
                $updates['motivoRechazo']     = $motivo ?: 'Rechazada sin motivo especificado';
                $resumen                      = 'Requisición rechazada. Motivo: ' . $updates['motivoRechazo'];
                break;

            case 'cerrar':
                if (!$this->can('requisiciones-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus'] = 'cerrada';
                $resumen            = 'Requisición cerrada manualmente.';
                break;

            case 'cancelar':
                if (!$this->can('requisiciones-compra-delete')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $linked = $this->relacionesModel->getByOrigen('requisicion', $id);
                if (!empty($linked)) {
                    return $this->fail('No se puede cancelar porque existen cotizaciones u órdenes vinculadas activas.', 400);
                }
                $updates['estatus']           = 'cancelada';
                $updates['motivoCancelacion'] = $motivo ?: 'Cancelada por usuario';
                $resumen                      = 'Requisición cancelada. Motivo: ' . $updates['motivoCancelacion'];
                break;

            default:
                return $this->failValidationErrors('Acción no válida.');
        }

        $this->reqModel->update($id, $updates);
        $after   = $this->reqModel->find($id);
        $cambios = $this->audit->diffHeader($before, $after, RequisicionesCompraModel::getFieldLabels());

        $this->audit->record('requisicion', $id, 'CAMBIO_ESTATUS', $resumen, $cambios);

        return $this->respond([
            'status'  => 'ok',
            'estatus' => $after['estatus'],
            'message' => lang('compras.msg.msg_status_updated'),
        ]);
    }

    /**
     * Eliminación lógica (soft delete) con validación de documentos hijos.
     */
    public function delete($id = null)
    {
        if (!$this->can('requisiciones-compra-delete')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->reqModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $linked = $this->relacionesModel->getByOrigen('requisicion', $id);
        if (!empty($linked)) {
            return $this->fail('No se puede eliminar la requisición porque tiene documentos destino vinculados en el mapa de relaciones.', 400);
        }

        $this->db->transBegin();
        $this->reqDetModel->where('idRequisicion', $id)->delete();
        $this->reqModel->delete($id);
        $this->db->transCommit();

        $this->audit->record(
            'requisicion',
            $id,
            'ELIMINAR',
            sprintf('Se eliminó el Pedido de Compra %s.', $doc['codigo'] ?: ('#' . $id)),
            [
                [
                    'campo'    => 'estatus',
                    'etiqueta' => lang('compras.fields.estatus'),
                    'antes'    => $doc['estatus'],
                    'despues'  => 'eliminado',
                ],
            ]
        );

        return $this->respondDeleted([
            'status'  => 'ok',
            'message' => lang('compras.msg.msg_delete'),
        ]);
    }

    /**
     * Historial de modificaciones para el modal de auditoría.
     */
    public function getLog($id = null)
    {
        if (!$this->can('requisiciones-compra-log')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->reqModel->withDeleted()->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $history = $this->audit->getHistory('requisicion', $id);

        return $this->respond([
            'documento' => [
                'id'     => (int) $doc['id'],
                'codigo' => $doc['codigo'] ?: ('REQ-' . $doc['id']),
                'titulo' => lang('compras.requisiciones.singular') . ' · ' . ($doc['nombreSolicitante'] ?: ''),
                'tipo'   => 'requisicion',
            ],
            'moduleCode' => $history['moduleCode'],
            'historial'  => $history['historial'],
        ]);
    }

    /**
     * Devuelve requisiciones abiertas/aprobadas con partidas pendientes para importar en Cotizaciones u Órdenes.
     */
    public function getOpenForCopy()
    {
        $idEmpresa   = (int) $this->request->getGet('idEmpresa');
        $empresasIds = $this->getAuthorizedEmpresaIds();

        if ($idEmpresa > 0 && in_array($idEmpresa, $empresasIds, true)) {
            $filterEmpresas = [$idEmpresa];
        } else {
            $filterEmpresas = $empresasIds;
        }

        $rows = $this->db->table('requisiciones_compra a')
            ->select("a.id, a.idEmpresa, b.nombre AS nombreEmpresa, a.codigo, a.fechaDocumento, a.fechaNecesaria, a.nombreSolicitante, a.departamento, a.centroCosto, a.proyectoObra, a.prioridad, a.moneda, a.totalEstimado, a.estatus, COUNT(d.id) AS lineasAbiertas")
            ->join('empresas b', 'a.idEmpresa = b.id')
            ->join('requisiciones_compra_det d', 'd.idRequisicion = a.id AND d.deleted_at IS NULL AND d.cantidadPendiente > 0 AND d.estatusLinea NOT IN ("cerrada", "cancelada")')
            ->whereIn('a.idEmpresa', $filterEmpresas)
            ->where('a.deleted_at', null)
            ->whereIn('a.estatus', ['aprobada', 'en_cotizacion', 'parcialmente_ordenada'])
            ->groupBy('a.id')
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->respond(['data' => $rows]);
    }

    /**
     * Devuelve encabezado y líneas abiertas de una requisición específica para copiar.
     */
    public function getLinesForCopy($id = null)
    {
        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->reqModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $openLines = $this->reqDetModel->getOpenLinesByRequisicion($id);

        return $this->respond([
            'header' => $doc,
            'lineas' => $openLines,
        ]);
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    protected function datatableResponse(array $empresasIds)
    {
        $draw   = (int) ($this->request->getGet('draw') ?? 1);
        $start  = max(0, (int) ($this->request->getGet('start') ?? 0));
        $length = (int) ($this->request->getGet('length') ?? 10);
        $search = trim((string) ($this->request->getGet('search')['value'] ?? ''));

        $filtroEmpresa   = (int) ($this->request->getGet('filtroEmpresa') ?? 0);
        $filtroEstatus   = trim((string) ($this->request->getGet('filtroEstatus') ?? 'todos'));
        $filtroPrioridad = trim((string) ($this->request->getGet('filtroPrioridad') ?? 'todos'));
        $filtroDesde     = trim((string) ($this->request->getGet('filtroDesde') ?? ''));
        $filtroHasta     = trim((string) ($this->request->getGet('filtroHasta') ?? ''));

        if (empty($empresasIds)) {
            return $this->respond([
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        $baseBuilder = $this->reqModel->mdlGetRequisiciones($empresasIds);
        $totalCount  = (clone $baseBuilder)->countAllResults(false);

        if ($filtroEmpresa > 0 && in_array($filtroEmpresa, $empresasIds, true)) {
            $baseBuilder->where('a.idEmpresa', $filtroEmpresa);
        }
        if ($filtroEstatus !== '' && $filtroEstatus !== 'todos') {
            $baseBuilder->where('a.estatus', $filtroEstatus);
        }
        if ($filtroPrioridad !== '' && $filtroPrioridad !== 'todos') {
            $baseBuilder->where('a.prioridad', $filtroPrioridad);
        }
        if ($filtroDesde !== '') {
            $baseBuilder->where('a.fechaDocumento >=', $filtroDesde);
        }
        if ($filtroHasta !== '') {
            $baseBuilder->where('a.fechaDocumento <=', $filtroHasta);
        }

        if ($search !== '') {
            $baseBuilder->groupStart()
                ->like('a.codigo', $search)
                ->orLike('b.nombre', $search)
                ->orLike('a.nombreSolicitante', $search)
                ->orLike('a.departamento', $search)
                ->orLike('a.centroCosto', $search)
                ->orLike('a.proyectoObra', $search)
                ->orLike('p.nombreComercial', $search)
                ->orLike('p.razonSocial', $search)
            ->groupEnd();
        }

        $filteredCount = (clone $baseBuilder)->countAllResults(false);

        $orderableCols = [
            0 => 'a.id',
            1 => 'a.codigo',
            2 => 'b.nombre',
            3 => 'a.nombreSolicitante',
            4 => 'a.prioridad',
            5 => 'a.totalEstimado',
            6 => 'a.estatus',
        ];

        $orderReq = $this->request->getGet('order')[0] ?? ['column' => 0, 'dir' => 'desc'];
        $orderCol = $orderableCols[(int) ($orderReq['column'] ?? 0)] ?? 'a.id';
        $orderDir = strtolower((string) ($orderReq['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $baseBuilder->orderBy($orderCol, $orderDir);
        if ($length > 0) {
            $baseBuilder->limit($length, $start);
        }

        $rows = $baseBuilder->get()->getResultArray();

        return $this->respond([
            'draw'            => $draw,
            'recordsTotal'    => $totalCount,
            'recordsFiltered' => $filteredCount,
            'data'            => $rows,
        ]);
    }

    protected function getAuthorizedEmpresas(): array
    {
        if (!$this->db->tableExists('empresas')) {
            return [];
        }

        $userInfo = $this->getCurrentUserInfo();
        if ($userInfo['id'] > 0 && $this->db->tableExists('usuariosempresa')) {
            $rows = $this->db->table('empresas e')
                ->select('e.id, e.nombre')
                ->join('usuariosempresa ue', 'ue.idEmpresa = e.id')
                ->where('ue.idUsuario', $userInfo['id'])
                ->where('ue.status', 'on')
                ->where('e.deleted_at', null)
                ->orderBy('e.nombre', 'ASC')
                ->get()
                ->getResultArray();

            if (!empty($rows)) {
                return $rows;
            }
        }

        return $this->db->table('empresas')
            ->select('id, nombre')
            ->where('deleted_at', null)
            ->orderBy('nombre', 'ASC')
            ->get()
            ->getResultArray();
    }

    protected function getAuthorizedEmpresaIds(): array
    {
        return array_map('intval', array_column($this->getAuthorizedEmpresas(), 'id'));
    }

    protected function getCurrentUserInfo(): array
    {
        if (function_exists('user') && user()) {
            $u = user();
            return [
                'id'   => (int) ($u->id ?? 0),
                'name' => trim((string) (($u->firstname ?? '') . ' ' . ($u->lastname ?? ''))) ?: (string) ($u->username ?? $u->email ?? 'Usuario'),
            ];
        }

        return ['id' => 0, 'name' => 'Sistema'];
    }

    protected function can(string $permission): bool
    {
        if (function_exists('has_permission')) {
            return (bool) has_permission($permission);
        }

        $auth = service('authorization');
        $uid  = $this->getCurrentUserInfo()['id'];

        return $auth && $uid > 0 ? (bool) $auth->hasPermission($permission, $uid) : false;
    }

    protected function generateUuidV4(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}