import { DatePipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { forkJoin } from 'rxjs';
import { apiErrorMessage } from '../../../core/models/api-error';
import { AuditLog, UserWithCounts } from '../../../core/models/user.model';
import { AdminService } from '../../../core/services/admin.service';

@Component({
  selector: 'app-admin-dashboard',
  imports: [DatePipe],
  templateUrl: './admin-dashboard.component.html',
  styleUrl: './admin-dashboard.component.scss',
})
export class AdminDashboardComponent implements OnInit {
  private readonly adminService = inject(AdminService);

  protected readonly users = signal<UserWithCounts[]>([]);
  protected readonly logs = signal<AuditLog[]>([]);
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);

  protected readonly totals = computed(() =>
    this.users().reduce(
      (acc, u) => ({
        users: acc.users + 1,
        tasks: acc.tasks + u.taskCounts.total,
        done: acc.done + u.taskCounts.done,
      }),
      { users: 0, tasks: 0, done: 0 },
    ),
  );

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.error.set(null);
    forkJoin({ users: this.adminService.users(), logs: this.adminService.auditLogs() }).subscribe({
      next: ({ users, logs }) => {
        this.users.set(users);
        this.logs.set(logs);
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(apiErrorMessage(err, 'Could not load admin data.'));
        this.loading.set(false);
      },
    });
  }

  percent(part: number, total: number): number {
    return total === 0 ? 0 : (part / total) * 100;
  }
}
