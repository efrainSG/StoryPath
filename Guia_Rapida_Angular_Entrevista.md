# Angular para tu entrevista: guía exprés de una hora

## Tu respuesta de presentación

> «Mi fuerte es el back-end con .NET. En Angular he trabajado con componentes standalone, formularios reactivos, consumo de APIs REST, rutas, servicios e interceptores. En mi proyecto personal StoryPath estoy reforzando la arquitectura moderna de Angular con signals, SSR y control de sesión.»

Si te hacen una pregunta que no dominas:

> «No lo he usado en producción; entiendo el concepto y lo explicaría así. Lo validaría con la documentación y una prueba antes de aplicarlo.»

---

## Plan de repaso: 60 minutos

| Tiempo | Prioridad |
|---|---|
| 0-10 min | Arquitectura, componentes y plantillas |
| 10-20 min | Signals, control de flujo y comunicación |
| 20-30 min | Servicios, HttpClient e interceptores |
| 30-40 min | RxJS, rutas y formularios |
| 40-50 min | Autenticación, SSR, rendimiento y pruebas |
| 50-60 min | Contesta las 15 preguntas en voz alta |

---

# 1. Mapa mental de Angular

Angular es un framework de TypeScript para crear SPA. Incluye:

- **Router:** navegación sin recargar la página.
- **HttpClient:** comunicación con APIs REST.
- **Reactive Forms:** formulario y validación declarativa en TypeScript.
- **DI:** creación y distribución de servicios.
- **Signals:** estado reactivo moderno.
- **SSR/hydration:** HTML creado en el servidor y reutilizado en el navegador.

Comparación útil con .NET:

| Angular | .NET |
|---|---|
| Componente | Controller + Vista |
| Servicio `@Injectable` | Clase registrada en DI |
| Interceptor HTTP | Middleware o DelegatingHandler |
| Guard de ruta | `[Authorize]`, pero solo UX en Angular |
| `app.config.ts` | Configuración de servicios y middleware |
| Observable | Similar a IObservable; no idéntico a Task |

`[Authorize]` no protege por sí solo un API. El back-end siempre debe validar permisos.

---

# 2. Componentes standalone

Desde Angular moderno los componentes son standalone por defecto:

```ts
@Component({
  selector: 'app-catalog',
  imports: [RouterLink],
  templateUrl: './catalog.html',
  styleUrl: './catalog.scss',
})
export class Catalog {}
```

Un componente incluye:

1. Clase TypeScript: estado y lógica.
2. Plantilla HTML: presentación.
3. Estilos: CSS/SCSS.
4. Metadatos `@Component`: selector, imports y archivos.

Ejemplo real: `Catalog` consume `StoryService`, muestra loading/error/vacío y administra paginación.

Ver [catalog.ts](./frontend/src/app/features/stories/catalog/catalog.ts) y [catalog.html](./frontend/src/app/features/stories/catalog/catalog.html).

---

# 3. Plantillas y binding

| Tipo | Sintaxis | Dirección |
|---|---|---|
| Interpolación | `{{ nombre }}` | Clase → vista |
| Propiedad | `[disabled]="isLoading()"` | Clase → vista |
| Evento | `(click)="save()"` | Vista → clase |
| Dos vías | `[(ngModel)]="nombre"` | Ambas |

Control de flujo moderno:

```html
@if (isLoading()) {
  <p>Cargando...</p>
} @else if (errorMessage()) {
  <p>{{ errorMessage() }}</p>
} @else {
  @for (story of stories(); track story.id) {
    <article>{{ story.current_published_version.title }}</article>
  } @empty {
    <p>Sin historias</p>
  }
}
```

`track` permite a Angular identificar elementos y actualizar solo los necesarios. En código antiguo se usan `*ngIf`, `*ngFor` y `trackBy`.

---

# 4. Signals

Un signal contiene un valor reactivo:

```ts
readonly isLoading = signal(false);
readonly stories = signal<Story[]>([]);

this.isLoading.set(true);
this.stories.set(response.data);
this.stories.update(list => [...list, story]);
```

Lectura obligatoria con paréntesis:

```html
{{ isLoading() }}
```

## computed y effect

```ts
const price = signal(100);
const quantity = signal(2);
const total = computed(() => price() * quantity());
```

- `computed`: deriva estado. Es la opción para totales, filtros y valores calculados.
- `effect`: ejecuta efectos secundarios como logs o `localStorage`.
- `linkedSignal`: estado editable que puede reinicializarse cuando cambia su origen.

