import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { AuthService } from './auth.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const authService = inject(AuthService);
  const token = authService.jeton();

  // Forcer Accept: application/json pour toutes les requêtes API
  let headers = req.headers.set('Accept', 'application/json');

  if (token && (req.url.includes('/api/v1') || req.url.startsWith('http://127.0.0.1:8000/api/v1'))) {
    headers = headers.set('Authorization', `Bearer ${token}`);
  }

  const cloned = req.clone({ headers });
  return next(cloned);
};

