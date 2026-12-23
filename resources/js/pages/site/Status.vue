<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import { Info, Landmark, Phone, Receipt, Send, Share2 } from '@lucide/vue';
import { computed } from 'vue';
import { toast } from 'vue-sonner';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/composables/useLocale';
import { contacts, statusIcons } from '@/data/site';
import type { PublicApplication } from '@/data/site';
import { formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';

const props = defineProps<{
    application: PublicApplication;
}>();

const { t, l, content, localePath, price } = useLocale();

usePoll(30_000, { only: ['application'] });

const statusTexts =
    content<{ title: string; description: string }[]>('statuses');

/** Index of the current stage; -1 before the coordinator's call or after a cancellation. */
const current = computed(() =>
    props.application.stages.findIndex(
        (stage) => stage.status === props.application.status,
    ),
);

function dateTime(value: string): string {
    const date = new Date(value);

    return `${formatDate(date)}, ${formatTime(date)}`;
}

const items = computed(() =>
    props.application.stages.map((stage, index) => ({
        ...statusTexts.value[index]!,
        icon: statusIcons[index],
        done: index <= current.value,
        date: stage.reached_at ? dateTime(stage.reached_at) : null,
    })),
);

const notice = computed(() => {
    if (props.application.status === 'new') {
        return { title: t('status.newTitle'), text: t('status.newText') };
    }

    if (props.application.status === 'cancelled') {
        return {
            title: t('status.cancelledTitle'),
            text: t('status.cancelledText', { phone: contacts.shortPhone }),
        };
    }

    return null;
});

const janaza = computed(() =>
    [
        props.application.janaza_at && dateTime(props.application.janaza_at),
        l(props.application.mosque),
    ]
        .filter(Boolean)
        .join(' · '),
);

const isCancelled = computed(() => props.application.status === 'cancelled');
const sharePath = computed(() =>
    localePath(`/j/${props.application.share_id}`),
);

async function copyLink(): Promise<void> {
    await navigator.clipboard?.writeText(
        `${window.location.origin}${sharePath.value}`,
    );
    toast(t('status.copiedTitle'), { description: t('status.copiedText') });
}
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('status.metaTitle', { id: application.number })" />

        <div class="grid gap-10 lg:grid-cols-10">
            <div class="lg:col-span-7">
                <PageHeader
                    :headline="t('status.headline', { id: application.number })"
                    :title="t('status.title')"
                    :description="t('status.description')"
                >
                    <template #links>
                        <Button
                            v-if="!isCancelled"
                            variant="outline"
                            @click="copyLink"
                        >
                            <Share2 />
                            {{ t('status.share') }}
                        </Button>
                    </template>
                </PageHeader>

                <div class="mt-8 flex flex-col gap-8">
                    <Alert v-if="notice">
                        <Info />
                        <AlertTitle>{{ notice.title }}</AlertTitle>
                        <AlertDescription>{{ notice.text }}</AlertDescription>
                    </Alert>

                    <Card v-if="!isCancelled">
                        <CardContent>
                            <ol class="flex flex-col">
                                <li
                                    v-for="(item, index) in items"
                                    :key="item.title"
                                    class="relative flex gap-4 pb-8 last:pb-0"
                                >
                                    <span
                                        v-if="index < items.length - 1"
                                        :class="
                                            cn(
                                                'absolute top-10 bottom-0 left-4 w-px -translate-x-1/2',
                                                index < current
                                                    ? 'bg-primary'
                                                    : 'bg-border',
                                            )
                                        "
                                    />
                                    <span
                                        :class="
                                            cn(
                                                'relative flex size-8 shrink-0 items-center justify-center rounded-full',
                                                item.done
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-muted text-muted-foreground',
                                            )
                                        "
                                    >
                                        <component
                                            :is="item.icon"
                                            class="size-4"
                                        />
                                    </span>
                                    <div class="pt-1">
                                        <p
                                            v-if="item.date"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.date }}
                                        </p>
                                        <p class="font-medium">
                                            {{ item.title }}
                                        </p>
                                        <p
                                            class="text-sm text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <aside class="flex flex-col gap-4 lg:col-span-3 lg:pt-8">
                <Card class="bg-muted/50">
                    <CardHeader>
                        <CardTitle>{{ t('status.rahnamo') }}</CardTitle>
                    </CardHeader>
                    <CardContent class="flex flex-col gap-4">
                        <p class="text-sm text-muted-foreground">
                            {{ t('status.rahnamoRole') }}
                        </p>
                        <div class="flex gap-2">
                            <Button class="flex-1" as-child>
                                <a :href="contacts.phoneHref">
                                    <Phone />
                                    {{ t('common.call') }}
                                </a>
                            </Button>
                            <Button variant="secondary" size="icon" as-child>
                                <a
                                    :href="contacts.telegram"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Telegram"
                                >
                                    <Send />
                                </a>
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <LinkCard
                    v-if="janaza && !isCancelled"
                    :title="t('status.janaza')"
                    :description="janaza"
                    :icon="Landmark"
                    :href="sharePath"
                />
                <LinkCard
                    :title="t('status.bill')"
                    :description="`${t('order.packageName', { name: l(application.package) })} · ${price(application.total)}`"
                    :icon="Receipt"
                />
            </aside>
        </div>
    </div>
</template>
