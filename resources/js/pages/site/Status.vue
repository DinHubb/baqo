<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Info, Landmark, Phone, Receipt, Send, Share2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { getInitials } from '@/composables/useInitials';
import { useLocale } from '@/composables/useLocale';
import { demoOrder } from '@/data/demo-order';
import { contacts, statusIcons } from '@/data/site';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id: string;
}>();

const { t, l, content, localePath } = useLocale();

const current = ref(2);
const statusTexts =
    content<{ title: string; description: string }[]>('statuses');

const items = computed(() =>
    statusTexts.value.map((status, index) => ({
        ...status,
        icon: statusIcons[index],
        done: index <= current.value,
        date:
            index <= current.value
                ? t('status.doneAt', { time: demoOrder.statusTimes[index]! })
                : t('status.expectedAt', {
                      time: demoOrder.statusTimes[index]!,
                  }),
    })),
);

const rahnamoName = computed(() => l(demoOrder.rahnamo.name));

async function copyLink(): Promise<void> {
    const url = `${window.location.origin}${localePath(`/j/${props.id}`)}`;
    await navigator.clipboard?.writeText(url);
    toast(t('status.copiedTitle'), { description: t('status.copiedText') });
}
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('status.metaTitle', { id: props.id })" />

        <div class="grid gap-10 lg:grid-cols-10">
            <div class="lg:col-span-7">
                <PageHeader
                    :headline="t('status.headline', { id: props.id })"
                    :title="t('status.title')"
                    :description="t('status.description')"
                >
                    <template #links>
                        <Button variant="outline" @click="copyLink">
                            <Share2 />
                            {{ t('status.share') }}
                        </Button>
                    </template>
                </PageHeader>

                <div class="mt-8 flex flex-col gap-8">
                    <Card>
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
                                    <button
                                        type="button"
                                        :class="
                                            cn(
                                                'relative flex size-8 shrink-0 items-center justify-center rounded-full',
                                                item.done
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-muted text-muted-foreground',
                                            )
                                        "
                                        @click="current = index"
                                    >
                                        <component
                                            :is="item.icon"
                                            class="size-4"
                                        />
                                    </button>
                                    <div class="pt-1">
                                        <p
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

                    <Alert>
                        <Info />
                        <AlertTitle>{{ t('common.demo') }}</AlertTitle>
                        <AlertDescription>{{
                            t('status.demoText')
                        }}</AlertDescription>
                    </Alert>
                </div>
            </div>

            <aside class="flex flex-col gap-4 lg:col-span-3 lg:pt-8">
                <Card class="bg-muted/50">
                    <CardHeader>
                        <CardTitle>{{ t('status.rahnamo') }}</CardTitle>
                    </CardHeader>
                    <CardContent class="flex flex-col gap-4">
                        <div class="flex items-center gap-3">
                            <Avatar class="size-10">
                                <AvatarFallback>
                                    {{ getInitials(rahnamoName) }}
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <p class="font-medium">{{ rahnamoName }}</p>
                                <p class="text-sm text-muted-foreground">
                                    {{ t('status.rahnamoRole') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <Button class="flex-1" as-child>
                                <a :href="demoOrder.rahnamo.phoneHref">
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
                    :title="t('status.janaza')"
                    :description="l(demoOrder.janaza)"
                    :icon="Landmark"
                    :href="localePath(`/j/${props.id}`)"
                />
                <LinkCard
                    :title="t('status.bill')"
                    :description="l(demoOrder.bill)"
                    :icon="Receipt"
                />
            </aside>
        </div>
    </div>
</template>
