<?php

namespace julio101290\boilerplatepurchases\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use julio101290\boilerplatepurchases\Services\ComprasRelationshipService;

class ComprasMapaController extends BaseController
{
    use ResponseTrait;

    protected ComprasRelationshipService $relationships;
    protected $db;

    public function __construct()
    {
        $this->relationships = new ComprasRelationshipService();
        $this->db            = \Config\Database::connect();
    }

    /**
     * Devuelve el grafo completo del Mapa de Relaciones para un documento dado.
     * GET admin/compras/mapa-relaciones/(:segment)/(:num)
     */
    public function getMap(string $tipo = '', $id = null)
    {
        if (!$this->can('compras-mapa-relaciones')) {
            return $this->failForbidden(lang('compras.msg.msg_no_permission'));
        }

        $tipo = strtolower(trim($tipo));
        $id   = (int) $id;

        if (!in_array($tipo, ['requisicion', 'cotizacion', 'orden'], true) || $id <= 0) {
            return $this->failValidationErrors('Documento no válido para generar el mapa de relaciones.');
        }

        $empresasIds = $this->getAuthorizedEmpresaIds();
        $map         = $this->relationships->buildRelationshipMap($tipo, $id, $empresasIds);

        if (empty($map['nodes'])) {
            return $this->failNotFound(lang('compras.msg.msg_get_fail'));
        }

        return $this->respond($map);
    }

    /**
     * Buscador Select2 de almacenes compatible con tablas `storages` o `almacenes`.
     * POST admin/compras/getAlmacenesAjax
     */
    public function getAlmacenesAjax()
    {
        $term      = trim((string) ($this->request->getPost('searchTerm') ?? ''));
        $idEmpresa = (int) ($this->request->getPost('idEmpresa') ?? 0);

        $table = $this->resolveExistingTable(['storages', 'almacenes']);
        if ($table === null) {
            return $this->respond(['results' => []]);
        }

        $fields  = $this->db->getFieldNames($table);
        $nameCol = $this->resolveExistingColumn($fields, ['name', 'nombre', 'descripcion', 'description']);
        $codeCol = $this->resolveExistingColumn($fields, ['code', 'codigo']);

        if ($nameCol === null) {
            return $this->respond(['results' => []]);
        }

        $select = 'id, ' . $nameCol . ' AS nombre';
        if ($codeCol !== null) {
            $select .= ', ' . $codeCol . ' AS codigo';
        }

        $builder = $this->db->table($table)->select($select);

        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }

        $empCol = $this->resolveExistingColumn($fields, ['idEmpresa', 'company']);
        if ($empCol !== null) {
            $empresasIds = $this->getAuthorizedEmpresaIds();
            if ($idEmpresa > 0 && in_array($idEmpresa, $empresasIds, true)) {
                $builder->where($empCol, $idEmpresa);
            } elseif (!empty($empresasIds)) {
                $builder->whereIn($empCol, $empresasIds);
            }
        }

        if ($term !== '') {
            $builder->groupStart()
                ->like($nameCol, $term);
            if ($codeCol !== null) {
                $builder->orLike($codeCol, $term);
            }
            $builder->groupEnd();
        }

        $rows    = $builder->orderBy($nameCol, 'ASC')->limit(30)->get()->getResultArray();
        $results = [];

        foreach ($rows as $r) {
            $prefix    = !empty($r['codigo']) ? '[' . $r['codigo'] . '] ' : '';
            $results[] = [
                'id'   => (int) $r['id'],
                'text' => $prefix . $r['nombre'],
            ];
        }

