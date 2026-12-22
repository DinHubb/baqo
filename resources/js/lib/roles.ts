/** Human-readable Russian labels for role names. */
export const roleLabels: Record<string, string> = {
    admin: 'Администратор',
    moderator: 'Модератор',
    operator: 'Оператор',
};

export function roleLabel(role: string | null | undefined): string {
    return role ? (roleLabels[role] ?? role) : '—';
}
