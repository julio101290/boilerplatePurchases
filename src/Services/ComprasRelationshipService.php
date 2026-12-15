<?php

namespace julio101290\boilerplatepurchases\Services;

use CodeIgniter\Database\BaseConnection;
use julio101290\boilerplatepurchases\Models\ComprasRelacionesModel;
use julio101290\boilerplatepurchases\Models\CotizacionesCompraDetModel;
use julio101290\boilerplatepurchases\Models\CotizacionesCompraModel;
use julio101290\boilerplatepurchases\Models\OrdenesCompraDetModel;
use julio101290\boilerplatepurchases\Models\OrdenesCompraModel;
use julio101290\boilerplatepurchases\Models\RequisicionesCompraDetModel;
use julio101290\boilerplatepurchases\Models\RequisicionesCompraModel;

class ComprasRelationshipService
{
    protected BaseConnection $db;
    protected ComprasRelacionesModel $relacionesModel;
    protected RequisicionesCompraModel $reqModel;
    protected RequisicionesCompraDetModel $reqDetModel;
    protected CotizacionesCompraModel $cotModel;
    protected CotizacionesCompraDetModel $cotDetModel;
    protected OrdenesCompraModel $ocModel;
    protected OrdenesCompraDetModel $ocDetModel;

    public function __construct()
    {
        $this->db              = \Config\Database::connect();
        $this->relacionesModel = new ComprasRelacionesModel();
        $this->reqModel        = new RequisicionesCompraModel();
        $this->reqDetModel     = new RequisicionesCompraDetModel();
        $this->cotModel        = new CotizacionesCompraModel();
        $this->cotDetModel     = new CotizacionesCompraDetModel();
        $this->ocModel         = new OrdenesCompraModel();
        $this->ocDetModel      = new OrdenesCompraDetModel();
    }

    /**
     * Sincroniza los vínculos de un documento destino (cotizacion | orden) a partir de sus líneas guardadas
     * y recalcula saldos/estatus de todos los documentos origen afectados.
     */
    public function syncDocumentRelations(
        string $destinoTipo,
        int $destinoId,
        int $idEmpresa,
        array $savedLines,
        ?int $userId = null
    ): void {
        // 1. Capturar orígenes anteriores para recalcularlos si alguno fue desvinculado
        $previousRelations = $this->relacionesModel->getByDestino($destinoTipo, $destinoId);
        $affectedOrigins   = [];

        foreach ($previousRelations as $rel) {
            $affectedOrigins[$rel['origenTipo'] . ':' . $rel['origenId']] = [
                'tipo' => $rel['origenTipo'],
                'id'   => (int) $rel['origenId'],
            ];
        }

        // 2. Limpiar vínculos previos de este documento destino
        $this->relacionesModel
            ->where('destinoTipo', $destinoTipo)
            ->where('destinoId', $destinoId)
            ->delete();

        // 3. Registrar vínculos actuales por cada línea con documento base
        $qtyField = $destinoTipo === 'cotizacion' ? 'cantidadCotizada' : 'cantidadOrdenada';

        foreach ($savedLines as $line) {
            $baseType   = trim((string) ($line['baseType'] ?? ''));
            $baseId     = (int) ($line['baseId'] ?? 0);
            $baseLineId = !empty($line['baseLineId']) ? (int) $line['baseLineId'] : null;

            if ($baseType === '' || $baseId <= 0) {
                continue;
            }

            $qty   = (float) ($line[$qtyField] ?? 0);
            $monto = (float) ($line['total'] ?? 0);

            $tipoRelacion = $this->detectRelationType($baseType, $baseLineId, $qty);

            $this->relacionesModel->insert([
                'idEmpresa'         => $idEmpresa,
                'origenTipo'        => $baseType,
                'origenId'          => $baseId,
                'origenLineaId'     => $baseLineId,
                'destinoTipo'       => $destinoTipo,
                'destinoId'         => $destinoId,
                'destinoLineaId'    => !empty($line['id']) ? (int) $line['id'] : null,
                'cantidadVinculada' => $qty,
                'montoVinculado'    => $monto,
                'tipoRelacion'      => $tipoRelacion,
                'estatus'           => 'activa',
                'idUsuarioCreo'     => $userId,
            ]);

            $affectedOrigins[$baseType . ':' . $baseId] = [
                'tipo' => $baseType,
                'id'   => $baseId,
            ];
        }

        // 4. Recalcular cantidades y estatus en todos los documentos origen impactados
        foreach ($affectedOrigins as $origin) {
            $this->recalculateSourceDocument($origin['tipo'], $origin['id']);
        }
    }

