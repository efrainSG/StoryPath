import { RenderMode, ServerRoute } from '@angular/ssr';

export const serverRoutes: ServerRoute[] = [
  {
    path: 'stories/:slug',
    renderMode: RenderMode.Server,
  },
  {
    path: 'stories/:slug/read/:sceneKey',
    renderMode: RenderMode.Server,
  },
  {
    path: '**',
    renderMode: RenderMode.Prerender,
  },
];