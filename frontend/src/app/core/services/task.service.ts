import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { AiSuggestion, Paginated, StatusSummary, Task, TaskPayload, TaskQuery, TaskStatus } from '../models/task.model';

@Injectable({ providedIn: 'root' })
export class TaskService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = '/api/tasks';

  list(query: TaskQuery): Observable<Paginated<Task>> {
    let params = new HttpParams().set('page', query.page).set('limit', query.limit);
    if (query.status) {
      params = params.set('status', query.status);
    }
    if (query.search?.trim()) {
      params = params.set('search', query.search.trim());
    }
    if (query.userId) {
      params = params.set('userId', query.userId);
    }
    return this.http.get<Paginated<Task>>(this.baseUrl, { params });
  }

  summary(): Observable<StatusSummary> {
    return this.http.get<{ data: StatusSummary }>(`${this.baseUrl}/summary`).pipe(map((res) => res.data));
  }

  create(payload: TaskPayload): Observable<Task> {
    return this.http.post<{ data: Task }>(this.baseUrl, payload).pipe(map((res) => res.data));
  }

  update(id: number, payload: TaskPayload): Observable<Task> {
    return this.http.put<{ data: Task }>(`${this.baseUrl}/${id}`, payload).pipe(map((res) => res.data));
  }

  updateStatus(id: number, status: TaskStatus): Observable<Task> {
    return this.http.patch<{ data: Task }>(`${this.baseUrl}/${id}/status`, { status }).pipe(map((res) => res.data));
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/${id}`);
  }

  suggest(title: string, description: string | null): Observable<AiSuggestion> {
    return this.http
      .post<{ data: AiSuggestion }>('/api/ai/suggest', { title, description })
      .pipe(map((res) => res.data));
  }
}