    /**
     * Cancela/libera las relaciones de un documento (al eliminar o cancelar) y devuelve saldos a los orígenes.
     */
    public function releaseRelationsForDocument(string $destinoTipo, int $destinoId): void
    {
        $relations       = $this->relacionesModel->getByDestino($destinoTipo, $destinoId);
        $affectedOrigins = [];

        foreach ($relations as $rel) {
            $affectedOrigins[$rel['origenTipo'] . ':' . $rel['origenId']] = [
                'tipo' => $rel['origenTipo'],
                'id'   => (int) $rel['origenId'],
            ];
        }

        $this->relacionesModel
            ->where('destinoTipo', $destinoTipo)
            ->where('destinoId', $destinoId)
            ->set(['estatus' => 'cancelada'])
            ->update();

        foreach ($affectedOrigins as $origin) {
            $this->recalculateSourceDocument($origin['tipo'], $origin['id']);
        }
    }

    /**
     * Recalcula cantidades cotizadas/ordenadas/pendientes y estatus en Requisición o Cotización base.
     */
    public function recalculateSourceDocument(string $docType, int $docId): void
    {
        if ($docType === 'requisicion') {
            $this->recalculateRequisicion($docId);
        } elseif ($docType === 'cotizacion') {
            $this->recalculateCotizacion($docId);
        }
    }

