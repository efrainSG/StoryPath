import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';

@Injectable({
  providedIn: 'root',
})
export class CsrfService {
  private readonly http = inject(HttpClient);

  initialize(): Observable<void> {
    return this.http.get<void>(
      `${environment.apiUrl}/sanctum/csrf-cookie`,
    );
  }
}
