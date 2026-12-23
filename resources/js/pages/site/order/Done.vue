<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    Banknote,
    ClipboardList,
    Clock,
    CreditCard,
    Globe,
    ListChecks,
    ListTodo,
    Package,
    Phone,
    Share2,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import FeatureItem from '@/components/site/FeatureItem.vue';
import PageHero from '@/components/site/PageHero.vue';
import PageSection from '@/components/site/PageSection.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/composables/useLocale';
import { useOrder } from '@/composables/useOrder';
import { contacts, firstSteps } from '@/data/site';
import { formatTime } from '@/lib/format';

const { t, l, content, localePath, price } = useLocale();

const { orderId, form, selectedPackage, selectedSlot, selectedMosque, total } =
    useOrder();
const id = computed(() => orderId.value ?? 'A-1024');
const done = ref<string[]>([]);

const checklist = computed(() =>
    firstSteps.map((text, index) => ({ label: l(text), value: String(index) })),
);

function toggleDone(value: string, checked: boolean): void {
    done.value = checked
        ? [...done.value, value]
        : done.value.filter((item) => item !== value);
}

const paymentIcons: LucideIcon[] = [CreditCard, Wallet, Banknote, Globe];
const paymentTexts =
    content<{ title: string; description: string }[]>('done.payments');
const payments = computed(() =>
    paymentTexts.value.map((payment, index) => ({
        ...payment,
        icon: paymentIcons[index],
    })),
);
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('done.metaTitle')" />

        <PageHero
            :headline="t('done.headline', { id })"
            :title="t('done.title')"
            :description="
                t('done.description', {
                    phone: form.contactPhone || t('done.fromOrder'),
                })
            "
        >
            <template #links>
                <Button size="lg" as-child>
                    <Link :href="localePath(`/status/${id}`)">
                        <ListChecks />
                        {{ t('done.status') }}
                    </Link>
                </Button>
                <Button size="lg" variant="outline" as-child>
                    <a :href="contacts.phoneHref">
                        <Phone />
                        {{
                            t('common.callNumber', {
                                phone: contacts.shortPhone,
                            })
                        }}
                    </a>
                </Button>
            </template>
        </PageHero>

        <div class="grid gap-8 lg:grid-cols-2">
            <Card class="bg-muted/50">
                <CardHeader class="gap-4">
                    <ListTodo class="size-8 text-primary" />
                    <CardTitle>{{ t('done.nowTitle') }}</CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col gap-3">
                    <Label
                        v-for="item in checklist"
                        :key="item.value"
                        class="items-start gap-3 leading-normal font-normal"
                    >
                        <Checkbox
                            :model-value="done.includes(item.value)"
                            class="mt-0.5"
                            @update:model-value="
                                (checked) =>
                                    toggleDone(item.value, checked === true)
                            "
                        />
                        {{ item.label }}
                    </Label>
                </CardContent>
            </Card>

            <Card class="bg-muted/50">
                <CardHeader class="gap-4">
                    <ClipboardList class="size-8 text-primary" />
                    <CardTitle>{{ t('done.yourOrder') }}</CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col items-start gap-6">
                    <div class="flex flex-col gap-4">
                        <FeatureItem
                            v-if="selectedPackage"
                            :icon="Package"
                            :title="
                                t('order.packageName', {
                                    name: l(selectedPackage.title),
                                })
                            "
                            :description="
                                t('done.totalAfter', { total: price(total) })
                            "
                        />
                        <FeatureItem
                            v-if="selectedSlot"
                            :icon="Clock"
                            :title="
                                t('done.janaza', {
                                    day: t(
                                        `common.${selectedSlot.day}`,
                                    ).toLowerCase(),
                                    prayer: t(
                                        `common.${selectedSlot.prayer}`,
                                    ).toLowerCase(),
                                    time: formatTime(selectedSlot.janaza),
                                })
                            "
                            :description="l(selectedMosque?.name)"
                        />
                    </div>
                    <Button variant="outline" as-child>
                        <Link :href="localePath(`/j/${id}`)">
                            <Share2 />
                            {{ t('done.shareLink') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </div>

        <PageSection
            :title="t('done.paymentTitle')"
            :description="t('done.paymentDescription')"
            container-class="px-0 sm:px-0 lg:px-0"
        >
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <FeatureItem
                    v-for="payment in payments"
                    :key="payment.title"
                    :title="payment.title"
                    :description="payment.description"
                    :icon="payment.icon"
                />
            </div>
        </PageSection>
    </div>
</template>
