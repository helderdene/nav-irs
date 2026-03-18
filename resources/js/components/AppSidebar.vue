<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Building2,
    FileText,
    LayoutGrid,
    ListTree,
    MapPin,
    Plus,
    ScrollText,
    Ticket,
    UserCog,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import type { SidebarCategory } from '@/types/incident';
import type { NavSection } from '@/types';

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();

const userRoles = computed(() => page.props.auth?.roles ?? []);
const isViewer = computed(() => userRoles.value.includes('viewer'));

const sidebarCategories = computed(
    () =>
        (page.props.sidebarCategories as SidebarCategory[] | null) ?? [],
);

const incidentCounts = computed(
    () =>
        (page.props.incidentCounts as Record<number, number> | null) ?? {},
);

const sidebarIconColorClasses: Record<string, string> = {
    red: 'text-red-400',
    orange: 'text-orange-400',
    amber: 'text-amber-400',
    yellow: 'text-yellow-400',
    green: 'text-green-400',
    emerald: 'text-emerald-400',
    sky: 'text-sky-400',
    blue: 'text-blue-400',
    purple: 'text-purple-400',
    rose: 'text-rose-400',
    slate: 'text-slate-400',
    gray: 'text-gray-400',
};

const sidebarTextColorClasses: Record<string, string> = {
    red: 'text-red-400/70',
    orange: 'text-orange-400/70',
    amber: 'text-amber-400/70',
    yellow: 'text-yellow-400/70',
    green: 'text-green-400/70',
    emerald: 'text-emerald-400/70',
    sky: 'text-sky-400/70',
    blue: 'text-blue-400/70',
    purple: 'text-purple-400/70',
    rose: 'text-rose-400/70',
    slate: 'text-slate-400/70',
    gray: 'text-gray-400/70',
};

const allSections: NavSection[] = [
    {
        label: 'Overview',
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    },
    {
        label: 'Ticketing',
        items: [{ title: 'Tickets', href: '/tickets', icon: Ticket }],
    },
    {
        label: 'Management',
        items: [
            {
                title: 'Reports & Export',
                href: '/reports',
                icon: FileText,
                permissions: ['admin', 'operator', 'viewer'],
            },
        ],
    },
    {
        label: 'Admin',
        items: [
            {
                title: 'Users',
                href: '/admin/users',
                icon: UserCog,
                permissions: ['admin'],
            },
            {
                title: 'Operators',
                href: '/admin/operators',
                icon: Users,
                permissions: ['admin'],
            },
            {
                title: 'Barangays',
                href: '/admin/barangays',
                icon: MapPin,
                permissions: ['admin'],
            },
            {
                title: 'Departments',
                href: '/admin/departments',
                icon: Building2,
                permissions: ['admin'],
            },
            {
                title: 'Incident Types',
                href: '/admin/incident-types',
                icon: ListTree,
                permissions: ['admin'],
            },
            {
                title: 'Audit Log',
                href: '/admin/audit-log',
                icon: ScrollText,
                permissions: ['admin'],
            },
        ],
    },
];

const filteredSections = computed(() => {
    const roles = userRoles.value;

    return allSections
        .map((section) => ({
            ...section,
            items: section.items
                .filter((item) => {
                    if (!item.permissions || item.permissions.length === 0) {
                        return true;
                    }
                    return item.permissions.some((perm) =>
                        roles.includes(perm),
                    );
                }),
        }))
        .filter((section) => section.items.length > 0);
});
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup v-if="!isViewer" class="px-2 py-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl('/incidents/create')"
                            :tooltip="'Log Incident'"
                            class="bg-blue-600/10 text-blue-400 hover:bg-blue-600/20 hover:text-blue-300 data-[active=true]:bg-[#2563eb] data-[active=true]:text-white"
                        >
                            <Link href="/incidents/create">
                                <Plus />
                                <span>Log Incident</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <!-- Dynamic incident type categories -->
            <SidebarGroup
                v-for="cat in sidebarCategories"
                :key="cat.id"
                class="px-2 py-0"
            >
                <SidebarGroupLabel
                    class="flex items-center gap-1.5 font-mono text-[0.59375rem] tracking-[0.1em] uppercase"
                    :class="
                        sidebarTextColorClasses[cat.color] ??
                        'text-sidebar-foreground/50'
                    "
                >
                    <DynamicIcon :name="cat.icon" :size="12" />
                    {{ cat.name }}
                </SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem
                        v-for="type in cat.incident_types"
                        :key="type.id"
                    >
                        <SidebarMenuButton
                            as-child
                            :is-active="
                                isCurrentUrl('/incidents/' + type.slug)
                            "
                            :tooltip="type.name"
                            class="data-[active=true]:bg-[#2563eb] data-[active=true]:text-white"
                        >
                            <Link :href="'/incidents/' + type.slug">
                                <DynamicIcon
                                    :name="type.icon"
                                    :size="16"
                                    :class="
                                        sidebarIconColorClasses[
                                            cat.color
                                        ] ?? ''
                                    "
                                />
                                <span>{{ type.name }}</span>
                            </Link>
                        </SidebarMenuButton>
                        <SidebarMenuBadge
                            v-if="incidentCounts[type.id]"
                            class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs"
                        >
                            {{ incidentCounts[type.id] }}
                        </SidebarMenuBadge>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <NavMain :sections="filteredSections" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
