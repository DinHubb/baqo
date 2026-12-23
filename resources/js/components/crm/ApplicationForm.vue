<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, valueLabels } from '@/lib/applications';
import type {
    CrmApplication,
    PrayerDay,
    StaffCatalog,
} from '@/lib/applications';
import { index, show, store, update } from '@/routes/crm/applications';

const props = defineProps<{
    /** Absent when a new application is taken by phone. */
    application?: CrmApplication;
    catalog: StaffCatalog;
    prayerTimes: PrayerDay[];
}>();

/** Select items cannot have an empty value, so "not chosen yet" needs its own. */
const NONE = 'none';

const relations = [
    'Сын',
    'Дочь',
    'Супруг(а)',
    'Брат / сестра',
    'Родственник',
    'Друг / сосед',
];

const initial = props.application;

const form = useForm({
    contact_name: initial?.contact_name ?? '',
    contact_phone: initial?.contact_phone ?? '',
    contact_relation: initial?.contact_relation ?? '',
    deceased_name: initial?.deceased_name ?? '',
    gender: initial?.gender ?? 'male',
    age_group: initial?.age_group ?? 'adult',
    died_on: initial?.died_on ?? '',
    died_at_time: initial?.died_at_time ?? '',
    pickup_location: initial?.pickup_location ?? 'home',
    address: initial?.address ?? '',
    floor: (initial?.floor ?? '') as string | number,
    has_lift: initial?.has_lift ?? false,
    janaza_date: initial?.janaza_date ?? '',
    janaza_time: initial?.janaza_time ?? '',
    janaza_prayer: initial?.janaza_prayer ?? NONE,
    mosque_id: initial?.mosque_id?.toString() ?? NONE,
    cemetery_id: initial?.cemetery_id?.toString() ?? NONE,
    has_plot: initial?.has_plot ?? false,
    package_id: initial?.package_id.toString() ?? '',
    extras: initial?.extras?.map((extra) => extra.id) ?? [],
    wishes: initial?.wishes ?? '',
});

const selectedMosque = computed(() =>
    props.catalog.mosques.find(
        (mosque) => mosque.id.toString() === form.mosque_id,
    ),
);

/** Prayer time plus the pause this mosque makes; empty for days without known times. */
const suggestedTime = computed(() => {
    const day = props.prayerTimes.find(({ date }) => date === form.janaza_date);

    if (!day || form.janaza_prayer === NONE) {
        return '';
    }

    const [hours, minutes] = day[form.janaza_prayer as 'zuhr' | 'asr']
        .split(':')
        .map(Number);
    const total = hours! * 60 + minutes! + (selectedMosque.value?.offset ?? 0);

    return [Math.floor(total / 60), total % 60]
        .map((part) => part.toString().padStart(2, '0'))
        .join(':');
});

watch(suggestedTime, (time) => {
    if (time) {
        form.janaza_time = time;
    }
});

const selectedPackage = computed(() =>
    props.catalog.packages.find(
        (item) => item.id.toString() === form.package_id,
    ),
);

/** Prices already agreed with the family stay, the way the server keeps them. */
const packagePrice = computed(() =>
    initial && initial.package_id === selectedPackage.value?.id
        ? initial.package_price
        : (selectedPackage.value?.price ?? 0),
);

const extras = computed(() =>
    props.catalog.extras.map((extra) => ({
        ...extra,
        price:
            initial?.extras?.find(({ id }) => id === extra.id)?.price ??
            extra.price,
        included:
            selectedPackage.value?.included_extras.includes(extra.id) ?? false,
    })),
);

const total = computed(() =>
    extras.value
        .filter((extra) => !extra.included && form.extras.includes(extra.id))
        .reduce((sum, extra) => sum + extra.price, packagePrice.value),
);

const extrasError = computed(
    () =>
        Object.entries(form.errors).find(([field]) =>
            field.startsWith('extras'),
        )?.[1],
);

function toggleExtra(id: number, checked: boolean): void {
    form.extras = checked
        ? [...form.extras, id]
        : form.extras.filter((extraId) => extraId !== id);
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        janaza_prayer: data.janaza_prayer === NONE ? null : data.janaza_prayer,
        mosque_id: data.mosque_id === NONE ? null : data.mosque_id,
        cemetery_id: data.cemetery_id === NONE ? null : data.cemetery_id,
    }));

    if (props.application) {
        form.put(update(props.application.id).url);
    } else {
        form.post(store().url);
    }
}
</script>

