import { Routes } from '@angular/router';

export const routes: Routes = [
    {
        path: '',
        loadComponent: () => import('./features/home/home').then((m) => m.Home),
    },
    {
    path: 'register',
    loadComponent: () =>
        import('./features/auth/register/register')
        .then((m) => m.Register),
    },
    {
    path: 'login',
    loadComponent: () =>
        import('./features/auth/login/login')
        .then((m) => m.Login),
    },
    {
    path: 'stories',
    loadComponent: () =>
        import('./features/stories/catalog/catalog')
        .then((m) => m.Catalog),
    },
    {
    path: 'stories/:slug',
    loadComponent: () =>
        import('./features/stories/detail/detail').then((m) => m.Detail),
    },
    {
    path: 'stories/:slug/read/:sceneKey',
    loadComponent: () =>
        import('./features/reader/reader').then((m) => m.Reader),
    },
    {
        path: '**',
        redirectTo: '',
    },
];
