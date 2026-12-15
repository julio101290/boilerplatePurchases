<?= $this->include('julio101290\boilerplate\Views\load\select2') ?>
<?= $this->include('julio101290\boilerplate\Views\load\datatables') ?>
<?= $this->extend('julio101290\boilerplate\Views\layout\index') ?>

<?= $this->section('content') ?>

<?= $this->include('julio101290\boilerplatepurchases\Views\cotizaciones/modalCaptureCotizacion') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\cotizaciones/modalCompareCotizaciones') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalMapaRelaciones') ?>
<?= $this->include('julio101290\boilerplatepurchases\Views\shared/modalLogCompras') ?>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-file-signature mr-1"></i>
            <?= lang('compras.cotizaciones.subtitle') ?>
        </h3>
        <div class="card-tools">
            <?php if (!empty($permisos['crear'])): ?>
                <button type="button" class="btn btn-info btn-sm btnAddCotizacion" data-toggle="modal" data-target="#modalCotizacionCompra">
                    <i class="fas fa-plus mr-1"></i>
                    <?= lang('compras.cotizaciones.add') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <!-- Barra de filtros -->
        <div class="row mb-3 align-items-end bg-light p-2 rounded border">
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label for="filtroCotEmpresa" class="small font-weight-bold mb-1"><?= lang('compras.fields.empresa') ?></label>
                <select id="filtroCotEmpresa" class="form-control form-control-sm">
                    <option value="0"><?= lang('compras.filters.allCompanies') ?></option>
                    <?php foreach ($empresas as $emp): ?>
                        <option value="<?= esc($emp['id']) ?>"><?= esc($emp['id'] . ' - ' . $emp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label for="filtroCotEstatus" class="small font-weight-bold mb-1"><?= lang('compras.fields.estatus') ?></label>
                <select id="filtroCotEstatus" class="form-control form-control-sm">
                    <option value="todos"><?= lang('compras.filters.allStatuses') ?></option>
                    <?php foreach (['borrador', 'enviada', 'recibida', 'en_evaluacion', 'ganadora', 'rechazada', 'parcialmente_ordenada', 'ordenada', 'vencida', 'cancelada'] as $st): ?>
                        <option value="<?= $st ?>"><?= lang('compras.status.' . $st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroCotDesde" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateFrom') ?></label>
                <input type="date" id="filtroCotDesde" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label for="filtroCotHasta" class="small font-weight-bold mb-1"><?= lang('compras.filters.dateTo') ?></label>
                <input type="date" id="filtroCotHasta" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 col-sm-6 text-right">
                <button type="button" id="btnLimpiarFiltrosCot" class="btn btn-outline-secondary btn-sm btn-block">
                    <i class="fas fa-eraser mr-1"></i> <?= lang('compras.filters.clear') ?>
                </button>
            </div>
        </div>

        <!-- Tabla de Cotizaciones -->
        <div class="table-responsive">
            <table id="tableCotizaciones" class="table table-striped table-hover table-sm va-middle w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= lang('compras.fields.codigo') ?></th>
                        <th><?= lang('compras.fields.empresa') ?></th>
                        <th><?= lang('compras.fields.proveedor') ?></th>
                        <th><?= lang('compras.tabs.commercial') ?></th>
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
    const PERMISOS_COT = <?= json_encode($permisos ?? []) ?>;
    const COT_STATUS_LABELS = <?= json_encode([
        'borrador'              => lang('compras.status.borrador'),
        'enviada'               => lang('compras.status.enviada'),
        'recibida'              => lang('compras.status.recibida'),
        'en_evaluacion'         => lang('compras.status.en_evaluacion'),
        'ganadora'              => lang('compras.status.ganadora'),
        'rechazada'             => lang('compras.status.rechazada'),
        'parcialmente_ordenada' => lang('compras.status.parcialmente_ordenada'),
        'ordenada'              => lang('compras.status.ordenada'),
        'vencida'               => lang('compras.status.vencida'),
        'cancelada'             => lang('compras.status.cancelada'),
    ]) ?>;

    function escHtmlCot(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtMoneyCot(val) {
        return Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderCotStars(score) {
        const n = parseInt(score, 10) || 0;
        if (n <= 0) return '';
        let html = '<span class="ml-1" title="' + n + '/5">';
        for (let i = 1; i <= 5; i++) {
            html += i <= n
                ? '<i class="fas fa-star text-warning" style="font-size:0.7rem;"></i>'
                : '<i class="far fa-star text-muted" style="font-size:0.7rem;"></i>';
        }
        return html + '</span>';
    }

    function renderCotStatusBadge(st, esGanadora) {
        const map = {
            borrador: 'badge-secondary',
            enviada: 'badge-info',
            recibida: 'badge-primary',
            en_evaluacion: 'badge-warning',
            ganadora: 'badge-success',
            rechazada: 'badge-danger',
            parcialmente_ordenada: 'badge-primary',
            ordenada: 'badge-success',
            vencida: 'badge-dark',
            cancelada: 'badge-danger'
        };
        const cls = map[st] || 'badge-secondary';
        const lbl = COT_STATUS_LABELS[st] || st;
        let html  = `<span class="badge ${cls}">${escHtmlCot(lbl)}</span>`;
        if (parseInt(esGanadora, 10) === 1 && st !== 'ganadora') {
            html += ` <span class="badge badge-success"><i class="fas fa-trophy mr-1"></i><?= lang('compras.cotizaciones.winnerBadge') ?></span>`;
        }
        return html;
    }

    var tableCotizaciones = $('#tableCotizaciones').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: '<?= base_url('admin/cotizaciones-compra') ?>',
            method: 'GET',
            dataType: 'json',
            data: function (d) {
                d.filtroEmpresa = $('#filtroCotEmpresa').val();
                d.filtroEstatus = $('#filtroCotEstatus').val();
                d.filtroDesde   = $('#filtroCotDesde').val();
                d.filtroHasta   = $('#filtroCotHasta').val();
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
                    let html = `<div><span class="badge badge-dark">${escHtmlCot(data || ('COT-' + row.id))}</span>`;
                    if (parseInt(row.esGanadora, 10) === 1) {
                        html += ` <i class="fas fa-trophy text-warning ml-1" title="<?= lang('compras.cotizaciones.winnerBadge') ?>"></i>`;
                    }
                    html += `</div>`;
                    if (row.referenciaProveedor) {
                        html += `<div class="small text-muted">Ref: ${escHtmlCot(row.referenciaProveedor)}</div>`;
                    }
                    html += `<div class="small text-muted"><i class="far fa-calendar-alt mr-1"></i>${escHtmlCot(row.fechaDocumento || '')}`;
                    if (row.fechaVigencia) {
                        html += ` &middot; Vig: ${escHtmlCot(row.fechaVigencia)}`;
                    }
                    html += `</div>`;
                    return html;
                }
            },
            {
                data: 'nombreEmpresa',
                render: function (data, type, row) {
                    let html = `<div class="small font-weight-bold">${escHtmlCot(data)}</div>`;
                    if (row.proyectoObra) {
                        html += `<div class="small text-muted"><i class="fas fa-hard-hat mr-1"></i>${escHtmlCot(row.proyectoObra)}</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'proveedorDisplay',
                render: function (data, type, row) {
                    let html = `<div class="font-weight-bold small">${escHtmlCot(data || '—')}</div>`;
                    if (row.taxIDProveedor) {
                        html += `<code class="small">${escHtmlCot(row.taxIDProveedor)}</code>`;
                    }
                    html += renderCotStars(row.calificacionEvaluacion);
                    return html;
                }
            },
            {
                data: 'tiempoEntregaDias',
                render: function (data, type, row) {
                    const diasEnt = parseInt(data, 10) || 0;
                    const diasCr  = parseInt(row.diasCredito, 10) || 0;
                    let html = `<div><span class="badge badge-info mr-1">${escHtmlCot(row.moneda || 'MXN')}</span>`;
                    html += diasCr > 0
                        ? `<span class="badge badge-light border">${diasCr}d créd.</span>`
                        : `<span class="badge badge-light border">Contado</span>`;
                    html += `</div>`;
                    if (diasEnt > 0) {
                        html += `<div class="small text-muted mt-1"><i class="fas fa-shipping-fast mr-1"></i>${diasEnt} día(s)</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'total',
                className: 'text-right',
                render: function (data, type, row) {
                    return `<div class="font-weight-bold">${escHtmlCot(row.moneda || 'MXN')} $${fmtMoneyCot(data)}</div>` +
                           `<div class="small text-muted">${parseInt(row.totalPartidas || 0, 10)} partida(s)</div>`;
                }
            },
            {
                data: 'estatus',
                render: function (data, type, row) {
                    return renderCotStatusBadge(data, row.esGanadora);
                }
            },
            {
                data: null,
                className: 'text-right py-1 align-middle text-nowrap',
                render: function (row) {
                    const editable = !['ordenada', 'cancelada'].includes(row.estatus);
                    const canOrder = ['recibida', 'en_evaluacion', 'ganadora', 'parcialmente_ordenada'].includes(row.estatus);

                    let html = `<div class="btn-group btn-group-sm">`;

                    if (PERMISOS_COT.actualizar && editable) {
                        html += `<button type="button" class="btn btn-warning btnEditCot" data-id="${row.id}" title="<?= lang('compras.cotizaciones.edit') ?>"><i class="fas fa-edit"></i></button>`;
                    } else if (PERMISOS_COT.ver) {
                        html += `<button type="button" class="btn btn-secondary btnViewCot" data-id="${row.id}" title="<?= lang('compras.cotizaciones.view') ?>"><i class="fas fa-eye"></i></button>`;
                    }

                    if (PERMISOS_COT.mapa) {
                        html += `<button type="button" class="btn btn-primary btnMapaCot" data-id="${row.id}" title="<?= lang('compras.buttons.viewMap') ?>"><i class="fas fa-project-diagram"></i></button>`;
                    }

                    if (PERMISOS_COT.log) {
                        html += `<button type="button" class="btn btn-info btnLogCot" data-id="${row.id}" title="<?= lang('compras.buttons.viewLog') ?>"><i class="fas fa-history"></i></button>`;
                    }

                    html += `<button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown"></button>`;
                    html += `<div class="dropdown-menu dropdown-menu-right">`;

                    if (PERMISOS_COT.seleccionar && !['ganadora', 'ordenada', 'cancelada', 'vencida'].includes(row.estatus)) {
                        html += `<a class="dropdown-item text-success btnMarkWinnerCot" href="#" data-id="${row.id}"><i class="fas fa-trophy mr-2"></i><?= lang('compras.cotizaciones.markWinner') ?></a>`;
                    }

                    if (parseInt(row.linkedReqId, 10) > 0) {
                        html += `<a class="dropdown-item text-info btnCompareCot" href="#" data-req-id="${row.linkedReqId}"><i class="fas fa-balance-scale mr-2"></i><?= lang('compras.cotizaciones.compare') ?></a>`;
                    }

                    if (canOrder && PERMISOS_COT.crearOrden) {
                        html += `<a class="dropdown-item text-primary" href="<?= base_url('admin/ordenes-compra') ?>?fromCot=${row.id}"><i class="fas fa-file-invoice-dollar mr-2"></i><?= lang('compras.cotizaciones.copyToOrder') ?></a>`;
                    }

                    if (PERMISOS_COT.seleccionar && !['rechazada', 'ordenada', 'cancelada'].includes(row.estatus)) {
                        html += `<div class="dropdown-divider"></div>`;
                        html += `<a class="dropdown-item text-danger btnStatusCot" href="#" data-id="${row.id}" data-action="rechazada"><i class="fas fa-times-circle mr-2"></i><?= lang('compras.buttons.reject') ?></a>`;
                    }

                    if (PERMISOS_COT.borrar && row.estatus !== 'cancelada') {
                        html += `<a class="dropdown-item text-warning btnStatusCot" href="#" data-id="${row.id}" data-action="cancelar"><i class="fas fa-ban mr-2"></i><?= lang('compras.buttons.cancelDoc') ?></a>`;
                        html += `<a class="dropdown-item text-danger btnDeleteCot" href="#" data-id="${row.id}"><i class="fas fa-trash mr-2"></i><?= lang('compras.buttons.removeLine') ?></a>`;
                    }

                    html += `</div></div>`;
                    return html;
                }
            }
        ]
    });

    // Filtros
    $('#filtroCotEmpresa, #filtroCotEstatus, #filtroCotDesde, #filtroCotHasta').on('change', function () {
        tableCotizaciones.ajax.reload();
    });

    $('#btnLimpiarFiltrosCot').on('click', function () {
        $('#filtroCotEmpresa').val('0');
        $('#filtroCotEstatus').val('todos');
        $('#filtroCotDesde').val('');
        $('#filtroCotHasta').val('');
        tableCotizaciones.ajax.reload();
    });

    // Acciones
    $('#tableCotizaciones').on('click', '.btnEditCot', function () {
        openCotizacionModal($(this).data('id'), false);
    });

    $('#tableCotizaciones').on('click', '.btnViewCot', function () {
        openCotizacionModal($(this).data('id'), true);
    });

    $('#tableCotizaciones').on('click', '.btnMapaCot', function () {
        if (typeof openComprasRelationshipMap === 'function') {
            openComprasRelationshipMap('cotizacion', $(this).data('id'));
        }
    });

    $('#tableCotizaciones').on('click', '.btnLogCot', function () {
        if (typeof openComprasAuditLog === 'function') {
            openComprasAuditLog('<?= base_url('admin/cotizaciones-compra/getLog') ?>/' + $(this).data('id'));
        }
    });

    $('#tableCotizaciones').on('click', '.btnCompareCot', function (e) {
        e.preventDefault();
        if (typeof openCompareCotizacionesModal === 'function') {
            openCompareCotizacionesModal($(this).data('req-id'));
        }
    });

    // Marcar como ganadora
    $('#tableCotizaciones').on('click', '.btnMarkWinnerCot', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        promptMarkWinnerCot(id);
    });

    function promptMarkWinnerCot(id) {
        Swal.fire({
            title: '<?= lang('compras.cotizaciones.markWinner') ?>',
            html: `
                <div class="text-left">
                    <label class="small font-weight-bold"><?= lang('compras.fields.calificacionEvaluacion') ?> (1-5)</label>
                    <select id="swalWinnerScore" class="form-control form-control-sm mb-2">
                        <option value="5" selected>5 - Excelente</option>
                        <option value="4">4 - Muy buena</option>
                        <option value="3">3 - Buena</option>
                        <option value="2">2 - Regular</option>
                        <option value="1">1 - Baja</option>
                    </select>
                    <label class="small font-weight-bold"><?= lang('compras.fields.motivoSeleccionRechazo') ?></label>
                    <textarea id="swalWinnerReason" class="form-control form-control-sm mb-2" rows="2" placeholder="<?= lang('compras.msg.msg_reason_prompt') ?>"></textarea>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="swalRejectOthers" checked>
                        <label class="custom-control-label small" for="swalRejectOthers">Marcar como rechazadas las demás cotizaciones de la misma requisición</label>
                    </div>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<?= lang('compras.buttons.selectWinner') ?>',
            cancelButtonText: '<?= lang('compras.buttons.close') ?>',
            preConfirm: () => ({
                calificacion: $('#swalWinnerScore').val(),
                motivo: $('#swalWinnerReason').val(),
                rejectOthers: $('#swalRejectOthers').is(':checked') ? 1 : 0
            })
        }).then((res) => {
            if (!res.value) return;

            $.post('<?= base_url('admin/cotizaciones-compra/markWinner') ?>', {
                idCotizacion: id,
                calificacion: res.value.calificacion,
                motivo: res.value.motivo,
                rejectOthers: res.value.rejectOthers
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_winner_selected') ?>' });
                tableCotizaciones.ajax.reload(null, false);
                $('#modalCompareCotizaciones').modal('hide');
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    }

    // Cambiar estatus
    $('#tableCotizaciones').on('click', '.btnStatusCot', function (e) {
        e.preventDefault();
        const id     = $(this).data('id');
        const action = $(this).data('action');

        Swal.fire({
            title: action === 'rechazada' ? '<?= lang('compras.msg.msg_confirm_reject') ?>' : '<?= lang('compras.msg.msg_confirm_cancel') ?>',
            input: 'textarea',
            inputPlaceholder: '<?= lang('compras.msg.msg_reason_prompt') ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'OK',
            cancelButtonText: '<?= lang('compras.buttons.close') ?>'
        }).then((res) => {
            if (res.dismiss) return;

            $.post('<?= base_url('admin/cotizaciones-compra/changeStatus') ?>', {
                idCotizacion: id,
                accion: action,
                motivo: typeof res.value === 'string' ? res.value : ''
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_status_updated') ?>' });
                tableCotizaciones.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Eliminar
    $('#tableCotizaciones').on('click', '.btnDeleteCot', function (e) {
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
                url: '<?= base_url('admin/cotizaciones-compra') ?>/' + id,
                method: 'DELETE'
            }).done(function (resp) {
                Toast.fire({ icon: 'success', title: resp.message || '<?= lang('compras.msg.msg_delete') ?>' });
                tableCotizaciones.ajax.reload(null, false);
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                Toast.fire({ icon: 'error', title: msg });
            });
        });
    });

    // Soporte para apertura directa (?open=ID) o copia directa desde Pedido de Compra (?fromReq=ID)
    $(function () {
        const params  = new URLSearchParams(window.location.search);
        const openId  = parseInt(params.get('open') || '0', 10);
        const fromReq = parseInt(params.get('fromReq') || '0', 10);

        if (openId > 0) {
            openCotizacionModal(openId, !PERMISOS_COT.actualizar);
        } else if (fromReq > 0 && PERMISOS_COT.crear) {
            resetCotizacionModal();
            $('#modalCotTitle').html('<i class="fas fa-plus-circle mr-1"></i> <?= lang('compras.cotizaciones.add') ?>');
            $('#modalCotizacionCompra').modal('show');
            importRequisicionIntoCotizacion(fromReq);
        }
    });
</script>
<?= $this->endSection() ?>