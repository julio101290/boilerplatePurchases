<?php

namespace julio101290\boilerplatepurchases\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use julio101290\boilerplatepurchases\Models\ComprasRelacionesModel;
use julio101290\boilerplatepurchases\Models\CotizacionesCompraDetModel;
use julio101290\boilerplatepurchases\Models\OrdenesCompraDetModel;
use julio101290\boilerplatepurchases\Models\OrdenesCompraModel;
use julio101290\boilerplatepurchases\Models\RequisicionesCompraDetModel;
use julio101290\boilerplatepurchases\Services\ComprasAuditService;
use julio101290\boilerplatepurchases\Services\ComprasRelationshipService;

class OrdenesCompraController extends BaseController
{
    use ResponseTrait;

    protected OrdenesCompraModel $ocModel;
    protected OrdenesCompraDetModel $ocDetModel;
    protected RequisicionesCompraDetModel $reqDetModel;
    protected CotizacionesCompraDetModel $cotDetModel;
    protected ComprasRelacionesModel $relacionesModel;
    protected ComprasAuditService $audit;
    protected ComprasRelationshipService $relationships;
    protected $db;

    public function __construct()
    {
        $this->ocModel         = new OrdenesCompraModel();
        $this->ocDetModel      = new OrdenesCompraDetModel();
        $this->reqDetModel     = new RequisicionesCompraDetModel();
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
            'title'    => lang('compras.ordenes.title'),
            'subtitle' => lang('compras.ordenes.subtitle'),
            'empresas' => $empresas,
            'fecha'    => date('Y-m-d'),
            'usuario'  => $this->getCurrentUserInfo(),
            'permisos' => [
                'ver'        => $this->can('ordenes-compra-permission'),
                'crear'      => $this->can('ordenes-compra-create'),
                'actualizar' => $this->can('ordenes-compra-update'),
                'borrar'     => $this->can('ordenes-compra-delete'),
                'aprobar'    => $this->can('ordenes-compra-approve'),
                'log'        => $this->can('ordenes-compra-log'),
                'mapa'       => $this->can('compras-mapa-relaciones'),
            ],
        ];

