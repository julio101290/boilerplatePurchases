<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class CotizacionesCompraDetModel extends Model
{
    protected $table            = 'cotizaciones_compra_det';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    protected $allowedFields = [
        'idCotizacion',
        'numeroLinea',
        'baseType',
        'baseId',
        'baseLineId',
        'tipoLinea',
        'idProducto',
        'codigoProducto',
        'codigoProveedor',
        'descripcion',
        'especificaciones',
        'marca',
        'unidadMedida',
        'claveUnidadSAT',
        'claveProdServSAT',
        'cantidadCotizada',
        'cantidadOrdenada',
        'cantidadPendiente',
        'precioUnitario',
        'porcentajeDescuento',
        'importeDescuento',
        'porcentajeIVA',
        'importeIVA',
        'porcentajeRetIVA',
        'importeRetIVA',
        'porcentajeRetISR',
        'importeRetISR',
        'porcentajeIEPS',
        'importeIEPS',
        'subtotal',
        'total',
        'tiempoEntregaDias',
        'fechaEntregaPromesa',
        'idAlmacen',
        'centroCosto',
        'proyectoObra',
        'estatusLinea',
        'notasLinea',
    ];

    public function getByCotizacion(int $idCotizacion): array
    {
        return $this->where('idCotizacion', $idCotizacion)
            ->orderBy('numeroLinea', 'ASC')
            ->findAll();
    }

    public function getOpenLinesByCotizacion(int $idCotizacion): array
    {
        return $this->where('idCotizacion', $idCotizacion)
            ->where('cantidadPendiente >', 0)
            ->whereNotIn('estatusLinea', ['cerrada', 'cancelada'])
            ->orderBy('numeroLinea', 'ASC')
            ->findAll();
    }
}