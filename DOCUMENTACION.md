# PagAlumnosP - Documentacion del Proyecto

## Sistema de Retencion de Alumnos - Prototipos

Proyecto de prototipado para un sistema de seguimiento y retencion estudiantil.
Permite gestionar usuarios, capturar calificaciones y asistencias, identificar
alumnos en riesgo mediante un algoritmo de clasificacion, y registrar acciones
de seguimiento.

---

## Herramientas y Tecnologias Utilizadas

### Backend
| Herramienta     | Version / Detalle                          | Uso                                    |
|-----------------|--------------------------------------------|----------------------------------------|
| **PHP**         | 8.x                                       | Lenguaje del servidor                  |
| **MySQL**       | MariaDB 10.x (incluido con XAMPP)          | Base de datos relacional               |
| **PDO**         | Extension de PHP                           | Conexion segura a la base de datos     |
| **JWT**         | Implementacion propia (clase JWT.php)      | Autenticacion por tokens               |

### Frontend
| Herramienta     | Version / Detalle                          | Uso                                    |
|-----------------|--------------------------------------------|----------------------------------------|
| **HTML5**       | Estandar                                   | Estructura de las paginas              |
| **CSS3**        | Vanilla CSS (sin frameworks)               | Estilos y diseno visual                |
| **JavaScript**  | Vanilla JS (ES6+)                          | Logica del lado del cliente, AJAX      |
| **Google Fonts**| Inter (300-700)                            | Tipografia del sistema                 |

### Servidor / Entorno
| Herramienta     | Version / Detalle                          | Uso                                    |
|-----------------|--------------------------------------------|----------------------------------------|
| **XAMPP**       | Panel de control                           | Servidor local (Apache + MySQL)        |
| **Apache**      | Incluido en XAMPP                          | Servidor web HTTP                      |

### Notas
- **No se utiliza Node.js** ni ningun framework JavaScript (React, Vue, etc.).
- **No se utiliza Composer** ni gestor de dependencias PHP externo.
- **No se utiliza Tailwind CSS** ni ningun framework CSS.
- Todo el codigo es vanilla PHP + HTML + CSS + JS.

---

## Estructura de la Base de Datos

**Base de datos:** `pag_alumnos`
**Motor:** InnoDB
**Charset:** utf8mb4_unicode_ci

### Diagrama de Tablas

```
pag_alumnos (15 tablas)
|
|-- AUTENTICACION Y USUARIOS
|   |-- usuarios          (3 registros)   - Cuentas del sistema
|   |-- roles             (3 registros)   - Administrador, Coordinador, Docente
|   |-- permisos          (22 registros)  - Permisos individuales por modulo
|   |-- rol_permisos      (38 registros)  - Relacion roles <-> permisos
|   |-- auth_log          (3 registros)   - Log de eventos de autenticacion
|   |-- sesiones_log      (3 registros)   - Log de sesiones activas
|   |-- jwt_blacklist     (0 registros)   - Tokens JWT invalidados
|
|-- CATALOGO ACADEMICO
|   |-- carreras          (6 registros)   - ISC, II, IGE, LA, IC, IEM
|   |-- grupos            (18 registros)  - Grupos por carrera/semestre/turno
|   |-- materias          (10 registros)  - Catalogo de materias
|   |-- docente_grupo_materia (4 registros) - Asignacion docente -> grupo -> materia
|
|-- ALUMNOS Y SEGUIMIENTO
|   |-- alumnos           (20 registros)  - Datos generales del alumno
|   |-- calificaciones    (32 registros)  - Notas por alumno/materia/parcial
|   |-- asistencias       (80 registros)  - Registro diario de asistencia
|   |-- seguimientos      (6 registros)   - Acciones de seguimiento por alumno
```

### Detalle de cada tabla

#### `usuarios`
| Columna            | Tipo              | Descripcion                    |
|--------------------|-------------------|--------------------------------|
| id                 | INT (PK, AI)      | Identificador unico            |
| nombre             | VARCHAR(100)      | Nombre del usuario             |
| apellido           | VARCHAR(100)      | Apellido del usuario           |
| email              | VARCHAR(150)      | Correo (unico, para login)     |
| password_hash      | VARCHAR(255)      | Contrasena hasheada (bcrypt)   |
| rol_id             | INT (FK -> roles) | Rol asignado                   |
| avatar             | VARCHAR(255)      | Ruta de imagen (opcional)      |
| activo             | TINYINT(1)        | 1=activo, 0=inactivo           |
| intentos_fallidos  | INT               | Contador de login fallidos     |
| bloqueado_hasta    | DATETIME          | Fecha de desbloqueo            |
| ultimo_acceso      | DATETIME          | Ultimo inicio de sesion        |
| created_at         | TIMESTAMP         | Fecha de creacion              |
| updated_at         | TIMESTAMP         | Ultima modificacion            |

