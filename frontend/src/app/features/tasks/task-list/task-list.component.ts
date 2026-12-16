import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { Subject, debounceTime, distinctUntilChanged } from 'rxjs';
import { apiErrorMessage } from '../../../core/models/api-error';
import {
  PageMeta,
  StatusSummary,
  TASK_STATUSES,
  Task,
  TaskStatus,
} from '../../../core/models/task.model';
import { UserWithCounts } from '../../../core/models/user.model';
import { AdminService } from '../../../core/services/admin.service';
import { AuthService } from '../../../core/services/auth.service';
import { TaskService } from '../../../core/services/task.service';
import { ToastService } from '../../../core/services/toast.service';
import { ConfirmDialogComponent } from '../../../shared/confirm-dialog/confirm-dialog.component';
import { TaskFormComponent } from '../task-form/task-form.component';

@Component({
  selector: 'app-task-list',
  imports: [DatePipe, TaskFormComponent, ConfirmDialogComponent],
  templateUrl: './task-list.component.html',
  styleUrl: './task-list.component.scss',
})
export class TaskListComponent implements OnInit {
  private readonly taskService = inject(TaskService);
  private readonly adminService = inject(AdminService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);
  protected readonly auth = inject(AuthService);

  protected readonly statuses = TASK_STATUSES;
  protected readonly skeletonRows = [1, 2, 3, 4, 5];
  protected readonly today = new Date().toISOString().slice(0, 10);

  protected readonly tasks = signal<Task[]>([]);
  protected readonly meta = signal<PageMeta>({ page: 1, limit: 8, total: 0, totalPages: 0 });
  protected readonly summary = signal<StatusSummary>({ todo: 0, 'in-progress': 0, done: 0 });
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);

  protected readonly statusFilter = signal<TaskStatus | ''>('');
  protected readonly userFilter = signal<number | null>(null);
  protected readonly users = signal<UserWithCounts[]>([]);
  protected readonly search = signal('');
  protected readonly page = signal(1);

  protected readonly formOpen = signal(false);
  protected readonly editing = signal<Task | null>(null);
  protected readonly deleting = signal<Task | null>(null);
  protected readonly deleteBusy = signal(false);
  protected readonly updatingId = signal<number | null>(null);

  protected readonly totalTasks = computed(() => {
    const s = this.summary();
    return s.todo + s['in-progress'] + s.done;
  });
  protected readonly completion = computed(() =>
    this.totalTasks() === 0 ? 0 : Math.round((this.summary().done / this.totalTasks()) * 100),
  );
  protected readonly pages = computed(() =>
    Array.from({ length: this.meta().totalPages }, (_, i) => i + 1),
  );

  private readonly searchInput$ = new Subject<string>();

  ngOnInit(): void {
    this.searchInput$
      .pipe(debounceTime(350), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((term) => {
        this.search.set(term);
        this.page.set(1);
        this.loadTasks();
      });

    this.loadTasks();
    this.loadSummary();

    if (this.auth.isAdmin()) {
      this.adminService
        .users()
        .subscribe({ next: (users) => this.users.set(users), error: () => undefined });
    }
  }

  loadTasks(): void {
    this.loading.set(true);
    this.error.set(null);

    this.taskService
      .list({
        status: this.statusFilter(),
        search: this.search(),
        userId: this.userFilter(),
        page: this.page(),
        limit: this.meta().limit,
      })
      .subscribe({
        next: (res) => {
          this.tasks.set(res.data);
          this.meta.set(res.meta);
          this.loading.set(false);
          if (res.data.length === 0 && res.meta.page > 1) {
            this.goToPage(res.meta.page - 1);
          }
        },
        error: (err) => {
          this.error.set(apiErrorMessage(err, 'Could not load tasks.'));
          this.loading.set(false);
        },
      });
  }

  loadSummary(): void {
    this.taskService
      .summary()
      .subscribe({ next: (s) => this.summary.set(s), error: () => undefined });
  }

  onSearch(term: string): void {
    this.searchInput$.next(term.trim());
  }

  filterBy(status: TaskStatus | ''): void {
    this.statusFilter.set(status);
    this.page.set(1);
    this.loadTasks();
  }

  filterByUser(value: string): void {
    this.userFilter.set(value ? Number(value) : null);
    this.page.set(1);
    this.loadTasks();
  }

  goToPage(page: number): void {
    if (page < 1 || page > this.meta().totalPages || page === this.page()) {
      return;
    }
    this.page.set(page);
    this.loadTasks();
  }

  openCreate(): void {
    this.editing.set(null);
    this.formOpen.set(true);
  }

  openEdit(task: Task): void {
    this.editing.set(task);
    this.formOpen.set(true);
  }

  onSaved(): void {
    this.formOpen.set(false);
    this.loadTasks();
    this.loadSummary();
  }

  changeStatus(task: Task, status: string): void {
    const previous = task.status;
    this.updatingId.set(task.id);
    this.patchLocal({ ...task, status: status as TaskStatus });

    this.taskService.updateStatus(task.id, status as TaskStatus).subscribe({
      next: (updated) => {
        this.patchLocal(updated);
        this.updatingId.set(null);
        this.loadSummary();
        this.toast.success('Status updated.');
      },
      error: (err) => {
        this.patchLocal({ ...task, status: previous });
        this.updatingId.set(null);
        this.toast.error(apiErrorMessage(err, 'Could not update status.'));
      },
    });
  }

  confirmDelete(): void {
    const task = this.deleting();
    if (!task) {
      return;
    }
    this.deleteBusy.set(true);
    this.taskService.delete(task.id).subscribe({
      next: () => {
        this.toast.success('Task deleted.');
        this.deleting.set(null);
        this.deleteBusy.set(false);
        this.loadTasks();
        this.loadSummary();
      },
      error: (err) => {
        this.toast.error(apiErrorMessage(err, 'Could not delete the task.'));
        this.deleteBusy.set(false);
      },
    });
  }

  isOverdue(task: Task): boolean {
    return !!task.dueDate && task.status !== 'done' && task.dueDate < this.today;
  }

  private patchLocal(updated: Task): void {
    this.tasks.update((list) => list.map((t) => (t.id === updated.id ? updated : t)));
  }
}