    protected function recalculateRequisicion(int $idRequisicion): void
    {
        $req = $this->reqModel->find($idRequisicion);
        if (!$req || in_array($req['estatus'], ['cancelada', 'rechazada'], true)) {
            return;
        }

        $lines = $this->reqDetModel->getByRequisicion($idRequisicion);
        if (empty($lines)) {
            return;
        }

        $allClosed    = true;
        $anyOrdered   = false;
        $anyQuoted    = false;

        foreach ($lines as $line) {
            $lineId   = (int) $line['id'];
            $qtySolic = (float) $line['cantidadSolicitada'];

            // Sumar cantidad cotizada activa ligada a esta línea
            $rowCot = $this->db->table('compras_relaciones r')
                ->selectSum('r.cantidadVinculada', 'totalQty')
                ->join('cotizaciones_compra c', 'c.id = r.destinoId AND c.deleted_at IS NULL')
                ->where('r.origenTipo', 'requisicion')
                ->where('r.origenId', $idRequisicion)
                ->where('r.origenLineaId', $lineId)
                ->where('r.destinoTipo', 'cotizacion')
                ->where('r.estatus', 'activa')
                ->whereNotIn('c.estatus', ['cancelada', 'rechazada'])
                ->get()
                ->getRowArray();

            // Sumar cantidad ordenada directa desde requisición
            $rowOcDirect = $this->db->table('compras_relaciones r')
                ->selectSum('r.cantidadVinculada', 'totalQty')
                ->join('ordenes_compra o', 'o.id = r.destinoId AND o.deleted_at IS NULL')
                ->where('r.origenTipo', 'requisicion')
                ->where('r.origenId', $idRequisicion)
                ->where('r.origenLineaId', $lineId)
                ->where('r.destinoTipo', 'orden')
                ->where('r.estatus', 'activa')
                ->whereNotIn('o.estatus', ['cancelada'])
                ->get()
                ->getRowArray();

            // Sumar cantidad ordenada indirectamente a través de cotizaciones ligadas a esta línea
            $rowOcIndirect = $this->db->table('compras_relaciones r1')
                ->selectSum('r2.cantidadVinculada', 'totalQty')
                ->join('compras_relaciones r2', 'r2.origenTipo = "cotizacion" AND r2.origenId = r1.destinoId AND r2.origenLineaId = r1.destinoLineaId AND r2.destinoTipo = "orden" AND r2.estatus = "activa"')
                ->join('ordenes_compra o', 'o.id = r2.destinoId AND o.deleted_at IS NULL')
                ->where('r1.origenTipo', 'requisicion')
                ->where('r1.origenId', $idRequisicion)
                ->where('r1.origenLineaId', $lineId)
                ->where('r1.destinoTipo', 'cotizacion')
                ->where('r1.estatus', 'activa')
                ->whereNotIn('o.estatus', ['cancelada'])
                ->get()
                ->getRowArray();

            $qtyCot = (float) ($rowCot['totalQty'] ?? 0);
            $qtyOrd = (float) ($rowOcDirect['totalQty'] ?? 0) + (float) ($rowOcIndirect['totalQty'] ?? 0);
            $qtyPen = max(0, $qtySolic - $qtyOrd);

            if ($qtyCot > 0) {
                $anyQuoted = true;
            }
            if ($qtyOrd > 0) {
                $anyOrdered = true;
            }

            if ($qtyPen <= 0.0001 && $qtySolic > 0) {
                $lineStatus = 'cerrada';
            } elseif ($qtyOrd > 0) {
                $lineStatus = 'parcial';
                $allClosed  = false;
            } else {
                $lineStatus = 'abierta';
                $allClosed  = false;
            }

            $this->reqDetModel->update($lineId, [
                'cantidadCotizada'  => $qtyCot,
                'cantidadOrdenada'  => $qtyOrd,
                'cantidadPendiente' => $qtyPen,
                'estatusLinea'      => $lineStatus,
            ]);
        }

        // Actualizar estatus del encabezado de la Requisición
        $newStatus = $req['estatus'];
        if ($allClosed && $anyOrdered) {
            $newStatus = 'ordenada';
        } elseif ($anyOrdered) {
            $newStatus = 'parcialmente_ordenada';
        } elseif ($anyQuoted && in_array($req['estatus'], ['aprobada', 'borrador', 'en_cotizacion', 'parcialmente_ordenada', 'ordenada'], true)) {
            $newStatus = 'en_cotizacion';
        } elseif (in_array($req['estatus'], ['en_cotizacion', 'parcialmente_ordenada', 'ordenada'], true)) {
            $newStatus = $req['estatusAprobacion'] === 'aprobada' ? 'aprobada' : 'borrador';
        }

        if ($newStatus !== $req['estatus']) {
            $this->reqModel->update($idRequisicion, ['estatus' => $newStatus]);
        }
    }

    protected function recalculateCotizacion(int $idCotizacion): void
    {
        $cot = $this->cotModel->find($idCotizacion);
        if (!$cot || in_array($cot['estatus'], ['cancelada', 'rechazada'], true)) {
            return;
        }

        $lines = $this->cotDetModel->getByCotizacion($idCotizacion);
        if (empty($lines)) {
            return;
        }

        $allClosed  = true;
        $anyOrdered = false;
        $reqIds     = [];

        foreach ($lines as $line) {
            $lineId = (int) $line['id'];
            $qtyCot = (float) $line['cantidadCotizada'];

            if (($line['baseType'] ?? '') === 'requisicion' && !empty($line['baseId'])) {
                $reqIds[(int) $line['baseId']] = true;
            }

            $rowOc = $this->db->table('compras_relaciones r')
                ->selectSum('r.cantidadVinculada', 'totalQty')
                ->join('ordenes_compra o', 'o.id = r.destinoId AND o.deleted_at IS NULL')
                ->where('r.origenTipo', 'cotizacion')
                ->where('r.origenId', $idCotizacion)
                ->where('r.origenLineaId', $lineId)
                ->where('r.destinoTipo', 'orden')
                ->where('r.estatus', 'activa')
                ->whereNotIn('o.estatus', ['cancelada'])
                ->get()
                ->getRowArray();

            $qtyOrd = (float) ($rowOc['totalQty'] ?? 0);
            $qtyPen = max(0, $qtyCot - $qtyOrd);

            if ($qtyOrd > 0) {
                $anyOrdered = true;
            }

            if ($qtyPen <= 0.0001 && $qtyCot > 0) {
                $lineStatus = 'cerrada';
            } elseif ($qtyOrd > 0) {
                $lineStatus = 'parcial';
                $allClosed  = false;
            } else {
                $lineStatus = 'abierta';
                $allClosed  = false;
            }

            $this->cotDetModel->update($lineId, [
                'cantidadOrdenada'  => $qtyOrd,
                'cantidadPendiente' => $qtyPen,
                'estatusLinea'      => $lineStatus,
            ]);
        }

        $newStatus = $cot['estatus'];
        if ($allClosed && $anyOrdered) {
            $newStatus = 'ordenada';
        } elseif ($anyOrdered) {
            $newStatus = 'parcialmente_ordenada';
        } elseif (in_array($cot['estatus'], ['parcialmente_ordenada', 'ordenada'], true)) {
            $newStatus = !empty($cot['esGanadora']) ? 'ganadora' : 'recibida';
        }

        if ($newStatus !== $cot['estatus']) {
            $this->cotModel->update($idCotizacion, ['estatus' => $newStatus]);
        }

        // Propagar actualización hacia las Requisiciones padre (flujo indirecto Req -> Cot -> OC)
        foreach (array_keys($reqIds) as $reqId) {
            $this->recalculateRequisicion((int) $reqId);
        }
    }

