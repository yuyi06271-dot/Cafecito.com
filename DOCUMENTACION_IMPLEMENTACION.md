# Documentación de implementación

## Alcance

La aplicación conserva PHP nativo, MySQL, HTML5, CSS3 y JavaScript ES modules. No incorpora React, Composer ni un servicio backend adicional. `database.sql` refleja el esquema para instalaciones nuevas; `database_migration_roles_orders.sql` adapta una base existente y debe ejecutarse **una sola vez**, después de las migraciones anteriores y con una copia de seguridad.

## Roles y autorización

| Rol almacenado | Acceso principal |
|---|---|
| `admin` | Administración global, pedidos activos e historial, tiempos, reportes internos y promedios de rendimiento. |
| `cliente` | Catálogo, pago, pedidos propios, avance y confirmación de recepción; envío de mensajes. |
| `cajero` | Pedidos pagados, avance por artículo, validación de artículos listos y entrega al cliente. |
| `barista` | Únicamente bebidas de su estación; marcar artículos como listos. |
| `cocinero` | Únicamente alimentos y postres de su estación; marcar artículos como listos. |
| `vendedor` | Únicamente mercancía de su estación; marcar artículos como listos. |
| `encargado` | Pedidos activos, personal que preparó, tiempos y entregas; reporte de insumos. |

El panel de personal asigna el rol operativo desde el puesto principal. `create_staff.php` permite crear la cuenta administrativa inicial y cuentas operativas desde CLI; las altas de personal crean credencial y perfil en una transacción. Las cuentas públicas nuevas se registran siempre como `cliente`.

## Flujo y datos de pedidos

1. El servidor calcula los precios de productos y extras; nunca confía en el total enviado por el navegador. `crear_pago_stripe.php` crea un PaymentIntent MXN de tarjeta y almacena en Stripe metadatos de usuario, teléfono, modalidad y hash del carrito.
2. El cliente puede elegir tarjeta o efectivo en sucursal. Stripe Elements confirma pagos con tarjeta con `redirect: 'if_required'`; `api.php` consulta el PaymentIntent y valida estado, importe, moneda, usuario y hash antes de guardar el pedido pagado y descontar existencias. Si falla la persistencia tras el cobro, intenta solicitar un reembolso idempotente. Efectivo crea un pedido `pending`/`pendiente_pago` sin cobrar ni enviar a preparación. Caja confirma el efectivo recibido; el servidor vuelve a validar y descontar existencias dentro de la transacción antes de activar el pedido.
3. La categoría del producto enruta cada línea: bebidas a `barista`, mercancía a `vendedor`, alimentos/postres a `cocinero`. Para efectivo, el tiempo de estación inicia solo cuando caja confirma el pago; los artículos no aparecen en las estaciones antes de eso.
4. El empleado de estación solo puede marcar listo una línea asignada a su rol. Caja solo confirma líneas listas; el progreso se calcula por unidades confirmadas. Al 100 %, caja puede marcar el pedido entregado.
5. El cliente puede confirmar la recepción. Caja ve una alerta visual si no hay confirmación después de diez minutos. La vista se actualiza mediante polling cada 12 segundos mientras `pedidos.php` está abierto.
6. `order_station_events` conserva pagos, preparación, validación, entrega y recepción. Solo `admin` y `encargado` reciben tiempos por empleado; el panel de administración muestra promedios por producto y trabajador e historial.
7. El ticket incluye folio, fecha y hora, cliente, teléfono, modalidad de entrega, método/estado de pago, detalle de productos, extras y total. El cliente puede imprimirlo desde el botón **Imprimir comprobante**. Para efectivo indica que el pago se realizará en sucursal y queda pendiente hasta confirmación de caja.

La protección por rol vive en el servidor (`require_role`), no solo en los controles de interfaz. El historial de cliente se consulta filtrado por su propio `user_id`. El encargado recibe una lista de personal con datos operativos mínimos; las listas de reportes internos solo se incluyen en la respuesta de administración.

## Mensajes y SMS

- Cliente: formulario de asunto/mensaje. El mensaje queda en `internal_reports` y el backend intenta avisar a `ADMIN_PHONE`.
- Encargado: lista de insumos faltantes; se guarda como `supplies` y se notifica al número configurado.
- Admin: consulta exclusiva de **Reportes Internos**.
- Confirmado un pedido pagado, el navegador solicita el SMS de recibo a `enviar_sms.php` sin bloquear el guardado/visualización del pedido. El endpoint solo acepta pedidos pagados del cliente autenticado, compara el teléfono recibido con el guardado y toma folio e importe desde MySQL. Si falla, la interfaz informa al cliente y el pedido permanece registrado.
- El destino se limpia a 10 dígitos y la petición HTTP usa `application/x-www-form-urlencoded`. El proveedor SMS se configura por entorno; sus fallas quedan registradas y no revierten un reporte ya guardado.

