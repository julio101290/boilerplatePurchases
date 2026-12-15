<!-- Modal Crear / Editar Pedido de Compra (Requisición) -->
<div class="modal fade" id="modalRequisicionCompra" tabindex="-1" role="dialog" aria-labelledby="modalReqTitle" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="max-width: 95%;">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title" id="modalReqTitle">
                    <i class="fas fa-clipboard-list mr-1"></i> <?= lang('compras.requisiciones.createEdit') ?>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" id="reqTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#reqPaneGeneral" role="tab">
                            <i class="fas fa-info-circle mr-1"></i> <?= lang('compras.tabs.general') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#reqPaneLines" role="tab">
                            <i class="fas fa-list-ol mr-1"></i> <?= lang('compras.tabs.lines') ?>
                            <span class="badge badge-primary ml-1" id="reqBadgeLinesCount">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#reqPaneNotes" role="tab">
                            <i class="fas fa-sticky-note mr-1"></i> <?= lang('compras.tabs.notes') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#reqPaneApproval" role="tab">
                            <i class="fas fa-user-check mr-1"></i> <?= lang('compras.tabs.approval') ?>
                        </a>
                    </li>
                </ul>

                <form id="form-requisicion" autocomplete="off">
                    <input type="hidden" id="idRequisicion" name="idRequisicion" value="0">
                    <input type="hidden" id="reqIdSolicitante" name="idSolicitante" value="<?= esc($usuario['id'] ?? 0) ?>">

                    <div class="tab-content">
                        <!-- TAB 1: DATOS GENERALES -->
                        <div class="tab-pane fade show active" id="reqPaneGeneral" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.empresa') ?> <span class="text-danger">*</span></label>
                                    <select id="reqIdEmpresa" name="idEmpresa" class="form-control form-control-sm">
                                        <option value="0">-- <?= lang('compras.fields.empresa') ?> --</option>
                                        <?php foreach ($empresas as $emp): ?>
                                            <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.serie') ?></label>
                                    <input type="text" id="reqSerie" name="serie" class="form-control form-control-sm text-uppercase" value="REQ" maxlength="16">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.codigo') ?></label>
                                    <input type="text" id="reqCodigo" class="form-control form-control-sm bg-light" readonly placeholder="Auto">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.prioridad') ?></label>
                                    <select id="reqPrioridad" name="prioridad" class="form-control form-control-sm">
                                        <option value="baja"><?= lang('compras.priority.baja') ?></option>
                                        <option value="normal" selected><?= lang('compras.priority.normal') ?></option>
                                        <option value="alta"><?= lang('compras.priority.alta') ?></option>
                                        <option value="urgente"><?= lang('compras.priority.urgente') ?></option>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCompra') ?></label>
                                    <select id="reqTipoCompra" name="tipoCompra" class="form-control form-control-sm">
                                        <option value="articulos"><?= lang('compras.purchaseType.articulos') ?></option>
                                        <option value="servicios"><?= lang('compras.purchaseType.servicios') ?></option>
                                        <option value="activos"><?= lang('compras.purchaseType.activos') ?></option>
                                        <option value="obra"><?= lang('compras.purchaseType.obra') ?></option>
                                        <option value="mixto"><?= lang('compras.purchaseType.mixto') ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaDocumento') ?> <span class="text-danger">*</span></label>
                                    <input type="date" id="reqFechaDocumento" name="fechaDocumento" class="form-control form-control-sm" value="<?= esc($fecha) ?>">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaNecesaria') ?></label>
                                    <input type="date" id="reqFechaNecesaria" name="fechaNecesaria" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaVencimiento') ?></label>
                                    <input type="date" id="reqFechaVencimiento" name="fechaVencimiento" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.solicitante') ?></label>
                                    <input type="text" id="reqNombreSolicitante" name="nombreSolicitante" class="form-control form-control-sm" value="<?= esc($usuario['name'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.departamento') ?></label>
                                    <input type="text" id="reqDepartamento" name="departamento" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.centroCosto') ?></label>
                                    <input type="text" id="reqCentroCosto" name="centroCosto" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proyectoObra') ?></label>
                                    <input type="text" id="reqProyectoObra" name="proyectoObra" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.almacenDestino') ?></label>
                                    <select id="reqIdAlmacenDestino" name="idAlmacenDestino" class="form-control form-control-sm"></select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proveedorSugerido') ?></label>
                                    <select id="reqIdProveedorSugerido" name="idProveedorSugerido" class="form-control form-control-sm"></select>
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.moneda') ?></label>
                                    <select id="reqMoneda" name="moneda" class="form-control form-control-sm">
                                        <option value="MXN" selected>MXN - Peso Mexicano</option>
                                        <option value="USD">USD - US Dollar</option>
                                        <option value="EUR">EUR - Euro</option>
                                    </select>
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCambio') ?></label>
                                    <input type="number" step="0.0001" min="0.0001" id="reqTipoCambio" name="tipoCambio" class="form-control form-control-sm text-right" value="1.0000">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: PARTIDAS / CONCEPTOS -->
                        <div class="tab-pane fade" id="reqPaneLines" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">
                                    <i class="fas fa-info-circle mr-1"></i> Capture los artículos o servicios requeridos. Los importes estimados se calculan automáticamente.
                                </span>
                                <button type="button" class="btn btn-success btn-sm" id="btnAddReqLine">
                                    <i class="fas fa-plus mr-1"></i> <?= lang('compras.buttons.addLine') ?>
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm mb-2" id="tableReqLines">
                                    <thead class="thead-light small">
                                        <tr>
                                            <th style="width: 35px;">#</th>
                                            <th style="width: 95px;"><?= lang('compras.fields.tipoLinea') ?></th>
                                            <th style="width: 110px;"><?= lang('compras.fields.codigoProducto') ?></th>
                                            <th><?= lang('compras.fields.descripcion') ?> / <?= lang('compras.fields.especificaciones') ?></th>
                                            <th style="width: 80px;"><?= lang('compras.fields.unidadMedida') ?></th>
                                            <th style="width: 95px;"><?= lang('compras.fields.cantidad') ?></th>
                                            <th style="width: 110px;"><?= lang('compras.fields.precioEstimado') ?></th>
                                            <th style="width: 75px;"><?= lang('compras.fields.porcentajeDescuento') ?></th>
                                            <th style="width: 75px;"><?= lang('compras.fields.porcentajeIVA') ?></th>
                                            <th style="width: 115px;" class="text-right"><?= lang('compras.fields.total') ?></th>
                                            <th style="width: 40px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyReqLines"></tbody>
                                </table>
                            </div>

                            <!-- Totales estimados -->
                            <div class="row justify-content-end mt-2">
                                <div class="col-md-4">
                                    <table class="table table-sm table-borderless bg-light rounded border small mb-0">
                                        <tr>
                                            <td class="font-weight-bold"><?= lang('compras.fields.subtotalEstimado') ?>:</td>
                                            <td class="text-right font-weight-bold" id="reqSumSubtotal">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.descuentoTotal') ?>:</td>
                                            <td class="text-right text-danger" id="reqSumDescuento">-$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.impuestosTotal') ?>:</td>
                                            <td class="text-right" id="reqSumIVA">$0.00</td>
                                        </tr>
                                        <tr class="border-top">
                                            <td class="font-weight-bold h6 mb-0"><?= lang('compras.fields.totalEstimado') ?>:</td>
                                            <td class="text-right font-weight-bold h6 text-primary mb-0" id="reqSumTotal">$0.00</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: NOTAS Y ADJUNTOS -->
                        <div class="tab-pane fade" id="reqPaneNotes" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.lugarEntrega') ?></label>
                                    <input type="text" id="reqLugarEntrega" name="lugarEntrega" class="form-control form-control-sm">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.adjuntoUrl') ?></label>
                                    <input type="url" id="reqAdjuntoUrl" name="adjuntoUrl" class="form-control form-control-sm" placeholder="https://...">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.justificacion') ?></label>
                                <textarea id="reqJustificacion" name="justificacion" rows="3" class="form-control form-control-sm"></textarea>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.observaciones') ?></label>
                                <textarea id="reqObservaciones" name="observaciones" rows="3" class="form-control form-control-sm"></textarea>
                            </div>
                        </div>

                        <!-- TAB 4: APROBACIÓN Y CONTROL -->
                        <div class="tab-pane fade" id="reqPaneApproval" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="callout callout-info py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.estatus') ?></small>
                                        <div id="reqInfoEstatus" class="mt-1"><span class="badge badge-secondary"><?= lang('compras.status.borrador') ?></span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="callout callout-success py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.estatusAprobacion') ?></small>
                                        <strong id="reqInfoAprobacion"><?= lang('compras.approvalStatus.pendiente') ?></strong>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="callout callout-secondary py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.fechaAprobacion') ?></small>
                                        <strong id="reqInfoFechaAprobacion">—</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-danger d-none" id="reqBoxMotivoRechazo">
                                <strong><?= lang('compras.fields.motivoRechazo') ?>:</strong> <span id="reqTxtMotivoRechazo"></span>
                            </div>

                            <div class="alert alert-warning d-none" id="reqBoxMotivoCancelacion">
                                <strong><?= lang('compras.fields.motivoCancelacion') ?>:</strong> <span id="reqTxtMotivoCancelacion"></span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm d-none" id="btnReqModalMapa">
                        <i class="fas fa-project-diagram mr-1"></i> <?= lang('compras.buttons.viewMap') ?>
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm d-none" id="btnReqModalLog">
                        <i class="fas fa-history mr-1"></i> <?= lang('compras.buttons.viewLog') ?>
                    </button>
                </div>

                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> <?= lang('compras.buttons.close') ?>
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm btnSaveReqAction" data-accion="borrador" id="btnSaveReqDraft">
                        <i class="fas fa-save mr-1"></i> <?= lang('compras.buttons.saveDraft') ?>
                    </button>
                    <button type="button" class="btn btn-primary btn-sm btnSaveReqAction" data-accion="enviar_aprobacion" id="btnSaveReqSubmit">
                        <i class="fas fa-paper-plane mr-1"></i> <?= lang('compras.buttons.sendApproval') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->section('js') ?>
