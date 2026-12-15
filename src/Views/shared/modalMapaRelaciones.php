<!-- Modal Mapa de Relaciones de Compras -->
<div class="modal fade" id="modalMapaRelacionesCompras" tabindex="-1" role="dialog" aria-labelledby="modalMapaRelacionesTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="max-width: 94%;">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <div>
                    <h5 class="modal-title mb-0" id="modalMapaRelacionesTitle">
                        <i class="fas fa-project-diagram mr-1"></i> <?= lang('compras.map.title') ?>
                    </h5>
                    <small class="d-block opacity-75"><?= lang('compras.map.subtitle') ?></small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body bg-light">
                <div class="alert alert-white bg-white border py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center small">
                    <div>
                        <i class="fas fa-hand-pointer text-primary mr-1"></i>
                        <?= lang('compras.map.legend') ?>
                    </div>
                    <div class="mt-1 mt-md-0">
                        <span class="badge badge-primary mr-1"><i class="fas fa-clipboard-list mr-1"></i><?= lang('compras.map.docTypes.requisicion') ?></span>
                        <i class="fas fa-arrow-right text-muted mx-1"></i>
                        <span class="badge badge-info mr-1"><i class="fas fa-file-signature mr-1"></i><?= lang('compras.map.docTypes.cotizacion') ?></span>
                        <i class="fas fa-arrow-right text-muted mx-1"></i>
                        <span class="badge badge-success"><i class="fas fa-file-invoice-dollar mr-1"></i><?= lang('compras.map.docTypes.orden') ?></span>
                    </div>
                </div>

                <!-- Contenedor del grafo + capa SVG de flechas -->
                <div id="comprasMapStageWrapper" class="compras-map-wrapper position-relative bg-white border rounded p-3">
                    <svg id="comprasMapSvgOverlay" class="compras-map-svg"></svg>
                    <div id="comprasMapContent">
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                            <div>Cargando mapa de relaciones...</div>
                        </div>
                    </div>
                </div>

                <!-- Detalle de vínculos / aristas -->
                <div id="comprasMapEdgesTableWrap" class="mt-3 d-none">
                    <div class="card card-outline card-secondary mb-0">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0 small font-weight-bold">
                                <i class="fas fa-exchange-alt mr-1"></i> <?= lang('compras.map.totalLinked') ?>
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0 small">
                                    <thead class="thead-light">
                                        <tr>
                                            <th><?= lang('compras.map.origin') ?></th>
                                            <th></th>
                                            <th><?= lang('compras.map.destination') ?></th>
                                            <th><?= lang('compras.map.relationType') ?></th>
                                            <th class="text-right"><?= lang('compras.fields.cantidad') ?></th>
                                            <th class="text-right"><?= lang('compras.fields.total') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody id="comprasMapEdgesBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> <?= lang('compras.buttons.close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .compras-map-wrapper {
        min-height: 320px;
        overflow-x: auto;
    }
    .compras-map-svg {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
    }
    .compras-map-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(250px, 1fr));
        gap: 48px;
        position: relative;
        z-index: 2;
        min-width: 820px;
    }
    .compras-map-column-header {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 6px 10px;
        border-radius: 4px;
        margin-bottom: 14px;
        text-align: center;
    }
    .compras-map-card {
        display: block;
        text-decoration: none !important;
        color: inherit !important;
        background: #ffffff;
        border: 2px solid #dee2e6;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 16px;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        position: relative;
    }
    .compras-map-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.10);
        border-color: #007bff;
    }
    .compras-map-card.is-current {
        border-color: #f39c12 !important;
        box-shadow: 0 0 0 3px rgba(243, 156, 18, 0.28);
        background: #fffdf5;
    }
    .compras-map-card.stage-requisicion { border-left: 5px solid #007bff; }
    .compras-map-card.stage-cotizacion  { border-left: 5px solid #17a2b8; }
    .compras-map-card.stage-orden       { border-left: 5px solid #28a745; }
    .compras-map-current-pill {
        position: absolute;
        top: -10px;
        right: 10px;
        font-size: 0.68rem;
    }
</style>

<?= $this->section('js') ?>
<script>
    (function () {
        let lastComprasMapData = null;

        const MAP_REL_TYPE_LABELS = <?= json_encode([
            'copia_total'   => lang('compras.map.copia_total'),
            'copia_parcial' => lang('compras.map.copia_parcial'),
            'referencia'    => lang('compras.map.referencia'),
        ]) ?>;

        function escMapHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function fmtMapMoney(val) {
            return Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function renderStageColumn(stageKey, title, headerCls, iconCls, items) {
            let html = `<div class="compras-map-col" data-stage="${stageKey}">`;
            html += `<div class="compras-map-column-header ${headerCls}"><i class="${iconCls} mr-1"></i>${escMapHtml(title)} (${items.length})</div>`;

            if (!items.length) {
                html += `<div class="text-center text-muted small border rounded py-4 bg-light font-italic">—</div>`;
            } else {
                items.forEach(function (node) {
                    const currentCls   = node.isCurrent ? 'is-current' : '';
                    const winnerBadge  = node.esGanadora ? ' <i class="fas fa-trophy text-warning ml-1" title="<?= lang('compras.cotizaciones.winnerBadge') ?>"></i>' : '';
                    const currentPill  = node.isCurrent
                        ? `<span class="badge badge-warning compras-map-current-pill"><i class="fas fa-map-marker-alt mr-1"></i><?= lang('compras.map.current') ?></span>`
                        : '';

                    html += `
                        <a href="${escMapHtml(node.url)}" class="compras-map-card stage-${stageKey} ${currentCls}" data-node-key="${escMapHtml(node.nodeKey)}" title="<?= lang('compras.map.openDocument') ?>">
                            ${currentPill}
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge badge-dark">${escMapHtml(node.codigo)}</span>
                                <span class="badge ${escMapHtml(node.badgeClass || 'badge-secondary')}">${escMapHtml(node.estatusTxt || node.estatus)}</span>
                            </div>
                            <div class="font-weight-bold small text-truncate" title="${escMapHtml(node.titular)}">
                                ${escMapHtml(node.titular)}${winnerBadge}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top small">
                                <span class="text-muted"><i class="far fa-calendar-alt mr-1"></i>${escMapHtml(node.fecha || '')}</span>
                                <strong class="text-dark">${escMapHtml(node.moneda || 'MXN')} $${fmtMapMoney(node.total)}</strong>
                            </div>
                        </a>
                    `;
                });
            }

            html += `</div>`;
            return html;
        }

        function drawComprasMapConnectors(edges) {
            const wrapper = document.getElementById('comprasMapStageWrapper');
            const svg     = document.getElementById('comprasMapSvgOverlay');
            if (!wrapper || !svg) return;

            const wRect = wrapper.getBoundingClientRect();
            const width = Math.max(wrapper.scrollWidth, wRect.width);
            const height = Math.max(wrapper.scrollHeight, wRect.height);

            svg.setAttribute('width', width);
            svg.setAttribute('height', height);
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

            let svgInner = `
                <defs>
                    <marker id="comprasMapArrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto">
                        <path d="M0,1 L7,4 L0,7 Z" fill="#495057"></path>
                    </marker>
                    <marker id="comprasMapArrowPartial" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto">
                        <path d="M0,1 L7,4 L0,7 Z" fill="#fd7e14"></path>
                    </marker>
                </defs>
            `;

            (edges || []).forEach(function (edge) {
                const fromEl = wrapper.querySelector(`[data-node-key="${edge.from}"]`);
                const toEl   = wrapper.querySelector(`[data-node-key="${edge.to}"]`);
                if (!fromEl || !toEl) return;

                const fRect = fromEl.getBoundingClientRect();
                const tRect = toEl.getBoundingClientRect();

                const x1 = (fRect.right - wRect.left) + wrapper.scrollLeft;
                const y1 = (fRect.top - wRect.top) + (fRect.height / 2) + wrapper.scrollTop;
                const x2 = (tRect.left - wRect.left) + wrapper.scrollLeft - 3;
                const y2 = (tRect.top - wRect.top) + (tRect.height / 2) + wrapper.scrollTop;

                const dx = Math.max(40, Math.abs(x2 - x1) * 0.45);
                const isPartial = edge.tipoRelacion === 'copia_parcial';
                const stroke = isPartial ? '#fd7e14' : '#495057';
                const dash   = isPartial ? '6,4' : '';
                const marker = isPartial ? 'url(#comprasMapArrowPartial)' : 'url(#comprasMapArrow)';

                svgInner += `
                    <path d="M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}"
                          fill="none"
                          stroke="${stroke}"
                          stroke-width="2"
                          ${dash ? `stroke-dasharray="${dash}"` : ''}
                          marker-end="${marker}" />
                `;
            });

            svg.innerHTML = svgInner;
        }

        function renderEdgesSummaryTable(nodes, edges) {
            const $wrap = $('#comprasMapEdgesTableWrap');
            const $body = $('#comprasMapEdgesBody');
            $body.empty();

            if (!edges || !edges.length) {
                $wrap.addClass('d-none');
                return;
            }

            const nodeMap = {};
            (nodes || []).forEach(function (n) { nodeMap[n.nodeKey] = n; });

            edges.forEach(function (e) {
                const orig = nodeMap[e.from] || { codigo: e.from, tipoLabel: e.origenTipo };
                const dest = nodeMap[e.to]   || { codigo: e.to,   tipoLabel: e.destinoTipo };
                const relLbl = MAP_REL_TYPE_LABELS[e.tipoRelacion] || e.tipoRelacion;
                const relCls = e.tipoRelacion === 'copia_parcial' ? 'badge-warning' : 'badge-success';

                $body.append(`
                    <tr>
                        <td>
                            <span class="badge badge-dark mr-1">${escMapHtml(orig.codigo)}</span>
                            <span class="text-muted">${escMapHtml(orig.tipoLabel || '')}</span>
                        </td>
                        <td class="text-center text-muted"><i class="fas fa-long-arrow-alt-right"></i></td>
                        <td>
                            <span class="badge badge-dark mr-1">${escMapHtml(dest.codigo)}</span>
                            <span class="text-muted">${escMapHtml(dest.tipoLabel || '')}</span>
                        </td>
                        <td>
                            <span class="badge ${relCls}">${escMapHtml(relLbl)}</span>
                            <span class="text-muted ml-1">(${parseInt(e.lineasVinculadas || 0, 10)} lín.)</span>
                        </td>
                        <td class="text-right font-weight-bold">${Number(e.cantidadVinculada || 0).toFixed(2)}</td>
                        <td class="text-right font-weight-bold">$${fmtMapMoney(e.montoVinculado)}</td>
                    </tr>
                `);
            });

            $wrap.removeClass('d-none');
        }

        window.openComprasRelationshipMap = function (docType, docId) {
            lastComprasMapData = null;
            $('#comprasMapEdgesTableWrap').addClass('d-none');
            $('#comprasMapSvgOverlay').empty();
            $('#comprasMapContent').html(
                '<div class="text-center py-5 text-muted">' +
                '<i class="fas fa-spinner fa-spin fa-2x mb-2"></i>' +
                '<div>Cargando mapa de relaciones...</div></div>'
            );
            $('#modalMapaRelacionesCompras').modal('show');

            $.get('<?= base_url('admin/compras/mapa-relaciones') ?>/' + encodeURIComponent(docType) + '/' + encodeURIComponent(docId), function (res) {
                lastComprasMapData = res;
                const stages = res.stages || { requisicion: [], cotizacion: [], orden: [] };
                const edges  = res.edges || [];
                const nodes  = res.nodes || [];

                if (!nodes.length) {
                    $('#comprasMapContent').html(
                        '<div class="alert alert-light border text-center text-muted mb-0">' +
                        '<i class="fas fa-unlink fa-2x mb-2 d-block"></i><?= lang('compras.map.empty') ?></div>'
                    );
                    return;
                }

                let gridHtml = '<div class="compras-map-grid">';
                gridHtml += renderStageColumn('requisicion', '<?= lang('compras.map.docTypes.requisicion') ?>', 'bg-primary text-white', 'fas fa-clipboard-list', stages.requisicion || []);
                gridHtml += renderStageColumn('cotizacion',  '<?= lang('compras.map.docTypes.cotizacion') ?>',  'bg-info text-white',    'fas fa-file-signature', stages.cotizacion || []);
                gridHtml += renderStageColumn('orden',       '<?= lang('compras.map.docTypes.orden') ?>',       'bg-success text-white', 'fas fa-file-invoice-dollar', stages.orden || []);
                gridHtml += '</div>';

                if (!edges.length) {
                    gridHtml += '<div class="text-center text-muted small mt-3"><i class="fas fa-info-circle mr-1"></i><?= lang('compras.map.empty') ?></div>';
                }

                $('#comprasMapContent').html(gridHtml);
                renderEdgesSummaryTable(nodes, edges);

                // Dibujar conectores una vez renderizado el DOM dentro del modal visible
                setTimeout(function () {
                    drawComprasMapConnectors(edges);
                }, 180);
            }, 'json').fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.messages && xhr.responseJSON.messages.error)
                    ? xhr.responseJSON.messages.error
                    : '<?= lang('compras.msg.msg_comm_error') ?>';
                $('#comprasMapContent').html(
                    '<div class="alert alert-danger mb-0"><i class="fas fa-exclamation-triangle mr-1"></i>' + escMapHtml(msg) + '</div>'
                );
            });
        };

        $('#modalMapaRelacionesCompras').on('shown.bs.modal', function () {
            if (lastComprasMapData && lastComprasMapData.edges) {
                drawComprasMapConnectors(lastComprasMapData.edges);
            }
        });

        $(window).on('resize', function () {
            if ($('#modalMapaRelacionesCompras').hasClass('show') && lastComprasMapData && lastComprasMapData.edges) {
                drawComprasMapConnectors(lastComprasMapData.edges);
            }
        });
    })();
</script>
<?= $this->endSection() ?>