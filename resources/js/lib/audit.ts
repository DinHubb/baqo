import { applicationValue } from '@/lib/applications';
import { roleLabel } from '@/lib/roles';

/** Human-readable Russian labels for audit events. */
const eventLabels: Record<string, string> = {
    created: 'Создание',
    updated: 'Изменение данных',
    deleted: 'Удаление',
    role_changed: 'Смена роли',
    password_changed: 'Смена пароля',
    status_changed: 'Смена статуса',
};

const fieldLabels: Record<string, string> = {
    name: 'Имя',
    email: 'Email',
    role: 'Роль',
    status: 'Статус',
    cancel_reason: 'Причина отмены',
    contact_name: 'Контактное лицо',
    contact_phone: 'Телефон',
    contact_relation: 'Кем приходится',
    deceased_name: 'Имя покойного',
    gender: 'Пол',
    age_group: 'Возраст',
    died_on: 'Дата смерти',
    died_at_time: 'Время смерти',
    pickup_location: 'Откуда забрать',
    address: 'Адрес',
    floor: 'Этаж',
    has_lift: 'Лифт',
    janaza_at: 'Джаназа',
    janaza_prayer: 'Намаз',
    mosque_name: 'Мечеть',
    cemetery_name: 'Кладбище',
    has_plot: 'Родовой участок',
    package_name: 'Пакет',
    total: 'Сумма, сомони',
    zuhr: 'Пешин',
    asr: 'Аср',
    wishes: 'Пожелания',
};

export function eventLabel(event: string | null): string {
    return event ? (eventLabels[event] ?? event) : '—';
}

export function fieldLabel(field: string): string {
    return fieldLabels[field] ?? field;
}

export type ChangeValue = string | number | boolean | null;

export function changeValue(field: string, value: ChangeValue): string {
    return field === 'role'
        ? roleLabel(value as string | null)
        : applicationValue(field, value);
}
