import { Component, inject } from '@angular/core';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-toast',
  template: `
    <div class="toast-stack">
      @for (toast of toastService.toasts(); track toast.id) {
        <div class="toast" [class]="'toast toast-' + toast.type" role="status">
          <span class="dot"></span>
          <span class="msg">{{ toast.message }}</span>
          <button type="button" (click)="toastService.dismiss(toast.id)" aria-label="Dismiss">×</button>
        </div>
      }
    </div>
  `,
  styles: `
    .toast-stack { position: fixed; right: 1.25rem; bottom: 1.25rem; display: flex; flex-direction: column; gap: .6rem; z-index: 100; }
    .toast { display: flex; align-items: center; gap: .7rem; min-width: 260px; max-width: 380px; padding: .8rem 1rem;
      background: #0f172a; color: #fff; border-radius: 12px; box-shadow: var(--shadow); font-size: .9rem; animation: pop .2s ease; }
    .dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .toast-success .dot { background: var(--success); }
    .toast-error .dot { background: var(--danger); }
    .toast-info .dot { background: #60a5fa; }
    .msg { flex: 1; }
    button { background: none; border: 0; color: #94a3b8; font-size: 1.2rem; cursor: pointer; }
  `,
})
export class ToastComponent {
  protected readonly toastService = inject(ToastService);
}
