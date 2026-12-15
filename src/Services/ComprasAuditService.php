<?php

namespace julio101290\boilerplatepurchases\Services;

use CodeIgniter\Database\BaseConnection;

class ComprasAuditService
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Genera el código identificador único del documento dentro de la tabla `log`.
     */
    public function buildModuleCode(string $docType, int $docId): string
    {
        $prefixMap = [
            'requisicion' => 'COMPRAS_REQ',
            'cotizacion'  => 'COMPRAS_COT',
            'orden'       => 'COMPRAS_OC',
        ];

        $prefix = $prefixMap[$docType] ?? ('COMPRAS_' . strtoupper($docType));

        return $prefix . '_' . $docId;
    }

    /**
     * Compara dos arrays de encabezado y genera la lista de cambios campo a campo.
     */
    public function diffHeader(array $before, array $after, array $labels): array
    {
        $changes = [];

        foreach ($labels as $field => $label) {
            $oldVal = $this->normalizeValue($before[$field] ?? null);
            $newVal = $this->normalizeValue($after[$field] ?? null);

            if ($oldVal !== $newVal) {
                $changes[] = [
                    'campo'    => $field,
                    'etiqueta' => $label,
                    'antes'    => $oldVal,
                    'despues'  => $newVal,
                ];
            }
        }

        return $changes;
    }

    /**
     * Compara las partidas antes y después de editar un documento.
     */
    public function diffLines(array $beforeLines, array $afterLines, string $qtyField, string $priceField): array
    {
        $changes = [];

        $mapLines = static function (array $lines) use ($qtyField, $priceField): array {
            $indexed = [];
            foreach ($lines as $idx => $line) {
                $key = !empty($line['id'])
                    ? 'id_' . $line['id']
                    : 'ln_' . ($line['numeroLinea'] ?? ($idx + 1)) . '_' . md5((string) ($line['descripcion'] ?? ''));

                $desc  = trim((string) ($line['descripcion'] ?? ''));
                $qty   = number_format((float) ($line[$qtyField] ?? 0), 4, '.', '');
                $price = number_format((float) ($line[$priceField] ?? 0), 4, '.', '');
                $disc  = number_format((float) ($line['porcentajeDescuento'] ?? 0), 2, '.', '');
                $iva   = number_format((float) ($line['porcentajeIVA'] ?? 0), 2, '.', '');
                $total = number_format((float) ($line['total'] ?? 0), 2, '.', '');

                $indexed[$key] = [
                    'num'     => (int) ($line['numeroLinea'] ?? ($idx + 1)),
                    'summary' => sprintf(
                        '%s | Cant: %s | P.U.: %s | Desc: %s%% | IVA: %s%% | Total: %s',
                        $desc !== '' ? $desc : '(Sin descripción)',
                        $qty,
                        $price,
                        $disc,
                        $iva,
                        $total
                    ),
                ];
            }

            return $indexed;
        };

        $oldMap = $mapLines($beforeLines);
        $newMap = $mapLines($afterLines);

        foreach ($oldMap as $key => $oldItem) {
            if (!isset($newMap[$key])) {
                $changes[] = [
                    'campo'    => 'linea_' . $oldItem['num'],
                    'etiqueta' => lang('compras.log.removedLine') . ' #' . $oldItem['num'],
                    'antes'    => $oldItem['summary'],
                    'despues'  => null,
                ];
            } elseif ($oldItem['summary'] !== $newMap[$key]['summary']) {
                $changes[] = [
                    'campo'    => 'linea_' . $newMap[$key]['num'],
                    'etiqueta' => lang('compras.log.modifiedLine') . ' #' . $newMap[$key]['num'],
                    'antes'    => $oldItem['summary'],
                    'despues'  => $newMap[$key]['summary'],
                ];
            }
        }

        foreach ($newMap as $key => $newItem) {
            if (!isset($oldMap[$key])) {
                $changes[] = [
                    'campo'    => 'linea_' . $newItem['num'],
                    'etiqueta' => lang('compras.log.addedLine') . ' #' . $newItem['num'],
                    'antes'    => null,
                    'despues'  => $newItem['summary'],
                ];
            }
        }

        return $changes;
    }

    /**
     * Registra el evento en la tabla `log` (compatible con julio101290/boilerplatelog).
     */
    public function record(
        string $docType,
        int $docId,
        string $accion,
        string $resumen,
        array $cambios = [],
        ?string $usuario = null
    ): void {
        if (!$this->db->tableExists('log')) {
            return;
        }

        $moduleCode = $this->buildModuleCode($docType, $docId);
        $userLabel  = $usuario ?: $this->resolveCurrentUsername();
        $now        = date('Y-m-d H:i:s');

        $payload = [
            'moduleCode' => $moduleCode,
            'accion'     => strtoupper($accion),
            'resumen'    => $resumen,
            'cambios'    => $cambios,
        ];

        $encoded = '[' . $moduleCode . '] ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $fields = $this->db->getFieldNames('log');
        $row    = [];

        if (in_array('description', $fields, true)) {
            $row['description'] = $encoded;
        }
        if (in_array('user', $fields, true)) {
            $row['user'] = $userLabel;
        }
        if (in_array('module', $fields, true)) {
            $row['module'] = $moduleCode;
        }
        if (in_array('created_at', $fields, true)) {
            $row['created_at'] = $now;
        }
        if (in_array('updated_at', $fields, true)) {
            $row['updated_at'] = $now;
        }

        if (!empty($row)) {
            $this->db->table('log')->insert($row);
        }
    }

    /**
     * Recupera y decodifica el historial cronológico descendente de un documento.
     */
    public function getHistory(string $docType, int $docId): array
    {
        $moduleCode = $this->buildModuleCode($docType, $docId);

        if (!$this->db->tableExists('log')) {
            return [
                'moduleCode' => $moduleCode,
                'historial'  => [],
            ];
        }

        $fields  = $this->db->getFieldNames('log');
        $builder = $this->db->table('log');

        if (in_array('module', $fields, true)) {
            $builder->groupStart()
                ->where('module', $moduleCode)
                ->orLike('description', '[' . $moduleCode . ']', 'after')
            ->groupEnd();
        } else {
            $builder->like('description', '[' . $moduleCode . ']', 'after');
        }

        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }

        $rows = $builder->orderBy('id', 'DESC')->get()->getResultArray();

        $historial = [];
        $prefix    = '[' . $moduleCode . '] ';

        foreach ($rows as $r) {
            $raw  = (string) ($r['description'] ?? '');
            $json = str_starts_with($raw, $prefix) ? substr($raw, strlen($prefix)) : $raw;
            $data = json_decode($json, true);

            if (is_array($data)) {
                $historial[] = [
                    'id'      => (int) ($r['id'] ?? 0),
                    'accion'  => $data['accion'] ?? 'EVENTO',
                    'resumen' => $data['resumen'] ?? '',
                    'usuario' => $r['user'] ?? 'Sistema',
                    'fecha'   => $r['created_at'] ?? '',
                    'cambios' => is_array($data['cambios'] ?? null) ? $data['cambios'] : [],
                ];
            } else {
                $historial[] = [
                    'id'      => (int) ($r['id'] ?? 0),
                    'accion'  => 'EVENTO',
                    'resumen' => $raw,
                    'usuario' => $r['user'] ?? 'Sistema',
                    'fecha'   => $r['created_at'] ?? '',
                    'cambios' => [],
                ];
            }
        }

        return [
            'moduleCode' => $moduleCode,
            'historial'  => $historial,
        ];
    }

    protected function normalizeValue($val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_bool($val)) {
            return $val ? '1' : '0';
        }
        if (is_numeric($val) && str_contains((string) $val, '.')) {
            return rtrim(rtrim(number_format((float) $val, 4, '.', ''), '0'), '.');
        }

        return trim((string) $val);
    }

    protected function resolveCurrentUsername(): string
    {
        if (function_exists('user') && user()) {
            return (string) (user()->username ?? user()->email ?? ('ID:' . user()->id));
        }

        return 'Sistema';
    }
}