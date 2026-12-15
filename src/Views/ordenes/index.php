<?= $this->include('julio101290\boilerplate\Views\load\select2') ?>
<?= $this->include('julio101290\boilerplate\Views\load\datatables') ?>
<?= $this->extend('julio101290\boilerplate\Views\layout\index') ?>

<?= $this->section('content') ?>

<?= $this->include('julio101290\boilerplatepurchases\Views\ordenes/modalCaptureOrden') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalMapaRelaciones') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalLogCompras') ?>

<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-file-invoice-dollar mr-1"></i>
            <?= lang('compras.ordenes.subtitle') ?>
        </h3>
        <div class="card-tools">
            <?php if (!empty($permisos['crear'])): ?>
                <button type="button" class="btn btn-success btn-sm btnAddOrden" data-toggle="modal" data-target="#modalOrdenCompra">
                    <i class="fas fa-plus mr-1"></i>
                    <?= lang('compras.ordenes.add') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <!-- Barra de filtros -->
        <div class="row mb-3 align-items-end bg-light p-2 rounded border">
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label for="filtroOcEmpresa" class="small font-weight-bold mb-1"><?= lang('compras.fields.empresa') ?></label>
                <select id="filtroOcEmpresa" class="form-control form-control-sm">
                    <option value="0"><?= lang('compras.filters.allCompanies') ?></option>
                    <?php foreach ($empresas as $emp): ?>
                        <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroOcEstatus" class="small font-weight-bold mb-1"><?= lang('compras.fields.estatus') ?></label>
                <select id="filtroOcEstatus" class="form-control form-control-sm">
                    <option value="todos"><?= lang('compras.filters.allStatuses') ?></option>
                    <?php foreach (['borrador', 'pendiente_aprobacion', 'aprobada', 'enviada_proveedor', 'confirmada', 'parcialmente_recibida', 'recibida', 'facturada', 'cerrada', 'cancelada'] as $st): ?>
                        <option value="<?= $st ?>"><?= lang('compras.status.' . $st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroOcPrioridad" class="small font-weight-bold mb-1"><?= lang('compras.fields.prioridad') ?></label>
                <select id="filtroOcPrioridad" class="form-control form-control-sm">
                    <option value="todos"><?= lang('compras.filters.allPriorities') ?></option>
                    <?php foreach (['baja', 'normal', 'alta', 'urgente'] as $pr): ?>
                        <option value="<?= $pr ?>"><?= lang('compras.priority.' . $pr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroOcDesde" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateFrom') ?></label>
                <input type="date" id="filtroOcDesde" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroOcHasta" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateTo') ?></label>
                <input type="date" id="filtroOcHasta" class="form-control form-control-sm">
            </div>

            <div class="col-md-1 col-sm-6 text-right">
                <button type="button" id="btnLimpiarFiltrosOc" class="btn btn-outline-secondary btn-sm btn-block" title="<?= lang('compras.filters.clear') ?>">
                    <i class="fas fa-eraser"></i>
                </button>
            </div>
        </div>

        <!-- Tabla de Órdenes de Compra -->
        <div class="table-responsive">
            <table id="tableOrdenes" class="table table-striped table-hover table-sm va-middle w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= lang('compras.fields.codigo') ?></th>
                        <th><?= lang('compras.fields.empresa') ?> / <?= lang('compras.fields.proyectoObra') ?></th>
                        <th><?= lang('compras.fields.proveedor') ?></th>
                        <th><?= lang('compras.fields.prioridad') ?> / <?= lang('compras.fields.diasCredito') ?></th>
                        <th class="text-right"><?= lang('compras.fields.total') ?></th>
                        <th><?= lang('compras.fields.estatus') ?></th>
                        <th class="text-right"><?= lang('compras.fields.actions') ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('js') ?>
<script>
    const PERMISOS_OC = <?= json_encode($permisos ?? []) ?>;
    const OC_STATUS_LABELS = <?= json_encode([
        'borrador'              => lang('compras.status.borrador'),
        'pendiente_aprobacion'  => lang('compras.status.pendiente_aprobacion'),
        'aprobada'              => lang('compras.status.aprobada'),
        'enviada_proveedor'     => lang('compras.status.enviada_proveedor'),
        'confirmada'            => lang('compras.status.confirmada'),
        'parcialmente_recibida' => lang('compras.status.parcialmente_recibida'),
        'recibida'              => lang('compras.status.recibida'),
        'facturada'             => lang('compras.status.facturada'),
        'cerrada'               => lang('compras.status.cerrada'),
        'cancelada'             => lang('compras.status.cancelada'),
    ]) ?>;
    const OC_PRIORITY_LABELS = <?= json_encode([
        'baja'    => lang('compras.priority.baja'),
        'normal'  => lang('compras.priority.normal'),
        'alta'    => lang('compras.priority.alta'),
        'urgente' => lang('compras.priority.urgente'),
    ]) ?>;

    function escHtmlOc(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtMoneyOc(val) {
        return Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderOcPriorityBadge(p) {
        const map = {
            baja: 'badge-light border text-muted',
            normal: 'badge-info',
            alta: 'badge-warning',
            urgente: 'badge-danger'
        };
        return `<span class="badge ${map[p] || 'badge-secondary'}">${escHtmlOc(OC_PRIORITY_LABELS[p] || p)}</span>`;
    }

    function renderOcStatusBadge(st) {
        const map = {
            borrador: 'badge-secondary',
            pendiente_aprobacion: 'badge-warning',
            aprobada: 'badge-success',
            enviada_proveedor: 'badge-info',
            confirmada: 'badge-primary',
            parcialmente_recibida: 'badge-warning',
            recibida: 'badge-success',
            facturada: 'badge-success',
            cerrada: 'badge-dark',
            cancelada: 'badge-danger'
        };
        return `<span class="badge ${map[st] || 'badge-secondary'}">${escHtmlOc(OC_STATUS_LABELS[st] || st)}</span>`;
    }

    var tableOrdenes = $('#tableOrdenes').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: '<?= base_url('admin/ordenes-compra') ?>',
            method: 'GET',
            dataType: 'json',
            data: function (d) {
                d.filtroEmpresa   = $('#filtroOcEmpresa').val();
                d.filtroEstatus   = $('#filtroOcEstatus').val();
                d.filtroPrioridad = $('#filtroOcPrioridad').val();
                d.filtroDesde     = $('#filtroOcDesde').val();
                d.filtroHasta     = $('#filtroOcHasta').val();
            }
        },
        columnDefs: [
            { responsivePriority: 2, targets: [1, 3] },
            { orderable: false, searchable: false, responsivePriority: 1, targets: [7] }
        ],
        columns: [
            { data: 'id', width: '45px' },
            {
                data: 'codigo',
                render: function (data, type, row) {
                    let html = `<div><span class="badge badge-dark">${escHtmlOc(data || ('OC-' + row.id))}</span>`;
                    if (row.sapDocNum) {
                        html += ` <span class="badge badge-light border" title="SAP DocNum">SAP #${escHtmlOc(row.sapDocNum)}</span>`;
                    }
                    html += `</div>`;
                    html += `<div class="small text-muted"><i class="far fa-calendar-alt mr-1"></i>${escHtmlOc(row.fechaDocumento || '')}`;
                    if (row.fechaEntregaRequerida) {
                        html += ` &rarr; <span title="<?= lang('compras.fields.fechaEntregaRequerida') ?>">${escHtmlOc(row.fechaEntregaRequerida)}</span>`;
                    }
                    html += `</div>`;
                    return html;
                }
            },
            {
                data: 'nombreEmpresa',
                render: function (data, type, row) {
                    let html = `<div class="small font-weight-bold">${escHtmlOc(data)}</div>`;
                    let meta = [];
                    if (row.departamento) meta.push(escHtmlOc(row.departamento));
                    if (row.centroCosto)  meta.push('CC: ' + escHtmlOc(row.centroCosto));
                    if (row.proyectoObra) meta.push(`<i class="fas fa-hard-hat mr-1"></i>${escHtmlOc(row.proyectoObra)}`);
                    if (meta.length) {
                        html += `<div class="small text-muted">${meta.join(' &middot; ')}</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'proveedorDisplay',
                render: function (data, type, row) {
                    let html = `<div class="font-weight-bold small">${escHtmlOc(data || '—')}</div>`;
                    if (row.taxIDProveedor) {
                        html += `<code class="small">${escHtmlOc(row.taxIDProveedor)}</code>`;
                    }
                    if (row.referenciaProveedor) {
                        html += `<div class="small text-muted">Ref: ${escHtmlOc(row.referenciaProveedor)}</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'prioridad',
                render: function (data, type, row) {
                    const diasCr = parseInt(row.diasCredito, 10) || 0;
                    let html = `<div>${renderOcPriorityBadge(data)} <span class="badge badge-info">${escHtmlOc(row.moneda || 'MXN')}</span></div>`;
                    html += `<div class="small text-muted mt-1">${diasCr > 0 ? diasCr + 'd crédito' : 'Contado'}</div>`;
                    return html;
                }
            },
            {
                data: 'total',
                className: 'text-right',
                render: function (data, type, row) {
                    let html = `<div class="font-weight-bold">${escHtmlOc(row.moneda || 'MXN')} $${fmtMoneyOc(data)}</div>`;
                    if (parseFloat(row.anticipoMonto || 0) > 0) {
                        html += `<div class="small text-info">Ant: $${fmtMoneyOc(row.anticipoMonto)}</div>`;
                    }
                    html += `<div class="small text-muted">${parseInt(row.totalPartidas || 0, 10)} partida(s)</div>`;
                    return html;
                }
            },
            {
                data: 'estatus',
                render: function (data) {
                    return renderOcStatusBadge(data);
                }
            },
            {
                data: null,
                className: 'text-right py-1 align-middle text-nowrap',
                render: function (row) {
                    const editable = !['recibida', 'facturada', 'cerrada', 'cancelada'].includes(row.estatus);

                    let html = `<div class="btn-group btn-group-sm">`;

                    if (PERMISOS_OC.actualizar && editable) {
                        html += `<button type="button" class="btn btn-warning btnEditOc" data-id="${row.id}" title="<?= lang('compras.ordenes.edit') ?>"><i class="fas fa-edit"></i></button>`;
                    } else if (PERMISOS_OC.ver) {
                        html += `<button type="button" class="btn btn-secondary btnViewOc" data-id="${row.id}" title="<?= lang('compras.ordenes.view') ?>"><i class="fas fa-eye"></i></button>`;
                    }

                    html += `<a href="<?= base_url('admin/ordenes-compra/print') ?>/${row.id}" target="_blank" class="btn btn-default border" title="<?= lang('compras.ordenes.print') ?>"><i class="fas fa-print"></i></a>`;

                    if (PERMISOS_OC.mapa) {
                        html += `<button type="button" class="btn btn-primary btnMapaOc" data-id="${row.id}" title="<?= lang('compras.buttons.viewMap') ?>"><i class="fas fa-project-diagram"></i></button>`;
                    }

                    if (PERMISOS_OC.log) {
                        html += `<button type="button" class="btn btn-info btnLogOc" data-id="${row.id}" title="<?= lang('compras.buttons.viewLog') ?>"><i class="fas fa-history"></i></button>`;
                    }

                    html += `<button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown"></button>`;
                    html += `<div class="dropdown-menu dropdown-menu-right">`;

                    if (PERMISOS_OC.aprobar && ['borrador', 'pendiente_aprobacion'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-success btnStatusOc" href="#" data-id="${row.id}" data-action="aprobar"><i class="fas fa-check-circle mr-2"></i><?= lang('compras.ordenes.approve') ?></a>`;
                    }
                    if (PERMISOS_OC.aprobar && ['pendiente_aprobacion', 'aprobada'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-danger btnStatusOc" href="#" data-id="${row.id}" data-action="rechazar"><i class="fas fa-times-circle mr-2"></i><?= lang('compras.ordenes.reject') ?></a>`;
                    }
                    if ((PERMISOS_OC.actualizar || PERMISOS_OC.aprobar) && ['aprobada'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-info btnStatusOc" href="#" data-id="${row.id}" data-action="enviada_proveedor"><i class="fas fa-paper-plane mr-2"></i><?= lang('compras.ordenes.sendSupplier') ?></a>`;
                    }
                    if ((PERMISOS_OC.actualizar || PERMISOS_OC.aprobar) && ['aprobada', 'enviada_proveedor'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-primary btnStatusOc" href="#" data-id="${row.id}" data-action="confirmada"><i class="fas fa-handshake mr-2"></i><?= lang('compras.status.confirmada') ?></a>`;
                    }

                    if (PERMISOS_OC.aprobar && !['cerrada', 'cancelada'].includes(row.estatus)) {
                        html += `<div class="dropdown-divider"></div>`;
                        html += `<a class="dropdown-item text-dark btnStatusOc" href="#" data-id="${row.id}" data-action="cerrar"><i class="fas fa-lock mr-2"></i><?= lang('compras.ordenes.close') ?></a>`;
                    }

                    if (PERMISOS_OC.borrar && row.estatus !== 'cancelada') {
                        html += `<a class="dropdown-item text-warning btnStatusOc" href="#" data-id="${row.id}" data-action="cancelar"><i class="fas fa-ban mr-2"></i><?= lang('compras.buttons.cancelDoc') ?></a>`;
                        html += `<a class="dropdown-item text-danger btnDeleteOc" href="#" data-id="${row.id}"><i class="fas fa-trash mr-2"></i><?= lang('compras.buttons.removeLine') ?></a>`;
                    }

                    html += `</div></div>`;
                    return html;
                }
            }
        ]
    });

    // Filtros
    $('#filtroOcEmpresa, #filtroOcEstatus, #filtroOcPrioridad, #filtroOcDesde, #filtroOcHasta').on('change', function () {
        tableOrdenes.ajax.reload();
    });

    $('#btnLimpiarFiltrosOc').on('click', function () {
        $('#filtroOcEmpresa').val('0');
        $('#filtroOcEstatus').val('todos');
        $('#filtroOcPrioridad').val('todos');
        $('#filtroOcDesde').val('');
        $('#filtroOcHasta').val('');
        tableOrdenes.ajax.reload();
    });

    // Acciones por fila
    $('#tableOrdenes').on('click', '.btnEditOc', function () {
        openOrdenModal($(this).data('id'), false);
    });

    $('#tableOrdenes').on('click', '.btnViewOc', function () {
        openOrdenModal($(this).data('id'), true);
    });

    $('#tableOrdenes').on('click', '.btnMapaOc', function () {
        if (typeof openComprasRelationshipMap === 'function') {
            openComprasRelationshipMap('orden', $(this).data('id'));
        }
    });

    $('#tableOrdenes').on('click', '.btnLogOc', function () {
        if (typeof openComprasAuditLog === 'function') {
            openComprasAuditLog('<?= base_url('admin/ordenes-compra/getLog') ?>/' + $(this).data('id'));
        }
    });

    // Cambios de estatus
    $('#tableOrdenes').on('click', '.btnStatusOc', function (e) {
        e.preventDefault();
        const id     = $(this).data('id');
        const action = $(this).data('action');

        const needsReason = (action === 'rechazar' || action === 'cancelar');
        const swalConfig  = {
            title: needsReason
                ? (action === 'rechazar' ? '<?= lang('compras.msg.msg_confirm_reject') ?>' : '<?= lang('compras.msg.msg_confirm_cancel') ?>')
                : '<?= lang('compras.msg.msg_confirm_approve') ?>',
            icon: needsReason ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: 'OK',
            cancelButtonText: '<?= lang('compras.buttons.close') ?>'
        };

        if (needsReason) {
            swalConfig.input = 'textarea';
            swalConfig.inputPlaceholder = '<?= lang('compras.msg.msg_reason_prompt') ?>';
        }

        Swal.fire(swalConfig).then((res) => {
            if (res.dismiss) return;

            $.post('<?= base_url('admin/ordenes-compra/changeStatus') ?>', {
                idOrdenCompra: id,
                accion: action,
                motivo: typeof res.value === 'string' ? res.value : ''
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_status_updated') ?>' });
                tableOrdenes.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Eliminar orden
    $('#tableOrdenes').on('click', '.btnDeleteOc', function (e) {
        e.preventDefault();
        const id = $(this).data('id');

        Swal.fire({
            title: '<?= lang('compras.msg.msg_confirm_delete') ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: '<?= lang('boilerplate.global.sweet.confirm_delete') ?>'
        }).then((res) => {
            if (!res.value) return;

            $.ajax({
                url: '<?= base_url('admin/ordenes-compra') ?>/' + id,
                method: 'DELETE'
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_delete') ?>' });
                tableOrdenes.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Apertura automática desde Mapa (?open=ID), Requisición (?fromReq=ID) o Cotización (?fromCot=ID)
    $(function () {
        const params  = new URLSearchParams(window.location.search);
        const openId  = parseInt(params.get('open') || '0', 10);
        const fromReq = parseInt(params.get('fromReq') || '0', 10);
        const fromCot = parseInt(params.get('fromCot') || '0', 10);

        if (openId > 0) {
            openOrdenModal(openId, !PERMISOS_OC.actualizar);
        } else if (fromCot > 0 && PERMISOS_OC.crear) {
            resetOrdenModal();
            $('#modalOcTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.ordenes.add') ?>');
            $('#modalOrdenCompra').modal('show');
            importCotizacionIntoOrden(fromCot);
        } else if (fromReq > 0 && PERMISOS_OC.crear) {
            resetOrdenModal();
            $('#modalOcTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.ordenes.add') ?>');
            $('#modalOrdenCompra').modal('show');
            importRequisicionIntoOrden(fromReq);
        }
    });
</script>
<?= $this->endSection() ?>