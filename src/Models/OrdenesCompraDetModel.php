<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class OrdenesCompraDetModel extends Model
{
    protected $table            = 'ordenes_compra_det';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    protected $allowedFields = [
        'idOrdenCompra',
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
        'cantidadOrdenada',
        'cantidadRecibida',
        'cantidadFacturada',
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
        'fechaEntregaLinea',
        'idAlmacen',
        'centroCosto',
        'proyectoObra',
        'estatusLinea',
        'notasLinea',
    ];

    public function getByOrden(int $idOrdenCompra): array
    {
        return $this->where('idOrdenCompra', $idOrdenCompra)
            ->orderBy('numeroLinea', 'ASC')
            ->findAll();
    }
}