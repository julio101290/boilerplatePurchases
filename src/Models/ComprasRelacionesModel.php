<?php

namespace julio101290\boilerplatepurchases\Models;

use CodeIgniter\Model;

class ComprasRelacionesModel extends Model
{
    protected $table            = 'compras_relaciones';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'idEmpresa',
        'origenTipo',
        'origenId',
        'origenLineaId',
        'destinoTipo',
        'destinoId',
        'destinoLineaId',
        'cantidadVinculada',
        'montoVinculado',
        'tipoRelacion',
        'estatus',
        'idUsuarioCreo',
    ];

    public function getByOrigen(string $tipo, int $id): array
    {
        return $this->where('origenTipo', $tipo)
            ->where('origenId', $id)
            ->where('estatus', 'activa')
            ->findAll();
    }

    public function getByDestino(string $tipo, int $id): array
    {
        return $this->where('destinoTipo', $tipo)
            ->where('destinoId', $id)
            ->where('estatus', 'activa')
            ->findAll();
    }
}