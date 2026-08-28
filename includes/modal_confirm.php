<!-- ==========================================
     MODAL DE CONFIRMACIÓN MODERNO
     ========================================== -->
<style>
    .modal-confirm-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.60);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 10000;
        display: none;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .modal-confirm-overlay.active {
        display: flex;
        opacity: 1;
    }
    .modal-confirm {
        background: white;
        border-radius: 20px;
        padding: 36px 40px 28px;
        max-width: 420px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0,0,0,0.25);
        text-align: center;
        transform: scale(0.95) translateY(20px);
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .modal-confirm-overlay.active .modal-confirm {
        transform: scale(1) translateY(0);
    }
    .modal-confirm .icon {
        font-size: 48px;
        margin-bottom: 12px;
        display: block;
    }
    .modal-confirm .icon.warning { color: #f59e0b; }
    .modal-confirm .icon.danger { color: #ef4444; }
    .modal-confirm .icon.success { color: #10b981; }
    .modal-confirm .icon.info { color: #3b82f6; }
    .modal-confirm h3 {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 8px;
    }
    .modal-confirm .mensaje {
        color: #64748b;
        font-size: 15px;
        margin-bottom: 24px;
        line-height: 1.6;
    }
    .modal-confirm .mensaje strong {
        color: #0f172a;
    }
    .modal-confirm .actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }
    .modal-confirm .btn {
        padding: 10px 28px;
        border-radius: 50px;
        border: none;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
        min-width: 100px;
    }
    .modal-confirm .btn:hover { transform: scale(1.03); }
    .modal-confirm .btn-confirm {
        background: #ef4444;
        color: white;
    }
    .modal-confirm .btn-confirm:hover { background: #dc2626; }
    .modal-confirm .btn-confirm.success { background: #10b981; }
    .modal-confirm .btn-confirm.success:hover { background: #059669; }
    .modal-confirm .btn-confirm.warning { background: #f59e0b; }
    .modal-confirm .btn-confirm.warning:hover { background: #d97706; }
    .modal-confirm .btn-cancel {
        background: #e2e8f0;
        color: #0f172a;
    }
    .modal-confirm .btn-cancel:hover { background: #cbd5e1; }
</style>

<div class="modal-confirm-overlay" id="modalConfirm">
    <div class="modal-confirm">
        <span class="icon" id="modalIcon">⚠️</span>
        <h3 id="modalTitle">¿Estás seguro?</h3>
        <div class="mensaje" id="modalMessage">Esta acción no se puede deshacer.</div>
        <div class="actions">
            <button class="btn btn-cancel" id="modalCancel">Cancelar</button>
            <button class="btn btn-confirm" id="modalConfirmBtn">Confirmar</button>
        </div>
    </div>
</div>

<script>
    // ==========================================
    // SISTEMA DE MODAL DE CONFIRMACIÓN
    // ==========================================
    (function() {
        'use strict';
        
        let resolvePromise = null;
        let rejectPromise = null;
        let isActive = false;
        
        const overlay = document.getElementById('modalConfirm');
        const icon = document.getElementById('modalIcon');
        const title = document.getElementById('modalTitle');
        const message = document.getElementById('modalMessage');
        const confirmBtn = document.getElementById('modalConfirmBtn');
        const cancelBtn = document.getElementById('modalCancel');
        
        function showModal(options) {
            return new Promise((resolve, reject) => {
                if (isActive) {
                    reject(false);
                    return;
                }
                
                resolvePromise = resolve;
                rejectPromise = reject;
                isActive = true;
                
                // Configurar contenido
                icon.textContent = options.icon || '⚠️';
                icon.className = 'icon ' + (options.type || 'warning');
                title.textContent = options.title || '¿Estás seguro?';
                
                // Usar innerHTML para renderizar HTML
                message.innerHTML = options.message || 'Esta acción no se puede deshacer.';
                
                confirmBtn.textContent = options.confirmText || 'Confirmar';
                confirmBtn.className = 'btn btn-confirm ' + (options.type || 'warning');
                
                // Mostrar modal
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Configurar botones
                confirmBtn.onclick = function() {
                    closeModal(true);
                };
                cancelBtn.onclick = function() {
                    closeModal(false);
                };
                
                // Cerrar al hacer clic fuera
                overlay.onclick = function(e) {
                    if (e.target === overlay) {
                        closeModal(false);
                    }
                };
                
                // Cerrar con Escape
                document.onkeydown = function(e) {
                    if (e.key === 'Escape') {
                        closeModal(false);
                    }
                };
            });
        }
        
        function closeModal(result) {
            isActive = false;
            overlay.classList.remove('active');
            document.body.style.overflow = '';
            document.onkeydown = null;
            
            if (result && resolvePromise) {
                resolvePromise(true);
            } else if (!result && rejectPromise) {
                rejectPromise(false);
            }
            resolvePromise = null;
            rejectPromise = null;
        }
        
        // Exponer función global
        window.confirmModal = showModal;
        
        // Reemplazar confirm() nativo por modal
        window.confirm = function(message) {
            return showModal({
                title: '¿Estás seguro?',
                message: message || '¿Deseas continuar?',
                icon: '⚠️',
                type: 'warning',
                confirmText: 'Confirmar'
            }).then(() => true).catch(() => false);
        };
        
        // Versiones con estilo
        window.confirmDanger = function(message) {
            return showModal({
                title: '⚠️ ¡Atención!',
                message: message || 'Esta acción no se puede deshacer.',
                icon: '🗑️',
                type: 'danger',
                confirmText: 'Eliminar'
            }).then(() => true).catch(() => false);
        };
        
        window.confirmSuccess = function(message) {
            return showModal({
                title: '✅ Confirmar acción',
                message: message || '¿Deseas continuar?',
                icon: '✅',
                type: 'success',
                confirmText: 'Confirmar'
            }).then(() => true).catch(() => false);
        };
        
        console.log('✅ Modal de confirmación cargado correctamente');
    })();
</script>