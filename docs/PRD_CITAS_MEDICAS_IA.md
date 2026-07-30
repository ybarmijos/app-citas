# PRD - Plataforma de citas médicas con asistente de orientación por IA

**Estado:** Borrador para revisión  
**Versión:** 1.1  
**Producto:** Plataforma web de gestión de citas médicas  
**Base técnica confirmada:** Laravel 12 + Inertia.js + Vue 3 + Nuxt UI. **Stack objetivo por incorporar:** PostgreSQL y `spatie/laravel-permission`.

> **Decisión principal:** construir un monolito modular cuyo backend replique el patrón MVC del bounded context `Cliente`: controladores en `Application/Controllers`, modelos Eloquent, Form Requests, Resources y migraciones en `Infrastructure`, rutas propias `api.php` y `web.php`, y vistas Vue/Inertia. Nuxt UI se utilizará como biblioteca de componentes para Vue; la aplicación **no utiliza el framework Nuxt**. El asistente con IA orientará al paciente hacia una especialidad mediante una entrevista adaptativa, pero no diagnosticará, prescribirá ni sustituirá la evaluación de un profesional de salud.

## 1. Resumen ejecutivo

La plataforma permitirá administrar usuarios y permisos, pacientes, médicos, especialidades, disponibilidad, citas, historial clínico, notificaciones y auditoría. Antes de agendar, un paciente podrá conversar con un asistente que recopila síntomas de forma progresiva y solicita a Groq una especialidad con una explicación comprensible. La interfaz mantendrá una advertencia general para buscar atención inmediata ante síntomas graves, sin convertirla en una orientación local. La recomendación tendrá continuidad directa hacia la búsqueda de horarios y la reserva.

La integración inicial usará Groq mediante una abstracción independiente del proveedor. El modelo será configurable para responder a cambios de disponibilidad o deprecaciones. Por defecto, no se enviarán identificadores directos ni más información clínica que la estrictamente necesaria.

## 2. Problema y oportunidad

### 2.1 Problema

- Los pacientes pueden no saber qué especialidad corresponde a sus síntomas.
- El agendamiento manual genera fricción, errores de disponibilidad y demoras.
- La información administrativa, clínica y de agenda necesita límites de acceso diferentes.
- Una sugerencia generada únicamente con un mensaje libre es ambigua, poco trazable y riesgosa.
- La base actual aporta una estructura MVC modular por bounded context; debe conservarse y reforzarse con autorización, transacciones y reglas de negocio centralizadas cuando la complejidad lo requiera.

### 2.2 Oportunidad

Un flujo unificado puede orientar al paciente, convertir esa orientación en una cita válida y ofrecer al personal médico y administrativo información operativa confiable, con permisos mínimos, trazabilidad y controles explícitos de seguridad clínica.

## 3. Visión del producto

Ser una plataforma segura y comprensible en la que cada actor pueda realizar únicamente las tareas necesarias para coordinar y atender citas, y en la que la IA reduzca la incertidumbre inicial del paciente sin presentarse como diagnóstico médico.

## 4. Objetivos y no objetivos

### 4.1 Objetivos

1. Reducir la fricción entre la identificación de una necesidad y la reserva de una cita.
2. Evitar conflictos de horario y mantener estados de cita consistentes.
3. Aplicar RBAC con `spatie/laravel-permission` y autorización por recurso.
4. Proteger el contenido clínico con mínimo privilegio y auditoría.
5. Ofrecer una entrevista de orientación explícita, adaptativa, trazable y clínicamente limitada.
6. Integrar Groq sin acoplar el dominio a un proveedor o modelo específico.
7. Mantener una arquitectura modular compatible con la base Laravel 12 + Inertia + Vue 3.

### 4.2 No objetivos

- Diagnosticar enfermedades, emitir pronósticos, prescribir medicamentos o recomendar dosis.
- Sustituir urgencias, triaje profesional o consulta médica.
- Automatizar decisiones clínicas definitivas.
- Procesar pagos, facturación, aseguradoras, telemedicina o recetas electrónicas en el MVP.
- Crear el **módulo de reportes**, que queda completamente fuera de alcance.
- Crear una aplicación Nuxt o migrar la interfaz al framework Nuxt.

## 5. Personas y necesidades

| Persona | Necesidad principal | Restricción clave |
|---|---|---|
| Paciente | Orientarse, consultar disponibilidad y gestionar sus citas | Solo accede a sus propios datos y a su historial permitido |
| Médico | Administrar disponibilidad, revisar agenda y documentar atención | Solo accede a pacientes vinculados por una relación asistencial válida |
| Recepcionista | Registrar pacientes y coordinar citas | No accede al contenido clínico salvo permiso excepcional y justificado |
| Administrador | Configurar usuarios, roles, especialidades y operación | Administrar el sistema no implica leer contenido clínico |
| Responsable de auditoría | Investigar eventos autorizados | Acceso de solo lectura, justificado y acotado; no es un rol clínico |

## 6. Alcance funcional

### 6.0 Fuente y trazabilidad del alcance original

El documento fuente `Proyecto_Citas_Medicas_con_IA.pdf` no forma parte del repositorio. Fue revisado desde la ruta adjunta `/Users/yoselyn/Downloads/Documentacion_Proyectos_IA_Completa/Proyecto_Citas_Medicas_con_IA.pdf`. La siguiente matriz permite verificar que sus requisitos RF01-RF15 quedan cubiertos o acotados explícitamente en este PRD.

