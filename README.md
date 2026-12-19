# PROYECTO: PLATAFORMA DE RELEVAMIENTO VECINAL – BANDA DEL RÍO SALÍ

## 1. Descripción general
Desarrollar una aplicación web denominada provisionalmente **"Relevamiento Vecinal – Banda del Río Salí"**.

El objetivo es crear una plataforma pública de participación ciudadana donde los vecinos del municipio de Banda del Río Salí, Tucumán, Argentina, puedan informar problemáticas de sus barrios, expresar necesidades y proponer soluciones.

La información recopilada será utilizada para generar estadísticas, informes y análisis que permitan conocer las principales necesidades de las distintas localidades y barrios del municipio.

Inicialmente, el sistema será administrado por una persona o un pequeño equipo de trabajo. En una segunda etapa podría presentarse como herramienta de diagnóstico y relevamiento ante las autoridades municipales.

El sistema debe tener una arquitectura escalable que permita incorporar nuevas funcionalidades sin tener que reconstruir toda la aplicación.

## 2. Tecnologías
Utilizar las siguientes tecnologías:

- Backend: Laravel + PHP.
- Base de datos: MySQL.
- Frontend: HTML5, CSS3, JavaScript.
- Framework visual: Bootstrap 5.
- Gráficos estadísticos: Chart.js.
- Mapas interactivos: Leaflet + OpenStreetMap.
- Entorno local: Laragon.
- Editor: Visual Studio Code.
- Control de versiones: Git.
Utilizar una arquitectura MVC y las convenciones propias de Laravel.

## 3. Estructura general del sistema
La aplicación tendrá dos sectores principales:

### A. Portal público
Accesible para cualquier persona, sin necesidad de registrarse.

Secciones:

- Página de inicio.
- Presentación del proyecto.
- Formulario de participación vecinal.
- Consulta de estadísticas públicas.
- Información sobre el funcionamiento del sistema.
- Preguntas frecuentes.

### B. Panel administrativo
Acceso restringido mediante autenticación.

Funcionalidades:

- Dashboard general.
- Administración de participaciones.
- Gestión de problemáticas.
- Gestión de propuestas.
- Administración de localidades.
- Administración de barrios.
- Administración de categorías.
- Seguimiento de registros.
- Generación de informes.
- Exportación de estadísticas.

## 4. Formulario público de participación
El formulario debe permitir cuatro modalidades:

1. Informar una problemática.
2. Expresar una necesidad.
3. Proponer una solución.
4. Informar una problemática y proponer una solución.

### Datos de ubicación

- Localidad.
- Barrio.
- Dirección o referencia.
- Ubicación geográfica opcional mediante mapa.
El selector de barrios debe depender de la localidad seleccionada.

### Categorías iniciales
Crear las siguientes categorías:

- Alumbrado público.
- Calles y pavimentación.
- Baches y mantenimiento vial.
- Recolección de residuos.
- Agua potable.
- Cloacas.
- Inundaciones y desagües.
- Transporte público.
- Seguridad y prevención.
- Salud.
- Educación.
- Espacios verdes.
- Arbolado público.
- Limpieza urbana.
- Obras públicas.
- Empleo.
- Otros.
Las categorías deben poder administrarse desde el panel.

### Información de la problemática

- Título.
- Descripción detallada.
- Antigüedad del problema.
- Frecuencia.
- Cantidad aproximada de personas afectadas.
- Nivel de urgencia percibido por el vecino.

### Propuesta de solución

- Descripción de la solución sugerida.
- Prioridad que el vecino considera que debería tener.
- Observaciones adicionales.

### Archivos adjuntos
Permitir fotografías opcionales con validación de formato, tamaño y seguridad.

### Datos personales opcionales

- Nombre y apellido.
- Teléfono.
- Correo electrónico.
No solicitar DNI obligatoriamente.

Los datos personales deben almacenarse de forma separada de la información utilizada para estadísticas.

Nunca mostrar información personal en el portal público ni en los informes estadísticos.

El sistema debe incluir información de privacidad y consentimiento cuando se proporcionen datos personales.

## 5. Localidades y barrios
Crear tablas independientes para municipios/comunas, localidades y barrios.

Cada barrio debe estar asociado a una localidad.

Los registros territoriales deben poder administrarse desde el panel administrativo.

