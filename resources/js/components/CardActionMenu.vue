<script setup lang="ts">
import { MoreVertical, Pencil, Trash2 } from 'lucide-vue-next';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

withDefaults(
    defineProps<{
        canEdit?: boolean;
        canDelete?: boolean;
    }>(),
    {
        canEdit: false,
        canDelete: false,
    },
);

const emit = defineEmits<{
    edit: [];
    delete: [];
}>();
</script>

<template>
    <DropdownMenu v-if="canEdit || canDelete || $slots.default">
        <DropdownMenuTrigger as-child>
            <button
                class="rounded p-1 text-muted-foreground transition-colors hover:bg-muted"
                @click.stop
            >
                <MoreVertical class="size-4" />
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" @click.stop>
            <slot />

            <DropdownMenuSeparator
                v-if="$slots.default && (canEdit || canDelete)"
            />

            <DropdownMenuItem
                v-if="canEdit"
                @click.stop="emit('edit')"
            >
                <Pencil class="mr-2 size-4" />
                Edit
            </DropdownMenuItem>

            <DropdownMenuItem
                v-if="canDelete"
                class="text-destructive"
                @click.stop="emit('delete')"
            >
                <Trash2 class="mr-2 size-4" />
                Delete
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
