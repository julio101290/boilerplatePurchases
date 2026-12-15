<!-- Modal Historial de Modificaciones (Compras) -->
<div class="modal fade" id="modalLogCompras" tabindex="-1" role="dialog" aria-labelledby="modalLogComprasTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title" id="modalLogComprasTitle">
                    <i class="fas fa-history mr-1"></i> <?= lang('compras.log.title') ?>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body bg-light">
                <div id="logComprasHeader" class="mb-3 d-none">
                    <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded border">
                        <div>
                            <span class="badge badge-dark mr-1" id="logComprasCodigo"></span>
                            <strong id="logComprasTitulo"></strong>
                        </div>
                        <small class="text-muted">Módulo: <code id="logComprasModuleCode"></code></small>
                    </div>
                </div>

                <div id="logComprasBody">
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                        <div><?= lang('compras.log.loading') ?></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <?= lang('compras.buttons.close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->section('js') ?>
<script>
    (function () {
        function escLogHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderComprasLogBadge(accion) {
            switch (String(accion || '').toUpperCase()) {
                case 'CREAR':
                    return '<span class="badge badge-success"><i class="fas fa-plus-circle mr-1"></i><?= lang('compras.log.created') ?></span>';
                case 'ACTUALIZAR':
                    return '<span class="badge badge-warning"><i class="fas fa-edit mr-1"></i><?= lang('compras.log.updated') ?></span>';
                case 'ELIMINAR':
                    return '<span class="badge badge-danger"><i class="fas fa-trash mr-1"></i><?= lang('compras.log.deleted') ?></span>';
                case 'CAMBIO_ESTATUS':
                    return '<span class="badge badge-primary"><i class="fas fa-exchange-alt mr-1"></i><?= lang('compras.log.statusChanged') ?></span>';
                default:
                    return '<span class="badge badge-secondary"><i class="fas fa-info-circle mr-1"></i>' + escLogHtml(accion || 'EVENTO') + '</span>';
            }
        }

        window.openComprasAuditLog = function (endpointUrl) {
            $('#logComprasHeader').addClass('d-none');
            $('#logComprasBody').html(
                '<div class="text-center py-4 text-muted">' +
                '<i class="fas fa-spinner fa-spin fa-2x mb-2"></i>' +
                '<div><?= lang('compras.log.loading') ?></div></div>'
            );
            $('#modalLogCompras').modal('show');

            $.ajax({
                url: endpointUrl,
                method: 'GET',
                dataType: 'json',
                success: function (res) {
                    const doc = res.documento || {};
                    $('#logComprasCodigo').text(doc.codigo || ('#' + (doc.id || '')));
                    $('#logComprasTitulo').text(doc.titulo || '');
                    $('#logComprasModuleCode').text(res.moduleCode || '');
                    $('#logComprasHeader').removeClass('d-none');

                    const historial = res.historial || [];
                    if (historial.length === 0) {
                        $('#logComprasBody').html(
                            '<div class="alert alert-light border text-center text-muted mb-0">' +
                            '<i class="far fa-clock fa-2x mb-2 d-block"></i>' +
                            '<?= lang('compras.log.empty') ?></div>'
                        );
                        return;
                    }

                    let html = '';
                    historial.forEach(function (item) {
                        html += '<div class="card card-outline card-secondary mb-3 shadow-sm">';
                        html += '  <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center bg-white">';
                        html += '    <div>';
                        html +=        renderComprasLogBadge(item.accion) + ' ';
                        html += '      <strong class="ml-1 small">' + escLogHtml(item.resumen) + '</strong>';
                        html += '    </div>';
                        html += '    <div class="small text-muted text-right">';
                        html += '      <i class="fas fa-user mr-1"></i><strong>' + escLogHtml(item.usuario || 'Sistema') + '</strong>';
                        html += '      <span class="mx-1">&middot;</span>';
                        html += '      <i class="far fa-calendar-alt mr-1"></i>' + escLogHtml(item.fecha || '');
                        html += '    </div>';
                        html += '  </div>';

                        if (item.cambios && item.cambios.length > 0) {
                            html += '  <div class="card-body p-0">';
                            html += '    <div class="table-responsive">';
                            html += '      <table class="table table-sm table-bordered mb-0 small">';
                            html += '        <thead class="thead-light">';
                            html += '          <tr>';
                            html += '            <th style="width:26%;"><?= lang('compras.log.field') ?></th>';
                            html += '            <th style="width:37%;"><?= lang('compras.log.oldValue') ?></th>';
                            html += '            <th style="width:37%;"><?= lang('compras.log.newValue') ?></th>';
                            html += '          </tr>';
                            html += '        </thead>';
                            html += '        <tbody>';

                            item.cambios.forEach(function (c) {
                                const antesHtml = (c.antes === null || c.antes === undefined || c.antes === '')
                                    ? '<span class="text-muted font-italic">—</span>'
                                    : '<span class="text-danger" style="text-decoration:line-through;">' + escLogHtml(c.antes) + '</span>';

                                const despuesHtml = (c.despues === null || c.despues === undefined || c.despues === '')
                                    ? '<span class="text-muted font-italic">—</span>'
                                    : '<span class="text-success font-weight-bold">' + escLogHtml(c.despues) + '</span>';

                                html += '          <tr>';
                                html += '            <td class="font-weight-bold bg-light">' + escLogHtml(c.etiqueta || c.campo) + '</td>';
                                html += '            <td>' + antesHtml + '</td>';
                                html += '            <td>' + despuesHtml + '</td>';
                                html += '          </tr>';
                            });

                            html += '        </tbody>';
                            html += '      </table>';
                            html += '    </div>';
                            html += '  </div>';
                        }

                        html += '</div>';
                    });

                    $('#logComprasBody').html(html);
                },
                error: function () {
                    $('#logComprasBody').html(
                        '<div class="alert alert-danger mb-0">' +
                        '<i class="fas fa-exclamation-triangle mr-1"></i> <?= lang('compras.log.error') ?>' +
                        '</div>'
                    );
                }
            });
        };
    })();
</script>
<?= $this->endSection() ?>