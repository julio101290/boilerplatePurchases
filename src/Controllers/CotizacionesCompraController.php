<?php

namespace julio101290\boilerplatepurchases\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use julio101290\boilerplatepurchases\Models\ComprasRelacionesModel;
use julio101290\boilerplatepurchases\Models\CotizacionesCompraDetModel;
use julio101290\boilerplatepurchases\Models\CotizacionesCompraModel;
use julio101290\boilerplatepurchases\Services\ComprasAuditService;
use julio101290\boilerplatepurchases\Services\ComprasRelationshipService;

class CotizacionesCompraController extends BaseController
{
    use ResponseTrait;

    protected CotizacionesCompraModel $cotModel;
    protected CotizacionesCompraDetModel $cotDetModel;
    protected ComprasRelacionesModel $relacionesModel;
    protected ComprasAuditService $audit;
    protected ComprasRelationshipService $relationships;
    protected $db;

    public function __construct()
    {
        $this->cotModel        = new CotizacionesCompraModel();
        $this->cotDetModel     = new CotizacionesCompraDetModel();
        $this->relacionesModel = new ComprasRelacionesModel();
        $this->audit           = new ComprasAuditService();
        $this->relationships   = new ComprasRelationshipService();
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
            'title'    => lang('compras.cotizaciones.title'),
            'subtitle' => lang('compras.cotizaciones.subtitle'),
            'empresas' => $empresas,
            'fecha'    => date('Y-m-d'),
            'usuario'  => $this->getCurrentUserInfo(),
            'permisos' => [
                'ver'         => $this->can('cotizaciones-compra-permission'),
                'crear'       => $this->can('cotizaciones-compra-create'),
                'actualizar'  => $this->can('cotizaciones-compra-update'),
                'borrar'      => $this->can('cotizaciones-compra-delete'),
                'seleccionar' => $this->can('cotizaciones-compra-select'),
                'log'         => $this->can('cotizaciones-compra-log'),
                'mapa'        => $this->can('compras-mapa-relaciones'),
                'crearOrden'  => $this->can('ordenes-compra-create'),
            ],
        ];

