# Vuejs lab

Proyecto de aprendizaje: un pequeño **inventario de piezas por empresa** con un backend en **Laravel** y un frontend en **Vue 3**.

> 👋 Soy nuevo en este stack y este repositorio es mi espacio para aprender y practicar estas tecnologías paso a paso. El código puede tener errores o cosas por mejorar, y la idea es justamente ir aprendiendo de ellas. Cualquier sugerencia es bienvenida.

## ¿Qué hace?

- **Piezas**: registrar, listar, editar y borrar piezas. Cada pieza tiene SKU (único), nombre, descripción (opcional), precio y si está activa.
- **Empresas**: registrar, listar, editar y borrar empresas. Cada empresa tiene nombre, dirección y teléfono (opcionales) y RFC (único, de 12 o 13 caracteres).
- **Stock por empresa**: cada empresa tiene su propio stock de cada pieza, además de un **stock mínimo**. Cuando el stock es menor que el mínimo, la pieza se marca como **bajo stock**.
- **Cantidad total de una pieza**: ya no se escribe a mano. Se calcula sumando el stock que tiene esa pieza en todas las empresas.
- **Paginación y búsqueda**: las listas de Piezas y Empresas muestran **10 registros por página**, con botones Anterior/Siguiente. El buscador filtra en el servidor (piezas por SKU o nombre, empresas por nombre o RFC).
- **Login**: hay que iniciar sesión para usar la aplicación. Si no has entrado, te manda a la pantalla de login.
- **Movimientos de inventario**: cada entrada, salida o ajuste de stock queda anotado en un historial, con quién lo hizo y cuándo.
- **Alertas de bajo stock**: una pantalla junta todas las piezas que están por debajo de su mínimo, y el menú muestra un número rojo con cuántas hay.
- **Borrado seguro**: no se puede borrar una pieza o empresa que tenga stock o historial, para no perder el registro de lo que pasó.
- **Desactivar y reactivar**: una pieza o empresa que ya no se usa se puede **desactivar**. Se oculta de las listas, deja de aceptar movimientos y conserva todo su historial. Se puede reactivar cuando quieras.
- **Límites en los datos**: el precio no puede pasar de 99,999,999.99 y el stock no puede pasar de 1,000,000.
- **Todo en español**: los mensajes de validación de Laravel y los errores que ve el usuario en Vue están en español.
- **Tests automáticos**: 87 pruebas que revisan la API solas con `php artisan test`.

## Tecnologías que estoy aprendiendo