No inventar ni asumir que un barrio pertenece al municipio sin verificarlo.

El catálogo oficial de Tucumán se carga desde `database/data/territorio-tucuman.json`, generado a partir de las planillas provinciales `comunamuni_tuc.xls` y `localidades_tuc.xls`. Se conservan las 115 entidades y solo las localidades con código postal entre 4000 y 5157 y código `comunamuni` existente; en esta versión se excluyeron 315 filas fuera del rango, 102 sin correspondencia (código 495) y 37 duplicados exactos. El seeder es repetible y conserva el código oficial para distinguir municipios/comunas con nombres repetidos.

Los usuarios nuevos deben tener asignado un municipio o comuna. El superusuario puede asignar o cambiar esa asociación desde la administración de la organización.

## 6. Base de datos
Diseñar una base de datos relacional normalizada.

Tablas iniciales:

- usuarios
- localidades
- barrios
- categorias
- participaciones
- problematicas
- propuestas
- datos_contacto
- adjuntos
- estados
- historial_estados

### Relaciones principales

- Una localidad contiene muchos barrios.
- Una localidad puede tener muchas participaciones.
- Un barrio puede tener muchas participaciones.
- Una categoría puede clasificar muchas participaciones.
- Una participación puede contener una problemática.
- Una participación puede contener una propuesta.
- Una participación puede tener datos de contacto opcionales.
- Una participación puede contener varios archivos adjuntos.
- Una participación puede tener un historial de estados.
Una participación puede contener una problemática, una propuesta o ambas.

Generar las migraciones, modelos, relaciones Eloquent, controladores y validaciones correspondientes.

## 7. Panel administrativo
Crear un panel moderno, intuitivo y adaptable a computadoras, tablets y celulares.

### Dashboard
Mostrar indicadores:

- Total de participaciones.
- Total de problemáticas.
- Total de propuestas.
- Cantidad de localidades con participación.
- Cantidad de barrios con participación.
- Categorías más mencionadas.
- Participaciones recientes.

### Gráficos
Utilizar Chart.js para mostrar:

- Problemáticas por categoría.
- Participaciones por localidad.
- Participaciones por barrio.
- Evolución mensual.
- Problemáticas frente a propuestas.
- Distribución de prioridades.

### Filtros
Permitir filtrar por:

- Fecha.
- Localidad.
- Barrio.
- Categoría.
- Tipo de participación.
- Estado.

### Gestión de participaciones
El administrador debe poder:

- Visualizar los registros.
- Consultar el detalle.
- Filtrar y buscar.
- Modificar el estado.
- Agregar observaciones internas.
- Consultar el historial.
- Exportar información.
Estados iniciales:

- Recibido.
- En análisis.
- Derivado.
- En seguimiento.
- Finalizado.
- Desestimado.
Los cambios de estado deben registrar fecha y usuario responsable.

## 8. Estadísticas e informes
Crear una sección específica para consultar estadísticas.

Debe permitir generar informes por período, localidad, barrio y categoría.

Incluir:

- Ranking de problemáticas.
- Barrios con mayor cantidad de reportes.
- Necesidades más frecuentes.
- Propuestas de solución más mencionadas.
- Evolución temporal.
- Comparación territorial.
Permitir exportar resultados a Excel y PDF.

Los informes deben excluir datos personales.

IMPORTANTE: Las estadísticas deben identificarse como datos de participación voluntaria. No presentarlas como una representación estadística de toda la población del municipio.

## 9. Mapa interactivo
Incorporar Leaflet y OpenStreetMap.

Permitir:

- Visualizar ubicaciones de las problemáticas.
- Filtrar por categoría.
- Filtrar por localidad y barrio.
- Mostrar concentraciones de problemas.
- Incorporar un mapa de calor en una etapa posterior.
No publicar ubicaciones exactas que permitan identificar domicilios particulares o personas.

## 10. Seguridad y privacidad
Implementar:

- Autenticación administrativa.
- Middleware de protección de rutas.
- Validaciones del lado servidor.
- Protección CSRF.
- Control de permisos.
- Validación de archivos.
- Protección contra inyección SQL mediante Eloquent.
- Limitación de solicitudes para evitar spam.
- Separación de datos personales y estadísticos.
- Registro de modificaciones administrativas.
No permitir que un visitante acceda a funcionalidades administrativas.

