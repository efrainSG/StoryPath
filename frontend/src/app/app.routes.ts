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
        path: '**',
        redirectTo: '',
    },
];
