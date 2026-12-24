import {
    BarChart3,
    ClipboardList,
    Clock,
    CreditCard,
    Handshake,
    HardHat,
    Headphones,
    HeartHandshake,
    LayoutGrid,
    MessageSquare,
    ScrollText,
    Tent,
    Truck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { dashboard, page } from '@/routes/crm';
import { index as applicationsIndex } from '@/routes/crm/applications';
import { index as auditIndex } from '@/routes/crm/audit';
import { index as feedbackIndex } from '@/routes/crm/feedback';
import { index as prayerTimesIndex } from '@/routes/crm/prayer-times';
import { index as usersIndex } from '@/routes/crm/users';
import type { CrmNavGroup } from '@/types';

/**
 * Admin navigation grouped by area, filtered to what the current user may see.
 * Items without a `permission` are always visible; empty groups are dropped.
 */
export function useCrmNav() {
    const { can } = useAuth();

    const groups: CrmNavGroup[] = [
        {
            label: 'Основное',
            items: [
                { title: 'Дашборд', href: dashboard(), icon: LayoutGrid, permission: 'view dashboard' },
                { title: 'Заявки', href: applicationsIndex(), icon: ClipboardList, permission: 'view applications' },
            ],
        },
        {
            label: 'Операции',
            items: [
                { title: 'Диспетчерская', href: page('dispatch'), icon: Headphones, permission: 'view dispatch' },
                { title: 'Груз 200', href: page('cargo200'), icon: Truck, permission: 'view cargo200' },
                { title: 'Обратная связь', href: feedbackIndex(), icon: MessageSquare, permission: 'view feedback' },
            ],
        },
        {
            label: 'Персонал',
            items: [
                { title: 'Бригады и персонал', href: page('brigades'), icon: HardHat, permission: 'view brigades' },
                { title: 'Поставщики', href: page('suppliers'), icon: Handshake, permission: 'view suppliers' },
            ],
        },
        {
            label: 'Ресурсы',
            items: [
                { title: 'Аренда', href: page('rent'), icon: Tent, permission: 'view rent' },
                { title: 'Подписки и фонд', href: page('subscriptions'), icon: HeartHandshake, permission: 'view subscriptions' },
            ],
        },
        {
            label: 'Финансы',
            items: [
                { title: 'Оплата', href: page('payments'), icon: CreditCard, permission: 'view payments' },
                { title: 'Отчёты и KPI', href: page('reports'), icon: BarChart3, permission: 'view reports' },
            ],
        },
        {
            label: 'Администрирование',
            items: [
                { title: 'Пользователи', href: usersIndex(), icon: Users, permission: 'manage users' },
                { title: 'Время намазов', href: prayerTimesIndex(), icon: Clock, permission: 'manage prayer times' },
                { title: 'Журнал действий', href: auditIndex(), icon: ScrollText, permission: 'view audit' },
            ],
        },
    ];

    const visibleGroups = computed<CrmNavGroup[]>(() =>
        groups
            .map((group) => ({
                ...group,
                items: group.items.filter((item) => !item.permission || can(item.permission)),
            }))
            .filter((group) => group.items.length > 0),
    );

    return { visibleGroups };
}
