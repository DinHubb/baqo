<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { changeValue, eventLabel, fieldLabel } from '@/lib/audit';
import type { ChangeValue } from '@/lib/audit';
import { index } from '@/routes/crm/audit';

type ActivityRow = {
    id: number;
    event: string | null;
    causer: string | null;
    subject: string | null;
    changes: { field: string; old: ChangeValue; new: ChangeValue }[];
    created_at: string | null;
};

type Paginated = {
    data: ActivityRow[];
    meta: {
        links: { url: string | null; label: string; active: boolean }[];
    };
};

const props = defineProps<{
    activities: Paginated;
    filters: { event: string | null; causer: number | null };
    events: string[];
    causers: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Журнал действий', href: index() }],
    },
});

/** Select items cannot have an empty value, so "no filter" needs its own. */
const ALL = 'all';

const event = ref(props.filters.event ?? ALL);
const causer = ref(props.filters.causer?.toString() ?? ALL);

watch([event, causer], () => {
    router.get(
        index().url,
        {
            ...(event.value !== ALL && { event: event.value }),
            ...(causer.value !== ALL && { causer: causer.value }),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const dateFormat = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'short',
});

function formatDate(value: string | null): string {
    return value ? dateFormat.format(new Date(value)) : '—';
}
</script>

<template>
    <Head title="Админка — Журнал действий" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <Select v-model="event">
                <SelectTrigger class="w-56" aria-label="Событие">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">Все события</SelectItem>
                    <SelectItem
                        v-for="name in events"
                        :key="name"
                        :value="name"
                    >
                        {{ eventLabel(name) }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select v-model="causer">
                <SelectTrigger class="w-56" aria-label="Кто">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">Все авторы</SelectItem>
                    <SelectItem
                        v-for="user in causers"
                        :key="user.id"
                        :value="user.id.toString()"
                    >
                        {{ user.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Когда</th>
                        <th class="px-4 py-3 font-medium">Кто</th>
                        <th class="px-4 py-3 font-medium">Событие</th>
                        <th class="px-4 py-3 font-medium">Над чем</th>
                        <th class="px-4 py-3 font-medium">Изменения</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="activities.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            Записей нет
                        </td>
                    </tr>
                    <tr
                        v-for="activity in activities.data"
                        :key="activity.id"
                        class="border-t border-sidebar-border/70 align-top dark:border-sidebar-border"
                    >
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDate(activity.created_at) }}
                        </td>
                        <td class="px-4 py-3 font-medium">
                            {{ activity.causer ?? 'Система' }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge variant="secondary">{{
                                eventLabel(activity.event)
                            }}</Badge>
                        </td>
                        <td class="px-4 py-3">{{ activity.subject ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div
                                v-for="change in activity.changes"
                                :key="change.field"
                            >
                                <span class="text-muted-foreground"
                                    >{{ fieldLabel(change.field) }}:</span
                                >
                                {{ changeValue(change.field, change.old) }} →
                                {{ changeValue(change.field, change.new) }}
                            </div>
                            <span
                                v-if="activity.changes.length === 0"
                                class="text-muted-foreground"
                                >—</span
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="activities.meta.links.length > 3"
            class="flex flex-wrap items-center gap-1"
        >
            <template v-for="(link, i) in activities.meta.links" :key="i">
                <Button
                    v-if="link.url"
                    variant="outline"
                    size="sm"
                    :class="link.active ? 'bg-accent' : ''"
                    as-child
                >
                    <Link :href="link.url" v-html="link.label" />
                </Button>
                <Button
                    v-else
                    variant="outline"
                    size="sm"
                    disabled
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