        return view('julio101290\boilerplatepurchases\Views\cotizaciones\index', $data);
    }

    /**
     * Consulta ficha completa (encabezado + partidas) para editar o visualizar.
     */
    public function getCotizacion()
    {
        $id = (int) $this->request->getPost('idCotizacion');
        if ($id <= 0) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->cotModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $lineas = $this->cotDetModel->getByCotizacion($id);

        // Enriquecer código de requisición origen en cada línea para mostrar badge de trazabilidad
        $reqIds = [];
        foreach ($lineas as $ln) {
            if (($ln['baseType'] ?? '') === 'requisicion' && !empty($ln['baseId'])) {
                $reqIds[(int) $ln['baseId']] = true;
            }
        }

        $reqCodes = [];
        if (!empty($reqIds)) {
            $reqRows = $this->db->table('requisiciones_compra')
                ->select('id, codigo')
                ->whereIn('id', array_keys($reqIds))
                ->get()
                ->getResultArray();

            foreach ($reqRows as $rr) {
                $reqCodes[(int) $rr['id']] = $rr['codigo'] ?: ('REQ-' . $rr['id']);
            }
        }

        foreach ($lineas as &$ln) {
            $ln['baseCodigo'] = (($ln['baseType'] ?? '') === 'requisicion' && !empty($ln['baseId']))
                ? ($reqCodes[(int) $ln['baseId']] ?? ('REQ-' . $ln['baseId']))
                : '';
        }
        unset($ln);

        // Etiqueta Select2 del proveedor
        $doc['proveedorSelectLabel'] = $doc['nombreProveedor'] ?: '';
        if (!empty($doc['idProveedor']) && $this->db->tableExists('proveedores')) {
            $prov = $this->db->table('proveedores')
                ->select("id, codigo, COALESCE(NULLIF(nombreComercial, ''), razonSocial, '') AS nombre")
                ->where('id', (int) $doc['idProveedor'])
                ->get()
                ->getRowArray();

            if ($prov) {
                $doc['proveedorSelectLabel'] = trim(($prov['codigo'] ? '[' . $prov['codigo'] . '] ' : '') . $prov['nombre']);
            }
        }

        $doc['lineas'] = $lineas;

        return $this->respond($doc);
    }

    /**
     * Crear o actualizar Cotización de Compra (maestro-detalle en transacción + Mapa de Relaciones).
     */
    public function save()
    {
        $post = $this->request->getPost();
        $id   = (int) ($post['idCotizacion'] ?? 0);

        if ($id === 0 && !$this->can('cotizaciones-compra-create')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }
        if ($id > 0 && !$this->can('cotizaciones-compra-update')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $idEmpresa   = (int) ($post['idEmpresa'] ?? 0);
        $empresasIds = $this->getAuthorizedEmpresaIds();
        if ($idEmpresa <= 0 || !in_array($idEmpresa, $empresasIds, true)) {
            return $this->failValidationErrors(lang('compras.msg.msg_company_required'));
        }

        $idProveedor = (int) ($post['idProveedor'] ?? 0);
        if ($idProveedor <= 0) {
            return $this->failValidationErrors(lang('compras.msg.msg_supplier_required'));
        }

        $rawLines = $post['lineas'] ?? '[]';
        $lines    = is_string($rawLines) ? json_decode($rawLines, true) : $rawLines;
        if (!is_array($lines) || empty($lines)) {
            return $this->failValidationErrors(lang('compras.msg.msg_lines_required'));
        }

        $userInfo     = $this->getCurrentUserInfo();
        $beforeHeader = null;
        $beforeLines  = [];

        if ($id > 0) {
            $beforeHeader = $this->cotModel->find($id);
            if (!$beforeHeader || !in_array((int) $beforeHeader['idEmpresa'], $empresasIds, true)) {
                return $this->failNotFound(lang('compras.msg.msg_get_fail'));
            }
            if (in_array($beforeHeader['estatus'], ['ordenada', 'cancelada'], true)) {
                return $this->failValidationErrors(lang('compras.msg.msg_cannot_edit_status'));
            }
            $beforeLines = $this->cotDetModel->getByCotizacion($id);
        }

        // Snapshot automático del proveedor desde el catálogo de proveedores
        $provData = $this->fetchSupplierSnapshot($idProveedor);

        // Recalcular partidas y totales en servidor
        $descGeneralPorc   = max(0.0, min(100.0, (float) ($post['descuentoGeneralPorc'] ?? 0)));
        $gastosAdicionales = max(0.0, (float) ($post['gastosAdicionales'] ?? 0));

        $cleanLines        = [];
        $subtotalSum       = 0.0;
        $descuentoLineas   = 0.0;
        $ivaSum            = 0.0;
        $retIvaSum         = 0.0;
        $retIsrSum         = 0.0;
        $iepsSum           = 0.0;
        $lineNumber        = 1;

        foreach ($lines as $item) {
            $desc = trim((string) ($item['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }

            $qty        = max(0.0001, (float) ($item['cantidadCotizada'] ?? 1));
            $price      = max(0.0, (float) ($item['precioUnitario'] ?? 0));
            $discPct    = max(0.0, min(100.0, (float) ($item['porcentajeDescuento'] ?? 0)));
            $ivaPct     = max(0.0, min(100.0, (float) ($item['porcentajeIVA'] ?? 16)));
            $retIvaPct  = max(0.0, min(100.0, (float) ($item['porcentajeRetIVA'] ?? 0)));
            $retIsrPct  = max(0.0, min(100.0, (float) ($item['porcentajeRetISR'] ?? 0)));
            $iepsPct    = max(0.0, min(100.0, (float) ($item['porcentajeIEPS'] ?? 0)));

            $bruto      = $qty * $price;
            $impDesc    = round($bruto * ($discPct / 100), 4);
            $subLinea   = round($bruto - $impDesc, 4);

            // Base fiscal aplicando descuento general proporcional si existe
            $baseFiscal = round($subLinea * (1 - ($descGeneralPorc / 100)), 4);
            $impIeps    = round($baseFiscal * ($iepsPct / 100), 4);
            $impIva     = round(($baseFiscal + $impIeps) * ($ivaPct / 100), 4);
            $impRetIva  = round($baseFiscal * ($retIvaPct / 100), 4);
            $impRetIsr  = round($baseFiscal * ($retIsrPct / 100), 4);
            $totLinea   = round($baseFiscal + $impIeps + $impIva - $impRetIva - $impRetIsr, 4);

            $subtotalSum     += $subLinea;
            $descuentoLineas += $impDesc;
            $iepsSum         += $impIeps;
            $ivaSum          += $impIva;
            $retIvaSum       += $impRetIva;
            $retIsrSum       += $impRetIsr;

            $cleanLines[] = [
                'id'                  => !empty($item['id']) ? (int) $item['id'] : 0,
                'numeroLinea'         => $lineNumber++,
                'baseType'            => !empty($item['baseType']) ? trim((string) $item['baseType']) : null,
                'baseId'              => !empty($item['baseId']) ? (int) $item['baseId'] : null,
                'baseLineId'          => !empty($item['baseLineId']) ? (int) $item['baseLineId'] : null,
                'tipoLinea'           => in_array(($item['tipoLinea'] ?? 'articulo'), ['articulo', 'servicio', 'texto'], true) ? $item['tipoLinea'] : 'articulo',
                'idProducto'          => !empty($item['idProducto']) ? (int) $item['idProducto'] : null,
                'codigoProducto'      => trim((string) ($item['codigoProducto'] ?? '')) ?: null,
                'codigoProveedor'     => trim((string) ($item['codigoProveedor'] ?? '')) ?: null,
                'descripcion'         => mb_substr($desc, 0, 512),
                'especificaciones'    => trim((string) ($item['especificaciones'] ?? '')) ?: null,
                'marca'               => trim((string) ($item['marca'] ?? '')) ?: null,
                'unidadMedida'        => trim((string) ($item['unidadMedida'] ?? 'PZA')) ?: 'PZA',
                'claveUnidadSAT'      => trim((string) ($item['claveUnidadSAT'] ?? '')) ?: null,
                'claveProdServSAT'    => trim((string) ($item['claveProdServSAT'] ?? '')) ?: null,
                'cantidadCotizada'    => $qty,
                'precioUnitario'      => $price,
                'porcentajeDescuento' => $discPct,
                'importeDescuento'    => $impDesc,
                'porcentajeIVA'       => $ivaPct,
                'importeIVA'          => $impIva,
                'porcentajeRetIVA'    => $retIvaPct,
                'importeRetIVA'       => $impRetIva,
                'porcentajeRetISR'    => $retIsrPct,
                'importeRetISR'       => $impRetIsr,
                'porcentajeIEPS'      => $iepsPct,
                'importeIEPS'         => $impIeps,
                'subtotal'            => $subLinea,
                'total'               => $totLinea,
                'tiempoEntregaDias'   => max(0, (int) ($item['tiempoEntregaDias'] ?? ($post['tiempoEntregaDias'] ?? 0))),
                'fechaEntregaPromesa' => !empty($item['fechaEntregaPromesa']) ? $item['fechaEntregaPromesa'] : (!empty($post['fechaEntregaEstimada']) ? $post['fechaEntregaEstimada'] : null),
                'idAlmacen'           => !empty($item['idAlmacen']) ? (int) $item['idAlmacen'] : (!empty($post['idAlmacenDestino']) ? (int) $post['idAlmacenDestino'] : null),
                'centroCosto'         => trim((string) ($item['centroCosto'] ?? ($post['centroCosto'] ?? ''))) ?: null,
                'proyectoObra'        => trim((string) ($item['proyectoObra'] ?? ($post['proyectoObra'] ?? ''))) ?: null,
                'notasLinea'          => trim((string) ($item['notasLinea'] ?? '')) ?: null,
            ];
        }

        if (empty($cleanLines)) {
            return $this->failValidationErrors(lang('compras.msg.msg_lines_required'));
        }

        $descGeneralMonto = round($subtotalSum * ($descGeneralPorc / 100), 4);
        $descuentoTotal   = round($descuentoLineas + $descGeneralMonto, 4);
        $subtotalNeto     = round($subtotalSum - $descGeneralMonto, 4);
        $totalFinal       = round($subtotalNeto + $iepsSum + $ivaSum - $retIvaSum - $retIsrSum + $gastosAdicionales, 4);

        $estatusValidos = ['borrador', 'enviada', 'recibida', 'en_evaluacion', 'ganadora', 'rechazada', 'vencida'];
        $estatusInput   = trim((string) ($post['estatus'] ?? ($beforeHeader['estatus'] ?? 'borrador')));
        $estatus        = in_array($estatusInput, $estatusValidos, true)
            ? $estatusInput
            : ($beforeHeader['estatus'] ?? 'borrador');

        $headerData = [
            'idEmpresa'              => $idEmpresa,
            'idSucursal'             => !empty($post['idSucursal']) ? (int) $post['idSucursal'] : null,
            'idAlmacenDestino'       => !empty($post['idAlmacenDestino']) ? (int) $post['idAlmacenDestino'] : null,
            'idProveedor'            => $idProveedor,
            'nombreProveedor'        => trim((string) ($post['nombreProveedor'] ?? '')) ?: $provData['nombre'],
            'taxIDProveedor'         => trim((string) ($post['taxIDProveedor'] ?? '')) ?: $provData['taxID'],
            'contactoProveedor'      => trim((string) ($post['contactoProveedor'] ?? '')) ?: $provData['contacto'],
            'emailProveedor'         => trim((string) ($post['emailProveedor'] ?? '')) ?: $provData['email'],
            'telefonoProveedor'      => trim((string) ($post['telefonoProveedor'] ?? '')) ?: $provData['telefono'],
            'referenciaProveedor'    => trim((string) ($post['referenciaProveedor'] ?? '')) ?: null,
            'fechaDocumento'         => !empty($post['fechaDocumento']) ? $post['fechaDocumento'] : date('Y-m-d'),
            'fechaVigencia'          => !empty($post['fechaVigencia']) ? $post['fechaVigencia'] : null,
            'fechaEntregaEstimada'   => !empty($post['fechaEntregaEstimada']) ? $post['fechaEntregaEstimada'] : null,
            'tiempoEntregaDias'      => max(0, (int) ($post['tiempoEntregaDias'] ?? $provData['tiempoEntregaDias'])),
            'idComprador'            => !empty($post['idComprador']) ? (int) $post['idComprador'] : $userInfo['id'],
            'departamento'           => trim((string) ($post['departamento'] ?? '')) ?: null,
            'centroCosto'            => trim((string) ($post['centroCosto'] ?? '')) ?: null,
            'proyectoObra'           => trim((string) ($post['proyectoObra'] ?? '')) ?: null,
            'tipoCompra'             => in_array(($post['tipoCompra'] ?? 'articulos'), ['articulos', 'servicios', 'activos', 'obra', 'mixto'], true) ? $post['tipoCompra'] : 'articulos',
            'moneda'                 => strtoupper(trim((string) ($post['moneda'] ?? $provData['monedaDefault']))) ?: 'MXN',
            'tipoCambio'             => max(0.000001, (float) ($post['tipoCambio'] ?? 1)),
            'condicionesPago'        => trim((string) ($post['condicionesPago'] ?? '')) ?: null,
            'diasCredito'            => max(0, (int) ($post['diasCredito'] ?? $provData['diasCredito'])),
            'formaPago'              => trim((string) ($post['formaPago'] ?? '')) ?: $provData['formaPago'],
            'metodoPago'             => trim((string) ($post['metodoPago'] ?? '')) ?: $provData['metodoPago'],
            'usoCFDI'                => trim((string) ($post['usoCFDI'] ?? '')) ?: $provData['usoCFDI'],
            'incoterm'               => trim((string) ($post['incoterm'] ?? '')) ?: null,
            'lugarEntrega'           => trim((string) ($post['lugarEntrega'] ?? '')) ?: null,
            'garantia'               => trim((string) ($post['garantia'] ?? '')) ?: null,
            'subtotal'               => round($subtotalSum, 4),
            'descuentoGeneralPorc'   => $descGeneralPorc,
            'descuentoTotal'         => $descuentoTotal,
            'impuestosTotal'         => round($ivaSum, 4),
            'retencionIVATotal'      => round($retIvaSum, 4),
            'retencionISRTotal'      => round($retIsrSum, 4),
            'iepsTotal'              => round($iepsSum, 4),
            'gastosAdicionales'      => $gastosAdicionales,
            'total'                  => $totalFinal,
            'estatus'                => $estatus,
            'calificacionEvaluacion' => max(0, min(5, (int) ($post['calificacionEvaluacion'] ?? 0))),
            'motivoSeleccionRechazo' => trim((string) ($post['motivoSeleccionRechazo'] ?? '')) ?: null,
            'observacionesProveedor' => trim((string) ($post['observacionesProveedor'] ?? '')) ?: null,
            'observacionesInternas'  => trim((string) ($post['observacionesInternas'] ?? '')) ?: null,
            'adjuntoUrl'             => trim((string) ($post['adjuntoUrl'] ?? '')) ?: null,
            'idUsuarioModifico'      => $userInfo['id'],
        ];

        $this->db->transBegin();

        try {
            $savedLines = [];

            if ($id === 0) {
                $serie = strtoupper(trim((string) ($post['serie'] ?? 'COT'))) ?: 'COT';
                $folio = $this->cotModel->getNextFolio($idEmpresa, $serie);

                $headerData['uuid']          = $this->generateUuidV4();
                $headerData['serie']         = $folio['serie'];
                $headerData['folio']         = $folio['folio'];
                $headerData['codigo']        = $folio['codigo'];
                $headerData['esGanadora']    = ($estatus === 'ganadora') ? 1 : 0;
                $headerData['idUsuarioCreo'] = $userInfo['id'];

                if (!$this->cotModel->insert($headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->cotModel->errors()));
                }
                $id = (int) $this->cotModel->getInsertID();

                foreach ($cleanLines as $line) {
                    unset($line['id']);
                    $line['idCotizacion']      = $id;
                    $line['cantidadOrdenada']  = 0;
                    $line['cantidadPendiente'] = $line['cantidadCotizada'];
                    $line['estatusLinea']      = 'abierta';
                    $this->cotDetModel->insert($line);
                    $line['id']   = (int) $this->cotDetModel->getInsertID();
                    $savedLines[] = $line;
                }

                // Sincronizar Mapa de Relaciones y saldos en Requisiciones base
                $this->relationships->syncDocumentRelations('cotizacion', $id, $idEmpresa, $savedLines, $userInfo['id']);

                $afterHeader = $this->cotModel->find($id);

                $this->audit->record(
                    'cotizacion',
                    $id,
                    'CREAR',
                    sprintf(
                        'Se creó la Cotización de Compra %s para %s (%d partida(s)). Total: %s %s',
                        $afterHeader['codigo'],
                        $afterHeader['nombreProveedor'],
                        count($savedLines),
                        $afterHeader['moneda'],
                        number_format((float) $afterHeader['total'], 2)
                    ),
                    $this->audit->diffHeader([], $afterHeader, CotizacionesCompraModel::getFieldLabels())
                );
            } else {
                if (!$this->cotModel->update($id, $headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->cotModel->errors()));
                }

                $existingMap = [];
                foreach ($beforeLines as $bLine) {
                    $existingMap[(int) $bLine['id']] = $bLine;
                }

                $keptIds = [];
                foreach ($cleanLines as $line) {
                    $lineId = (int) $line['id'];
                    unset($line['id']);
                    $line['idCotizacion'] = $id;

                    if ($lineId > 0 && isset($existingMap[$lineId])) {
                        $prevOrd                   = (float) $existingMap[$lineId]['cantidadOrdenada'];
                        $line['cantidadPendiente'] = max(0, $line['cantidadCotizada'] - $prevOrd);
                        $line['estatusLinea']      = ($line['cantidadPendiente'] <= 0.0001) ? 'cerrada' : ($prevOrd > 0 ? 'parcial' : 'abierta');

                        $this->cotDetModel->update($lineId, $line);
                        $line['id']   = $lineId;
                        $keptIds[]    = $lineId;
                        $savedLines[] = $line;
                    } else {
                        $line['cantidadOrdenada']  = 0;
                        $line['cantidadPendiente'] = $line['cantidadCotizada'];
                        $line['estatusLinea']      = 'abierta';

                        $this->cotDetModel->insert($line);
                        $newLineId    = (int) $this->cotDetModel->getInsertID();
                        $line['id']   = $newLineId;
                        $keptIds[]    = $newLineId;
                        $savedLines[] = $line;
                    }
                }

                foreach ($existingMap as $oldId => $oldLine) {
                    if (!in_array($oldId, $keptIds, true)) {
                        if ((float) $oldLine['cantidadOrdenada'] > 0) {
                            throw new \RuntimeException('No se puede eliminar la partida #' . $oldLine['numeroLinea'] . ' porque ya tiene cantidades ordenadas.');
                        }
                        $this->cotDetModel->delete($oldId);
                    }
                }

                $this->relationships->syncDocumentRelations('cotizacion', $id, $idEmpresa, $savedLines, $userInfo['id']);

                $afterHeader = $this->cotModel->find($id);
                $afterLines  = $this->cotDetModel->getByCotizacion($id);

                $cambios = array_merge(
                    $this->audit->diffHeader($beforeHeader, $afterHeader, CotizacionesCompraModel::getFieldLabels()),
                    $this->audit->diffLines($beforeLines, $afterLines, 'cantidadCotizada', 'precioUnitario')
                );

                $this->audit->record(
                    'cotizacion',
                    $id,
                    'ACTUALIZAR',
                    sprintf('Se actualizó la Cotización de Compra %s (%d cambio(s)).', $afterHeader['codigo'], count($cambios)),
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
     * Cambio de estatus: enviada | recibida | en_evaluacion | rechazada | vencida | cancelar
     */
    public function changeStatus()
    {
        $id     = (int) $this->request->getPost('idCotizacion');
        $accion = trim((string) $this->request->getPost('accion'));
        $motivo = trim((string) $this->request->getPost('motivo'));

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $before      = $this->cotModel->find($id);

        if (!$before || !in_array((int) $before['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $userInfo = $this->getCurrentUserInfo();
        $updates  = ['idUsuarioModifico' => $userInfo['id']];
        $resumen  = '';

        switch ($accion) {
            case 'enviada':
            case 'recibida':
            case 'en_evaluacion':
            case 'vencida':
                if (!$this->can('cotizaciones-compra-update')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus'] = $accion;
                $resumen            = 'Estatus cambiado a: ' . lang('compras.status.' . $accion);
                break;

            case 'rechazada':
                if (!$this->can('cotizaciones-compra-select')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']                = 'rechazada';
                $updates['esGanadora']             = 0;
                $updates['motivoSeleccionRechazo'] = $motivo ?: 'Rechazada en evaluación';
                $resumen                           = 'Cotización rechazada. Motivo: ' . $updates['motivoSeleccionRechazo'];
                break;

            case 'cancelar':
                if (!$this->can('cotizaciones-compra-delete')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $children = $this->relacionesModel->getByOrigen('cotizacion', $id);
                if (!empty($children)) {
                    return $this->fail('No se puede cancelar la cotización porque tiene Órdenes de Compra vinculadas.', 400);
                }
                $updates['estatus']                = 'cancelada';
                $updates['esGanadora']             = 0;
                $updates['motivoSeleccionRechazo'] = $motivo ?: 'Cancelada por usuario';
                $resumen                           = 'Cotización cancelada. Motivo: ' . $updates['motivoSeleccionRechazo'];
                break;

            default:
                return $this->failValidationErrors('Acción no válida.');
        }

        $this->db->transBegin();
        $this->cotModel->update($id, $updates);

        if (in_array($accion, ['cancelar', 'rechazada'], true)) {
            $this->relationships->releaseRelationsForDocument('cotizacion', $id);
        }

        $after   = $this->cotModel->find($id);
        $cambios = $this->audit->diffHeader($before, $after, CotizacionesCompraModel::getFieldLabels());
        $this->audit->record('cotizacion', $id, 'CAMBIO_ESTATUS', $resumen, $cambios);
        $this->db->transCommit();

        return $this->respond([
            'status'  => 'ok',
            'estatus' => $after['estatus'],
            'message' => lang('compras.msg.msg_status_updated'),
        ]);
    }

    /**
     * Marca una cotización como GANADORA (y opcionalmente marca como rechazadas/no seleccionadas
     * las demás cotizaciones competidoras vinculadas a las mismas requisiciones).
     */
    public function markWinner()
    {
        if (!$this->can('cotizaciones-compra-select')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id           = (int) $this->request->getPost('idCotizacion');
        $motivo       = trim((string) $this->request->getPost('motivo'));
        $calificacion = max(1, min(5, (int) ($this->request->getPost('calificacion') ?? 5)));
        $rejectOthers = (bool) $this->request->getPost('rejectOthers');

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $before      = $this->cotModel->find($id);

        if (!$before || !in_array((int) $before['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        if (in_array($before['estatus'], ['cancelada', 'vencida'], true)) {
            return $this->failValidationErrors(lang('compras.msg.msg_cannot_edit_status'));
        }

        $userInfo = $this->getCurrentUserInfo();

        $this->db->transBegin();

        try {
            $newStatus = in_array($before['estatus'], ['parcialmente_ordenada', 'ordenada'], true)
                ? $before['estatus']
                : 'ganadora';

            $this->cotModel->update($id, [
                'estatus'                => $newStatus,
                'esGanadora'             => 1,
                'calificacionEvaluacion' => $calificacion,
                'motivoSeleccionRechazo' => $motivo ?: 'Seleccionada como cotización ganadora',
                'idUsuarioModifico'      => $userInfo['id'],
            ]);

            $after   = $this->cotModel->find($id);
            $cambios = $this->audit->diffHeader($before, $after, CotizacionesCompraModel::getFieldLabels());
            $this->audit->record(
                'cotizacion',
                $id,
                'CAMBIO_ESTATUS',
                'Cotización seleccionada como GANADORA. ' . ($motivo ?: ''),
                $cambios
            );

            // Si se solicitó, desmarcar o rechazar competidoras de la misma requisición
            if ($rejectOthers) {
                $parentRels = $this->relacionesModel->getByDestino('cotizacion', $id);
                $reqIds     = [];
                foreach ($parentRels as $pr) {
                    if ($pr['origenTipo'] === 'requisicion') {
                        $reqIds[(int) $pr['origenId']] = true;
                    }
                }

                if (!empty($reqIds)) {
                    $siblingRels = $this->db->table('compras_relaciones')
                        ->select('DISTINCT(destinoId) AS cotId')
                        ->where('origenTipo', 'requisicion')
                        ->whereIn('origenId', array_keys($reqIds))
                        ->where('destinoTipo', 'cotizacion')
                        ->where('destinoId !=', $id)
                        ->where('estatus', 'activa')
                        ->get()
                        ->getResultArray();

                    foreach ($siblingRels as $sr) {
                        $otherId  = (int) $sr['cotId'];
                        $otherDoc = $this->cotModel->find($otherId);
                        if (!$otherDoc || in_array($otherDoc['estatus'], ['ordenada', 'parcialmente_ordenada', 'cancelada'], true)) {
                            continue;
                        }

                        $this->cotModel->update($otherId, [
                            'esGanadora'             => 0,
                            'estatus'                => 'rechazada',
                            'motivoSeleccionRechazo' => 'No seleccionada (ganadora: ' . $after['codigo'] . ')',
                            'idUsuarioModifico'      => $userInfo['id'],
                        ]);

                        $otherAfter = $this->cotModel->find($otherId);
                        $this->audit->record(
                            'cotizacion',
                            $otherId,
                            'CAMBIO_ESTATUS',
                            'Marcada como rechazada al adjudicarse ' . $after['codigo'],
                            $this->audit->diffHeader($otherDoc, $otherAfter, CotizacionesCompraModel::getFieldLabels())
                        );
                    }
                }
            }

            $this->db->transCommit();

            return $this->respond([
                'status'  => 'ok',
                'message' => lang('compras.msg.msg_winner_selected'),
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->fail($e->getMessage(), 400);
        }
    }

    /**
     * Comparativo de todas las cotizaciones vinculadas a una misma Requisición.
     */
    public function compareByRequisicion($idRequisicion = null)
    {
        $idRequisicion = (int) $idRequisicion;
        $empresasIds   = $this->getAuthorizedEmpresaIds();

        $req = $this->db->table('requisiciones_compra')
            ->where('id', $idRequisicion)
            ->whereIn('idEmpresa', $empresasIds)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!$req) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $cotIdsRows = $this->db->table('compras_relaciones')
            ->select('DISTINCT(destinoId) AS cotId')
            ->where('origenTipo', 'requisicion')
            ->where('origenId', $idRequisicion)
            ->where('destinoTipo', 'cotizacion')
            ->where('estatus', 'activa')
            ->get()
            ->getResultArray();

        $cotIds = array_map('intval', array_column($cotIdsRows, 'cotId'));
        $quotes = [];

        if (!empty($cotIds)) {
            $quoteRows = $this->cotModel
                ->whereIn('id', $cotIds)
                ->where('estatus !=', 'cancelada')
                ->orderBy('total', 'ASC')
                ->findAll();

            foreach ($quoteRows as $q) {
                $q['lineas'] = $this->cotDetModel->getByCotizacion((int) $q['id']);
                $quotes[]    = $q;
            }
        }

        return $this->respond([
            'requisicion'  => $req,
            'cotizaciones' => $quotes,
        ]);
    }

    /**
     * Eliminación lógica (soft delete) validando que no existan Órdenes de Compra hijas.
     */
    public function delete($id = null)
    {
        if (!$this->can('cotizaciones-compra-delete')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->cotModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $children = $this->relacionesModel->getByOrigen('cotizacion', $id);
        if (!empty($children)) {
            return $this->fail('No se puede eliminar la cotización porque ya tiene Órdenes de Compra generadas.', 400);
        }

        $this->db->transBegin();
        $this->relationships->releaseRelationsForDocument('cotizacion', $id);
        $this->cotDetModel->where('idCotizacion', $id)->delete();
        $this->cotModel->delete($id);
        $this->db->transCommit();

        $this->audit->record(
            'cotizacion',
            $id,
            'ELIMINAR',
            sprintf('Se eliminó la Cotización de Compra %s.', $doc['codigo'] ?: ('#' . $id)),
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
        if (!$this->can('cotizaciones-compra-log')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->cotModel->withDeleted()->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $history = $this->audit->getHistory('cotizacion', $id);

        return $this->respond([
            'documento' => [
                'id'     => (int) $doc['id'],
                'codigo' => $doc['codigo'] ?: ('COT-' . $doc['id']),
                'titulo' => lang('compras.cotizaciones.singular') . ' · ' . ($doc['nombreProveedor'] ?: ''),
                'tipo'   => 'cotizacion',
            ],
            'moduleCode' => $history['moduleCode'],
            'historial'  => $history['historial'],
        ]);
    }

    /**
     * Devuelve cotizaciones abiertas con partidas pendientes para copiar a Orden de Compra.
     */
    public function getOpenForCopy()
    {
        $idEmpresa   = (int) $this->request->getGet('idEmpresa');
        $empresasIds = $this->getAuthorizedEmpresaIds();

        $filterEmpresas = ($idEmpresa > 0 && in_array($idEmpresa, $empresasIds, true))
            ? [$idEmpresa]
            : $empresasIds;

        $rows = $this->db->table('cotizaciones_compra a')
            ->select("a.id, a.idEmpresa, b.nombre AS nombreEmpresa, a.idProveedor, COALESCE(NULLIF(a.nombreProveedor, ''), NULLIF(p.nombreComercial, ''), p.razonSocial, '') AS proveedorDisplay, a.codigo, a.referenciaProveedor, a.fechaDocumento, a.fechaVigencia, a.moneda, a.total, a.estatus, a.esGanadora, COUNT(d.id) AS lineasAbiertas")
            ->join('empresas b', 'a.idEmpresa = b.id')
            ->join('proveedores p', 'a.idProveedor = p.id', 'left')
            ->join('cotizaciones_compra_det d', 'd.idCotizacion = a.id AND d.deleted_at IS NULL AND d.cantidadPendiente > 0 AND d.estatusLinea NOT IN ("cerrada", "cancelada")')
            ->whereIn('a.idEmpresa', $filterEmpresas)
            ->where('a.deleted_at', null)
            ->whereIn('a.estatus', ['recibida', 'en_evaluacion', 'ganadora', 'parcialmente_ordenada'])
            ->groupBy('a.id')
            ->orderBy('a.esGanadora', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->respond(['data' => $rows]);
    }

    /**
     * Devuelve encabezado + líneas abiertas de una cotización específica para importar a Orden de Compra.
     */
    public function getLinesForCopy($id = null)
    {
        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->cotModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $openLines = $this->cotDetModel->getOpenLinesByCotizacion($id);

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

        $filtroEmpresa = (int) ($this->request->getGet('filtroEmpresa') ?? 0);
        $filtroEstatus = trim((string) ($this->request->getGet('filtroEstatus') ?? 'todos'));
        $filtroDesde   = trim((string) ($this->request->getGet('filtroDesde') ?? ''));
        $filtroHasta   = trim((string) ($this->request->getGet('filtroHasta') ?? ''));

        if (empty($empresasIds)) {
            return $this->respond([
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        $baseBuilder = $this->cotModel->mdlGetCotizaciones($empresasIds);
        $totalCount  = (clone $baseBuilder)->countAllResults(false);

        if ($filtroEmpresa > 0 && in_array($filtroEmpresa, $empresasIds, true)) {
            $baseBuilder->where('a.idEmpresa', $filtroEmpresa);
        }
        if ($filtroEstatus !== '' && $filtroEstatus !== 'todos') {
            $baseBuilder->where('a.estatus', $filtroEstatus);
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
                ->orLike('a.referenciaProveedor', $search)
                ->orLike('b.nombre', $search)
                ->orLike('a.nombreProveedor', $search)
                ->orLike('p.nombreComercial', $search)
                ->orLike('p.razonSocial', $search)
                ->orLike('a.taxIDProveedor', $search)
                ->orLike('a.proyectoObra', $search)
            ->groupEnd();
        }

        $filteredCount = (clone $baseBuilder)->countAllResults(false);

        $orderableCols = [
            0 => 'a.id',
            1 => 'a.codigo',
            2 => 'b.nombre',
            3 => 'a.nombreProveedor',
            4 => 'a.tiempoEntregaDias',
            5 => 'a.total',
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

        // Adjuntar ID de primera requisición vinculada para habilitar el botón "Comparar" en DataTable
        if (!empty($rows)) {
            $ids  = array_map('intval', array_column($rows, 'id'));
            $rels = $this->db->table('compras_relaciones')
                ->select('destinoId, MIN(origenId) AS reqId')
                ->where('origenTipo', 'requisicion')
                ->where('destinoTipo', 'cotizacion')
                ->where('estatus', 'activa')
                ->whereIn('destinoId', $ids)
                ->groupBy('destinoId')
                ->get()
                ->getResultArray();

            $reqMap = [];
            foreach ($rels as $r) {
                $reqMap[(int) $r['destinoId']] = (int) $r['reqId'];
            }

            foreach ($rows as &$row) {
                $row['linkedReqId'] = $reqMap[(int) $row['id']] ?? 0;
            }
            unset($row);
        }

        return $this->respond([
            'draw'            => $draw,
            'recordsTotal'    => $totalCount,
            'recordsFiltered' => $filteredCount,
            'data'            => $rows,
        ]);
    }

    protected function fetchSupplierSnapshot(int $idProveedor): array
    {
        $defaults = [
            'nombre'            => '',
            'taxID'             => null,
            'contacto'          => null,
            'email'             => null,
            'telefono'          => null,
            'monedaDefault'     => 'MXN',
            'diasCredito'       => 0,
            'tiempoEntregaDias' => 0,
            'formaPago'         => null,
            'metodoPago'        => null,
            'usoCFDI'           => null,
        ];

        if ($idProveedor <= 0 || !$this->db->tableExists('proveedores')) {
            return $defaults;
        }

        $p = $this->db->table('proveedores')->where('id', $idProveedor)->get()->getRowArray();
        if (!$p) {
            return $defaults;
        }

        $nombre   = trim((string) ($p['nombreComercial'] ?: ($p['razonSocial'] ?: (($p['firstname'] ?? '') . ' ' . ($p['lastname'] ?? '')))));
        $contacto = trim((string) (($p['firstname'] ?? '') . ' ' . ($p['lastname'] ?? '')));

        return [
            'nombre'            => $nombre,
            'taxID'             => $p['taxID'] ?: null,
            'contacto'          => $contacto ?: null,
            'email'             => $p['email'] ?: null,
            'telefono'          => $p['telefono'] ?: null,
            'monedaDefault'     => $p['monedaDefault'] ?: 'MXN',
            'diasCredito'       => (int) ($p['diasCredito'] ?? 0),
            'tiempoEntregaDias' => (int) ($p['tiempoEntregaDias'] ?? 0),
            'formaPago'         => ($p['formaPago'] && $p['formaPago'] !== '0') ? $p['formaPago'] : null,
            'metodoPago'        => ($p['metodoPago'] && $p['metodoPago'] !== '0') ? $p['metodoPago'] : null,
            'usoCFDI'           => ($p['usoCFDI'] && $p['usoCFDI'] !== '0') ? $p['usoCFDI'] : null,
        ];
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