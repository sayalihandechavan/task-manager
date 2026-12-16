import { Component, OnInit, inject, input, output, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { apiErrorMessage } from '../../../core/models/api-error';
import {
  AiSuggestion,
  TASK_CATEGORIES,
  TASK_PRIORITIES,
  TASK_STATUSES,
  Task,
  TaskPayload,
  TaskPriority,
  TaskStatus,
} from '../../../core/models/task.model';
import { TaskService } from '../../../core/services/task.service';
import { ToastService } from '../../../core/services/toast.service';

@Component({
  selector: 'app-task-form',
  imports: [ReactiveFormsModule],
  templateUrl: './task-form.component.html',
  styleUrl: './task-form.component.scss',
})
export class TaskFormComponent implements OnInit {
  private readonly fb = inject(NonNullableFormBuilder);
  private readonly taskService = inject(TaskService);
  private readonly toast = inject(ToastService);

  readonly task = input<Task | null>(null);
  readonly saved = output<Task>();
  readonly closed = output<void>();

  protected readonly statuses = TASK_STATUSES;
  protected readonly priorities = TASK_PRIORITIES;
  protected readonly categories = TASK_CATEGORIES;
  protected readonly today = new Date().toISOString().slice(0, 10);

  protected readonly saving = signal(false);
  protected readonly suggesting = signal(false);
  protected readonly suggestion = signal<AiSuggestion | null>(null);
  protected readonly error = signal<string | null>(null);

  protected readonly form = this.fb.group({
    title: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(150)]],
    description: ['', [Validators.maxLength(2000)]],
    status: ['todo' as TaskStatus, Validators.required],
    priority: ['medium' as TaskPriority, Validators.required],
    category: [''],
    dueDate: [''],
  });

  ngOnInit(): void {
    const task = this.task();
    if (task) {
      this.form.setValue({
        title: task.title,
        description: task.description ?? '',
        status: task.status,
        priority: task.priority,
        category: task.category ?? '',
        dueDate: task.dueDate ?? '',
      });
    }
  }

  protected invalid(name: keyof typeof this.form.controls): boolean {
    const control = this.form.controls[name];
    return control.touched && control.invalid;
  }

  suggest(): void {
    const { title, description } = this.form.getRawValue();
    if (this.form.controls.title.invalid) {
      this.form.controls.title.markAsTouched();
      return;
    }

    this.suggesting.set(true);
    this.taskService.suggest(title.trim(), description.trim() || null).subscribe({
      next: (suggestion) => {
        this.suggestion.set(suggestion);
        this.form.patchValue({ priority: suggestion.priority, category: suggestion.category });
        this.suggesting.set(false);
      },
      error: (err) => {
        this.toast.error(apiErrorMessage(err, 'Could not get a suggestion.'));
        this.suggesting.set(false);
      },
    });
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const raw = this.form.getRawValue();
    const payload: TaskPayload = {
      title: raw.title.trim(),
      description: raw.description.trim() || null,
      status: raw.status,
      priority: raw.priority,
      category: raw.category || null,
      dueDate: raw.dueDate || null,
    };

    const existing = this.task();
    const request$ = existing ? this.taskService.update(existing.id, payload) : this.taskService.create(payload);

    this.saving.set(true);
    this.error.set(null);
    request$.subscribe({
      next: (task) => {
        this.toast.success(existing ? 'Task updated.' : 'Task created.');
        this.saved.emit(task);
      },
      error: (err) => {
        this.error.set(apiErrorMessage(err, 'Could not save the task.'));
        this.saving.set(false);
      },
    });
  }
}
