import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, firstValueFrom, map, of, tap } from 'rxjs';
import { User } from '../models/user.model';

export interface LoginPayload {
  email: string;
  password: string;
}

export interface RegisterPayload extends LoginPayload {
  name: string;
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  private readonly currentUser = signal<User | null>(null);
  private redirectUrl: string | null = null;

  readonly user = this.currentUser.asReadonly();
  readonly isLoggedIn = computed(() => this.currentUser() !== null);
  readonly isAdmin = computed(() => this.currentUser()?.role === 'admin');

  /** Called once on app start: restores the user from the existing session cookie, if any. */
  restoreSession(): Promise<void> {
    return firstValueFrom(
      this.http.get<{ user: User }>('/api/auth/me').pipe(
        tap(({ user }) => this.currentUser.set(user)),
        map(() => undefined),
        catchError(() => this.http.get('/api/auth/csrf').pipe(map(() => undefined), catchError(() => of(undefined)))),
      ),
    );
  }

  rememberRedirect(url: string): void {
    this.redirectUrl = url;
  }

  /** Returns the page the user tried to open before login (kept out of the URL), then forgets it. */
  takeRedirectUrl(): string {
    const url = this.redirectUrl ?? '/tasks';
    this.redirectUrl = null;
    return url;
  }

  login(payload: LoginPayload): Observable<User> {
    return this.http.post<{ user: User }>('/api/auth/login', payload).pipe(
      map(({ user }) => user),
      tap((user) => this.currentUser.set(user)),
    );
  }

  register(payload: RegisterPayload): Observable<User> {
    return this.http.post<{ user: User }>('/api/auth/register', payload).pipe(
      map(({ user }) => user),
      tap((user) => this.currentUser.set(user)),
    );
  }

  forgotPassword(email: string): Observable<{ message: string; resetUrl?: string }> {
    return this.http.post<{ message: string; resetUrl?: string }>('/api/auth/forgot-password', { email });
  }

  resetPassword(token: string, password: string): Observable<{ message: string }> {
    return this.http.post<{ message: string }>('/api/auth/reset-password', { token, password });
  }

  logout(): void {
    this.http.post('/api/auth/logout', {}).pipe(catchError(() => of(null))).subscribe(() => {
      this.clearSession();
      this.http.get('/api/auth/csrf').subscribe();
    });
  }

  /** Used when the API answers 401 (session expired or logged out elsewhere). */
  clearSession(redirect = true): void {
    this.currentUser.set(null);
    this.redirectUrl = null;
    if (redirect) {
      this.router.navigate(['/login']);
    }
  }
}
