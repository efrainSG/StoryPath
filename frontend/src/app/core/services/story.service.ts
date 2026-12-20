import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';
import { Story } from '../models/story.model';
import { PaginatedResponse } from '../models/paginated-response.model';

import { StoryScene } from '../models/story.model';

@Injectable({
  providedIn: 'root',
})
export class StoryService {
  private readonly http = inject(HttpClient);

  private readonly apiUrl = `${environment.apiUrl}/api/v1/stories`;

  getStories(page: number = 1): Observable<PaginatedResponse<Story>> {
    const params = new HttpParams()
      .set('page', page);

    return this.http.get<PaginatedResponse<Story>>(
      this.apiUrl,
      { params },
    );
  }

  getStoryBySlug(slug: string): Observable<Story> {
    return this.http.get<Story>(
      `${this.apiUrl}/${encodeURIComponent(slug)}`,
    );
  }

  getScene(slug: string, sceneKey: string): Observable<StoryScene> {
    return this.http.get<StoryScene>(
      `${this.apiUrl}/${encodeURIComponent(slug)}/scenes/${encodeURIComponent(sceneKey)}`,
    );
  }
}