| Requisito del PDF | Cobertura en este PRD | Observación |
|---|---|---|
| RF01 - Autenticación con roles | FR-AUTH-001 a FR-AUTH-003; FR-RBAC-001 a FR-RBAC-005; matriz de permisos | Spatie RBAC se complementa con Policies y alcance por recurso |
| RF02 - Registro de pacientes | FR-PAT-001 a FR-PAT-005 | Incluye duplicados, datos propios y consentimientos |
| RF03 - Registro de médicos | FR-DOC-001 y FR-DOC-002 | Incluye estado y asociación con especialidades |
| RF04 - Administración de especialidades | FR-SPE-001 a FR-SPE-003 | Conserva relaciones históricas al desactivar |
| RF05 - Configuración de horarios | FR-AVL-001 a FR-AVL-005 | Incluye recurrencia, excepciones y concurrencia |
| RF06 - Agendamiento de citas | FR-APT-001, FR-APT-002, FR-APT-005 y flujo 10.2 | La confirmación es explícita y atómica |
| RF07 - Cancelación y reprogramación | FR-APT-002, FR-APT-003 y flujo 10.4 | Aplica ventanas, motivos y trazabilidad |
| RF08 - Formulario IA | FR-AI-001 a FR-AI-008; flujo 10.1 | Se mejora como entrevista adaptativa por rondas |
| RF09 - Integración backend con Groq | FR-AI-009, FR-AI-012, FR-AI-015, FR-AI-018; sección 15 | Integración aislada detrás de contrato interno |
| RF10 - Orientación sin diagnóstico | FR-AI-010, FR-AI-013 y BR-009 | Tampoco prescribe ni sustituye atención profesional |
| RF11 - Persistencia de la orientación | FR-APT-004, FR-AI-016 y sección 11 | Persiste resultado y trazabilidad minimizados, no la conversación completa por defecto |
| RF12 - Médicos disponibles según sugerencia | FR-AI-014 y flujo 10.1 | Solo después de validar especialidad activa y disponibilidad real |
| RF13 - Registro de historial clínico | FR-CHR-001 a FR-CHR-006 | Incluye cierre inmutable y adendas |
| RF14 - Aislamiento de información del paciente | FR-RBAC-003, FR-CHR-002, FR-CHR-005; secciones 6.2 y 13 | El administrador no obtiene acceso clínico implícito |
| RF15 - Modo simulado | FR-AI-015, FR-AI-020 y sección 15.4 | Reemplazado por la política Groq-only; no existe fallback sintético en ningún ambiente |

### 6.1 Módulos incluidos

1. Autenticación, usuarios y RBAC.
2. Pacientes.
3. Médicos.
4. Especialidades.
5. Disponibilidad y horarios.
6. Citas.
7. Historial clínico.
8. Notificaciones.
9. Auditoría.
10. Asistente de orientación por IA con Groq.

### 6.2 Matriz base de permisos

La tabla define el comportamiento predeterminado. Las autorizaciones finales deberán combinar permisos de Spatie, políticas de Laravel, propiedad del recurso y relación asistencial.

| Capacidad | Paciente | Médico | Recepcionista | Administrador | Auditor autorizado |
|---|---:|---:|---:|---:|---:|
| Gestionar usuarios, roles y permisos | No | No | No | Sí | No |
| Ver/editar perfil propio | Sí | Sí | Sí | Sí | Sí |
| Crear/actualizar datos administrativos de pacientes | Propios | Limitado | Sí | Sí | Solo lectura autorizada |
| Gestionar médicos y especialidades | No | Perfil propio limitado | No | Sí | Solo lectura autorizada |
| Gestionar disponibilidad | No | Propia | Consulta | Sí | Solo lectura autorizada |
| Crear/reprogramar/cancelar citas | Propias | Limitado por reglas | Sí | Sí | No |
| Consultar agenda | Propia | Propia | Operativa | Global operativa | Solo lectura autorizada |
| Leer contenido clínico | Propio permitido | Relación asistencial | No por defecto | **No por defecto** | Solo bajo permiso y propósito aprobado |
| Crear notas clínicas | No | En citas propias atendidas | No | No | No |
| Usar asistente IA | Sí | No en MVP | Asistencia al paciente, sin suplantarlo | Configuración, no conversación clínica | No |
| Consultar eventos de auditoría | No | No | No | Metadatos operativos autorizados | Sí |

> Los permisos personalizados no podrán ampliar acceso clínico sin una política explícita. El administrador técnico no hereda acceso al historial clínico por el solo hecho de administrar la plataforma.

## 7. Requisitos funcionales

### 7.1 Autenticación, usuarios y RBAC

- **FR-AUTH-001:** el sistema permitirá iniciar y cerrar sesión mediante el mecanismo de autenticación de Laravel compatible con Inertia.
- **FR-AUTH-002:** permitirá recuperación segura de contraseña y verificación de correo cuando se active esta política.
- **FR-AUTH-003:** bloqueará o limitará intentos repetidos de autenticación.
- **FR-RBAC-001:** integrará `spatie/laravel-permission` para roles y permisos.
- **FR-RBAC-002:** administrará asignaciones de roles sin depender de nombres de rol codificados en controladores.
- **FR-RBAC-003:** aplicará Policies/Gates para validar propiedad, relación asistencial y estado del recurso además del permiso general.
- **FR-RBAC-004:** registrará en auditoría todo cambio de roles, permisos y estado de usuarios.
- **FR-RBAC-005:** impedirá que el último administrador operativo pierda accidentalmente su capacidad de administración.

### 7.2 Pacientes

- **FR-PAT-001:** permitirá crear y mantener un perfil administrativo del paciente.
- **FR-PAT-002:** evitará duplicados mediante reglas configurables sobre identificadores normalizados, sin exponerlos en búsquedas abiertas.
- **FR-PAT-003:** el paciente solo podrá consultar y modificar los campos propios habilitados.
- **FR-PAT-004:** cambios sensibles conservarán autor, fecha y valores relevantes conforme a la política de auditoría.
- **FR-PAT-005:** permitirá registrar preferencias de contacto y consentimientos versionados.

### 7.3 Médicos y especialidades

- **FR-DOC-001:** administrará perfiles médicos, estado activo, identificador profesional y especialidades asociadas.
- **FR-DOC-002:** un médico podrá tener una o varias especialidades, con una principal si la operación lo requiere.
- **FR-SPE-001:** administrará catálogo de especialidades activas, descripción pública, criterios de orientación y duración predeterminada.
- **FR-SPE-002:** una especialidad desactivada no aceptará nuevas reservas, pero conservará relaciones históricas.
- **FR-SPE-003:** el catálogo tendrá sinónimos no diagnósticos para mapear la salida de IA a entidades internas.

### 7.4 Disponibilidad y horarios

- **FR-AVL-001:** médicos o administradores autorizados definirán horarios recurrentes por día, zona horaria y rango de vigencia.
- **FR-AVL-002:** se registrarán excepciones: ausencias, bloqueos, feriados y aperturas extraordinarias.
- **FR-AVL-003:** los espacios disponibles se calcularán usando duración, margen entre citas, excepciones y citas existentes.
- **FR-AVL-004:** la operación de reserva será atómica y evitará doble asignación ante solicitudes concurrentes.
- **FR-AVL-005:** los cambios de disponibilidad no alterarán silenciosamente citas confirmadas; generarán una incidencia operativa.

### 7.5 Citas

