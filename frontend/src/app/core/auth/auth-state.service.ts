import { Injectable, computed, inject, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Observable, catchError, finalize, of, shareReplay, tap } from 'rxjs';

import { AuthService, AuthUser } from './auth.service';

@Injectable({
  providedIn: 'root',
})
export class AuthState {
  private readonly authService = inject(AuthService);
  private readonly currentUser = signal<AuthUser | null>(null);
  private initialization$: Observable<AuthUser | null> | null =null;
  private stateVersion = 0;

  readonly user = this.currentUser.asReadonly();

  readonly isAuthenticated = computed(
    () => this.currentUser() !== null,
  );

  readonly isLoading = signal(false);
  readonly isInitialized = signal(false);

  initialize(): Observable<AuthUser | null> {
    if (this.isInitialized()) {
      return of(this.user());
    }

    if (this.initialization$) {
      return this.initialization$;
    }

    const requestVersion = this.stateVersion;

    this.isLoading.set(true);

    this.initialization$ = this.authService.me().pipe(
      tap((user) => {
        if (requestVersion === this.stateVersion) {
          this.currentUser.set(user);
        }
      }),
      catchError((error: HttpErrorResponse) => {
        if (requestVersion === this.stateVersion && error.status === 401) {
          this.currentUser.set(null);
        }

        return of(null);
      }),
      finalize(() => {
        if (requestVersion === this.stateVersion) {
          this.isLoading.set(false);
          this.isInitialized.set(true);
          this.initialization$ = null;
        }
      }),
      shareReplay(1),
    );

    return this.initialization$;
  }

  logout(): Observable<void> {
    return this.authService.logout().pipe(
      tap(() => {
        this.clearUser();
      }),
    );
  }

  setUser(user: AuthUser): void {
    this.stateVersion++;
    this.initialization$ = null;
    this.currentUser.set(user);
    this.isInitialized.set(true);
  }

  clearUser(): void {
    this.stateVersion++;
    this.initialization$ = null;
    this.currentUser.set(null);
    this.isInitialized.set(true);
  }
}
