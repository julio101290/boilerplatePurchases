<?php

namespace julio101290\boilerplatepurchases\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrdenesCompra extends Migration
{
    public function up()
    {
        // =====================================================================
        // ENCABEZADO: ÓRDENES DE COMPRA (PEDIDO)
        // =====================================================================
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'uuid'                   => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'idEmpresa'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'idSucursal'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idAlmacenDestino'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idProveedor'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nombreProveedor'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'taxIDProveedor'         => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'contactoProveedor'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'emailProveedor'         => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'telefonoProveedor'      => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'serie'                  => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'OC'],
            'folio'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'codigo'                 => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'referenciaProveedor'    => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'fechaDocumento'         => ['type' => 'DATE'],
            'fechaEntregaRequerida'  => ['type' => 'DATE', 'null' => true],
            'fechaVencimiento'       => ['type' => 'DATE', 'null' => true],
            'idComprador'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idSolicitante'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'departamento'           => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'centroCosto'            => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'proyectoObra'           => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'prioridad'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'tipoCompra'             => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'articulos'],
            'moneda'                 => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'MXN'],
            'tipoCambio'             => ['type' => 'DECIMAL', 'constraint' => '14,6', 'default' => 1.000000],
            'condicionesPago'        => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'diasCredito'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'formaPago'              => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'metodoPago'             => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'usoCFDI'                => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'regimenFiscalProveedor' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'incoterm'               => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'direccionEntrega'       => ['type' => 'VARCHAR', 'constraint' => 512, 'null' => true],
            'contactoEntrega'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'telefonoEntrega'        => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'subtotal'               => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'descuentoGeneralPorc'   => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'descuentoTotal'         => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'impuestosTotal'         => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'retencionIVATotal'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'retencionISRTotal'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'iepsTotal'              => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'gastosEnvio'            => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'otrosGastos'            => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'total'                  => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'anticipoMonto'          => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'saldoPendiente'         => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'estatus'                => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'borrador'],
            // borrador|pendiente_aprobacion|aprobada|enviada_proveedor|confirmada|parcialmente_recibida|recibida|facturada|cerrada|cancelada
            'estatusAprobacion'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pendiente'], // pendiente|aprobada|rechazada
            'idAprobador'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'fechaAprobacion'        => ['type' => 'DATETIME', 'null' => true],
            'fechaEnvioProveedor'    => ['type' => 'DATETIME', 'null' => true],
            'motivoRechazo'          => ['type' => 'TEXT', 'null' => true],
            'motivoCancelacion'      => ['type' => 'TEXT', 'null' => true],
            'observacionesProveedor' => ['type' => 'TEXT', 'null' => true],
            'observacionesInternas'  => ['type' => 'TEXT', 'null' => true],
            'terminosCondiciones'    => ['type' => 'TEXT', 'null' => true],
            'adjuntoUrl'             => ['type' => 'VARCHAR', 'constraint' => 512, 'null' => true],
            'sapDocEntry'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'sapDocNum'              => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'idUsuarioCreo'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'idUsuarioModifico'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['idEmpresa', 'serie', 'folio']);
        $this->forge->addKey('codigo');
        $this->forge->addKey('idProveedor');
        $this->forge->addKey('estatus');
        $this->forge->addKey('fechaDocumento');
        $this->forge->createTable('ordenes_compra', true);

        // =====================================================================
        // DETALLE: LÍNEAS DE ORDEN DE COMPRA
        // =====================================================================
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'idOrdenCompra'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'numeroLinea'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'baseType'            => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true], // requisicion|cotizacion
            'baseId'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'baseLineId'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'tipoLinea'           => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'articulo'],
            'idProducto'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'codigoProducto'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'codigoProveedor'     => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'descripcion'         => ['type' => 'VARCHAR', 'constraint' => 512],
            'especificaciones'    => ['type' => 'TEXT', 'null' => true],
            'marca'               => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'unidadMedida'        => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'PZA'],
            'claveUnidadSAT'      => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'claveProdServSAT'    => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'cantidadOrdenada'    => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 1.0000],
            'cantidadRecibida'    => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'cantidadFacturada'   => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'cantidadPendiente'   => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 1.0000],
            'precioUnitario'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeDescuento' => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'importeDescuento'    => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeIVA'       => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 16.0000],
            'importeIVA'          => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeRetIVA'    => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'importeRetIVA'       => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeRetISR'    => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'importeRetISR'       => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'porcentajeIEPS'      => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => 0.0000],
            'importeIEPS'         => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'total'               => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000],
            'fechaEntregaLinea'   => ['type' => 'DATE', 'null' => true],
            'idAlmacen'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'centroCosto'         => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'proyectoObra'        => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'estatusLinea'        => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'abierta'], // abierta|parcial|recibida|cerrada|cancelada
            'notasLinea'          => ['type' => 'TEXT', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('idOrdenCompra');
        $this->forge->addKey(['baseType', 'baseId']);
        $this->forge->addKey('baseLineId');
        $this->forge->addKey('idProducto');
        $this->forge->createTable('ordenes_compra_det', true);
    }

    public function down()
    {
        $this->forge->dropTable('ordenes_compra_det', true);
        $this->forge->dropTable('ordenes_compra', true);
    }
}
