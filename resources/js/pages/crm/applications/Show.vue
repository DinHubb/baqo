<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Copy, Pencil, Undo2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    applicationValue,
    formatDateTime,
    formatMoney,
    statusLabels,
    statusVariant,
} from '@/lib/applications';
import type { CrmApplication } from '@/lib/applications';
import { share, status as familyStatus } from '@/routes';
import { edit, index } from '@/routes/crm/applications';
import { destroy, update } from '@/routes/crm/applications/status';

const props = defineProps<{
    application: CrmApplication;
    includedExtras: string[];
    can: { update: boolean; cancel: boolean; revert: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Заявки', href: index() }],
    },
});

type Row = { label: string; value: string; href?: string };

const mapUrl = computed(() => {
    const { latitude, longitude } = props.application;

    return latitude !== null && longitude !== null
        ? `https://2gis.tj/geo/${longitude},${latitude}`
        : undefined;
});

const sections = computed<{ title: string; rows: Row[] }[]>(() => {
    const item = props.application;
    const row = (label: string, field: keyof CrmApplication): Row => ({
        label,
        value: applicationValue(
            field,
            item[field] as string | number | boolean | null,
        ),
    });

    return [
        {
            title: 'Контакт',
            rows: [
                row('Имя', 'contact_name'),
                {
                    ...row('Телефон', 'contact_phone'),
                    href: `tel:${item.contact_phone}`,
                },
                row('Кем приходится', 'contact_relation'),
            ],
        },
        {
            title: 'Покойный',
            rows: [
                row('Имя', 'deceased_name'),
                row('Пол', 'gender'),
                row('Возраст', 'age_group'),
                row('Дата смерти', 'died_on'),
                row('Время смерти', 'died_at_time'),
            ],
        },
        {
            title: 'Откуда забрать',
            rows: [
                row('Место', 'pickup_location'),
                { ...row('Адрес', 'address'), href: mapUrl.value },
                row('Этаж', 'floor'),
                row('Лифт', 'has_lift'),
            ],
        },
        {
            title: 'Джаназа и погребение',
            rows: [
                row('Джаназа', 'janaza_at'),
                row('После намаза', 'janaza_prayer'),
                row('Мечеть', 'mosque'),
                row('Кладбище', 'cemetery'),
                row('Родовой участок', 'has_plot'),
            ],
        },
    ];
});

const changing = ref(false);
const isReverting = ref(false);
const isCancelling = ref(false);
const cancelForm = useForm({ status: 'cancelled', cancel_reason: '' });

function moveToNext(): void {
    router.put(
        update(props.application.id).url,
        { status: props.application.next_status },
        {
            preserveScroll: true,
            onStart: () => (changing.value = true),
            onFinish: () => (changing.value = false),
        },
    );
}

function revert(): void {
    router.delete(destroy(props.application.id).url, {
        data: { status: props.application.previous_status },
        preserveScroll: true,
        onStart: () => (changing.value = true),
        onFinish: () => {
            changing.value = false;
            isReverting.value = false;
        },
    });
}

function openCancelDialog(): void {
    cancelForm.reset();
    cancelForm.clearErrors();
    isCancelling.value = true;
}

function cancel(): void {
    cancelForm.put(update(props.application.id).url, {
        preserveScroll: true,
        onSuccess: () => (isCancelling.value = false),
    });
}

/** Only the family's own request has no author; otherwise the account was deleted. */
function changeAuthor(change: { status: string; user: string | null }): string {
    if (change.user) {
        return change.user;
    }

    return change.status === 'new' && props.application.source === 'site'
        ? 'с сайта'
        : 'удалённый сотрудник';
}

async function copyLink(path: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(`${window.location.origin}${path}`);
        toast.success('Ссылка скопирована');
    } catch {
        toast.error('Не удалось скопировать ссылку');
    }
}
</script>

