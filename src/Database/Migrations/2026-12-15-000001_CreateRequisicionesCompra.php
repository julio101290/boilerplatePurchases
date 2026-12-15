<?php

namespace julio101290\boilerplatepurchases\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRequisicionesCompra extends Migration
{
    public function up()
    {
        // =====================================================================
        // ENCABEZADO: REQUISICIONES DE COMPRA ("PEDIDOS DE COMPRA")
        // =====================================================================
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'uuid'                  => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'idEmpresa'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'idSucursal'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idAlmacenDestino'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'serie'                 => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'REQ'],
            'folio'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'codigo'                => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'fechaDocumento'        => ['type' => 'DATE'],
            'fechaNecesaria'        => ['type' => 'DATE', 'null' => true],
            'fechaVencimiento'      => ['type' => 'DATE', 'null' => true],
            'idSolicitante'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nombreSolicitante'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'departamento'          => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'centroCosto'           => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'proyectoObra'          => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'idProveedorSugerido'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'prioridad'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'], // baja|normal|alta|urgente
            'tipoCompra'            => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'articulos'], // articulos|servicios|activos|obra|mixto
            'moneda'                => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'MXN'],
            'tipoCambio'            => ['type' => 'DECIMAL', 'constraint' => '14,6', 'default' => 1.000000],
            'subtotalEstimado'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'descuentoEstimado'     => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'impuestosEstimado'     => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'totalEstimado'         => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'estatus'               => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'borrador'],
            // borrador|pendiente_aprobacion|aprobada|rechazada|en_cotizacion|parcialmente_ordenada|ordenada|cerrada|cancelada
            'estatusAprobacion'     => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pendiente'], // pendiente|aprobada|rechazada
            'idAprobador'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'fechaAprobacion'       => ['type' => 'DATETIME', 'null' => true],
            'motivoRechazo'         => ['type' => 'TEXT', 'null' => true],
            'motivoCancelacion'     => ['type' => 'TEXT', 'null' => true],
            'lugarEntrega'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'justificacion'         => ['type' => 'TEXT', 'null' => true],
            'observaciones'         => ['type' => 'TEXT', 'null' => true],
            'adjuntoUrl'            => ['type' => 'VARCHAR', 'constraint' => 512, 'null' => true],
            'sapDocEntry'           => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'sapDocNum'             => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'idUsuarioCreo'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idUsuarioModifico'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['idEmpresa', 'serie', 'folio']);
        $this->forge->addKey('codigo');
        $this->forge->addKey('estatus');
        $this->forge->addKey('fechaDocumento');
        $this->forge->addKey('idSolicitante');
        $this->forge->createTable('requisiciones_compra', true);

        // =====================================================================
        // DETALLE: LÍNEAS DE REQUISICIÓN DE COMPRA
        // =====================================================================
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'idRequisicion'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'numeroLinea'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'tipoLinea'             => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'articulo'], // articulo|servicio|texto
            'idProducto'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'codigoProducto'        => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'descripcion'           => ['type' => 'VARCHAR', 'constraint' => 512],
            'especificaciones'      => ['type' => 'TEXT', 'null' => true],
            'marcaSugerida'         => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'unidadMedida'          => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'PZA'],
            'claveUnidadSAT'        => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'claveProdServSAT'      => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'cantidadSolicitada'    => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 1.0000],
            'cantidadCotizada'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'cantidadOrdenada'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'cantidadPendiente'     => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 1.0000],
            'precioEstimado'        => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeDescuento'   => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'importeDescuento'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeIVA'         => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 16.0000],
            'importeIVA'            => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'subtotal'              => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'total'                 => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'idAlmacen'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'centroCosto'           => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'proyectoObra'          => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'fechaRequerida'        => ['type' => 'DATE', 'null' => true],
            'idProveedorSugerido'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'estatusLinea'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'abierta'], // abierta|parcial|cerrada|cancelada
            'notasLinea'            => ['type' => 'TEXT', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('idRequisicion');
        $this->forge->addKey('idProducto');
        $this->forge->addKey('estatusLinea');
        $this->forge->createTable('requisiciones_compra_det', true);
    }

    public function down()
    {
        $this->forge->dropTable('requisiciones_compra_det', true);
        $this->forge->dropTable('requisiciones_compra', true);
    }
}