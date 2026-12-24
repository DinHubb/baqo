<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import UserEditDialog from '@/components/crm/UserEditDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useAuth } from '@/composables/useAuth';
import { roleLabel } from '@/lib/roles';
import { create, destroy, index } from '@/routes/crm/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    created_at: string | null;
};

type Paginated = {
    data: UserRow[];
    meta: {
        links: { url: string | null; label: string; active: boolean }[];
    };
};

const props = defineProps<{
    users: Paginated;
    filters: { search: string };
    roles: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Пользователи', href: index() }],
    },
});

const search = ref(props.filters.search);

watchDebounced(
    search,
    (value) => {
        router.get(index().url, { search: value }, { preserveState: true, replace: true, preserveScroll: true });
    },
    { debounce: 300 },
);

const { user: currentUser } = useAuth();

const userToEdit = ref<UserRow | null>(null);
const userToDelete = ref<UserRow | null>(null);

function confirmDelete(): void {
    if (!userToDelete.value) {
        return;
    }

    router.delete(destroy(userToDelete.value.id).url, {
        preserveScroll: true,
        onFinish: () => (userToDelete.value = null),
    });
}
</script>

<template>
    <Head title="Админка — Пользователи" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Input v-model="search" placeholder="Поиск по имени или email" class="max-w-xs" />
            <Button as-child>
                <Link :href="create()">
                    <Plus class="size-4" />
                    Создать
                </Link>
            </Button>
        </div>

        <div class="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Имя</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Роль</th>
                        <th class="px-4 py-3 font-medium">Создан</th>
                        <th class="px-4 py-3 text-right font-medium">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="users.data.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">
                            Пользователи не найдены
                        </td>
                    </tr>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ user.email }}</td>
                        <td class="px-4 py-3">
                            <Badge variant="secondary">{{ roleLabel(user.role) }}</Badge>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ user.created_at ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Изменить ${user.name}`"
                                    @click="userToEdit = user"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Удалить ${user.name}`"
                                    :disabled="user.id === currentUser?.id"
                                    @click="userToDelete = user"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="users.meta.links.length > 3" class="flex flex-wrap items-center gap-1">
            <template v-for="(link, i) in users.meta.links" :key="i">
                <Button
                    v-if="link.url"
                    variant="outline"
                    size="sm"
                    :class="link.active ? 'bg-accent' : ''"
                    as-child
                >
                    <Link :href="link.url" v-html="link.label" />
                </Button>
                <Button v-else variant="outline" size="sm" disabled v-html="link.label" />
            </template>
        </div>
    </div>

    <UserEditDialog v-model:user="userToEdit" :roles="roles" />

    <Dialog :open="userToDelete !== null" @update:open="(value) => { if (!value) userToDelete = null; }">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Удалить пользователя?</DialogTitle>
                <DialogDescription>
                    Пользователь «{{ userToDelete?.name }}» будет удалён без возможности восстановления.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="userToDelete = null">Отмена</Button>
                <Button variant="destructive" @click="confirmDelete">Удалить</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