        return view('julio101290\boilerplatepurchases\Views\ordenes\index', $data);
    }

    /**
     * Consulta ficha completa (encabezado + partidas) para editar o visualizar.
     */
    public function getOrden()
    {
        $id = (int) $this->request->getPost('idOrdenCompra');
        if ($id <= 0) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->ocModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $lineas = $this->ocDetModel->getByOrden($id);

        // Enriquecer código de documento base (Requisición o Cotización) por línea
        $reqIds = [];
        $cotIds = [];
        foreach ($lineas as $ln) {
            if (($ln['baseType'] ?? '') === 'requisicion' && !empty($ln['baseId'])) {
                $reqIds[(int) $ln['baseId']] = true;
            } elseif (($ln['baseType'] ?? '') === 'cotizacion' && !empty($ln['baseId'])) {
                $cotIds[(int) $ln['baseId']] = true;
            }
        }

        $reqCodes = [];
        if (!empty($reqIds)) {
            $rows = $this->db->table('requisiciones_compra')->select('id, codigo')->whereIn('id', array_keys($reqIds))->get()->getResultArray();
            foreach ($rows as $r) {
                $reqCodes[(int) $r['id']] = $r['codigo'] ?: ('REQ-' . $r['id']);
            }
        }

        $cotCodes = [];
        if (!empty($cotIds)) {
            $rows = $this->db->table('cotizaciones_compra')->select('id, codigo')->whereIn('id', array_keys($cotIds))->get()->getResultArray();
            foreach ($rows as $r) {
                $cotCodes[(int) $r['id']] = $r['codigo'] ?: ('COT-' . $r['id']);
            }
        }

        foreach ($lineas as &$ln) {
            $bType = $ln['baseType'] ?? '';
            $bId   = (int) ($ln['baseId'] ?? 0);
            if ($bType === 'requisicion' && $bId > 0) {
                $ln['baseCodigo'] = $reqCodes[$bId] ?? ('REQ-' . $bId);
            } elseif ($bType === 'cotizacion' && $bId > 0) {
                $ln['baseCodigo'] = $cotCodes[$bId] ?? ('COT-' . $bId);
            } else {
                $ln['baseCodigo'] = '';
            }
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
     * Crear o actualizar Orden de Compra (maestro-detalle en transacción + validación de saldos + Mapa de Relaciones).
     */
    public function save()
    {
        $post = $this->request->getPost();
        $id   = (int) ($post['idOrdenCompra'] ?? 0);

        if ($id === 0 && !$this->can('ordenes-compra-create')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }
        if ($id > 0 && !$this->can('ordenes-compra-update')) {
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
        $prevQtyById  = [];

        if ($id > 0) {
            $beforeHeader = $this->ocModel->find($id);
            if (!$beforeHeader || !in_array((int) $beforeHeader['idEmpresa'], $empresasIds, true)) {
                return $this->failNotFound(lang('compras.msg.msg_get_fail'));
            }
            if (in_array($beforeHeader['estatus'], ['recibida', 'facturada', 'cerrada', 'cancelada'], true)) {
                return $this->failValidationErrors(lang('compras.msg.msg_cannot_edit_status'));
            }
            $beforeLines = $this->ocDetModel->getByOrden($id);
            foreach ($beforeLines as $bl) {
                $prevQtyById[(int) $bl['id']] = (float) $bl['cantidadOrdenada'];
            }
        }

        $provData = $this->fetchSupplierSnapshot($idProveedor);

        $descGeneralPorc = max(0.0, min(100.0, (float) ($post['descuentoGeneralPorc'] ?? 0)));
        $gastosEnvio     = max(0.0, (float) ($post['gastosEnvio'] ?? 0));
        $otrosGastos     = max(0.0, (float) ($post['otrosGastos'] ?? 0));
        $anticipoMonto   = max(0.0, (float) ($post['anticipoMonto'] ?? 0));

        $cleanLines      = [];
        $subtotalSum     = 0.0;
        $descuentoLineas = 0.0;
        $ivaSum          = 0.0;
        $retIvaSum       = 0.0;
        $retIsrSum       = 0.0;
        $iepsSum         = 0.0;
        $lineNumber      = 1;

        foreach ($lines as $item) {
            $desc = trim((string) ($item['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }

            $lineId     = !empty($item['id']) ? (int) $item['id'] : 0;
            $baseType   = !empty($item['baseType']) ? trim((string) $item['baseType']) : null;
            $baseId     = !empty($item['baseId']) ? (int) $item['baseId'] : null;
            $baseLineId = !empty($item['baseLineId']) ? (int) $item['baseLineId'] : null;

            $qty        = max(0.0001, (float) ($item['cantidadOrdenada'] ?? 1));
            $price      = max(0.0, (float) ($item['precioUnitario'] ?? 0));
            $discPct    = max(0.0, min(100.0, (float) ($item['porcentajeDescuento'] ?? 0)));
            $ivaPct     = max(0.0, min(100.0, (float) ($item['porcentajeIVA'] ?? 16)));
            $retIvaPct  = max(0.0, min(100.0, (float) ($item['porcentajeRetIVA'] ?? 0)));
            $retIsrPct  = max(0.0, min(100.0, (float) ($item['porcentajeRetISR'] ?? 0)));
            $iepsPct    = max(0.0, min(100.0, (float) ($item['porcentajeIEPS'] ?? 0)));

            // Validar que no exceda el saldo pendiente de la línea origen (sumando lo que ya ocupaba esta misma línea si se edita)
            if ($baseType && $baseLineId) {
                $prevOwnQty = $prevQtyById[$lineId] ?? 0.0;
                $maxAllowed = $this->getAvailableBaseLineQty($baseType, $baseLineId) + $prevOwnQty;
                if ($qty > ($maxAllowed + 0.0001)) {
                    return $this->failValidationErrors(
                        sprintf('%s (Partida #%d: máximo disponible %.4f)', lang('compras.msg.msg_qty_exceeds'), $lineNumber, $maxAllowed)
                    );
                }
            }

            $bruto      = $qty * $price;
            $impDesc    = round($bruto * ($discPct / 100), 4);
            $subLinea   = round($bruto - $impDesc, 4);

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
                'id'                  => $lineId,
                'numeroLinea'         => $lineNumber++,
                'baseType'            => $baseType,
                'baseId'              => $baseId,
                'baseLineId'          => $baseLineId,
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
                'cantidadOrdenada'    => $qty,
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
                'fechaEntregaLinea'   => !empty($item['fechaEntregaLinea']) ? $item['fechaEntregaLinea'] : (!empty($post['fechaEntregaRequerida']) ? $post['fechaEntregaRequerida'] : null),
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
        $totalFinal       = round($subtotalNeto + $iepsSum + $ivaSum - $retIvaSum - $retIsrSum + $gastosEnvio + $otrosGastos, 4);
        $saldoPendiente   = max(0.0, round($totalFinal - $anticipoMonto, 4));

        $accionGuardar = trim((string) ($post['accionGuardar'] ?? 'borrador'));
        $estatus       = $beforeHeader['estatus'] ?? 'borrador';
        if ($accionGuardar === 'enviar_aprobacion' && in_array($estatus, ['borrador'], true)) {
            $estatus = 'pendiente_aprobacion';
        } elseif ($id === 0) {
            $estatus = ($accionGuardar === 'enviar_aprobacion') ? 'pendiente_aprobacion' : 'borrador';
        }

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
            'fechaEntregaRequerida'  => !empty($post['fechaEntregaRequerida']) ? $post['fechaEntregaRequerida'] : null,
            'fechaVencimiento'       => !empty($post['fechaVencimiento']) ? $post['fechaVencimiento'] : null,
            'idComprador'            => !empty($post['idComprador']) ? (int) $post['idComprador'] : $userInfo['id'],
            'idSolicitante'          => !empty($post['idSolicitante']) ? (int) $post['idSolicitante'] : null,
            'departamento'           => trim((string) ($post['departamento'] ?? '')) ?: null,
            'centroCosto'            => trim((string) ($post['centroCosto'] ?? '')) ?: null,
            'proyectoObra'           => trim((string) ($post['proyectoObra'] ?? '')) ?: null,
            'prioridad'              => in_array(($post['prioridad'] ?? 'normal'), ['baja', 'normal', 'alta', 'urgente'], true) ? $post['prioridad'] : 'normal',
            'tipoCompra'             => in_array(($post['tipoCompra'] ?? 'articulos'), ['articulos', 'servicios', 'activos', 'obra', 'mixto'], true) ? $post['tipoCompra'] : 'articulos',
            'moneda'                 => strtoupper(trim((string) ($post['moneda'] ?? $provData['monedaDefault']))) ?: 'MXN',
            'tipoCambio'             => max(0.000001, (float) ($post['tipoCambio'] ?? 1)),
            'condicionesPago'        => trim((string) ($post['condicionesPago'] ?? '')) ?: null,
            'diasCredito'            => max(0, (int) ($post['diasCredito'] ?? $provData['diasCredito'])),
            'formaPago'              => trim((string) ($post['formaPago'] ?? '')) ?: $provData['formaPago'],
            'metodoPago'             => trim((string) ($post['metodoPago'] ?? '')) ?: $provData['metodoPago'],
            'usoCFDI'                => trim((string) ($post['usoCFDI'] ?? '')) ?: $provData['usoCFDI'],
            'regimenFiscalProveedor' => trim((string) ($post['regimenFiscalProveedor'] ?? '')) ?: $provData['regimenFiscal'],
            'incoterm'               => trim((string) ($post['incoterm'] ?? '')) ?: null,
            'direccionEntrega'       => trim((string) ($post['direccionEntrega'] ?? '')) ?: null,
            'contactoEntrega'        => trim((string) ($post['contactoEntrega'] ?? '')) ?: null,
            'telefonoEntrega'        => trim((string) ($post['telefonoEntrega'] ?? '')) ?: null,
            'subtotal'               => round($subtotalSum, 4),
            'descuentoGeneralPorc'   => $descGeneralPorc,
            'descuentoTotal'         => $descuentoTotal,
            'impuestosTotal'         => round($ivaSum, 4),
            'retencionIVATotal'      => round($retIvaSum, 4),
            'retencionISRTotal'      => round($retIsrSum, 4),
            'iepsTotal'              => round($iepsSum, 4),
            'gastosEnvio'            => $gastosEnvio,
            'otrosGastos'            => $otrosGastos,
            'total'                  => $totalFinal,
            'anticipoMonto'          => $anticipoMonto,
            'saldoPendiente'         => $saldoPendiente,
            'estatus'                => $estatus,
            'observacionesProveedor' => trim((string) ($post['observacionesProveedor'] ?? '')) ?: null,
            'observacionesInternas'  => trim((string) ($post['observacionesInternas'] ?? '')) ?: null,
            'terminosCondiciones'    => trim((string) ($post['terminosCondiciones'] ?? '')) ?: null,
            'adjuntoUrl'             => trim((string) ($post['adjuntoUrl'] ?? '')) ?: null,
            'idUsuarioModifico'      => $userInfo['id'],
        ];

        $this->db->transBegin();

        try {
            $savedLines = [];

            if ($id === 0) {
                $serie = strtoupper(trim((string) ($post['serie'] ?? 'OC'))) ?: 'OC';
                $folio = $this->ocModel->getNextFolio($idEmpresa, $serie);

                $headerData['uuid']              = $this->generateUuidV4();
                $headerData['serie']             = $folio['serie'];
                $headerData['folio']             = $folio['folio'];
                $headerData['codigo']            = $folio['codigo'];
                $headerData['estatusAprobacion'] = 'pendiente';
                $headerData['idUsuarioCreo']     = $userInfo['id'];

                if (!$this->ocModel->insert($headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->ocModel->errors()));
                }
                $id = (int) $this->ocModel->getInsertID();

                foreach ($cleanLines as $line) {
                    unset($line['id']);
                    $line['idOrdenCompra']     = $id;
                    $line['cantidadRecibida']  = 0;
                    $line['cantidadFacturada'] = 0;
                    $line['cantidadPendiente'] = $line['cantidadOrdenada'];
                    $line['estatusLinea']      = 'abierta';
                    $this->ocDetModel->insert($line);
                    $line['id']   = (int) $this->ocDetModel->getInsertID();
                    $savedLines[] = $line;
                }

                // Sincronizar Mapa de Relaciones y recalcular saldos en Cotizaciones / Requisiciones base
                $this->relationships->syncDocumentRelations('orden', $id, $idEmpresa, $savedLines, $userInfo['id']);

                $afterHeader = $this->ocModel->find($id);

                $this->audit->record(
                    'orden',
                    $id,
                    'CREAR',
                    sprintf(
                        'Se creó la Orden de Compra %s para %s (%d partida(s)). Total: %s %s',
                        $afterHeader['codigo'],
                        $afterHeader['nombreProveedor'],
                        count($savedLines),
                        $afterHeader['moneda'],
                        number_format((float) $afterHeader['total'], 2)
                    ),
                    $this->audit->diffHeader([], $afterHeader, OrdenesCompraModel::getFieldLabels())
                );
            } else {
                if (!$this->ocModel->update($id, $headerData)) {
                    throw new \RuntimeException(implode(' | ', $this->ocModel->errors()));
                }

                $existingMap = [];
                foreach ($beforeLines as $bLine) {
                    $existingMap[(int) $bLine['id']] = $bLine;
                }

                $keptIds = [];
                foreach ($cleanLines as $line) {
                    $lineId = (int) $line['id'];
                    unset($line['id']);
                    $line['idOrdenCompra'] = $id;

                    if ($lineId > 0 && isset($existingMap[$lineId])) {
                        $prevRec                   = (float) $existingMap[$lineId]['cantidadRecibida'];
                        $line['cantidadPendiente'] = max(0, $line['cantidadOrdenada'] - $prevRec);
                        $line['estatusLinea']      = ($line['cantidadPendiente'] <= 0.0001) ? 'recibida' : ($prevRec > 0 ? 'parcial' : 'abierta');

                        $this->ocDetModel->update($lineId, $line);
                        $line['id']   = $lineId;
                        $keptIds[]    = $lineId;
                        $savedLines[] = $line;
                    } else {
                        $line['cantidadRecibida']  = 0;
                        $line['cantidadFacturada'] = 0;
                        $line['cantidadPendiente'] = $line['cantidadOrdenada'];
                        $line['estatusLinea']      = 'abierta';

                        $this->ocDetModel->insert($line);
                        $newLineId    = (int) $this->ocDetModel->getInsertID();
                        $line['id']   = $newLineId;
                        $keptIds[]    = $newLineId;
                        $savedLines[] = $line;
                    }
                }

                foreach ($existingMap as $oldId => $oldLine) {
                    if (!in_array($oldId, $keptIds, true)) {
                        if ((float) $oldLine['cantidadRecibida'] > 0) {
                            throw new \RuntimeException('No se puede eliminar la partida #' . $oldLine['numeroLinea'] . ' porque ya tiene mercancía recibida.');
                        }
                        $this->ocDetModel->delete($oldId);
                    }
                }

                $this->relationships->syncDocumentRelations('orden', $id, $idEmpresa, $savedLines, $userInfo['id']);

                $afterHeader = $this->ocModel->find($id);
                $afterLines  = $this->ocDetModel->getByOrden($id);

                $cambios = array_merge(
                    $this->audit->diffHeader($beforeHeader, $afterHeader, OrdenesCompraModel::getFieldLabels()),
                    $this->audit->diffLines($beforeLines, $afterLines, 'cantidadOrdenada', 'precioUnitario')
                );

                $this->audit->record(
                    'orden',
                    $id,
                    'ACTUALIZAR',
                    sprintf('Se actualizó la Orden de Compra %s (%d cambio(s)).', $afterHeader['codigo'], count($cambios)),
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
     * Cambio de estatus: enviar_aprobacion | aprobar | rechazar | enviada_proveedor | confirmada | cerrar | cancelar
     */
    public function changeStatus()
    {
        $id     = (int) $this->request->getPost('idOrdenCompra');
        $accion = trim((string) $this->request->getPost('accion'));
        $motivo = trim((string) $this->request->getPost('motivo'));

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $before      = $this->ocModel->find($id);

        if (!$before || !in_array((int) $before['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $userInfo = $this->getCurrentUserInfo();
        $updates  = ['idUsuarioModifico' => $userInfo['id']];
        $resumen  = '';

        switch ($accion) {
            case 'enviar_aprobacion':
                if (!$this->can('ordenes-compra-update') && !$this->can('ordenes-compra-create')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'pendiente_aprobacion';
                $updates['estatusAprobacion'] = 'pendiente';
                $resumen                      = 'Orden enviada a aprobación.';
                break;

            case 'aprobar':
                if (!$this->can('ordenes-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'aprobada';
                $updates['estatusAprobacion'] = 'aprobada';
                $updates['idAprobador']       = $userInfo['id'];
                $updates['fechaAprobacion']   = date('Y-m-d H:i:s');
                $updates['motivoRechazo']     = null;
                $resumen                      = 'Orden de Compra aprobada por ' . $userInfo['name'] . '.';
                break;

            case 'rechazar':
                if (!$this->can('ordenes-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']           = 'borrador';
                $updates['estatusAprobacion'] = 'rechazada';
                $updates['idAprobador']       = $userInfo['id'];
                $updates['fechaAprobacion']   = date('Y-m-d H:i:s');
                $updates['motivoRechazo']     = $motivo ?: 'Rechazada en aprobación';
                $resumen                      = 'Aprobación rechazada (regresa a borrador). Motivo: ' . $updates['motivoRechazo'];
                break;

            case 'enviada_proveedor':
                if (!$this->can('ordenes-compra-update') && !$this->can('ordenes-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus']             = 'enviada_proveedor';
                $updates['fechaEnvioProveedor'] = date('Y-m-d H:i:s');
                $resumen                        = 'Orden de Compra marcada como enviada al proveedor.';
                break;

            case 'confirmada':
                if (!$this->can('ordenes-compra-update') && !$this->can('ordenes-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus'] = 'confirmada';
                $resumen            = 'Orden confirmada por el proveedor.';
                break;

            case 'cerrar':
                if (!$this->can('ordenes-compra-approve')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $updates['estatus'] = 'cerrada';
                $resumen            = 'Orden de Compra cerrada manualmente.';
                break;

            case 'cancelar':
                if (!$this->can('ordenes-compra-delete')) {
                    return $this->failForbidden(lang('compras.msg.msg_no_permission'));
                }
                $children = $this->relacionesModel->getByOrigen('orden', $id);
                if (!empty($children)) {
                    return $this->fail('No se puede cancelar la Orden de Compra porque tiene documentos posteriores vinculados.', 400);
                }
                $updates['estatus']           = 'cancelada';
                $updates['motivoCancelacion'] = $motivo ?: 'Cancelada por usuario';
                $resumen                      = 'Orden de Compra cancelada. Motivo: ' . $updates['motivoCancelacion'];
                break;

            default:
                return $this->failValidationErrors('Acción no válida.');
        }

        $this->db->transBegin();
        $this->ocModel->update($id, $updates);

        if ($accion === 'cancelar') {
            $this->relationships->releaseRelationsForDocument('orden', $id);
        }

        $after   = $this->ocModel->find($id);
        $cambios = $this->audit->diffHeader($before, $after, OrdenesCompraModel::getFieldLabels());
        $this->audit->record('orden', $id, 'CAMBIO_ESTATUS', $resumen, $cambios);
        $this->db->transCommit();

        return $this->respond([
            'status'  => 'ok',
            'estatus' => $after['estatus'],
            'message' => lang('compras.msg.msg_status_updated'),
        ]);
    }

    /**
     * Eliminación lógica (soft delete) liberando saldos en Cotizaciones y Requisiciones origen.
     */
    public function delete($id = null)
    {
        if (!$this->can('ordenes-compra-delete')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->ocModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $children = $this->relacionesModel->getByOrigen('orden', $id);
        if (!empty($children)) {
            return $this->fail('No se puede eliminar la Orden de Compra porque tiene documentos posteriores vinculados.', 400);
        }

        $this->db->transBegin();
        $this->relationships->releaseRelationsForDocument('orden', $id);
        $this->ocDetModel->where('idOrdenCompra', $id)->delete();
        $this->ocModel->delete($id);
        $this->db->transCommit();

        $this->audit->record(
            'orden',
            $id,
            'ELIMINAR',
            sprintf('Se eliminó la Orden de Compra %s.', $doc['codigo'] ?: ('#' . $id)),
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
        if (!$this->can('ordenes-compra-log')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->ocModel->withDeleted()->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        $history = $this->audit->getHistory('orden', $id);

        return $this->respond([
            'documento' => [
                'id'     => (int) $doc['id'],
                'codigo' => $doc['codigo'] ?: ('OC-' . $doc['id']),
                'titulo' => lang('compras.ordenes.singular') . ' · ' . ($doc['nombreProveedor'] ?: ''),
                'tipo'   => 'orden',
            ],
            'moduleCode' => $history['moduleCode'],
            'historial'  => $history['historial'],
        ]);
    }

    /**
     * Vista imprimible de la Orden de Compra.
     */
    public function printOrder($id = null)
    {
        $id          = (int) $id;
        $empresasIds = $this->getAuthorizedEmpresaIds();
        $doc         = $this->ocModel->find($id);

        if (!$doc || !in_array((int) $doc['idEmpresa'], $empresasIds, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(lang('compras.msg.msg_get_fail'));
        }

        $empresa = $this->db->tableExists('empresas')
            ? $this->db->table('empresas')->where('id', (int) $doc['idEmpresa'])->get()->getRowArray()
            : [];

        $lineas = $this->ocDetModel->getByOrden($id);

        return view('julio101290\boilerplatepurchases\Views\ordenes\printOrden', [
            'orden'   => $doc,
            'empresa' => $empresa ?: [],
            'lineas'  => $lineas,
        ]);
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    protected function getAvailableBaseLineQty(string $baseType, int $baseLineId): float
    {
        if ($baseType === 'requisicion') {
            $ln = $this->reqDetModel->find($baseLineId);
            return $ln ? (float) $ln['cantidadPendiente'] : 0.0;
        }
        if ($baseType === 'cotizacion') {
            $ln = $this->cotDetModel->find($baseLineId);
            return $ln ? (float) $ln['cantidadPendiente'] : 0.0;
        }

        return 999999999.0;
    }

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

        $baseBuilder = $this->ocModel->mdlGetOrdenes($empresasIds);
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
                ->orLike('a.referenciaProveedor', $search)
                ->orLike('b.nombre', $search)
                ->orLike('a.nombreProveedor', $search)
                ->orLike('p.nombreComercial', $search)
                ->orLike('p.razonSocial', $search)
                ->orLike('a.taxIDProveedor', $search)
                ->orLike('a.proyectoObra', $search)
                ->orLike('a.centroCosto', $search)
            ->groupEnd();
        }

        $filteredCount = (clone $baseBuilder)->countAllResults(false);

        $orderableCols = [
            0 => 'a.id',
            1 => 'a.codigo',
            2 => 'b.nombre',
            3 => 'a.nombreProveedor',
            4 => 'a.prioridad',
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
            'nombre'        => '',
            'taxID'         => null,
            'contacto'      => null,
            'email'         => null,
            'telefono'      => null,
            'monedaDefault' => 'MXN',
            'diasCredito'   => 0,
            'formaPago'     => null,
            'metodoPago'    => null,
            'usoCFDI'       => null,
            'regimenFiscal' => null,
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
            'nombre'        => $nombre,
            'taxID'         => $p['taxID'] ?: null,
            'contacto'      => $contacto ?: null,
            'email'         => $p['email'] ?: null,
            'telefono'      => $p['telefono'] ?: null,
            'monedaDefault' => $p['monedaDefault'] ?: 'MXN',
            'diasCredito'   => (int) ($p['diasCredito'] ?? 0),
            'formaPago'     => ($p['formaPago'] && $p['formaPago'] !== '0') ? $p['formaPago'] : null,
            'metodoPago'    => ($p['metodoPago'] && $p['metodoPago'] !== '0') ? $p['metodoPago'] : null,
            'usoCFDI'       => ($p['usoCFDI'] && $p['usoCFDI'] !== '0') ? $p['usoCFDI'] : null,
            'regimenFiscal' => ($p['regimenFiscal'] && $p['regimenFiscal'] !== '0') ? $p['regimenFiscal'] : null,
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