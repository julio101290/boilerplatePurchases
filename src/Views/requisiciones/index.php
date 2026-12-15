<?= $this->include('julio101290\boilerplate\Views\load\select2') ?>
<?= $this->include('julio101290\boilerplate\Views\load\datatables') ?>
<?= $this->extend('julio101290\boilerplate\Views\layout\index') ?>

<?= $this->section('content') ?>

<?= $this->include('julio101290\boilerplatepurchases\Views\requisiciones/modalCaptureRequisicion') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalMapaRelaciones') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalLogCompras') ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-clipboard-list mr-1"></i>
            <?= lang('compras.requisiciones.subtitle') ?>
        </h3>
        <div class="card-tools">
            <?php if (!empty($permisos['crear'])): ?>
                <button type="button" class="btn btn-primary btn-sm btnAddRequisicion" data-toggle="modal" data-target="#modalRequisicionCompra">
                    <i class="fas fa-plus mr-1"></i>
                    <?= lang('compras.requisiciones.add') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <!-- Barra de filtros -->
        <div class="row mb-3 align-items-end bg-light p-2 rounded border">
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label for="filtroReqEmpresa" class="small font-weight-bold mb-1"><?= lang('compras.fields.empresa') ?></label>
                <select id="filtroReqEmpresa" class="form-control form-control-sm">
                    <option value="0"><?= lang('compras.filters.allCompanies') ?></option>
                    <?php foreach ($empresas as $emp): ?>
                        <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroReqEstatus" class="small font-weight-bold mb-1"><?= lang('compras.fields.estatus') ?></label>
                <select id="filtroReqEstatus" class="form-control form-control-sm">
                    <option value="todos"><?= lang('compras.filters.allStatuses') ?></option>
                    <?php foreach (['borrador', 'pendiente_aprobacion', 'aprobada', 'rechazada', 'en_cotizacion', 'parcialmente_ordenada', 'ordenada', 'cerrada', 'cancelada'] as $st): ?>
                        <option value="<?= $st ?>"><?= lang('compras.status.' . $st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroReqPrioridad" class="small font-weight-bold mb-1"><?= lang('compras.fields.prioridad') ?></label>
                <select id="filtroReqPrioridad" class="form-control form-control-sm">
                    <option value="todos"><?= lang('compras.filters.allPriorities') ?></option>
                    <?php foreach (['baja', 'normal', 'alta', 'urgente'] as $pr): ?>
                        <option value="<?= $pr ?>"><?= lang('compras.priority.' . $pr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroReqDesde" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateFrom') ?></label>
                <input type="date" id="filtroReqDesde" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroReqHasta" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateTo') ?></label>
                <input type="date" id="filtroReqHasta" class="form-control form-control-sm">
            </div>

            <div class="col-md-1 col-sm-6 text-right">
                <button type="button" id="btnLimpiarFiltrosReq" class="btn btn-outline-secondary btn-sm btn-block" title="<?= lang('compras.filters.clear') ?>">
                    <i class="fas fa-eraser"></i>
                </button>
            </div>
        </div>

        <!-- Tabla de Requisiciones -->
        <div class="table-responsive">
            <table id="tableRequisiciones" class="table table-striped table-hover table-sm va-middle w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= lang('compras.fields.codigo') ?></th>
                        <th><?= lang('compras.fields.empresa') ?> / <?= lang('compras.fields.departamento') ?></th>
                        <th><?= lang('compras.fields.solicitante') ?></th>
                        <th><?= lang('compras.fields.prioridad') ?></th>
                        <th class="text-right"><?= lang('compras.fields.totalEstimado') ?></th>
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
    const PERMISOS_REQ = <?= json_encode($permisos ?? []) ?>;
    const REQ_STATUS_LABELS = <?= json_encode([
        'borrador'              => lang('compras.status.borrador'),
        'pendiente_aprobacion'  => lang('compras.status.pendiente_aprobacion'),
        'aprobada'              => lang('compras.status.aprobada'),
        'rechazada'             => lang('compras.status.rechazada'),
        'en_cotizacion'         => lang('compras.status.en_cotizacion'),
        'parcialmente_ordenada' => lang('compras.status.parcialmente_ordenada'),
        'ordenada'              => lang('compras.status.ordenada'),
        'cerrada'               => lang('compras.status.cerrada'),
        'cancelada'             => lang('compras.status.cancelada'),
    ]) ?>;
    const REQ_PRIORITY_LABELS = <?= json_encode([
        'baja'    => lang('compras.priority.baja'),
        'normal'  => lang('compras.priority.normal'),
        'alta'    => lang('compras.priority.alta'),
        'urgente' => lang('compras.priority.urgente'),
    ]) ?>;

    function escHtmlReq(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtMoneyReq(val) {
        return Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderReqPriorityBadge(p) {
        const map = {
            baja: 'badge-light border text-muted',
            normal: 'badge-info',
            alta: 'badge-warning',
            urgente: 'badge-danger'
        };
        const cls = map[p] || 'badge-secondary';
        const lbl = REQ_PRIORITY_LABELS[p] || p;
        return `<span class="badge ${cls}">${escHtmlReq(lbl)}</span>`;
    }

    function renderReqStatusBadge(st) {
        const map = {
            borrador: 'badge-secondary',
            pendiente_aprobacion: 'badge-warning',
            aprobada: 'badge-success',
            rechazada: 'badge-danger',
            en_cotizacion: 'badge-info',
            parcialmente_ordenada: 'badge-primary',
            ordenada: 'badge-success',
            cerrada: 'badge-dark',
            cancelada: 'badge-danger'
        };
        const cls = map[st] || 'badge-secondary';
        const lbl = REQ_STATUS_LABELS[st] || st;
        return `<span class="badge ${cls}">${escHtmlReq(lbl)}</span>`;
    }

    var tableRequisiciones = $('#tableRequisiciones').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: '<?= base_url('admin/requisiciones-compra') ?>',
            method: 'GET',
            dataType: 'json',
            data: function (d) {
                d.filtroEmpresa   = $('#filtroReqEmpresa').val();
                d.filtroEstatus   = $('#filtroReqEstatus').val();
                d.filtroPrioridad = $('#filtroReqPrioridad').val();
                d.filtroDesde     = $('#filtroReqDesde').val();
                d.filtroHasta     = $('#filtroReqHasta').val();
            }
        },
        columnDefs: [
            { responsivePriority: 2, targets: [1] },
            { orderable: false, searchable: false, responsivePriority: 1, targets: [7] }
        ],
        columns: [
            { data: 'id', width: '45px' },
            {
                data: 'codigo',
                render: function (data, type, row) {
                    let html = `<div><span class="badge badge-dark">${escHtmlReq(data || ('REQ-' + row.id))}</span></div>`;
                    html += `<div class="small text-muted"><i class="far fa-calendar-alt mr-1"></i>${escHtmlReq(row.fechaDocumento || '')}`;
                    if (row.fechaNecesaria) {
                        html += ` &rarr; <span title="<?= lang('compras.fields.fechaNecesaria') ?>">${escHtmlReq(row.fechaNecesaria)}</span>`;
                    }
                    html += `</div>`;
                    return html;
                }
            },
            {
                data: 'nombreEmpresa',
                render: function (data, type, row) {
                    let html = `<div class="small font-weight-bold">${escHtmlReq(data)}</div>`;
                    let meta = [];
                    if (row.departamento) meta.push(`<i class="fas fa-sitemap mr-1"></i>${escHtmlReq(row.departamento)}`);
                    if (row.centroCosto)  meta.push(`CC: ${escHtmlReq(row.centroCosto)}`);
                    if (row.proyectoObra) meta.push(`<i class="fas fa-hard-hat mr-1"></i>${escHtmlReq(row.proyectoObra)}`);
                    if (meta.length) {
                        html += `<div class="small text-muted">${meta.join(' &middot; ')}</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'nombreSolicitante',
                render: function (data, type, row) {
                    let html = `<div class="small font-weight-bold"><i class="fas fa-user mr-1 text-muted"></i>${escHtmlReq(data || '—')}</div>`;
                    if (row.nombreProveedorSugerido) {
                        html += `<div class="small text-muted"><i class="fas fa-truck mr-1"></i>${escHtmlReq(row.nombreProveedorSugerido)}</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'prioridad',
                render: function (data) {
                    return renderReqPriorityBadge(data);
                }
            },
            {
                data: 'totalEstimado',
                className: 'text-right',
                render: function (data, type, row) {
                    return `<div class="font-weight-bold">${escHtmlReq(row.moneda || 'MXN')} $${fmtMoneyReq(data)}</div>` +
                           `<div class="small text-muted">${parseInt(row.totalPartidas || 0, 10)} partida(s)</div>`;
                }
            },
            {
                data: 'estatus',
                render: function (data) {
                    return renderReqStatusBadge(data);
                }
            },
            {
                data: null,
                className: 'text-right py-1 align-middle text-nowrap',
                render: function (row) {
                    const editable = !['ordenada', 'cerrada', 'cancelada'].includes(row.estatus);
                    const canCopy  = ['aprobada', 'en_cotizacion', 'parcialmente_ordenada'].includes(row.estatus);

                    let html = `<div class="btn-group btn-group-sm">`;

                    if (PERMISOS_REQ.actualizar && editable) {
                        html += `<button type="button" class="btn btn-warning btnEditReq" data-id="${row.id}" title="<?= lang('compras.requisiciones.edit') ?>"><i class="fas fa-edit"></i></button>`;
                    } else if (PERMISOS_REQ.ver) {
                        html += `<button type="button" class="btn btn-secondary btnViewReq" data-id="${row.id}" title="<?= lang('compras.requisiciones.view') ?>"><i class="fas fa-eye"></i></button>`;
                    }

                    if (PERMISOS_REQ.mapa) {
                        html += `<button type="button" class="btn btn-primary btnMapaReq" data-id="${row.id}" title="<?= lang('compras.buttons.viewMap') ?>"><i class="fas fa-project-diagram"></i></button>`;
                    }

                    if (PERMISOS_REQ.log) {
                        html += `<button type="button" class="btn btn-info btnLogReq" data-id="${row.id}" title="<?= lang('compras.buttons.viewLog') ?>"><i class="fas fa-history"></i></button>`;
                    }

                    // Menú desplegable de acciones de flujo
                    html += `<button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>`;
                    html += `<div class="dropdown-menu dropdown-menu-right">`;

                    if (PERMISOS_REQ.aprobar && ['borrador', 'pendiente_aprobacion', 'rechazada'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-success btnStatusReq" href="#" data-id="${row.id}" data-action="aprobar"><i class="fas fa-check-circle mr-2"></i><?= lang('compras.requisiciones.approve') ?></a>`;
                    }
                    if (PERMISOS_REQ.aprobar && ['pendiente_aprobacion', 'aprobada'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-danger btnStatusReq" href="#" data-id="${row.id}" data-action="rechazar"><i class="fas fa-times-circle mr-2"></i><?= lang('compras.requisiciones.reject') ?></a>`;
                    }

                    if (canCopy && PERMISOS_REQ.crearCot) {
                        html += `<a class="dropdown-item text-info" href="<?= base_url('admin/cotizaciones-compra') ?>?fromReq=${row.id}"><i class="fas fa-file-signature mr-2"></i><?= lang('compras.requisiciones.copyToQuote') ?></a>`;
                    }
                    if (canCopy && PERMISOS_REQ.crearOrden) {
                        html += `<a class="dropdown-item text-primary" href="<?= base_url('admin/ordenes-compra') ?>?fromReq=${row.id}"><i class="fas fa-file-invoice-dollar mr-2"></i><?= lang('compras.requisiciones.copyToOrder') ?></a>`;
                    }

                    if (PERMISOS_REQ.aprobar && !['cerrada', 'cancelada'].includes(row.estatus)) {
                        html += `<div class="dropdown-divider"></div>`;
                        html += `<a class="dropdown-item text-dark btnStatusReq" href="#" data-id="${row.id}" data-action="cerrar"><i class="fas fa-lock mr-2"></i><?= lang('compras.buttons.close') ?></a>`;
                    }

                    if (PERMISOS_REQ.borrar && !['cancelada'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-warning btnStatusReq" href="#" data-id="${row.id}" data-action="cancelar"><i class="fas fa-ban mr-2"></i><?= lang('compras.buttons.cancelDoc') ?></a>`;
                        html += `<a class="dropdown-item text-danger btnDeleteReq" href="#" data-id="${row.id}"><i class="fas fa-trash mr-2"></i><?= lang('compras.buttons.removeLine') ?></a>`;
                    }

                    html += `</div></div>`;
                    return html;
                }
            }
        ]
    });

    // Filtros dinámicos
    $('#filtroReqEmpresa, #filtroReqEstatus, #filtroReqPrioridad, #filtroReqDesde, #filtroReqHasta').on('change', function () {
        tableRequisiciones.ajax.reload();
    });

    $('#btnLimpiarFiltrosReq').on('click', function () {
        $('#filtroReqEmpresa').val('0');
        $('#filtroReqEstatus').val('todos');
        $('#filtroReqPrioridad').val('todos');
        $('#filtroReqDesde').val('');
        $('#filtroReqHasta').val('');
        tableRequisiciones.ajax.reload();
    });

    // Eventos de fila
    $('#tableRequisiciones').on('click', '.btnEditReq', function () {
        openRequisicionModal($(this).data('id'), false);
    });

    $('#tableRequisiciones').on('click', '.btnViewReq', function () {
        openRequisicionModal($(this).data('id'), true);
    });

    $('#tableRequisiciones').on('click', '.btnMapaReq', function () {
        if (typeof openComprasRelationshipMap === 'function') {
            openComprasRelationshipMap('requisicion', $(this).data('id'));
        }
    });

    $('#tableRequisiciones').on('click', '.btnLogReq', function () {
        if (typeof openComprasAuditLog === 'function') {
            openComprasAuditLog('<?= base_url('admin/requisiciones-compra/getLog') ?>/' + $(this).data('id'));
        }
    });

    // Cambios de estatus (aprobar / rechazar / cerrar / cancelar)
    $('#tableRequisiciones').on('click', '.btnStatusReq', function (e) {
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
            if (!res.isConfirmed && !res.value && res.value !== '') return;
            if (res.dismiss) return;

            $.post('<?= base_url('admin/requisiciones-compra/changeStatus') ?>', {
                idRequisicion: id,
                accion: action,
                motivo: typeof res.value === 'string' ? res.value : ''
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_status_updated') ?>' });
                tableRequisiciones.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Eliminar requisición
    $('#tableRequisiciones').on('click', '.btnDeleteReq', function (e) {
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
                url: '<?= base_url('admin/requisiciones-compra') ?>/' + id,
                method: 'DELETE'
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_delete') ?>' });
                tableRequisiciones.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Apertura automática cuando se navega desde el Mapa de Relaciones (?open=ID)
    $(function () {
        const params = new URLSearchParams(window.location.search);
        const openId = parseInt(params.get('open') || '0', 10);
        if (openId > 0) {
            openRequisicionModal(openId, !PERMISOS_REQ.actualizar);
        }
    });
</script>
<?= $this->endSection() ?>