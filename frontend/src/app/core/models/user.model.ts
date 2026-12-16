export type Role = 'admin' | 'user';

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
  createdAt: string | null;
}

export interface UserWithCounts extends User {
  taskCounts: { total: number; todo: number; inProgress: number; done: number };
}

export interface AuditLog {
  id: number;
  action: string;
  entityType: string;
  entityId: number | null;
  details: Record<string, unknown> | null;
  actorName: string;
  createdAt: string;
}
