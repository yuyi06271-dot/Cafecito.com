# Cafecito

Aplicación PHP nativa con MySQL para catálogo, administración, pedidos por estaciones, pago con Stripe Elements y notificaciones SMS.

## Instalación en XAMPP

1. Inicia Apache y MySQL.
2. Para una base nueva, importa `database.sql`. Para una instalación existente, ejecuta primero las migraciones previas del proyecto (`database_migration_categories.sql`, `database_migration_product_inventory.sql`, `database_migration_drink_sizes.sql`, las migraciones de personalizaciones, banners, stock y perfiles de personal) y al final `database_migration_roles_orders.sql` y `database_migration_cash_payment_tickets.sql`. Haz una copia de seguridad antes de modificar una base con datos; cada migración se ejecuta una sola vez.
3. La configuración de base de datos local predeterminada es `127.0.0.1`, base `cafecito`, usuario `root` y contraseña vacía. Configura `CAFECITO_DB_HOST`, `CAFECITO_DB_NAME`, `CAFECITO_DB_USER` y `CAFECITO_DB_PASSWORD` en Apache si usas otros datos.
4. Configura las credenciales de Stripe y, opcionalmente, SMS Masivos desde PowerShell **como administrador**. El asistente las solicita localmente y las guarda en `C:\xampp\apache\conf\extra\cafecito-secrets.conf`, fuera de `htdocs`; no pegues llaves en el chat ni en archivos del proyecto:

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\cafecito\configurar_integraciones.ps1
   ```

   Ingresa las dos claves de prueba de Stripe (`pk_test_...` y `sk_test_...`). Puedes dejar vacía la clave SMS y el teléfono si aún no tienes cuenta SMS Masivos; cuando obtengas una clave, vuelve a ejecutar el asistente e ingrésala en `SMS Masivos API key` (una entrada vacía conserva la clave previamente configurada). El asistente valida la sintaxis de Apache, pero no hace cobros ni envía SMS. Al terminar, reinicia Apache desde el panel de XAMPP. Habilita también la extensión PHP cURL. Para probar pagos, usa únicamente credenciales y tarjetas de prueba de Stripe.

   Si Stripe ya está configurado y solo quieres agregar la clave SMS, usa el asistente independiente. Este no solicita ni cambia las claves de pago:

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\cafecito\configurar_sms.ps1
   ```

   Pega la clave en el aviso `Clave API de SMS Masivos` y pulsa Enter. La entrada queda oculta. Después reinicia Apache.
5. Crea la primera cuenta administrativa y empleados desde PowerShell. La contraseña se solicita de forma oculta y no se incluye en el comando:

   ```powershell
   function New-CafecitoStaffAccount {
     param(
       [ValidateSet('admin','cajero','barista','cocinero','vendedor','encargado')][string]$Role,
       [string]$Email,
       [string]$Name
     )
     $secure = Read-Host "Contraseña para $Email" -AsSecureString
     $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
     try {
       $env:CAFECITO_STAFF_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
       & C:\xampp\php\php.exe C:\xampp\htdocs\cafecito\create_staff.php $Role $Email $Name
       if ($LASTEXITCODE -ne 0) { throw "No se pudo crear la cuenta." }
     } finally {
       Remove-Item Env:CAFECITO_STAFF_PASSWORD -ErrorAction SilentlyContinue
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
     }
   }
   New-CafecitoStaffAccount admin admin@cafecito.local "Administración"
   ```

   Los cinco puestos operativos también pueden darse de alta desde **Administración → Personal y roles**; su credencial recibe automáticamente el rol equivalente al puesto.
6. Abre `http://localhost/cafecito/`.

## Uso y documentación

En el menú, el cliente elige tarjeta o efectivo y el tipo de entrega. Los pagos con tarjeta se procesan con Stripe. Efectivo crea un ticket pendiente: caja registra el dinero recibido en sucursal antes de que el pedido pase a las estaciones. El ticket muestra cliente, teléfono, fecha/hora, artículos, total y método de pago; se puede imprimir con **Imprimir comprobante**. El cliente consulta el progreso y confirma la recepción en **Pedidos**.

Las estaciones de barista, cocina y mercancía solo pueden cerrar sus propios artículos; caja confirma lo que está listo y registra la entrega. Administración y encargado supervisan pedidos y tiempos; solo administración accede al historial y rendimiento global. En **Dudas y comentarios**, clientes envían mensajes, encargados reportan faltantes y administración consulta los reportes.

La arquitectura, transiciones de pedido, variables de entorno, migración y evaluación de la hoja de cotejo están descritas en [DOCUMENTACION_IMPLEMENTACION.md](./DOCUMENTACION_IMPLEMENTACION.md).

## Despliegue en Render

El proyecto incluye `Dockerfile`, `render.yaml` y el endpoint `/health.php`. Para desplegar:

1. Sube el código a un repositorio GitHub. Este directorio local no tiene Git configurado todavía; crea o conecta el repositorio antes de importar el servicio en Render.
2. Prepara una base de datos MySQL externa accesible desde Render e importa `database.sql` (o migra una base existente con las instrucciones de arriba). Render no ofrece MySQL administrado en el plan gratuito.
3. En Render, crea un **Blueprint** desde el repositorio para aplicar `render.yaml`, o crea un Web Service con runtime **Docker** y el `Dockerfile` del proyecto.
4. No escribas Build Command ni Start Command: Render construye la imagen con `Dockerfile` y ejecuta Apache mediante el entrypoint, que escucha el `PORT` dinámico.
5. Configura las variables de entorno listadas en la documentación. Stripe y SMS requieren claves válidas; SMS y el teléfono administrativo son opcionales si se deja desactivada esa integración.
6. La comprobación de salud prueba tanto PHP como la conexión a MySQL. Un HTTP 503 suele indicar una variable faltante o inaccesibilidad de la base de datos.

El filesystem del plan gratuito es efímero. Los documentos y fotos del personal se excluyen deliberadamente de Git y Docker por privacidad; los archivos que se carguen durante la ejecución pueden perderse al reiniciar o desplegar. Para producción, usa almacenamiento persistente externo para archivos y MySQL administrado/respaldado. No se garantiza el despliegue hasta completar y probar la configuración de base de datos y claves externas.

Pruebas locales sin dependencias externas:

```powershell
C:\xampp\php\php.exe -l C:\xampp\htdocs\cafecito\config.php
C:\xampp\php\php.exe C:\xampp\htdocs\cafecito\tests\run.php
```

## Seguridad y credenciales

El servidor vuelve a calcular el total, comprueba el estado del PaymentIntent con Stripe y limita acciones por rol y token CSRF. Las consultas SQL usan PDO con sentencias preparadas. Las claves privadas se leen exclusivamente desde variables de entorno. El asistente las almacena en la configuración de Apache, fuera de la raíz pública del sitio. Revoca y rota cualquier clave secreta que hayas compartido en un chat o publicado accidentalmente antes de habilitar los servicios.