#### `roles`
| Columna     | Tipo          | Descripcion                |
|-------------|---------------|----------------------------|
| id          | INT (PK, AI)  | Identificador unico        |
| nombre      | VARCHAR(50)   | Nombre del rol             |
| descripcion | VARCHAR(255)  | Descripcion del rol        |
| created_at  | TIMESTAMP     | Fecha de creacion          |

#### `permisos`
| Columna     | Tipo          | Descripcion                          |
|-------------|---------------|--------------------------------------|
| id          | INT (PK, AI)  | Identificador unico                  |
| nombre      | VARCHAR(100)  | Clave del permiso (ej: usuarios.ver) |
| descripcion | VARCHAR(255)  | Descripcion legible                  |
| modulo      | VARCHAR(50)   | Modulo al que pertenece              |

#### `rol_permisos`
| Columna     | Tipo                | Descripcion                |
|-------------|---------------------|----------------------------|
| id          | INT (PK, AI)        | Identificador unico        |
| rol_id      | INT (FK -> roles)   | Rol                        |
| permiso_id  | INT (FK -> permisos)| Permiso                    |

#### `carreras`
| Columna     | Tipo          | Descripcion                |
|-------------|---------------|----------------------------|
| id          | INT (PK, AI)  | Identificador unico        |
| nombre      | VARCHAR(150)  | Nombre completo            |
| clave       | VARCHAR(10)   | Clave corta (ISC, II, etc) |
| activo      | TINYINT(1)    | 1=activa, 0=inactiva       |
| created_at  | TIMESTAMP     | Fecha de creacion          |

#### `grupos`
| Columna     | Tipo                 | Descripcion                |
|-------------|----------------------|----------------------------|
| id          | INT (PK, AI)         | Identificador unico        |
| nombre      | VARCHAR(20)          | Nombre del grupo (A, B...) |
| semestre    | INT                  | Semestre                   |
| turno       | ENUM                 | Matutino/Vespertino        |
| carrera_id  | INT (FK -> carreras) | Carrera                    |
| activo      | TINYINT(1)           | 1=activo, 0=inactivo       |
| created_at  | TIMESTAMP            | Fecha de creacion          |

#### `alumnos`
| Columna            | Tipo                 | Descripcion                |
|--------------------|----------------------|----------------------------|
| id                 | INT (PK, AI)         | Identificador unico        |
| matricula          | VARCHAR(20)          | Matricula unica            |
| nombre             | VARCHAR(100)         | Nombre(s) del alumno       |
| apellido_paterno   | VARCHAR(100)         | Apellido paterno            |
| apellido_materno   | VARCHAR(100)         | Apellido materno            |
| email              | VARCHAR(150)         | Correo electronico          |
| telefono           | VARCHAR(20)          | Telefono de contacto        |
| carrera_id         | INT (FK -> carreras) | Carrera                    |
| grupo_id           | INT (FK -> grupos)   | Grupo actual               |
| semestre           | INT                  | Semestre actual             |
| estado             | ENUM                 | activo/baja/egresado        |
| fecha_ingreso      | DATE                 | Fecha de ingreso            |
| created_at         | TIMESTAMP            | Fecha de registro           |

#### `materias`
| Columna     | Tipo          | Descripcion                |
|-------------|---------------|----------------------------|
| id          | INT (PK, AI)  | Identificador unico        |
| nombre      | VARCHAR(150)  | Nombre de la materia       |
| clave       | VARCHAR(20)   | Clave unica (MAT1, PRG1)  |
| creditos    | INT           | Numero de creditos          |
| activo      | TINYINT(1)    | 1=activa, 0=inactiva       |
| created_at  | TIMESTAMP     | Fecha de creacion          |

#### `docente_grupo_materia`
| Columna     | Tipo                  | Descripcion                     |
|-------------|-----------------------|---------------------------------|
| id          | INT (PK, AI)          | Identificador unico             |
| docente_id  | INT (FK -> usuarios)  | Docente asignado                |
| grupo_id    | INT (FK -> grupos)    | Grupo                           |
| materia_id  | INT (FK -> materias)  | Materia                         |
| periodo     | VARCHAR(20)           | Periodo (ej: 2026-1)           |
| activo      | TINYINT(1)            | 1=activa                        |
| created_at  | TIMESTAMP             | Fecha de asignacion             |

#### `calificaciones`
| Columna        | Tipo                  | Descripcion                     |
|----------------|-----------------------|---------------------------------|
| id             | INT (PK, AI)          | Identificador unico             |
| alumno_id      | INT (FK -> alumnos)   | Alumno                          |
| materia_id     | INT (FK -> materias)  | Materia                         |
| parcial        | INT                   | Numero de parcial (1, 2, 3)     |
| calificacion   | DECIMAL(5,2)          | Calificacion (0.00 a 100.00)    |
| periodo        | VARCHAR(20)           | Periodo academico               |
| registrado_por | INT (FK -> usuarios)  | Quien registro la calificacion  |
| created_at     | TIMESTAMP             | Fecha de registro               |
| updated_at     | TIMESTAMP             | Ultima modificacion             |

