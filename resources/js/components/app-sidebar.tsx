import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Coins,
    Hammer,
    Database,
    FolderGit2,
    LayoutGrid,
    ListChecks,
    ListOrdered,
    Search,
    TrendingUp,
    ShoppingCart,
    Trash2,
    Users,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminCatalogIndex } from '@/routes/admin/catalog';
import { index as referentialsIndex } from '@/routes/admin/referentials';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as catalogIndex } from '@/routes/catalog';
import { index as charactersIndex } from '@/routes/characters';
import { index as productionIndex } from '@/routes/production';
import {
    overview as economyOverview,
    rankings as economyRankings,
} from '@/routes/economy';
import { index as purchasesIndex } from '@/routes/purchases';
import { index as tradingIndex } from '@/routes/trading';
import { index as trashIndex } from '@/routes/trash';
import type { Auth, NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Personnages',
        href: charactersIndex(),
        icon: Users,
    },
    {
        title: 'Catalogue',
        href: catalogIndex(),
        icon: Search,
    },
    {
        title: 'Achats',
        href: purchasesIndex(),
        icon: ShoppingCart,
    },
    {
        title: 'Négoce',
        href: tradingIndex(),
        icon: Coins,
    },
    {
        title: 'Production',
        href: productionIndex(),
        icon: Hammer,
    },
    {
        title: 'Corbeille',
        href: trashIndex(),
        icon: Trash2,
    },
];

const economyNavItems: NavItem[] = [
    {
        title: 'Aperçu',
        href: economyOverview(),
        icon: TrendingUp,
    },
    {
        title: 'Classements',
        href: economyRankings(),
        icon: ListOrdered,
    },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Utilisateurs',
        href: adminUsersIndex(),
        icon: UsersRound,
    },
    {
        title: 'Référentiels',
        href: referentialsIndex(),
        icon: ListChecks,
    },
    {
        title: 'Catalogue (API)',
        href: adminCatalogIndex(),
        icon: Database,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <NavMain items={economyNavItems} label="Économie" />
                {auth.user.isAdmin && (
                    <NavMain items={adminNavItems} label="Administration" />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