    protected function detectRelationType(string $baseType, ?int $baseLineId, float $qty): string
    {
        if (!$baseLineId) {
            return 'referencia';
        }

        if ($baseType === 'requisicion') {
            $line = $this->reqDetModel->find($baseLineId);
            if ($line) {
                $orig = (float) $line['cantidadSolicitada'];
                return ($qty >= ($orig - 0.0001)) ? 'copia_total' : 'copia_parcial';
            }
        } elseif ($baseType === 'cotizacion') {
            $line = $this->cotDetModel->find($baseLineId);
            if ($line) {
                $orig = (float) $line['cantidadCotizada'];
                return ($qty >= ($orig - 0.0001)) ? 'copia_total' : 'copia_parcial';
            }
        }

        return 'copia_parcial';
    }

    /**
     * Construye el grafo completo del Mapa de Relaciones partiendo desde cualquier nodo
     * (requisicion | cotizacion | orden) hacia atrás (orígenes) y hacia adelante (destinos).
     */
    public function buildRelationshipMap(string $rootType, int $rootId, array $allowedEmpresas = []): array
    {
        $rootKey = $rootType . ':' . $rootId;
        $visited = [];
        $queue   = [['tipo' => $rootType, 'id' => $rootId]];
        $edges   = [];
        $nodes   = [];

        while (!empty($queue)) {
            $curr = array_shift($queue);
            $key  = $curr['tipo'] . ':' . $curr['id'];

            if (isset($visited[$key])) {
                continue;
            }
            $visited[$key] = true;

            $meta = $this->fetchDocumentSummary($curr['tipo'], (int) $curr['id'], $allowedEmpresas);
            if (!$meta) {
                continue;
            }

            $meta['isCurrent'] = ($key === $rootKey);
            $meta['nodeKey']   = $key;
            $nodes[$key]       = $meta;

            // Relaciones salientes (este documento es origen)
            $outgoing = $this->relacionesModel->getByOrigen($curr['tipo'], (int) $curr['id']);
            foreach ($outgoing as $rel) {
                $destKey = $rel['destinoTipo'] . ':' . $rel['destinoId'];
                $edgeKey = $key . '->' . $destKey;

                if (!isset($edges[$edgeKey])) {
                    $edges[$edgeKey] = [
                        'from'              => $key,
                        'to'                => $destKey,
                        'origenTipo'        => $rel['origenTipo'],
                        'origenId'          => (int) $rel['origenId'],
                        'destinoTipo'       => $rel['destinoTipo'],
                        'destinoId'         => (int) $rel['destinoId'],
                        'cantidadVinculada' => 0.0,
                        'montoVinculado'    => 0.0,
                        'lineasVinculadas'  => 0,
                        'tipoRelacion'      => $rel['tipoRelacion'],
                    ];
                }

                $edges[$edgeKey]['cantidadVinculada'] += (float) $rel['cantidadVinculada'];
                $edges[$edgeKey]['montoVinculado']    += (float) $rel['montoVinculado'];
                $edges[$edgeKey]['lineasVinculadas']++;

                if ($rel['tipoRelacion'] === 'copia_parcial') {
                    $edges[$edgeKey]['tipoRelacion'] = 'copia_parcial';
                }

                if (!isset($visited[$destKey])) {
                    $queue[] = ['tipo' => $rel['destinoTipo'], 'id' => (int) $rel['destinoId']];
                }
            }

            // Relaciones entrantes (este documento es destino)
            $incoming = $this->relacionesModel->getByDestino($curr['tipo'], (int) $curr['id']);
            foreach ($incoming as $rel) {
                $origKey = $rel['origenTipo'] . ':' . $rel['origenId'];
                $edgeKey = $origKey . '->' . $key;

                if (!isset($edges[$edgeKey])) {
                    $edges[$edgeKey] = [
                        'from'              => $origKey,
                        'to'                => $key,
                        'origenTipo'        => $rel['origenTipo'],
                        'origenId'          => (int) $rel['origenId'],
                        'destinoTipo'       => $rel['destinoTipo'],
                        'destinoId'         => (int) $rel['destinoId'],
                        'cantidadVinculada' => 0.0,
                        'montoVinculado'    => 0.0,
                        'lineasVinculadas'  => 0,
                        'tipoRelacion'      => $rel['tipoRelacion'],
                    ];
                }

                if (!isset($visited[$origKey])) {
                    $queue[] = ['tipo' => $rel['origenTipo'], 'id' => (int) $rel['origenId']];
                }
            }
        }

        // Agrupar nodos por nivel visual del flujo (1: Requisición, 2: Cotización, 3: Orden)
        $stages = [
            'requisicion' => [],
            'cotizacion'  => [],
            'orden'       => [],
        ];

        foreach ($nodes as $node) {
            $type = $node['tipo'];
            if (isset($stages[$type])) {
                $stages[$type][] = $node;
            }
        }

        // Filtrar aristas cuyos ambos extremos existan
        $validEdges = array_values(array_filter($edges, static function (array $e) use ($nodes): bool {
            return isset($nodes[$e['from']], $nodes[$e['to']]);
        }));

        return [
            'root'   => $rootKey,
            'nodes'  => array_values($nodes),
            'stages' => $stages,
            'edges'  => $validEdges,
        ];
    }

