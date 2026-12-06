# edenti — Creative Digital Marketplace

Documentación técnica y funcional completa de **edenti**, un marketplace creativo digital construido con **Laravel 13**, **Tailwind CSS v4**, **DaisyUI v5**, **Alpine.js 3**, **DigitalOcean Spaces**, **PayPal (Checkout + Webhooks + Payouts)**, **Apinator WebSockets**, **Firebase Cloud Messaging (FCM)** y **RubixML**.

---

## Tabla de Contenidos

1. [Visión General](#1-visión-general)
2. [Stack Tecnológico](#2-stack-tecnológico)
3. [Arquitectura del Proyecto](#3-arquitectura-del-proyecto)
4. [Módulos Funcionales de la Plataforma](#4-módulos-funcionales-de-la-plataforma)
   - [4.1 Marketplace, Home Inteligente y Scroll Infinito](#41-marketplace-home-inteligente-y-scroll-infinito)
   - [4.2 Motor de Recomendaciones Adaptativo y RubixML](#42-motor-de-recomendaciones-adaptativo-y-rubixml)
   - [4.3 Catálogo, Tendencias y Buscador Multi-Entidad](#43-catálogo-tendencias-y-buscador-multi-entidad)
   - [4.4 Sistema Multimedia Unificado (Audio, Video e Imagen)](#44-sistema-multimedia-unificado-audio-video-e-imagen)
   - [4.5 Billetera Dual, PayPal y Webhooks](#45-billetera-dual-paypal-y-webhooks)
   - [4.6 Compras, «Completa el Pack», Descargas ZIP y Licencias](#46-compras-completa-el-pack-descargas-zip-y-licencias)
   - [4.7 Descuentos Automáticos (Creador y Plataforma)](#47-descuentos-automáticos-creador-y-plataforma)
   - [4.8 Retiros de Dinero y PayPal Payouts API](#48-retiros-de-dinero-y-paypal-payouts-api)
   - [4.9 Estudio de Creador y Analítica Avanzada](#49-estudio-de-creador-y-analítica-avanzada)
   - [4.10 Panel de Administración y Moderación](#410-panel-de-administración-y-moderación)
   - [4.11 Interacción Social y Tiempo Real con Apinator](#411-interacción-social-y-tiempo-real-con-apinator)
   - [4.12 Notificaciones Internas, Push (Firebase FCM) y Correo SMTP](#412-notificaciones-internas-push-firebase-fcm-y-correo-smtp)
   - [4.13 Almacenamiento en la Nube (DigitalOcean Spaces)](#413-almacenamiento-en-la-nube-digitalocean-spaces)
   - [4.14 Perfiles Públicos, Verificación de Cuentas y Reporte de Errores](#414-perfiles-públicos-verificación-de-cuentas-y-reporte-de-errores)
   - [4.15 Noticias, Páginas Legales, Idiomas (ES/EN) y Tema Claro/Oscuro](#415-noticias-páginas-legales-idiomas-esen-y-tema-clarooscuro)
   - [4.16 Módulos Deshabilitados Temporalmente (Comentados)](#416-módulos-deshabilitados-temporalmente-comentados)
5. [Esquema Completo de Base de Datos](#5-esquema-completo-de-base-de-datos)
6. [Inventario de Clases (Modelos, Servicios, Controladores y Soporte)](#6-inventario-de-clases-modelos-servicios-controladores-y-soporte)
7. [Interfaz de Usuario: Layouts, Componentes y Assets](#7-interfaz-de-usuario-layouts-componentes-y-assets)
8. [Mapa Completo de Rutas](#8-mapa-completo-de-rutas)
9. [Variables de Entorno (.env)](#9-variables-de-entorno-env)
10. [Instalación, Desarrollo y Pruebas](#10-instalación-desarrollo-y-pruebas)

---

## 1. Visión General

**edenti** es una plataforma de compraventa de recursos digitales creativos (sample packs, música, efectos de sonido, plantillas gráficas, mockups, ilustraciones, overlays VFX, videos, presets y más) con un modelo flexible que permite:

- **Venta por librería completa (pack)** o por **ítem individual** dentro de cada librería.
- **Descuento dinámico «Completa el Pack»**: si un comprador ya adquirió ítems sueltos de una librería, lo pagado se descuenta automáticamente al adquirir el pack completo.
- **Economía interna con billetera dual**: saldo de créditos para comprar (recargable vía PayPal) separado del saldo de ganancias de creador (convertible a créditos o retirable en USD vía PayPal Payouts / transferencia bancaria).
- **Personalización en tiempo real**: motor de recomendaciones que aprende del comportamiento del usuario, eventos en vivo mediante **Apinator WebSockets**, y notificaciones push mediante **Firebase Cloud Messaging (FCM)**.
- **Diseño Flat Obsidian & Lime**: soporte nativo de modo **Claro / Oscuro** y bilingüe **Español / Inglés (ES | EN)** sin carrito de compra (adquisición directa en un clic con saldo).

---

## 2. Stack Tecnológico

### Backend
| Tecnología | Versión / Paquete | Uso |
| :--- | :--- | :--- |
| **PHP** | `^8.3` (ejecutado en `8.5.x`) | Runtime del servidor (requiere `ext-zip`, `ext-openssl`) |
| **Laravel** | `^13.17` | Framework principal (arquitectura minimalista de Laravel 11–13) |
| **MySQL / SQLite** | MySQL en local/producción, SQLite `:memory:` en tests | Base de datos relacional |
| **Flysystem S3** | `league/flysystem-aws-s3-v3 ^3.35` | Integración S3 con DigitalOcean Spaces |
| **Apinator PHP SDK** | `apinator/apinator-php ^1.0` | Publicación de eventos en tiempo real, presencia y firma de canales |
| **RubixML** | `rubix/ml ^3.3` | Base instalada para pipelines de aprendizaje automático |
| **Laravel Breeze** | `laravel/breeze ^2.4` | Autenticación, registro, verificación de email y recuperación de clave |
| **Laravel Pint** | `laravel/pint ^1.27` | Formateo automático de código PHP |
| **PHPUnit** | `phpunit/phpunit ^12.5` | Suite de pruebas automatizadas |

### Frontend
| Tecnología | Versión / Paquete | Uso |
| :--- | :--- | :--- |
| **Vite** | `^8.0.0` + `laravel-vite-plugin ^3.1` | Compilación de assets CSS/JS |
| **Tailwind CSS** | `^4.3.5` (`@tailwindcss/vite`) | Estilos utilitarios |
| **DaisyUI** | `^5.7.50` | Componentes UI (dropdowns, badges, tooltips, inputs) |
| **Alpine.js** | `^3.4.2` | Reactividad ligera en modales, filtros, scroll infinito y likes/saves |
| **Lucide Icons** | `^1.72.0` | Iconografía vectorial con renderizado seguro por `MutationObserver` |
| **Swiper** | `^14.5.0` | Carruseles horizontales fluidos de píldoras y pestañas (`<x-pill-swiper>`) |
| **Apinator JS Client** | `@apinator/client ^2.3.0` | Cliente WebSocket para canales públicos, privados y de presencia |
| **Firebase Web SDK** | `firebase ^13.4.0` | Registro de tokens FCM y recepción de notificaciones push |

---

## 3. Arquitectura del Proyecto

```text
app/
├── Http/
│   ├── Controllers/          # 30 controladores de dominio + 9 de Auth (Breeze)
│   ├── Middleware/           # EnsureUserIsAdmin, EnsureUserNotBlocked, SetLocale
│   └── Requests/             # Form Requests (ProfileUpdateRequest, LoginRequest)
├── Mail/                     # EdentiNotificationMail (correos transaccionales SMTP)
├── Models/                   # 23 modelos Eloquent (SoftDeletes en User, Product, ProductItem)
├── Providers/                # AppServiceProvider (View Composer de métricas Admin + Apinator)
├── Services/                 # 8 servicios de dominio (Apinator, Discount, FirebasePush, Like,
│                             #   Notification, PayPal, Recommendation, Save)
└── Support/                  # HtmlSanitizer, MediaPreview, MediaStorage
bootstrap/
└── app.php                   # Configuración de rutas, middlewares globales y excepciones JSON
config/
├── filesystems.php           # Discos local, public, s3 y spaces (root: endeti)
└── services.php              # Credenciales PayPal (sandbox/live), Apinator y Firebase
database/
├── migrations/               # 28 migraciones incrementales
└── seeders/                  # DatabaseSeeder y StressTestSeeder
lang/
├── en.json                   # Diccionario completo Inglés
└── es.json                   # Diccionario Español
resources/
├── css/app.css               # Tailwind v4, DaisyUI v5 y paleta Obsidian & Lime (Dark Mode)
├── js/
│   ├── app.js                # Alpine, Lucide, Swiper, Tema, Previews y Tracking de interacciones
│   └── realtime.js           # Gestor Apinator WebSockets + Firebase Cloud Messaging (FCM)
└── views/                    # 19 directorios de vistas Blade + 21 componentes reutilizables
routes/
├── web.php                   # Rutas públicas, autenticadas, creador y administrador
└── auth.php                  # Rutas de autenticación Breeze
tests/Feature/                # 20 archivos de pruebas automatizadas (122+ tests)
```

### Middlewares Globales y Seguridad (`bootstrap/app.php`)
- **`SetLocale`**: lee el idioma en sesión (`es` por defecto, `en` opcional) y configura `app()->setLocale()` y `Carbon::setLocale()`.
- **`EnsureUserNotBlocked`**: si un usuario autenticado es bloqueado por un administrador, cierra su sesión automáticamente y lo redirige mostrando el motivo del bloqueo.
- **`admin` (`EnsureUserIsAdmin`)**: protege todo el prefijo `/admin/*` permitiendo acceso exclusivo a usuarios con `role === 'admin'`.
- **Excepción CSRF**: únicamente `paypal/webhook` está exento de CSRF y se valida criptográficamente contra la API oficial de PayPal (`verify-webhook-signature`).
- **Respuestas JSON automáticas**: cualquier excepción en rutas `api/*` o peticiones `Accept: application/json` se serializa como JSON.
- **Sanitización HTML (`HtmlSanitizer`)**: limpia contenido enriquecido de noticias/artículos eliminando scripts y atributos peligrosos.

---

## 4. Módulos Funcionales de la Plataforma

### 4.1 Marketplace, Home Inteligente y Scroll Infinito
- **Hero Carrusel**: muestra las últimas 5 librerías publicadas con auto-avance, controles manuales, precio efectivo con descuento, botones de me gusta/guardado y vista previa multimedia instantánea.
- **Barra Lateral Derecha (Sticky)**: tarjeta destacada *Edenti Originals* + lista fija *Nuevas librerías* con preescucha rápida.
- **Feed Infinito Adaptativo («Para ti»)**:
  - Mezcla intercalada de **Librerías**, **Ítems Individuales** y **Creadores** en un grid responsivo de 3 columnas.
  - **Scroll infinito automático** vía `IntersectionObserver` contra `GET /api/home-feed` + botón manual de respaldo **Cargar más**.
  - **Filtros básicos en vivo** sin recargar la página:
    - **Tipo**: `Todo`, `Librerías`, `Ítems`, `Creadores`.
    - **Categoría**: todas las categorías del catálogo.
    - **Precio**: `Cualquier precio`, `Gratis`, `Menos de $20`, `$20 – $50`, `Más de $50`.
    - **Orden**: `Para ti` (score adaptativo), `Más recientes`, `Populares`.

### 4.2 Motor de Recomendaciones Adaptativo y RubixML
Implementado en `App\Services\RecommendationService` y alimentado por `App\Models\UserInteraction`:

- **Señales capturadas automáticamente** (usuarios autenticados y visitantes por `session_id`):
  | Evento | Peso | Origen |
  | :--- | :---: | :--- |
  | `view` | `+1.5` | Apertura de librería o perfil de creador |
  | `preview` | `+2.2` | Reproducción de demo multimedia (`POST /api/interactions`) |
  | `like` | `+4.0` | Me gusta en librería o ítem |
  | `save` | `+5.0` | Guardado de librería o ítem |
  | `comment` | `+5.5` | Publicación de comentario/reseña |
  | `follow` | `+6.0` | *(Preservado en código; módulo de seguidos comentado)* |
  | `purchase` | `+9.0` | Compra de librería o ítem |
  | `dislike` | `-7.0` | Feedback negativo **«No me interesa»** en el feed |
- **Algoritmo de puntuación**:
  - **Decaimiento temporal exponencial** (`exp(-ageDays / 30)`): prioriza gustos recientes.
  - **Bootstrap histórico**: también lee `likes`, `saved_products`, `purchases` y `product_comments` previos.
  - **Afinidad de contenido**: vectores normalizados en `[-1.0, 1.0]` para categorías, subcategorías, etiquetas `type_label`, creadores, banda de precio promedio y tokens TF extraídos de títulos.
  - **Filtrado colaborativo ligero**: impulsa recursos valorados por otros usuarios que comparten gustos con el usuario actual.
  - **Frescura y exploración**: decaimiento por antigüedad del recurso + variación determinista diaria para evitar estancamiento.
  - **Feedback negativo («No me interesa» + «Deshacer»)**: cada tarjeta del Home cuenta con un botón discreto (`thumbs-down`) que oculta inmediatamente el recurso, registra `dislike` penalizando categoría/estilo/creador y ofrece botón **Deshacer** (`undo_dislike`).
  - **Explicabilidad**: cada tarjeta muestra su motivo (*«Porque te gusta Sounds»*, *«Popular entre usuarios afines»*, *«Creador top en Image»*, etc.).
  - **RubixML (`rubix/ml` v3.3.1)**: instalado y listo para entrenar estimadores avanzados (p. ej. `TFIDF` + `KDNeighbors` / similitud de coseno) sobre el dataset de `user_interactions`.

### 4.3 Catálogo, Tendencias y Buscador Multi-Entidad
- **Catálogo (`/catalog` y `/catalog/{category}`)**: layouts especializados por sección (`audio` para Sounds, `gallery` para Image, `video` para Videos y `grid` general), con filtros por subcategoría, búsqueda, rango de precio y ordenamiento.
- **Tendencias (`/trends`)**: ranking en vivo ordenado por score combinado `(sales_count * 3 + likes_count)`, ventas o me gusta, con podio Top 3 y filtro por categoría.
- **Buscador Global Multi-Entidad (`/search`)**: busca simultáneamente en **Librerías**, **Ítems Individuales** y **Creadores**, con pestañas, filtros de categoría/precio/orden y paginación AJAX / scroll infinito.

### 4.4 Sistema Multimedia Unificado (Audio, Video e Imagen)
Gestionado por `App\Support\MediaPreview`, `<x-media-preview>` y `layouts/partials/media-preview-player.blade.php`:
- Detección automática de tipo (`audio`, `video`, `image`) por extensión y MIME (`mp3, wav, ogg, m4a, aac, flac, mp4, webm, mov, m4v, jpg, jpeg, png, webp, gif`).
- **Reproductor de audio flotante global**: persiste en la parte inferior de la pantalla con barra de progreso, volumen y enlace directo a la librería.
- **Lightbox modal de video e imagen**: apertura en pantalla completa desde cualquier tarjeta o detalle.
- **Hover-to-play en videos**: las tarjetas de video reproducen un adelanto silenciado al pasar el cursor.
- **Previsualización en vivo al subir**: en los formularios de subida/edición se previsualizan portadas y demos antes de enviar.

### 4.5 Billetera Dual, PayPal y Webhooks
Gestionado por `Wallet`, `WalletTransaction`, `WalletController`, `PayPalService` y `PayPalWebhookController`:
- **Saldo de Créditos (`balance`)**: destinado exclusivamente a compras en el marketplace.
- **Saldo de Ganancias (`earnings_balance`)**: dinero neto generado por las ventas del creador.
- **Recarga vía PayPal**:
  - Soporte automático de modo **Sandbox** y **Live** desde `.env` (`PAYPAL_MODE`).
  - Captura verificada en servidor (`POST /wallet/paypal/capture`) consultando la orden real en PayPal (nunca confía en montos enviados por el cliente) con protección anti-duplicado por `reference_id`.
  - **Webhook asíncrono (`POST /paypal/webhook`)**: verifica la firma oficial de PayPal y acredita saldos en eventos `PAYMENT.CAPTURE.COMPLETED` si el usuario cerró la pestaña antes del callback frontend.
  - En entorno `local`, existe recarga simulada (`POST /wallet/deposit/simulate`) para pruebas rápidas.
- **Conversión de Ganancias a Créditos**: los creadores pueden transferir parte o la totalidad de sus ganancias a su saldo de créditos para comprar en la plataforma (`POST /wallet/convert-earnings`).

### 4.6 Compras, «Completa el Pack», Descargas ZIP y Licencias
Gestionado por `PurchaseController` y `Purchase`:
- **Compra atómica con bloqueo de concurrencia**: todas las compras ejecutan `DB::transaction` con `lockForUpdate()` para impedir cobros o compras duplicadas concurrentes.
- **Comisión dinámica**: aplica `PlatformSetting::commissionRate()` (por defecto `10%`, configurable en vivo por Admin), acreditando el resto (`90%`) a `earnings_balance` del vendedor.
- **Descuento Dinámico «Completa el Pack»**:
  - `Product::getCompleteThePackCredit($user)` suma lo pagado por el comprador en ítems individuales de esa librería.
  - Al adquirir el pack completo, ese importe se descuenta automáticamente (acumulable con promociones activas, con mínimo `$0.00`).
  - Se muestra un desglose claro en la ficha de precio y en el modal de confirmación.
- **Mi Librería (`/library`)**: acceso ilimitado a todas las compras realizadas (packs e ítems), con descarga directa y acceso al comprobante.
- **Descargas Seguras**:
  - Ítems individuales (`/download/item/{item}`): enlace firmado temporal de 15 minutos en DigitalOcean Spaces o descarga directa desde disco local. Los administradores pueden descargar incluso ítems bloqueados para auditoría.
  - Librerías completas (`/download/{product}`): si la librería no tiene un único archivo global (`download_file_path`), construye dinámicamente un archivo **`.zip`** en tiempo real con `ZipArchive` empaquetando todos los ítems publicados (leyendo streams desde Spaces o local) y lo elimina automáticamente tras la entrega (`deleteFileAfterSend(true)`).
- **Certificado de Licencia Comercial y Comprobante (`/library/receipt/{purchase}`)**: vista imprimible / exportable a PDF con código único de licencia (`EDENTI-LIC-...`), datos del comprador, autor, importes y términos de licencia *Royalty-Free*. Protegido frente a borrados gracias a `SoftDeletes` + `withTrashed()`.

### 4.7 Descuentos Automáticos (Creador y Plataforma)
Gestionado por `Discount`, `DiscountUsage`, `DiscountService` y `DiscountController`:
- **Tipos de descuento**: porcentaje (`percentage`) o monto fijo (`fixed`).
- **Alcance configurable**: toda la plataforma (Admin), todas las librerías de un creador, una librería específica o un ítem individual.
- **Reglas opcionales**: vigencia (`starts_at` / `expires_at`), límite máximo de usos (`max_uses`), mínimo de compra (`min_purchase`), y restricción por tipo de usuario (`first_purchase`, etc.).
- **Aplicación automática**: `DiscountService::bestForProduct` y `bestForItem` seleccionan siempre el mayor ahorro válido sin necesidad de ingresar códigos manuales.

### 4.8 Retiros de Dinero y PayPal Payouts API
Gestionado por `WithdrawalRequest`, `WithdrawalController`, `AdminWithdrawalController` y `PayPalService`:
- **Solicitud de retiro (`/creator/withdrawals`)**:
  - El creador elige método (**PayPal** o **Transferencia Bancaria**), monto y datos de pago.
  - Valida el monto mínimo configurable por el administrador (`PlatformSetting::minWithdrawalAmount()`, por defecto `$20.00 USD`).
  - Al solicitar, debita inmediatamente `earnings_balance` en la billetera (`Wallet::debitEarnings`) para congelar los fondos y registra la transacción.
  - El creador puede **cancelar** una solicitud mientras esté en estado `pending`, recibiendo reembolso inmediato a `earnings_balance`.
- **Gestión Administrativa (`/admin/withdrawals`)**:
  - Configuración en vivo del **mínimo de retiro** (`PUT /admin/settings/min-withdrawal`).
  - **Aprobación**: si el método es PayPal y la API está configurada, ejecuta automáticamente **`PayPalService::sendPayout()`** (PayPal Payouts API v1), guarda `payout_batch_id`, `payout_status` y `payout_response`, y permite sincronizar el estado real del lote en cualquier momento (`POST /admin/withdrawals/{withdrawal}/sync-paypal`).
  - **Rechazo**: requiere motivo y reembolsa automáticamente el dinero al `earnings_balance` del creador, enviándole notificación interna, tiempo real, push y correo.

### 4.9 Estudio de Creador y Analítica Avanzada
Rutas bajo `/creator/*`, `/sell/upload` y `/my-uploads/*` con layout dedicado (`layouts/creator.blade.php`):
- **Panel de Ventas (`/creator/sales`)**:
  - Balances separados (Ganancias vs. Créditos), KPIs históricos y mensuales, ticket promedio, desglose librerías vs. ítems, Top 3 productos más vendidos y **gráfico de ganancias de los últimos 7 días**.
  - **Exportación a CSV UTF-8** (`/creator/export/sales`).
- **Analítica Avanzada por Librería**:
  - En `/creator/libraries` (resumen superior + barra de 4 métricas en cada tarjeta) y en `/creator/sales` (tabla embudo completa):
    - **Vistas** (`user_interactions` `view`), **Reproducciones de Preview** (librería + ítems), **Interés en Preview (%)**, **Ventas**, **Tasa de Conversión (%)** y **Ganancias**.
- **Gestión Completa de Catálogo**:
  - Subir nuevas librerías con múltiples ítems (`/sell/upload`).
  - **Editar** título, categoría, subcategoría, tipo, precio, descripción, portada y preview (`/my-uploads/{product}/edit`).
  - **Eliminar** librerías (`SoftDeletes`; si ya tiene compradores, conserva los archivos en almacenamiento para no romper sus descargas).
  - **Gestionar Ítems** (`/my-uploads/{product}/items`): agregar nuevos ítems, **editar ítems** mediante modal (título, tipo, precio, descripción, preview) y eliminar ítems.
  - Alternar visibilidad (`published` / `hidden`).
  - Gestionar descuentos propios (`/seller/discounts`).

### 4.10 Panel de Administración y Moderación
Rutas bajo `/admin/*` protegidas por `middleware('admin')` con layout dedicado (`layouts/admin.blade.php`):
- **Dashboard Financiero (`/admin`)**:
  - Comisiones acumuladas y mensuales de la plataforma, volumen bruto, pasivos en circulación (saldos de billeteras y ganancias pendientes), Top 5 creadores por comisiones, gráfico de ventas de los últimos 7 días y **Exportación global a CSV** (`/admin/export/sales`).
  - **Comisión de Plataforma Configurable en Vivo**: modal interactivo (`PUT /admin/settings/commission`, rango `0%`–`100%`) con vista previa del reparto Plataforma / Creador.
- **Control Maestro de Apinator & Usuarios Conectados en Tiempo Real**:
  - Contador verde en vivo (`presence-edenti-online`) visible tanto en la barra superior de todo el Admin como en la tarjeta del Dashboard.
  - Botón **Conectar / Desconectar Socket** (`POST /admin/settings/realtime/toggle`): al desconectar, emite `socket.disabled` en `edenti-system`, desconectando al instante todos los navegadores activos y rechazando nuevas autenticaciones de canal hasta que el admin lo reconecte.
- **Gestión de Usuarios (`/admin/users`)**: crear usuarios, editar datos y ajustar saldos manualmente (con registro en `wallet_transactions`), cambiar rol (`user` / `admin`), bloquear/desbloquear con motivo y otorgar/revocar insignia de verificación.
- **Solicitudes de Verificación (`/admin/verifications`)**: visor privado de documentos adjuntos, aprobación con insignia oficial o rechazo fundamentado.
- **Moderación de Librerías e Ítems (`/admin/libraries`)**: crear librerías asignadas a cualquier creador, publicar/ocultar/bloquear librerías o ítems individuales con motivo de moderación, agregar y eliminar ítems.
- **Categorías y Subcategorías (`/admin/categories`)**: CRUD completo.
- **Descuentos Oficiales (`/admin/discounts`)**: promociones globales de la plataforma.
- **Gestor de Noticias (`/admin/news`)**: CRUD completo con estado publicado/borrador y opción de **notificación masiva (broadcast)** a todos los usuarios.
- **Reportes de Errores / Bugs (`/admin/bug-reports`)**: filtros por estado/severidad/categoría, visor privado de capturas de pantalla, notas técnicas y notificación automática al reportante al resolver.

### 4.11 Interacción Social y Tiempo Real con Apinator
Implementado en `ApinatorService`, `ApinatorController` y `resources/js/realtime.js`:
- **Canales utilizados**:
  - `edenti-system` (público): control global de desconexión (`socket.disabled`), anuncios masivos (`notification.broadcast`) y sincronización global de contadores (`like.updated`, `save.updated`).
  - `presence-edenti-online` (presencia, firmado en `POST /apinator/auth`): contabiliza en vivo a todos los usuarios autenticados y visitantes conectados.
  - `private-user.{id}` (privado, firmado verificando `auth()->id() === $id`): entrega notificaciones personales (`notification.created`) al instante.
  - `product.{id}` (público): sincroniza en vivo comentarios (`comment.created`, `comment.deleted`), me gusta (`like.updated`) y guardados (`save.updated`) dentro de la vista del producto.
- **Funcionalidades en tiempo real**:
  - **Me gusta** (`LikeController`, `LikeService`, `<x-like-button>`): librerías e ítems; notifica al creador con protección anti-spam de 10 minutos.
  - **Guardados** (`SavedProductController`, `SaveService`, `<x-save-button>`, `/saved`): librerías e ítems guardados + pestañas de Me gusta; notifica al creador.
  - **Comentarios y Reseñas** (`ProductCommentController`): publicación y borrado AJAX en tiempo real con calificación opcional 1–5 estrellas, promedio de estrellas, insignia de **Comprador verificado** y notificación al creador.

### 4.12 Notificaciones Internas, Push (Firebase FCM) y Correo SMTP
- **Pipeline unificado** en `SystemNotification::booted()` y `NotificationService`:
  1. **Base de datos**: guarda el registro en `system_notifications` (visible en la campana y en `/notifications`).
  2. **Tiempo real (Apinator)**: publica automáticamente `notification.created` en `private-user.{user_id}` (actualiza badge, prepende a la lista y dispara *toast* flotante).
  3. **Web Push (Firebase Cloud Messaging HTTP v1)**: `FirebasePushService` firma un JWT OAuth2 con la cuenta de servicio de Google usando `openssl_sign` (sin librerías pesadas) y envía notificaciones push a todos los tokens registrados en `fcm_tokens`, limpiando automáticamente tokens expirados (`404`/`410`/`UNREGISTERED`).
  4. **Service Worker dinámico**: `GET /firebase-messaging-sw.js` sirve el Worker configurado dinámicamente desde `.env`, con botón **Activar / Desactivar Push** integrado dentro del desplegable de notificaciones.
  5. **Correos Transaccionales SMTP**: `EdentiNotificationMail` (`resources/views/emails/notification.blade.php`) envía correos automáticos en eventos clave (`sale`, `withdrawal_approved`, `withdrawal_rejected`, `verification_approved`, `verification_rejected`, `comment`) protegidos con `try/catch` para que un fallo SMTP nunca detenga transacciones.

### 4.13 Almacenamiento en la Nube (DigitalOcean Spaces)
Centralizado en `App\Support\MediaStorage` y `config/filesystems.php`:
- Disco `spaces` (driver `s3`) apuntando a `cdn-odysonn` (`nyc3`) con **`root => env('DO_SPACES_ROOT', 'endeti')`**, garantizando que **todos los archivos** se guarden dentro de la carpeta raíz `endeti/` del bucket.
- **Archivos públicos** (`storePublic` con ACL `public-read`): portadas de librerías (`products/covers`), previews (`products/previews`, `products/item-previews`), avatares (`avatars`), portadas de perfil (`covers`) y portadas de noticias (`news/covers`).
- **Archivos privados** (`storePrivate`, servidos solo mediante `temporaryUrl` o stream autorizado): ítems descargables (`products/items`), documentos de verificación (`verification_documents`) y capturas de bugs (`bug-reports`).
- **Fallback automático**: conserva compatibilidad con archivos locales heredados en `public`/`local` y utiliza almacenamiento local simulado durante PHPUnit (variables `DO_SPACES_*` vacías en `phpunit.xml`).

### 4.14 Perfiles Públicos, Verificación de Cuentas y Reporte de Errores
- **Perfiles públicos (`/@{username}` y `/user/{username}`)**: portada, avatar, biografía, ubicación, redes sociales (web, Instagram, Twitter/X), insignia de verificado (`<x-verified-badge>`), métricas de librerías/ventas y scroll infinito de librerías publicadas. Si un usuario está bloqueado, devuelve `404` a visitantes (solo visible para Admin).
- **Verificación oficial**: modal para solicitar verificación adjuntando documento privado + categoría y motivo (`POST /profile/request-verification`).
- **Reporte global de errores (`POST /bug-reports`)**: modal accesible desde cualquier layout (con límite `throttle:10,1`), permite adjuntar captura de pantalla privada y notifica a todos los administradores.

### 4.15 Noticias, Páginas Legales, Idiomas (ES/EN) y Tema Claro/Oscuro
- **Noticias (`/noticias`, `/noticias/{slug}`)**: blog oficial de anuncios y novedades de edenti con contador de lecturas y contenido sanitizado.
- **Páginas Legales y Ayuda**: `/legal/terms`, `/legal/privacy`, `/legal/license` y `/help`, enlazadas en el pie de página del layout principal.
- **Idiomas (ES | EN)**: selector `<x-language-toggle />` (`GET /locale/{locale}`) con diccionarios completos en `lang/es.json` y `lang/en.json`.
- **Tema Claro / Oscuro**: selector `<x-theme-toggle />` con persistencia en `localStorage`, sincronización entre pestañas y script anti-parpadeo (`layouts/partials/theme-script.blade.php`).

### 4.16 Módulos Deshabilitados Temporalmente (Comentados)
El código completo, modelos y tablas se conservan intactos pero desactivados temporalmente en rutas y vistas:
1. **Seguir Usuarios (`Siguiendo` / `Seguidores`)**: comentado en `routes/web.php` (`marketplace.following`, `user.follow`), `edenti.blade.php`, `marketplace/index.blade.php`, `feed-cards.blade.php`, `profile/show.blade.php`, `user-cards.blade.php`, `MarketplaceController.php` y `RecommendationService.php`. El componente `<x-following-creators-carousel>` y la vista `marketplace/following.blade.php` permanecen listos para reactivación inmediata.
2. **Reclamaciones DMCA / Copyright**: comentado en `routes/web.php` (`copyright.*`, `creator.claims`, `admin.copyright.*`), menús de layouts y vistas de producto/creador. `CopyrightClaimController` y `CopyrightClaim` permanecen listos.

---

## 5. Esquema Completo de Base de Datos

La base de datos está definida en **28 migraciones** (`database/migrations/`):

| Tabla | Propósito y Campos Clave | Notas |
| :--- | :--- | :--- |
| `users` | Cuentas, `role` (`user`/`admin`), `username`, perfil social (`avatar`, `cover_photo`, `headline`, `bio`, `location`, `website`, `instagram_handle`, `twitter_handle`), verificación (`is_verified`, `verified_at`), bloqueo (`is_blocked`, `blocked_reason`, `blocked_at`) | **`SoftDeletes`** |
| `wallets` | Billetera por usuario (1:1): `balance` (créditos de compra) y `earnings_balance` (ganancias de creador) | Creada automáticamente al registrar usuario |
| `wallet_transactions` | Libro mayor de movimientos: `type` (`deposit`, `purchase`, `sale_earnings`, `withdrawal`, `refund`), `amount`, `status`, `reference_id`, `description` | Auditoría financiera |
| `categories` | Categorías principales (`name`, `slug`, `icon`, `description`) | Relación 1:N con subcategorías y productos |
| `subcategories` | Subcategorías (`category_id`, `name`, `slug`) | Filtro fino en catálogo |
| `products` | Librerías/packs: `user_id`, `category_id`, `subcategory_id`, `title`, `slug`, `description`, `price`, `items_count`, `type_label`, `cover_image_path`, `preview_file_path`, `download_file_path`, `disk`, `file_size_bytes`, `status` (`published`/`hidden`/`blocked`), `moderation_reason`, `moderated_by`, `sales_count`, `likes_count` | **`SoftDeletes`** |
| `product_items` | Ítems individuales de cada librería: `product_id`, `title`, `type_label`, `description`, `price`, `file_path`, `file_name`, `file_size_bytes`, `disk`, `preview_file_path`, `duration_seconds`, `order`, `status`, `moderation_reason`, `downloads_count`, `likes_count` | **`SoftDeletes`** |
| `purchases` | Compras completadas: `buyer_id`, `seller_id`, `product_id`, `product_item_id` (nullable), `discount_id`, `price_paid`, `discount_amount`, `platform_fee`, `seller_earnings`, `status` | Relaciones con `withTrashed()` |
| `discounts` | Descuentos automáticos (antes `coupons`): `user_id`, `product_id`, `product_item_id`, `name`, `type` (`percentage`/`fixed`), `value`, `max_uses`, `times_used`, `starts_at`, `expires_at`, `is_active` | Creador o plataforma |
| `discount_usages` | Registro de redención por usuario y compra | Control de límites |
| `withdrawal_requests` | Solicitudes de retiro: `user_id`, `amount`, `payment_method` (`paypal`/`bank_transfer`), `payment_details`, `status` (`pending`/`processing`/`approved`/`rejected`/`cancelled`), `admin_notes`, `reviewed_by`, `reviewed_at`, `payout_batch_id`, `payout_status`, `payout_response` | Integración PayPal Payouts |
| `platform_settings` | Clave-valor cacheado (`commission_percent`, `min_withdrawal_amount`, `realtime_enabled`, `updated_by`) | `Cache::rememberForever` |
| `likes` | Polimórfica (`user_id`, `likeable_type`, `likeable_id`) | Librerías e ítems |
| `saved_products` | Guardados de librerías (`user_id`, `product_id` único) | Bookmarks |
| `saved_items` | Guardados de ítems individuales (`user_id`, `product_item_id` único) | Bookmarks de ítems |
| `product_comments` | Comentarios y reseñas (`user_id`, `product_id`, `body`, `rating` 1–5 nullable) | Tiempo real |
| `user_interactions` | Señales de aprendizaje (`user_id`, `session_id`, `interactable_type`, `interactable_id`, `event`, `weight`, `category_id`, `subcategory_id`, `creator_id`, `type_label`, `meta`, `created_at`) | Motor de recomendaciones y analítica de creador |
| `system_notifications` | Notificaciones internas (`user_id`, `type`, `title`, `message`, `action_url`, `icon`, `read_at`, `data`) | Dispara Apinator + FCM al crearse |
| `fcm_tokens` | Tokens Web Push de navegadores (`user_id`, `token` único, `device_name`, `last_used_at`) | Firebase Cloud Messaging |
| `news` | Noticias/anuncios (`user_id`, `title`, `slug`, `category`, `excerpt`, `content`, `cover_image_path`, `is_published`, `published_at`, `views_count`) | Broadcast opcional |
| `verification_requests` | Solicitudes de insignia oficial (`user_id`, `full_name`, `category`, `document_path`, `website_or_social_links`, `reason`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`) | Documento privado |
| `bug_reports` | Reportes de fallos (`user_id`, `reporter_name`, `reporter_email`, `title`, `category`, `severity`, `page_url`, `description`, `screenshot_path`, `user_agent`, `ip_address`, `status`, `admin_notes`, `resolved_by`, `resolved_at`) | Captura privada |
| `user_follows` | Relación M:N de seguidores (`follower_id`, `following_id`) | Módulo comentado en UI/rutas |
| `copyright_claims` | Reclamaciones DMCA y contra-notificaciones | Módulo comentado en UI/rutas |
| `sessions`, `cache`, `jobs`, `password_reset_tokens` | Tablas estándar de infraestructura Laravel | Sesión, caché y colas en BD |

---

## 6. Inventario de Clases (Modelos, Servicios, Controladores y Soporte)

### Modelos (`app/Models/` — 23 clases)
`BugReport`, `Category`, `CopyrightClaim`, `Discount`, `DiscountUsage`, `FcmToken`, `Like`, `News`, `PlatformSetting`, `Product`, `ProductComment`, `ProductItem`, `Purchase`, `SavedItem`, `SavedProduct`, `Subcategory`, `SystemNotification`, `User`, `UserInteraction`, `VerificationRequest`, `Wallet`, `WalletTransaction`, `WithdrawalRequest`.

### Servicios (`app/Services/` — 8 clases)
- `ApinatorService`: cliente Apinator, publicación segura, firma de canales privados/presencia, conteo de usuarios en línea y configuración segura para frontend.
- `DiscountService`: resolución del mejor descuento automático aplicable a productos e ítems con caché.
- `FirebasePushService`: autenticación OAuth2 JWT con cuenta de servicio y envío FCM HTTP v1 individual y masivo.
- `LikeService`: alternado transaccional de likes con caché en memoria por request.
- `NotificationService`: creación de notificaciones, correos transaccionales SMTP y broadcasts masivos (BD + Apinator + FCM).
- `PayPalService`: OAuth2 (Sandbox/Live), verificación de órdenes, verificación criptográfica de webhooks, envío de PayPal Payouts y consulta de estado de lotes.
- `RecommendationService`: perfil de gustos con decaimiento exponencial, afinidad multidimensional, filtrado colaborativo ligero, feedback negativo e intercalado mixto.
- `SaveService`: alternado transaccional de guardados para librerías e ítems con caché por request.

### Clases de Soporte (`app/Support/` — 3 clases)
- `MediaStorage`: abstracción unificada para almacenamiento público y privado en DigitalOcean Spaces (`endeti/`) con fallback local.
- `MediaPreview`: detección de tipo multimedia, lista de MIMEs permitidos y payloads JSON para el reproductor global.
- `HtmlSanitizer`: sanitización segura de HTML para noticias.

### Controladores (`app/Http/Controllers/` — 30 de dominio + 9 de Auth)
- **Marketplace y Descubrimiento**: `MarketplaceController`, `HomeFeedController`, `SearchController`, `NewsController`, `LegalPageController`, `LocaleController`.
- **Interacción y Tiempo Real**: `LikeController`, `SavedProductController`, `ProductCommentController`, `NotificationController`, `ApinatorController`, `PushNotificationController`, `BugReportController`.
- **Economía, Compras y Creador**: `WalletController`, `PayPalWebhookController`, `PurchaseController`, `WithdrawalController`, `CreatorController`, `ProductUploadController`, `DiscountController`, `UserProfileController`, `ProfileController`, `CopyrightClaimController`.
- **Administración**: `AdminController`, `AdminLibraryController`, `AdminWithdrawalController`, `AdminVerificationController`, `AdminNewsController`, `AdminBugReportController`.
- **Autenticación (`Auth/`)**: controladores estándar de Laravel Breeze.

---

## 7. Interfaz de Usuario: Layouts, Componentes y Assets

### Layouts (`resources/views/layouts/`)
- `edenti.blade.php`: layout principal del marketplace con topbar fija (buscador, selector de idioma, tema, créditos, campana en vivo, menú de usuario), sidebar sticky (colapsable en móvil con drawer), footer legal, reproductor global y modal de reporte de errores.
- `creator.blade.php`: layout del Estudio de Creador con balance de ganancias/créditos, menú lateral colapsable y herramientas de gestión.
- `admin.blade.php`: layout del Panel Administrador con comisiones totales, **contador de usuarios en línea + botón Socket ON/OFF**, badges de pendientes (retiros, librerías bloqueadas, bugs, verificaciones) y menú lateral colapsable.
- `guest.blade.php`, `app.blade.php`: pantallas de autenticación y perfil base.

### Componentes Blade Reutilizables (`resources/views/components/`)
- `<x-pill-swiper>`: carrusel horizontal con Swiper, arrastre, rueda del ratón y flechas `<` `>`.
- `<x-media-preview>`: visor/reproductor embebido para audio, video e imagen.
- `<x-like-button>` y `<x-save-button>`: botones reactivos con actualización optimista y sincronización en tiempo real vía Apinator.
- `<x-language-toggle />` y `<x-theme-toggle />`: controles de idioma (ES/EN) y tema (Claro/Oscuro).
- `<x-verified-badge />`: insignia oficial de creador verificado.
- `<x-following-creators-carousel />`: carrusel circular estilo avatares de creadores seguidos *(preservado para reactivación)*.

---

## 8. Mapa Completo de Rutas

### Públicas
| Método | URI | Controlador | Nombre |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `MarketplaceController@index` | `home` |
| `GET` | `/api/home-feed` | `HomeFeedController@feed` | `home.feed` |
| `POST` | `/api/interactions` | `HomeFeedController@recordInteraction` | `interactions.record` |
| `GET` | `/trends` | `MarketplaceController@trends` | `marketplace.trends` |
| `GET` | `/catalog` / `/catalog/{category}` | `MarketplaceController@catalog` | `marketplace.index` / `marketplace.category` |
| `GET` | `/product/{product:slug}` | `MarketplaceController@show` | `marketplace.show` |
| `GET` | `/search` | `SearchController@index` | `search.index` |
| `GET` | `/noticias` / `/noticias/{slug}` | `NewsController@index` / `show` | `news.index` / `news.show` |
| `GET` | `/@{username}` / `/user/{username}` | `UserProfileController@show` | `user.profile` |
| `GET` | `/locale/{locale}` | `LocaleController@switch` | `locale.switch` |
| `GET` | `/legal/terms`, `/legal/privacy`, `/legal/license`, `/help` | `LegalPageController` | `legal.*` |
| `POST` | `/bug-reports` | `BugReportController@store` | `bug-reports.store` |
| `POST` | `/apinator/auth` | `ApinatorController@auth` | `apinator.auth` |
| `GET` | `/firebase-messaging-sw.js` | `PushNotificationController@serviceWorker` | `firebase.sw` |
| `POST` | `/paypal/webhook` | `PayPalWebhookController@handle` | `paypal.webhook` |

### Autenticadas (`middleware: auth`)
| Grupo | Rutas Principales |
| :--- | :--- |
| **Billetera** | `GET /wallet`, `POST /wallet/paypal/capture`, `POST /wallet/deposit/simulate`, `POST /wallet/convert-earnings` |
| **Compras y Descargas** | `POST /buy/{product}`, `POST /buy/item/{item}`, `GET /library`, `GET /library/receipt/{purchase}`, `GET /download/{product}`, `GET /download/item/{item}` |
| **Social y Push** | `GET /saved`, `POST /products/{product}/like`, `POST /items/{item}/like`, `POST /products/{product}/save`, `POST /items/{item}/save`, `POST /products/{product}/comments`, `DELETE /comments/{comment}`, `POST/DELETE /push/tokens` |
| **Notificaciones** | `GET /notifications`, `POST /notifications/read-all`, `POST /notifications/{notification}/read`, `GET /api/notifications/unread-count` |
| **Perfil** | `GET/PATCH/DELETE /profile`, `POST /profile/update-full`, `POST /profile/request-verification` |
| **Estudio Creador** | `GET /creator/sales`, `GET /creator/export/sales`, `GET/POST /creator/withdrawals`, `POST /creator/withdrawals/{withdrawal}/cancel`, `GET /creator/libraries`, `POST /creator/libraries/{product}/visibility`, `GET/POST /sell/upload`, `GET/PUT/DELETE /my-uploads/{product}`, `GET/POST /my-uploads/{product}/items`, `PUT/DELETE /my-uploads/items/{item}`, `GET/POST/DELETE /seller/discounts` |

### Panel Administrador (`middleware: auth, admin`, prefijo `/admin`)
- **Dashboard & Config**: `GET /admin`, `GET /admin/export/sales`, `PUT /admin/settings/commission`, `PUT /admin/settings/min-withdrawal`, `POST /admin/settings/realtime/toggle`, `GET /admin/api/online-users`.
- **Retiros**: `GET /admin/withdrawals`, `POST /admin/withdrawals/{withdrawal}/approve`, `POST /admin/withdrawals/{withdrawal}/sync-paypal`, `POST /admin/withdrawals/{withdrawal}/reject`.
- **Usuarios y Verificaciones**: `GET/POST /admin/users`, `GET/PUT /admin/users/{user}`, `POST /admin/users/{user}/block`, `POST /admin/users/{user}/role`, `POST /admin/users/{user}/verify`, `POST /admin/users/{user}/unverify`, `GET /admin/verifications`, `GET /admin/verifications/{verification}/document`, `POST .../approve`, `POST .../reject`.
- **Catálogo, Noticias, Bugs y Descuentos**: `/admin/libraries/*`, `/admin/items/*`, `/admin/categories/*`, `/admin/subcategories/*`, `/admin/news/*`, `/admin/bug-reports/*`, `/admin/discounts`.

*(Rutas comentadas temporalmente: `/following`, `/user/{user}/follow`, `/copyright-claims`, `/creator/claims`, `/admin/copyright-claims`.)*

---

## 9. Variables de Entorno (`.env`)

```env
APP_NAME=edenti
APP_ENV=local
APP_URL=http://edenti.test
APP_LOCALE=es
APP_FALLBACK_LOCALE=en

# Base de Datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edenti
DB_USERNAME=root
DB_PASSWORD=

# DigitalOcean Spaces (S3 compatible — carpeta raíz obligatoria: endeti)
DO_SPACES_KEY=
DO_SPACES_SECRET=
DO_SPACES_ENDPOINT=https://nyc3.digitaloceanspaces.com
DO_SPACES_REGION=nyc3
DO_SPACES_BUCKET=cdn-odysonn
DO_SPACES_ROOT=endeti
DO_SPACES_URL=https://cdn-odysonn.nyc3.digitaloceanspaces.com
DO_SPACES_USE_PATH_STYLE_ENDPOINT=false

# PayPal REST & Payouts API (mode: sandbox | live)
PAYPAL_MODE=sandbox
PAYPAL_SANDBOX_CLIENT_ID=
PAYPAL_SANDBOX_CLIENT_SECRET=
PAYPAL_LIVE_CLIENT_ID=
PAYPAL_LIVE_CLIENT_SECRET=
PAYPAL_WEBHOOK_ID=
PAYPAL_CURRENCY=USD

# Correo SMTP Transaccional
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=
MAIL_PORT=465
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="${APP_NAME}"

# Apinator WebSockets (Tiempo Real)
APINATOR_APP_ID=
APINATOR_KEY=
APINATOR_SECRET=
APINATOR_CLUSTER=us

# Firebase Cloud Messaging (Web Push)
FIREBASE_PROJECT_ID=
FIREBASE_API_KEY=
FIREBASE_AUTH_DOMAIN=
FIREBASE_STORAGE_BUCKET=
FIREBASE_MESSAGING_SENDER_ID=
FIREBASE_APP_ID=
FIREBASE_VAPID_KEY=
FIREBASE_CREDENTIALS_PATH=storage/app/firebase/service-account.json
FIREBASE_CLIENT_EMAIL=
FIREBASE_PRIVATE_KEY=
```

> **Nota sobre pruebas (`phpunit.xml`)**: las claves externas (`DO_SPACES_*`, `APINATOR_*`, `FIREBASE_*`) se vacían automáticamente durante la ejecución de tests para garantizar aislamiento, velocidad y cero llamadas a servicios externos.

---

## 10. Instalación, Desarrollo y Pruebas

### Instalación inicial
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
```

### Comandos útiles
```bash
# Compilar assets frontend (producción / desarrollo)
npm run build
npm run dev

# Limpiar cachés
php artisan optimize:clear

# Formatear código PHP (Laravel Pint)
vendor/bin/pint

# Ejecutar la suite completa de pruebas (20 archivos en tests/Feature/)
php artisan test --compact
```

### Seeders Disponibles (`database/seeders/`)
- `DatabaseSeeder`: crea categorías/subcategorías base, usuario administrador, creadores de demostración y librerías iniciales.
- `StressTestSeeder`: genera volumen elevado de creadores, librerías, ítems y datos de prueba para validar rendimiento y scroll infinito.

### Cobertura de Pruebas (`tests/Feature/`)
`AdminCategoryTest`, `AdminUserManagementTest`, `BugReportManagementTest`, `CreatorPortalAndNotificationsTest`, `DiscountTest`, `ExampleTest`, `GlobalMultiEntitySearchTest`, `ItemPricingAndPurchaseTest`, `LibraryItemModerationAndCopyrightTest`, `LikeTest`, `LocalizationTest`, `MarketplaceWalletTest`, `MediaPreviewTest`, `PlatformCommissionTest`, `PlatformEnhancementsTest`, `ProfileTest`, `SecurityAndBugFixesTest`, `SidebarNavigationTest`, `UserProfileAndVerificationTest`, `WithdrawalTest`.
