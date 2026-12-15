<!-- Modal Crear / Editar Cotización de Compra -->
<div class="modal fade" id="modalCotizacionCompra" tabindex="-1" role="dialog" aria-labelledby="modalCotTitle" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="max-width: 96%;">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title" id="modalCotTitle">
                    <i class="fas fa-file-signature mr-1"></i> <?= lang('compras.cotizaciones.createEdit') ?>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <!-- Barra rápida para importar desde Pedido de Compra -->
                <div class="alert alert-light border py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center" id="cotImportBar">
                    <div class="small text-muted">
                        <i class="fas fa-link text-info mr-1"></i>
                        <strong><?= lang('compras.cotizaciones.copyFromReq') ?>:</strong>
                        Seleccione un Pedido de Compra abierto para precargar sus partidas y enlazarlo al Mapa de Relaciones.
                    </div>
                    <div class="form-inline mt-2 mt-md-0">
                        <select id="cotSelectOpenReq" class="form-control form-control-sm mr-2" style="min-width: 260px;">
                            <option value="0">-- <?= lang('compras.requisiciones.singular') ?> --</option>
                        </select>
                        <button type="button" class="btn btn-outline-info btn-sm" id="btnCotImportReq">
                            <i class="fas fa-download mr-1"></i> <?= lang('compras.buttons.copyFrom') ?>
                        </button>
                    </div>
                </div>

                <ul class="nav nav-tabs mb-3" id="cotTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#cotPaneGeneral" role="tab">
                            <i class="fas fa-info-circle mr-1"></i> <?= lang('compras.tabs.general') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#cotPaneLines" role="tab">
                            <i class="fas fa-list-ol mr-1"></i> <?= lang('compras.tabs.lines') ?>
                            <span class="badge badge-info ml-1" id="cotBadgeLinesCount">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#cotPaneCommercial" role="tab">
                            <i class="fas fa-handshake mr-1"></i> <?= lang('compras.tabs.commercial') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#cotPaneNotes" role="tab">
                            <i class="fas fa-sticky-note mr-1"></i> <?= lang('compras.tabs.notes') ?>
                        </a>
                    </li>
                </ul>

                <form id="form-cotizacion" autocomplete="off">
                    <input type="hidden" id="idCotizacion" name="idCotizacion" value="0">

                    <div class="tab-content">
                        <!-- TAB 1: DATOS GENERALES -->
                        <div class="tab-pane fade show active" id="cotPaneGeneral" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.empresa') ?> <span class="text-danger">*</span></label>
                                    <select id="cotIdEmpresa" name="idEmpresa" class="form-control form-control-sm">
                                        <option value="0">-- <?= lang('compras.fields.empresa') ?> --</option>
                                        <?php foreach ($empresas as $emp): ?>
                                            <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.serie') ?></label>
                                    <input type="text" id="cotSerie" name="serie" class="form-control form-control-sm text-uppercase" value="COT" maxlength="16">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.codigo') ?></label>
                                    <input type="text" id="cotCodigo" class="form-control form-control-sm bg-light" readonly placeholder="Auto">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.referenciaProveedor') ?></label>
                                    <input type="text" id="cotReferenciaProveedor" name="referenciaProveedor" class="form-control form-control-sm" placeholder="Folio Prov.">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.estatus') ?></label>
                                    <select id="cotEstatus" name="estatus" class="form-control form-control-sm">
                                        <option value="borrador"><?= lang('compras.status.borrador') ?></option>
                                        <option value="enviada"><?= lang('compras.status.enviada') ?></option>
                                        <option value="recibida"><?= lang('compras.status.recibida') ?></option>
                                        <option value="en_evaluacion"><?= lang('compras.status.en_evaluacion') ?></option>
                                        <option value="ganadora"><?= lang('compras.status.ganadora') ?></option>
                                        <option value="rechazada"><?= lang('compras.status.rechazada') ?></option>
                                        <option value="vencida"><?= lang('compras.status.vencida') ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proveedor') ?> <span class="text-danger">*</span></label>
                                    <select id="cotIdProveedor" name="idProveedor" class="form-control form-control-sm"></select>
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.contactoProveedor') ?></label>
                                    <input type="text" id="cotContactoProveedor" name="contactoProveedor" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.emailProveedor') ?></label>
                                    <input type="email" id="cotEmailProveedor" name="emailProveedor" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.telefonoProveedor') ?></label>
                                    <input type="text" id="cotTelefonoProveedor" name="telefonoProveedor" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaDocumento') ?> <span class="text-danger">*</span></label>
                                    <input type="date" id="cotFechaDocumento" name="fechaDocumento" class="form-control form-control-sm" value="<?= esc($fecha) ?>">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaVigencia') ?></label>
                                    <input type="date" id="cotFechaVigencia" name="fechaVigencia" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaEntregaEstimada') ?></label>
                                    <input type="date" id="cotFechaEntregaEstimada" name="fechaEntregaEstimada" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tiempoEntregaDias') ?></label>
                                    <input type="number" min="0" id="cotTiempoEntregaDias" name="tiempoEntregaDias" class="form-control form-control-sm text-right" value="0">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.departamento') ?></label>
                                    <input type="text" id="cotDepartamento" name="departamento" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.centroCosto') ?></label>
                                    <input type="text" id="cotCentroCosto" name="centroCosto" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proyectoObra') ?></label>
                                    <input type="text" id="cotProyectoObra" name="proyectoObra" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.almacenDestino') ?></label>
                                    <select id="cotIdAlmacenDestino" name="idAlmacenDestino" class="form-control form-control-sm"></select>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: PARTIDAS -->
                        <div class="tab-pane fade" id="cotPaneLines" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">
                                    <i class="fas fa-calculator mr-1"></i> Capture precios cotizados, descuentos, IVA, retenciones e IEPS por partida.
                                </span>
                                <button type="button" class="btn btn-success btn-sm" id="btnAddCotLine">
                                    <i class="fas fa-plus mr-1"></i> <?= lang('compras.buttons.addLine') ?>
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm mb-2" id="tableCotLines">
                                    <thead class="thead-light small">
                                        <tr>
                                            <th style="width: 32px;">#</th>
                                            <th style="width: 105px;"><?= lang('compras.fields.codigoProducto') ?></th>
                                            <th><?= lang('compras.fields.descripcion') ?></th>
                                            <th style="width: 72px;"><?= lang('compras.fields.unidadMedida') ?></th>
                                            <th style="width: 85px;"><?= lang('compras.fields.cantidad') ?></th>
                                            <th style="width: 105px;"><?= lang('compras.fields.precioUnitario') ?></th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeDescuento') ?></th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeIVA') ?></th>
                                            <th style="width: 105px;">Ret. IVA / ISR %</th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeIEPS') ?></th>
                                            <th style="width: 105px;" class="text-right"><?= lang('compras.fields.total') ?></th>
                                            <th style="width: 36px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCotLines"></tbody>
                                </table>
                            </div>

                            <!-- Totales globales -->
                            <div class="row mt-2">
                                <div class="col-md-7">
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.descuentoGeneralPorc') ?></label>
                                            <input type="number" step="0.01" min="0" max="100" id="cotDescuentoGeneralPorc" name="descuentoGeneralPorc" class="form-control form-control-sm text-right cot-calc-global" value="0">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.gastosAdicionales') ?></label>
                                            <input type="number" step="0.01" min="0" id="cotGastosAdicionales" name="gastosAdicionales" class="form-control form-control-sm text-right cot-calc-global" value="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <table class="table table-sm table-borderless bg-light rounded border small mb-0">
                                        <tr>
                                            <td class="font-weight-bold"><?= lang('compras.fields.subtotal') ?>:</td>
                                            <td class="text-right font-weight-bold" id="cotSumSubtotal">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.descuentoTotal') ?>:</td>
                                            <td class="text-right text-danger" id="cotSumDescuento">-$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.iepsTotal') ?> / <?= lang('compras.fields.impuestosTotal') ?>:</td>
                                            <td class="text-right" id="cotSumImpuestos">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.retencionIVATotal') ?> / <?= lang('compras.fields.retencionISRTotal') ?>:</td>
                                            <td class="text-right text-warning" id="cotSumRetenciones">-$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.gastosAdicionales') ?>:</td>
                                            <td class="text-right" id="cotSumGastos">$0.00</td>
                                        </tr>
                                        <tr class="border-top">
                                            <td class="font-weight-bold h6 mb-0"><?= lang('compras.fields.total') ?>:</td>
                                            <td class="text-right font-weight-bold h6 text-info mb-0" id="cotSumTotal">$0.00</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: CONDICIONES COMERCIALES Y FISCALES -->
                        <div class="tab-pane fade" id="cotPaneCommercial" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.moneda') ?></label>
                                    <select id="cotMoneda" name="moneda" class="form-control form-control-sm">
                                        <option value="MXN" selected>MXN - Peso Mexicano</option>
                                        <option value="USD">USD - US Dollar</option>
                                        <option value="EUR">EUR - Euro</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCambio') ?></label>
                                    <input type="number" step="0.0001" min="0.0001" id="cotTipoCambio" name="tipoCambio" class="form-control form-control-sm text-right" value="1.0000">
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.diasCredito') ?></label>
                                    <input type="number" min="0" id="cotDiasCredito" name="diasCredito" class="form-control form-control-sm text-right" value="0">
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCompra') ?></label>
                                    <select id="cotTipoCompra" name="tipoCompra" class="form-control form-control-sm">
                                        <option value="articulos"><?= lang('compras.purchaseType.articulos') ?></option>
                                        <option value="servicios"><?= lang('compras.purchaseType.servicios') ?></option>
                                        <option value="activos"><?= lang('compras.purchaseType.activos') ?></option>
                                        <option value="obra"><?= lang('compras.purchaseType.obra') ?></option>
                                        <option value="mixto"><?= lang('compras.purchaseType.mixto') ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.condicionesPago') ?></label>
                                    <input type="text" id="cotCondicionesPago" name="condicionesPago" class="form-control form-control-sm" placeholder="Ej. 50% anticipo / 50% contra entrega">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.formaPago') ?></label>
                                    <input type="text" id="cotFormaPago" name="formaPago" class="form-control form-control-sm" placeholder="03">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.metodoPago') ?></label>
                                    <input type="text" id="cotMetodoPago" name="metodoPago" class="form-control form-control-sm" placeholder="PUE / PPD">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.usoCFDI') ?></label>
                                    <input type="text" id="cotUsoCFDI" name="usoCFDI" class="form-control form-control-sm" placeholder="G03">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.incoterm') ?></label>
                                    <input type="text" id="cotIncoterm" name="incoterm" class="form-control form-control-sm" placeholder="EXW / FOB / DDP">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.lugarEntrega') ?></label>
                                    <input type="text" id="cotLugarEntrega" name="lugarEntrega" class="form-control form-control-sm">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.garantia') ?></label>
                                    <input type="text" id="cotGarantia" name="garantia" class="form-control form-control-sm" placeholder="Ej. 12 meses contra defectos de fabricación">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: NOTAS Y EVALUACIÓN -->
                        <div class="tab-pane fade" id="cotPaneNotes" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.calificacionEvaluacion') ?> (0-5)</label>
                                    <select id="cotCalificacion" name="calificacionEvaluacion" class="form-control form-control-sm">
                                        <option value="0">Sin evaluar</option>
                                        <option value="5">5 - Excelente</option>
                                        <option value="4">4 - Muy buena</option>
                                        <option value="3">3 - Buena</option>
                                        <option value="2">2 - Regular</option>
                                        <option value="1">1 - Baja</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-9">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.adjuntoUrl') ?></label>
                                    <input type="url" id="cotAdjuntoUrl" name="adjuntoUrl" class="form-control form-control-sm" placeholder="https://...">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.motivoSeleccionRechazo') ?></label>
                                <textarea id="cotMotivoSeleccionRechazo" name="motivoSeleccionRechazo" rows="2" class="form-control form-control-sm"></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.observacionesProveedor') ?></label>
                                    <textarea id="cotObservacionesProveedor" name="observacionesProveedor" rows="3" class="form-control form-control-sm"></textarea>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.observacionesInternas') ?></label>
                                    <textarea id="cotObservacionesInternas" name="observacionesInternas" rows="3" class="form-control form-control-sm"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm d-none" id="btnCotModalMapa">
                        <i class="fas fa-project-diagram mr-1"></i> <?= lang('compras.buttons.viewMap') ?>
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm d-none" id="btnCotModalLog">
                        <i class="fas fa-history mr-1"></i> <?= lang('compras.buttons.viewLog') ?>
                    </button>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> <?= lang('compras.buttons.close') ?>
                    </button>
                    <button type="button" class="btn btn-info btn-sm" id="btnSaveCotizacion">
                        <i class="fas fa-save mr-1"></i> <?= lang('compras.buttons.save') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->section('js') ?>