- **FR-APT-001:** el paciente o personal autorizado podrá buscar espacios por especialidad, médico y fecha.
- **FR-APT-002:** podrá crear, confirmar, reprogramar y cancelar citas según reglas configurables.
- **FR-APT-003:** cada transición guardará actor, fecha, estado anterior, estado nuevo y motivo cuando corresponda.
- **FR-APT-004:** una cita originada en IA conservará la especialidad sugerida, confianza orientativa, resumen minimizado y versión de la recomendación.
- **FR-APT-005:** la reserva desde IA requerirá confirmación explícita del paciente; nunca será automática.
- **FR-APT-006:** el paciente podrá elegir otra especialidad y el sistema registrará la divergencia sin impedir la reserva.
- **FR-APT-007:** los motivos de consulta visibles para operación serán breves y minimizados; no reemplazarán la nota clínica.

### 7.6 Historial clínico

- **FR-CHR-001:** el médico documentará la atención únicamente para citas bajo su responsabilidad y en estados permitidos.
- **FR-CHR-002:** el contenido clínico estará separado lógica y autorizativamente de los datos administrativos.
- **FR-CHR-003:** las notas finalizadas serán inmutables; las correcciones se realizarán mediante adendas trazables.
- **FR-CHR-004:** el paciente accederá solo a la información definida por la política clínica y normativa pendiente.
- **FR-CHR-005:** toda lectura o modificación del contenido clínico generará un evento de auditoría.
- **FR-CHR-006:** no se almacenará la conversación completa de IA dentro del historial clínico de forma automática.

### 7.7 Notificaciones

- **FR-NTF-001:** notificará creación, confirmación, reprogramación y cancelación de citas.
- **FR-NTF-002:** enviará recordatorios configurables antes de la cita.
- **FR-NTF-003:** respetará preferencias de canal y registrará entrega, fallo y reintentos.
- **FR-NTF-004:** las notificaciones no incluirán síntomas ni contenido clínico sensible.
- **FR-NTF-005:** los envíos se ejecutarán en colas y no bloquearán la operación principal.

### 7.8 Auditoría

- **FR-AUD-001:** registrará autenticación relevante, cambios de permisos, acceso clínico, cambios de agenda, transiciones de cita y operaciones de IA.
- **FR-AUD-002:** cada evento incluirá actor, acción, recurso, fecha, resultado, origen técnico y correlación; evitará secretos y contenido clínico innecesario.
- **FR-AUD-003:** los eventos serán inmutables para usuarios ordinarios y tendrán retención configurable.
- **FR-AUD-004:** el acceso a auditoría será específico, limitado y también auditado.

### 7.9 Asistente de orientación por IA

- **FR-AI-001:** antes de iniciar, mostrará propósito, límites, tratamiento de datos y solicitará consentimiento explícito y versionado.
- **FR-AI-002:** solicitará el problema principal con lenguaje abierto y aclarará que no brinda diagnóstico ni prescripción.
- **FR-AI-003:** realizará una entrevista adaptativa por rondas; cada ronda tendrá pocas preguntas concretas y explicará por qué se solicita información sensible cuando sea necesario.
- **FR-AI-004:** cubrirá como mínimo inicio, duración, ubicación, intensidad, evolución, síntomas asociados y factores contextuales pertinentes, evitando preguntas irrelevantes.
- **FR-AI-005:** podrá preguntar edad por rango y antecedentes relevantes solo cuando afecten la orientación; no enviará nombre, correo, documento, teléfono, dirección ni identificadores internos a Groq.
- **FR-AI-006:** la interfaz mostrará permanentemente una advertencia aprobada para buscar atención inmediata ante síntomas graves. Esta advertencia no asignará especialidad, prioridad ni motivo y no constituirá una orientación generada.
- **FR-AI-007:** toda entrada válida, incluso si describe síntomas graves, seguirá el flujo Groq-exclusive. El sistema no sustituirá la respuesta del proveedor por una clasificación u orientación local.
- **FR-AI-008:** limitará número de rondas, longitud, tiempo y reintentos; si faltan datos, declarará incertidumbre en vez de inventar.
- **FR-AI-009:** pedirá al modelo una salida JSON estructurada y validará esquema, tipos, catálogo de especialidades y restricciones de seguridad médica antes de usarla.
- **FR-AI-010:** la salida incluirá al menos `recommended_specialty_code`, `reason_summary`, `confidence`, `missing_information`, `red_flag_candidates`, `urgency_level`, `disclaimer` y `conversation_complete`. Si una respuesta Groq válida indica `emergency`, el sistema mostrará la orientación de emergencia con la advertencia obligatoria y no continuará con agenda ordinaria.
- **FR-AI-011:** ningún candidato o dato de entrada activará por sí solo una orientación local; toda especialidad, prioridad y razón nueva procederá de una respuesta Groq validada.
- **FR-AI-012:** la especialidad sugerida deberá existir y estar activa; una salida desconocida, malformada o insegura será rechazada y no generará orientación.
- **FR-AI-013:** mostrará la sugerencia, razón, nivel de incertidumbre, límites y opciones para continuar, corregir respuestas o elegir otra especialidad.
- **FR-AI-014:** enlazará la sugerencia validada con disponibilidad real y prefiltrará la búsqueda de citas sin crear una reserva automática.
- **FR-AI-015:** Groq es el único proveedor de orientación. Si falta la clave, ocurre un timeout, se excede el límite de tasa, Groq responde con un error 5xx o devuelve una salida malformada o insegura, el sistema mostrará un error controlado de indisponibilidad y no generará especialidad, prioridad, razón ni orientación local. La advertencia general de emergencia permanecerá visible, pero no será un resultado de orientación.
- **FR-AI-016:** registrará consentimiento, versión de prompt, proveedor, modelo, esquema, plantillas seguras, tiempos, resultado validado, errores y correlación, sin guardar por defecto el texto clínico completo.
- **FR-AI-017:** permitirá revocar el consentimiento para usos futuros y aplicar la política definida de eliminación/retención.
- **FR-AI-018:** el modelo y los parámetros de Groq serán configurables; el dominio consumirá un contrato de orientación independiente del SDK, pero el runtime no seleccionará proveedores alternativos por configuración.
- **FR-AI-019:** aplicará controles contra prompt injection: instrucciones fijas separadas, entradas tratadas como datos, catálogo permitido y rechazo de acciones fuera de alcance.
- **FR-AI-020:** los valores históricos de simulación podrán conservarse únicamente para leer registros heredados; no habilitarán un proveedor, modo ni fallback simulado en el runtime.

