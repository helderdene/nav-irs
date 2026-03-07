<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavSection } from '@/types';

defineProps<{
    sections: NavSection[];
}>();

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup
        v-for="section in sections"
        :key="section.label"
        class="px-2 py-0"
    >
        <SidebarGroupLabel
            class="font-mono text-[0.59375rem] tracking-[0.1em] text-sidebar-foreground/50 uppercase"
        >
            {{ section.label }}
        </SidebarGroupLabel>
        <SidebarMenu>
            <template v-for="item in section.items" :key="item.title">
                <!-- Items WITH children: collapsible -->
                <Collapsible
                    v-if="item.children?.length"
                    as-child
                    :default-open="isCurrentOrParentUrl(item.href)"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger as-child>
                            <SidebarMenuButton
                                :tooltip="item.title"
                                class="data-[active=true]:bg-[#2563eb] data-[active=true]:text-white"
                                :is-active="isCurrentUrl(item.href)"
                            >
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                                <ChevronRight
                                    class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                                />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem
                                    v-for="child in item.children"
                                    :key="child.title"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="isCurrentUrl(child.href)"
                                    >
                                        <Link :href="child.href">
                                            <span>{{ child.title }}</span>
                                            <SidebarMenuBadge
                                                v-if="child.badge !== undefined"
                                                class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs"
                                            >
                                                {{ child.badge }}
                                            </SidebarMenuBadge>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>

                <!-- Items WITHOUT children: standard -->
                <SidebarMenuItem v-else>
                    <SidebarMenuButton
                        as-child
                        :is-active="isCurrentUrl(item.href)"
                        :tooltip="item.title"
                        class="data-[active=true]:bg-[#2563eb] data-[active=true]:text-white"
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuBadge
                        v-if="item.badge !== undefined"
                        class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs"
                    >
                        {{ item.badge }}
                    </SidebarMenuBadge>
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>
