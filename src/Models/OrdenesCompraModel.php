<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class OrdenesCompraModel extends Model
{
    protected $table            = 'ordenes_compra';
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
        'idProveedor',
        'nombreProveedor',
        'taxIDProveedor',
        'contactoProveedor',
        'emailProveedor',
        'telefonoProveedor',
        'serie',
        'folio',
        'codigo',
        'referenciaProveedor',
        'fechaDocumento',
        'fechaEntregaRequerida',
        'fechaVencimiento',
        'idComprador',
        'idSolicitante',
        'departamento',
        'centroCosto',
        'proyectoObra',
        'prioridad',
        'tipoCompra',
        'moneda',
        'tipoCambio',
        'condicionesPago',
        'diasCredito',
        'formaPago',
        'metodoPago',
        'usoCFDI',
        'regimenFiscalProveedor',
        'incoterm',
        'direccionEntrega',
        'contactoEntrega',
        'telefonoEntrega',
        'subtotal',
        'descuentoGeneralPorc',
        'descuentoTotal',
        'impuestosTotal',
        'retencionIVATotal',
        'retencionISRTotal',
        'iepsTotal',
        'gastosEnvio',
        'otrosGastos',
        'total',
        'anticipoMonto',
        'saldoPendiente',
        'estatus',
        'estatusAprobacion',
        'idAprobador',
        'fechaAprobacion',
        'fechaEnvioProveedor',
        'motivoRechazo',
        'motivoCancelacion',
        'observacionesProveedor',
        'observacionesInternas',
        'terminosCondiciones',
        'adjuntoUrl',
        'sapDocEntry',
        'sapDocNum',
        'idUsuarioCreo',
        'idUsuarioModifico',
    ];

    protected $validationRules = [
        'idEmpresa'      => 'required|integer',
        'idProveedor'    => 'required|integer',
        'fechaDocumento' => 'required|valid_date[Y-m-d]',
        'prioridad'      => 'permit_empty|in_list[baja,normal,alta,urgente]',
        'moneda'         => 'permit_empty|string|max_length[8]',
        'estatus'        => 'permit_empty|in_list[borrador,pendiente_aprobacion,aprobada,enviada_proveedor,confirmada,parcialmente_recibida,recibida,facturada,cerrada,cancelada]',
    ];

    protected $skipValidation = false;

    public function mdlGetOrdenes(array $empresas)
    {
        return $this->db->table('ordenes_compra a')
            ->select("
                a.id,
                a.uuid,
                a.idEmpresa,
                b.nombre AS nombreEmpresa,
                a.idProveedor,
                COALESCE(NULLIF(a.nombreProveedor, ''), NULLIF(p.nombreComercial, ''), p.razonSocial, '') AS proveedorDisplay,
                COALESCE(NULLIF(a.taxIDProveedor, ''), p.taxID, '') AS taxIDProveedor,
                a.serie,
                a.folio,
                a.codigo,
                a.referenciaProveedor,
                a.fechaDocumento,
                a.fechaEntregaRequerida,
                a.fechaVencimiento,
                a.departamento,
                a.centroCosto,
                a.proyectoObra,
                a.prioridad,
                a.moneda,
                a.tipoCambio,
                a.condicionesPago,
                a.diasCredito,
                a.subtotal,
                a.descuentoTotal,
                a.impuestosTotal,
                a.total,
                a.anticipoMonto,
                a.saldoPendiente,
                a.estatus,
                a.estatusAprobacion,
                a.fechaAprobacion,
                a.fechaEnvioProveedor,
                a.sapDocNum,
                a.created_at,
                a.updated_at,
                (SELECT COUNT(*) FROM ordenes_compra_det d WHERE d.idOrdenCompra = a.id AND d.deleted_at IS NULL) AS totalPartidas
            ")
            ->join('empresas b', 'a.idEmpresa = b.id')
            ->join('proveedores p', 'a.idProveedor = p.id', 'left')
            ->whereIn('a.idEmpresa', $empresas)
            ->where('a.deleted_at', null);
    }

    public function getNextFolio(int $idEmpresa, string $serie = 'OC'): array
    {
        $serie = strtoupper(trim($serie)) ?: 'OC';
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

    public static function getFieldLabels(): array
    {
        return [
            'idEmpresa'              => lang('compras.fields.empresa'),
            'idSucursal'             => lang('compras.fields.sucursal'),
            'idAlmacenDestino'       => lang('compras.fields.almacenDestino'),
            'nombreProveedor'        => lang('compras.fields.proveedor'),
            'referenciaProveedor'    => lang('compras.fields.referenciaProveedor'),
            'codigo'                 => lang('compras.fields.codigo'),
            'fechaDocumento'         => lang('compras.fields.fechaDocumento'),
            'fechaEntregaRequerida'  => lang('compras.fields.fechaEntregaRequerida'),
            'fechaVencimiento'       => lang('compras.fields.fechaVencimiento'),
            'departamento'           => lang('compras.fields.departamento'),
            'centroCosto'            => lang('compras.fields.centroCosto'),
            'proyectoObra'           => lang('compras.fields.proyectoObra'),
            'prioridad'              => lang('compras.fields.prioridad'),
            'moneda'                 => lang('compras.fields.moneda'),
            'tipoCambio'             => lang('compras.fields.tipoCambio'),
            'condicionesPago'        => lang('compras.fields.condicionesPago'),
            'diasCredito'            => lang('compras.fields.diasCredito'),
            'formaPago'              => lang('compras.fields.formaPago'),
            'metodoPago'             => lang('compras.fields.metodoPago'),
            'usoCFDI'                => lang('compras.fields.usoCFDI'),
            'regimenFiscalProveedor' => lang('compras.fields.regimenFiscalProveedor'),
            'incoterm'               => lang('compras.fields.incoterm'),
            'direccionEntrega'       => lang('compras.fields.direccionEntrega'),
            'contactoEntrega'        => lang('compras.fields.contactoEntrega'),
            'telefonoEntrega'        => lang('compras.fields.telefonoEntrega'),
            'subtotal'               => lang('compras.fields.subtotal'),
            'descuentoGeneralPorc'   => lang('compras.fields.descuentoGeneralPorc'),
            'descuentoTotal'         => lang('compras.fields.descuentoTotal'),
            'impuestosTotal'         => lang('compras.fields.impuestosTotal'),
            'retencionIVATotal'      => lang('compras.fields.retencionIVATotal'),
            'retencionISRTotal'      => lang('compras.fields.retencionISRTotal'),
            'iepsTotal'              => lang('compras.fields.iepsTotal'),
            'gastosEnvio'            => lang('compras.fields.gastosEnvio'),
            'otrosGastos'            => lang('compras.fields.otrosGastos'),
            'total'                  => lang('compras.fields.total'),
            'anticipoMonto'          => lang('compras.fields.anticipoMonto'),
            'saldoPendiente'         => lang('compras.fields.saldoPendiente'),
            'estatus'                => lang('compras.fields.estatus'),
            'estatusAprobacion'      => lang('compras.fields.estatusAprobacion'),
            'motivoRechazo'          => lang('compras.fields.motivoRechazo'),
            'motivoCancelacion'      => lang('compras.fields.motivoCancelacion'),
            'observacionesProveedor' => lang('compras.fields.observacionesProveedor'),
            'observacionesInternas'  => lang('compras.fields.observacionesInternas'),
            'terminosCondiciones'    => lang('compras.fields.terminosCondiciones'),
            'adjuntoUrl'             => lang('compras.fields.adjuntoUrl'),
        ];
    }
}