Evitar duplicaciones automáticas y envíos masivos abusivos sin bloquear injustificadamente la participación legítima.

## 11. Diseño visual
Crear una interfaz moderna, profesional, clara y accesible.

Características:

- Diseño responsive.
- Bootstrap 5.
- Navegación sencilla.
- Formularios intuitivos.
- Tarjetas estadísticas.
- Gráficos claros.
- Iconografía consistente.
- Buena experiencia en celulares.
La identidad visual debe transmitir participación ciudadana, transparencia y cercanía.

Evitar una estética excesivamente partidaria o asociada a una agrupación política.

## 12. Organización del desarrollo
Desarrollar el proyecto por etapas:

ETAPA 1:

- Crear proyecto Laravel.
- Configurar MySQL.
- Crear estructura inicial.
- Configurar autenticación administrativa.
ETAPA 2:

- Crear migraciones.
- Crear modelos.
- Configurar relaciones.
- Cargar datos iniciales.
ETAPA 3:

- Diseñar portal público.
- Desarrollar formulario.
- Implementar validaciones.
- Guardar participaciones.
ETAPA 4:

- Desarrollar panel administrativo.
- Crear listado y detalle de participaciones.
- Incorporar filtros.
- Implementar seguimiento.
ETAPA 5:

- Desarrollar dashboard.
- Incorporar Chart.js.
- Crear estadísticas.
- Implementar exportaciones.
ETAPA 6:

- Incorporar mapas.
- Mejorar seguridad.
- Realizar pruebas.
- Preparar despliegue.

ETAPA 7: OPERACIÓN Y ADMINISTRACIÓN

- Administrar localidades, barrios y categorías desde el panel, conservando los registros históricos al desactivarlos.
- Incorporar tres roles: Administrador (acceso total), Operador (gestiona participaciones, sin datos personales ni administración de catálogos/usuarios) y Consulta (solo dashboard y mapa agregados).
- Proteger rutas, datos personales y acciones según los permisos de cada rol.

ETAPA 8: NOTIFICACIONES Y SEGUIMIENTO CIUDADANO

- Notificar al equipo administrativo sobre nuevas participaciones y cambios de estado.
- Entregar un código privado para que cada vecino consulte el estado de su participación sin exponer datos personales.
- Configurar y probar el envío de correos con un proveedor SMTP.

ETAPA 9: CALIDAD Y ANÁLISIS AVANZADO

- Detectar posibles participaciones duplicadas para revisión manual, sin descartar aportes automáticamente.
- Evaluar exportaciones XLSX nativas además del CSV compatible con Excel.
- Incorporar un mapa de calor únicamente con agregación y umbrales que protejan la privacidad.

ETAPA 10: PILOTO Y PUESTA EN PRODUCCIÓN

- Probar el recorrido completo en computadoras y celulares, y corregir problemas de accesibilidad y usabilidad.
- Configurar dominio, HTTPS, correo productivo, monitoreo y copias de seguridad.
- Realizar una prueba piloto controlada y verificar la restauración de los datos antes de ampliar el uso.

## 13. Forma de trabajo
IMPORTANTE:

No generar todo el sistema de una sola vez.

Trabajar de manera incremental, completando y probando cada etapa antes de comenzar la siguiente.

Antes de crear o modificar archivos:

1. Explicar brevemente qué se va a implementar.
2. Indicar qué archivos se crearán o modificarán.
3. Proporcionar el código completo de los archivos cuando corresponda.
4. Explicar cómo probar la funcionalidad.
5. Corregir los errores antes de avanzar.
No reemplazar código existente sin revisar primero su contenido.

Mantener coherencia en nombres de tablas, modelos, rutas y controladores.

No utilizar datos ficticios como si fueran estadísticas reales.

No inventar localidades ni barrios.

Priorizar código limpio, mantenible, seguro y escalable.

## 14. Primer objetivo
Comenzar exclusivamente por la ETAPA 1.

Primero verificar que el entorno de desarrollo esté preparado, crear el proyecto Laravel, configurar la conexión MySQL y comprobar que la aplicación funcione correctamente en Laragon.

No avanzar a las siguientes etapas hasta completar y verificar la primera.

