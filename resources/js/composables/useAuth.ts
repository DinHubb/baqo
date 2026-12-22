import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Access the authenticated user together with role/permission helpers.
 * Reads the shared `auth` Inertia props populated by HandleInertiaRequests.
 */
export function useAuth() {
    const page = usePage();

    const user = computed(() => page.props.auth?.user ?? null);
    const roles = computed<string[]>(() => user.value?.roles ?? []);
    const permissions = computed<string[]>(() => user.value?.permissions ?? []);

    const hasRole = (role: string): boolean => roles.value.includes(role);
    const hasAnyRole = (names: string[]): boolean =>
        names.some((name) => roles.value.includes(name));
    const can = (permission: string): boolean => permissions.value.includes(permission);
    const isAdmin = computed<boolean>(() => hasRole('admin'));

    return { user, roles, permissions, hasRole, hasAnyRole, can, isAdmin };
}
