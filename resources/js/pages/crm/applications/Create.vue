<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ApplicationForm from '@/components/crm/ApplicationForm.vue';
import Heading from '@/components/Heading.vue';
import type { PrayerDay, StaffCatalog } from '@/lib/applications';
import { create, index } from '@/routes/crm/applications';

defineProps<{
    catalog: StaffCatalog;
    prayerTimes: PrayerDay[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Заявки', href: index() },
            { title: 'Новая заявка', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="Админка — Новая заявка" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading
            variant="small"
            title="Новая заявка"
            description="Обращение по телефону. Место и время можно указать позже"
        />
        <ApplicationForm :catalog="catalog" :prayer-times="prayerTimes" />
    </div>
</template>