El objetivo final es obtener una plataforma funcional de relevamiento vecinal para Banda del Río Salí que permita transformar las inquietudes y propuestas de los ciudadanos en información organizada, medible y útil para el análisis de las necesidades del municipio.

## Preparación para despliegue (Etapa 6)

Antes de publicar la aplicación:

1. Usar PHP 8.2 o superior, MySQL y Node.js compatibles con las dependencias del proyecto.
2. Configurar las variables de entorno en el servidor; no copiar ni versionar el `.env` local. Generar una clave propia con `php artisan key:generate`.
3. Configurar `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con HTTPS, las credenciales de MySQL y un proveedor SMTP real. No dejar `MAIL_MAILER=log` si se necesitan correos de recuperación.
4. En HTTPS, habilitar `SESSION_SECURE_COOKIE=true`. Mantener el directorio `storage/app/private` fuera del acceso público y limitar sus permisos al usuario del proceso PHP.
5. Instalar dependencias y compilar assets con `composer install --no-dev --optimize-autoloader`, `npm ci` y `npm run build`.
6. Ejecutar `php artisan migrate --force` y `php artisan optimize`. Comprobar que `/up` responda correctamente y que las rutas administrativas requieran autenticación.
7. Configurar HTTPS en el proxy/servidor web, permisos de escritura para `storage` y `bootstrap/cache`, registros y copias de seguridad periódicas de la base de datos y de los adjuntos privados. Probar la restauración de esas copias.
8. Revisar el procedimiento de actualización y reversión antes de cada despliegue. No ejecutar seeds de prueba sobre datos de producción.

El mapa administrativo requiere autenticación. Las coordenadas se guardan con precisión reducida, se agrupan en el visor y nunca se agregan a estadísticas públicas. El mapa base carga mosaicos de OpenStreetMap desde el navegador y muestra su atribución.

## Estado actual del proyecto

El proyecto cuenta ya con estas etapas operativas:

- Portal público organizado en portada con ilustración, participación con categorías dinámicas y página de funcionamiento con pasos y privacidad.
- Formulario completo con modalidades, territorio, categorías, ubicación aproximada, archivos, datos personales opcionales y consentimiento.
- Separación de datos personales, problemáticas, propuestas y adjuntos.
- Base de datos migrada, catálogos iniciales y roles Administrador, Operador y Consulta.
- Panel administrativo para participantes, estados, observaciones internas e historial de cambios.
- Dashboard con filtros, indicadores, gráficos, mapa privado y exportaciones Excel/PDF.
- Usuario inicial configurable mediante variables de arranque.
- Entorno Docker local con MariaDB aislada y despliegue preparado para GitHub + Render + Layerbase.
- Códigos privados de seguimiento ciudadano y consulta pública sin exponer datos personales.
- Notificaciones internas persistentes y correo opcional al vecino cuando cambia el estado.

## Próximas funcionalidades

### Etapa 8: Notificaciones y seguimiento ciudadano

La funcionalidad está implementada en el código y probada localmente. Para darla por operativa en producción todavía falta configurar y comprobar un proveedor SMTP real.

- **Pendiente de configuración en Render:** definir las variables `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. No guardar credenciales SMTP en Git ni compartirlas en el chat.
- **Pendiente de validación en producción:** probar recuperación de contraseña y entrega de correos de nuevas participaciones y cambios de estado con el proveedor elegido.
- **Implementado:** el equipo administrador recibe notificaciones internas y, cuando hay un mailer configurado, correos por nuevas participaciones.
- **Implementado:** bandeja privada para consultar notificaciones, marcarlas individualmente o marcar todas como leídas.
- **Implementado:** preferencias para activar correos por estado y editar el asunto y el mensaje público desde el panel de administración. La configuración inicial conserva el envío para todos los estados.

Al configurar y validar SMTP en producción, se podrá considerar cerrada la Etapa 8. La siguiente etapa de desarrollo es:

- Etapa 9: detección manual de posibles duplicados, exportación XLSX nativa y mapa de calor agregado.
- Etapa 10: pruebas de piloto, accesibilidad móvil, dominio propio, monitoreo, respaldos y restauración.

## Demostración externa temporal desde Laragon

