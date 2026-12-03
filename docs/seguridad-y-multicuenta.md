# Seguridad y multi-cuenta — qué se cambió y por qué

Documento de apoyo para la memoria y la defensa del proyecto.
Para cada cambio: **qué fallo había**, **cómo se aprovecharía** y **cómo se ha arreglado**.

---

## 1. Registro abierto que creaba administradores

- **Fallo:** `registro.php` era público e insertaba a cualquiera con `rol = 'admin'`.
- **Ataque:** cualquiera que encontrase la URL se creaba una cuenta y podía editar o borrar todos los datos.
- **Arreglo:** `registro.php` ya no da acceso a los datos existentes: ahora **crea un club nuevo**
  (cuenta de prueba de 30 días, vacía) cuyo primer usuario es su administrador. En una transacción se insertan la cuenta y el usuario;
  si algo falla, no se guarda ninguno de los dos.
  Ese administrador da de alta a sus ojeadores en `usuarios.php` (pantalla de administración de usuarios).
  Para clubes que pagan una licencia o se instalan a mano está `scripts/crear_cuenta.php`, que solo se ejecuta desde la terminal.
  Hay dos roles: **admin** (gestiona usuarios, borra, importa) y **ojeador** (consulta y edita jugadores).
  Las comprobaciones están en `requerirLogin()` y `requerirAdmin()` de `includes/sesion.php`.

## 2. Borrado por GET y sin protección CSRF

- **Fallo:** `borrar_equipo.php?id=5` borraba con un simple enlace, y ningún formulario llevaba token.
- **Ataque (CSRF, *Cross-Site Request Forgery*):** una web maliciosa mete `<img src="https://scoutfit/borrar_equipo.php?id=5">`.
  Si el usuario tiene la sesión abierta, su navegador hace la petición **con su cookie** y el equipo se borra sin que se entere.
- **Arreglo:**
  - Las acciones que cambian datos solo se aceptan por **POST** (por GET devuelven 405).
  - Cada formulario lleva un **token CSRF** aleatorio (`campoCsrf()`), guardado en la sesión.
    Al recibir un POST se compara con `hash_equals()` (`comprobarCsrf()`). Una web externa no puede conocer el token.
  - La cookie de sesión lleva `SameSite=Lax`, `HttpOnly` y `Secure` (con HTTPS): segunda capa de defensa.
  - El logout también va por POST con token.

## 3. Fijación de sesión

- **Fallo:** al iniciar sesión se seguía usando el mismo identificador de sesión.
- **Ataque:** el atacante consigue que la víctima use un id de sesión que él ya conoce y, cuando ella inicia sesión, él también queda dentro.
- **Arreglo:** `session_regenerate_id(true)` en `iniciarSesion()`.

## 4. XSS (*Cross-Site Scripting*) en varios puntos

- **Fallo:** varios datos se imprimían sin escapar: el nombre del jugador dentro del JavaScript del radar,
  los campos de `jugador_editar.php`, el email del menú y los nombres de equipo en los desplegables.
- **Ataque:** se guarda un jugador llamado `<script>…</script>` y el código se ejecuta en el navegador de quien abra su ficha,
  con lo que puede robar datos o hacer acciones en su nombre.
- **Arreglo:** función `e()` (atajo de `htmlspecialchars` con `ENT_QUOTES`) en **todas** las salidas.
  Para pasar datos a JavaScript se usa `json_encode(..., JSON_HEX_TAG | ...)`.

## 5. Fuerza bruta en el login

- **Arreglo:** tras 5 intentos fallidos, el usuario queda bloqueado 15 minutos (`intentos_fallidos`, `bloqueado_hasta`).
  Si el email no existe, se ejecuta igualmente un `password_verify` de relleno para que la respuesta tarde lo mismo.
  Así no se puede averiguar qué emails están registrados midiendo el tiempo.

## 6. Configuración y secretos

- **Fallo:** la conexión usaba `root` sin contraseña escrito en el código, y `api_test.php` estaba accesible y mostraba respuestas de la API.
- **Arreglo:** `includes/config.php` (en `.gitignore`) o variables de entorno `SCOUTFIT_*`.
  Se añade un usuario de base de datos con permisos mínimos (solo SELECT/INSERT/UPDATE/DELETE).
  En producción no se muestran errores técnicos al usuario. Se elimina `api_test.php`
  y los `.htaccess` impiden abrir `includes/`, `sql/` y `scripts/` desde el navegador.

## 7. Validación de entrada (listas blancas)

- Los valores de desplegables (posición, estilo, división…) se validan contra `includes/catalogos.php`.
- Los ids se leen con `filter_input(..., FILTER_VALIDATE_INT)` (`idDeGet()`), las fechas se comprueban
  y las notas se limitan a 0–10.
