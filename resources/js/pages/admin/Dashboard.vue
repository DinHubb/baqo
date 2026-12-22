<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ClipboardList, ShieldCheck, Users } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes/admin';

type RoleStat = { name: string; count: number };

defineProps<{
    stats: {
        users: number;
        roles: RoleStat[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Дашборд', href: dashboard() }],
    },
});

const roleLabels: Record<string, string> = {
    admin: 'Администраторы',
    moderator: 'Модераторы',
    operator: 'Операторы',
};
</script>

<template>
    <Head title="Админка — Дашборд" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between gap-2 pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Пользователи</CardTitle>
                    <Users class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-3xl font-semibold tabular-nums">{{ stats.users }}</p>
                </CardContent>
            </Card>

            <Card v-for="role in stats.roles" :key="role.name">
                <CardHeader class="flex flex-row items-center justify-between gap-2 pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        {{ roleLabels[role.name] ?? role.name }}
                    </CardTitle>
                    <ShieldCheck class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-3xl font-semibold tabular-nums">{{ role.count }}</p>
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between gap-2">
                    <div class="space-y-1">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Заявки</CardTitle>
                        <CardDescription>Модуль в разработке</CardDescription>
                    </div>
                    <ClipboardList class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <Badge variant="secondary">скоро</Badge>
                </CardContent>
            </Card>
        </section>
    </div>
</template>
