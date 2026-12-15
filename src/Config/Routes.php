<?php

$routes->group('admin', static function ($routes) {
    $namespace = 'julio101290\boilerplatepurchases\Controllers';

    // =========================================================================
    // 1. REQUISICIONES DE COMPRA ("PEDIDOS DE COMPRA")
    // =========================================================================
    $routes->group('requisiciones-compra', [
        'namespace' => $namespace,
        'filter'    => 'permission:requisiciones-compra-permission',
    ], static function ($routes) {
        $routes->get('', 'RequisicionesCompraController::index');
        $routes->post('get', 'RequisicionesCompraController::getRequisicion');
        $routes->post('save', 'RequisicionesCompraController::save');
        $routes->post('changeStatus', 'RequisicionesCompraController::changeStatus');
        $routes->delete('(:num)', 'RequisicionesCompraController::delete/$1');
        $routes->get('getLog/(:num)', 'RequisicionesCompraController::getLog/$1');
        $routes->get('getOpenForCopy', 'RequisicionesCompraController::getOpenForCopy');
        $routes->get('getLinesForCopy/(:num)', 'RequisicionesCompraController::getLinesForCopy/$1');
    });

    // =========================================================================
    // 2. COTIZACIONES DE COMPRA (OFERTA DE COMPRA)
    // =========================================================================
    $routes->group('cotizaciones-compra', [
        'namespace' => $namespace,
        'filter'    => 'permission:cotizaciones-compra-permission',
    ], static function ($routes) {
        $routes->get('', 'CotizacionesCompraController::index');
        $routes->post('get', 'CotizacionesCompraController::getCotizacion');
        $routes->post('save', 'CotizacionesCompraController::save');
        $routes->post('changeStatus', 'CotizacionesCompraController::changeStatus');
        $routes->post('markWinner', 'CotizacionesCompraController::markWinner');
        $routes->get('compare/(:num)', 'CotizacionesCompraController::compareByRequisicion/$1');
        $routes->delete('(:num)', 'CotizacionesCompraController::delete/$1');
        $routes->get('getLog/(:num)', 'CotizacionesCompraController::getLog/$1');
        $routes->get('getOpenForCopy', 'CotizacionesCompraController::getOpenForCopy');
        $routes->get('getLinesForCopy/(:num)', 'CotizacionesCompraController::getLinesForCopy/$1');
    });

    // =========================================================================
    // 3. ÓRDENES DE COMPRA (PEDIDOS)
    // =========================================================================
    $routes->group('ordenes-compra', [
        'namespace' => $namespace,
        'filter'    => 'permission:ordenes-compra-permission',
    ], static function ($routes) {
        $routes->get('', 'OrdenesCompraController::index');
        $routes->post('get', 'OrdenesCompraController::getOrden');
        $routes->post('save', 'OrdenesCompraController::save');
        $routes->post('changeStatus', 'OrdenesCompraController::changeStatus');
        $routes->delete('(:num)', 'OrdenesCompraController::delete/$1');
        $routes->get('getLog/(:num)', 'OrdenesCompraController::getLog/$1');
        $routes->get('print/(:num)', 'OrdenesCompraController::printOrder/$1');
    });

    // =========================================================================
    // 4. MAPA DE RELACIONES Y ENDPOINTS AUXILIARES
    // =========================================================================
    $routes->group('compras', [
        'namespace' => $namespace,
        'filter'    => 'login',
    ], static function ($routes) {
        $routes->get('mapa-relaciones/(:segment)/(:num)', 'ComprasMapaController::getMap/$1/$2');
        $routes->post('getProductosAjax', 'ComprasMapaController::getProductosAjax');
        $routes->post('getSucursalesAjax', 'ComprasMapaController::getSucursalesAjax');
        $routes->post('getAlmacenesAjax', 'ComprasMapaController::getAlmacenesAjax');
    });
});