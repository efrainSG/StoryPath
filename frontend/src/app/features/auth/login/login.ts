import { Component, inject } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { finalize, switchMap, tap } from 'rxjs';
import { AuthState } from '../../../core/auth/auth-state.service';

import { AuthService } from '../../../core/auth/auth.service';
import { CsrfService } from '../../../core/auth/csrf.service';

@Component({
  selector: 'app-login',
  imports: [ReactiveFormsModule],
  templateUrl: './login.html',
  styleUrl: './login.scss',
})
export class Login {
  private readonly fb = inject(FormBuilder);
  private readonly authService = inject(AuthService);
  private readonly csrfService = inject(CsrfService);
  private readonly router = inject(Router);
  private readonly authState = inject(AuthState);

  isSubmitting = false;
  errorMessage = '';

  readonly loginForm = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required]],
  });

  get email() {
    return this.loginForm.controls.email;
  }

  get password() {
    return this.loginForm.controls.password;
  }

  onSubmit(): void {
    this.loginForm.markAllAsTouched();

    if (this.loginForm.invalid || this.isSubmitting) {
      return;
    }

    this.isSubmitting = true;
    this.errorMessage = '';

    const credentials = this.loginForm.getRawValue();

    this.csrfService.initialize()
      .pipe(
        switchMap(() => this.authService.login(credentials)),
        switchMap(() =>
          this.authService.me().pipe(
            tap((user) => this.authState.setUser(user)),
          ),
        ),
        finalize(() => {
          this.isSubmitting = false;
        }),
      )
      .subscribe({
        next: () => {
          this.router.navigateByUrl('/');
        },
        error: (error: HttpErrorResponse) => {
          console.error('Error de inicio de sesión:', error);

          if (error.status === 401) {
            this.errorMessage = 'Correo o contraseña incorrectos.';
          } else if (error.status === 422) {
            this.errorMessage = 'Revisa los datos introducidos.';
          } else {
            this.errorMessage =
              'No fue posible iniciar sesión. Inténtalo nuevamente.';
          }

          this.loginForm.controls.password.reset();
        },
      });
  }
}