- El `ORDER BY` del listado de equipos ya usaba lista blanca (no admite `?`); se mantiene.

---

## Multi-cuenta (*multi-tenant*)

**Problema de negocio:** si dos clubes usan la misma web, no pueden ver las valoraciones del otro.

**Diseño elegido:** una sola base de datos con una columna `id_cuenta` en cada tabla
(es el modelo *shared database, shared schema*).

```
cuentas (club cliente) 1 ──< usuarios
                       1 ──< equipos  1 ──< jugadores 1 ──< stats_jugador
```

- Al iniciar sesión se guarda `cuenta_id` en la sesión (`cuentaActual()`).
- **Todas** las consultas filtran con `AND id_cuenta = ?`. Si un club cambia el `?id=` de la URL
  por el de un jugador de otro club, la consulta no devuelve nada y se muestra un 404.
- Al asignar un jugador a un equipo se comprueba que el equipo es de la misma cuenta (`equipoDeMiCuenta()`),
  para que no se pueda manipular el formulario y cruzar datos.

**Por qué este diseño y no "una base de datos por club":** es más sencillo de mantener (una sola migración, un solo backup)
y sirve para los dos modelos de venta:

| Modelo | Cómo se instala |
|---|---|
| Suscripción online | Un servidor, muchas cuentas (`crear_cuenta.php` por cada club). |
| Licencia instalada en el club | La misma aplicación en su servidor, con una sola cuenta. |

La tabla `cuentas` guarda el `plan` (prueba / suscripción / licencia) y `pagado_hasta`.
Si una suscripción caduca, sus usuarios no pueden entrar.

---

## Cómo se ha probado

Batería de pruebas de extremo a extremo con `curl` contra el servidor (28 casos), entre ellos:

- El club B **no** puede ver, editar, borrar ni calcular compatibilidades con datos del club A (404).
- El club B no puede meter un jugador en un equipo del club A manipulando el formulario.
- Borrar por GET → 405. Cualquier POST sin token → 400.
- Un ojeador no puede gestionar usuarios, borrar ni importar (403), pero sí usar el motor.
- Un nombre con `<script>` se muestra como texto y no se ejecuta.
- Un `ORDER BY` manipulado en la URL no rompe la consulta.
- 5 contraseñas erróneas → cuenta bloqueada. Suscripción caducada → no se puede entrar.

## Preguntas que te puede hacer el tribunal (y por dónde va la respuesta)

1. **¿Qué es un ataque CSRF y cómo lo evitas?** → Apartado 2. Pon el ejemplo de la etiqueta `<img>` y explica que el token está en la sesión y la web atacante no lo puede leer.
2. **¿Por qué `hash_equals` y no `==`?** → Compara en tiempo constante, así no se puede ir adivinando el token midiendo cuánto tarda la comparación.
3. **¿Qué diferencia hay entre `password_hash` y cifrar?** → Es un *hash* de un solo sentido con sal aleatoria (bcrypt), no se puede "descifrar". `password_verify` vuelve a calcularlo y compara.
4. **¿Cómo garantizas que un club no ve datos de otro?** → `id_cuenta` en la sesión y `AND id_cuenta = ?` en todas las consultas. Enséñalo en directo: cambia el `?id=` en la URL y sale 404.
5. **¿Por qué no usar una base de datos por club?** → Apartado "Multi-cuenta": mantenimiento y copias de seguridad.
6. **¿Qué pasa si borro un equipo con jugadores?** → `ON DELETE SET NULL`: los jugadores pasan a agentes libres. Las estadísticas usan `CASCADE` porque sin su jugador no tienen sentido.
7. **¿Por qué el `ORDER BY` no va con `?`?** → Los parámetros solo sustituyen *valores*, no nombres de columna. Por eso se usa una lista blanca.
8. **¿Qué es `session_regenerate_id`?** → Apartado 3 (fijación de sesión).
9. **¿Cómo funciona el motor?** → `includes/motor.php`: cinco notas de 0 a 100, media ponderada (30/20/20/15/15) y veto económico que deja el resultado como mucho en 30 %.
10. **¿Por qué el registro es público si antes era un fallo?** → Antes daba permisos sobre los datos de todos. Ahora crea una cuenta vacía y aislada.

## Pendiente (ideas para seguir)

- Recuperación de contraseña por email.
- Registro de actividad (quién cambió qué).
- Copias de seguridad automáticas por cuenta.
- *Content-Security-Policy* (ahora Chart.js viene de un CDN; habría que servirlo desde el propio servidor).
