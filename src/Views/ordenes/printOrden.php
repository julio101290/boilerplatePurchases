<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(lang('compras.ordenes.singular') . ' ' . ($orden['codigo'] ?? '')) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #1f2937;
            margin: 0;
            padding: 24px;
            font-size: 12px;
            background: #f3f4f6;
        }
        .sheet {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 32px;
            border: 1px solid #d1d5db;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .06);
        }
        .toolbar {
            max-width: 960px;
            margin: 0 auto 12px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print {
            background: #198754;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }
        .header {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px solid #198754;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .company-name { font-size: 18px; font-weight: 700; color: #111827; margin-bottom: 4px; }
        .doc-box { text-align: right; }
        .doc-title { font-size: 16px; font-weight: 700; color: #198754; text-transform: uppercase; }
        .doc-code { font-size: 15px; font-weight: 700; margin-top: 2px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .box {
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 10px 12px;
            background: #fafafa;
        }
        .box h4 {
            margin: 0 0 6px;
            font-size: 11px;
            text-transform: uppercase;
            color: #4b5563;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.items th {
            background: #1f2937;
            color: #ffffff;
            text-align: left;
            padding: 7px 6px;
            font-size: 11px;
        }
        table.items td {
            border-bottom: 1px solid #e5e7eb;
            padding: 7px 6px;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #6b7280; font-size: 11px; }
        .totals-wrap { display: flex; justify-content: space-between; gap: 20px; }
        .notes-col { flex: 1; }
        .totals-col { width: 300px; }
        table.totals { width: 100%; border-collapse: collapse; }
        table.totals td { padding: 4px 6px; }
        table.totals tr.grand td {
            border-top: 2px solid #198754;
            font-size: 14px;
            font-weight: 700;
            color: #198754;
            padding-top: 8px;
        }
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 46px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #4b5563;
            padding-top: 6px;
            font-size: 11px;
            color: #374151;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn-print" onclick="window.print()">
            <?= esc(lang('compras.buttons.print')) ?>
        </button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="company-name"><?= esc($empresa['nombre'] ?? ('Empresa #' . $orden['idEmpresa'])) ?></div>
                <?php if (!empty($empresa['rfc'])): ?>
                    <div class="muted">RFC: <?= esc($empresa['rfc']) ?></div>
                <?php endif; ?>
                <?php if (!empty($empresa['direccion'])): ?>
                    <div class="muted"><?= esc($empresa['direccion']) ?></div>
                <?php endif; ?>
            </div>
            <div class="doc-box">
                <div class="doc-title"><?= esc(lang('compras.ordenes.singular')) ?></div>
                <div class="doc-code"><?= esc($orden['codigo'] ?: ('OC-' . $orden['id'])) ?></div>
                <div class="muted"><?= esc(lang('compras.fields.fechaDocumento')) ?>: <strong><?= esc($orden['fechaDocumento']) ?></strong></div>
                <?php if (!empty($orden['fechaEntregaRequerida'])): ?>
                    <div class="muted"><?= esc(lang('compras.fields.fechaEntregaRequerida')) ?>: <strong><?= esc($orden['fechaEntregaRequerida']) ?></strong></div>
                <?php endif; ?>
                <div class="muted"><?= esc(lang('compras.fields.estatus')) ?>: <strong><?= esc(lang('compras.status.' . $orden['estatus'])) ?></strong></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="box">
                <h4><?= esc(lang('compras.fields.proveedor')) ?></h4>
                <div><strong><?= esc($orden['nombreProveedor'] ?: '—') ?></strong></div>
                <?php if (!empty($orden['taxIDProveedor'])): ?>
                    <div>RFC / Tax ID: <?= esc($orden['taxIDProveedor']) ?></div>
                <?php endif; ?>
                <?php if (!empty($orden['contactoProveedor'])): ?>
                    <div><?= esc(lang('compras.fields.contactoProveedor')) ?>: <?= esc($orden['contactoProveedor']) ?></div>
                <?php endif; ?>
                <?php if (!empty($orden['emailProveedor']) || !empty($orden['telefonoProveedor'])): ?>
                    <div class="muted"><?= esc(trim(($orden['emailProveedor'] ?? '') . ' · ' . ($orden['telefonoProveedor'] ?? ''), ' ·')) ?></div>
                <?php endif; ?>
                <?php if (!empty($orden['referenciaProveedor'])): ?>
                    <div><?= esc(lang('compras.fields.referenciaProveedor')) ?>: <?= esc($orden['referenciaProveedor']) ?></div>
                <?php endif; ?>
            </div>

            <div class="box">
                <h4><?= esc(lang('compras.tabs.logistics')) ?> &amp; <?= esc(lang('compras.tabs.commercial')) ?></h4>
                <div><?= esc(lang('compras.fields.moneda')) ?>: <strong><?= esc($orden['moneda'] ?: 'MXN') ?></strong> (TC: <?= number_format((float) ($orden['tipoCambio'] ?? 1), 4) ?>)</div>
                <div><?= esc(lang('compras.fields.condicionesPago')) ?>: <?= esc($orden['condicionesPago'] ?: (($orden['diasCredito'] ?? 0) > 0 ? $orden['diasCredito'] . ' días crédito' : 'Contado')) ?></div>
                <?php if (!empty($orden['formaPago']) || !empty($orden['metodoPago']) || !empty($orden['usoCFDI'])): ?>
                    <div class="muted">
                        FP: <?= esc($orden['formaPago'] ?: '—') ?> ·
                        MP: <?= esc($orden['metodoPago'] ?: '—') ?> ·
                        CFDI: <?= esc($orden['usoCFDI'] ?: '—') ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($orden['direccionEntrega'])): ?>
                    <div style="margin-top:4px;"><strong><?= esc(lang('compras.fields.direccionEntrega')) ?>:</strong> <?= esc($orden['direccionEntrega']) ?></div>
                <?php endif; ?>
                <?php if (!empty($orden['proyectoObra']) || !empty($orden['centroCosto'])): ?>
                    <div class="muted">
                        <?= esc(trim(($orden['proyectoObra'] ?? '') . ' · ' . ($orden['centroCosto'] ?? ''), ' ·')) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">#</th>
                    <th style="width: 90px;"><?= esc(lang('compras.fields.codigoProducto')) ?></th>
                    <th><?= esc(lang('compras.fields.descripcion')) ?></th>
                    <th class="text-center" style="width: 55px;"><?= esc(lang('compras.fields.unidadMedida')) ?></th>
                    <th class="text-right" style="width: 70px;"><?= esc(lang('compras.fields.cantidad')) ?></th>
                    <th class="text-right" style="width: 90px;"><?= esc(lang('compras.fields.precioUnitario')) ?></th>
                    <th class="text-right" style="width: 65px;"><?= esc(lang('compras.fields.porcentajeDescuento')) ?></th>
                    <th class="text-right" style="width: 65px;"><?= esc(lang('compras.fields.porcentajeIVA')) ?></th>
                    <th class="text-right" style="width: 100px;"><?= esc(lang('compras.fields.total')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lineas as $ln): ?>
                    <tr>
                        <td class="text-center"><?= (int) $ln['numeroLinea'] ?></td>
                        <td>
                            <?= esc($ln['codigoProducto'] ?: '—') ?>
                            <?php if (!empty($ln['codigoProveedor'])): ?>
                                <div class="muted"><?= esc($ln['codigoProveedor']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= esc($ln['descripcion']) ?></strong>
                            <?php if (!empty($ln['especificaciones']) || !empty($ln['marca'])): ?>
                                <div class="muted"><?= esc(trim(($ln['especificaciones'] ?? '') . ' ' . ($ln['marca'] ? '[Marca: ' . $ln['marca'] . ']' : ''))) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= esc($ln['unidadMedida']) ?></td>
                        <td class="text-right"><?= number_format((float) $ln['cantidadOrdenada'], 2) ?></td>
                        <td class="text-right">$<?= number_format((float) $ln['precioUnitario'], 2) ?></td>
                        <td class="text-right"><?= number_format((float) $ln['porcentajeDescuento'], 2) ?>%</td>
                        <td class="text-right"><?= number_format((float) $ln['porcentajeIVA'], 2) ?>%</td>
                        <td class="text-right"><strong>$<?= number_format((float) $ln['total'], 2) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals-wrap">
            <div class="notes-col">
                <?php if (!empty($orden['observacionesProveedor'])): ?>
                    <div class="box" style="margin-bottom: 10px;">
                        <h4><?= esc(lang('compras.fields.observacionesProveedor')) ?></h4>
                        <div><?= nl2br(esc($orden['observacionesProveedor'])) ?></div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($orden['terminosCondiciones'])): ?>
                    <div class="box">
                        <h4><?= esc(lang('compras.fields.terminosCondiciones')) ?></h4>
                        <div class="muted"><?= nl2br(esc($orden['terminosCondiciones'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="totals-col">
                <table class="totals">
                    <tr>
                        <td><?= esc(lang('compras.fields.subtotal')) ?>:</td>
                        <td class="text-right">$<?= number_format((float) $orden['subtotal'], 2) ?></td>
                    </tr>
                    <?php if ((float) $orden['descuentoTotal'] > 0): ?>
                        <tr>
                            <td><?= esc(lang('compras.fields.descuentoTotal')) ?>:</td>
                            <td class="text-right">-$<?= number_format((float) $orden['descuentoTotal'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ((float) $orden['iepsTotal'] > 0): ?>
                        <tr>
                            <td><?= esc(lang('compras.fields.iepsTotal')) ?>:</td>
                            <td class="text-right">$<?= number_format((float) $orden['iepsTotal'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td><?= esc(lang('compras.fields.impuestosTotal')) ?>:</td>
                        <td class="text-right">$<?= number_format((float) $orden['impuestosTotal'], 2) ?></td>
                    </tr>
                    <?php if ((float) $orden['retencionIVATotal'] > 0): ?>
                        <tr>
                            <td><?= esc(lang('compras.fields.retencionIVATotal')) ?>:</td>
                            <td class="text-right">-$<?= number_format((float) $orden['retencionIVATotal'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ((float) $orden['retencionISRTotal'] > 0): ?>
                        <tr>
                            <td><?= esc(lang('compras.fields.retencionISRTotal')) ?>:</td>
                            <td class="text-right">-$<?= number_format((float) $orden['retencionISRTotal'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ((float) $orden['gastosEnvio'] > 0 || (float) $orden['otrosGastos'] > 0): ?>
                        <tr>
                            <td><?= esc(lang('compras.fields.gastosEnvio')) ?> / <?= esc(lang('compras.fields.otrosGastos')) ?>:</td>
                            <td class="text-right">$<?= number_format((float) $orden['gastosEnvio'] + (float) $orden['otrosGastos'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="grand">
                        <td><?= esc(lang('compras.fields.total')) ?> (<?= esc($orden['moneda'] ?: 'MXN') ?>):</td>
                        <td class="text-right">$<?= number_format((float) $orden['total'], 2) ?></td>
                    </tr>
                    <?php if ((float) $orden['anticipoMonto'] > 0): ?>
                        <tr>
                            <td class="muted"><?= esc(lang('compras.fields.anticipoMonto')) ?>:</td>
                            <td class="text-right muted">$<?= number_format((float) $orden['anticipoMonto'], 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong><?= esc(lang('compras.fields.saldoPendiente')) ?>:</strong></td>
                            <td class="text-right"><strong>$<?= number_format((float) $orden['saldoPendiente'], 2) ?></strong></td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="signatures">
            <div class="sig-line"><?= esc(lang('compras.fields.comprador')) ?></div>
            <div class="sig-line"><?= esc(lang('compras.fields.aprobador')) ?></div>
            <div class="sig-line"><?= esc(lang('compras.fields.proveedor')) ?></div>
        </div>
    </div>
</body>
</html>