## Configuración privada

Configura las variables en el entorno de Apache/PHP, no en archivos servidos por el sitio:

| Variable | Uso |
|---|---|
| `APP_ENV` | En `production`, requiere las variables de base de datos y evita usar las credenciales locales predeterminadas. |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Conexión PDO a MySQL/TiDB. Puerto predeterminado: 3306. Las conexiones remotas habilitan SSL cuando está disponible y verifican el certificado del servidor. |
| `CAFECITO_STRIPE_PUBLIC_KEY` | Inicializar Stripe.js en el navegador; clave pública. |
| `CAFECITO_STRIPE_SECRET_KEY` | Crear y verificar PaymentIntents desde PHP. Nunca se envía al navegador. |
| `CAFECITO_SMS_API_KEY` | Autenticación de API SMS desde PHP. |
| `CAFECITO_ADMIN_PHONE` | Número mexicano de administración; `config.php` lo publica como `ADMIN_PHONE`. |

Habilita PHP cURL para Stripe y SMS. Sin claves, ambas integraciones fallan explícitamente con mensaje/control de error y no se simula un pago o envío exitoso. No se incluyen claves en el código fuente. Las claves compartidas en texto abierto deben rotarse antes de habilitar los servicios.

## Pruebas y despliegue

- `tests/run.php` contiene pruebas PHP CLI sin dependencias externas para la normalización del teléfono mexicano y la huella normalizada del carrito.
- `.github/workflows/ci.yml` ejecuta sintaxis PHP y esas pruebas en cada push y pull request. El flujo requiere subir el proyecto a GitHub; la carpeta local no estaba inicializada como repositorio al preparar esta documentación.
- `Dockerfile` instala Apache, PHP cURL y PDO MySQL. `docker-entrypoint.sh` valida `PORT` y ajusta Apache al puerto dinámico de Render. `/health.php` responde con estado 200 solo cuando PHP puede conectar con MySQL; las fallas devuelven 503 sin exponer los detalles de configuración.
- `render.yaml` declara el servicio Docker gratuito y las variables de entorno. Para el panel Render: **Runtime: Docker; Build Command: dejar vacío/no aplica; Start Command: dejar vacío/no aplica**. Apache se inicia desde el `Dockerfile`.
- Render no ofrece MySQL administrado en su nivel gratuito; se debe usar una base externa y cargar el esquema/migraciones. El disco del servicio gratuito es efímero y no es adecuado para conservar las cargas; documentos/fotos de personal se excluyen de la imagen y del control de versiones por privacidad. Usa almacenamiento persistente externo y respaldos para operación real.
- No se ha realizado un despliegue real, no se verificó conexión a una base externa y no se ejecutaron cobros ni envíos SMS reales. La integración externa debe probarse con claves sandbox y recursos autorizados.

## Migración

Para una instalación existente:

1. Respaldar la base de datos.
2. Completar las migraciones de categorías, inventario/tamaños, personalizaciones, anuncios, stock y perfiles de personal que falten.
3. Ejecutar `database_migration_roles_orders.sql` una sola vez. La migración convierte `client` a `cliente`, asigna los roles de personal desde su puesto, agrega campos de pago/entrega/estación y crea bitácora y reportes.
4. Ejecutar `database_migration_cash_payment_tickets.sql` una sola vez para agregar el método de pago (`card`/`cash`). Los pedidos existentes se conservan y toman `card` por defecto.
5. Configurar las variables privadas, habilitar cURL y volver a iniciar Apache.
6. Verificar inicio de sesión para cada rol, compra de prueba con Stripe y notificación SMS de prueba antes de producción.

La migración añade columnas y tablas sin eliminar los datos históricos de productos, pedidos, usuarios ni personal. Los pedidos anteriores quedan con pago `pending`, ya que la aplicación antigua no guardaba una confirmación verificable de pago.

## Hoja de cotejo — temas del curso

Valoración basada en el código del repositorio; los elementos marcados parcial o no requieren evidencia adicional del curso/hosting.

### Frontend y fundamentos (Cap. 1)

