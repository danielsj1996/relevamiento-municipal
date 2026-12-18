# Relevamiento Vecinal
## Hoja de ruta y planificación general del producto

**Nombre del proyecto:** Relevamiento Vecinal  
**Tipo de aplicación:** Plataforma web de participación ciudadana y relevamiento territorial.  
**Tecnología principal:** Laravel, PHP y MySQL/MariaDB.  
**Estado:** En desarrollo – transición hacia una arquitectura multi-tenant.

---

# 1. Descripción general

Relevamiento Vecinal es una plataforma web destinada a facilitar la recopilación, organización y análisis de problemas, necesidades, ideas y propuestas presentadas por los vecinos de diferentes localidades.

El objetivo es ofrecer una herramienta que pueda ser utilizada por:

- Candidatos a concejales.
- Delegados y representantes locales.
- Agrupaciones políticas.
- Municipios y comunas.
- Organizaciones e instituciones.
- Equipos de trabajo territorial.

La plataforma permitirá que los vecinos participen mediante formularios digitales, mientras que los responsables de cada organización podrán administrar, clasificar y analizar la información recibida.

El proyecto busca convertirse en un producto comercializable mediante licencias de uso, manteniendo el propietario del desarrollo la titularidad del código fuente y la propiedad intelectual.

## 1.1 Objetivo principal

Desarrollar una plataforma centralizada, adaptable y escalable que permita administrar múltiples organizaciones, cada una con su propia identidad visual, usuarios, localidades, barrios, participaciones y estadísticas.

## 1.2 Visión del producto

La aplicación debe permitir que una organización pueda contratar el servicio, configurar su espacio de participación y comenzar a recibir información de los vecinos sin necesitar una versión independiente del código fuente.

Se busca que el sistema sea:

- Modular.
- Escalable.
- Seguro.
- Personalizable.
- Adaptable a distintas localidades.
- Sencillo de utilizar.
- Fácil de mantener y actualizar.
- Preparado para incorporar nuevas funcionalidades.

---

# 2. Modelo de comercialización

El proyecto se desarrollará bajo un modelo de software como servicio (SaaS).

Esto significa que existirá una aplicación centralizada que atenderá a diferentes clientes u organizaciones.

Cada organización tendrá un espacio independiente dentro de la plataforma.

## 2.1 Propiedad intelectual

El código fuente permanecerá bajo control del desarrollador.

Los clientes contratarán una licencia de uso que podrá establecer:

- Duración del servicio.
- Funcionalidades disponibles.
- Cantidad de usuarios.
- Alcance territorial.
- Servicios de mantenimiento.
- Soporte técnico.
- Condiciones de renovación.

La licencia no implicará la transferencia del código fuente ni derechos de reventa o sublicenciamiento.

## 2.2 Organizaciones

Cada cliente será representado por una organización o tenant.

Ejemplos:

- Organización A: equipo de un candidato a concejal.
- Organización B: agrupación política.
- Organización C: municipio.
- Organización D: equipo de relevamiento territorial.

Los datos de cada organización deberán permanecer aislados.

---

# 3. Arquitectura multi-tenant

Una de las principales modificaciones pendientes consiste en adaptar la aplicación actual para soportar múltiples organizaciones.

Actualmente, la aplicación cuenta con una estructura orientada a una única instalación. Será necesario modificar la arquitectura para permitir que diferentes clientes compartan la misma aplicación sin compartir sus datos.

## 3.1 Entidades principales previstas

Se propone incorporar las siguientes tablas:

| Tabla | Descripción |
|---|---|
| tenants | Organizaciones registradas en la plataforma. |
| tenant_settings | Configuración e identidad visual de cada organización. |
| plans | Planes comerciales disponibles. |
| subscriptions | Licencias y vigencia de cada servicio. |
| tenant_domains | Dominios y subdominios asociados. |
| tenant_localidades | Localidades habilitadas para cada organización. |

También será necesario adaptar las tablas existentes.

Entre ellas:

- users
- localidades
- barrios
- categorias
- estados
- participaciones

Las entidades relacionadas con participaciones, archivos, historial, propuestas y problemáticas deberán respetar igualmente la pertenencia a cada organización.

La implementación definitiva deberá contemplar claves foráneas, restricciones e integridad referencial.

## 3.2 Identificación de la organización

La aplicación deberá poder identificar qué organización está utilizando el sistema.

Se podrá resolver mediante:

- Subdominios.
- Dominios personalizados.
- Identificadores internos de organización.

Ejemplos ilustrativos:

- `cliente-a.relevamientovecinal.com`
- `cliente-b.relevamientovecinal.com`
- `relevamientovecinal.com/organizacion-a`

La estrategia elegida es identificar organizaciones por subdominio, manteniendo el dominio raíz como acceso de la organización inicial. Los dominios propios personalizados podrán agregarse posteriormente como alias verificados.

En Render, los subdominios requieren un dominio propio, una entrada DNS comodín y un certificado TLS comodín; el dominio raíz también debe apuntar al servicio. Consultar la [documentación oficial de dominios personalizados de Render](https://render.com/docs/custom-domains#wildcard-domains).

En desarrollo local, `localhost` resolverá al tenant inicial. Los hosts no registrados o con dominio aún no verificado deberán rechazarse.

### Decisiones confirmadas para la transición

- Conservar MySQL/MariaDB; no migrar el motor de base de datos en esta transición.
- Resolver el tenant a partir de un dominio verificado.
- Mantener un catálogo geográfico compartido y habilitar localidades por organización mediante `tenant_localidades`.
- Mantener la organización actual como tenant inicial, preservando sus registros.
- No habilitar una segunda organización hasta incorporar `tenant_id` en las entidades de negocio, aplicar aislamiento en consultas y validar pruebas de acceso cruzado.

## 3.3 Aislamiento de datos

Cada consulta deberá respetar el tenant correspondiente.

No deberá ser posible acceder a información de otra organización modificando manualmente identificadores, parámetros, rutas o solicitudes HTTP.

El aislamiento deberá aplicarse a:

- Participaciones.
- Usuarios.
- Localidades habilitadas.
- Barrios.
- Categorías.
- Problemáticas.
- Propuestas.
- Archivos.
- Reportes.
- Exportaciones.
- Historiales.

Se deberán desarrollar pruebas automatizadas específicas para detectar accesos cruzados entre organizaciones.

---

# 4. Administración de la plataforma

Se incorporará un panel central de administración para el propietario del producto.

## 4.1 Superadministrador

El superadministrador tendrá facultades para:

- Crear organizaciones.
- Editar organizaciones.
- Suspender y habilitar servicios.
- Administrar planes.
- Gestionar licencias.
- Configurar dominios.
- Consultar estados de funcionamiento.
- Establecer límites de uso.
- Administrar configuraciones generales.
- Supervisar el estado de la infraestructura.

El acceso a información personal de los vecinos deberá limitarse a lo estrictamente necesario para operar y brindar soporte.

## 4.2 Administrador de organización

Cada cliente tendrá su propio administrador.

Podrá:

- Administrar usuarios de su organización.
- Gestionar localidades habilitadas.
- Configurar barrios.
- Administrar categorías.
- Consultar participaciones.
- Gestionar propuestas y problemáticas.
- Consultar estadísticas.
- Generar informes.
- Personalizar el portal público.

## 4.3 Operadores y usuarios de consulta

Se mantendrán roles diferenciados.

**Operador:**
- Consultar participaciones.
- Actualizar estados.
- Clasificar registros.
- Gestionar tareas autorizadas.

**Consulta:**
- Acceder a información y reportes permitidos.
- Consultar estadísticas.
- No modificar información administrativa.

Los permisos deberán ser configurables y estar limitados a la organización correspondiente.

---

# 5. Catálogo geográfico de Tucumán

Se desarrollará un catálogo geográfico reutilizable, comenzando por la provincia de Tucumán.

El objetivo es evitar que cada cliente tenga que cargar manualmente todas las localidades y barrios que necesita.

## 5.1 Jerarquía geográfica

La estructura prevista será:

1. Provincia.
2. Departamento.
3. Municipio o comuna rural, cuando corresponda.
4. Localidad.
5. Barrio.

Se deberá distinguir entre divisiones administrativas y localidades geográficas, ya que no representan necesariamente lo mismo.

## 5.2 Catálogo compartido

Se buscará recopilar información de fuentes oficiales y confiables.

El catálogo deberá incluir:

- Nombre de la provincia.
- Departamentos.
- Localidades.
- Municipios y comunas rurales.
- Barrios disponibles.
- Identificadores.
- Fuente de información.
- Fecha de actualización.

Los datos deberán poder actualizarse sin afectar las participaciones existentes.

## 5.3 Personalización territorial

Cada organización podrá seleccionar qué localidades y barrios desea habilitar.

También podrá incorporar barrios o denominaciones locales que todavía no estén incluidos en el catálogo.

Se recomienda mantener un catálogo geográfico común y permitir extensiones controladas por organización.

No se deberá asumir que todos los barrios tienen una denominación oficial única.

## 5.4 Objetivo de cobertura

La primera etapa geográfica estará enfocada en Tucumán.

Posteriormente, la estructura deberá permitir incorporar otras provincias argentinas sin modificar la arquitectura principal.

---

# 6. Personalización e identidad visual

Cada organización tendrá la posibilidad de adaptar la apariencia de su espacio.

Se deberán poder configurar:

- Nombre público.
- Nombre institucional.
- Logotipo.
- Colores principales.
- Colores secundarios.
- Imagen de portada.
- Texto de bienvenida.
- Información de contacto.
- Descripción del relevamiento.
- Localidades habilitadas.
- Categorías disponibles.

La personalización deberá gestionarse desde la base de datos y aplicarse dinámicamente.

No se deberán desarrollar versiones independientes del frontend para cada cliente.

---

# 7. Funcionalidades de la plataforma

La aplicación ya cuenta con una base funcional que incluye portal público, formularios, participaciones, propuestas, problemáticas, localidades, barrios, usuarios, roles, seguimiento, archivos, reportes y herramientas administrativas.

Las siguientes mejoras deberán integrarse progresivamente.

## 7.1 Participación ciudadana

- Formularios adaptables.
- Registro de problemáticas.
- Registro de propuestas.
- Selección de localidad y barrio.
- Clasificación por categorías.
- Adjuntos y fotografías.
- Confirmación de envío.
- Código de seguimiento.
- Protección contra spam.
- Validación de datos.

## 7.2 Gestión de problemáticas

Se buscará incorporar:

- Clasificación por categoría.
- Nivel de urgencia.
- Impacto territorial.
- Cantidad de reportes relacionados.
- Estado de resolución.
- Historial de modificaciones.
- Ubicación geográfica.

## 7.3 Gestión de propuestas

Se deberá permitir:

- Registrar propuestas.
- Clasificarlas por temática.
- Relacionarlas con localidades y barrios.
- Identificar propuestas similares.
- Establecer prioridades.
- Consultar estadísticas.

## 7.4 Seguimiento

Se mantendrá el sistema de seguimiento mediante código.

Se buscará incorporar:

- Consulta del estado.
- Historial de cambios.
- Notificaciones.
- Información pública autorizada.
- Protección de datos personales.

## 7.5 Mapa territorial

Se buscará mejorar el mapa administrativo existente.

Funcionalidades previstas:

- Ubicación de problemáticas.
- Distribución de propuestas.
- Filtros por localidad.
- Filtros por barrio.
- Filtros por categoría.
- Visualización de concentraciones.
- Mapa de calor.
- Estadísticas territoriales.

## 7.6 Estadísticas e informes

Se deberán desarrollar herramientas para analizar la información recopilada.

Indicadores posibles:

- Cantidad total de participaciones.
- Participaciones por localidad.
- Participaciones por barrio.
- Problemáticas más frecuentes.
- Categorías con mayor actividad.
- Propuestas recibidas.
- Evolución temporal.
- Estados de resolución.

Se deberán incorporar exportaciones a PDF y Excel, utilizando formatos adecuados y respetando los permisos de cada organización.

---

# 8. Seguridad, privacidad y protección de datos

La seguridad deberá formar parte del diseño desde las primeras etapas.

Se deberán implementar:

- Autenticación segura.
- Autorización por roles y permisos.
- Aislamiento multi-tenant.
- Validación de solicitudes.
- Protección CSRF.
- Protección contra ataques comunes.
- Limitación de solicitudes.
- Validación de archivos.
- Registro de actividades administrativas.
- Gestión de sesiones.
- Backups y recuperación.

## 8.1 Protección de información personal

La plataforma puede recibir información personal de los vecinos.

Por ello, se deberá:

- Solicitar únicamente los datos necesarios.
- Informar la finalidad del relevamiento.
- Establecer políticas de privacidad.
- Definir períodos de conservación.
- Controlar quién puede acceder a los registros.
- Permitir la eliminación o exportación según las políticas aplicables.
- Evitar recopilar preferencias o afiliaciones políticas innecesarias.

Se deberá revisar el cumplimiento de la Ley 25.326 de Protección de Datos Personales y las condiciones aplicables a transferencias internacionales de datos.

## 8.2 Archivos adjuntos

Los documentos y fotografías deberán almacenarse en un servicio persistente.

Se propone evaluar Cloudflare R2.

Los archivos sensibles deberán ser privados y su descarga deberá requerir autorización desde Laravel.

Se deberán validar:

- Extensión.
- Tipo MIME real.
- Tamaño.
- Permisos.
- Nombre de archivo.
- Acceso por organización.

También se recomienda eliminar metadatos EXIF que puedan contener información de ubicación.

Los archivos no deberán depender del almacenamiento local temporal de Render.

---

# 9. Infraestructura y despliegue

La infraestructura actual utiliza:

| Servicio | Responsabilidad |
|---|---|
| GitHub | Repositorio y control de versiones. |
| Render | Alojamiento de la aplicación web Laravel. |
| Layerbase | Base de datos MySQL administrada para la instalación actual. |

Se evaluará incorporar:

| Servicio | Responsabilidad |
|---|---|
| Cloudflare R2 | Almacenamiento persistente de fotografías y documentos. |
| Dominio propio | Acceso profesional a la plataforma. |
| Servicio SMTP | Envío de notificaciones por correo. |

## 9.1 Entornos

Se deberán mantener entornos separados:

**Desarrollo:**
- Pruebas locales.
- Cambios de código.
- Migraciones.
- Pruebas automatizadas.

**Producción:**
- Aplicación publicada.
- Base de datos de clientes.
- Almacenamiento persistente.
- Configuración segura.
- Backups.

Los cambios deberán pasar por pruebas antes de publicarse.

## 9.2 Backups

Se deberá implementar una estrategia de recuperación que contemple:

- Copias de seguridad de MySQL.
- Exportaciones periódicas independientes.
- Respaldo de archivos adjuntos.
- Pruebas de restauración.
- Retención definida.
- Control de acceso a las copias.

No se deberá considerar que disponer de un backup automático garantiza por sí solo una recuperación exitosa.

---

# 10. Diseño y experiencia de usuario

La plataforma deberá tener una interfaz moderna, profesional y adaptable.

Se deberán contemplar:

- Diseño responsive.
- Compatibilidad móvil.
- Navegación sencilla.
- Formularios claros.
- Mensajes comprensibles.
- Indicadores visuales.
- Tablas con filtros.
- Gráficos.
- Accesibilidad.
- Buen contraste.
- Estados de carga.
- Mensajes de error y confirmación.

Se buscará mantener una identidad visual consistente en toda la plataforma, permitiendo personalizaciones sin perder coherencia de diseño.

La experiencia deberá ser sencilla tanto para vecinos como para administradores.

---

# 11. Plan de implementación

El desarrollo se organizará por etapas.

## Etapa 1. Análisis y respaldo

- Revisar estructura actual.
- Identificar funcionalidades implementadas.
- Revisar modelos y relaciones.
- Revisar migraciones.
- Revisar rutas y controladores.
- Identificar dependencias.
- Respaldar base de datos.
- Crear una rama de desarrollo independiente.

## Etapa 2. Catálogo geográfico

- Conseguir fuentes oficiales.
- Crear estructura geográfica.
- Incorporar departamentos.
- Incorporar localidades.
- Incorporar barrios disponibles.
- Permitir correcciones.
- Permitir extensiones territoriales.

## Etapa 3. Arquitectura multi-tenant

- Crear organizaciones.
- Crear configuraciones.
- Crear relaciones entre organizaciones y usuarios.
- Incorporar tenant_id en las entidades correspondientes.
- Implementar middleware.
- Implementar aislamiento.
- Desarrollar pruebas de acceso cruzado.

**Avance al 15/12/2026:** se implementó el tenant inicial, la resolución por dominio, la asignación del tenant actual a usuarios y datos de negocio, y el aislamiento de modelos y relaciones mediante scopes y restricciones de integridad. El catálogo geográfico sigue siendo compartido, con localidades habilitadas por tenant. La migración se aplicó y verificó en Docker local.

**Pendiente antes de considerar completa esta etapa:** gestión administrativa de organizaciones y localidades habilitadas, revisar tareas en cola y almacenamiento de archivos con contexto de tenant, y ampliar las pruebas de permisos y acceso cruzado. No habilitar un segundo tenant hasta completar esas tareas.

## Etapa 4. Migración de datos actuales

- Crear el primer tenant.
- Asociar usuarios existentes.
- Asociar localidades.
- Asociar participaciones.
- Asociar categorías y estados.
- Verificar integridad.
- Comprobar que no se pierda información.

## Etapa 5. Panel superadministrador

- Gestión de organizaciones.
- Gestión de planes.
- Gestión de licencias.
- Gestión de dominios.
- Estados de servicio.
- Configuración general.

## Etapa 6. Personalización

- Logo.
- Colores.
- Portada.
- Nombre.
- Textos.
- Datos institucionales.
- Configuración territorial.

## Etapa 7. Mejoras funcionales

- Participaciones.
- Problemáticas.
- Propuestas.
- Seguimiento.
- Notificaciones.
- Mapas.
- Estadísticas.
- Exportaciones.

## Etapa 8. Infraestructura y seguridad

- Almacenamiento persistente.
- Configuración SMTP.
- Backups.
- Dominio.
- HTTPS.
- Seguridad de archivos.
- Revisión de privacidad.

## Etapa 9. Pruebas integrales

- Pruebas de funcionalidades.
- Pruebas de permisos.
- Pruebas multi-tenant.
- Pruebas de rendimiento.
- Pruebas de restauración.
- Pruebas de experiencia de usuario.

## Etapa 10. Lanzamiento comercial

- Preparar planes.
- Definir licencias.
- Preparar documentación.
- Establecer soporte.
- Configurar dominio.
- Incorporar primeros clientes.

---

# 12. Criterios de calidad

El producto deberá cumplir progresivamente con los siguientes objetivos:

1. Una organización no podrá consultar datos de otra.
2. Cada cliente podrá personalizar su espacio sin modificar el código.
3. Las localidades y barrios podrán reutilizarse.
4. Los administradores tendrán permisos limitados a su organización.
5. Los archivos permanecerán disponibles después de despliegues.
6. Los cambios deberán poder recuperarse mediante backups.
7. Las estadísticas deberán respetar el aislamiento de datos.
8. La aplicación deberá funcionar correctamente en dispositivos móviles.
9. Las actualizaciones no deberán interrumpir innecesariamente el servicio.
10. Las funcionalidades críticas deberán contar con pruebas automatizadas.

---

# 13. Decisiones técnicas y criterios de desarrollo

- Mantener Laravel como framework principal.
- Mantener MySQL/MariaDB como motor de base de datos mientras se desarrolla la transición multi-tenant.
- No cambiar de motor ni migrar datos de producción como parte de la implementación multi-tenant sin un plan de migración, respaldo y restauración probado.
- Mantener una aplicación centralizada.
- Implementar multi-tenancy con aislamiento estricto.
- Evitar duplicar el código para cada cliente.
- Utilizar migraciones para modificar la estructura de la base de datos.
- Mantener Git como sistema de control de versiones.
- Separar desarrollo y producción.
- Evitar almacenar secretos en el repositorio.
- Mantener documentación técnica actualizada.
- Priorizar seguridad e integridad de datos.
- No implementar pagos automáticos hasta estabilizar el modelo multi-tenant.
- No eliminar ni modificar datos existentes sin respaldos y pruebas previas.

---

# 14. Estado y alcance del documento

Este documento representa la hoja de ruta y visión técnica del producto.

No implica que todas las funcionalidades enumeradas estén actualmente implementadas.

Cada etapa deberá analizarse, diseñarse, desarrollarse y probarse antes de considerarse finalizada.

La Etapa 8 del plan anterior está implementada en código; resta configurar y probar credenciales SMTP en producción. La Etapa 3 multi-tenant está en desarrollo: el tenant inicial y el aislamiento base ya están implementados y migrados en Docker local; la suite automatizada cubre aislamiento de modelos, localidades, autenticación, envíos y restricciones entre tenants. La migración de datos aún no se ha aplicado en producción. No habilitar otros tenants hasta completar la gestión administrativa y revisar los flujos de archivos y tareas en cola.

Las funcionalidades existentes deberán conservarse siempre que sea posible, mejorándolas de manera progresiva.

**Objetivo final:** convertir Relevamiento Vecinal en una plataforma profesional de participación ciudadana, adaptable a distintas organizaciones y localidades, comercializable mediante licencias de uso y preparada para crecer a nivel provincial y nacional.