El `DocumentRoot` de Apache debe apuntar a `G:/proyectos/relevamiento-municipal/public`, nunca a la raíz del proyecto. El archivo `public/.htaccess` define `index.php` como índice, deshabilita el listado de directorios y envía las rutas de Laravel al front controller. En Laragon, comprobar que el VirtualHost tenga `AllowOverride All` y que `mod_rewrite` esté habilitado; luego reiniciar Apache.

Antes de compartir el sitio:

1. Compilar los recursos con `npm ci` y `npm run build`.
2. En `.env`, configurar `APP_ENV=production`, `APP_DEBUG=false` y `APP_URL` con el dominio público. No compartir ni copiar el `.env` a repositorios.
3. Usar una base de datos de demostración aislada, sin participaciones ni datos personales reales, y verificar que las cuentas administrativas tengan contraseñas seguras.
4. Para acceso desde Internet, además del firewall de Windows, configurar el reenvío del puerto en el router y confirmar que el proveedor permita conexiones entrantes (sin CGNAT). Usar HTTPS antes de permitir inicios de sesión o carga de datos; HTTP transmite credenciales sin cifrado.
5. Si solo se necesita una presentación temporal, preferir un túnel HTTPS autenticado y apagarlo al terminar, en lugar de dejar expuesto el servidor de desarrollo.

El puerto abierto en el firewall por sí solo no configura Apache, el router ni HTTPS. No usar `php artisan serve` ni la configuración de desarrollo como despliegue público permanente.

## Desarrollo local con Docker

El servicio local construye la misma imagen del `Dockerfile` que usa Render, pero conecta con una MariaDB 11.8 local en un volumen Docker independiente. No usa Layerbase ni modifica datos de producción.

1. Copiar `.env.docker.example` a `.env.docker`; cambiar las contraseñas locales y generar `APP_KEY` ejecutando `php artisan key:generate --show`. Pegar el valor generado en `.env.docker`. No compartirlo ni copiar credenciales de Layerbase.
2. Desde la raíz del proyecto, ejecutar `docker compose --env-file .env.docker up --build -d`.
3. Abrir `http://localhost:8080`. Revisar el arranque con `docker compose --env-file .env.docker logs -f app`.
4. Para detener los contenedores sin borrar la base local, ejecutar `docker compose --env-file .env.docker down`. La base queda guardada en un volumen Docker independiente. Definir el usuario y las contraseñas locales antes del primer arranque; cambiarlos luego en `.env.docker` no actualiza automáticamente las credenciales ya inicializadas en ese volumen.

La app escucha solo en `localhost:8080` y la base no publica un puerto en Windows; así no compite con Apache/MySQL de Laragon. Si se configura un Administrador local, usar credenciales diferentes a las de Render. No conectar el contenedor local a Layerbase para pruebas normales.

Laragon puede quedar instalado para otros proyectos, pero no es necesario para ejecutar esta aplicación. Para evitar confusiones, usar Docker para la app y su base local; GitHub transporta el código y Render vuelve a construir el mismo `Dockerfile` para producción.

## Preparación de despliegue en Render + Layerbase

El `.env` de Laragon permanece intacto y separado del `.env.docker` local. Render usa el mismo `Dockerfile` que Compose y `render.yaml`; la imagen instala PHP 8.3 con `pdo_mysql`, compila los assets de Vite, sirve únicamente desde `public` y escucha en el puerto asignado por Render. Render gestiona el HTTPS de la URL del servicio.

Para el primer despliegue:

