<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class RequisicionesCompraModel extends Model
{
    protected $table            = 'requisiciones_compra';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    protected $allowedFields = [
        'uuid',
        'idEmpresa',
        'idSucursal',
        'idAlmacenDestino',
        'serie',
        'folio',
        'codigo',
        'fechaDocumento',
        'fechaNecesaria',
        'fechaVencimiento',
        'idSolicitante',
        'nombreSolicitante',
        'departamento',
        'centroCosto',
        'proyectoObra',
        'idProveedorSugerido',
        'prioridad',
        'tipoCompra',
        'moneda',
        'tipoCambio',
        'subtotalEstimado',
        'descuentoEstimado',
        'impuestosEstimado',
        'totalEstimado',
        'estatus',
        'estatusAprobacion',
        'idAprobador',
        'fechaAprobacion',
        'motivoRechazo',
        'motivoCancelacion',
        'lugarEntrega',
        'justificacion',
        'observaciones',
        'adjuntoUrl',
        'sapDocEntry',
        'sapDocNum',
        'idUsuarioCreo',
        'idUsuarioModifico',
    ];

    protected $validationRules = [
        'idEmpresa'      => 'required|integer',
        'serie'          => 'permit_empty|string|max_length[16]',
        'fechaDocumento' => 'required|valid_date[Y-m-d]',
        'prioridad'      => 'permit_empty|in_list[baja,normal,alta,urgente]',
        'tipoCompra'     => 'permit_empty|in_list[articulos,servicios,activos,obra,mixto]',
        'moneda'         => 'permit_empty|string|max_length[8]',
        'estatus'        => 'permit_empty|in_list[borrador,pendiente_aprobacion,aprobada,rechazada,en_cotizacion,parcialmente_ordenada,ordenada,cerrada,cancelada]',
    ];

    protected $skipValidation = false;

    /**
     * Query Builder base para DataTables server-side filtrado por empresas autorizadas.
     */
    public function mdlGetRequisiciones(array $empresas)
    {
        return $this->db->table('requisiciones_compra a')
            ->select("
                a.id,
                a.uuid,
                a.idEmpresa,
                b.nombre AS nombreEmpresa,
                a.idSucursal,
                a.idAlmacenDestino,
                a.serie,
                a.folio,
                a.codigo,
                a.fechaDocumento,
                a.fechaNecesaria,
                a.fechaVencimiento,
                a.idSolicitante,
                a.nombreSolicitante,
                a.departamento,
                a.centroCosto,
                a.proyectoObra,
                a.idProveedorSugerido,
                COALESCE(NULLIF(p.nombreComercial, ''), p.razonSocial, '') AS nombreProveedorSugerido,
                a.prioridad,
                a.tipoCompra,
                a.moneda,
                a.tipoCambio,
                a.subtotalEstimado,
                a.descuentoEstimado,
                a.impuestosEstimado,
                a.totalEstimado,
                a.estatus,
                a.estatusAprobacion,
                a.fechaAprobacion,
                a.created_at,
                a.updated_at,
                (SELECT COUNT(*) FROM requisiciones_compra_det d WHERE d.idRequisicion = a.id AND d.deleted_at IS NULL) AS totalPartidas
            ")
            ->join('empresas b', 'a.idEmpresa = b.id')
            ->join('proveedores p', 'a.idProveedorSugerido = p.id', 'left')
            ->whereIn('a.idEmpresa', $empresas)
            ->where('a.deleted_at', null);
    }

    /**
     * Calcula el siguiente folio consecutivo por empresa y serie.
     */
    public function getNextFolio(int $idEmpresa, string $serie = 'REQ'): array
    {
        $serie = strtoupper(trim($serie)) ?: 'REQ';
        $row   = $this->db->table($this->table)
            ->selectMax('folio')
            ->where('idEmpresa', $idEmpresa)
            ->where('serie', $serie)
            ->get()
            ->getRowArray();

        $nextFolio = ((int) ($row['folio'] ?? 0)) + 1;

        return [
            'serie'  => $serie,
            'folio'  => $nextFolio,
            'codigo' => sprintf('%s-%06d', $serie, $nextFolio),
        ];
    }

    /**
     * Etiquetas legibles multiidioma para el log de auditoría.
     */
    public static function getFieldLabels(): array
    {
        return [
            'idEmpresa'           => lang('compras.fields.empresa'),
            'idSucursal'          => lang('compras.fields.sucursal'),
            'idAlmacenDestino'    => lang('compras.fields.almacenDestino'),
            'codigo'              => lang('compras.fields.codigo'),
            'fechaDocumento'      => lang('compras.fields.fechaDocumento'),
            'fechaNecesaria'      => lang('compras.fields.fechaNecesaria'),
            'fechaVencimiento'    => lang('compras.fields.fechaVencimiento'),
            'nombreSolicitante'   => lang('compras.fields.solicitante'),
            'departamento'        => lang('compras.fields.departamento'),
            'centroCosto'         => lang('compras.fields.centroCosto'),
            'proyectoObra'        => lang('compras.fields.proyectoObra'),
            'idProveedorSugerido' => lang('compras.fields.proveedorSugerido'),
            'prioridad'           => lang('compras.fields.prioridad'),
            'tipoCompra'          => lang('compras.fields.tipoCompra'),
            'moneda'              => lang('compras.fields.moneda'),
            'tipoCambio'          => lang('compras.fields.tipoCambio'),
            'subtotalEstimado'    => lang('compras.fields.subtotalEstimado'),
            'descuentoEstimado'   => lang('compras.fields.descuentoTotal'),
            'impuestosEstimado'   => lang('compras.fields.impuestosTotal'),
            'totalEstimado'       => lang('compras.fields.totalEstimado'),
            'estatus'             => lang('compras.fields.estatus'),
            'estatusAprobacion'   => lang('compras.fields.estatusAprobacion'),
            'motivoRechazo'       => lang('compras.fields.motivoRechazo'),
            'motivoCancelacion'   => lang('compras.fields.motivoCancelacion'),
            'lugarEntrega'        => lang('compras.fields.lugarEntrega'),
            'justificacion'       => lang('compras.fields.justificacion'),
            'observaciones'       => lang('compras.fields.observaciones'),
            'adjuntoUrl'          => lang('compras.fields.adjuntoUrl'),
        ];
    }
}