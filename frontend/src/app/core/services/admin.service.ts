import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { AuditLog, UserWithCounts } from '../models/user.model';

@Injectable({ providedIn: 'root' })
export class AdminService {
  private readonly http = inject(HttpClient);

  users(): Observable<UserWithCounts[]> {
    return this.http.get<{ data: UserWithCounts[] }>('/api/admin/users').pipe(map((res) => res.data));
  }

  auditLogs(): Observable<AuditLog[]> {
    return this.http.get<{ data: AuditLog[] }>('/api/admin/audit-logs').pipe(map((res) => res.data));
  }
}
