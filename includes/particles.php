<!-- ==========================================
     FONDO DE PARTÍCULAS - EFECTO HÍBRIDO
     Hover: Agrandamiento + brillo
     Click: Explosión
     ========================================== -->
<style>
    #particles-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 0;
        pointer-events: none;
        overflow: hidden;
    }
    
    .particle {
        position: absolute;
        border-radius: 50%;
        pointer-events: auto;
        cursor: pointer;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1),
                    box-shadow 0.3s ease,
                    background 0.3s ease,
                    width 0.3s ease,
                    height 0.3s ease;
        will-change: transform;
        z-index: 1;
        user-select: none;
    }
    
    /* Colores base */
    .particle.p1 { background: #3b82f6; box-shadow: 0 0 15px rgba(59, 130, 246, 0.2); }
    .particle.p2 { background: #8b5cf6; box-shadow: 0 0 15px rgba(139, 92, 246, 0.2); }
    .particle.p3 { background: #10b981; box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); }
    .particle.p4 { background: #f59e0b; box-shadow: 0 0 15px rgba(245, 158, 11, 0.2); }
    .particle.p5 { background: #ef4444; box-shadow: 0 0 15px rgba(239, 68, 68, 0.2); }
    .particle.p6 { background: #ec4899; box-shadow: 0 0 15px rgba(236, 72, 153, 0.2); }
    .particle.p7 { background: #06b6d4; box-shadow: 0 0 15px rgba(6, 182, 212, 0.2); }
    .particle.p8 { background: #f97316; box-shadow: 0 0 15px rgba(249, 115, 22, 0.2); }
    
    /* ==========================================
       ESTADO HOVER - AGRANDAMIENTO + BRILLO
       ========================================== */
    .particle.hover-effect {
        transform: scale(2.5) !important;
        box-shadow: 0 0 40px rgba(255, 255, 255, 0.6), 0 0 80px rgba(59, 130, 246, 0.3) !important;
        z-index: 10 !important;
        transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1),
                    box-shadow 0.3s ease,
                    background 0.3s ease !important;
    }
    
    /* Colores hover - más brillantes */
    .particle.p1.hover-effect { background: #60a5fa; }
    .particle.p2.hover-effect { background: #a78bfa; }
    .particle.p3.hover-effect { background: #34d399; }
    .particle.p4.hover-effect { background: #fbbf24; }
    .particle.p5.hover-effect { background: #f87171; }
    .particle.p6.hover-effect { background: #f472b6; }
    .particle.p7.hover-effect { background: #22d3ee; }
    .particle.p8.hover-effect { background: #fb923c; }
    
    /* Efecto de brillo */
    .glow-effect {
        position: fixed;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        z-index: 1;
        background: radial-gradient(ellipse at 20% 40%, rgba(59, 130, 246, 0.03) 0%, transparent 50%),
                    radial-gradient(ellipse at 80% 60%, rgba(139, 92, 246, 0.03) 0%, transparent 50%),
                    radial-gradient(ellipse at 50% 80%, rgba(16, 185, 129, 0.02) 0%, transparent 40%);
        pointer-events: none;
        animation: glowPulse 12s ease-in-out infinite alternate;
    }
    
    @keyframes glowPulse {
        0% { transform: scale(1) rotate(0deg); opacity: 0.4; }
        100% { transform: scale(1.03) rotate(2deg); opacity: 0.8; }
    }
</style>

<div id="particles-container"></div>
<div class="glow-effect"></div>

<script>
    (function() {
        'use strict';
        
        const container = document.getElementById('particles-container');
        if (!container) {
            console.warn('Contenedor de partículas no encontrado');
            return;
        }
        
        const colores = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8'];
        let particles = [];
        let animationFrameId = null;
        let isExploding = false;
        let hoverTimeout = null;
        
        // ==========================================
        // CREAR PARTÍCULA
        // ==========================================
        function createParticle(x, y, size, colorClass, delay) {
            const particle = document.createElement('div');
            particle.className = 'particle ' + colorClass;
            
            const finalSize = size || Math.random() * 10 + 4;
            const posX = x || Math.random() * 100;
            const posY = y || Math.random() * 100;
            
            particle.style.width = finalSize + 'px';
            particle.style.height = finalSize + 'px';
            particle.style.left = posX + '%';
            particle.style.top = posY + '%';
            particle.style.opacity = (Math.random() * 0.4 + 0.3);
            
            // Datos de flotación
            const floatDuration = Math.random() * 6 + 4;
            const floatDelay = delay || Math.random() * 5;
            const xOffset = (Math.random() - 0.5) * 80;
            const yOffset = (Math.random() - 0.5) * 80;
            
            particle._data = {
                x: posX,
                y: posY,
                xOffset: xOffset,
                yOffset: yOffset,
                floatDuration: floatDuration,
                floatDelay: floatDelay,
                size: finalSize,
                colorClass: colorClass,
                alive: true,
                originalColor: colorClass
            };
            
            // ==========================================
            // EVENTO HOVER - AGRANDAMIENTO
            // ==========================================
            particle.addEventListener('mouseenter', function(e) {
                if (!this._data || !this._data.alive) return;
                if (isExploding) return;
                
                // Limpiar timeout anterior
                if (hoverTimeout) clearTimeout(hoverTimeout);
                
                // Agregar efecto hover
                this.classList.add('hover-effect');
                
                // Efecto de brillo adicional
                this.style.transition = 'transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease, background 0.3s ease';
            });
            
            // ==========================================
            // EVENTO MOUSELEAVE - VOLVER A NORMAL
            // ==========================================
            particle.addEventListener('mouseleave', function(e) {
                if (!this._data || !this._data.alive) return;
                
                // Pequeño retraso para que el hover sea más natural
                hoverTimeout = setTimeout(() => {
                    this.classList.remove('hover-effect');
                    this.style.transition = 'transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease, background 0.3s ease';
                }, 150);
            });
            
            // ==========================================
            // EVENTO CLICK - EXPLOSIÓN
            // ==========================================
            particle.addEventListener('click', function(e) {
                if (!this._data || !this._data.alive) return;
                explodeParticle(this, e);
            });
            
            container.appendChild(particle);
            particles.push(particle);
            return particle;
        }
        
        // ==========================================
        // EXPLOSIÓN DE PARTÍCULA
        // ==========================================
        function explodeParticle(particle, event) {
            if (isExploding) return;
            isExploding = true;
            
            const data = particle._data;
            if (!data || !data.alive) {
                isExploding = false;
                return;
            }
            
            data.alive = false;
            
            // Quitar efecto hover si existe
            particle.classList.remove('hover-effect');
            
            const rect = particle.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            
            // Ocultar partícula
            particle.style.opacity = '0';
            particle.style.transform = 'scale(0)';
            particle.style.pointerEvents = 'none';
            
            // Crear explosión
            const explosionCount = Math.floor(Math.random() * 20) + 15;
            const fragments = [];
            const colors = ['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#06b6d4', '#f97316', '#ffffff', '#fcd34d'];
            
            for (let i = 0; i < explosionCount; i++) {
                const frag = document.createElement('div');
                const size = Math.random() * 8 + 2;
                const angle = Math.random() * 2 * Math.PI;
                const distance = Math.random() * 200 + 60;
                const duration = Math.random() * 0.8 + 0.4;
                const delay = Math.random() * 0.15;
                
                frag.style.position = 'fixed';
                frag.style.width = size + 'px';
                frag.style.height = size + 'px';
                frag.style.borderRadius = '50%';
                frag.style.background = colors[Math.floor(Math.random() * colors.length)];
                frag.style.pointerEvents = 'none';
                frag.style.zIndex = '999';
                frag.style.left = centerX + 'px';
                frag.style.top = centerY + 'px';
                frag.style.boxShadow = '0 0 15px rgba(255,255,255,0.4)';
                
                const destX = Math.cos(angle) * distance;
                const destY = Math.sin(angle) * distance;
                
                frag.style.transition = `all ${duration}s cubic-bezier(0.1, 0.8, 0.3, 1) ${delay}s`;
                
                document.body.appendChild(frag);
                fragments.push(frag);
                
                requestAnimationFrame(() => {
                    frag.style.transform = `translate(${destX}px, ${destY}px) scale(0.1) rotate(${Math.random() * 720}deg)`;
                    frag.style.opacity = '0';
                });
            }
            
            // Chispas blancas
            setTimeout(() => {
                for (let i = 0; i < 8; i++) {
                    const spark = document.createElement('div');
                    const size = Math.random() * 4 + 1;
                    const angle = Math.random() * 2 * Math.PI;
                    const distance = Math.random() * 100 + 30;
                    
                    spark.style.position = 'fixed';
                    spark.style.width = size + 'px';
                    spark.style.height = size + 'px';
                    spark.style.borderRadius = '50%';
                    spark.style.background = '#ffffff';
                    spark.style.pointerEvents = 'none';
                    spark.style.zIndex = '999';
                    spark.style.left = centerX + 'px';
                    spark.style.top = centerY + 'px';
                    spark.style.boxShadow = '0 0 20px rgba(255,255,255,0.8)';
                    
                    const destX = Math.cos(angle) * distance;
                    const destY = Math.sin(angle) * distance;
                    
                    spark.style.transition = `all ${Math.random() * 0.6 + 0.3}s cubic-bezier(0.1, 0.8, 0.3, 1)`;
                    
                    document.body.appendChild(spark);
                    
                    requestAnimationFrame(() => {
                        spark.style.transform = `translate(${destX}px, ${destY}px) scale(0)`;
                        spark.style.opacity = '0';
                    });
                    
                    setTimeout(() => {
                        if (spark.parentNode) spark.parentNode.removeChild(spark);
                    }, 1000);
                }
            }, 50);
            
            // Eliminar fragmentos
            setTimeout(() => {
                fragments.forEach(f => {
                    if (f.parentNode) f.parentNode.removeChild(f);
                });
                
                // Regenerar partícula
                setTimeout(() => {
                    createRandomParticle();
                    isExploding = false;
                }, 200);
            }, 1200);
        }
        
        // ==========================================
        // CREAR PARTÍCULA ALEATORIA
        // ==========================================
        function createRandomParticle() {
            const colorClass = colores[Math.floor(Math.random() * colores.length)];
            const x = Math.random() * 100;
            const y = Math.random() * 100;
            const size = Math.random() * 10 + 4;
            
            particles = particles.filter(p => p._data && p._data.alive);
            
            if (particles.length < 45) {
                createParticle(x, y, size, colorClass);
            }
        }
        
        // ==========================================
        // INICIALIZAR
        // ==========================================
        function initParticles(count) {
            for (let i = 0; i < count; i++) {
                const colorClass = colores[Math.floor(Math.random() * colores.length)];
                const x = Math.random() * 100;
                const y = Math.random() * 100;
                const size = Math.random() * 50 + 4;
                const delay = Math.random() * 3;
                createParticle(x, y, size, colorClass, delay);
            }
            console.log('✅ Partículas híbridas cargadas: ' + count);
        }
        
        // ==========================================
        // ANIMACIÓN DE FLOTACIÓN
        // ==========================================
        function animateParticles() {
            const time = Date.now() / 1000;
            
            particles.forEach(p => {
                if (!p._data || !p._data.alive) return;
                
                const data = p._data;
                const floatTime = time + data.floatDelay;
                const xPos = data.x + Math.sin(floatTime / data.floatDuration * 2) * data.xOffset * 0.3;
                const yPos = data.y + Math.cos(floatTime / data.floatDuration * 1.8) * data.yOffset * 0.3;
                
                p.style.left = xPos + '%';
                p.style.top = yPos + '%';
                
                const rotation = Math.sin(floatTime * 0.5) * 20;
                if (!p.classList.contains('hover-effect')) {
                    p.style.transform = `rotate(${rotation}deg)`;
                }
            });
            
            animationFrameId = requestAnimationFrame(animateParticles);
        }
        
        // ==========================================
        // REGENERACIÓN AUTOMÁTICA
        // ==========================================
        setInterval(() => {
            const aliveParticles = particles.filter(p => p._data && p._data.alive);
            
            if (aliveParticles.length < 20) {
                const toCreate = Math.min(10, 40 - aliveParticles.length);
                for (let i = 0; i < toCreate; i++) {
                    setTimeout(() => {
                        createRandomParticle();
                    }, i * 150);
                }
            }
        }, 5000);
        
        // ==========================================
        // INICIAR
        // ==========================================
        initParticles(30);
        animateParticles();
        
        console.log('✅ Partículas híbridas activadas (hover = agranda, click = explota)');
    })();
</script>