    /**
     * Obtiene tarjeta resumen normalizada de cualquier documento del flujo.
     */
    public function fetchDocumentSummary(string $tipo, int $id, array $allowedEmpresas = []): ?array
    {
        if ($tipo === 'requisicion') {
            $builder = $this->db->table('requisiciones_compra a')
                ->select("a.id, a.idEmpresa, a.codigo, a.fechaDocumento, a.totalEstimado AS total, a.moneda, a.estatus, a.nombreSolicitante AS titular, a.prioridad, a.departamento")
                ->where('a.id', $id)
                ->where('a.deleted_at', null);

            if (!empty($allowedEmpresas)) {
                $builder->whereIn('a.idEmpresa', $allowedEmpresas);
            }

            $row = $builder->get()->getRowArray();
            if (!$row) {
                return null;
            }

            return [
                'tipo'       => 'requisicion',
                'tipoLabel'  => lang('compras.map.docTypes.requisicion'),
                'level'      => 1,
                'id'         => (int) $row['id'],
                'codigo'     => $row['codigo'] ?: ('REQ-' . $row['id']),
                'fecha'      => $row['fechaDocumento'],
                'titular'    => $row['titular'] ?: ($row['departamento'] ?: '—'),
                'moneda'     => $row['moneda'] ?: 'MXN',
                'total'      => (float) $row['total'],
                'estatus'    => $row['estatus'],
                'estatusTxt' => lang('compras.status.' . $row['estatus']),
                'badgeClass' => $this->resolveStatusBadge($row['estatus']),
                'icon'       => 'fas fa-clipboard-list',
                'url'        => base_url('admin/requisiciones-compra') . '?open=' . $row['id'],
            ];
        }

        if ($tipo === 'cotizacion') {
            $builder = $this->db->table('cotizaciones_compra a')
                ->select("a.id, a.idEmpresa, a.codigo, a.fechaDocumento, a.total, a.moneda, a.estatus, a.esGanadora, COALESCE(NULLIF(a.nombreProveedor, ''), NULLIF(p.nombreComercial, ''), p.razonSocial, '') AS titular")
                ->join('proveedores p', 'a.idProveedor = p.id', 'left')
                ->where('a.id', $id)
                ->where('a.deleted_at', null);

            if (!empty($allowedEmpresas)) {
                $builder->whereIn('a.idEmpresa', $allowedEmpresas);
            }

            $row = $builder->get()->getRowArray();
            if (!$row) {
                return null;
            }

            return [
                'tipo'       => 'cotizacion',
                'tipoLabel'  => lang('compras.map.docTypes.cotizacion'),
                'level'      => 2,
                'id'         => (int) $row['id'],
                'codigo'     => $row['codigo'] ?: ('COT-' . $row['id']),
                'fecha'      => $row['fechaDocumento'],
                'titular'    => $row['titular'] ?: '—',
                'moneda'     => $row['moneda'] ?: 'MXN',
                'total'      => (float) $row['total'],
                'estatus'    => $row['estatus'],
                'estatusTxt' => lang('compras.status.' . $row['estatus']),
                'esGanadora' => !empty($row['esGanadora']),
                'badgeClass' => $this->resolveStatusBadge($row['estatus']),
                'icon'       => 'fas fa-file-signature',
                'url'        => base_url('admin/cotizaciones-compra') . '?open=' . $row['id'],
            ];
        }

        if ($tipo === 'orden') {
            $builder = $this->db->table('ordenes_compra a')
                ->select("a.id, a.idEmpresa, a.codigo, a.fechaDocumento, a.total, a.moneda, a.estatus, COALESCE(NULLIF(a.nombreProveedor, ''), NULLIF(p.nombreComercial, ''), p.razonSocial, '') AS titular")
                ->join('proveedores p', 'a.idProveedor = p.id', 'left')
                ->where('a.id', $id)
                ->where('a.deleted_at', null);

            if (!empty($allowedEmpresas)) {
                $builder->whereIn('a.idEmpresa', $allowedEmpresas);
            }

            $row = $builder->get()->getRowArray();
            if (!$row) {
                return null;
            }

            return [
                'tipo'       => 'orden',
                'tipoLabel'  => lang('compras.map.docTypes.orden'),
                'level'      => 3,
                'id'         => (int) $row['id'],
                'codigo'     => $row['codigo'] ?: ('OC-' . $row['id']),
                'fecha'      => $row['fechaDocumento'],
                'titular'    => $row['titular'] ?: '—',
                'moneda'     => $row['moneda'] ?: 'MXN',
                'total'      => (float) $row['total'],
                'estatus'    => $row['estatus'],
                'estatusTxt' => lang('compras.status.' . $row['estatus']),
                'badgeClass' => $this->resolveStatusBadge($row['estatus']),
                'icon'       => 'fas fa-file-invoice-dollar',
                'url'        => base_url('admin/ordenes-compra') . '?open=' . $row['id'],
            ];
        }

        return null;
    }

    protected function resolveStatusBadge(string $status): string
    {
        return match ($status) {
            'aprobada', 'ganadora', 'confirmada', 'ordenada', 'recibida', 'facturada' => 'badge-success',
            'pendiente_aprobacion', 'en_evaluacion', 'parcialmente_ordenada', 'parcialmente_recibida' => 'badge-warning',
            'en_cotizacion', 'enviada', 'recibida', 'enviada_proveedor' => 'badge-info',
            'rechazada', 'cancelada', 'vencida' => 'badge-danger',
            'cerrada' => 'badge-dark',
            default   => 'badge-secondary',
        };
    }
}