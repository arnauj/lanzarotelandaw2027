# AGENTS.md

Guía de contexto y reglas para agentes de código que trabajen en **lanzarote.lan**.

## Resumen del Proyecto

Aplicación web CRUD (gestión de usuarios) desarrollada en **PHP nativo orientado a objetos** (entorno actual: **PHP 8.5**, sin frameworks backend ni Composer), servida por **Apache** con **MySQL/MariaDB** (`mysqli`) y maquetada con **Bootstrap 6** y plantillas propias.

## Estructura del Repositorio

- `index.php`: Punto de entrada único (enrutamiento por `seccion` y `oper`, validación, llamadas al modelo y renderizado).
- `.htaccess`: Reglas de reescritura de Apache (`/usuarios/{oper}` y `/usuarios/{oper}/{pagina|id}`).
- `includes/`:
  - `general.php`: Autoloader (`spl_autoload_register`), constantes (`TOTAL_PAGINAS_LISTADO`) y utilidades de fechas (`formato_DDMMAAAA`, `fecha_valida`).
  - `class.campo.php`: Singleton para lectura/escritura de parámetros `$_GET`/`$_POST`.
  - `class.idioma.php`: Singleton de internacionalización basado en subdominio (`en.lanzarote.lan` → `en`, `www`/`lanzarote` → `es`).
  - `class.template.php`: Motor ligero de plantillas para `tpl/*.tpl`.
  - `bbdd/class.bbdd.php`: Conexión Singleton `mysqli` a la base de datos `lanzarote`.
  - `bbdd/class.query.php`: Wrapper de ejecución y lectura de consultas SQL.
  - `modelo/class.modelo.php`: Clase base CRUD (`listado`, `recuperar`, `insertar`, `modificar`, `eliminar`, `sincronizar_con_campo`).
  - `modelo/class.usuario.php`: Modelo de la tabla `usuarios` (extiende `Modelo`).
- `tpl/`: Plantillas HTML (`header.tpl`, `nav.tpl`, `footer.tpl`).
- `lang/`: Ficheros de traducciones en formato `clave:valor` (`es.txt`, `en.txt`).
- `tablas/create_table_usuarios.sql`: Script DDL y datos de ejemplo de la tabla `usuarios`.
- `assets/`, `css/`, `img/`: Recursos estáticos (Bootstrap 6 en `assets/vendor/bootstrap6`, JS en `assets/js/`, estilos propios en `css/estilos.css`).

### Directorios a Ignorar
No modifiques ni tomes como referencia los archivos en `old/`, `ledgerline/` ni `ledgerline.zip` salvo que el usuario lo pida explícitamente; son archivos históricos o la plantilla original sin integrar.

## Convenciones del Proyecto

1. **Autoload de clases**: `includes/general.php` carga clases con el patrón `class.<nombre_en_minusculas>.php`:
   - `BBDD` y `Query` en `includes/bbdd/`.
   - `Template`, `Idioma` y `Campo` en `includes/`.
   - Cualquier otra clase (modelos) en `includes/modelo/`.
2. **Rutas de activos estáticos**: Usa siempre rutas absolutas desde raíz (`/assets/...`, `/css/...`, `/img/...`), nunca relativas (`assets/...` o `./assets/...`), porque las URLs amigables tienen múltiples segmentos (`/usuarios/listado/0`).
3. **Traducciones**: Al añadir textos visibles en la interfaz, incorpóralos tanto en `lang/es.txt` como en `lang/en.txt` usando el formato `clave:valor`.
4. **URLs públicas**: Mantén compatibilidad con las rutas existentes (`/`, `/usuarios/listado/{pagina}`, `/usuarios/alta`, `/usuarios/modi/{id}`, `/usuarios/baja/{id}`) salvo indicación contraria.

## Reglas de Seguridad y Calidad (PHP 8.5)

Al escribir código nuevo o refactorizar existente:

- **Consultas SQL**: Usa siempre **sentencias preparadas** (`prepare`/`bind_param` o `PDO`). Nunca concatenes variables o entrada de usuario en cadenas SQL.
- **Prevención de XSS**: Escapa toda salida dinámica en HTML con `htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8')`.
- **Protección CSRF y métodos HTTP**: Las operaciones que modifican estado (`alta`, `modi`, `baja`) deben ejecutarse por `POST` y validar un token CSRF en sesión.
- **Compatibilidad PHP 8.5**:
  - Declara todas las propiedades de clase explícitamente (evita propiedades dinámicas deprecadas).
  - Inicializa variables antes de usarlas y usa el operador `??` al leer arrays (`$_GET`, `$_POST`, opciones, traducciones).
  - No uses `empty()` si `'0'` es un valor válido (por ejemplo, número de página `0`).
- **Validación de archivos/idiomas**: Valida siempre el código de idioma contra una lista blanca (`['es', 'en']`) antes de abrir ficheros en `lang/`.
- **Secretos**: No añadas nuevas credenciales hardcodeadas en el código fuente.

## Verificación

Comprueba la sintaxis PHP de todo el proyecto activo tras cualquier cambio:

```bash
find . -maxdepth 3 -name "*.php" -not -path "./old/*" -exec php -l {} \;
```

Si modificas el esquema de base de datos, actualiza [tablas/create_table_usuarios.sql](file:///var/www/html/lanzarote.lan/tablas/create_table_usuarios.sql) en consonancia.