1. Subir el código a un repositorio privado y confirmar que `.env` no esté incluido.
2. En Render, crear el servicio desde el Blueprint `render.yaml` y mantener estas variables: `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. El host, puerto y nombre de la base de Layerbase ya están precargados; agregar el usuario y contraseña vigentes en el panel. Esta aplicación lee `DB_URL` si se usa una URL completa, no `DATABASE_URL`; para evitar ambigüedades, no configurar `DATABASE_URL` y usar las variables separadas del Blueprint. La conexión usa el certificado de autoridades del contenedor y valida el certificado del servidor mediante `MYSQL_ATTR_SSL_CA` y `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT`.
3. Configurar `APP_URL` con la URL HTTPS asignada por Render. Generar una clave con `php artisan key:generate --show` y copiarla al campo `APP_KEY` de Render; el parámetro `--show` no modifica el `.env` local. No reutilizar la clave local.
4. Completar las variables `BOOTSTRAP_ADMIN_*` con el nombre, usuario, correo y contraseña segura. Definir `BOOTSTRAP_ADMIN_SUPERADMIN=true` para crear una cuenta global independiente: tendrá acceso al panel de organizaciones y rol operativo Consulta, pero no permisos de Administrador municipal. Por defecto es `false`. El inicio del servicio ejecuta las migraciones y carga los catálogos iniciales.
5. Si se usa un usuario bootstrap ya existente, volver a configurar temporalmente sus variables con el mismo usuario y establecer `BOOTSTRAP_ADMIN_SUPERADMIN=true`; el seeder lo marcará como Superusuario y lo pasará a rol Consulta, sin cambiar su contraseña. Para crear una cuenta global nueva, elegir un nombre de usuario y correo distintos. En un reinicio inicial, mantener estas variables hasta haber ejecutado y verificado el comando de la sección siguiente. El privilegio no se revoca al quitar la variable.
6. Desde la cuenta Superusuario, crear una organización para cada cliente y elegir su municipio; todas las localidades oficiales de ese municipio se habilitan automáticamente en el formulario público. El primer usuario creado para la organización es su Administrador; desde su panel podrá crear subusuarios Operador y Consulta, que quedan asignados al municipio de la organización. El Superusuario puede eliminar cuentas desde la ficha de la organización, pero no a sí mismo, al último Superusuario ni al último Administrador de una organización. Si el usuario que se quiere retirar es el único Administrador de una organización, primero debe crear otro Administrador desde el panel de esa organización.

### Reinicio inicial de producción

Para borrar una vez todas las organizaciones, cuentas, participaciones y registros dependientes sin perder el acceso al dominio de Render:

1. Hacer una copia de seguridad de la base de producción.
2. Configurar `BOOTSTRAP_ADMIN_NAME`, `BOOTSTRAP_ADMIN_USERNAME`, `BOOTSTRAP_ADMIN_EMAIL` y `BOOTSTRAP_ADMIN_PASSWORD` con los datos nuevos, y `BOOTSTRAP_ADMIN_SUPERADMIN=true`.
3. Desplegar la versión que incluye la migración `add_system_tenant_flag`.
4. Desde una shell del servicio de Render, ejecutar **una sola vez** `php artisan app:reset-tenant-environment --force`. El comando valida la cuenta Superusuario antes de borrar, mantiene `APP_URL` como dominio del tenant técnico oculto y conserva el catálogo oficial de municipios/localidades. No elimina ni modifica datos hasta que se ejecuta expresamente con `--force`.
5. Ingresar en `https://<dominio-render>/login` y comprobar el acceso a `/superadmin/organizaciones`. El tenant técnico mantiene activo el dominio, pero no aparece como organización administrable; el Superusuario tiene rol Consulta y no es administrador de una organización cliente.
6. Después de verificar el acceso, quitar las variables `BOOTSTRAP_ADMIN_*` de Render y crear desde el panel la organización de prueba, eligiendo su municipio.

El reinicio también elimina barrios y localidades no oficiales heredados de los datos anteriores; conserva el catálogo oficial de municipios y localidades de Tucumán.

El comando es intencionalmente de un solo uso: rechaza ejecutarse si ya existe un tenant técnico. No ejecutarlo antes de confirmar la copia de seguridad y las variables de la nueva cuenta.
7. Confirmar que `/up` responda correctamente y entrar con la cuenta inicial. El servicio no copia registros ni datos personales de la base local.

La migración `2026_12_18_000004_register_render_domain_for_default_tenant` registra y verifica `relevamiento-municipal.onrender.com`; confirmar que aparezca como `DONE` en los logs del despliegue.

Los seeders iniciales son repetibles y no reactivan categorías, localidades o barrios que un Administrador haya desactivado. No se ejecutan seeds de participaciones de prueba.

**Límites del plan gratuito:** Render puede suspender el servicio por inactividad y su sistema de archivos es efímero. Los adjuntos que la aplicación guarda localmente pueden perderse al reiniciar o desplegar; no usar la carga de archivos con datos reales hasta configurar almacenamiento persistente privado. El correo sigue usando el canal local de log hasta configurar SMTP, por lo que la recuperación de contraseña por correo no estará operativa.