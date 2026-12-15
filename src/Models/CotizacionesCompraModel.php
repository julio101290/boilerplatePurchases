<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class CotizacionesCompraModel extends Model
{
    protected $table            = 'cotizaciones_compra';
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
        'fechaVigencia',
        'fechaEntregaEstimada',
        'tiempoEntregaDias',
        'idComprador',
        'departamento',
        'centroCosto',
        'proyectoObra',
        'tipoCompra',
        'moneda',
        'tipoCambio',
        'condicionesPago',
        'diasCredito',
        'formaPago',
        'metodoPago',
        'usoCFDI',
        'incoterm',
        'lugarEntrega',
        'garantia',
        'subtotal',
        'descuentoGeneralPorc',
        'descuentoTotal',
        'impuestosTotal',
        'retencionIVATotal',
        'retencionISRTotal',
        'iepsTotal',
        'gastosAdicionales',
        'total',
        'estatus',
        'esGanadora',
        'calificacionEvaluacion',
        'motivoSeleccionRechazo',
        'observacionesProveedor',
        'observacionesInternas',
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
        'moneda'         => 'permit_empty|string|max_length[8]',
        'estatus'        => 'permit_empty|in_list[borrador,enviada,recibida,en_evaluacion,ganadora,rechazada,parcialmente_ordenada,ordenada,vencida,cancelada]',
    ];

    protected $skipValidation = false;

    public function mdlGetCotizaciones(array $empresas)
    {
        return $this->db->table('cotizaciones_compra a')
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
                a.fechaVigencia,
                a.fechaEntregaEstimada,
                a.tiempoEntregaDias,
                a.departamento,
                a.centroCosto,
                a.proyectoObra,
                a.moneda,
                a.tipoCambio,
                a.condicionesPago,
                a.diasCredito,
                a.subtotal,
                a.descuentoTotal,
                a.impuestosTotal,
                a.total,
                a.estatus,
                a.esGanadora,
                a.calificacionEvaluacion,
                a.created_at,
                a.updated_at,
                (SELECT COUNT(*) FROM cotizaciones_compra_det d WHERE d.idCotizacion = a.id AND d.deleted_at IS NULL) AS totalPartidas
            ")
            ->join('empresas b', 'a.idEmpresa = b.id')
            ->join('proveedores p', 'a.idProveedor = p.id', 'left')
            ->whereIn('a.idEmpresa', $empresas)
            ->where('a.deleted_at', null);
    }

    public function getNextFolio(int $idEmpresa, string $serie = 'COT'): array
    {
        $serie = strtoupper(trim($serie)) ?: 'COT';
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
            'fechaVigencia'          => lang('compras.fields.fechaVigencia'),
            'fechaEntregaEstimada'   => lang('compras.fields.fechaEntregaEstimada'),
            'tiempoEntregaDias'      => lang('compras.fields.tiempoEntregaDias'),
            'departamento'           => lang('compras.fields.departamento'),
            'centroCosto'            => lang('compras.fields.centroCosto'),
            'proyectoObra'           => lang('compras.fields.proyectoObra'),
            'moneda'                 => lang('compras.fields.moneda'),
            'tipoCambio'             => lang('compras.fields.tipoCambio'),
            'condicionesPago'        => lang('compras.fields.condicionesPago'),
            'diasCredito'            => lang('compras.fields.diasCredito'),
            'formaPago'              => lang('compras.fields.formaPago'),
            'metodoPago'             => lang('compras.fields.metodoPago'),
            'usoCFDI'                => lang('compras.fields.usoCFDI'),
            'incoterm'               => lang('compras.fields.incoterm'),
            'lugarEntrega'           => lang('compras.fields.lugarEntrega'),
            'garantia'               => lang('compras.fields.garantia'),
            'subtotal'               => lang('compras.fields.subtotal'),
            'descuentoGeneralPorc'   => lang('compras.fields.descuentoGeneralPorc'),
            'descuentoTotal'         => lang('compras.fields.descuentoTotal'),
            'impuestosTotal'         => lang('compras.fields.impuestosTotal'),
            'retencionIVATotal'      => lang('compras.fields.retencionIVATotal'),
            'retencionISRTotal'      => lang('compras.fields.retencionISRTotal'),
            'iepsTotal'              => lang('compras.fields.iepsTotal'),
            'gastosAdicionales'      => lang('compras.fields.gastosAdicionales'),
            'total'                  => lang('compras.fields.total'),
            'estatus'                => lang('compras.fields.estatus'),
            'esGanadora'             => lang('compras.fields.esGanadora'),
            'calificacionEvaluacion' => lang('compras.fields.calificacionEvaluacion'),
            'motivoSeleccionRechazo' => lang('compras.fields.motivoSeleccionRechazo'),
            'observacionesProveedor' => lang('compras.fields.observacionesProveedor'),
            'observacionesInternas'  => lang('compras.fields.observacionesInternas'),
            'adjuntoUrl'             => lang('compras.fields.adjuntoUrl'),
        ];
    }
}