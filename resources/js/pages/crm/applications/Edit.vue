<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ApplicationForm from '@/components/crm/ApplicationForm.vue';
import Heading from '@/components/Heading.vue';
import type {
    CrmApplication,
    PrayerDay,
    StaffCatalog,
} from '@/lib/applications';
import { index } from '@/routes/crm/applications';

defineProps<{
    application: CrmApplication;
    catalog: StaffCatalog;
    prayerTimes: PrayerDay[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Заявки', href: index() }],
    },
});
</script>

<template>
    <Head :title="`Админка — Заявка ${application.number}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading
            variant="small"
            :title="`Заявка ${application.number}`"
            description="Изменение данных"
        />
        <ApplicationForm
            :application="application"
            :catalog="catalog"
            :prayer-times="prayerTimes"
        />
    </div>
</template>
