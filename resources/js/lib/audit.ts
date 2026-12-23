import { roleLabel } from '@/lib/roles';

/** Human-readable Russian labels for audit events. */
const eventLabels: Record<string, string> = {
    created: 'Создание',
    updated: 'Изменение данных',
    deleted: 'Удаление',
    role_changed: 'Смена роли',
    password_changed: 'Смена пароля',
};

const fieldLabels: Record<string, string> = {
    name: 'Имя',
    email: 'Email',
    role: 'Роль',
};

export function eventLabel(event: string | null): string {
    return event ? (eventLabels[event] ?? event) : '—';
}

export function fieldLabel(field: string): string {
    return fieldLabels[field] ?? field;
}

export function changeValue(field: string, value: string | null): string {
    return field === 'role' ? roleLabel(value) : (value ?? '—');
}
