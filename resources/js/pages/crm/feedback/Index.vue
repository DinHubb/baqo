<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Check, Undo2 } from '@lucide/vue';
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
import { formatDateTime } from '@/lib/applications';
import { index, update } from '@/routes/crm/feedback';

type CallbackRow = {
    id: number;
    topic: string;
    name: string | null;
    phone: string;
    locale: string;
    created_at: string | null;
    handled_at: string | null;
    handled_by: string | null;
};

type Paginated = {
    data: CallbackRow[];
    meta: {
        links: { url: string | null; label: string; active: boolean }[];
    };
};

const props = defineProps<{
    callbacks: Paginated;
    filters: { all: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Обратная связь', href: index() }],
    },
});

const topicLabels: Record<string, string> = {
    maraka: 'Аренда для маърака',
    sadaqa: 'Садака в фонд',
};
const localeLabels: Record<string, string> = {
    ru: 'Русский',
    tg: 'Таджикский',
};

/** Requests arrive from the site at any time, so the list refreshes itself. */
usePoll(30_000, { only: ['callbacks'] });

const filter = ref(props.filters.all ? 'all' : 'waiting');

watch(filter, (value) => {
    router.get(index().url, value === 'all' ? { all: 1 } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const savingId = ref<number | null>(null);

function setHandled(callback: CallbackRow, handled: boolean): void {
    router.put(
        update(callback.id).url,
        { handled },
        {
            preserveScroll: true,
            onStart: () => (savingId.value = callback.id),
            onFinish: () => (savingId.value = null),
        },
    );
}
</script>

<template>
    <Head title="Админка — Обратная связь" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Select v-model="filter">
            <SelectTrigger class="w-56" aria-label="Показать">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="waiting">Ждут звонка</SelectItem>
                <SelectItem value="all">Все обращения</SelectItem>
            </SelectContent>
        </Select>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Когда</th>
                        <th class="px-4 py-3 font-medium">Контакт</th>
                        <th class="px-4 py-3 font-medium">Тема</th>
                        <th class="px-4 py-3 font-medium">Язык сайта</th>
                        <th class="px-4 py-3 font-medium">Статус</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Действия
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="callbacks.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            {{
                                filters.all
                                    ? 'Обращений пока нет'
                                    : 'Никто не ждёт звонка'
                            }}
                        </td>
                    </tr>
                    <tr
                        v-for="callback in callbacks.data"
                        :key="callback.id"
                        class="border-t border-sidebar-border/70 align-top dark:border-sidebar-border"
                    >
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDateTime(callback.created_at) }}
                        </td>
                        <td class="px-4 py-3">
                            {{ callback.name ?? 'Без имени' }}
                            <a
                                :href="`tel:${callback.phone}`"
                                class="block whitespace-nowrap underline underline-offset-4"
                            >
                                {{ callback.phone }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            {{ topicLabels[callback.topic] ?? callback.topic }}
                        </td>
                        <td class="px-4 py-3">
                            {{
                                localeLabels[callback.locale] ?? callback.locale
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge v-if="!callback.handled_at">
                                Ждёт звонка
                            </Badge>
                            <template v-else>
                                <Badge variant="outline">Обработано</Badge>
                                <span class="mt-1 block text-muted-foreground">
                                    {{ formatDateTime(callback.handled_at) }},
                                    {{
                                        callback.handled_by ??
                                        'удалённый сотрудник'
                                    }}
                                </span>
                            </template>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Button
                                v-if="!callback.handled_at"
                                size="sm"
                                :disabled="savingId === callback.id"
                                @click="setHandled(callback, true)"
                            >
                                <Check class="size-4" />
                                Позвонили
                            </Button>
                            <Button
                                v-else
                                size="sm"
                                variant="outline"
                                :disabled="savingId === callback.id"
                                @click="setHandled(callback, false)"
                            >
                                <Undo2 class="size-4" />
                                Вернуть
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="callbacks.meta.links.length > 3"
            class="flex flex-wrap items-center gap-1"
        >
            <template v-for="(link, i) in callbacks.meta.links" :key="i">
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