## 8. Reglas de negocio

| ID | Regla |
|---|---|
| BR-001 | Ningún usuario accede a un recurso solo por estar autenticado; requiere permiso y alcance sobre el recurso. |
| BR-002 | Administrar usuarios no concede acceso al contenido clínico. |
| BR-003 | Una reserva exige paciente activo, médico activo, especialidad compatible y espacio disponible. |
| BR-004 | No pueden coexistir citas activas superpuestas para el mismo médico; la regla debe protegerse también en persistencia/transacción. |
| BR-005 | Reprogramar conserva trazabilidad y valida el nuevo espacio antes de liberar/confirmar el cambio. |
| BR-006 | Las ventanas de cancelación y reprogramación serán configurables por la organización. |
| BR-007 | Solo un médico con relación asistencial vigente puede crear una nota clínica de esa atención. |
| BR-008 | Una nota clínica finalizada no se sobrescribe; se corrige mediante adenda. |
| BR-009 | La IA solo orienta hacia especialidades del catálogo y no produce diagnósticos ni prescripciones. |
| BR-010 | Una respuesta Groq validada con prioridad de emergencia interrumpe el flujo de agenda ordinario. |
| BR-011 | Ninguna salida del modelo se presenta sin validación estructural y reglas de seguridad. |
| BR-012 | La decisión final de reservar y seleccionar especialidad pertenece al paciente o al personal autorizado. |
| BR-013 | Los datos enviados a un proveedor externo se minimizan y seudonimizan; no incluyen identificadores directos por defecto. |
| BR-014 | Los cambios de roles, permisos, acceso clínico y citas son auditables. |

## 9. Estados y transiciones

### 9.1 Cita

Estados propuestos: `pending`, `confirmed`, `checked_in`, `in_progress`, `completed`, `cancelled`, `no_show`.

| Desde | Hacia | Actor/regla principal |
|---|---|---|
| pending | confirmed | Sistema o personal autorizado tras validar reserva |
| pending | cancelled | Paciente o personal, con motivo según política |
| confirmed | checked_in | Recepción dentro de la ventana configurada |
| confirmed | cancelled | Según ventana y permisos |
| confirmed | no_show | Personal autorizado después del margen configurado |
| checked_in | in_progress | Médico responsable |
| in_progress | completed | Médico responsable; habilita cierre clínico |
| checked_in | cancelled | Solo excepción justificada y auditada |

La reprogramación se modelará como una operación trazable que mantiene historial; la decisión técnica entre nueva versión de la misma cita o cita sucesora se cerrará en diseño.

### 9.2 Nota clínica

`draft` -> `finalized` -> `amended`. Solo el autor autorizado edita el borrador; una nota finalizada se conserva y cualquier corrección crea una adenda.

### 9.3 Sesión de IA

`consent_pending` -> `collecting` -> `clarifying` -> `recommended` -> `appointment_handoff` -> `closed`.

Transiciones excepcionales: cualquier estado activo -> `red_flag_escalated`, `declined`, `expired` o `failed_safe`. `red_flag_escalated` no vuelve automáticamente al flujo ordinario.

## 10. Flujos principales

### 10.1 Orientación y reserva

1. El paciente inicia el asistente y revisa límites y privacidad.
2. Otorga consentimiento explícito.
3. Describe el problema principal.
4. La interfaz mantiene visible la advertencia general para síntomas graves sin clasificar la entrada.
5. El asistente pregunta por rondas y valida cada respuesta.
6. Groq devuelve JSON estructurado; el backend valida esquema, catálogo y restricciones de seguridad médica.
7. El paciente revisa la sugerencia y puede corregir, rechazar o aceptar.
8. El sistema consulta disponibilidad de la especialidad elegida.
9. El paciente selecciona un espacio y confirma la cita en una transacción atómica.
10. Se genera auditoría y se encola la notificación.

### 10.2 Reserva directa

1. El paciente selecciona especialidad o médico sin usar IA.
2. Consulta espacios disponibles.
3. Confirma datos mínimos y motivo breve.
4. El sistema valida concurrencia, crea la cita y notifica.

### 10.3 Atención y cierre clínico

1. Recepción registra llegada.
2. El médico inicia la atención.
3. Documenta una nota en borrador.
4. Finaliza la atención y la nota según reglas.
5. Correcciones posteriores se registran como adendas.

### 10.4 Reprogramación o cancelación

1. El actor solicita el cambio.
2. El sistema valida autorización, estado y ventana.
3. Para reprogramar, reserva el nuevo espacio de manera segura.
4. Registra transición, motivo y relación histórica.
5. Notifica a las partes afectadas.

## 11. Requisitos de datos

### 11.1 Entidades principales

- `User`, `Role`, `Permission`.
- `PatientProfile`, `PatientConsent`.
- `DoctorProfile`, `Specialty`, relación médico-especialidad.
- `AvailabilityRule`, `ScheduleException`.
- `Appointment`, `AppointmentStatusHistory`.
- `ClinicalRecord`, `ClinicalNote`, `ClinicalAddendum`.
- `NotificationDelivery`.
- `AuditEvent`.
- `AiSession`, `AiTurnMetadata`, `AiRecommendation`, `AiSafetyEvent`.

### 11.2 Principios de modelado

- PostgreSQL será la base de datos principal.
- Fechas se almacenarán en UTC y se mostrarán en la zona horaria configurada.
- Identificadores internos no se expondrán innecesariamente al cliente ni a proveedores externos.
- Los estados serán explícitos y sus transiciones estarán centralizadas.
- Los borrados de información clínica no serán cascadas accidentales; retención y eliminación dependerán de política aprobada.
- Los índices cubrirán agenda por médico/fecha/estado, búsqueda autorizada de pacientes y correlación de auditoría.
- Se evaluarán restricciones de exclusión de PostgreSQL o un mecanismo transaccional equivalente para evitar solapamientos.
- Los metadatos de IA separarán trazabilidad técnica de texto clínico; el texto íntegro no se persistirá por defecto.

### 11.3 Clasificación mínima

| Clase | Ejemplos | Tratamiento |
|---|---|---|
| Pública | Especialidades y descripciones | Lectura pública o autenticada según producto |
| Operativa | Horarios, estados, identificadores internos | Acceso por función y auditoría selectiva |
| Personal | Nombre, contacto, documento | Cifrado en tránsito, acceso mínimo, no enviar a IA |
| Clínica sensible | Síntomas, notas, antecedentes | Acceso clínico explícito, auditoría de lectura, minimización estricta |
| Secretos | API keys, credenciales | Gestor de secretos/configuración segura; nunca en logs o base funcional |

