<?php
// ============================================
// SISTEMA DE NOTIFICACIONES TOAST (HTML + JS)
// ============================================

// Incluir funciones
require_once __DIR__ . '/toast_functions.php';

// Obtener toasts de la sesión
$toasts = obtener_toasts();
?>
<!DOCTYPE html>
<style>
    /* ============================================
       TOAST NOTIFICATIONS - ESTILO PREMIUM
       ============================================ */
    .toast-container {
        position: fixed;
        top: 80px;
        right: 20px;
        z-index: 9999;
        display: flex;
        flex-direction: column;
        gap: 12px;
        max-width: 380px;
        width: 100%;
        pointer-events: none;
    }
    
    .toast-item {
        background: white;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 12px 40px rgba(0,0,0,0.12), 0 4px 12px rgba(0,0,0,0.06);
        display: flex;
        align-items: center;
        gap: 14px;
        transform: translateX(calc(100% + 30px));
        opacity: 0;
        transition: all 0.5s cubic-bezier(0.22, 1, 0.36, 1);
        pointer-events: all;
        border-left: 5px solid var(--toast-color, #10b981);
        min-width: 280px;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        position: relative;
        overflow: hidden;
    }
    
    .toast-item.show {
        transform: translateX(0);
        opacity: 1;
    }
    
    .toast-item .icon {
        font-size: 24px;
        color: var(--toast-color, #10b981);
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(var(--toast-color-rgb, 16, 185, 129), 0.10);
    }
    
    .toast-item .content {
        flex: 1;
        min-width: 0;
    }
    
    .toast-item .content .mensaje {
        font-size: 14px;
        font-weight: 500;
        color: #0f172a;
        line-height: 1.4;
    }
    
    .toast-item .close-btn {
        background: none;
        border: none;
        font-size: 18px;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px 6px;
        transition: color 0.2s;
        flex-shrink: 0;
    }
    
    .toast-item .close-btn:hover {
        color: #0f172a;
    }
    
    .toast-item .progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        background: var(--toast-color, #10b981);
        border-radius: 0 0 0 12px;
        transition: width 0.1s linear;
    }
    
    .toast-item.success { --toast-color: #10b981; --toast-color-rgb: 16, 185, 129; }
    .toast-item.error { --toast-color: #ef4444; --toast-color-rgb: 239, 68, 68; }
    .toast-item.warning { --toast-color: #f59e0b; --toast-color-rgb: 245, 158, 11; }
    .toast-item.info { --toast-color: #3b82f6; --toast-color-rgb: 59, 130, 246; }
    
    /* Animación de entrada */
    @keyframes slideInRight {
        from { transform: translateX(calc(100% + 30px)); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(calc(100% + 30px)); opacity: 0; }
    }
    
    /* Responsive */
    @media (max-width: 480px) {
        .toast-container {
            top: 70px;
            right: 10px;
            left: 10px;
            max-width: none;
        }
        .toast-item {
            min-width: auto;
            padding: 14px 16px;
        }
        .toast-item .content .mensaje {
            font-size: 13px;
        }
    }
</style>

<div class="toast-container" id="toastContainer"></div>

<script>
    // ============================================
    // TOAST NOTIFICATIONS - JAVASCRIPT
    // ============================================
    (function() {
        'use strict';
        
        let toastQueue = [];
        let isShowing = false;
        
        window.showToast = function(mensaje, tipo = 'success', duracion = 4000) {
            toastQueue.push({ mensaje, tipo, duracion });
            processQueue();
        };
        
        function processQueue() {
            if (isShowing || toastQueue.length === 0) return;
            isShowing = true;
            const toast = toastQueue.shift();
            renderToast(toast.mensaje, toast.tipo, toast.duracion);
        }
        
        function renderToast(mensaje, tipo, duracion) {
            const container = document.getElementById('toastContainer');
            const colores = {
                success: { color: '#10b981', rgb: '16, 185, 129', icono: 'fa-check-circle' },
                error: { color: '#ef4444', rgb: '239, 68, 68', icono: 'fa-exclamation-circle' },
                warning: { color: '#f59e0b', rgb: '245, 158, 11', icono: 'fa-exclamation-triangle' },
                info: { color: '#3b82f6', rgb: '59, 130, 246', icono: 'fa-info-circle' }
            };
            
            const config = colores[tipo] || colores.success;
            
            const toastEl = document.createElement('div');
            toastEl.className = `toast-item ${tipo}`;
            toastEl.style.setProperty('--toast-color', config.color);
            toastEl.style.setProperty('--toast-color-rgb', config.rgb);
            toastEl.innerHTML = `
                <div class="icon"><i class="fas ${config.icono}"></i></div>
                <div class="content"><div class="mensaje">${mensaje}</div></div>
                <button class="close-btn" aria-label="Cerrar"><i class="fas fa-times"></i></button>
                <div class="progress" style="width: 100%;"></div>
            `;
            
            container.appendChild(toastEl);
            
            requestAnimationFrame(() => {
                toastEl.classList.add('show');
            });
            
            // Progress bar
            const progress = toastEl.querySelector('.progress');
            let startTime = Date.now();
            const totalDuration = duracion;
            
            const updateProgress = () => {
                const elapsed = Date.now() - startTime;
                const remaining = Math.max(0, 1 - (elapsed / totalDuration));
                progress.style.width = `${remaining * 100}%`;
                if (remaining > 0) {
                    requestAnimationFrame(updateProgress);
                }
            };
            requestAnimationFrame(updateProgress);
            
            toastEl.querySelector('.close-btn').addEventListener('click', () => {
                closeToast(toastEl);
            });
            
            setTimeout(() => {
                closeToast(toastEl);
            }, duracion);
        }
        
        function closeToast(toastEl) {
            if (!toastEl || toastEl._closed) return;
            toastEl._closed = true;
            toastEl.style.animation = 'slideOutRight 0.4s cubic-bezier(0.22, 1, 0.36, 1) forwards';
            setTimeout(() => {
                if (toastEl.parentNode) {
                    toastEl.parentNode.removeChild(toastEl);
                }
                isShowing = false;
                setTimeout(processQueue, 100);
            }, 450);
        }
        
        // Procesar toasts desde PHP (sesión)
        <?php if (!empty($toasts)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php foreach ($toasts as $toast): ?>
                    setTimeout(() => {
                        showToast('<?= addslashes($toast['mensaje']) ?>', '<?= $toast['tipo'] ?>', <?= $toast['duracion'] ?>);
                    }, 100);
                <?php endforeach; ?>
            });
        <?php endif; ?>
        
        // Función global
        window.toast = {
            success: function(msg, duration = 4000) { showToast(msg, 'success', duration); },
            error: function(msg, duration = 4000) { showToast(msg, 'error', duration); },
            warning: function(msg, duration = 4000) { showToast(msg, 'warning', duration); },
            info: function(msg, duration = 4000) { showToast(msg, 'info', duration); }
        };
        
    })();
    <?php
// Obtener toasts de la sesión
$toasts = obtener_toasts();
?>
</script>