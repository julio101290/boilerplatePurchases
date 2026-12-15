<!-- Modal Comparativo de Cotizaciones de Compra -->
<div class="modal fade" id="modalCompareCotizaciones" tabindex="-1" role="dialog" aria-labelledby="modalCompareCotTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title" id="modalCompareCotTitle">
                    <i class="fas fa-balance-scale mr-1"></i> <?= lang('compras.cotizaciones.compare') ?>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body bg-light" id="compareCotBody">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                    <div>Cargando comparativo...</div>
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
    function openCompareCotizacionesModal(idRequisicion) {
        $('#compareCotBody').html(
            '<div class="text-center py-4 text-muted">' +
            '<i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Cargando comparativo...</div></div>'
        );
        $('#modalCompareCotizaciones').modal('show');

        $.get('<?= base_url('admin/cotizaciones-compra/compare') ?>/' + idRequisicion, function (res) {
            const req    = res.requisicion || {};
            const quotes = res.cotizaciones || [];

            if (quotes.length === 0) {
                $('#compareCotBody').html(
                    '<div class="alert alert-light border text-center text-muted mb-0">No hay cotizaciones activas para comparar.</div>'
                );
                return;
            }

            const minTotal = Math.min.apply(null, quotes.map(q => parseFloat(q.total || 0)));
            const minDays  = Math.min.apply(null, quotes.map(q => parseInt(q.tiempoEntregaDias || 9999, 10)));

            let html = `
                <div class="alert alert-white bg-white border mb-3 py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge badge-primary mr-1">${escHtmlCot(req.codigo || ('REQ-' + req.id))}</span>
                        <strong>${escHtmlCot(req.nombreSolicitante || '')}</strong>
                        <span class="text-muted small ml-2">${escHtmlCot(req.departamento || '')}</span>
                    </div>
                    <div class="small text-muted">${quotes.length} oferta(s) recibida(s)</div>
                </div>
                <div class="row">
            `;

            quotes.forEach(function (q) {
                const isBestPrice = Math.abs(parseFloat(q.total || 0) - minTotal) < 0.01;
                const isBestTime  = parseInt(q.tiempoEntregaDias || 9999, 10) === minDays && minDays < 9999;
                const isWinner    = parseInt(q.esGanadora || 0, 10) === 1;

                html += `<div class="col-md-4 mb-3">`;
                html += `<div class="card h-100 shadow-sm ${isWinner ? 'border-success' : (isBestPrice ? 'border-info' : '')}">`;
                html += `  <div class="card-header py-2 ${isWinner ? 'bg-success text-white' : 'bg-white'}">`;
                html += `    <div class="d-flex justify-content-between align-items-center">`;
                html += `      <span class="badge ${isWinner ? 'badge-light text-success' : 'badge-dark'}">${escHtmlCot(q.codigo)}</span>`;
                html +=        isWinner ? `<span class="small font-weight-bold"><i class="fas fa-trophy mr-1"></i><?= lang('compras.cotizaciones.winnerBadge') ?></span>` : renderCotStatusBadge(q.estatus, q.esGanadora);
                html += `    </div>`;
                html += `    <div class="font-weight-bold mt-1">${escHtmlCot(q.nombreProveedor || '—')}</div>`;
                html += `  </div>`;

                html += `  <div class="card-body py-2 small">`;
                html += `    <div class="d-flex justify-content-between border-bottom pb-1 mb-1">`;
                html += `      <span><?= lang('compras.fields.total') ?>:</span>`;
                html += `      <strong class="${isBestPrice ? 'text-success' : ''}">${escHtmlCot(q.moneda || 'MXN')} $${fmtMoneyCot(q.total)} ${isBestPrice ? '<i class="fas fa-check-circle" title="Mejor precio"></i>' : ''}</strong>`;
                html += `    </div>`;
                html += `    <div class="d-flex justify-content-between border-bottom pb-1 mb-1">`;
                html += `      <span><?= lang('compras.fields.tiempoEntregaDias') ?>:</span>`;
                html += `      <strong class="${isBestTime ? 'text-info' : ''}">${parseInt(q.tiempoEntregaDias || 0, 10)} día(s)</strong>`;
                html += `    </div>`;
                html += `    <div class="d-flex justify-content-between border-bottom pb-1 mb-1">`;
                html += `      <span><?= lang('compras.fields.diasCredito') ?>:</span>`;
                html += `      <span>${parseInt(q.diasCredito || 0, 10)} día(s)</span>`;
                html += `    </div>`;
                html += `    <div class="d-flex justify-content-between border-bottom pb-1 mb-2">`;
                html += `      <span><?= lang('compras.fields.garantia') ?>:</span>`;
                html += `      <span>${escHtmlCot(q.garantia || '—')}</span>`;
                html += `    </div>`;

                if (q.lineas && q.lineas.length) {
                    html += `    <table class="table table-xs table-bordered mb-0">`;
                    html += `      <thead class="thead-light"><tr><th><?= lang('compras.fields.descripcion') ?></th><th class="text-right">P.U.</th></tr></thead><tbody>`;
                    q.lineas.forEach(function (ln) {
                        html += `<tr><td class="text-truncate" style="max-width:160px;" title="${escHtmlCot(ln.descripcion)}">${escHtmlCot(ln.descripcion)}</td><td class="text-right">$${fmtMoneyCot(ln.precioUnitario)}</td></tr>`;
                    });
                    html += `      </tbody></table>`;
                }
                html += `  </div>`;

                html += `  <div class="card-footer bg-white py-2 d-flex justify-content-between">`;
                if (PERMISOS_COT.seleccionar && !isWinner) {
                    html += `<button type="button" class="btn btn-success btn-xs" onclick="promptMarkWinnerCot(${q.id})"><i class="fas fa-trophy mr-1"></i><?= lang('compras.buttons.selectWinner') ?></button>`;
                } else {
                    html += `<span></span>`;
                }
                if (PERMISOS_COT.crearOrden) {
                    html += `<a href="<?= base_url('admin/ordenes-compra') ?>?fromCot=${q.id}" class="btn btn-primary btn-xs"><i class="fas fa-file-invoice-dollar mr-1"></i><?= lang('compras.cotizaciones.copyToOrder') ?></a>`;
                }
                html += `  </div>`;
                html += `</div></div>`;
            });

            html += `</div>`;
            $('#compareCotBody').html(html);
        }, 'json').fail(function () {
            $('#compareCotBody').html('<div class="alert alert-danger mb-0">Error al cargar el comparativo.</div>');
        });
    }
</script>
<?= $this->endSection() ?>