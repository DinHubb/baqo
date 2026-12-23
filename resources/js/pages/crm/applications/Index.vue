<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAuth } from '@/composables/useAuth';
import {
    formatDateTime,
    formatMoney,
    statusLabels,
    statusVariant,
} from '@/lib/applications';
import type { CrmApplication } from '@/lib/applications';
import { create, index, show } from '@/routes/crm/applications';

type Paginated = {
    data: CrmApplication[];
    meta: {
        links: { url: string | null; label: string; active: boolean }[];
    };
};

const props = defineProps<{
    applications: Paginated;
    filters: { search: string; status: string | null };
    statuses: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Заявки', href: index() }],
    },
});

const { can } = useAuth();

/** Applications arrive from the site at any time, so the list refreshes itself. */
usePoll(30_000, { only: ['applications'] });

/** Select items cannot have an empty value, so "no filter" needs its own. */
const ALL = 'all';

const search = ref(props.filters.search);
const status = ref(props.filters.status ?? ALL);

function applyFilters(): void {
    router.get(
        index().url,
        {
            ...(search.value && { search: search.value }),
            ...(status.value !== ALL && { status: status.value }),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(status, applyFilters);
watchDebounced(search, applyFilters, { debounce: 300 });
</script>

<template>
    <Head title="Админка — Заявки" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <Input
                v-model="search"
                placeholder="Номер, имя или телефон"
                aria-label="Поиск"
                class="max-w-xs"
            />
            <Select v-model="status">
                <SelectTrigger class="w-56" aria-label="Статус">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">Все заявки</SelectItem>
                    <SelectItem value="active">В работе</SelectItem>
                    <SelectItem
                        v-for="name in statuses"
                        :key="name"
                        :value="name"
                    >
                        {{ statusLabels[name] }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button v-if="can('manage applications')" class="ms-auto" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />
                    Создать
                </Link>
            </Button>
        </div>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Номер</th>
                        <th class="px-4 py-3 font-medium">Статус</th>
                        <th class="px-4 py-3 font-medium">Контакт</th>
                        <th class="px-4 py-3 font-medium">Джаназа</th>
                        <th class="px-4 py-3 font-medium">Пакет</th>
                        <th class="px-4 py-3 text-right font-medium">Сумма</th>
                        <th class="px-4 py-3 font-medium">Создана</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="applications.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            Заявок не найдено
                        </td>
                    </tr>
                    <tr
                        v-for="application in applications.data"
                        :key="application.id"
                        class="border-t border-sidebar-border/70 align-top dark:border-sidebar-border"
                    >
                        <td class="px-4 py-3 font-medium whitespace-nowrap">
                            <Link
                                :href="show(application.id)"
                                class="underline underline-offset-4"
                            >
                                {{ application.number }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            <Badge :variant="statusVariant(application.status)">
                                {{ statusLabels[application.status] }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            {{ application.contact_name }}
                            <a
                                :href="`tel:${application.contact_phone}`"
                                class="block whitespace-nowrap text-muted-foreground"
                            >
                                {{ application.contact_phone }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            {{ formatDateTime(application.janaza_at) }}
                            <span class="block text-muted-foreground">
                                {{ application.mosque }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ application.package }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            {{ formatMoney(application.total) }}
                        </td>
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDateTime(application.created_at) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="applications.meta.links.length > 3"
            class="flex flex-wrap items-center gap-1"
        >
            <template v-for="(link, i) in applications.meta.links" :key="i">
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