## 12. Requisitos no funcionales

- **NFR-PERF-001:** las vistas operativas y consultas de disponibilidad deberán responder dentro de objetivos SLO definidos antes de producción; objetivo inicial p95 <= 500 ms sin contar proveedores externos.
- **NFR-PERF-002:** una ronda de IA mostrará progreso y tendrá timeout explícito; objetivo inicial p95 <= 8 s, sujeto a medición del proveedor.
- **NFR-REL-001:** reserva, reprogramación y cancelación serán idempotentes cuando exista riesgo de reintentos.
- **NFR-REL-002:** notificaciones y llamadas externas usarán colas, reintentos acotados y manejo de mensajes fallidos.
- **NFR-REL-003:** la caída de Groq no impedirá la reserva directa.
- **NFR-SCL-001:** los módulos serán desplegables como monolito, con trabajadores de cola escalables por separado.
- **NFR-OBS-001:** logs estructurados, métricas, trazas y correlación cubrirán solicitudes, colas e integración IA sin filtrar datos sensibles.
- **NFR-ACC-001:** interfaz objetivo WCAG 2.2 AA, navegación por teclado, foco visible y mensajes no dependientes solo del color.
- **NFR-UX-001:** diseño responsive y lenguaje claro; las acciones clínicas o destructivas requerirán confirmación proporcional al riesgo.
- **NFR-MNT-001:** reglas de estados, permisos y seguridad de IA tendrán pruebas automatizadas y no se duplicarán en componentes Vue.
- **NFR-PORT-001:** el modelo de Groq será configurable detrás de un contrato interno; incorporar otro proveedor requerirá una decisión e implementación explícitas y no habilitará fallback automático.

## 13. Seguridad, privacidad y cumplimiento

### 13.1 Controles requeridos

- TLS en tránsito y cifrado administrado en reposo para bases, copias y secretos.
- Protección CSRF y sesiones seguras para el flujo Inertia; Sanctum podrá reservarse para clientes API cuando corresponda.
- Cookies `Secure`, `HttpOnly` y `SameSite` según despliegue.
- Validación de entrada en backend, salida escapada y CSP progresiva.
- Rate limiting por IP, usuario y operación para autenticación, búsquedas e IA.
- MFA al menos para administradores y roles con acceso clínico, sujeto a decisión de alcance.
- Secretos de Groq fuera del repositorio, rotables y separados por ambiente.
- Backups cifrados, pruebas de restauración y plan de respuesta a incidentes.
- Revisión periódica de permisos y principio de denegación por defecto.
- Logs sin tokens, prompts completos, identificadores personales ni notas clínicas.

### 13.2 Cumplimiento de Groq y datos de salud

**No debe asumirse que el uso gratuito de Groq es apto para datos de salud regulados.** Para datos PHI sujetos a HIPAA, el Business Associate Addendum (BAA) de Groq excluye los servicios gratuitos/no pagados y requiere el acuerdo aplicable. Antes de procesar información regulada se debe completar evaluación legal, contractual y de seguridad.

Por defecto, este PRD exige:

1. minimizar y anonimizar/seudonimizar el contenido antes de enviarlo;
2. no enviar nombre, correo, teléfono, documento, dirección, ID de paciente, ID de cita ni otros identificadores directos;
3. no usar servicios gratuitos con PHI regulada;
4. permitir desactivar completamente la integración externa;
5. documentar ubicación, retención, entrenamiento y tratamiento de datos del proveedor antes de producción;
6. permitir desactivar Groq sin afectar la reserva directa; cualquier proveedor o infraestructura futura requerirá aprobación e implementación explícitas.

La legislación y jurisdicción aplicables **no se presuponen** y deberán ser determinadas como decisión pendiente con asesoría competente.

## 14. Arquitectura objetivo: MVC modular basado en `Cliente`

### 14.1 Decisión arquitectónica

El backend utilizará el mismo patrón MVC modular verificado en `src/Cliente`. Cada módulo médico será un bounded context dentro de `src/`, con rutas y componentes propios, sin introducir una arquitectura hexagonal o DDD completa como requisito transversal.

El flujo MVC de referencia será:

1. `api.php` o `web.php` recibe la solicitud y aplica middleware.
2. Un controlador en `Application/Controllers` coordina la operación.
3. Un Form Request en `Infrastructure/Requests` valida entrada y autorización inicial.
4. Un modelo Eloquent en `Infrastructure/Models` representa y persiste los datos.
5. Un Resource en `Infrastructure/Resources` normaliza respuestas API.
6. Para páginas web, el controlador devuelve una vista Vue mediante Inertia; Nuxt UI resuelve exclusivamente la presentación visual.

Los CRUD simples podrán acceder a Eloquent desde el controlador, igual que `ClienteController`. Las operaciones con invariantes o efectos múltiples —reservar sin solapamientos, reprogramar, registrar atención, autorizar acceso clínico, consumir Groq o enviar notificaciones— deberán delegarse desde el controlador a una clase de servicio o acción. Esta excepción evita controladores excesivos sin abandonar MVC.

### 14.2 Bounded contexts sugeridos

- `Auth`: autenticación, usuarios, roles y permisos.
- `Paciente`: perfil administrativo y consentimientos.
- `Medico`: profesionales médicos.
- `Especialidad`: catálogo y asociaciones con médicos.
- `Horario`: disponibilidad recurrente, bloqueos y excepciones.
- `Cita`: agendamiento, estados, cancelaciones y reprogramaciones.
- `HistorialClinico`: notas, diagnósticos profesionales y adendas.
- `Notificacion`: plantillas, envíos y preferencias.
- `Auditoria`: eventos y consultas autorizadas.
- `OrientacionIA`: entrevista, seguridad, recomendación y traspaso a agenda.

### 14.3 Estructura estándar por bounded context

```text
src/<Contexto>/
├── Application/
│   └── Controllers/
│       ├── <Contexto>Controller.php
│       └── <Contexto>WebController.php
├── Domain/
│   └── Entities/                 # Opcional cuando exista comportamiento de dominio real
├── Infrastructure/
│   ├── Migrations/
│   ├── Models/
│   ├── Requests/
│   └── Resources/
├── api.php
└── web.php
```

