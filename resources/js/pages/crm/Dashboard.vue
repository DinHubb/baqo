<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ClipboardList, MessageSquare, ShieldCheck, Users } from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes/crm';
import { index as applicationsIndex } from '@/routes/crm/applications';
import { index as feedbackIndex } from '@/routes/crm/feedback';

type RoleStat = { name: string; count: number };

const props = defineProps<{
    stats: {
        /** Null when the user may not open the section. */
        applications: { new: number; active: number } | null;
        callbacks: number | null;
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

const workCards = computed(() => {
    const { applications, callbacks } = props.stats;

    return [
        ...(applications
            ? [
                  {
                      title: 'Новые заявки',
                      description: 'Ждут звонка раҳнамо',
                      count: applications.new,
                      icon: ClipboardList,
                      href: applicationsIndex({ query: { status: 'new' } }),
                  },
                  {
                      title: 'Заявки в работе',
                      description: 'Включая новые',
                      count: applications.active,
                      icon: ClipboardList,
                      href: applicationsIndex({ query: { status: 'active' } }),
                  },
              ]
            : []),
        ...(callbacks !== null
            ? [
                  {
                      title: 'Обратная связь',
                      description: 'Просили перезвонить',
                      count: callbacks,
                      icon: MessageSquare,
                      href: feedbackIndex(),
                  },
              ]
            : []),
    ];
});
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
            <Link v-for="card in workCards" :key="card.title" :href="card.href" class="rounded-xl">
                <Card class="h-full transition-colors hover:bg-accent/50">
                    <CardHeader class="flex flex-row items-center justify-between gap-2">
                        <div class="space-y-1">
                            <CardTitle class="text-sm font-medium text-muted-foreground">{{ card.title }}</CardTitle>
                            <CardDescription>{{ card.description }}</CardDescription>
                        </div>
                        <component :is="card.icon" class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-semibold tabular-nums">{{ card.count }}</p>
                    </CardContent>
                </Card>
            </Link>
        </section>
    </div>
</template>