<script>
    $(function () {
        $('#cotIdEmpresa').select2({
            dropdownParent: $('#modalCotizacionCompra'),
            width: '100%'
        });

        $('#cotIdProveedor').select2({
            dropdownParent: $('#modalCotizacionCompra'),
            width: '100%',
            allowClear: true,
            placeholder: '-- <?= lang('compras.fields.proveedor') ?> --',
            ajax: {
                url: '<?= base_url('admin/proveedores/getProveedoresAjax') ?>',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        searchTerm: params.term || '',
                        idEmpresa: $('#cotIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || response || [] };
                }
            }
        });

        $('#cotIdAlmacenDestino').select2({
            dropdownParent: $('#modalCotizacionCompra'),
            width: '100%',
            allowClear: true,
            placeholder: '-- <?= lang('compras.fields.almacenDestino') ?> --',
            ajax: {
                url: '<?= base_url('admin/compras/getAlmacenesAjax') ?>',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        searchTerm: params.term || '',
                        idEmpresa: $('#cotIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || [] };
                }
            }
        });
    });

    function loadOpenRequisicionesForCot(idEmpresa) {
        const $sel = $('#cotSelectOpenReq');
        $sel.html('<option value="0">-- <?= lang('compras.requisiciones.singular') ?> --</option>');

        $.get('<?= base_url('admin/requisiciones-compra/getOpenForCopy') ?>', { idEmpresa: idEmpresa || 0 }, function (resp) {
            const rows = resp.data || [];
            rows.forEach(function (r) {
                $sel.append(
                    `<option value="${r.id}">${escHtmlCot(r.codigo)} | ${escHtmlCot(r.nombreSolicitante || r.departamento || '')} (${r.lineasAbiertas} líneas)</option>`
                );
            });
        }, 'json');
    }

    $('#cotIdEmpresa').on('change', function () {
        loadOpenRequisicionesForCot($(this).val());
    });

    function importRequisicionIntoCotizacion(reqId) {
        if (!reqId || reqId <= 0) return;

        $.get('<?= base_url('admin/requisiciones-compra/getLinesForCopy') ?>/' + reqId, function (resp) {
            const h     = resp.header || {};
            const lines = resp.lineas || [];

            if (h.idEmpresa) {
                $('#cotIdEmpresa').val(h.idEmpresa).trigger('change');
            }
            if (h.departamento)  $('#cotDepartamento').val(h.departamento);
            if (h.centroCosto)   $('#cotCentroCosto').val(h.centroCosto);
            if (h.proyectoObra)  $('#cotProyectoObra').val(h.proyectoObra);
            if (h.lugarEntrega)  $('#cotLugarEntrega').val(h.lugarEntrega);
            if (h.moneda)        $('#cotMoneda').val(h.moneda);
            if (h.tipoCompra)    $('#cotTipoCompra').val(h.tipoCompra);

            // Limpiar fila vacía inicial si existe
            if ($('#tbodyCotLines tr').length === 1 && !$('#tbodyCotLines tr:first .cot-l-desc').val().trim()) {
                $('#tbodyCotLines').empty();
            }

            lines.forEach(function (ln) {
                buildCotLineRow({
                    baseType:            'requisicion',
                    baseId:              h.id,
                    baseLineId:          ln.id,
                    baseCodigo:          h.codigo || ('REQ-' + h.id),
                    tipoLinea:           ln.tipoLinea || 'articulo',
                    idProducto:          ln.idProducto,
                    codigoProducto:      ln.codigoProducto,
                    descripcion:         ln.descripcion,
                    especificaciones:    ln.especificaciones,
                    marca:               ln.marcaSugerida,
                    unidadMedida:        ln.unidadMedida || 'PZA',
                    cantidadCotizada:    ln.cantidadPendiente || ln.cantidadSolicitada,
                    precioUnitario:      ln.precioEstimado || 0,
                    porcentajeDescuento: ln.porcentajeDescuento || 0,
                    porcentajeIVA:       ln.porcentajeIVA ?? 16
                });
            });

            Toast.fire({ icon: 'success', title: '<?= lang('compras.msg.msg_copied_lines') ?>' });
            $('#cotTabs a[href="#cotPaneLines"]').tab('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    $('#btnCotImportReq').on('click', function () {
        const reqId = parseInt($('#cotSelectOpenReq').val() || '0', 10);
        if (reqId <= 0) {
            Toast.fire({ icon: 'warning', title: '<?= lang('compras.msg.msg_no_open_docs') ?>' });
            return;
        }
        importRequisicionIntoCotizacion(reqId);
    });

    function buildCotLineRow(line = {}) {
        const idx       = $('#tbodyCotLines tr').length + 1;
        const lockedOrd = parseFloat(line.cantidadOrdenada || 0) > 0;
        const baseBadge = line.baseCodigo
            ? `<span class="badge badge-info mb-1"><i class="fas fa-link mr-1"></i>${escHtmlCot(line.baseCodigo)}</span>`
            : '';

        const tr = `
            <tr data-line-id="${line.id || 0}"
                data-base-type="${escHtmlCot(line.baseType || '')}"
                data-base-id="${line.baseId || ''}"
                data-base-line-id="${line.baseLineId || ''}">
                <td class="text-center align-middle cot-line-num">${idx}</td>
                <td>
                    ${baseBadge}
                    <input type="hidden" class="cot-l-idprod" value="${line.idProducto || ''}">
                    <input type="hidden" class="cot-l-tipo" value="${escHtmlCot(line.tipoLinea || 'articulo')}">
                    <input type="text" class="form-control form-control-sm cot-l-cod mb-1" value="${escHtmlCot(line.codigoProducto || '')}" placeholder="SKU">
                    <input type="text" class="form-control form-control-sm cot-l-codprov" value="${escHtmlCot(line.codigoProveedor || '')}" placeholder="Cód. Prov.">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm cot-l-desc mb-1" value="${escHtmlCot(line.descripcion || '')}" placeholder="<?= lang('compras.fields.descripcion') ?>">
                    <div class="form-row">
                        <div class="col-6">
                            <input type="text" class="form-control form-control-sm cot-l-espec" value="${escHtmlCot(line.especificaciones || '')}" placeholder="<?= lang('compras.fields.especificaciones') ?>">
                        </div>
                        <div class="col-3">
                            <input type="text" class="form-control form-control-sm cot-l-marca" value="${escHtmlCot(line.marca || '')}" placeholder="<?= lang('compras.fields.marca') ?>">
                        </div>
                        <div class="col-3">
                            <input type="number" min="0" class="form-control form-control-sm cot-l-dias" value="${line.tiempoEntregaDias ?? 0}" title="<?= lang('compras.fields.tiempoEntregaDias') ?>" placeholder="Días">
                        </div>
                    </div>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm cot-l-um" value="${escHtmlCot(line.unidadMedida || 'PZA')}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-right cot-l-qty cot-calc" value="${line.cantidadCotizada ?? 1}">
                    ${lockedOrd ? `<small class="text-success d-block text-right">OC: ${parseFloat(line.cantidadOrdenada).toFixed(2)}</small>` : ''}
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-right cot-l-price cot-calc" value="${line.precioUnitario ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right cot-l-disc cot-calc" value="${line.porcentajeDescuento ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right cot-l-iva cot-calc" value="${line.porcentajeIVA ?? 16}">
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.01" min="0" max="100" class="form-control text-right cot-l-retiva cot-calc" value="${line.porcentajeRetIVA ?? 0}" title="Ret. IVA %">
                        <input type="number" step="0.01" min="0" max="100" class="form-control text-right cot-l-retisr cot-calc" value="${line.porcentajeRetISR ?? 0}" title="Ret. ISR %">
                    </div>
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right cot-l-ieps cot-calc" value="${line.porcentajeIEPS ?? 0}">
                </td>
                <td class="text-right align-middle font-weight-bold cot-l-total">$0.00</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-outline-danger btn-xs btnRemoveCotLine" ${lockedOrd ? 'disabled' : ''}>
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#tbodyCotLines').append(tr);
        recalcCotTotals();
    }

    function recalcCotTotals() {
        const descGralP = parseFloat($('#cotDescuentoGeneralPorc').val()) || 0;
        const gastos    = parseFloat($('#cotGastosAdicionales').val()) || 0;

        let sumSub      = 0;
        let sumDescLin  = 0;
        let sumImp      = 0;
        let sumRet      = 0;
        let count       = 0;

        $('#tbodyCotLines tr').each(function (i) {
            count++;
            $(this).find('.cot-line-num').text(i + 1);

            const qty    = parseFloat($(this).find('.cot-l-qty').val()) || 0;
            const price  = parseFloat($(this).find('.cot-l-price').val()) || 0;
            const discP  = parseFloat($(this).find('.cot-l-disc').val()) || 0;
            const ivaP   = parseFloat($(this).find('.cot-l-iva').val()) || 0;
            const rIvaP  = parseFloat($(this).find('.cot-l-retiva').val()) || 0;
            const rIsrP  = parseFloat($(this).find('.cot-l-retisr').val()) || 0;
            const iepsP  = parseFloat($(this).find('.cot-l-ieps').val()) || 0;

            const bruto      = qty * price;
            const descLin    = bruto * (discP / 100);
            const subLin     = bruto - descLin;
            const baseFiscal = subLin * (1 - (descGralP / 100));
            const ieps       = baseFiscal * (iepsP / 100);
            const iva        = (baseFiscal + ieps) * (ivaP / 100);
            const rIva       = baseFiscal * (rIvaP / 100);
            const rIsr       = baseFiscal * (rIsrP / 100);
            const totLin     = baseFiscal + ieps + iva - rIva - rIsr;

            sumSub     += subLin;
            sumDescLin += descLin;
            sumImp     += (ieps + iva);
            sumRet     += (rIva + rIsr);

            $(this).find('.cot-l-total').text('$' + fmtMoneyCot(totLin));
        });

        const descGralMonto = sumSub * (descGralP / 100);
        const totalDesc     = sumDescLin + descGralMonto;
        const totalFinal    = (sumSub - descGralMonto) + sumImp - sumRet + gastos;

        $('#cotBadgeLinesCount').text(count);
        $('#cotSumSubtotal').text('$' + fmtMoneyCot(sumSub));
        $('#cotSumDescuento').text('-$' + fmtMoneyCot(totalDesc));
        $('#cotSumImpuestos').text('$' + fmtMoneyCot(sumImp));
        $('#cotSumRetenciones').text('-$' + fmtMoneyCot(sumRet));
        $('#cotSumGastos').text('$' + fmtMoneyCot(gastos));
        $('#cotSumTotal').text('$' + fmtMoneyCot(totalFinal));
    }

    $('#btnAddCotLine').on('click', function () {
        buildCotLineRow();
    });

    $('#tbodyCotLines').on('input change', '.cot-calc', recalcCotTotals);
    $(document).on('input change', '.cot-calc-global', recalcCotTotals);

    $('#tbodyCotLines').on('click', '.btnRemoveCotLine', function () {
        $(this).closest('tr').remove();
        recalcCotTotals();
    });

    function setCotFormReadOnly(readOnly) {
        $('#form-cotizacion').find('input, select, textarea').not('#idCotizacion').prop('disabled', readOnly);
        $('#btnAddCotLine, .btnRemoveCotLine, #btnCotImportReq, #cotSelectOpenReq').prop('disabled', readOnly);
        if (readOnly) {
            $('#btnSaveCotizacion').hide();
        } else {
            $('#btnSaveCotizacion').show();
        }
    }

    function resetCotizacionModal() {
        setCotFormReadOnly(false);
        document.getElementById('form-cotizacion').reset();
        $('#idCotizacion').val('0');
        $('#cotCodigo').val('');
        $('#cotSerie').val('COT').prop('readonly', false);
        $('#cotFechaDocumento').val('<?= esc($fecha) ?>');
        $('#cotEstatus').val('borrador');
        $('#cotIdEmpresa').val('0').trigger('change');
        $('#cotIdProveedor').empty().trigger('change');
        $('#cotIdAlmacenDestino').empty().trigger('change');
        $('#cotMoneda').val('MXN');
        $('#cotTipoCambio').val('1.0000');
        $('#cotDescuentoGeneralPorc').val('0');
        $('#cotGastosAdicionales').val('0');
        $('#btnCotModalMapa, #btnCotModalLog').addClass('d-none');

        $('#tbodyCotLines').empty();
        buildCotLineRow();
        $('#cotTabs a:first').tab('show');
        loadOpenRequisicionesForCot(0);
    }

    $(document).on('click', '.btnAddCotizacion', function () {
        resetCotizacionModal();
        $('#modalCotTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.cotizaciones.add') ?>');
    });

    function openCotizacionModal(idCotizacion, readOnly) {
        resetCotizacionModal();
        $('#modalCotTitle').html(
            (readOnly ? '<i class="fas fa-eye mr-1"></i> <?= lang('compras.cotizaciones.view') ?>' : '<i class="fas fa-edit mr-1"></i> <?= lang('compras.cotizaciones.edit') ?>') +
            ' #' + idCotizacion
        );

        $.post('<?= base_url('admin/cotizaciones-compra/get') ?>', { idCotizacion: idCotizacion }, function (r) {
            $('#idCotizacion').val(r.id);
            $('#cotIdEmpresa').val(r.idEmpresa).trigger('change');
            $('#cotSerie').val(r.serie || 'COT').prop('readonly', true);
            $('#cotCodigo').val(r.codigo || '');
            $('#cotReferenciaProveedor').val(r.referenciaProveedor || '');
            $('#cotEstatus').val(r.estatus || 'borrador');

            if (r.idProveedor) {
                const opt = new Option(r.proveedorSelectLabel || r.nombreProveedor || ('#' + r.idProveedor), r.idProveedor, true, true);
                $('#cotIdProveedor').append(opt).trigger('change');
            }

            $('#cotContactoProveedor').val(r.contactoProveedor || '');
            $('#cotEmailProveedor').val(r.emailProveedor || '');
            $('#cotTelefonoProveedor').val(r.telefonoProveedor || '');
            $('#cotFechaDocumento').val(r.fechaDocumento || '');
            $('#cotFechaVigencia').val(r.fechaVigencia || '');
            $('#cotFechaEntregaEstimada').val(r.fechaEntregaEstimada || '');
            $('#cotTiempoEntregaDias').val(r.tiempoEntregaDias ?? 0);
            $('#cotDepartamento').val(r.departamento || '');
            $('#cotCentroCosto').val(r.centroCosto || '');
            $('#cotProyectoObra').val(r.proyectoObra || '');
            $('#cotTipoCompra').val(r.tipoCompra || 'articulos');
            $('#cotMoneda').val(r.moneda || 'MXN');
            $('#cotTipoCambio').val(r.tipoCambio || '1.0000');
            $('#cotDiasCredito').val(r.diasCredito ?? 0);
            $('#cotCondicionesPago').val(r.condicionesPago || '');
            $('#cotFormaPago').val(r.formaPago || '');
            $('#cotMetodoPago').val(r.metodoPago || '');
            $('#cotUsoCFDI').val(r.usoCFDI || '');
            $('#cotIncoterm').val(r.incoterm || '');
            $('#cotLugarEntrega').val(r.lugarEntrega || '');
            $('#cotGarantia').val(r.garantia || '');
            $('#cotDescuentoGeneralPorc').val(r.descuentoGeneralPorc ?? 0);
            $('#cotGastosAdicionales').val(r.gastosAdicionales ?? 0);
            $('#cotCalificacion').val(r.calificacionEvaluacion ?? 0);
            $('#cotAdjuntoUrl').val(r.adjuntoUrl || '');
            $('#cotMotivoSeleccionRechazo').val(r.motivoSeleccionRechazo || '');
            $('#cotObservacionesProveedor').val(r.observacionesProveedor || '');
            $('#cotObservacionesInternas').val(r.observacionesInternas || '');

            if (PERMISOS_COT.mapa) {
                $('#btnCotModalMapa').removeClass('d-none').off('click').on('click', function () {
                    openComprasRelationshipMap('cotizacion', r.id);
                });
            }
            if (PERMISOS_COT.log) {
                $('#btnCotModalLog').removeClass('d-none').off('click').on('click', function () {
                    openComprasAuditLog('<?= base_url('admin/cotizaciones-compra/getLog') ?>/' + r.id);
                });
            }

            $('#tbodyCotLines').empty();
            if (r.lineas && r.lineas.length) {
                r.lineas.forEach(function (ln) { buildCotLineRow(ln); });
            } else {
                buildCotLineRow();
            }

            const locked = ['ordenada', 'cancelada'].includes(r.estatus);
            setCotFormReadOnly(readOnly || locked);
            $('#modalCotizacionCompra').modal('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    // Guardar cotización
    $('#btnSaveCotizacion').on('click', function () {
        const idEmpresa   = $('#cotIdEmpresa').val();
        const idProveedor = $('#cotIdProveedor').val();

        if (!idEmpresa || idEmpresa === '0') {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_company_required') ?>' });
            $('#cotTabs a[href="#cotPaneGeneral"]').tab('show');
            return;
        }
        if (!idProveedor || idProveedor === '0') {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_supplier_required') ?>' });
            $('#cotTabs a[href="#cotPaneGeneral"]').tab('show');
            return;
        }

        const lineas = [];
        $('#tbodyCotLines tr').each(function () {
            const desc = ($(this).find('.cot-l-desc').val() || '').trim();
            if (!desc) return;
            lineas.push({
                id:                  $(this).data('line-id') || 0,
                baseType:            $(this).data('base-type') || null,
                baseId:              $(this).data('base-id') || null,
                baseLineId:          $(this).data('base-line-id') || null,
                tipoLinea:           $(this).find('.cot-l-tipo').val() || 'articulo',
                idProducto:          $(this).find('.cot-l-idprod').val() || null,
                codigoProducto:      $(this).find('.cot-l-cod').val(),
                codigoProveedor:     $(this).find('.cot-l-codprov').val(),
                descripcion:         desc,
                especificaciones:    $(this).find('.cot-l-espec').val(),
                marca:               $(this).find('.cot-l-marca').val(),
                tiempoEntregaDias:   parseInt($(this).find('.cot-l-dias').val() || '0', 10),
                unidadMedida:        $(this).find('.cot-l-um').val() || 'PZA',
                cantidadCotizada:    parseFloat($(this).find('.cot-l-qty').val()) || 1,
                precioUnitario:      parseFloat($(this).find('.cot-l-price').val()) || 0,
                porcentajeDescuento: parseFloat($(this).find('.cot-l-disc').val()) || 0,
                porcentajeIVA:       parseFloat($(this).find('.cot-l-iva').val()) || 0,
                porcentajeRetIVA:    parseFloat($(this).find('.cot-l-retiva').val()) || 0,
                porcentajeRetISR:    parseFloat($(this).find('.cot-l-retisr').val()) || 0,
                porcentajeIEPS:      parseFloat($(this).find('.cot-l-ieps').val()) || 0
            });
        });

        if (lineas.length === 0) {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_lines_required') ?>' });
            $('#cotTabs a[href="#cotPaneLines"]').tab('show');
            return;
        }

        const $btn = $('#btnSaveCotizacion');
        $btn.prop('disabled', true);

        const formData = new FormData(document.getElementById('form-cotizacion'));
        formData.append('lineas', JSON.stringify(lineas));

        $.ajax({
            url: '<?= base_url('admin/cotizaciones-compra/save') ?>',
            method: 'POST',
            data: formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json'
        }).done(function (resp) {
            $btn.prop('disabled', false);
            Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_insert') ?>' });
            tableCotizaciones.ajax.reload(null, false);
            $('#modalCotizacionCompra').modal('hide');
        }).fail(function (xhr) {
            $btn.prop('disabled', false);
            let msg = '<?= lang('compras.msg.msg_comm_error') ?>';
            if (xhr.responseJSON && xhr.responseJSON.messages) {
                msg = typeof xhr.responseJSON.messages === 'string'
                    ? xhr.responseJSON.messages
                    : Object.values(xhr.responseJSON.messages).join(' | ');
            }
            Toast.fire({ icon: 'error', title: msg });
        });
    });
</script>
<?= $this->endSection() ?>