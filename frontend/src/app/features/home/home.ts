import { Component, inject } from '@angular/core';

import { AuthState } from '../../core/auth/auth-state.service';

@Component({
  selector: 'app-home',
  imports: [],
  templateUrl: './home.html',
  styleUrl: './home.scss',
})
export class Home {
  readonly authState = inject(AuthState);
}