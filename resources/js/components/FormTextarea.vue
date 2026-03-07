<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });

type Props = {
    id: string;
    label: string;
    error?: string;
    required?: boolean;
    rows?: number;
};

const props = withDefaults(defineProps<Props>(), {
    rows: 3,
});
</script>

<template>
    <div>
        <Label :for="id">
            {{ label }}
            <span v-if="required" class="ml-0.5 text-red-500">*</span>
        </Label>
        <Textarea
            :id="id"
            :rows="rows"
            v-bind="$attrs"
            :class="
                cn(
                    'mt-1',
                    props.error && 'border-red-500 focus-visible:ring-red-500',
                )
            "
        />
        <InputError :message="error" class="mt-1" />
    </div>
</template>
