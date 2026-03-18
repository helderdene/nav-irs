<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    Building2,
    FileText,
    LayoutGrid,
    ListTree,
    MapPin,
    Plus,
    ScrollText,
    Shield,
    Ticket,
    Trash2,
    UserCog,
    Users,
    Video,
    Zap,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import type { NavSection } from '@/types';

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();

const userRoles = computed(() => page.props.auth?.roles ?? []);
const isViewer = computed(() => userRoles.value.includes('viewer'));
const moduleCounts = computed(() => page.props.moduleCounts);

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
        label: 'Monitoring',
        items: [
            {
                title: 'CCTV Requests',
                href: '/cctv-requests',
                icon: Video,
                permissions: ['admin', 'operator', 'viewer'],
            },
            {
                title: 'Traffic Violations',
                href: '/violations',
                icon: AlertCircle,
                permissions: ['admin', 'operator', 'enforcer', 'viewer'],
                children: [
                    { title: 'With OVR', href: '/violations?tab=with-ovr' },
                    {
                        title: 'Without OVR',
                        href: '/violations?tab=without-ovr',
                    },
                ],
            },
            {
                title: 'Accidents',
                href: '/accidents',
                icon: AlertTriangle,
                permissions: ['admin', 'operator', 'viewer'],
            },
            {
                title: 'Apprehensions',
                href: '/apprehensions',
                icon: Shield,
                permissions: ['admin', 'operator', 'enforcer', 'viewer'],
            },
            {
                title: 'Waste Disposal',
                href: '/waste-disposals',
                icon: Trash2,
                permissions: ['admin', 'operator', 'viewer'],
            },
            {
                title: 'Electrical',
                href: '/electrical-incidents',
                icon: Zap,
                permissions: ['admin', 'operator', 'viewer'],
            },
        ],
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
    const counts = moduleCounts.value;

    const badgeMap: Record<string, number | undefined> = {
        'CCTV Requests': counts?.cctvRequests,
        'With OVR': counts?.violationsWithOvr,
        'Without OVR': counts?.violationsWithoutOvr,
        Accidents: counts?.accidents,
        Apprehensions: counts?.apprehensions,
        'Waste Disposal': counts?.wasteDisposals,
        Electrical: counts?.electricalIncidents,
    };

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
                })
                .map((item) => ({
                    ...item,
                    badge: badgeMap[item.title] ?? item.badge,
                    children: item.children?.map((child) => ({
                        ...child,
                        badge: badgeMap[child.title] ?? child.badge,
                    })),
                })),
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
            <NavMain :sections="filteredSections" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