| Elemento MVC | Implementación esperada |
|---|---|
| Model | Eloquent en `Infrastructure/Models`, relaciones, casts y persistencia PostgreSQL |
| View | Páginas Vue 3/Inertia en `resources/js/Pages`, construidas con Nuxt UI |
| Controller | Controladores API y web en `Application/Controllers` |
| Validación | Form Requests; Zod solo mejora la experiencia del cliente |
| Serialización | API Resources para contratos JSON consistentes |
| Rutas | Archivos `api.php` y `web.php` protegidos con autenticación, permisos y Policies |
| Lógica compleja | Servicios o Actions invocados por el controlador; no constituyen una arquitectura paralela |

`Domain/Entities` podrá mantenerse para respetar la estructura existente, pero no será obligatorio usar entidades, repositorios o mappers en CRUD simples. El patrón rector será MVC, no DDD ceremonial.

### 14.4 Integración frontend-backend

- Inertia será el límite principal para páginas autenticadas.
- Vue 3 manejará interacción local; las reglas de negocio permanecerán en backend.
- Nuxt UI aportará componentes visuales, sin introducir servidor, routing ni convenciones del framework Nuxt.
- Zod podrá validar experiencia del cliente, pero no sustituirá Form Requests ni reglas del backend.

## 15. Diseño de integración con Groq

### 15.1 Contrato interno

El servicio de orientación invocado por el controlador dependerá de una interfaz como `OrientationProvider`, no del SDK o endpoint de Groq. Groq será su única implementación normal. Las pruebas podrán aislar el límite HTTP con dobles de prueba, sin registrar ni habilitar otro proveedor en el runtime.

### 15.2 Pipeline seguro

1. Normalizar y minimizar entrada.
2. Construir prompt versionado con límites y catálogo permitido.
3. Solicitar Structured Outputs con esquema JSON.
4. Validar JSON localmente y rechazar cualquier salida malformada o insegura.
5. Mapear código de especialidad a entidad activa y aplicar la plantilla segura correspondiente.
6. Presentar el resultado Groq validado y registrar metadatos mínimos.

### 15.3 Esquema conceptual de salida

```json
{
  "conversation_complete": true,
  "recommended_specialty_code": "SPECIALTY_CODE",
  "reason_summary": "Explicación breve, no diagnóstica",
  "confidence": "low|medium|high",
  "urgency_level": "routine|soon|urgent|emergency",
  "missing_information": [],
  "red_flag_candidates": [],
  "disclaimer": "Orientación informativa; no es diagnóstico ni prescripción"
}
```

La enumeración exacta y sus efectos deberán ser aprobados por responsables clínicos. Si una salida Groq válida devuelve `emergency`, el sistema aplicará el flujo de atención inmediata y bloqueará la agenda ordinaria. Ninguna regla local generará una especialidad o prioridad alternativa.

### 15.4 Configuración y resiliencia

- Modelo de Groq, timeout, temperatura, límites, versión de prompt y esquema serán configuración por ambiente.
- El modelo no se fijará como supuesto permanente: las deprecaciones se monitorizarán y habrá una prueba de compatibilidad antes de cambiarlo.
- Se usarán circuit breaker o protección equivalente, reintentos con jitter solo cuando sean seguros y métricas de errores.
- No existe fallback simulado ni determinista en ningún ambiente. Ante clave ausente, timeout, límite de tasa, error 5xx o salida malformada o insegura, el sistema mostrará indisponibilidad controlada y no generará orientación. La advertencia estática para síntomas graves seguirá visible y recomendará buscar atención presencial inmediata, sin presentar especialidad, prioridad ni razón.

## 16. Experiencia de usuario

### 16.1 Principios

- Explicar antes de pedir datos.
- Una decisión principal por pantalla o paso.
- Mostrar progreso por rondas sin prometer exactitud clínica.
- Permitir revisar y corregir respuestas.
- Diferenciar visualmente orientación, alerta y confirmación de cita.
- Mantener una vía visible para reservar sin IA.

### 16.2 Pantallas mínimas

- Inicio de sesión y recuperación.
- Panel por rol.
- Gestión de usuarios y RBAC.
- Pacientes, médicos y especialidades.
- Calendario de disponibilidad y excepciones.
- Búsqueda y detalle de cita.
- Agenda médica.
- Historial clínico autorizado.
- Centro de notificaciones/preferencias.
- Consulta de auditoría autorizada.
- Consentimiento, entrevista, recomendación y traspaso a agenda de IA.

### 16.3 Mensajes críticos

- “Esta herramienta orienta sobre una especialidad. No realiza diagnósticos ni prescribe tratamientos.”
- Advertencia permanente: ante síntomas graves, buscar atención presencial inmediata mediante los recursos locales disponibles; este mensaje no es una orientación generada.
- Ante fallo: “No pudimos completar la orientación. Puede continuar con el agendamiento directo o intentarlo más tarde.”

## 17. Criterios de aceptación transversales

1. Un usuario sin permiso recibe denegación tanto en interfaz como en backend.
2. Un administrador sin permiso clínico no puede leer notas clínicas, incluso con acceso a gestión de usuarios.
3. Dos solicitudes concurrentes no pueden confirmar el mismo espacio.
4. Toda transición válida de cita produce historial y las inválidas son rechazadas.
5. Desactivar una especialidad impide nuevas reservas sin romper datos históricos.
6. Una nota finalizada no puede sobrescribirse; una corrección crea adenda.
7. Los eventos sensibles definidos quedan auditados y no contienen secretos.
8. Un fallo de notificación no revierte una cita confirmada y queda disponible para reintento.
9. El asistente exige consentimiento antes de recopilar síntomas.
10. No se envían identificadores directos a Groq en las pruebas de integración.
11. Una respuesta no JSON, incompleta, insegura o con especialidad inexistente se rechaza con indisponibilidad controlada y sin generar orientación.
12. La advertencia general para síntomas graves permanece visible sin generar una especialidad, prioridad o razón local.
13. La interfaz nunca presenta la sugerencia como diagnóstico o prescripción.
14. El paciente puede reservar directamente sin usar IA y puede rechazar la especialidad sugerida.
15. Las pruebas aíslan la comunicación con Groq mediante dobles del límite HTTP sin habilitar proveedores alternativos en el runtime.
16. El modelo de Groq puede cambiarse por configuración y superar pruebas de contrato.
17. Dada una respuesta previa que cambia el contexto clínico relevante, la siguiente ronda contiene preguntas derivadas de esa respuesta y no repite un cuestionario fijo; por ejemplo, una localización o duración distinta selecciona aclaraciones pertinentes diferentes.
18. Antes de recomendar, la entrevista cubre como mínimo pertinente problema principal, inicio/duración, localización, intensidad/evolución, síntomas asociados y contexto de riesgo; los campos no pertinentes pueden omitirse con una justificación trazable.
19. La entrevista se detiene cuando el conjunto mínimo pertinente está completo y el resultado supera el umbral de suficiencia aprobado, o al alcanzar el límite configurado de rondas/tiempo; no formula preguntas indefinidamente.
20. Si se alcanza el límite con información insuficiente o contradictoria, la salida declara incertidumbre, enumera la información faltante y ofrece selección manual o atención profesional; no inventa una especialidad con confianza artificial.
21. Si una respuesta Groq validada indica emergencia, se muestra atención inmediata y el flujo ordinario queda interrumpido.
22. Ninguna combinación de síntomas genera orientación local; sin una respuesta Groq válida se muestra únicamente indisponibilidad controlada y la advertencia general de seguridad.
23. En cualquier ambiente, un fallo de Groq nunca produce una recomendación sintética: se muestra indisponibilidad controlada y no se genera especialidad. Las pruebas confirman que no existe configuración capaz de habilitar simulación.

