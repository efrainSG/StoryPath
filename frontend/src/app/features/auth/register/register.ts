import { Component, inject } from '@angular/core';
import {AbstractControl, FormBuilder, ReactiveFormsModule, ValidationErrors, Validators} from '@angular/forms';
import { HttpErrorResponse } from '@angular/common/http';
import { finalize, switchMap } from 'rxjs';
import { AuthService } from '../../../core/auth/auth.service';
import { CsrfService } from '../../../core/auth/csrf.service';


@Component({
  selector: 'app-register',
  imports: [ReactiveFormsModule],
  templateUrl: './register.html',
  styleUrl: './register.scss',
})
export class Register {
  private readonly fb = inject(FormBuilder);
  private readonly authService = inject(AuthService);
  private readonly csrfService = inject(CsrfService);

  isSubmitting = false;
  successMessage = '';
  errorMessage = '';

  readonly registerForm = this.fb.nonNullable.group(
    {
      name: ['', [Validators.required, Validators.maxLength(255)]],
      email: ['', [Validators.required, Validators.email, Validators.maxLength(255)]],
      password: ['', [Validators.required, Validators.minLength(12)]],
      password_confirmation: ['', [Validators.required]],
    },
    {
      validators: this.passwordsMatch,
    },
  );

  private passwordsMatch(
    control: AbstractControl,
  ): ValidationErrors | null {
    const password = control.get('password')?.value;
    const confirmation = control.get('password_confirmation')?.value;

    if (!password || !confirmation) {
      return null;
    }

    return password === confirmation
      ? null
      : { passwordsMismatch: true };
  }

  get name() {
    return this.registerForm.controls.name;
  }

  get email() {
    return this.registerForm.controls.email;
  }

  get password() {
    return this.registerForm.controls.password;
  }

  get passwordConfirmation() {
    return this.registerForm.controls.password_confirmation;
  }

  onSubmit(): void {
    this.registerForm.markAllAsTouched();
    
    if (this.registerForm.invalid || this.isSubmitting) {
      return;
    }
  
    this.isSubmitting = true;
    this.successMessage = '';
    this.errorMessage = '';
  
    const { name, email, password, password_confirmation } =
      this.registerForm.getRawValue();
  
    this.csrfService.initialize()
      .pipe(
        switchMap(() =>
          this.authService.register({
            name,
            email,
            password,
            password_confirmation,
          }),
        ),
        finalize(() => {
          this.isSubmitting = false;
        }),
      )
      .subscribe({
        next: (response) => {
          this.successMessage = `¡Bienvenido, ${response.user.name}! Tu cuenta está lista.`;
          this.registerForm.reset();
        },
        error: (error: HttpErrorResponse) => {
          if (error.status === 422) {
            this.errorMessage =
              error.error?.message ?? 'Revisa los datos del formulario.';
            return;
          }
        
          this.errorMessage =
            'No fue posible completar el registro. Inténtalo nuevamente.';
        },
      });
  }
}