#### `asistencias`
| Columna        | Tipo                  | Descripcion                     |
|----------------|-----------------------|---------------------------------|
| id             | INT (PK, AI)          | Identificador unico             |
| alumno_id      | INT (FK -> alumnos)   | Alumno                          |
| materia_id     | INT (FK -> materias)  | Materia                         |
| fecha          | DATE                  | Fecha de la clase               |
| estado         | ENUM                  | presente/ausente/justificado    |
| registrado_por | INT (FK -> usuarios)  | Quien registro la asistencia    |
| created_at     | TIMESTAMP             | Fecha de registro               |

#### `seguimientos`
| Columna        | Tipo                  | Descripcion                          |
|----------------|-----------------------|--------------------------------------|
| id             | INT (PK, AI)          | Identificador unico                  |
| alumno_id      | INT (FK -> alumnos)   | Alumno en seguimiento                |
| tipo           | ENUM                  | observacion/entrevista/canalizacion/ |
|                |                       | llamada_tutor/compromiso/otro        |
| descripcion    | TEXT                  | Descripcion de la accion             |
| resultado      | TEXT                  | Resultado o conclusion (opcional)    |
| fecha_accion   | DATE                  | Fecha en que se realizo              |
| registrado_por | INT (FK -> usuarios)  | Quien registro la accion             |
| created_at     | TIMESTAMP             | Fecha de registro                    |
| updated_at     | TIMESTAMP             | Ultima modificacion                  |

#### `auth_log`
| Columna     | Tipo          | Descripcion                          |
|-------------|---------------|--------------------------------------|
| id          | INT (PK, AI)  | Identificador unico                  |
| usuario_id  | INT (FK)      | Usuario (puede ser NULL)             |
| email       | VARCHAR(150)  | Email usado en el intento            |
| evento      | VARCHAR(50)   | login_exitoso/login_fallido/logout   |
| ip          | VARCHAR(45)   | Direccion IP                         |
| user_agent  | TEXT          | Navegador del usuario                |
| detalles    | TEXT          | Detalles adicionales                 |
| created_at  | TIMESTAMP     | Fecha del evento                     |

#### `sesiones_log`
| Columna       | Tipo          | Descripcion                |
|---------------|---------------|----------------------------|
| id            | INT (PK, AI)  | Identificador unico        |
| usuario_id    | INT (FK)      | Usuario                    |
| ip            | VARCHAR(45)   | IP de la sesion            |
| user_agent    | TEXT          | Navegador                  |
| fecha_login   | TIMESTAMP     | Inicio de sesion           |
| fecha_logout  | DATETIME      | Cierre de sesion           |

#### `jwt_blacklist`
| Columna     | Tipo          | Descripcion                          |
|-------------|---------------|--------------------------------------|
| id          | INT (PK, AI)  | Identificador unico                  |
| token_jti   | VARCHAR(64)   | Identificador unico del token        |
| usuario_id  | INT (FK)      | Usuario propietario del token        |
| expira_en   | DATETIME      | Fecha de expiracion del token        |
| created_at  | TIMESTAMP     | Fecha en que se invalido             |

---

### Diagrama de relaciones (simplificado)

```
usuarios ──┬── roles
            |     |
            |     └── rol_permisos ── permisos
            |
            ├── auth_log
            ├── sesiones_log
            ├── jwt_blacklist
            |
            └── docente_grupo_materia ──┬── grupos ── carreras
                                        |
                                        └── materias

alumnos ──┬── carreras
           ├── grupos
           ├── calificaciones ── materias
           ├── asistencias ── materias
           └── seguimientos ── usuarios
```

---

### Algoritmo de calculo de riesgo

El nivel de riesgo se calcula de forma dinamica en el backend consultando
el promedio de calificaciones y el porcentaje de asistencia de cada alumno:

| Nivel       | Color   | Condicion                                         |
|-------------|---------|---------------------------------------------------|
| **Bajo**    | Verde   | Promedio >= 85 **y** Asistencia >= 90%             |
| **Medio**   | Amarillo| Promedio >= 70 **y** Asistencia >= 75% (no bajo)   |
| **Alto**    | Naranja | Promedio < 70 **o** Asistencia < 75%               |
| **Critico** | Rojo    | Promedio < 60 **o** Asistencia < 60%               |

---

## Archivos SQL de migraciones

El orden de ejecucion de las migraciones es:

1. `database/database.sql` - Estructura base (usuarios, roles, permisos, auth)
2. `database/migration_001.sql` - JWT blacklist, intentos fallidos, bloqueo
3. `database/migration_002_alumnos.sql` - Carreras, grupos, alumnos
4. `database/migration_003_prototipos.sql` - Materias, calificaciones, asistencias, seguimientos

**Nota:** La migracion 003 incluye datos de ejemplo (demo) para poder
visualizar el sistema funcionando sin necesidad de capturar datos manualmente.
