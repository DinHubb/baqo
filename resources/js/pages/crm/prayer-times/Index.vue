<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Pencil, RotateCcw } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, update } from '@/routes/crm/prayer-times';

type Day = {
    date: string;
    zuhr: string;
    asr: string;
    calculated: { zuhr: string; asr: string };
    is_custom: boolean;
};

const props = defineProps<{
    month: string;
    previousMonth: string;
    nextMonth: string;
    today: string;
    days: Day[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Время намазов', href: index() }],
    },
});

/** Dates arrive as plain `Y-m-d`, so they are formatted in UTC to avoid a day shift. */
function formatDate(date: string, options: Intl.DateTimeFormatOptions): string {
    return new Date(`${date}T00:00:00Z`).toLocaleDateString('ru-RU', {
        ...options,
        timeZone: 'UTC',
    });
}

const monthTitle = computed(() =>
    formatDate(`${props.month}-01`, { month: 'long', year: 'numeric' }),
);

const editedDay = ref<Day | null>(null);
const form = useForm({ zuhr: '', asr: '' });

function edit(day: Day): void {
    form.clearErrors();
    form.zuhr = day.zuhr;
    form.asr = day.asr;
    editedDay.value = day;
}

function save(): void {
    if (!editedDay.value) {
        return;
    }

    form.put(update(editedDay.value.date).url, {
        preserveScroll: true,
        onSuccess: () => (editedDay.value = null),
    });
}

function reset(day: Day): void {
    router.delete(destroy(day.date).url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Админка — Время намазов" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <Button variant="outline" size="icon" as-child>
                <Link
                    :href="index({ query: { month: previousMonth } })"
                    aria-label="Предыдущий месяц"
                >
                    <ChevronLeft class="size-4" />
                </Link>
            </Button>
            <h1 class="min-w-40 text-center font-medium">{{ monthTitle }}</h1>
            <Button variant="outline" size="icon" as-child>
                <Link
                    :href="index({ query: { month: nextMonth } })"
                    aria-label="Следующий месяц"
                >
                    <ChevronRight class="size-4" />
                </Link>
            </Button>
            <p class="text-sm text-muted-foreground">
                Время рассчитывается автоматически. Исправьте день, если
                официальное расписание отличается.
            </p>
        </div>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Дата</th>
                        <th class="px-4 py-3 font-medium">Пешин</th>
                        <th class="px-4 py-3 font-medium">Аср</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Действия
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="day in days"
                        :key="day.date"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                        :class="day.date === today ? 'bg-accent/50' : ''"
                    >
                        <td class="px-4 py-2 font-medium">
                            {{
                                formatDate(day.date, {
                                    day: 'numeric',
                                    month: 'long',
                                    weekday: 'short',
                                })
                            }}
                            <Badge v-if="day.is_custom" variant="secondary"
                                >Исправлено</Badge
                            >
                        </td>
                        <td class="px-4 py-2">{{ day.zuhr }}</td>
                        <td class="px-4 py-2">{{ day.asr }}</td>
                        <td class="px-4 py-2">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    v-if="day.is_custom"
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Вернуть расчётное время, ${day.date}`"
                                    :title="`Вернуть расчётное: ${day.calculated.zuhr} и ${day.calculated.asr}`"
                                    @click="reset(day)"
                                >
                                    <RotateCcw class="size-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Изменить ${day.date}`"
                                    @click="edit(day)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog
            :open="editedDay !== null"
            @update:open="(open) => !open && (editedDay = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Время намазов</DialogTitle>
                    <DialogDescription v-if="editedDay">
                        {{
                            formatDate(editedDay.date, {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric',
                            })
                        }}. По расчёту: пешин {{ editedDay.calculated.zuhr }},
                        аср {{ editedDay.calculated.asr }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-6" @submit.prevent="save">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid content-start gap-2">
                            <Label for="zuhr">Пешин</Label>
                            <Input
                                id="zuhr"
                                v-model="form.zuhr"
                                type="time"
                                required
                            />
                            <InputError :message="form.errors.zuhr" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="asr">Аср</Label>
                            <Input
                                id="asr"
                                v-model="form.asr"
                                type="time"
                                required
                            />
                            <InputError :message="form.errors.asr" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editedDay = null"
                            >Отмена</Button
                        >
                        <Button type="submit" :disabled="form.processing"
                            >Сохранить</Button
                        >
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
