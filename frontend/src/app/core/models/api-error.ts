import { HttpErrorResponse } from '@angular/common/http';

export interface ApiErrorBody {
  error?: { message?: string; details?: Record<string, string[]> };
}

export function apiErrorMessage(err: unknown, fallback = 'Something went wrong. Please try again.'): string {
  if (err instanceof HttpErrorResponse) {
    if (err.status === 0) {
      return 'Cannot reach the server. Is the API running?';
    }
    const body = err.error as ApiErrorBody | null;
    const details = body?.error?.details;
    if (details) {
      const first = Object.values(details)[0]?.[0];
      if (first) {
        return first;
      }
    }
    return body?.error?.message ?? fallback;
  }
  return fallback;
}

export function apiFieldErrors(err: unknown): Record<string, string[]> {
  if (err instanceof HttpErrorResponse && err.status === 422) {
    return (err.error as ApiErrorBody)?.error?.details ?? {};
  }
  return {};
}