<template>
    <form
        class="grid items-start gap-4 lg:grid-cols-3"
        @submit.prevent="submit"
    >
        <div class="grid gap-4 lg:col-span-2">
            <Card>
                <CardHeader><CardTitle>Контакт</CardTitle></CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="contact_name">Имя</Label>
                        <Input
                            id="contact_name"
                            v-model="form.contact_name"
                            required
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.contact_name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="contact_phone">Телефон</Label>
                        <Input
                            id="contact_phone"
                            v-model="form.contact_phone"
                            type="tel"
                            required
                            autocomplete="off"
                            placeholder="+992 ..."
                        />
                        <InputError :message="form.errors.contact_phone" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="contact_relation">Кем приходится</Label>
                        <Input
                            id="contact_relation"
                            v-model="form.contact_relation"
                            list="relations"
                            autocomplete="off"
                        />
                        <datalist id="relations">
                            <option
                                v-for="relation in relations"
                                :key="relation"
                                :value="relation"
                            />
                        </datalist>
                        <InputError :message="form.errors.contact_relation" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Покойный</CardTitle></CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2 sm:col-span-2">
                        <Label for="deceased_name">Имя покойного</Label>
                        <Input
                            id="deceased_name"
                            v-model="form.deceased_name"
                            autocomplete="off"
                        />
                        <p class="text-sm text-muted-foreground">
                            Его увидят родные на странице с временем джаназы
                        </p>
                        <InputError :message="form.errors.deceased_name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="gender">Пол</Label>
                        <Select v-model="form.gender">
                            <SelectTrigger id="gender" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in valueLabels.gender"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.gender" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="age_group">Возраст</Label>
                        <Select v-model="form.age_group">
                            <SelectTrigger id="age_group" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(
                                        label, value
                                    ) in valueLabels.age_group"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.age_group" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="died_on">Дата смерти</Label>
                        <Input
                            id="died_on"
                            v-model="form.died_on"
                            type="date"
                            :max="prayerTimes[0]?.date"
                        />
                        <InputError :message="form.errors.died_on" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="died_at_time">Время смерти</Label>
                        <Input
                            id="died_at_time"
                            v-model="form.died_at_time"
                            type="time"
                        />
                        <InputError :message="form.errors.died_at_time" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Откуда забрать</CardTitle></CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="pickup_location">Место</Label>
                        <Select v-model="form.pickup_location">
                            <SelectTrigger id="pickup_location" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(
                                        label, value
                                    ) in valueLabels.pickup_location"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.pickup_location" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="floor">Этаж</Label>
                        <Input
                            id="floor"
                            v-model="form.floor"
                            type="number"
                            min="1"
                            max="30"
                        />
                        <InputError :message="form.errors.floor" />
                    </div>
                    <div class="grid content-start gap-2 sm:col-span-2">
                        <Label for="address">Адрес</Label>
                        <Input
                            id="address"
                            v-model="form.address"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.address" />
                    </div>
                    <Label class="font-normal">
                        <Checkbox v-model="form.has_lift" />
                        Есть лифт
                    </Label>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Джаназа и погребение</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="mosque_id">Мечеть</Label>
                        <Select v-model="form.mosque_id">
                            <SelectTrigger id="mosque_id" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE">
                                    Не выбрана
                                </SelectItem>
                                <SelectItem
                                    v-for="mosque in catalog.mosques"
                                    :key="mosque.id"
                                    :value="mosque.id.toString()"
                                >
                                    {{ mosque.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.mosque_id" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="janaza_prayer">После намаза</Label>
                        <Select v-model="form.janaza_prayer">
                            <SelectTrigger id="janaza_prayer" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE">
                                    Не выбран
                                </SelectItem>
                                <SelectItem
                                    v-for="(
                                        label, value
                                    ) in valueLabels.janaza_prayer"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.janaza_prayer" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="janaza_date">Дата джаназы</Label>
                        <Input
                            id="janaza_date"
                            v-model="form.janaza_date"
                            type="date"
                        />
                        <InputError :message="form.errors.janaza_date" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="janaza_time">Время джаназы</Label>
                        <Input
                            id="janaza_time"
                            v-model="form.janaza_time"
                            type="time"
                        />
                        <p
                            v-if="suggestedTime"
                            class="text-sm text-muted-foreground"
                        >
                            По времени намаза: {{ suggestedTime }}
                        </p>
                        <InputError :message="form.errors.janaza_time" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="cemetery_id">Кладбище</Label>
                        <Select v-model="form.cemetery_id">
                            <SelectTrigger id="cemetery_id" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE">
                                    Не выбрано
                                </SelectItem>
                                <SelectItem
                                    v-for="cemetery in catalog.cemeteries"
                                    :key="cemetery.id"
                                    :value="cemetery.id.toString()"
                                >
                                    {{ cemetery.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.cemetery_id" />
                    </div>
                    <Label class="self-end pb-2 font-normal">
                        <Checkbox v-model="form.has_plot" />
                        Есть родовой участок
                    </Label>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Пожелания</CardTitle></CardHeader>
                <CardContent class="grid gap-2">
                    <Textarea
                        id="wishes"
                        v-model="form.wishes"
                        aria-label="Пожелания"
                    />
                    <InputError :message="form.errors.wishes" />
                </CardContent>
            </Card>
        </div>

        <Card class="lg:sticky lg:top-4">
            <CardHeader><CardTitle>Пакет и услуги</CardTitle></CardHeader>
            <CardContent class="grid gap-4">
                <div class="grid gap-2">
                    <Label for="package_id">Пакет</Label>
                    <Select v-model="form.package_id">
                        <SelectTrigger id="package_id" class="w-full">
                            <SelectValue placeholder="Выберите пакет" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="item in catalog.packages"
                                :key="item.id"
                                :value="item.id.toString()"
                            >
                                {{ item.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="selectedPackage"
                        class="text-sm text-muted-foreground"
                    >
                        {{ formatMoney(packagePrice) }}
                    </p>
                    <InputError :message="form.errors.package_id" />
                </div>

                <div class="grid gap-3">
                    <Label
                        v-for="extra in extras"
                        :key="extra.id"
                        class="items-start font-normal"
                    >
                        <Checkbox
                            :model-value="
                                extra.included || form.extras.includes(extra.id)
                            "
                            :disabled="extra.included"
                            @update:model-value="
                                (checked) =>
                                    toggleExtra(extra.id, checked === true)
                            "
                        />
                        <span class="grid gap-1">
                            {{ extra.name }}
                            <span class="text-muted-foreground">
                                {{
                                    extra.included
                                        ? 'входит в пакет'
                                        : formatMoney(extra.price)
                                }}
                            </span>
                        </span>
                    </Label>
                    <InputError :message="extrasError" />
                </div>

                <p class="flex justify-between border-t pt-4 font-medium">
                    <span>Итого</span>
                    <span>{{ formatMoney(total) }}</span>
                </p>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ application ? 'Сохранить' : 'Создать' }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link
                            :href="application ? show(application.id) : index()"
                        >
                            Отмена
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </form>
</template>