Nunca mutes objetos o arreglos internos. Crea una nueva referencia.

## Signals y RxJS

| Signals | RxJS |
|---|---|
| Valor actual síncrono | Flujo de eventos en el tiempo |
| No requiere suscripción | Requiere suscripción o async pipe |
| Estado de UI | HTTP, temporizadores, búsquedas |

---

# 5. Comunicación entre componentes

Regla: los datos bajan mediante `input()` y los eventos suben mediante `output()`.

```ts
readonly story = input.required<Story>();
readonly selected = output<number>();
```

```html
<app-card
  [story]="story"
  (selected)="open($event)">
</app-card>
```

Sintaxis anterior:

```ts
@Input() story!: Story;
@Output() selected = new EventEmitter<number>();
```

Para componentes sin relación directa usa un servicio compartido. Para acceder a un hijo usa `viewChild()`; antes se usaba `@ViewChild`.

---

# 6. Servicios e inyección de dependencias

Los componentes muestran estado y gestionan interacción. Los servicios contienen lógica reutilizable y acceso HTTP.

```ts
@Injectable({ providedIn: 'root' })
export class StoryService {
  private readonly http = inject(HttpClient);

  getStories(page = 1) {
    return this.http.get<PaginatedResponse<Story>>(
      '/api/v1/stories',
      { params: { page } },
    );
  }
}
```

`providedIn: 'root'` registra un singleton en la aplicación y permite tree-shaking. `inject()` es la forma moderna de DI.

Usos reales del proyecto:

- `StoryService`: obtiene catálogo y detalle.
- `AuthService`: login, registro, logout y usuario actual.
- `AuthState`: conserva al usuario con signals.
- `CsrfService`: obtiene la cookie CSRF de Sanctum.

Ver [story.service.ts](./frontend/src/app/core/services/story.service.ts) y [auth-state.service.ts](./frontend/src/app/core/auth/auth-state.service.ts).

---

# 7. HttpClient e interceptores

`HttpClient` devuelve Observables fríos: la petición no ocurre hasta que el código se subscribe.

```ts
this.storyService.getStories().subscribe({
  next: response => this.stories.set(response.data),
  error: error => this.errorMessage.set('No fue posible cargar'),
  complete: () => this.isLoading.set(false),
});
```

Un interceptor añade comportamiento común a todas las peticiones:

- cookies;
- token Bearer;
- encabezados CSRF;
- manejo global de errores;
- logs.

En StoryPath, el interceptor:

1. solo añade credenciales en navegador;
2. lee `XSRF-TOKEN` de las cookies;
3. agrega `X-XSRF-TOKEN`;
4. configura `withCredentials: true`.

Ver [api-credentials-interceptor.ts](./frontend/src/app/core/interceptors/api-credentials-interceptor.ts).

No guardes secretos ni claves privadas en Angular.

---

# 8. RxJS imprescindible

Operadores clave:

| Operador | Uso |
|---|---|
| `map` | Transformar el valor emitido |
| `tap` | Efecto lateral, por ejemplo actualizar estado |
| `catchError` | Reemplazar o transformar el error |
| `finalize` | Ejecutar limpieza siempre |
| `switchMap` | Cancelar la petición anterior |
| `mergeMap` | Ejecutar varias en paralelo |
| `concatMap` | Ejecutarlas en cola |
| `exhaustMap` | Ignorar solicitudes nuevas mientras una está activa |
| `forkJoin` | Esperar a varias peticiones; como `Task.WhenAll` |
| `combineLatest` | Combinar los últimos valores |

Ejemplos del proyecto:

```ts
this.csrfService.initialize().pipe(
  switchMap(() => this.authService.login(credentials)),
  switchMap(() => this.authService.me()),
  tap(user => this.authState.setUser(user)),
  finalize(() => this.isSubmitting = false),
).subscribe();
```

Usa `switchMap` para búsquedas. Usa `concatMap` para guardados que deben conservar el orden. Usa `exhaustMap` para prevenir doble clic.

Evita fugas con `takeUntilDestroyed()`, `async pipe` o `toSignal()`.

---

# 9. Rutas

```ts
export const routes: Routes = [
  { path: '', loadComponent: () => import('./features/home/home').then(m => m.Home) },
  { path: 'stories', loadComponent: () => import('./features/stories/catalog/catalog').then(m => m.Catalog) },
  { path: 'stories/:slug', loadComponent: () => import('./features/stories/detail/detail').then(m => m.Detail) },
  { path: '**', redirectTo: '' },
];
```

Conceptos:

- `router-outlet`: muestra el componente asociado a la ruta.
- `routerLink`: navegación declarativa.
- parámetro dinámico: `:slug`.
- `ActivatedRoute.snapshot.paramMap.get('slug')`.
- `loadComponent`: lazy loading de un componente.
- wildcard `**`: siempre al final.

La ruta activa se lee con `ActivatedRoute` o con `withComponentInputBinding()`.

Ver [app.routes.ts](./frontend/src/app/app.routes.ts).

---

# 10. Formularios reactivos

```ts
readonly loginForm = this.fb.nonNullable.group({
  email: ['', [Validators.required, Validators.email]],
  password: ['', [Validators.required]],
});

onSubmit() {
  this.loginForm.markAllAsTouched();
  if (this.loginForm.invalid) return;

  const credentials = this.loginForm.getRawValue();
}
```

- Template-driven: más simple; usa `ngModel`.
- Reactive: recomendado para validaciones complejas y pruebas.
- Signal Forms: API moderna basada en signals disponible en versiones recientes.

En StoryPath, login usa `ReactiveFormsModule`, validadores, mensajes por campo y tratamiento de errores HTTP 401/422. El registro agrega longitud mínima y un validador personalizado para confirmar contraseña.

Ver [login.ts](./frontend/src/app/features/auth/login/login.ts) y [register.ts](./frontend/src/app/features/auth/register/register.ts).

---

# 11. Autenticación

Flujo real de StoryPath:

1. `CsrfService.initialize()` obtiene la cookie CSRF.
2. `AuthService.login()` ejecuta el POST.
3. `AuthService.me()` obtiene el usuario actual.
4. `AuthState.setUser()` actualiza el signal.
5. `App` solo inicializa autenticación si está en navegador.
6. `AuthState.logout()` cierra sesión y limpia el usuario.

Preguntas importantes:

- El interceptor agrega cookies y CSRF.
- El guard controla navegación, pero no reemplaza autorización en el API.
- SSR no debe leer cookies o estado exclusivo del navegador.
- Para OIDC/Keycloak: Authorization Code + PKCE, callback, token, renovación e interceptor.

Ver [app.ts](./frontend/src/app/app.ts) y [auth-state.service.ts](./frontend/src/app/core/auth/auth-state.service.ts).

---

# 12. SSR, hydration y rutas SSR

Angular SSR genera HTML en el servidor. **Hydration** reutiliza ese HTML y adjunta comportamiento sin volver a pintar toda la página.

En StoryPath:

- `stories/:slug` usa `RenderMode.Server`.
- las demás rutas se prerenderizan.
- `provideClientHydration(withEventReplay())` activa hydration y replay de eventos.

Ver [app.routes.server.ts](./frontend/src/app/app.routes.server.ts).

Limitación importante: algunas APIs del navegador solo existen en el navegador. El proyecto usa `isPlatformBrowser` antes de inicializar autenticación y en el interceptor.

---

# 13. Detección de cambios y rendimiento

Antes de v21, Zone.js notificaba cambios después de eventos, timers y HTTP. Angular modernizado puede usar **zoneless** y OnPush es el comportamiento moderno por defecto.

Puntos clave:

- `signals` indican dependencias reactivas.
- `OnPush` reduce revisiones del árbol.
- `track` evita recrear DOM innecesario.
- lazy loading reduce el JavaScript inicial.
- `@defer` descarga contenido al acercarse o hacerse visible.
- no ejecutes cálculos costosos innecesarios en la plantilla.

Seguridad:

- Angular sanitiza HTML interpolado.
- evita `bypassSecurityTrustHtml` salvo una necesidad muy justificada.
- sanitiza y valida entrada aunque Angular lo haga en UI.
- el API debe validar autorización.

---

# 14. Ciclo de vida

| Hook | Momento |
|---|---|
| `constructor` | Crear e inyectar; los inputs aún pueden no estar disponibles |
| `ngOnChanges` | Cambió un input |
| `ngOnInit` | Inicialización, inputs disponibles |
| `ngAfterViewInit` | Vista e hijos disponibles |
| `ngOnDestroy` | Liberar recursos |

En StoryPath:

- `Catalog.ngOnInit()` carga el catálogo.
- `Detail.ngOnInit()` lee el slug y carga el detalle.
- `App.ngOnInit()` inicializa autenticación solo en navegador.

Usa `DestroyRef` o `takeUntilDestroyed()` para cancelar suscripciones manuales.

---

# 15. Pruebas

Angular moderno usa Vitest por defecto. Herramientas importantes:

```ts
TestBed.configureTestingModule({
  providers: [
    provideHttpClient(),
    provideHttpClientTesting(),
  ],
});
```

Prueba:

- creación del componente;
- rendering con observables;
- validaciones de formularios;
- navegación;
- respuestas 401/422;
- interceptor con credenciales;
- señal de loading;
- HTTP con `expectOne` y `flush`;
- siempre llamar `http.verify()`.

Para E2E usa Playwright o Cypress. Protractor está descontinuado.

---

# 16. Preguntas frecuentes con respuesta corta

1. **¿Standalone?** Componente que declara sus dependencias en `imports`, sin NgModule.
2. **¿Componente vs directiva?** El componente tiene plantilla propia; la directiva modifica elementos existentes.
3. **¿Constructor vs ngOnInit?** Constructor crea e inyecta; `ngOnInit` inicializa con inputs disponibles.
4. **¿Signal vs Observable?** Signal expone valor actual; Observable representa eventos en el tiempo.
5. **¿computed vs effect?** `computed` calcula estado derivado; `effect` ejecuta una acción externa.
6. **¿Por qué no actualiza al hacer push a un arreglo?** Es mutación. Una actualización reactiva necesita una nueva referencia.
7. **¿switchMap vs mergeMap?** `switchMap` cancela la anterior; `mergeMap` mantiene todas activas.
8. **¿Cómo evitas fugas?** Async pipe, `takeUntilDestroyed()`, `toSignal()` y limpieza en `ngOnDestroy`.
9. **¿Cómo compartes estado?** Servicio compartido con signals privados y acceso de solo lectura.
10. **¿Qué hace un guard?** Controla navegación; no protege datos por sí solo.
11. **¿Qué hace un interceptor?** Agrega lógica transversal a peticiones y respuestas.
12. **¿Qué es lazy loading?** Descargar una ruta o componente solo cuando se necesita.
13. **¿Qué es un pipe?** Transformación reutilizable en la plantilla.
14. **¿Pipe puro?** Solo se recalcula si cambia el valor o su referencia.
15. **¿Qué es hydration?** Reutilizar HTML generado por SSR y adjuntar interactividad.
16. **¿Qué es AOT?** Compilar plantillas y TypeScript durante el build, no en el navegador.
17. **¿Qué es un servicio singleton?** Una instancia compartida para toda la aplicación.
18. **¿Qué es OnPush?** Estrategia que limita cuándo Angular revisa un componente.
19. **¿Dónde harías autorización?** Principalmente en el API; el router solo mejora UX.
20. **¿Cómo probarías un servicio HTTP?** `HttpClientTesting`, `expectOne()`, `flush()` y `verify()`.

---

# 17. Tu discurso de arquitectura de StoryPath

Puedes explicar el proyecto así:

> «StoryPath está dividido por rutas standalone y funcionalidad. Los componentes usan servicios para la comunicación HTTP. `StoryService` define los modelos y llamadas al API; `AuthState` centraliza el usuario mediante signals. Los formularios reactivos validan en cliente, y el API sigue siendo la autoridad de validación. Un interceptor configura cookies y el token CSRF para Sanctum. El detalle por slug usa SSR, mientras que el resto de rutas se prerenderiza.»

Esto demuestra:

- Angular moderno;
- separación de responsabilidades;
- consumo REST;
- formularios;
- autenticación;
- SSR;
- lazy loading;
- TypeScript;
- conocimientos de seguridad.

---

# 18. Checklist de los últimos 5 minutos

- [ ] Entiendo la diferencia entre componente, servicio, directiva y pipe.
- [ ] Sé explicar `signal`, `computed` y `effect`.
- [ ] Sé cuándo usar `switchMap`, `mergeMap`, `concatMap` y `exhaustMap`.
- [ ] Conozco el flujo de datos: datos bajan, eventos suben.
- [ ] Sé cuándo y por qué usar `providedIn: 'root'`.
- [ ] Entiendo cookies, CSRF y `withCredentials`.
- [ ] Sé que un guard no protege el API.
- [ ] Puedo explicar lazy loading y SSR/hydration.
- [ ] Tengo dos ejemplos reales de StoryPath.
- [ ] Reconozco la sintaxis moderna y puedo decir que también he visto NgModules, `*ngIf`, `*ngFor` e `@Input()/@Output()`.

**Si solo recuerdas una frase:** Angular moderno separa UI, estado reactivo y comunicación HTTP; los componentes muestran datos, los servicios encapsulan lógica y el API sigue siendo la autoridad de negocio y seguridad.