| Requisito | Estado | Evidencia |
|---|---|---|
| HTML5 semántico (`header`, `nav`, `main`, `section`, `article`, `footer`) | SÍ | Páginas PHP con estructura semántica y formularios HTML. |
| Accesibilidad básica (alt, aria, contraste, teclado) | PARCIAL | Etiquetas, `aria-live`, nombres de controles, enlace para saltar al contenido y foco visible; contraste/teclado completos aún requieren auditoría. |
| CSS3 + Flexbox / Grid | SÍ | Layouts existentes y estilos de tarjetas/estaciones. |
| Diseño responsive | SÍ | Media queries y layouts que colapsan a una columna en pantallas pequeñas. |
| JavaScript ES6+ (let/const, arrow, templates, módulos) | SÍ | El script de la aplicación se carga como módulo ES nativo y usa sintaxis moderna. |
| DOM y eventos | SÍ | Renderizado DOM y eventos de formulario/estación. |
| Async, Promises y Fetch | SÍ | Comunicación JSON/Fetch y polling de pedidos. |

### Frontend moderno (Cap. 3)

| Requisito | Estado | Evidencia |
|---|---|---|
| React: componentes y props | N.A. | El alcance es PHP/JavaScript nativo; no se usa React. |
| Hooks (`useState`, `useEffect`, `useRef`) | N.A. | No hay React. |
| React Router / navegación SPA | N.A. | Navegación multipágina PHP, no SPA. |
| Estilos en React / design system | N.A. | CSS tradicional y variables CSS existentes. |
| Consumo de APIs externas | SÍ | Stripe Elements/PaymentIntents y API de SMS configurable. |
| SEO básico y metadatos | SÍ | `title`, viewport y meta descriptions en las páginas. |

### Backend (Cap. 2)

| Requisito | Estado | Evidencia |
|---|---|---|
| PHP básico o Node.js / Express | SÍ | PHP nativo y endpoints PHP. |
| Formularios y GET / POST | SÍ | Formularios cliente/empleado y rutas API. |
| Base de datos | SÍ | MySQL, PDO, esquema y migraciones. |
| CRUD completo | PARCIAL | CRUD de catálogo, personal y anuncios; el flujo de pedidos se modela como estados/bitácora en lugar de CRUD arbitrario. |
| API REST y autenticación (JWT) | PARCIAL | API JSON con sesión PHP y CSRF; no usa JWT ni se presenta como REST estricta. |
| Deploy / hosting | PARCIAL | Docker, puerto dinámico, manifiesto Render y health check listos; requiere base MySQL externa, secretos y una prueba real de despliegue. |

### Buenas prácticas transversales

| Requisito | Estado | Evidencia |
|---|---|---|
| Git / GitHub | PARCIAL | `.gitignore` protege secretos y archivos privados; no se inicializó ni publicó un repositorio Git. |
| Testing automatizado (Jest / RTL) | PARCIAL | Hay pruebas PHP CLI focalizadas; no se usa Jest/RTL porque el stack no es React y falta cobertura integral/integración. |
| CI/CD (opcional) | PARCIAL | Workflow de GitHub Actions definido; se activará al subir el repositorio a GitHub. |
| Seguridad básica (validación y saneamiento) | SÍ | PDO preparado, validación servidor, roles en backend, CSRF, hash de carrito y secretos por entorno. |

## Validación realizada y límites

- La validación detallada de sintaxis y pruebas de la actualización está indicada en la entrega; PHP cURL y PDO MySQL están disponibles localmente.
- Las migraciones de roles/pedidos y método de pago se aplicaron a la base local `cafecito`; se verificó el ENUM de siete roles y `payment_method` (`card`/`cash`). Los siete pedidos existentes se conservaron; sus estados de pago no se cambiaron. No se tomó una copia de seguridad antes de aplicar las migraciones; respalda la base antes de cualquier otra migración.
- Se comprobó la vista de pedidos como administrador y la sintaxis JavaScript en navegador, sin errores de ejecución. No se probaron todos los roles con sesiones independientes.
- La pantalla del menú presenta ambos métodos, exige teléfono y modalidad de entrega, y contiene los campos del ticket y el botón de impresión. La API local responde correctamente con la nueva columna.
- No se ejecutaron cobros ni envíos SMS reales. En el entorno local actual no está configurada la clave pública de Stripe; el flujo externo requiere configurar las variables de entorno y usar credenciales sandbox autorizadas.
- La integración no implementa webhooks de Stripe. Para operación de producción, añade un webhook firmado para reconciliar pagos si el navegador se cierra entre el cobro y el guardado, configura HTTPS, idempotencia/reintentos controlados y pruebas con una base aislada.
