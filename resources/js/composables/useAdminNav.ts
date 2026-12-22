import {
    BarChart3,
    ClipboardList,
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
    UserCog,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { edit as profileEdit } from '@/routes/profile';
import { dashboard, page } from '@/routes/admin';
import { index as usersIndex } from '@/routes/admin/users';
import type { AdminNavGroup } from '@/types';

/**
 * Admin navigation grouped by area, filtered to what the current user may see.
 * Items without a `permission` are always visible; empty groups are dropped.
 */
export function useAdminNav() {
    const { can } = useAuth();

    const groups: AdminNavGroup[] = [
        {
            label: 'Основное',
            items: [
                { title: 'Дашборд', href: dashboard(), icon: LayoutGrid, permission: 'view dashboard' },
                { title: 'Заявки', href: page('applications'), icon: ClipboardList, permission: 'view applications' },
            ],
        },
        {
            label: 'Операции',
            items: [
                { title: 'Диспетчерская', href: page('dispatch'), icon: Headphones, permission: 'view dispatch' },
                { title: 'Груз 200', href: page('cargo200'), icon: Truck, permission: 'view cargo200' },
                { title: 'Обратная связь', href: page('feedback'), icon: MessageSquare, permission: 'view feedback' },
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
                { title: 'Юзеры', href: usersIndex(), icon: Users, permission: 'manage users' },
                { title: 'Журнал действий', href: page('audit'), icon: ScrollText, permission: 'view audit' },
                { title: 'Профиль', href: profileEdit(), icon: UserCog },
            ],
        },
    ];

    const visibleGroups = computed<AdminNavGroup[]>(() =>
        groups
            .map((group) => ({
                ...group,
                items: group.items.filter((item) => !item.permission || can(item.permission)),
            }))
            .filter((group) => group.items.length > 0),
    );

    return { visibleGroups };
}
