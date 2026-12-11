<script setup lang="ts">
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

const props = defineProps<{
    title: string;
    description?: string;
    label?: string;
}>();

const { t } = useLocale();
const open = ref(false);
const name = ref('');
const phone = ref('');

function send(): void {
    open.value = false;
    toast.success(t('callback.sentTitle'), {
        description: t('callback.sentText', { phone: phone.value }),
    });
    name.value = '';
    phone.value = '';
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
                        v-model="name"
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
                            v-model="phone"
                            type="tel"
                            placeholder="+992 ..."
                            class="pl-9"
                            required
                        />
                    </div>
                </div>
                <Button type="submit" size="lg">
                    {{ t('callback.submit') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>
</template>