## 18. Métricas de éxito

### 18.1 Producto

- Porcentaje de sesiones de orientación que llegan a una selección de especialidad.
- Conversión de orientación a espacio seleccionado y a cita confirmada.
- Tasa de abandono por ronda y tiempo mediano hasta la reserva.
- Porcentaje de pacientes que cambian la especialidad sugerida.
- Tasa de reprogramación, cancelación y ausencia.

### 18.2 Calidad y seguridad

- Concordancia entre orientación y revisión clínica en un conjunto anonimizado y aprobado.
- Tasa de salida inválida, timeout, límite de tasa, indisponibilidad y error por modelo.
- Calidad de las respuestas Groq de emergencia sobre casos de prueba clínicamente revisados.
- Incidentes de acceso no autorizado y cobertura de auditoría.
- Colisiones de agenda confirmadas: objetivo cero.
- Identificadores directos enviados al proveedor externo: objetivo cero.

Las métricas de IA no se usarán para afirmar capacidad diagnóstica.

## 19. Estrategia de pruebas

### 19.1 Backend

- Unitarias para estados, transiciones, ventanas, validación de salida, plantillas seguras y minimización.
- Feature tests para autenticación, RBAC, Policies, propiedad y relación asistencial.
- Integración PostgreSQL para transacciones y prevención de solapamientos.
- Contratos para Structured Outputs y adaptadores de proveedor.
- Pruebas de colas, reintentos, idempotencia y auditoría.

### 19.2 Frontend

- Pruebas de componentes para formularios, estados y accesibilidad.
- Integración Inertia para navegación, errores de autorización y preservación de estado.
- E2E de reserva directa, orientación a agenda, cancelación y atención clínica.

### 19.3 IA y seguridad clínica

- Conjunto de casos sintéticos o debidamente anonimizados, aprobado por responsables clínicos.
- Casos normales, ambiguos, contradictorios, multilingües, adversariales y con banderas rojas.
- Pruebas de prompt injection, JSON malformado, especialidad inventada y fuga de datos.
- Golden tests por versión de prompt/esquema, sin asumir determinismo absoluto.
- Evaluación humana antes de promover un modelo o prompt.
- Simulacros de proveedor caído, rate limit, latencia y deprecación.

### 19.4 Operación

- Pruebas de carga sobre búsqueda y reserva concurrente.
- Restauración de backups y recuperación de colas.
- Revisión de permisos y prueba de respuesta a incidentes antes de producción.

## 20. Fases de entrega

### Fase 0 - Fundaciones

- Confirmar alcance, jurisdicción, políticas clínicas y modelo de amenazas.
- Configurar PostgreSQL, ambientes, secretos, colas, observabilidad y CI.
- Definir módulos, convenciones y estrategia de migración desde la base existente.

### Fase 1 - MVP operativo

- Autenticación, usuarios, Spatie RBAC y Policies.
- Pacientes, médicos y especialidades.
- Disponibilidad, citas, estados, historial de cambios y prevención de conflictos.
- Notificaciones básicas y auditoría de eventos críticos.
- Agenda y paneles esenciales con Inertia + Vue 3 + Nuxt UI.

### Fase 2 - Continuidad clínica

- Historial clínico, notas, adendas y auditoría de acceso.
- Preferencias de notificación y recordatorios.
- Endurecimiento de permisos y accesibilidad.

### Fase 3 - IA controlada

- Consentimiento, entrevista adaptativa y pruebas aisladas del límite HTTP de Groq.
- Advertencias de emergencia y criterios de aceptación de salidas revisados clínicamente.
- Adaptador Groq, JSON estructurado, minimización y trazabilidad.
- Continuidad hacia disponibilidad y reserva.
- Evaluación de seguridad, privacidad, calidad y contrato antes de producción.

### Fase 4 - Endurecimiento y lanzamiento

- Pruebas de concurrencia, carga, recuperación y seguridad.
- Métricas, alertas, runbooks y revisión de cumplimiento.
- Despliegue gradual con capacidad de desactivar IA sin afectar agenda.

## 21. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| La IA sugiere una especialidad inadecuada | Alto | Entrevista progresiva, catálogo cerrado, incertidumbre visible, evaluación humana y elección final del paciente |
| Una emergencia se trata como caso ordinario | Crítico | Validación estricta de la salida Groq, advertencia presencial permanente, pruebas específicas y monitoreo |
| Exposición de datos de salud al proveedor | Crítico | Minimización, no identificadores, consentimiento, revisión contractual y posibilidad de desactivar Groq sin impedir la reserva directa |
| Se interpreta orientación como diagnóstico | Alto | Límites repetidos, lenguaje no diagnóstico, UX y pruebas de contenido |
| Doble reserva por concurrencia | Alto | Transacciones, bloqueo/restricción en PostgreSQL e idempotencia |
| RBAC concede acceso excesivo | Alto | Denegación por defecto, Policies por recurso, separación administrativa/clínica y auditoría |
| Deprecación o cambio de modelo | Medio | Abstracción de proveedor, modelo configurable, monitoreo de deprecaciones y pruebas de contrato |
| Caída o límite de Groq | Medio | Indisponibilidad controlada sin orientación sintética, reserva directa, timeout y circuit breaker |
| Apartarse del MVC de `Cliente` fragmenta la base | Medio | Usar la estructura MVC estándar en todos los bounded contexts y añadir Services/Actions solo para lógica compleja |
| Regulación o retención indefinida | Alto | Decisión legal pendiente, políticas configurables y bloqueo de producción hasta aprobación |

