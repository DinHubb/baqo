import { CITY_TIME_ZONE } from '@/lib/format';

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

const valueLabels: Record<string, Record<string, string>> = {
    status: statusLabels,
    gender: { male: 'Мужчина', female: 'Женщина' },
    age_group: { adult: 'Взрослый', child: 'Ребёнок' },
    pickup_location: { home: 'Дом', hospital: 'Больница', morgue: 'Морг' },
    janaza_prayer: { zuhr: 'Пешин', asr: 'Аср' },
};

const dateFormat = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'short' });
const dateTimeFormat = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: CITY_TIME_ZONE,
});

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
        return dateTimeFormat.format(new Date(value));
    }

    if (field === 'died_on') {
        return dateFormat.format(new Date(value));
    }

    return valueLabels[field]?.[value] ?? String(value);
}
