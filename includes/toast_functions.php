<?php
// ============================================
// FUNCIONES PARA TOASTS (SIN HTML)
// ============================================

function agregar_toast($mensaje, $tipo = 'success', $duracion = 4000) {
    if (!isset($_SESSION['toasts'])) {
        $_SESSION['toasts'] = [];
    }
    $_SESSION['toasts'][] = [
        'mensaje' => $mensaje,
        'tipo' => $tipo,
        'duracion' => $duracion
    ];
}

function tiene_toasts() {
    return isset($_SESSION['toasts']) && !empty($_SESSION['toasts']);
}

function obtener_toasts() {
    $toasts = $_SESSION['toasts'] ?? [];
    $_SESSION['toasts'] = [];
    return $toasts;
}
?>