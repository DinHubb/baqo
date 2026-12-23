import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useLocale } from '@/composables/useLocale';
import type { Catalog, JanazaSchedule, PackageId } from '@/data/site';

export interface OrderForm {
    gender: 'male' | 'female';
    age: 'adult' | 'child';
    location: 'home' | 'hospital' | 'morgue';
    address: string;
    point?: { lat: number; lon: number };
    floor: number;
    lift: boolean;
    deathDay: 'today' | 'yesterday';
    deathTime: string;
    slot?: string;
    district: string;
    mosque?: string;
    cemetery?: string;
    hasPlot: boolean;
    packageId: PackageId;
    extras: string[];
    wishes: string;
    contactName: string;
    contactPhone: string;
    contactRelation: string;
}

export interface JanazaSlot {
    id: string;
    day: 'today' | 'tomorrow';
    prayer: 'zuhr' | 'asr';
    janaza: Date;
    vidolash: Date;
    available: boolean;
}

function emptyForm(): OrderForm {
    return {
        gender: 'male',
        age: 'adult',
        location: 'home',
        address: '',
        point: undefined,
        floor: 1,
        lift: true,
        deathDay: 'today',
        deathTime: '',
        slot: undefined,
        district: 'sino',
        mosque: undefined,
        cemetery: undefined,
        hasPlot: false,
        packageId: 'komil',
        extras: [],
        wishes: '',
        contactName: '',
        contactPhone: '',
        contactRelation: '',
    };
}

// Состояние заявки живёт на уровне модуля и сохраняется между Inertia-переходами
const form = ref<OrderForm>(emptyForm());
const submitting = ref(false);

/** Used while leaving the order pages, when the next page has no catalogue. */
const emptyCatalog: Catalog = {
    packages: [],
    extras: [],
    districts: [],
    mosques: [],
    cemeteries: [],
};

const emptyJanaza: JanazaSchedule = {
    prayers: [],
    reserve: { base: 0, extra: 0, high_floor: 0, remote_zones: [] },
    farewell_minutes_before: 0,
};

export function useOrder() {
    const page = usePage<{ catalog?: Catalog; janaza?: JanazaSchedule }>();
    const catalog = computed(() => page.props.catalog ?? emptyCatalog);
    const janaza = computed(() => page.props.janaza ?? emptyJanaza);
    const { localePath } = useLocale();

    const selectedPackage = computed(() =>
        catalog.value.packages.find((p) => p.id === form.value.packageId),
    );
    const selectedMosque = computed(() =>
        catalog.value.mosques.find((m) => m.id === form.value.mosque),
    );
    const selectedCemetery = computed(() =>
        catalog.value.cemeteries.find((c) => c.id === form.value.cemetery),
    );

    const paidExtras = computed(() =>
        catalog.value.extras.filter(
            (e) =>
                form.value.extras.includes(e.id) &&
                !e.includedIn?.includes(form.value.packageId),
        ),
    );

    const total = computed(
        () =>
            (selectedPackage.value?.price ?? 0) +
            paidExtras.value.reduce((sum, e) => sum + e.price, 0),
    );

    // Подсказка для формы; окончательно окно проверяет сервер (JanazaSchedule)
    const reserve = computed(() => {
        const { high_floor, remote_zones } = janaza.value.reserve;
        const highNoLift = form.value.floor >= high_floor && !form.value.lift;
        const remote = remote_zones.includes(
            selectedCemetery.value?.zone ?? '',
        );
        return (
            janaza.value.reserve.base +
            (highNoLift || remote ? janaza.value.reserve.extra : 0)
        );
    });

    const slots = computed<JanazaSlot[]>(() => {
        const now = new Date();
        const offset = selectedMosque.value?.offset ?? 0;

        return janaza.value.prayers.map(({ id, day, prayer, at }) => {
            const time = new Date(new Date(at).getTime() + offset * 60 * 1000);

            return {
                id,
                day,
                prayer,
                janaza: time,
                vidolash: new Date(
                    time.getTime() -
                        janaza.value.farewell_minutes_before * 60 * 1000,
                ),
                available:
                    (time.getTime() - now.getTime()) / 60000 >= reserve.value,
            };
        });
    });

    const selectedSlot = computed(() =>
        slots.value.find((s) => s.id === form.value.slot),
    );

    function submit(onError: (errors: Record<string, string>) => void): void {
        const {
            age,
            location,
            point,
            lift,
            deathDay,
            deathTime,
            packageId,
            hasPlot,
            contactName,
            contactPhone,
            contactRelation,
        } = form.value;

        router.post(
            localePath('/order'),
            {
                gender: form.value.gender,
                age_group: age,
                pickup_location: location,
                address: form.value.address,
                latitude: point?.lat ?? null,
                longitude: point?.lon ?? null,
                floor: form.value.floor,
                has_lift: lift,
                death_day: deathDay,
                died_at_time: deathTime || null,
                slot: form.value.slot ?? null,
                mosque: form.value.mosque ?? null,
                cemetery: form.value.cemetery ?? null,
                has_plot: hasPlot,
                package: packageId,
                extras: form.value.extras,
                wishes: form.value.wishes,
                contact_name: contactName,
                contact_phone: contactPhone,
                contact_relation: contactRelation,
            },
            {
                onStart: () => (submitting.value = true),
                onFinish: () => (submitting.value = false),
                onError,
                onSuccess: () => {
                    form.value = {
                        ...emptyForm(),
                        contactName,
                        contactPhone,
                        contactRelation,
                    };
                },
            },
        );
    }

    return {
        catalog,
        form,
        submitting,
        selectedPackage,
        selectedMosque,
        selectedCemetery,
        selectedSlot,
        paidExtras,
        total,
        reserve,
        slots,
        submit,
    };
}
