<!-- Modal Crear / Editar Orden de Compra -->
<div class="modal fade" id="modalOrdenCompra" tabindex="-1" role="dialog" aria-labelledby="modalOcTitle" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="max-width: 96%;">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title" id="modalOcTitle">
                    <i class="fas fa-file-invoice-dollar mr-1"></i> <?= lang('compras.ordenes.createEdit') ?>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <!-- Barra dual de importación: desde Cotización o desde Pedido de Compra -->
                <div class="alert alert-light border py-2 mb-3" id="ocImportBar">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-info mb-1 d-block">
                                <i class="fas fa-file-signature mr-1"></i> <?= lang('compras.ordenes.copyFromQuote') ?>
                            </label>
                            <div class="input-group input-group-sm">
                                <select id="ocSelectOpenCot" class="form-control">
                                    <option value="0">-- <?= lang('compras.cotizaciones.singular') ?> --</option>
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-info" id="btnOcImportCot">
                                        <i class="fas fa-download mr-1"></i> <?= lang('compras.buttons.copyFrom') ?>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="small font-weight-bold text-primary mb-1 d-block">
                                <i class="fas fa-clipboard-list mr-1"></i> <?= lang('compras.ordenes.copyFromReq') ?>
                            </label>
                            <div class="input-group input-group-sm">
                                <select id="ocSelectOpenReq" class="form-control">
                                    <option value="0">-- <?= lang('compras.requisiciones.singular') ?> --</option>
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary" id="btnOcImportReq">
                                        <i class="fas fa-download mr-1"></i> <?= lang('compras.buttons.copyFrom') ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-tabs mb-3" id="ocTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#ocPaneGeneral" role="tab">
                            <i class="fas fa-info-circle mr-1"></i> <?= lang('compras.tabs.general') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#ocPaneLines" role="tab">
                            <i class="fas fa-list-ol mr-1"></i> <?= lang('compras.tabs.lines') ?>
                            <span class="badge badge-success ml-1" id="ocBadgeLinesCount">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#ocPaneCommercial" role="tab">
                            <i class="fas fa-handshake mr-1"></i> <?= lang('compras.tabs.commercial') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#ocPaneLogistics" role="tab">
                            <i class="fas fa-truck mr-1"></i> <?= lang('compras.tabs.logistics') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#ocPaneNotes" role="tab">
                            <i class="fas fa-user-check mr-1"></i> <?= lang('compras.tabs.notes') ?> / <?= lang('compras.tabs.approval') ?>
                        </a>
                    </li>
                </ul>

                <form id="form-orden-compra" autocomplete="off">
                    <input type="hidden" id="idOrdenCompra" name="idOrdenCompra" value="0">

                    <div class="tab-content">
                        <!-- TAB 1: DATOS GENERALES -->
                        <div class="tab-pane fade show active" id="ocPaneGeneral" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.empresa') ?> <span class="text-danger">*</span></label>
                                    <select id="ocIdEmpresa" name="idEmpresa" class="form-control form-control-sm">
                                        <option value="0">-- <?= lang('compras.fields.empresa') ?> --</option>
                                        <?php foreach ($empresas as $emp): ?>
                                            <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.serie') ?></label>
                                    <input type="text" id="ocSerie" name="serie" class="form-control form-control-sm text-uppercase" value="OC" maxlength="16">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.codigo') ?></label>
                                    <input type="text" id="ocCodigo" class="form-control form-control-sm bg-light" readonly placeholder="Auto">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.prioridad') ?></label>
                                    <select id="ocPrioridad" name="prioridad" class="form-control form-control-sm">
                                        <option value="baja"><?= lang('compras.priority.baja') ?></option>
                                        <option value="normal" selected><?= lang('compras.priority.normal') ?></option>
                                        <option value="alta"><?= lang('compras.priority.alta') ?></option>
                                        <option value="urgente"><?= lang('compras.priority.urgente') ?></option>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCompra') ?></label>
                                    <select id="ocTipoCompra" name="tipoCompra" class="form-control form-control-sm">
                                        <option value="articulos"><?= lang('compras.purchaseType.articulos') ?></option>
                                        <option value="servicios"><?= lang('compras.purchaseType.servicios') ?></option>
                                        <option value="activos"><?= lang('compras.purchaseType.activos') ?></option>
                                        <option value="obra"><?= lang('compras.purchaseType.obra') ?></option>
                                        <option value="mixto"><?= lang('compras.purchaseType.mixto') ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proveedor') ?> <span class="text-danger">*</span></label>
                                    <select id="ocIdProveedor" name="idProveedor" class="form-control form-control-sm"></select>
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.referenciaProveedor') ?></label>
                                    <input type="text" id="ocReferenciaProveedor" name="referenciaProveedor" class="form-control form-control-sm" placeholder="Cotización / Pedido Prov.">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.contactoProveedor') ?></label>
                                    <input type="text" id="ocContactoProveedor" name="contactoProveedor" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.emailProveedor') ?></label>
                                    <input type="email" id="ocEmailProveedor" name="emailProveedor" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaDocumento') ?> <span class="text-danger">*</span></label>
                                    <input type="date" id="ocFechaDocumento" name="fechaDocumento" class="form-control form-control-sm" value="<?= esc($fecha) ?>">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaEntregaRequerida') ?></label>
                                    <input type="date" id="ocFechaEntregaRequerida" name="fechaEntregaRequerida" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.fechaVencimiento') ?></label>
                                    <input type="date" id="ocFechaVencimiento" name="fechaVencimiento" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.telefonoProveedor') ?></label>
                                    <input type="text" id="ocTelefonoProveedor" name="telefonoProveedor" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.departamento') ?></label>
                                    <input type="text" id="ocDepartamento" name="departamento" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.centroCosto') ?></label>
                                    <input type="text" id="ocCentroCosto" name="centroCosto" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.proyectoObra') ?></label>
                                    <input type="text" id="ocProyectoObra" name="proyectoObra" class="form-control form-control-sm">
                                </div>

                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.almacenDestino') ?></label>
                                    <select id="ocIdAlmacenDestino" name="idAlmacenDestino" class="form-control form-control-sm"></select>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: PARTIDAS -->
                        <div class="tab-pane fade" id="ocPaneLines" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">
                                    <i class="fas fa-cubes mr-1"></i> Puede combinar partidas importadas (con control de saldo pendiente) y partidas directas.
                                </span>
                                <button type="button" class="btn btn-success btn-sm" id="btnAddOcLine">
                                    <i class="fas fa-plus mr-1"></i> <?= lang('compras.buttons.addLine') ?>
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm mb-2" id="tableOcLines">
                                    <thead class="thead-light small">
                                        <tr>
                                            <th style="width: 32px;">#</th>
                                            <th style="width: 110px;"><?= lang('compras.fields.codigoProducto') ?></th>
                                            <th><?= lang('compras.fields.descripcion') ?></th>
                                            <th style="width: 72px;"><?= lang('compras.fields.unidadMedida') ?></th>
                                            <th style="width: 88px;"><?= lang('compras.fields.cantidad') ?></th>
                                            <th style="width: 105px;"><?= lang('compras.fields.precioUnitario') ?></th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeDescuento') ?></th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeIVA') ?></th>
                                            <th style="width: 105px;">Ret. IVA / ISR %</th>
                                            <th style="width: 68px;"><?= lang('compras.fields.porcentajeIEPS') ?></th>
                                            <th style="width: 105px;" class="text-right"><?= lang('compras.fields.total') ?></th>
                                            <th style="width: 36px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyOcLines"></tbody>
                                </table>
                            </div>

                            <!-- Totales financieros -->
                            <div class="row mt-2">
                                <div class="col-md-7">
                                    <div class="form-row">
                                        <div class="form-group col-md-3">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.descuentoGeneralPorc') ?></label>
                                            <input type="number" step="0.01" min="0" max="100" id="ocDescuentoGeneralPorc" name="descuentoGeneralPorc" class="form-control form-control-sm text-right oc-calc-global" value="0">
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.gastosEnvio') ?></label>
                                            <input type="number" step="0.01" min="0" id="ocGastosEnvio" name="gastosEnvio" class="form-control form-control-sm text-right oc-calc-global" value="0">
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.otrosGastos') ?></label>
                                            <input type="number" step="0.01" min="0" id="ocOtrosGastos" name="otrosGastos" class="form-control form-control-sm text-right oc-calc-global" value="0">
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label class="small font-weight-bold"><?= lang('compras.fields.anticipoMonto') ?></label>
                                            <input type="number" step="0.01" min="0" id="ocAnticipoMonto" name="anticipoMonto" class="form-control form-control-sm text-right oc-calc-global" value="0">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <table class="table table-sm table-borderless bg-light rounded border small mb-0">
                                        <tr>
                                            <td class="font-weight-bold"><?= lang('compras.fields.subtotal') ?>:</td>
                                            <td class="text-right font-weight-bold" id="ocSumSubtotal">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.descuentoTotal') ?>:</td>
                                            <td class="text-right text-danger" id="ocSumDescuento">-$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.iepsTotal') ?> / <?= lang('compras.fields.impuestosTotal') ?>:</td>
                                            <td class="text-right" id="ocSumImpuestos">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.retencionIVATotal') ?> / <?= lang('compras.fields.retencionISRTotal') ?>:</td>
                                            <td class="text-right text-warning" id="ocSumRetenciones">-$0.00</td>
                                        </tr>
                                        <tr>
                                            <td><?= lang('compras.fields.gastosEnvio') ?> + <?= lang('compras.fields.otrosGastos') ?>:</td>
                                            <td class="text-right" id="ocSumGastos">$0.00</td>
                                        </tr>
                                        <tr class="border-top">
                                            <td class="font-weight-bold h6 mb-0"><?= lang('compras.fields.total') ?>:</td>
                                            <td class="text-right font-weight-bold h6 text-success mb-0" id="ocSumTotal">$0.00</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><?= lang('compras.fields.saldoPendiente') ?>:</td>
                                            <td class="text-right font-weight-bold text-dark" id="ocSumSaldo">$0.00</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: CONDICIONES COMERCIALES Y FISCALES -->
                        <div class="tab-pane fade" id="ocPaneCommercial" role="tabpanel">
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.moneda') ?></label>
                                    <select id="ocMoneda" name="moneda" class="form-control form-control-sm">
                                        <option value="MXN" selected>MXN - Peso Mexicano</option>
                                        <option value="USD">USD - US Dollar</option>
                                        <option value="EUR">EUR - Euro</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.tipoCambio') ?></label>
                                    <input type="number" step="0.0001" min="0.0001" id="ocTipoCambio" name="tipoCambio" class="form-control form-control-sm text-right" value="1.0000">
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.diasCredito') ?></label>
                                    <input type="number" min="0" id="ocDiasCredito" name="diasCredito" class="form-control form-control-sm text-right" value="0">
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.incoterm') ?></label>
                                    <input type="text" id="ocIncoterm" name="incoterm" class="form-control form-control-sm" placeholder="EXW / FOB / DDP">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.condicionesPago') ?></label>
                                    <input type="text" id="ocCondicionesPago" name="condicionesPago" class="form-control form-control-sm" placeholder="Ej. Crédito 30 días fecha factura">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.formaPago') ?></label>
                                    <input type="text" id="ocFormaPago" name="formaPago" class="form-control form-control-sm" placeholder="03">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.metodoPago') ?></label>
                                    <input type="text" id="ocMetodoPago" name="metodoPago" class="form-control form-control-sm" placeholder="PUE / PPD">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.usoCFDI') ?></label>
                                    <input type="text" id="ocUsoCFDI" name="usoCFDI" class="form-control form-control-sm" placeholder="G03">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.regimenFiscalProveedor') ?></label>
                                    <input type="text" id="ocRegimenFiscalProveedor" name="regimenFiscalProveedor" class="form-control form-control-sm" placeholder="601">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: ENTREGA Y LOGÍSTICA -->
                        <div class="tab-pane fade" id="ocPaneLogistics" role="tabpanel">
                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.direccionEntrega') ?></label>
                                <textarea id="ocDireccionEntrega" name="direccionEntrega" rows="2" class="form-control form-control-sm"></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.contactoEntrega') ?></label>
                                    <input type="text" id="ocContactoEntrega" name="contactoEntrega" class="form-control form-control-sm">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.telefonoEntrega') ?></label>
                                    <input type="text" id="ocTelefonoEntrega" name="telefonoEntrega" class="form-control form-control-sm">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.terminosCondiciones') ?></label>
                                <textarea id="ocTerminosCondiciones" name="terminosCondiciones" rows="3" class="form-control form-control-sm" placeholder="Indique requisitos de entrega, facturación, horarios de almacén, etc."></textarea>
                            </div>
                        </div>

                        <!-- TAB 5: NOTAS Y APROBACIÓN -->
                        <div class="tab-pane fade" id="ocPaneNotes" role="tabpanel">
                            <div class="row mb-2">
                                <div class="col-md-4">
                                    <div class="callout callout-info py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.estatus') ?></small>
                                        <div id="ocInfoEstatus" class="mt-1"><span class="badge badge-secondary"><?= lang('compras.status.borrador') ?></span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="callout callout-success py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.estatusAprobacion') ?></small>
                                        <strong id="ocInfoAprobacion"><?= lang('compras.approvalStatus.pendiente') ?></strong>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="callout callout-secondary py-2">
                                        <small class="text-muted d-block"><?= lang('compras.fields.fechaAprobacion') ?></small>
                                        <strong id="ocInfoFechaAprobacion">—</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-danger d-none" id="ocBoxMotivoRechazo">
                                <strong><?= lang('compras.fields.motivoRechazo') ?>:</strong> <span id="ocTxtMotivoRechazo"></span>
                            </div>

                            <div class="alert alert-warning d-none" id="ocBoxMotivoCancelacion">
                                <strong><?= lang('compras.fields.motivoCancelacion') ?>:</strong> <span id="ocTxtMotivoCancelacion"></span>
                            </div>

                            <div class="form-group">
                                <label class="small font-weight-bold"><?= lang('compras.fields.adjuntoUrl') ?></label>
                                <input type="url" id="ocAdjuntoUrl" name="adjuntoUrl" class="form-control form-control-sm" placeholder="https://...">
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.observacionesProveedor') ?></label>
                                    <textarea id="ocObservacionesProveedor" name="observacionesProveedor" rows="3" class="form-control form-control-sm"></textarea>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="small font-weight-bold"><?= lang('compras.fields.observacionesInternas') ?></label>
                                    <textarea id="ocObservacionesInternas" name="observacionesInternas" rows="3" class="form-control form-control-sm"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm d-none" id="btnOcModalMapa">
                        <i class="fas fa-project-diagram mr-1"></i> <?= lang('compras.buttons.viewMap') ?>
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm d-none" id="btnOcModalLog">
                        <i class="fas fa-history mr-1"></i> <?= lang('compras.buttons.viewLog') ?>
                    </button>
                    <a href="#" target="_blank" class="btn btn-outline-dark btn-sm d-none" id="btnOcModalPrint">
                        <i class="fas fa-print mr-1"></i> <?= lang('compras.buttons.print') ?>
                    </a>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> <?= lang('compras.buttons.close') ?>
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm btnSaveOcAction" data-accion="borrador" id="btnSaveOcDraft">
                        <i class="fas fa-save mr-1"></i> <?= lang('compras.buttons.saveDraft') ?>
                    </button>
                    <button type="button" class="btn btn-success btn-sm btnSaveOcAction" data-accion="enviar_aprobacion" id="btnSaveOcSubmit">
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
        $('#ocIdEmpresa').select2({
            dropdownParent: $('#modalOrdenCompra'),
            width: '100%'
        });

        $('#ocIdProveedor').select2({
            dropdownParent: $('#modalOrdenCompra'),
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
                        idEmpresa: $('#ocIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || response || [] };
                }
            }
        });

        $('#ocIdAlmacenDestino').select2({
            dropdownParent: $('#modalOrdenCompra'),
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
                        idEmpresa: $('#ocIdEmpresa').val() || 0
                    };
                },
                processResults: function (response) {
                    return { results: response.results || [] };
                }
            }
        });
    });

    function loadOpenSourcesForOrden(idEmpresa) {
        const $selCot = $('#ocSelectOpenCot');
        const $selReq = $('#ocSelectOpenReq');
        $selCot.html('<option value="0">-- <?= lang('compras.cotizaciones.singular') ?> --</option>');
        $selReq.html('<option value="0">-- <?= lang('compras.requisiciones.singular') ?> --</option>');

        $.get('<?= base_url('admin/cotizaciones-compra/getOpenForCopy') ?>', { idEmpresa: idEmpresa || 0 }, function (resp) {
            (resp.data || []).forEach(function (c) {
                const win = parseInt(c.esGanadora || 0, 10) === 1 ? '★ ' : '';
                $selCot.append(
                    `<option value="${c.id}">${win}${escHtmlOc(c.codigo)} | ${escHtmlOc(c.proveedorDisplay || '')} ($${fmtMoneyOc(c.total)})</option>`
                );
            });
        }, 'json');

        $.get('<?= base_url('admin/requisiciones-compra/getOpenForCopy') ?>', { idEmpresa: idEmpresa || 0 }, function (resp) {
            (resp.data || []).forEach(function (r) {
                $selReq.append(
                    `<option value="${r.id}">${escHtmlOc(r.codigo)} | ${escHtmlOc(r.nombreSolicitante || r.departamento || '')} (${r.lineasAbiertas} líneas)</option>`
                );
            });
        }, 'json');
    }

    $('#ocIdEmpresa').on('change', function () {
        loadOpenSourcesForOrden($(this).val());
    });

    function importCotizacionIntoOrden(cotId) {
        if (!cotId || cotId <= 0) return;

        $.get('<?= base_url('admin/cotizaciones-compra/getLinesForCopy') ?>/' + cotId, function (resp) {
            const h     = resp.header || {};
            const lines = resp.lineas || [];

            if (h.idEmpresa) $('#ocIdEmpresa').val(h.idEmpresa).trigger('change');
            if (h.idProveedor) {
                const opt = new Option(h.nombreProveedor || ('#' + h.idProveedor), h.idProveedor, true, true);
                $('#ocIdProveedor').empty().append(opt).trigger('change');
            }
            if (h.referenciaProveedor)  $('#ocReferenciaProveedor').val(h.referenciaProveedor);
            if (h.contactoProveedor)    $('#ocContactoProveedor').val(h.contactoProveedor);
            if (h.emailProveedor)       $('#ocEmailProveedor').val(h.emailProveedor);
            if (h.telefonoProveedor)    $('#ocTelefonoProveedor').val(h.telefonoProveedor);
            if (h.fechaEntregaEstimada) $('#ocFechaEntregaRequerida').val(h.fechaEntregaEstimada);
            if (h.departamento)         $('#ocDepartamento').val(h.departamento);
            if (h.centroCosto)          $('#ocCentroCosto').val(h.centroCosto);
            if (h.proyectoObra)         $('#ocProyectoObra').val(h.proyectoObra);
            if (h.tipoCompra)           $('#ocTipoCompra').val(h.tipoCompra);
            if (h.moneda)               $('#ocMoneda').val(h.moneda);
            if (h.tipoCambio)           $('#ocTipoCambio').val(h.tipoCambio);
            if (h.condicionesPago)      $('#ocCondicionesPago').val(h.condicionesPago);
            if (h.diasCredito)          $('#ocDiasCredito').val(h.diasCredito);
            if (h.formaPago)            $('#ocFormaPago').val(h.formaPago);
            if (h.metodoPago)           $('#ocMetodoPago').val(h.metodoPago);
            if (h.usoCFDI)              $('#ocUsoCFDI').val(h.usoCFDI);
            if (h.incoterm)             $('#ocIncoterm').val(h.incoterm);
            if (h.lugarEntrega)         $('#ocDireccionEntrega').val(h.lugarEntrega);
            if (h.descuentoGeneralPorc) $('#ocDescuentoGeneralPorc').val(h.descuentoGeneralPorc);
            if (h.gastosAdicionales)    $('#ocOtrosGastos').val(h.gastosAdicionales);

            if ($('#tbodyOcLines tr').length === 1 && !$('#tbodyOcLines tr:first .oc-l-desc').val().trim()) {
                $('#tbodyOcLines').empty();
            }

            lines.forEach(function (ln) {
                buildOcLineRow({
                    baseType:            'cotizacion',
                    baseId:              h.id,
                    baseLineId:          ln.id,
                    baseCodigo:          h.codigo || ('COT-' + h.id),
                    tipoLinea:           ln.tipoLinea || 'articulo',
                    idProducto:          ln.idProducto,
                    codigoProducto:      ln.codigoProducto,
                    codigoProveedor:     ln.codigoProveedor,
                    descripcion:         ln.descripcion,
                    especificaciones:    ln.especificaciones,
                    marca:               ln.marca,
                    unidadMedida:        ln.unidadMedida || 'PZA',
                    cantidadOrdenada:    ln.cantidadPendiente || ln.cantidadCotizada,
                    maxPendiente:        ln.cantidadPendiente || ln.cantidadCotizada,
                    precioUnitario:      ln.precioUnitario || 0,
                    porcentajeDescuento: ln.porcentajeDescuento || 0,
                    porcentajeIVA:       ln.porcentajeIVA ?? 16,
                    porcentajeRetIVA:    ln.porcentajeRetIVA || 0,
                    porcentajeRetISR:    ln.porcentajeRetISR || 0,
                    porcentajeIEPS:      ln.porcentajeIEPS || 0,
                    fechaEntregaLinea:   ln.fechaEntregaPromesa || ''
                });
            });

            Toast.fire({ icon: 'success', title: '<?= lang('compras.msg.msg_copied_lines') ?>' });
            $('#ocTabs a[href="#ocPaneLines"]').tab('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    function importRequisicionIntoOrden(reqId) {
        if (!reqId || reqId <= 0) return;

        $.get('<?= base_url('admin/requisiciones-compra/getLinesForCopy') ?>/' + reqId, function (resp) {
            const h     = resp.header || {};
            const lines = resp.lineas || [];

            if (h.idEmpresa)    $('#ocIdEmpresa').val(h.idEmpresa).trigger('change');
            if (h.fechaNecesaria) $('#ocFechaEntregaRequerida').val(h.fechaNecesaria);
            if (h.departamento) $('#ocDepartamento').val(h.departamento);
            if (h.centroCosto)  $('#ocCentroCosto').val(h.centroCosto);
            if (h.proyectoObra) $('#ocProyectoObra').val(h.proyectoObra);
            if (h.prioridad)    $('#ocPrioridad').val(h.prioridad);
            if (h.tipoCompra)   $('#ocTipoCompra').val(h.tipoCompra);
            if (h.moneda)       $('#ocMoneda').val(h.moneda);
            if (h.lugarEntrega) $('#ocDireccionEntrega').val(h.lugarEntrega);

            if ($('#tbodyOcLines tr').length === 1 && !$('#tbodyOcLines tr:first .oc-l-desc').val().trim()) {
                $('#tbodyOcLines').empty();
            }

            lines.forEach(function (ln) {
                buildOcLineRow({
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
                    cantidadOrdenada:    ln.cantidadPendiente || ln.cantidadSolicitada,
                    maxPendiente:        ln.cantidadPendiente || ln.cantidadSolicitada,
                    precioUnitario:      ln.precioEstimado || 0,
                    porcentajeDescuento: ln.porcentajeDescuento || 0,
                    porcentajeIVA:       ln.porcentajeIVA ?? 16,
                    fechaEntregaLinea:   ln.fechaRequerida || ''
                });
            });

            Toast.fire({ icon: 'success', title: '<?= lang('compras.msg.msg_copied_lines') ?>' });
            $('#ocTabs a[href="#ocPaneLines"]').tab('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    $('#btnOcImportCot').on('click', function () {
        const cotId = parseInt($('#ocSelectOpenCot').val() || '0', 10);
        if (cotId <= 0) {
            Toast.fire({ icon: 'warning', title: '<?= lang('compras.msg.msg_no_open_docs') ?>' });
            return;
        }
        importCotizacionIntoOrden(cotId);
    });

    $('#btnOcImportReq').on('click', function () {
        const reqId = parseInt($('#ocSelectOpenReq').val() || '0', 10);
        if (reqId <= 0) {
            Toast.fire({ icon: 'warning', title: '<?= lang('compras.msg.msg_no_open_docs') ?>' });
            return;
        }
        importRequisicionIntoOrden(reqId);
    });

    function buildOcLineRow(line = {}) {
        const idx       = $('#tbodyOcLines tr').length + 1;
        const lockedRec = parseFloat(line.cantidadRecibida || 0) > 0;
        const badgeCls  = (line.baseType === 'cotizacion') ? 'badge-info' : 'badge-primary';
        const baseBadge = line.baseCodigo
            ? `<span class="badge ${badgeCls} mb-1"><i class="fas fa-link mr-1"></i>${escHtmlOc(line.baseCodigo)}</span>`
            : '';

        const tr = `
            <tr data-line-id="${line.id || 0}"
                data-base-type="${escHtmlOc(line.baseType || '')}"
                data-base-id="${line.baseId || ''}"
                data-base-line-id="${line.baseLineId || ''}">
                <td class="text-center align-middle oc-line-num">${idx}</td>
                <td>
                    ${baseBadge}
                    <input type="hidden" class="oc-l-idprod" value="${line.idProducto || ''}">
                    <input type="hidden" class="oc-l-tipo" value="${escHtmlOc(line.tipoLinea || 'articulo')}">
                    <input type="text" class="form-control form-control-sm oc-l-cod mb-1" value="${escHtmlOc(line.codigoProducto || '')}" placeholder="SKU">
                    <input type="text" class="form-control form-control-sm oc-l-codprov" value="${escHtmlOc(line.codigoProveedor || '')}" placeholder="Cód. Prov.">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm oc-l-desc mb-1" value="${escHtmlOc(line.descripcion || '')}" placeholder="<?= lang('compras.fields.descripcion') ?>">
                    <div class="form-row">
                        <div class="col-6">
                            <input type="text" class="form-control form-control-sm oc-l-espec" value="${escHtmlOc(line.especificaciones || '')}" placeholder="<?= lang('compras.fields.especificaciones') ?>">
                        </div>
                        <div class="col-3">
                            <input type="text" class="form-control form-control-sm oc-l-marca" value="${escHtmlOc(line.marca || '')}" placeholder="<?= lang('compras.fields.marca') ?>">
                        </div>
                        <div class="col-3">
                            <input type="date" class="form-control form-control-sm oc-l-fecha" value="${escHtmlOc(line.fechaEntregaLinea || '')}" title="<?= lang('compras.fields.fechaEntregaLinea') ?>">
                        </div>
                    </div>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm oc-l-um" value="${escHtmlOc(line.unidadMedida || 'PZA')}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" ${line.maxPendiente ? 'max="' + line.maxPendiente + '"' : ''} class="form-control form-control-sm text-right oc-l-qty oc-calc" value="${line.cantidadOrdenada ?? 1}">
                    ${line.maxPendiente ? `<small class="text-muted d-block text-right">Disp: ${parseFloat(line.maxPendiente).toFixed(2)}</small>` : ''}
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-right oc-l-price oc-calc" value="${line.precioUnitario ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right oc-l-disc oc-calc" value="${line.porcentajeDescuento ?? 0}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right oc-l-iva oc-calc" value="${line.porcentajeIVA ?? 16}">
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.01" min="0" max="100" class="form-control text-right oc-l-retiva oc-calc" value="${line.porcentajeRetIVA ?? 0}" title="Ret. IVA %">
                        <input type="number" step="0.01" min="0" max="100" class="form-control text-right oc-l-retisr oc-calc" value="${line.porcentajeRetISR ?? 0}" title="Ret. ISR %">
                    </div>
                </td>
                <td>
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-right oc-l-ieps oc-calc" value="${line.porcentajeIEPS ?? 0}">
                </td>
                <td class="text-right align-middle font-weight-bold oc-l-total">$0.00</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-outline-danger btn-xs btnRemoveOcLine" ${lockedRec ? 'disabled' : ''}>
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#tbodyOcLines').append(tr);
        recalcOcTotals();
    }

    function recalcOcTotals() {
        const descGralP = parseFloat($('#ocDescuentoGeneralPorc').val()) || 0;
        const envio     = parseFloat($('#ocGastosEnvio').val()) || 0;
        const otros     = parseFloat($('#ocOtrosGastos').val()) || 0;
        const anticipo  = parseFloat($('#ocAnticipoMonto').val()) || 0;

        let sumSub      = 0;
        let sumDescLin  = 0;
        let sumImp      = 0;
        let sumRet      = 0;
        let count       = 0;

        $('#tbodyOcLines tr').each(function (i) {
            count++;
            $(this).find('.oc-line-num').text(i + 1);

            const qty    = parseFloat($(this).find('.oc-l-qty').val()) || 0;
            const price  = parseFloat($(this).find('.oc-l-price').val()) || 0;
            const discP  = parseFloat($(this).find('.oc-l-disc').val()) || 0;
            const ivaP   = parseFloat($(this).find('.oc-l-iva').val()) || 0;
            const rIvaP  = parseFloat($(this).find('.oc-l-retiva').val()) || 0;
            const rIsrP  = parseFloat($(this).find('.oc-l-retisr').val()) || 0;
            const iepsP  = parseFloat($(this).find('.oc-l-ieps').val()) || 0;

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

            $(this).find('.oc-l-total').text('$' + fmtMoneyOc(totLin));
        });

        const descGralMonto = sumSub * (descGralP / 100);
        const totalDesc     = sumDescLin + descGralMonto;
        const totalGastos   = envio + otros;
        const totalFinal    = (sumSub - descGralMonto) + sumImp - sumRet + totalGastos;
        const saldo         = Math.max(0, totalFinal - anticipo);

        $('#ocBadgeLinesCount').text(count);
        $('#ocSumSubtotal').text('$' + fmtMoneyOc(sumSub));
        $('#ocSumDescuento').text('-$' + fmtMoneyOc(totalDesc));
        $('#ocSumImpuestos').text('$' + fmtMoneyOc(sumImp));
        $('#ocSumRetenciones').text('-$' + fmtMoneyOc(sumRet));
        $('#ocSumGastos').text('$' + fmtMoneyOc(totalGastos));
        $('#ocSumTotal').text('$' + fmtMoneyOc(totalFinal));
        $('#ocSumSaldo').text('$' + fmtMoneyOc(saldo));
    }

    $('#btnAddOcLine').on('click', function () {
        buildOcLineRow();
    });

    $('#tbodyOcLines').on('input change', '.oc-calc', recalcOcTotals);
    $(document).on('input change', '.oc-calc-global', recalcOcTotals);

    $('#tbodyOcLines').on('click', '.btnRemoveOcLine', function () {
        $(this).closest('tr').remove();
        recalcOcTotals();
    });

    function setOcFormReadOnly(readOnly) {
        $('#form-orden-compra').find('input, select, textarea').not('#idOrdenCompra').prop('disabled', readOnly);
        $('#btnAddOcLine, .btnRemoveOcLine, #btnOcImportCot, #btnOcImportReq, #ocSelectOpenCot, #ocSelectOpenReq').prop('disabled', readOnly);
        if (readOnly) {
            $('#btnSaveOcDraft, #btnSaveOcSubmit').hide();
        } else {
            $('#btnSaveOcDraft, #btnSaveOcSubmit').show();
        }
    }

    function resetOrdenModal() {
        setOcFormReadOnly(false);
        document.getElementById('form-orden-compra').reset();
        $('#idOrdenCompra').val('0');
        $('#ocCodigo').val('');
        $('#ocSerie').val('OC').prop('readonly', false);
        $('#ocFechaDocumento').val('<?= esc($fecha) ?>');
        $('#ocIdEmpresa').val('0').trigger('change');
        $('#ocIdProveedor').empty().trigger('change');
        $('#ocIdAlmacenDestino').empty().trigger('change');
        $('#ocMoneda').val('MXN');
        $('#ocTipoCambio').val('1.0000');
        $('#ocDescuentoGeneralPorc, #ocGastosEnvio, #ocOtrosGastos, #ocAnticipoMonto').val('0');

        $('#ocInfoEstatus').html(renderOcStatusBadge('borrador'));
        $('#ocInfoAprobacion').text('<?= lang('compras.approvalStatus.pendiente') ?>');
        $('#ocInfoFechaAprobacion').text('—');
        $('#ocBoxMotivoRechazo, #ocBoxMotivoCancelacion').addClass('d-none');
        $('#btnOcModalMapa, #btnOcModalLog, #btnOcModalPrint').addClass('d-none');

        $('#tbodyOcLines').empty();
        buildOcLineRow();
        $('#ocTabs a:first').tab('show');
        loadOpenSourcesForOrden(0);
    }

    $(document).on('click', '.btnAddOrden', function () {
        resetOrdenModal();
        $('#modalOcTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.ordenes.add') ?>');
    });

    function openOrdenModal(idOrdenCompra, readOnly) {
        resetOrdenModal();
        $('#modalOcTitle').html(
            (readOnly ? '<i class="fas fa-eye mr-1"></i> <?= lang('compras.ordenes.view') ?>' : '<i class="fas fa-edit mr-1"></i> <?= lang('compras.ordenes.edit') ?>') +
            ' #' + idOrdenCompra
        );

        $.post('<?= base_url('admin/ordenes-compra/get') ?>', { idOrdenCompra: idOrdenCompra }, function (r) {
            $('#idOrdenCompra').val(r.id);
            $('#ocIdEmpresa').val(r.idEmpresa).trigger('change');
            $('#ocSerie').val(r.serie || 'OC').prop('readonly', true);
            $('#ocCodigo').val(r.codigo || '');
            $('#ocPrioridad').val(r.prioridad || 'normal');
            $('#ocTipoCompra').val(r.tipoCompra || 'articulos');

            if (r.idProveedor) {
                const opt = new Option(r.proveedorSelectLabel || r.nombreProveedor || ('#' + r.idProveedor), r.idProveedor, true, true);
                $('#ocIdProveedor').append(opt).trigger('change');
            }

            $('#ocReferenciaProveedor').val(r.referenciaProveedor || '');
            $('#ocContactoProveedor').val(r.contactoProveedor || '');
            $('#ocEmailProveedor').val(r.emailProveedor || '');
            $('#ocTelefonoProveedor').val(r.telefonoProveedor || '');
            $('#ocFechaDocumento').val(r.fechaDocumento || '');
            $('#ocFechaEntregaRequerida').val(r.fechaEntregaRequerida || '');
            $('#ocFechaVencimiento').val(r.fechaVencimiento || '');
            $('#ocDepartamento').val(r.departamento || '');
            $('#ocCentroCosto').val(r.centroCosto || '');
            $('#ocProyectoObra').val(r.proyectoObra || '');
            $('#ocMoneda').val(r.moneda || 'MXN');
            $('#ocTipoCambio').val(r.tipoCambio || '1.0000');
            $('#ocDiasCredito').val(r.diasCredito ?? 0);
            $('#ocIncoterm').val(r.incoterm || '');
            $('#ocCondicionesPago').val(r.condicionesPago || '');
            $('#ocFormaPago').val(r.formaPago || '');
            $('#ocMetodoPago').val(r.metodoPago || '');
            $('#ocUsoCFDI').val(r.usoCFDI || '');
            $('#ocRegimenFiscalProveedor').val(r.regimenFiscalProveedor || '');
            $('#ocDireccionEntrega').val(r.direccionEntrega || '');
            $('#ocContactoEntrega').val(r.contactoEntrega || '');
            $('#ocTelefonoEntrega').val(r.telefonoEntrega || '');
            $('#ocTerminosCondiciones').val(r.terminosCondiciones || '');
            $('#ocDescuentoGeneralPorc').val(r.descuentoGeneralPorc ?? 0);
            $('#ocGastosEnvio').val(r.gastosEnvio ?? 0);
            $('#ocOtrosGastos').val(r.otrosGastos ?? 0);
            $('#ocAnticipoMonto').val(r.anticipoMonto ?? 0);
            $('#ocAdjuntoUrl').val(r.adjuntoUrl || '');
            $('#ocObservacionesProveedor').val(r.observacionesProveedor || '');
            $('#ocObservacionesInternas').val(r.observacionesInternas || '');

            $('#ocInfoEstatus').html(renderOcStatusBadge(r.estatus || 'borrador'));
            $('#ocInfoAprobacion').text(r.estatusAprobacion || 'pendiente');
            $('#ocInfoFechaAprobacion').text(r.fechaAprobacion || '—');

            if (r.motivoRechazo) {
                $('#ocTxtMotivoRechazo').text(r.motivoRechazo);
                $('#ocBoxMotivoRechazo').removeClass('d-none');
            }
            if (r.motivoCancelacion) {
                $('#ocTxtMotivoCancelacion').text(r.motivoCancelacion);
                $('#ocBoxMotivoCancelacion').removeClass('d-none');
            }

            if (PERMISOS_OC.mapa) {
                $('#btnOcModalMapa').removeClass('d-none').off('click').on('click', function () {
                    openComprasRelationshipMap('orden', r.id);
                });
            }
            if (PERMISOS_OC.log) {
                $('#btnOcModalLog').removeClass('d-none').off('click').on('click', function () {
                    openComprasAuditLog('<?= base_url('admin/ordenes-compra/getLog') ?>/' + r.id);
                });
            }
            $('#btnOcModalPrint').removeClass('d-none').attr('href', '<?= base_url('admin/ordenes-compra/print') ?>/' + r.id);

            $('#tbodyOcLines').empty();
            if (r.lineas && r.lineas.length) {
                r.lineas.forEach(function (ln) { buildOcLineRow(ln); });
            } else {
                buildOcLineRow();
            }

            const locked = ['recibida', 'facturada', 'cerrada', 'cancelada'].includes(r.estatus);
            setOcFormReadOnly(readOnly || locked);
            $('#modalOrdenCompra').modal('show');
        }, 'json').fail(function () {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_get_fail') ?>' });
        });
    }

    // Guardar Orden de Compra
    $(document).on('click', '.btnSaveOcAction', function () {
        const accion      = $(this).data('accion');
        const idEmpresa   = $('#ocIdEmpresa').val();
        const idProveedor = $('#ocIdProveedor').val();

        if (!idEmpresa || idEmpresa === '0') {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_company_required') ?>' });
            $('#ocTabs a[href="#ocPaneGeneral"]').tab('show');
            return;
        }
        if (!idProveedor || idProveedor === '0') {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_supplier_required') ?>' });
            $('#ocTabs a[href="#ocPaneGeneral"]').tab('show');
            return;
        }

        const lineas = [];
        $('#tbodyOcLines tr').each(function () {
            const desc = ($(this).find('.oc-l-desc').val() || '').trim();
            if (!desc) return;
            lineas.push({
                id:                  $(this).data('line-id') || 0,
                baseType:            $(this).data('base-type') || null,
                baseId:              $(this).data('base-id') || null,
                baseLineId:          $(this).data('base-line-id') || null,
                tipoLinea:           $(this).find('.oc-l-tipo').val() || 'articulo',
                idProducto:          $(this).find('.oc-l-idprod').val() || null,
                codigoProducto:      $(this).find('.oc-l-cod').val(),
                codigoProveedor:     $(this).find('.oc-l-codprov').val(),
                descripcion:         desc,
                especificaciones:    $(this).find('.oc-l-espec').val(),
                marca:               $(this).find('.oc-l-marca').val(),
                fechaEntregaLinea:   $(this).find('.oc-l-fecha').val(),
                unidadMedida:        $(this).find('.oc-l-um').val() || 'PZA',
                cantidadOrdenada:    parseFloat($(this).find('.oc-l-qty').val()) || 1,
                precioUnitario:      parseFloat($(this).find('.oc-l-price').val()) || 0,
                porcentajeDescuento: parseFloat($(this).find('.oc-l-disc').val()) || 0,
                porcentajeIVA:       parseFloat($(this).find('.oc-l-iva').val()) || 0,
                porcentajeRetIVA:    parseFloat($(this).find('.oc-l-retiva').val()) || 0,
                porcentajeRetISR:    parseFloat($(this).find('.oc-l-retisr').val()) || 0,
                porcentajeIEPS:      parseFloat($(this).find('.oc-l-ieps').val()) || 0
            });
        });

        if (lineas.length === 0) {
            Toast.fire({ icon: 'error', title: '<?= lang('compras.msg.msg_lines_required') ?>' });
            $('#ocTabs a[href="#ocPaneLines"]').tab('show');
            return;
        }

        const $btns = $('.btnSaveOcAction');
        $btns.prop('disabled', true);

        const formData = new FormData(document.getElementById('form-orden-compra'));
        formData.append('accionGuardar', accion);
        formData.append('lineas', JSON.stringify(lineas));

        $.ajax({
            url: '<?= base_url('admin/ordenes-compra/save') ?>',
            method: 'POST',
            data: formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json'
        }).done(function (resp) {
            $btns.prop('disabled', false);
            Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_insert') ?>' });
            tableOrdenes.ajax.reload(null, false);
            $('#modalOrdenCompra').modal('hide');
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