        return $this->respond(['results' => $results]);
    }

    /**
     * Buscador Select2 de sucursales compatible con tablas `branchoffs` o `sucursales`.
     * POST admin/compras/getSucursalesAjax
     */
    public function getSucursalesAjax()
    {
        $term      = trim((string) ($this->request->getPost('searchTerm') ?? ''));
        $idEmpresa = (int) ($this->request->getPost('idEmpresa') ?? 0);

        $table = $this->resolveExistingTable(['branchoffs', 'sucursales']);
        if ($table === null) {
            return $this->respond(['results' => []]);
        }

        $fields  = $this->db->getFieldNames($table);
        $nameCol = $this->resolveExistingColumn($fields, ['name', 'nombre', 'descripcion']);
        $codeCol = $this->resolveExistingColumn($fields, ['key', 'code', 'codigo']);

        if ($nameCol === null) {
            return $this->respond(['results' => []]);
        }

        $select = 'id, ' . $nameCol . ' AS nombre';
        if ($codeCol !== null) {
            $select .= ', ' . $codeCol . ' AS codigo';
        }

        $builder = $this->db->table($table)->select($select);

        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }

        $empCol = $this->resolveExistingColumn($fields, ['idEmpresa', 'companie']);
        if ($empCol !== null) {
            $empresasIds = $this->getAuthorizedEmpresaIds();
            if ($idEmpresa > 0 && in_array($idEmpresa, $empresasIds, true)) {
                $builder->where($empCol, $idEmpresa);
            } elseif (!empty($empresasIds)) {
                $builder->whereIn($empCol, $empresasIds);
            }
        }

        if ($term !== '') {
            $builder->groupStart()
                ->like($nameCol, $term);
            if ($codeCol !== null) {
                $builder->orLike($codeCol, $term);
            }
            $builder->groupEnd();
        }

        $rows    = $builder->orderBy($nameCol, 'ASC')->limit(30)->get()->getResultArray();
        $results = [];

        foreach ($rows as $r) {
            $prefix    = !empty($r['codigo']) ? '[' . $r['codigo'] . '] ' : '';
            $results[] = [
                'id'   => (int) $r['id'],
                'text' => $prefix . $r['nombre'],
            ];
        }

        return $this->respond(['results' => $results]);
    }

    /**
     * Buscador Select2 de productos/artículos compatible con tablas `products` o `productos`.
     * POST admin/compras/getProductosAjax
     */
    public function getProductosAjax()
    {
        $term      = trim((string) ($this->request->getPost('searchTerm') ?? ''));
        $idEmpresa = (int) ($this->request->getPost('idEmpresa') ?? 0);

        $table = $this->resolveExistingTable(['products', 'productos']);
        if ($table === null) {
            return $this->respond(['results' => []]);
        }

        $fields   = $this->db->getFieldNames($table);
        $descCol  = $this->resolveExistingColumn($fields, ['description', 'descripcion', 'nombre', 'name']);
        $codeCol  = $this->resolveExistingColumn($fields, ['code', 'codigo', 'sku', 'barcode']);
        $priceCol = $this->resolveExistingColumn($fields, ['buyPrice', 'cost', 'costo', 'precioCompra', 'salePrice']);
        $unitCol  = $this->resolveExistingColumn($fields, ['unidad', 'unidadMedida', 'unit', 'unity']);

        if ($descCol === null) {
            return $this->respond(['results' => []]);
        }

        $select = 'id, ' . $descCol . ' AS descripcion';
        if ($codeCol !== null)  $select .= ', ' . $codeCol . ' AS codigo';
        if ($priceCol !== null) $select .= ', ' . $priceCol . ' AS precio';
        if ($unitCol !== null)  $select .= ', ' . $unitCol . ' AS unidad';

        $builder = $this->db->table($table)->select($select);

        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }

        $empCol = $this->resolveExistingColumn($fields, ['idEmpresa', 'company']);
        if ($empCol !== null) {
            $empresasIds = $this->getAuthorizedEmpresaIds();
            if ($idEmpresa > 0 && in_array($idEmpresa, $empresasIds, true)) {
                $builder->where($empCol, $idEmpresa);
            } elseif (!empty($empresasIds)) {
                $builder->whereIn($empCol, $empresasIds);
            }
        }

        if ($term !== '') {
            $builder->groupStart()
                ->like($descCol, $term);
            if ($codeCol !== null) {
                $builder->orLike($codeCol, $term);
            }
            $builder->groupEnd();
        }

        $rows    = $builder->orderBy($descCol, 'ASC')->limit(30)->get()->getResultArray();
        $results = [];

        foreach ($rows as $r) {
            $prefix    = !empty($r['codigo']) ? '[' . $r['codigo'] . '] ' : '';
            $results[] = [
                'id'          => (int) $r['id'],
                'text'        => $prefix . $r['descripcion'],
                'codigo'      => $r['codigo'] ?? '',
                'descripcion' => $r['descripcion'] ?? '',
                'precio'      => (float) ($r['precio'] ?? 0),
                'unidad'      => $r['unidad'] ?? 'PZA',
            ];
        }

        return $this->respond(['results' => $results]);
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    protected function resolveExistingTable(array $candidates): ?string
    {
        foreach ($candidates as $table) {
            if ($this->db->tableExists($table)) {
                return $table;
            }
        }

        return null;
    }

    protected function resolveExistingColumn(array $fields, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (in_array($col, $fields, true)) {
                return $col;
            }
        }

        return null;
    }

    protected function getAuthorizedEmpresaIds(): array
    {
        if (!$this->db->tableExists('empresas')) {
            return [];
        }

        $uid = (function_exists('user') && user()) ? (int) (user()->id ?? 0) : 0;

        if ($uid > 0 && $this->db->tableExists('usuariosempresa')) {
            $rows = $this->db->table('empresas e')
                ->select('e.id')
                ->join('usuariosempresa ue', 'ue.idEmpresa = e.id')
                ->where('ue.idUsuario', $uid)
                ->where('ue.status', 'on')
                ->where('e.deleted_at', null)
                ->get()
                ->getResultArray();

            if (!empty($rows)) {
                return array_map('intval', array_column($rows, 'id'));
            }
        }

        $rows = $this->db->table('empresas')
            ->select('id')
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    protected function can(string $permission): bool
    {
        if (function_exists('has_permission')) {
            return (bool) has_permission($permission);
        }

        $auth = service('authorization');
        $uid  = (function_exists('user') && user()) ? (int) (user()->id ?? 0) : 0;

        return $auth && $uid > 0 ? (bool) $auth->hasPermission($permission, $uid) : false;
    }
}