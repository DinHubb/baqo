<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MapIcon, Phone, Search } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/site/EmptyState.vue';
import PageHero from '@/components/site/PageHero.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NumberField,
    NumberFieldContent,
    NumberFieldDecrement,
    NumberFieldIncrement,
    NumberFieldInput,
} from '@/components/ui/number-field';
import { useLocale } from '@/composables/useLocale';
import { contacts } from '@/data/site';

const { t } = useLocale();

const name = ref('');
const year = ref<number>();
const searched = ref(false);
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 pb-16 sm:px-6 lg:px-8">
        <Head :title="t('khotira.metaTitle')" />

        <PageHero
            :headline="t('khotira.headline')"
            :title="t('khotira.title')"
            :description="t('khotira.description')"
        />

        <Card>
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="khotira-name">{{ t('khotira.name') }}</Label>
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="khotira-name"
                                v-model="name"
                                :placeholder="t('khotira.namePlaceholder')"
                                class="pl-9"
                            />
                        </div>
                    </div>
                    <NumberField
                        id="khotira-year"
                        v-model="year"
                        :min="1900"
                        :max="2026"
                        :format-options="{ useGrouping: false }"
                    >
                        <Label for="khotira-year">{{ t('khotira.year') }}</Label>
                        <NumberFieldContent>
                            <NumberFieldDecrement />
                            <NumberFieldInput placeholder="2020" />
                            <NumberFieldIncrement />
                        </NumberFieldContent>
                    </NumberField>
                </div>
                <div>
                    <Button size="lg" :disabled="!name" @click="searched = true">
                        <Search />
                        {{ t('khotira.search') }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <EmptyState
            v-if="searched"
            :icon="MapIcon"
            :title="t('khotira.emptyTitle')"
            :description="t('khotira.emptyText')"
            class="my-8"
        >
            <Button as-child>
                <a :href="contacts.phoneHref">
                    <Phone />
                    {{ t('common.callNumber', { phone: contacts.shortPhone }) }}
                </a>
            </Button>
        </EmptyState>
    </div>
</template>
