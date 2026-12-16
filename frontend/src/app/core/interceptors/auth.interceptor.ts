import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';
import { ToastService } from '../services/toast.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const toast = inject(ToastService);

  return next(req.clone({ withCredentials: true })).pipe(
    catchError((err: unknown) => {
      const isAuthCheck = req.url.endsWith('/auth/me') || req.url.endsWith('/auth/login');
      if (err instanceof HttpErrorResponse && err.status === 401 && !isAuthCheck && auth.isLoggedIn()) {
        toast.info('Your session has expired. Please log in again.');
        auth.clearSession();
      }
      return throwError(() => err);
    }),
  );
};
