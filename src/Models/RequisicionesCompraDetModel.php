<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class RequisicionesCompraDetModel extends Model
{
    protected $table            = 'requisiciones_compra_det';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    protected $allowedFields = [
        'idRequisicion',
        'numeroLinea',
        'tipoLinea',
        'idProducto',
        'codigoProducto',
        'descripcion',
        'especificaciones',
        'marcaSugerida',
        'unidadMedida',
        'claveUnidadSAT',
        'claveProdServSAT',
        'cantidadSolicitada',
        'cantidadCotizada',
        'cantidadOrdenada',
        'cantidadPendiente',
        'precioEstimado',
        'porcentajeDescuento',
        'importeDescuento',
        'porcentajeIVA',
        'importeIVA',
        'subtotal',
        'total',
        'idAlmacen',
        'centroCosto',
        'proyectoObra',
        'fechaRequerida',
        'idProveedorSugerido',
        'estatusLinea',
        'notasLinea',
    ];

    public function getByRequisicion(int $idRequisicion): array
    {
        return $this->where('idRequisicion', $idRequisicion)
            ->orderBy('numeroLinea', 'ASC')
            ->findAll();
    }

    public function getOpenLinesByRequisicion(int $idRequisicion): array
    {
        return $this->where('idRequisicion', $idRequisicion)
            ->where('cantidadPendiente >', 0)
            ->whereNotIn('estatusLinea', ['cerrada', 'cancelada'])
            ->orderBy('numeroLinea', 'ASC')
            ->findAll();
    }
}