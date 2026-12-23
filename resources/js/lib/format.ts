/** Janaza times are local to the city served, wherever the visitor is. */
export const CITY_TIME_ZONE = 'Asia/Dushanbe';

export function formatTime(date: Date) {
    return date.toLocaleTimeString('ru-RU', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: CITY_TIME_ZONE,
    });
}
