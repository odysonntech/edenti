<!-- Modal Global para Reportar Errores (Zero Shadows, Ultra-confiable) -->
<div 
    id="bugReportModal" 
    class="fixed inset-0 z-[9999] bg-black/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto"
    style="display: none;"
    onclick="if(event.target === this) closeBugReportModal()"
>
    <!-- Contenedor del Modal (Sin sombras, bordes sólidos) -->
    <div class="bg-white rounded-3xl p-6 md:p-8 max-w-xl w-full border border-zinc-200 my-8 max-h-[90vh] overflow-y-auto custom-scrollbar relative" onclick="event.stopPropagation()">
        
        <!-- Cabecera del Modal -->
        <div class="flex items-start justify-between gap-4 border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h3 class="text-xl font-black text-zinc-950 flex items-center gap-2">
                    <i data-lucide="bug" class="w-5 h-5 text-rose-600"></i>
                    <span>Reportar un Error o Incidencia</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-1">
                    Tu reporte llegará directamente a los administradores de edenti con notificación instantánea.
                </p>
            </div>
            <button type="button" onclick="closeBugReportModal()" class="p-1.5 rounded-xl text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100 transition-colors inline-flex items-center justify-center cursor-pointer" aria-label="Cerrar">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('bug-reports.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- URL Afectada (Autocompletada dinámicamente) -->
            <input type="hidden" name="page_url" id="bugReportPageUrlInput" value="">

            <!-- Título o Resumen del Error -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Título o Resumen del Problema *
                </label>
                <input 
                    type="text" 
                    name="title" 
                    required 
                    placeholder="Ej: El botón de compra no responde en Safari" 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                >
            </div>

            <!-- Categoría y Severidad -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Categoría *
                    </label>
                    <select name="category" required class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        <option value="ui">Interfaz / Diseño / Visual</option>
                        <option value="payment">Pagos / Créditos / Billetera</option>
                        <option value="download">Descarga de Archivos</option>
                        <option value="auth">Inicio de Sesión / Registro</option>
                        <option value="marketplace">Catálogo / Búsqueda</option>
                        <option value="creator">Estudio de Creador</option>
                        <option value="performance">Lentitud / Rendimiento</option>
                        <option value="other" selected>Otro Problema</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Nivel de Severidad *
                    </label>
                    <select name="severity" required class="w-full px-3 py-2.5 text-xs font-bold bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        <option value="low">Baja (Detalle menor)</option>
                        <option value="medium" selected>Media (Molestia funcional)</option>
                        <option value="high">Alta (Función rota)</option>
                        <option value="critical">Crítica (Bloqueo total / Pago)</option>
                    </select>
                </div>
            </div>

            @guest
                <!-- Datos de contacto para usuarios no autenticados -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-zinc-600 mb-1">
                            Tu Nombre (Opcional)
                        </label>
                        <input 
                            type="text" 
                            name="reporter_name" 
                            placeholder="Tu nombre..." 
                            class="w-full px-3 py-2 text-xs font-medium bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all"
                        >
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-zinc-600 mb-1">
                            Tu Email de Contacto (Opcional)
                        </label>
                        <input 
                            type="email" 
                            name="reporter_email" 
                            placeholder="Para notificarte la solución" 
                            class="w-full px-3 py-2 text-xs font-medium bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all"
                        >
                    </div>
                </div>
            @endguest

            <!-- Descripción Detallada -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Descripción del Error & Pasos para Reproducirlo *
                </label>
                <textarea 
                    name="description" 
                    rows="4" 
                    required 
                    placeholder="1. Fui a la página X...&#10;2. Hice clic en el botón Y...&#10;3. Esperaba que ocurriera Z, pero pasó..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                ></textarea>
            </div>

            <!-- Captura de pantalla o archivo adjunto -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Captura de Pantalla / Evidencia (Opcional)
                </label>
                <input 
                    type="file" 
                    name="screenshot" 
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    class="w-full px-3 py-2 text-xs bg-zinc-50 border border-zinc-200 rounded-xl file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-zinc-200 file:text-zinc-800 hover:file:bg-zinc-300 transition-all cursor-pointer"
                >
                <p class="text-[10px] text-zinc-400 mt-1">Formatos de imagen permitidos (PNG, JPG, WEBP). Máx. 5MB.</p>
            </div>

            <!-- Botones de Acción -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-zinc-100">
                <button 
                    type="button" 
                    onclick="closeBugReportModal()"
                    class="px-4 py-2.5 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl transition-all cursor-pointer"
                >
                    Cancelar
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2.5 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Enviar Reporte a Administradores</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
window.openBugReportModal = function() {
    const modal = document.getElementById('bugReportModal');
    if (modal) {
        modal.style.display = 'flex';
    }
    const inputUrl = document.getElementById('bugReportPageUrlInput');
    if (inputUrl) {
        inputUrl.value = window.location.href;
    }
    if (window.lucide && window.lucide.createIcons) {
        window.lucide.createIcons();
    }
};

window.closeBugReportModal = function() {
    const modal = document.getElementById('bugReportModal');
    if (modal) {
        modal.style.display = 'none';
    }
};

window.addEventListener('open-bug-report', function() {
    window.openBugReportModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.closeBugReportModal();
    }
});
</script>
