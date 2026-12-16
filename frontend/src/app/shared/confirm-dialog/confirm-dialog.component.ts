import { Component, input, output } from '@angular/core';

@Component({
  selector: 'app-confirm-dialog',
  template: `
    <div class="modal-backdrop" (click)="cancel.emit()">
      <div class="modal confirm" role="dialog" aria-modal="true" (click)="$event.stopPropagation()">
        <div class="modal-body">
          <div class="icon">!</div>
          <h3>{{ title() }}</h3>
          <p>{{ message() }}</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" (click)="cancel.emit()" [disabled]="busy()">Cancel</button>
          <button type="button" class="btn btn-danger" (click)="confirm.emit()" [disabled]="busy()">
            @if (busy()) { <span class="spinner"></span> }
            {{ confirmLabel() }}
          </button>
        </div>
      </div>
    </div>
  `,
  styles: `
    .confirm { width: min(420px, 100%); text-align: center; }
    .modal-body { padding-top: 1.75rem; }
    .icon { width: 48px; height: 48px; margin: 0 auto 1rem; border-radius: 50%; background: #fee2e2; color: var(--danger);
      display: grid; place-items: center; font-weight: 800; font-size: 1.3rem; }
    p { color: var(--muted); margin: .5rem 0 0; }
    .modal-footer { justify-content: center; }
  `,
})
export class ConfirmDialogComponent {
  readonly title = input('Are you sure?');
  readonly message = input('');
  readonly confirmLabel = input('Delete');
  readonly busy = input(false);
  readonly confirm = output<void>();
  readonly cancel = output<void>();
}
