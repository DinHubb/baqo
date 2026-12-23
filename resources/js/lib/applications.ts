import type { BadgeVariants } from '@/components/ui/badge';
import { CITY_TIME_ZONE } from '@/lib/format';

/** An application as staff see it; relations are present where the page needs them. */
export type CrmApplication = {
    id: number;
    number: string;
    public_id: string;
    share_id: string;
    status: string;
    next_status: string | null;
    previous_status: string | null;
    cancel_reason: string | null;
    source: string;
    created_at: string | null;
    deceased_name: string | null;
    gender: string;
    age_group: string;
    died_on: string | null;
    died_at_time: string | null;
    pickup_location: string;
    address: string | null;
    latitude: number | null;
    longitude: number | null;
    floor: number | null;
    has_lift: boolean;
    janaza_at: string | null;
    janaza_date: string | null;
    janaza_time: string | null;
    janaza_prayer: string | null;
    mosque_id: number | null;
    mosque?: string | null;
    cemetery_id: number | null;
    cemetery?: string | null;
    has_plot: boolean;
    package_id: number;
    package?: string;
    package_price: number;
    extras?: { id: number; name: string; price: number }[];
    total: number;
    wishes: string | null;
    contact_name: string;
    contact_phone: string;
    contact_relation: string | null;
    history?: {
        id: number;
        status: string;
        user: string | null;
        created_at: string | null;
    }[];
};

export type StaffCatalog = {
    packages: {
        id: number;
        name: string;
        price: number;
        included_extras: number[];
    }[];
    extras: { id: number; name: string; price: number }[];
    mosques: { id: number; name: string; offset: number }[];
    cemeteries: { id: number; name: string }[];
};

export type PrayerDay = { date: string; zuhr: string; asr: string };

/** Human-readable Russian labels for funeral applications. */
export const statusLabels: Record<string, string> = {
    new: 'Новая',
    accepted: 'Принята',
    grave_preparation: 'Могила готовится',
    washers_on_site: 'Гассолы на месте',
    farewell: 'Видолаш',
    at_mosque: 'В мечети',
    completed: 'Погребение завершено',
    cancelled: 'Отменена',
};

export function statusVariant(status: string): BadgeVariants['variant'] {
    switch (status) {
        case 'new':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'completed':
            return 'outline';
        default:
            return 'secondary';
    }
}

export function formatMoney(amount: number): string {
    return `${amount.toLocaleString('ru-RU')} сомони`;
}

export const valueLabels: Record<string, Record<string, string>> = {
    status: statusLabels,
    gender: { male: 'Мужчина', female: 'Женщина' },
    age_group: { adult: 'Взрослый', child: 'Ребёнок' },
    pickup_location: { home: 'Дом', hospital: 'Больница', morgue: 'Морг' },
    janaza_prayer: { zuhr: 'Пешин', asr: 'Аср' },
    source: { site: 'Сайт', phone: 'Телефон' },
};

const dateFormat = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'short' });
const dateTimeFormat = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: CITY_TIME_ZONE,
});

/** Date and time in the city served, wherever the employee is. */
export function formatDateTime(value: string | null): string {
    return value ? dateTimeFormat.format(new Date(value)) : '—';
}

/** Shows a raw application field the way staff read it. */
export function applicationValue(
    field: string,
    value: string | number | boolean | null,
): string {
    if (value === null || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? 'Да' : 'Нет';
    }

    if (field === 'janaza_at') {
        return formatDateTime(String(value));
    }

    if (field === 'died_on') {
        return dateFormat.format(new Date(value));
    }

    return valueLabels[field]?.[value] ?? String(value);
}
