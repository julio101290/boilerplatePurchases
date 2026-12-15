<?php

namespace julio101290\boilerplatepurchases\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateComprasRelaciones extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'idEmpresa'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'origenTipo'        => ['type' => 'VARCHAR', 'constraint' => 24], // requisicion|cotizacion|orden
            'origenId'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'origenLineaId'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'destinoTipo'       => ['type' => 'VARCHAR', 'constraint' => 24], // cotizacion|orden|entrada|factura
            'destinoId'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'destinoLineaId'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'cantidadVinculada' => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'montoVinculado'    => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'tipoRelacion'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'copia_total'], // copia_total|copia_parcial|referencia
            'estatus'           => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'activa'], // activa|cancelada
            'idUsuarioCreo'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['origenTipo', 'origenId']);
        $this->forge->addKey(['destinoTipo', 'destinoId']);
        $this->forge->addKey('idEmpresa');
        $this->forge->createTable('compras_relaciones', true);
    }

    public function down()
    {
        $this->forge->dropTable('compras_relaciones', true);
    }
}