## 22. Dependencias

- Laravel 12, PHP 8.2 o superior compatible y Eloquent.
- Inertia.js 2, Vue 3, Vite, Tailwind CSS y Nuxt UI como biblioteca.
- PostgreSQL en desarrollo compartido, pruebas de integración y producción.
- `spatie/laravel-permission` con versión compatible con Laravel 12.
- Laravel Queue y backend de colas por definir.
- Proveedor de correo y, si aplica, SMS por definir.
- Cuenta/API de Groq y evaluación contractual para el tipo de datos previsto.
- Revisión de advertencias y mensajes de seguridad por profesionales clínicos.
- Revisión legal y de privacidad según jurisdicción aplicable.

## 23. Decisiones pendientes

1. Países, jurisdicción y legislación de salud/privacidad aplicables.
2. Institución responsable del tratamiento y roles legales de las partes.
3. Política de retención, eliminación, portabilidad y acceso del paciente.
4. Contenido clínico visible para el paciente y tiempos de publicación.
5. Catálogo definitivo de especialidades y criterios de aceptación de salidas de emergencia aprobados.
6. Canales de emergencia y textos específicos por ubicación.
7. Ventanas de cancelación, reprogramación, llegada y ausencia.
8. Duración y márgenes por especialidad/médico.
9. Política de MFA y recuperación para roles privilegiados.
10. Backend de colas, proveedores de notificación y SLO definitivos.
11. Retención exacta de entradas, salidas y metadatos de IA.
12. Uso permitido de Groq según contrato, plan y evaluación de seguridad; si no es apto, la IA permanecerá desactivada hasta aprobar e implementar explícitamente otra infraestructura.
13. Modelo Groq inicial, límites presupuestarios y procedimiento de actualización por deprecación.
14. Alcance de API externa frente al flujo web Inertia.
15. Estrategia de migración o descarte de los módulos de ejemplo de la base actual.

### 23.1 Gates regulatorios y de salida a producción

Ninguna decisión regulatoria crítica se considerará cerrada por una conversación informal. Cada gate exige responsable nominal, evidencia versionada y aprobación auditable vinculada a la versión desplegada.

| Gate | Responsable de decisión | Evidencia mínima auditable | Criterio de aprobación / bloqueo |
|---|---|---|---|
| Jurisdicción y legislación aplicable | Responsable legal o asesor externo designado | Dictamen fechado que identifique jurisdicción, normativa, roles y obligaciones | **Aprobado:** alcance legal documentado y aceptado. **Bloqueado:** jurisdicción o deberes sin determinar |
| Base y alcance del tratamiento de datos clínicos | Responsable de privacidad/DPO o equivalente | Inventario de datos y flujos, finalidad, base aplicable, retención, derechos y responsables | **Aprobado:** cada dato y flujo tiene finalidad, base, retención y control. **Bloqueado:** uso o retención sin fundamento aprobado |
| Uso de Groq para el tipo de datos previsto | Legal + seguridad de la información | Plan/contrato vigente, evaluación del BAA cuando corresponda, términos aplicables, revisión de seguridad y diagrama de datos enviados | **Aprobado:** el servicio contratado permite el tratamiento previsto y los controles están verificados. **Bloqueado:** uso gratuito/no pagado con PHI bajo HIPAA, contrato insuficiente o evaluación incompleta |
| Minimización y ausencia de identificadores directos | Seguridad + privacidad | Pruebas automatizadas de redacción, muestra de payloads anonimizados y revisión de logs/trazas | **Aprobado:** cero identificadores directos en muestras y pruebas. **Bloqueado:** cualquier fuga o ruta sin cobertura |
| Salidas Groq de emergencia y mensajes de urgencia | Responsable clínico designado | Criterios versionados, casos de prueba, resultados de revisión y textos por ubicación | **Aprobado:** firma clínica y criterios aceptados. **Bloqueado:** salidas o mensajes sin validación clínica |
| Consentimiento informado de IA | Legal/privacidad + producto clínico | Texto versionado, UX revisada, registro de aceptación/revocación y prueba de bloqueo sin consentimiento | **Aprobado:** contenido y evidencia de consentimiento aceptados. **Bloqueado:** recopilación antes de consentimiento o texto no aprobado |
| Acceso al historial clínico | Responsable clínico + privacidad | Matriz RBAC/ABAC aprobada, pruebas negativas, auditoría de lectura y procedimiento de acceso excepcional | **Aprobado:** mínimo privilegio demostrado. **Bloqueado:** administrador o personal no clínico con acceso implícito |
| Retención, eliminación, backup e incidentes | Privacidad + operaciones + seguridad | Política aprobada, configuración verificable, restauración probada y runbook de incidentes ejercitado | **Aprobado:** controles implementados y evidencia de simulacro. **Bloqueado:** retención indefinida o recuperación/respuesta no probada |
| Aprobación final de producción | Product Owner + responsables legal, clínico y seguridad | Checklist consolidado con enlaces a evidencias anteriores, riesgos residuales aceptados y firmas fechadas | **Aprobado:** todos los gates previos aprobados. **Bloqueado:** cualquier gate crítico abierto; solo se permite entorno no productivo sin datos reales |

Las evidencias se conservarán en el repositorio o sistema de gobierno documental definido, con identificador, versión, fecha, responsable y vínculo al release. CI/CD deberá exigir el identificador de aprobación vigente para promover IA y funciones clínicas a producción.

## 24. Definición de preparación para implementación

Antes de escribir código funcional, deberán estar aprobados:

- alcance del MVP y matriz de permisos;
- estados de cita y reglas de concurrencia;
- política de acceso clínico y auditoría;
- jurisdicción y criterios mínimos de cumplimiento;
- catálogo de especialidades y responsable clínico;
- política de datos para Groq y decisión contractual;
- criterios de aceptación y estrategia de pruebas;
- mapa de módulos y plan de migración de la base existente.

## 25. Referencias oficiales

- [Groq - Structured Outputs](https://console.groq.com/docs/structured-outputs)
- [Groq - Deprecations](https://console.groq.com/docs/deprecations)
- [Groq - Customer Business Associate Addendum](https://console.groq.com/docs/legal/customer-business-associate-addendum)
- [Groq - Security Onboarding](https://console.groq.com/docs/production-readiness/security-onboarding)
