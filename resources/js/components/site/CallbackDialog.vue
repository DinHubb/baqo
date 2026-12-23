<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, Phone } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/composables/useLocale';
import { contacts } from '@/data/site';

const props = defineProps<{
    /** Tells staff what the call is about. */
    topic: 'maraka' | 'sadaqa';
    title: string;
    description?: string;
    label?: string;
}>();

const { t, localePath } = useLocale();
const open = ref(false);
const form = useForm({ topic: props.topic, name: '', phone: '' });

function send(): void {
    form.post(localePath('/callback'), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            toast.success(t('callback.sentTitle'), {
                description: t('callback.sentText', { phone: form.phone }),
            });
            form.reset();
        },
        onError: (errors) => {
            toast.error(t('order.errorTitle'), {
                description: errors.limit
                    ? t('order.errorLimit', { phone: contacts.shortPhone })
                    : t('order.errorPhone'),
            });
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button>
                {{ props.label ?? t('callback.default') }}
                <ArrowRight />
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ props.title }}</DialogTitle>
                <DialogDescription v-if="props.description">
                    {{ props.description }}
                </DialogDescription>
            </DialogHeader>
            <form class="flex flex-col gap-4" @submit.prevent="send">
                <div class="grid gap-2">
                    <Label for="callback-name">{{ t('callback.name') }}</Label>
                    <Input
                        id="callback-name"
                        v-model="form.name"
                        maxlength="255"
                        :placeholder="t('callback.namePlaceholder')"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="callback-phone">{{
                        t('callback.phone')
                    }}</Label>
                    <div class="relative">
                        <Phone
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            id="callback-phone"
                            v-model="form.phone"
                            type="tel"
                            placeholder="+992 ..."
                            class="pl-9"
                            required
                        />
                    </div>
                </div>
                <Button type="submit" size="lg" :disabled="form.processing">
                    {{ t('callback.submit') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>
</template>