<script>
    $(function () {
        $('#reqIdEmpresa').select2({
            dropdownParent: $('#modalRequisicionCompra'),
            width: '100%'
        });

        $('#reqIdProveedorSugerido').select2({
            dropdownParent: $('#modalRequisicionCompra'),
            width: '100%',
            allowClear: true,
            placeholder: '-- <?= lang('compras.fields.proveedorSugerido') ?> --',
            ajax: {
                url: '<?= base_url('admin/proveedores/getProveedoresAjax') ?>',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        searchTerm: params.term || '',
                        idEmpresa: $('#reqIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || response || [] };
                }
            }
        });

        $('#reqIdAlmacenDestino').select2({
            dropdownParent: $('#modalRequisicionCompra'),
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
                        idEmpresa: $('#reqIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || [] };
                }
            }
        });
    });

    function buildReqLineRow(line = {}) {
        const idx       = $('#tbodyReqLines tr').length + 1;
        const tipoLinea = line.tipoLinea || 'articulo';
        const lockedOrd = parseFloat(line.cantidadOrdenada || 0) > 0;

        const tr = `
            <tr data-line-id="${line.id || 0}">
                <td class="text-center align-middle req-line-num">${idx}</td>
                <td>
                    <select class="form-control form-control-sm req-l-tipo">
                        <option value="articulo" ${tipoLinea === 'articulo' ? 'selected' : ''}><?= lang('compras.lineType.articulo') ?></option>
                        <option value="servicio" ${tipoLinea === 'servicio' ? 'selected' : ''}><?= lang('compras.lineType.servicio') ?></option>
                        <option value="texto" ${tipoLinea === 'texto' ? 'selected' : ''}><?= lang('compras.lineType.texto') ?></option>
                    </select>
                </td>
                <td>
                    <input type="hidden" class="req-l-idprod" value="${line.idProducto || ''}">
                    <input type="text" class="form-control form-control-sm req-l-cod" value="${escHtmlReq(line.codigoProducto || '')}" placeholder="SKU">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm req-l-desc mb-1" value="${escHtmlReq(line.descripcion || '')}" placeholder="<?= lang('compras.fields.descripcion') ?>">
                    <div class="form-row">
                        <div class="col-6">
                            <input type="text" class="form-control form-control-sm req-l-espec" value="${escHtmlReq(line.especificaciones || '')}" placeholder="<?= lang('compras.fields.especificaciones') ?>">
                        </div>
                        <div class="col-3">
                            <input type="text" class="form-control form-control-sm req-l-marca" value="${escHtmlReq(line.marcaSugerida || '')}" placeholder="<?= lang('compras.fields.marcaSugerida') ?>">
                        </div>
                        <div class="col-3">
                            <input type="date" class="form-control form-control-sm req-l-fecha" value="${escHtmlReq(line.fechaRequerida || '')}" title="<?= lang('compras.fields.fechaRequerida') ?>">
                        </div>
                    </div>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm req-l-um" value="${escHtmlReq(line.unidadMedida || 'PZA')}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-right req-l-qty req-calc" value="${line.cantidadSolicitada ?? 1}">
                    ${lockedOrd ? `<small class="text-info d-block text-right">OC: ${parseFloat(line.cantidadOrdenada).toFixed(2)}</small>` : ''}
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-right req-l-price req-calc" value="${line.precioEstimado ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right req-l-disc req-calc" value="${line.porcentajeDescuento ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right req-l-iva req-calc" value="${line.porcentajeIVA ?? 16}">
                </td>
                <td class="text-right align-middle font-weight-bold req-l-total">$0.00</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-outline-danger btn-xs btnRemoveReqLine" ${lockedOrd ? 'disabled title="Ya tiene orden de compra"' : ''}>
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#tbodyReqLines').append(tr);
        recalcReqTotals();
    }

    function recalcReqTotals() {
        let sumSub  = 0;
        let sumDesc = 0;
        let sumIva  = 0;
        let sumTot  = 0;
        let count   = 0;

        $('#tbodyReqLines tr').each(function (i) {
            count++;
            $(this).find('.req-line-num').text(i + 1);

            const qty   = parseFloat($(this).find('.req-l-qty').val()) || 0;
            const price = parseFloat($(this).find('.req-l-price').val()) || 0;
            const discP = parseFloat($(this).find('.req-l-disc').val()) || 0;
            const ivaP  = parseFloat($(this).find('.req-l-iva').val()) || 0;

            const bruto = qty * price;
            const desc  = bruto * (discP / 100);
            const sub   = bruto - desc;
            const iva   = sub * (ivaP / 100);
            const tot   = sub + iva;

            sumSub  += sub;
            sumDesc += desc;
            sumIva  += iva;
            sumTot  += tot;

            $(this).find('.req-l-total').text('$' + fmtMoneyReq(tot));
        });

        $('#reqBadgeLinesCount').text(count);
        $('#reqSumSubtotal').text('$' + fmtMoneyReq(sumSub));
        $('#reqSumDescuento').text('-$' + fmtMoneyReq(sumDesc));
        $('#reqSumIVA').text('$' + fmtMoneyReq(sumIva));
        $('#reqSumTotal').text('$' + fmtMoneyReq(sumTot));
    }

    $('#btnAddReqLine').on('click', function () {
        buildReqLineRow();
    });

    $('#tbodyReqLines').on('input change', '.req-calc', recalcReqTotals);

    $('#tbodyReqLines').on('click', '.btnRemoveReqLine', function () {
        $(this).closest('tr').remove();
        recalcReqTotals();
    });

    function setReqFormReadOnly(readOnly) {
        $('#form-requisicion').find('input, select, textarea').not('#idRequisicion').prop('disabled', readOnly);
        $('#btnAddReqLine, .btnRemoveReqLine').prop('disabled', readOnly);
        if (readOnly) {
            $('#btnSaveReqDraft, #btnSaveReqSubmit').hide();
        } else {
            $('#btnSaveReqDraft, #btnSaveReqSubmit').show();
        }
    }

    function resetRequisicionModal() {
        setReqFormReadOnly(false);
        document.getElementById('form-requisicion').reset();
        $('#idRequisicion').val('0');
        $('#reqCodigo').val('');
        $('#reqSerie').val('REQ').prop('readonly', false);
        $('#reqFechaDocumento').val('<?= esc($fecha) ?>');
        $('#reqNombreSolicitante').val('<?= esc($usuario['name'] ?? '') ?>');
        $('#reqIdEmpresa').val('0').trigger('change');
        $('#reqIdProveedorSugerido').empty().trigger('change');
        $('#reqIdAlmacenDestino').empty().trigger('change');
        $('#reqMoneda').val('MXN');
        $('#reqTipoCambio').val('1.0000');

        $('#reqInfoEstatus').html(renderReqStatusBadge('borrador'));
        $('#reqInfoAprobacion').text('<?= lang('compras.approvalStatus.pendiente') ?>');
        $('#reqInfoFechaAprobacion').text('—');
        $('#reqBoxMotivoRechazo, #reqBoxMotivoCancelacion').addClass('d-none');
        $('#btnReqModalMapa, #btnReqModalLog').addClass('d-none');

        $('#tbodyReqLines').empty();
        buildReqLineRow();
        $('#reqTabs a:first').tab('show');
    }

    $(document).on('click', '.btnAddRequisicion', function () {
        resetRequisicionModal();
        $('#modalReqTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.requisiciones.add') ?>');
    });

    function openRequisicionModal(idRequisicion, readOnly) {
        resetRequisicionModal();
        $('#modalReqTitle').html(
            (readOnly ? '<i class="fas fa-eye mr-1"></i> <?= lang('compras.requisiciones.view') ?>' : '<i class="fas fa-edit mr-1"></i> <?= lang('compras.requisiciones.edit') ?>') +
            ' #' + idRequisicion
        );

        $.post('<?= base_url('admin/requisiciones-compra/get') ?>', { idRequisicion: idRequisicion }, function (r) {
            $('#idRequisicion').val(r.id);
            $('#reqIdEmpresa').val(r.idEmpresa).trigger('change');
            $('#reqSerie').val(r.serie || 'REQ').prop('readonly', true);
            $('#reqCodigo').val(r.codigo || '');
            $('#reqPrioridad').val(r.prioridad || 'normal');
            $('#reqTipoCompra').val(r.tipoCompra || 'articulos');
            $('#reqFechaDocumento').val(r.fechaDocumento || '');
            $('#reqFechaNecesaria').val(r.fechaNecesaria || '');
            $('#reqFechaVencimiento').val(r.fechaVencimiento || '');
            $('#reqNombreSolicitante').val(r.nombreSolicitante || '');
            $('#reqDepartamento').val(r.departamento || '');
            $('#reqCentroCosto').val(r.centroCosto || '');
            $('#reqProyectoObra').val(r.proyectoObra || '');
            $('#reqMoneda').val(r.moneda || 'MXN');
            $('#reqTipoCambio').val(r.tipoCambio || '1.0000');
            $('#reqLugarEntrega').val(r.lugarEntrega || '');
            $('#reqAdjuntoUrl').val(r.adjuntoUrl || '');
            $('#reqJustificacion').val(r.justificacion || '');
            $('#reqObservaciones').val(r.observaciones || '');

            if (r.idProveedorSugerido && r.nombreProveedorSugerido) {
                const opt = new Option(r.nombreProveedorSugerido, r.idProveedorSugerido, true, true);
                $('#reqIdProveedorSugerido').append(opt).trigger('change');
            }

            // Panel aprobación
            $('#reqInfoEstatus').html(renderReqStatusBadge(r.estatus || 'borrador'));
            $('#reqInfoAprobacion').text(r.estatusAprobacion || 'pendiente');
            $('#reqInfoFechaAprobacion').text(r.fechaAprobacion || '—');

            if (r.motivoRechazo) {
                $('#reqTxtMotivoRechazo').text(r.motivoRechazo);
                $('#reqBoxMotivoRechazo').removeClass('d-none');
            }
            if (r.motivoCancelacion) {
                $('#reqTxtMotivoCancelacion').text(r.motivoCancelacion);
                $('#reqBoxMotivoCancelacion').removeClass('d-none');
            }

            // Botones rápidos del footer
            if (PERMISOS_REQ.mapa) {
                $('#btnReqModalMapa').removeClass('d-none').off('click').on('click', function () {
                    openComprasRelationshipMap('requisicion', r.id);
                });
            }
            if (PERMISOS_REQ.log) {
                $('#btnReqModalLog').removeClass('d-none').off('click').on('click', function () {
                    openComprasAuditLog('<?= base_url('admin/requisiciones-compra/getLog') ?>/' + r.id);
                });
            }

            // Cargar partidas
            $('#tbodyReqLines').empty();
            if (r.lineas && r.lineas.length) {
                r.lineas.forEach(function (ln) { buildReqLineRow(ln); });
            } else {
                buildReqLineRow();
            }

            const lockedByStatus = ['ordenada', 'cerrada', 'cancelada'].includes(r.estatus);
            setReqFormReadOnly(readOnly || lockedByStatus);
            $('#modalRequisicionCompra').modal('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    // Guardar Requisición (borrador o enviar a aprobación)
    $(document).on('click', '.btnSaveReqAction', function () {
        const accion    = $(this).data('accion');
        const idEmpresa = $('#reqIdEmpresa').val();

        if (!idEmpresa || idEmpresa === '0') {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_company_required') ?>' });
            $('#reqTabs a[href="#reqPaneGeneral"]').tab('show');
            return;
        }

        const lineas = [];
        $('#tbodyReqLines tr').each(function () {
            const desc = ($(this).find('.req-l-desc').val() || '').trim();
            if (!desc) return;
            lineas.push({
                id:                  $(this).data('line-id') || 0,
                tipoLinea:           $(this).find('.req-l-tipo').val(),
                idProducto:          $(this).find('.req-l-idprod').val() || null,
                codigoProducto:      $(this).find('.req-l-cod').val(),
                descripcion:         desc,
                especificaciones:    $(this).find('.req-l-espec').val(),
                marcaSugerida:       $(this).find('.req-l-marca').val(),
                fechaRequerida:      $(this).find('.req-l-fecha').val(),
                unidadMedida:        $(this).find('.req-l-um').val() || 'PZA',
                cantidadSolicitada:  parseFloat($(this).find('.req-l-qty').val()) || 1,
                precioEstimado:      parseFloat($(this).find('.req-l-price').val()) || 0,
                porcentajeDescuento: parseFloat($(this).find('.req-l-disc').val()) || 0,
                porcentajeIVA:       parseFloat($(this).find('.req-l-iva').val()) || 0
            });
        });

        if (lineas.length === 0) {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_lines_required') ?>' });
            $('#reqTabs a[href="#reqPaneLines"]').tab('show');
            return;
        }

        const $btns = $('.btnSaveReqAction');
        $btns.prop('disabled', true);

        const formData = new FormData(document.getElementById('form-requisicion'));
        formData.append('accionGuardar', accion);
        formData.append('lineas', JSON.stringify(lineas));

        $.ajax({
            url: '<?= base_url('admin/requisiciones-compra/save') ?>',
            method: 'POST',
            data: formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json'
        }).done(function (resp) {
            $btns.prop('disabled', false);
            Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_insert') ?>' });
            tableRequisiciones.ajax.reload(null, false);
            $('#modalRequisicionCompra').modal('hide');
        }).fail(function (xhr) {
            $btns.prop('disabled', false);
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