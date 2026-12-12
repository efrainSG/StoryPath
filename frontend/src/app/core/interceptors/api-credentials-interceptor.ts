import { DOCUMENT, isPlatformBrowser } from '@angular/common';
import { HttpInterceptorFn } from '@angular/common/http';
import { inject, PLATFORM_ID } from '@angular/core';

export const apiCredentialsInterceptor: HttpInterceptorFn = (req, next) => {
  const platformId = inject(PLATFORM_ID);
  const document = inject(DOCUMENT);

  // Las cookies de autenticación sólo se gestionan desde el navegador.
  if (!isPlatformBrowser(platformId)) {
    return next(req);
  }

  const csrfCookie = document.cookie
    .split('; ')
    .find(cookie => cookie.startsWith('XSRF-TOKEN='));

  let headers = req.headers;

  if (csrfCookie) {
    const token = decodeURIComponent(
      csrfCookie.substring('XSRF-TOKEN='.length),
    );

    headers = headers.set('X-XSRF-TOKEN', token);
  }

  return next(
    req.clone({
      withCredentials: true,
      headers,
    }),
  );
};
