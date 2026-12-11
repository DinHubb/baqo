<script setup lang="ts">
import {
    Check,
    LoaderCircle,
    LocateFixed,
    MapIcon,
    MapPin,
    Minus,
    Plus,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DUSHANBE, getCurrentPosition, use2gis } from '@/composables/use2gis';
import type {
    GeoAddress,
    GeoErrorCode,
    GeoPoint,
    Mapgl,
    MapglMap,
    MapglMarker,
} from '@/composables/use2gis';
import { useLocale } from '@/composables/useLocale';

const props = defineProps<{
    label: string;
}>();

const emit = defineEmits<{
    pick: [value: { address: GeoAddress | null; point: GeoPoint }];
}>();

const point = defineModel<GeoPoint | undefined>('point');

const { t } = useLocale();
const { key, enabled, loadMapgl, reverseGeocode } = use2gis();

const open = ref(false);
const container = ref<HTMLElement | null>(null);
const picked = ref<GeoPoint | undefined>(point.value);
const address = ref<GeoAddress | null>(null);
const resolving = ref(false);
const failed = ref(false);
const locating = ref(false);

let mapgl: Mapgl | null = null;
let map: MapglMap | null = null;
let marker: MapglMarker | null = null;

function zoomBy(delta: number): void {
    if (map) {
        map.setZoom(map.getZoom() + delta, { duration: 300 });
    }
}

function onButton(): void {
    if (!enabled) {
        toast(t('order.mapToastTitle'), {
            description: t('order.mapToastText'),
        });

        return;
    }

    open.value = true;
}

async function setPoint(geoPoint: GeoPoint): Promise<void> {
    picked.value = geoPoint;
    const coords: [number, number] = [geoPoint.lon, geoPoint.lat];

    if (marker) {
        marker.setCoordinates(coords);
    } else if (mapgl && map) {
        marker = new mapgl.Marker(map, { coordinates: coords });
    }

    resolving.value = true;
    address.value = await reverseGeocode(geoPoint);
    resolving.value = false;
}

async function initMap(): Promise<void> {
    failed.value = false;

    try {
        mapgl = await loadMapgl();
        await nextTick();

        if (!container.value) {
            return;
        }

        const start = picked.value ?? DUSHANBE;
        map = new mapgl.Map(container.value, {
            key,
            center: [start.lon, start.lat],
            zoom: picked.value ? 16 : 12,
            zoomControl: false,
        });
        map.on('click', (event) => {
            const [lon, lat] = event.lngLat;
            setPoint({ lat, lon });
        });

        if (picked.value) {
            setPoint(picked.value);
        }
    } catch {
        failed.value = true;
    }
}

function destroyMap(): void {
    marker?.destroy();
    map?.destroy();
    marker = null;
    map = null;
}

async function locate(): Promise<GeoPoint | null> {
    locating.value = true;

    try {
        return await getCurrentPosition();
    } catch (error) {
        const code = (
            typeof error === 'string' ? error : 'unavailable'
        ) as GeoErrorCode;
        toast.warning(t('order.geoErrorTitle'), {
            description: t(`order.geoError.${code}`),
        });

        return null;
    } finally {
        locating.value = false;
    }
}

/** Button inside the dialog: centers the map and drops the marker. */
async function locateOnMap(): Promise<void> {
    const geoPoint = await locate();

    if (!geoPoint) {
        return;
    }

    map?.setCenter([geoPoint.lon, geoPoint.lat]);
    map?.setZoom(17);
    setPoint(geoPoint);
}

/** Button next to the address field: saves the point right away without opening the map. */
async function locateDirect(): Promise<void> {
    const geoPoint = await locate();

    if (!geoPoint) {
        return;
    }

    point.value = geoPoint;
    picked.value = geoPoint;
    resolving.value = true;
    const found = enabled ? await reverseGeocode(geoPoint) : null;
    resolving.value = false;
    address.value = found;
    emit('pick', { address: found, point: geoPoint });
    toast.success(t('order.geoSuccessTitle'), {
        description: found?.text ?? t('order.geoSuccessText'),
    });
}

function confirm(): void {
    if (!picked.value) {
        return;
    }

    point.value = picked.value;
    emit('pick', { address: address.value, point: picked.value });
    open.value = false;
}

watch(open, (isOpen) => {
    if (isOpen) {
        initMap();
    } else {
        destroyMap();
    }
});

onBeforeUnmount(destroyMap);

defineExpose({
    locateDirect,
    busy: computed(() => locating.value || resolving.value),
});
</script>

<template>
    <Dialog v-model:open="open">
        <Button type="button" @click="onButton">
            <MapIcon />
            {{ props.label }}
        </Button>

        <DialogContent class="flex h-[90dvh] flex-col sm:max-w-5xl">
            <DialogHeader>
                <DialogTitle>{{ t('order.mapTitle') }}</DialogTitle>
                <DialogDescription>
                    {{ t('order.mapDescription') }}
                </DialogDescription>
            </DialogHeader>

            <div class="flex min-h-0 flex-1 flex-col">
                <div
                    class="relative min-h-0 flex-1 overflow-hidden rounded-lg bg-muted"
                >
                    <div ref="container" class="size-full" />
                    <div
                        v-if="failed"
                        class="absolute inset-0 flex items-center justify-center p-6 text-center text-muted-foreground"
                    >
                        {{ t('order.mapError') }}
                    </div>
                    <div
                        v-if="!failed"
                        class="absolute top-1/2 right-3 flex -translate-y-1/2 flex-col gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :aria-label="t('order.mapZoomIn')"
                            @click="zoomBy(1)"
                        >
                            <Plus />
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :aria-label="t('order.mapZoomOut')"
                            @click="zoomBy(-1)"
                        >
                            <Minus />
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            class="mt-2"
                            :disabled="locating"
                            :title="t('order.mapLocate')"
                            :aria-label="t('order.mapLocate')"
                            @click="locateOnMap"
                        >
                            <LoaderCircle
                                v-if="locating"
                                class="animate-spin text-primary"
                            />
                            <LocateFixed v-else />
                        </Button>
                    </div>
                </div>
                <p class="mt-3 flex min-h-6 items-center gap-2 text-sm">
                    <LoaderCircle
                        v-if="resolving"
                        class="size-4 shrink-0 animate-spin text-primary"
                    />
                    <MapPin v-else class="size-4 shrink-0 text-primary" />
                    <span v-if="picked && address">{{ address.text }}</span>
                    <span
                        v-else-if="picked && !resolving"
                        class="text-muted-foreground"
                    >
                        {{ t('order.mapNoAddress') }}
                    </span>
                    <span v-else-if="!picked" class="text-muted-foreground">
                        {{ t('order.mapHint') }}
                    </span>
                </p>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    size="lg"
                    variant="ghost"
                    @click="open = false"
                >
                    {{ t('order.mapCancel') }}
                </Button>
                <Button
                    type="button"
                    size="lg"
                    :disabled="!picked || resolving"
                    @click="confirm"
                >
                    <Check />
                    {{ t('order.mapConfirm') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