<template>
    <Head :title="`Админка — Заявка ${application.number}`" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold tracking-tight">
                Заявка {{ application.number }}
            </h1>
            <Badge :variant="statusVariant(application.status)">
                {{ statusLabels[application.status] }}
            </Badge>
            <span class="text-sm text-muted-foreground">
                {{ applicationValue('source', application.source) }},
                {{ formatDateTime(application.created_at) }}
            </span>

            <div class="flex flex-wrap gap-2 sm:ms-auto">
                <Button
                    v-if="can.revert && application.previous_status"
                    variant="outline"
                    :disabled="changing"
                    @click="isReverting = true"
                >
                    <Undo2 class="size-4" />
                    Вернуть этап
                </Button>
                <Button
                    v-if="can.cancel"
                    variant="outline"
                    :disabled="changing"
                    @click="openCancelDialog"
                >
                    <X class="size-4" />
                    Отменить заявку
                </Button>
                <Button v-if="can.update" variant="outline" as-child>
                    <Link :href="edit(application.id)">
                        <Pencil class="size-4" />
                        Изменить
                    </Link>
                </Button>
                <Button
                    v-if="can.update && application.next_status"
                    :disabled="changing"
                    @click="moveToNext"
                >
                    <ArrowRight class="size-4" />
                    Дальше: {{ statusLabels[application.next_status] }}
                </Button>
            </div>
        </div>

        <p
            v-if="application.cancel_reason"
            class="rounded-xl border border-destructive/50 px-4 py-3 text-sm"
        >
            Причина отмены: {{ application.cancel_reason }}
        </p>

        <div class="grid items-start gap-4 lg:grid-cols-3">
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <Card v-for="section in sections" :key="section.title">
                    <CardHeader>
                        <CardTitle>{{ section.title }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl class="grid gap-3 text-sm">
                            <div
                                v-for="row in section.rows"
                                :key="row.label"
                                class="flex justify-between gap-4"
                            >
                                <dt class="text-muted-foreground">
                                    {{ row.label }}
                                </dt>
                                <dd class="text-right break-words">
                                    <a
                                        v-if="row.href"
                                        :href="row.href"
                                        :target="
                                            row.href.startsWith('http')
                                                ? '_blank'
                                                : undefined
                                        "
                                        rel="noopener"
                                        class="underline underline-offset-4"
                                        >{{ row.value }}</a
                                    >
                                    <template v-else>{{ row.value }}</template>
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <Card v-if="application.wishes" class="sm:col-span-2">
                    <CardHeader><CardTitle>Пожелания</CardTitle></CardHeader>
                    <CardContent class="text-sm whitespace-pre-line">{{
                        application.wishes
                    }}</CardContent>
                </Card>
            </div>

            <div class="grid gap-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Пакет и сумма</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-3 text-sm">
                        <p class="flex justify-between gap-4">
                            <span>{{ application.package }}</span>
                            <span>{{
                                formatMoney(application.package_price)
                            }}</span>
                        </p>
                        <p
                            v-if="includedExtras.length"
                            class="text-muted-foreground"
                        >
                            Входит: {{ includedExtras.join(', ') }}
                        </p>
                        <p
                            v-for="extra in application.extras"
                            :key="extra.id"
                            class="flex justify-between gap-4"
                        >
                            <span>{{ extra.name }}</span>
                            <span class="whitespace-nowrap">{{
                                formatMoney(extra.price)
                            }}</span>
                        </p>
                        <p
                            class="flex justify-between gap-4 border-t pt-3 font-medium"
                        >
                            <span>Итого</span>
                            <span>{{ formatMoney(application.total) }}</span>
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle>История</CardTitle></CardHeader>
                    <CardContent>
                        <ol class="grid gap-3 text-sm">
                            <li
                                v-for="change in application.history"
                                :key="change.id"
                            >
                                {{ statusLabels[change.status] }}
                                <span class="block text-muted-foreground">
                                    {{ formatDateTime(change.created_at) }},
                                    {{ changeAuthor(change) }}
                                </span>
                            </li>
                        </ol>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle>Ссылки</CardTitle></CardHeader>
                    <CardContent class="grid gap-2">
                        <Button
                            variant="outline"
                            class="justify-start"
                            @click="
                                copyLink(
                                    familyStatus(application.public_id).url,
                                )
                            "
                        >
                            <Copy class="size-4" />
                            Для семьи: статус
                        </Button>
                        <Button
                            v-if="application.status !== 'cancelled'"
                            variant="outline"
                            class="justify-start"
                            @click="copyLink(share(application.share_id).url)"
                        >
                            <Copy class="size-4" />
                            Для родных: время и место
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>

    <Dialog v-model:open="isReverting">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Вернуть предыдущий этап?</DialogTitle>
                <DialogDescription>
                    Статус снова станет «{{
                        statusLabels[application.previous_status ?? '']
                    }}». Семья сразу увидит это на своей странице.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="isReverting = false">
                    Закрыть
                </Button>
                <Button :disabled="changing" @click="revert">Вернуть</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="isCancelling">
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="cancel">
                <DialogHeader>
                    <DialogTitle>Отменить заявку?</DialogTitle>
                    <DialogDescription>
                        Вернуть отменённую заявку в работу нельзя.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="cancel_reason">Причина</Label>
                    <Textarea
                        id="cancel_reason"
                        v-model="cancelForm.cancel_reason"
                    />
                    <InputError :message="cancelForm.errors.cancel_reason" />
                    <InputError :message="cancelForm.errors.status" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="isCancelling = false"
                    >
                        Закрыть
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="cancelForm.processing"
                    >
                        Отменить заявку
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