| Parte | Tecnología |
| --- | --- |
| Backend (API) | [Laravel 13](https://laravel.com) (PHP 8.3+), Sanctum, Pest |
| Frontend | [Vue 3](https://vuejs.org) + [Vite](https://vite.dev) + TypeScript + Vue Router (CSS propio, sin librerías de UI) |
| Base de datos | MySQL 8.4 en [Docker](https://www.docker.com) |
| Formato del código | [Pint](https://laravel.com/docs/pint) (PHP) y [Prettier](https://prettier.io) (Vue/TS) |

## Cómo está organizado el backend

Cada petición pasa por varias capas, y cada una tiene un solo trabajo:

```
Ruta (routes/api.php)
  → auth:sanctum  (revisa el token; si no hay o es inválido responde 401)
  → Form Request  (valida los datos; si fallan responde 422)
  → Controller    (recibe la petición y responde)
  → Service       (la lógica: guardar, buscar, calcular)
  → Model         (la tabla en la base de datos)
  → Resource      (da forma al JSON de la respuesta)
```

### Cómo funciona el login (Laravel Sanctum con tokens)

Piensa en el token como un **gafete de oficina**:

1. **Entrar**: Vue manda correo y contraseña a `POST /api/login`. Si son correctos, Laravel crea un token y lo devuelve.
2. **Usar la app**: Vue guarda el token en `localStorage` y lo manda en cada petición con el header `Authorization: Bearer <token>`.
3. **Salir**: al cerrar sesión, `POST /api/logout` borra el token de la base de datos, así ya no sirve aunque alguien lo haya copiado.

Detalles importantes:

- Todas las rutas piden token, **menos** `GET /api/ping` y `POST /api/login`.
- El login solo permite **5 intentos por minuto** (`throttle:5,1`), para frenar a quien intente adivinar contraseñas.
- Si el correo o la contraseña están mal, responde **422** con el mismo mensaje en los dos casos (para no dar pistas).
- Si una petición llega sin token o con uno inválido, responde **401**. En Vue, un 401 borra la sesión y te regresa al login.
- Los tokens **caducan a las 8 horas**. Después hay que volver a entrar. Se puede cambiar con `SANCTUM_EXPIRATION` en el `.env` (en minutos).
- Cada login crea un token nuevo, así que hay una **limpieza diaria** que borra los vencidos (`sanctum:prune-expired`, en `routes/console.php`). Para que corra sola hay que dejar abierto `php artisan schedule:work` (ver [Cómo correrlo](#cómo-correrlo-en-local)).

### Paginación y búsqueda

En vez de traer todas las filas de golpe, `GET /api/parts` y `GET /api/companies` usan `paginate(10)`: devuelven 10 registros y además dos bloques extra en el JSON:

- `meta`: página actual, última página, total de registros…
- `links`: las URLs de la página anterior y siguiente.

Parámetros que acepta la URL:

| Parámetro | Ejemplo | Qué hace |
| --- | --- | --- |
| `page` | `/api/parts?page=2` | Qué página quieres |
| `search` | `/api/companies?search=acme` | Filtra (piezas por SKU o nombre, empresas por nombre o RFC) |
| `all` | `/api/parts?all=1` | Solo en piezas: trae **todas** sin paginar. Lo usa el selector de piezas en la pantalla de stock de una empresa |

`withQueryString()` hace que los enlaces de siguiente/anterior conserven el `?search=`. En Vue, el buscador espera 300 ms después de que dejas de escribir antes de preguntar al servidor (*debounce*), y el componente `PaginationBar.vue` dibuja los botones Anterior/Siguiente.

Las listas de Piezas y Empresas hacían lo mismo (buscador, página actual, cargar datos), así que esa lógica vive en un solo lugar: el *composable* `src/composables/usePaginatedSearch.ts`. Un composable es una función de Vue que se puede reusar en varios componentes.

**Respuestas viejas ignoradas:** si escribes rápido, pueden salir varias peticiones y la de "ac" podría llegar *después* que la de "acme" y pisar la lista correcta. Para evitarlo, cada búsqueda lleva un número (`requestId`) y solo se muestra la respuesta de la última. Lo mismo hacen el historial (`MovementHistory.vue`) y la pantalla de Alertas.

### Mensajes de error en Vue

Todas las llamadas a la API pasan por `src/api/http.ts`, que convierte cada error en un mensaje claro en español:

| Qué pasó | Mensaje |
| --- | --- |
| No hubo respuesta, o 502/503/504 (el proxy responde eso cuando Laravel está apagado) | "No se pudo conectar con el servidor. Revisa que la API esté corriendo." |
| 401 | Cierra la sesión y te manda al login |
| 403 | "No tienes permiso para hacer esto." |
| 404 | "No se encontró lo que buscas." |
| 422 | Muestra el error de validación que mandó Laravel |
| 429 | "Demasiados intentos. Espera un minuto y vuelve a probar." |
| Otro 5xx | "Algo falló en el servidor. Intenta de nuevo en un momento." |

Los componentes usan `errorMessage(e)` para mostrar el texto, en vez de `String(e)` (que mostraba cosas como "Error: ...").

### Movimientos de inventario

Antes el stock solo se sobrescribía y no quedaba rastro. Ahora cada cambio se guarda en la tabla `stock_movements`, como un **kardex**:

| Tipo | Qué hace | Ejemplo |
| --- | --- | --- |
| `entrada` | Suma al stock (llegó mercancía) | Stock 10, entrada de 5 → 15 |
| `salida` | Resta del stock (se usó o vendió) | Stock 15, salida de 3 → 12 |
| `ajuste` | Pone el stock en un número exacto (conteo físico) | Stock 12, ajuste a 11 → 11 |

Cada movimiento guarda la pieza, la empresa, **quién** lo hizo (el usuario del token), **cuándo**, cuánto cambió, cómo quedó el stock (`stock_after`) y una nota opcional.

Reglas importantes:

- **Todo o nada**: cambiar el stock y anotar el movimiento pasa dentro de una **transacción** (`DB::transaction`). Si algo falla, no se guarda ninguna de las dos cosas.
- **Sin choques**: la fila del stock se bloquea mientras se calcula (`lockForUpdate`), para que dos personas que registran una salida al mismo tiempo no partan del mismo número.
- **Sin stock negativo**: si intentas sacar más de lo que hay, responde **422** con "Stock insuficiente: solo hay N en esta empresa".
- **El historial siempre cuadra**: si cambias el stock a mano en la tabla de una empresa, o quitas una pieza que aún tenía stock, también se anota un `ajuste` automático.

En Vue, cada fila del stock de una empresa tiene botones **+ Entrada** y **− Salida**. El historial (componente `MovementHistory.vue`) aparece paginado en el detalle de cada empresa y en la edición de cada pieza.

### Alertas de bajo stock

Una pieza está en **bajo stock** cuando, en una empresa, `stock < min_stock`. La API las junta todas:

- `GET /api/stock-alerts` lista las alertas (10 por página), ordenadas por las que más faltan primero. Acepta `?company_id=` para ver solo una empresa.
- `GET /api/stock-alerts/summary` devuelve el total y cuántas alertas tiene cada empresa: `{ "total": 4, "companies": [{ "id": 1, "name": "...", "alerts": 3 }] }`.

En Vue, la pantalla **Alertas** (`/alerts`) muestra la lista, y el menú lateral tiene un **badge rojo** con el total que se actualiza al cambiar de pantalla. Desde una alerta puedes ir directo a registrar una entrada en esa empresa.

### Borrar piezas y empresas

Si una pieza o empresa **tiene stock o movimientos en el historial**, borrarla responde **422** con un mensaje que explica por qué. Es así a propósito: si se borrara, también se perdería su historial. Para algo que ya no se usa, lo recomendado es **desactivarlo** (ver abajo). Las que no tienen nada se borran normal (204).

### Desactivar y reactivar

Desactivar es como **archivar**: la pieza o empresa sigue en la base de datos con todo su historial, pero ya no estorba en el día a día.

- `PATCH /api/parts/{id}/deactivate` y `PATCH /api/parts/{id}/activate` (lo mismo con `/api/companies/{id}/...`) cambian la columna `active`.
- Las listas muestran por defecto **solo las activas**. Con `?status=inactive` ves solo las desactivadas y con `?status=all` todas. `?all=1` de piezas (el selector de la pantalla de stock) solo trae activas.
- Una pieza o empresa desactivada **no acepta movimientos ni cambios de stock**: responde **422** con "La pieza X está desactivada. Reactívala para mover su stock." Lo que sí se permite es **quitar** una pieza de una empresa.
- Las **alertas de bajo stock** ignoran las piezas y empresas desactivadas.
- El historial se conserva y se puede seguir consultando.

En Vue, las listas de Piezas y Empresas tienen un selector **Activas / Desactivadas / Todas** y un botón **Desactivar / Reactivar** en cada fila. El detalle de una empresa desactivada muestra una etiqueta y un botón para reactivarla, y en su tabla de stock los botones de movimientos quedan bloqueados.

### Límites y validaciones

Para que nadie guarde números absurdos (o que no quepan en la base de datos):

| Campo | Mínimo | Máximo |
| --- | --- | --- |
| `price` de una pieza | 0 | 99,999,999.99 (lo que cabe en la columna `decimal(10,2)`) |
| `stock` y `min_stock` | 0 | 1,000,000 |
| `quantity` de un movimiento | 1 (0 en un `ajuste`) | 1,000,000 |

El máximo de stock vive en una constante, `StockMovementService::MAX_STOCK`, para no repetir el número en varios lugares. Si una **entrada** haría que el stock pase de 1,000,000, responde **422** y dice cuánto hay ahora.

### Idioma (español)

`APP_LOCALE=es` hace que Laravel responda en español. Los textos están en `backend/lang/es/`:

- `validation.php`: los mensajes de validación ("El campo nombre es obligatorio.") y, en `attributes`, el nombre en español de cada campo (`price` → precio, `min_stock` → stock mínimo…).
- `auth.php`: el mensaje de login incorrecto.

Si no existe una traducción, Laravel usa la de inglés (`APP_FALLBACK_LOCALE=en`).

### Base de datos

| Tabla | Para qué sirve |
| --- | --- |
| `parts` | Las piezas (sku, name, description, price, active) |
| `companies` | Las empresas (name, address, phone, rfc, active) |
| `company_part` | Tabla intermedia: qué pieza tiene cada empresa, con `stock` y `min_stock`. Una pieza no puede repetirse en la misma empresa (unique `company_id + part_id`) |
| `stock_movements` | El historial: cada entrada, salida o ajuste (type, quantity, stock_after, note), con `part_id`, `company_id` y `user_id` |

Una empresa tiene muchas piezas y una pieza está en muchas empresas. Por eso es una relación **muchos a muchos**, y se define con `belongsToMany(...)->withPivot('stock', 'min_stock')` en los dos modelos.

Además están las tablas `users` (los usuarios que pueden entrar) y `personal_access_tokens` (los tokens de sesión que crea Sanctum).

> **Cambio de diseño:** antes `parts` tenía una columna `quantity`. Se quitó con una migración que primero movió esas cantidades a una empresa llamada **"Bodega principal"** para no perder datos. Ahora `quantity` se calcula con `withSum` (la suma del stock en todas las empresas).

## Estructura

```
Vuejs/
├── backend/                        # API REST en Laravel
│   ├── app/Enums/                  # StockMovementType (entrada, salida, ajuste)
│   ├── app/Http/Controllers/       # Auth, Part, Company, StockMovement, StockAlert
│   ├── app/Http/Requests/          # Validaciones (Login, Store/UpdatePart, Store/UpdateCompany, UpdateStock, StoreStockMovement)
│   ├── app/Http/Resources/         # Forma del JSON (Part, Company, StockMovement, StockAlert, User)
│   ├── app/Services/               # Lógica (PartService, CompanyService, StockMovementService, StockAlertService)
│   ├── app/Models/                 # Part, Company, StockMovement, User
│   ├── database/migrations/
│   ├── database/factories/         # Datos falsos para pruebas
│   ├── database/seeders/           # DatabaseSeeder, UserSeeder (solo en local), CompanySeeder
│   ├── lang/es/                    # Mensajes en español (validation, auth)
│   ├── routes/api.php              # Rutas públicas y protegidas
│   ├── routes/console.php          # Tareas programadas (limpieza de tokens)
│   └── tests/Feature/              # Part, Company, Auth, StockMovement, StockAlert y Deactivate
├── frontend/                       # SPA en Vue 3
│   └── src/
│       ├── api/                    # http.ts (fetch compartido, manda el token, mensajes de error), auth, parts, companies, movements, alerts
│       ├── assets/main.css         # Estilos propios (botones, tarjetas, tablas, badges)
│       ├── components/             # PartForm, PartList, CompanyForm, CompanyList, CompanyStock, MovementHistory, PaginationBar
│       ├── composables/            # usePaginatedSearch (lista paginada + buscador)
│       ├── stores/                 # auth.ts (sesión) y alerts.ts (número de alertas del menú)
│       ├── types/                  # part, company, user, movement, alert
│       ├── views/                  # Login, Piezas, Empresas (lista, detalle, edición) y Alertas
│       └── router/                 # Rutas; las que no son públicas piden sesión
└── docker-compose.yml              # Contenedor de MySQL
```

## Cómo correrlo en local

### Requisitos

- PHP 8.3+ y [Composer](https://getcomposer.org)
- Node.js 22.18+ (o 24.12+) y npm
- Docker Desktop

### 1. Base de datos

Desde la raíz del proyecto:

```bash
docker compose up -d
```

Levanta MySQL en el puerto **3307** con la base `minilab`. Solo se puede conectar desde tu computadora (`127.0.0.1`), no desde otras de la red.

### 2. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env      # en Windows: copy .env.example .env
php artisan key:generate
```

En `backend/.env` configura la conexión a MySQL y el idioma de los datos falsos:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=minilab
DB_USERNAME=cova
DB_PASSWORD=secret

APP_LOCALE=es
APP_FAKER_LOCALE=es_ES
```

Luego:

```bash
php artisan migrate
php artisan db:seed       # crea el usuario de prueba, 20 piezas y 5 empresas con stock
php artisan serve         # http://localhost:8000
```

> Si ya tenías la base creada de antes, **corre `php artisan migrate` otra vez**: así se crean las tablas nuevas (`stock_movements`) y las columnas nuevas (`companies.active`, para desactivar empresas). No borra tus datos. Si te falta el usuario de prueba, `php artisan db:seed --class=UserSeeder` crea solo ese.

Opcional, en otra terminal, para que se borren solos los tokens vencidos cada día:

```bash
php artisan schedule:work
```

Si no lo dejas corriendo, la app funciona igual; solo se van acumulando tokens viejos en la tabla.

### 3. Frontend (Vue)

En otra terminal:

```bash
cd frontend
npm install
npm run dev               # http://localhost:5173
```

Vite redirige las llamadas a `/api` hacia `http://localhost:8000`, así que no hace falta configurar nada más.

### 4. Entrar

Abre http://localhost:5173 y entra con el usuario de prueba:

- **Correo:** `test@example.com`
- **Contraseña:** `password`

### 5. Correr los tests

```bash
cd backend
php artisan test
```

Deben pasar las **87 pruebas**. Corren en una base **SQLite en memoria** (se crea y se borra sola en cada prueba), así que **no tocan tu MySQL**. Además, `tests/TestCase.php` tiene un seguro: si por error los tests apuntaran a otra base que no sea SQLite en memoria, se detienen antes de borrar nada.

### 6. Dar formato al código (opcional)

```bash
cd backend
vendor/bin/pint            # acomoda el PHP al estilo de Laravel

cd ../frontend
npx prettier --write src --no-semi --single-quote --print-width 100
```

Prettier no está instalado en el proyecto; `npx` lo descarga al momento.

### 7. Antes de subir a producción

En el `.env` del servidor:

- `APP_ENV=production` y `APP_DEBUG=false`: con `APP_DEBUG=true` un error muestra la traza, las rutas de los archivos y las consultas SQL.
- `LOG_LEVEL=warning` o `error`, para no llenar el log de detalles.
- Un `APP_KEY` propio (`php artisan key:generate`) y una contraseña de base de datos que no sea `secret`.

Además:

- Servir todo por **HTTPS**, para que el token y las contraseñas viajen cifrados.
- Poner `expose_php = Off` en el `php.ini` del servidor, para que las respuestas no lleven el header `X-Powered-By` con la versión de PHP. (`/api/ping` tampoco la muestra.)
- `UserSeeder` no crea el usuario de prueba fuera de local; crea tu usuario real a mano (por ejemplo con `php artisan tinker`).
- Cambiar `allowed_origins` en `config/cors.php` por el dominio real del frontend.

## Endpoints de la API

🔒 = pide token (`Authorization: Bearer <token>`). Sin token responde 401.

### Públicos y sesión

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/ping` | Prueba de que la API responde: `{ pong, time }`. No muestra la versión de PHP (público) |
| POST | `/api/login` | Body `{"email": "...", "password": "..."}`. Devuelve `{ token, user }`. Máximo 5 intentos por minuto (público) |
| GET | `/api/user` | 🔒 Quién soy: `{ data: { id, name, email } }` (con `UserResource`, para no mandar más campos de la cuenta) |
| POST | `/api/logout` | 🔒 Borra el token actual (204) |

### Piezas 🔒

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/parts` | Listar piezas, 10 por página (incluye `quantity` = suma del stock). Acepta `?page=`, `?search=`, `?status=` (`active` por defecto, `inactive`, `all`) y `?all=1` (todas las activas) |
| POST | `/api/parts` | Crear pieza |
| GET | `/api/parts/{id}` | Ver una pieza |
| PUT/PATCH | `/api/parts/{id}` | Actualizar pieza |
| DELETE | `/api/parts/{id}` | Borrar pieza (204). Si tiene stock o historial responde **422** |
| PATCH | `/api/parts/{id}/deactivate` | Desactivar pieza |
| PATCH | `/api/parts/{id}/activate` | Reactivar pieza |
| GET | `/api/parts/{id}/movements` | Historial de la pieza en todas las empresas, 10 por página |

### Empresas 🔒

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/companies` | Listar empresas, 10 por página. Acepta `?page=`, `?search=` y `?status=` (`active` por defecto, `inactive`, `all`) |
| POST | `/api/companies` | Crear empresa (201) |
| GET | `/api/companies/{id}` | Ver una empresa con sus piezas y stock (404 si no existe) |
| PUT/PATCH | `/api/companies/{id}` | Actualizar empresa |
| DELETE | `/api/companies/{id}` | Borrar empresa (204). Si tiene stock o historial responde **422** |
| PATCH | `/api/companies/{id}/deactivate` | Desactivar empresa |
| PATCH | `/api/companies/{id}/activate` | Reactivar empresa |
| GET | `/api/companies/{id}/movements` | Historial de la empresa, 10 por página. Acepta `?part_id=` para ver una sola pieza |

### Stock de una pieza en una empresa 🔒

| Método | Ruta | Descripción |
| --- | --- | --- |
| PUT | `/api/companies/{company}/parts/{part}` | Poner o cambiar el stock. Body: `{"stock": 40, "min_stock": 8}` (`min_stock` es opcional, máximo 1,000,000 los dos). Si la pieza no estaba en la empresa, la agrega. Si el stock cambia, anota un `ajuste` |
| DELETE | `/api/companies/{company}/parts/{part}` | Quitar la pieza de la empresa (204). La pieza no se borra. Si aún tenía stock, anota un `ajuste` a 0 |
| POST | `/api/companies/{company}/parts/{part}/movements` | Registrar un movimiento (201). Body: `{"type": "entrada", "quantity": 5, "note": "Compra"}`. `type` es `entrada`, `salida` o `ajuste`; `note` es opcional. Una salida mayor al stock, o una pieza o empresa desactivada, responde 422 |

### Alertas de bajo stock 🔒

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/stock-alerts` | Piezas con `stock < min_stock`, 10 por página, las que más faltan primero. Acepta `?company_id=` y `?page=` |
| GET | `/api/stock-alerts/summary` | Total de alertas y cuántas tiene cada empresa |

> En PowerShell manda siempre el header `Accept: application/json` y, en las rutas 🔒, el token:
>
> ```powershell
> $login = Invoke-RestMethod -Method Post -Uri http://localhost:8000/api/login `
>   -Headers @{ Accept = 'application/json' } `
>   -ContentType 'application/json' -Body '{"email":"test@example.com","password":"password"}'
> $h = @{ Accept = 'application/json'; Authorization = "Bearer $($login.token)" }
> Invoke-RestMethod -Uri http://localhost:8000/api/parts -Headers $h
> ```
>
> Sobre el `Accept`: si no lo mandas, cuando la validación falla Laravel responde con una redirección en vez del error 422 en JSON.

## Pruebas que he hecho

### En `php artisan tinker`

- Agregar piezas a una empresa con `attach` y cambiar su stock con `updateExistingPivot`. ✅
- Intentar agregar la misma pieza dos veces a la misma empresa: la base de datos lo **rechazó** gracias al `unique`. ✅
- Consultar la relación en los dos sentidos (las piezas de una empresa y las empresas de una pieza). ✅
- Sumar el stock con `withSum`: el balero dio 27, y después de agregarlo a más empresas dio **147 = 40 + 24 + 83**. ✅

### Seeders

- `php artisan db:seed` corrió sin errores y creó piezas, empresas y stock. ✅

### API con PowerShell (`Invoke-RestMethod`)

| Prueba | Resultado esperado | ✔ |
| --- | --- | --- |
| `GET /api/companies` | Lista de empresas | ✅ |
| `GET /api/companies/1` | Empresa con sus piezas | ✅ |
| `GET /api/companies/999` | 404 | ✅ |
| `POST /api/companies` con datos correctos | 201 | ✅ |
| `POST` con RFC repetido | 422 | ✅ |
| `POST` sin nombre | 422 | ✅ |
| `POST` con RFC muy corto | 422 | ✅ |
| `PUT /api/companies/{id}` | 200 | ✅ |
| `PUT` con un RFC que ya usa otra empresa | 422 | ✅ |
| `DELETE /api/companies/{id}` | 204 | ✅ |
| `PUT /api/companies/1/parts/3` con `{"stock":40,"min_stock":8}` | 200, stock actualizado | ✅ |
| `PUT` con `{"stock":-5}` | 422 | ✅ |

### Tests automáticos (Pest)

`php artisan test` corre 87 pruebas:

| Archivo | Pruebas | Qué revisa |
| --- | --- | --- |
| `PartApiTest.php` | 18 | Crear, listar, paginar, buscar, `?all=1`, editar y borrar piezas; validaciones (datos faltantes, SKU repetido, precio negativo o mayor al máximo); 404; que `quantity` sea la suma del stock; que no se borre una pieza con stock o historial |
| `CompanyApiTest.php` | 18 | CRUD de empresas, RFC único y de largo correcto, paginación y búsqueda, poner/cambiar/quitar stock, límite de 1,000,000, que `quantity` se recalcule; que no se borre una empresa con stock o historial |
| `AuthApiTest.php` | 10 | Login correcto (con mensajes en español), con contraseña o correo equivocados y sin datos (422); 401 sin token o con un token inventado; `/api/user`; logout que invalida el token; que los tokens caduquen; que el usuario de prueba no se cree fuera de local |
| `StockMovementApiTest.php` | 17 | Entradas, salidas y ajustes; que no quede stock negativo ni pase de 1,000,000; quién hizo el movimiento; que editar o quitar stock anote un ajuste; historial por empresa y por pieza |
| `StockAlertApiTest.php` | 10 | Que solo salgan las piezas bajo el mínimo, el orden, el filtro `?company_id=` y el resumen |
| `DeactivateApiTest.php` | 11 | Desactivar y reactivar piezas y empresas, el filtro `?status=`, que no acepten movimientos, que se puedan quitar de una empresa y que no salgan en las alertas |
| `ExampleTest.php` (Feature y Unit) | 3 | Los ejemplos que trae Laravel |

### Frontend

- `vue-tsc` (revisión de tipos de TypeScript): sin errores. ✅
- Pantallas de Empresas, paginación y login: **pendiente probarlas en el navegador**.

## Próximos pasos de aprendizaje

- [x] CRUD básico de piezas (API + frontend)
- [x] Control de versiones con Git y GitHub
- [x] Empresas con stock por pieza (relación muchos a muchos)
- [x] Separar la lógica en Services, Resources y Form Requests
- [x] Factories y seeders
- [x] Nuevo diseño del frontend con menú lateral y pantallas de Empresas
- [x] Paginación y búsqueda en el servidor
- [x] Tests automáticos con Pest (87 pruebas)
- [x] Login con Laravel Sanctum (tokens Bearer)
- [x] Probar en el navegador las pantallas de Empresas, la paginación y el login
- [x] Movimientos de inventario (entradas, salidas, ajustes e historial)
- [x] Alertas de bajo stock con su pantalla y badge en el menú
- [x] Revisión del código: borrado seguro, tokens que caducan, limpieza de comentarios, Pint y Prettier
- [x] Límites de precio y stock, mensajes en español y errores claros en Vue
- [x] **Desactivar en vez de borrar** piezas y empresas (que se oculten pero conserven su historial)
- [x] Revisión de datos sensibles: `UserResource`, MySQL solo en `127.0.0.1`, usuario de prueba solo en local, `/api/ping` sin versión de PHP
- [ ] **Roles** de usuario (por ejemplo, quién puede borrar o hacer ajustes)
- [ ] **Exportar a Excel** el inventario, el historial o las alertas
- [ ] Pantalla para registrar usuarios nuevos (ahora solo existe el de prueba)
- [ ] Tests del frontend (por ejemplo con Vitest)
