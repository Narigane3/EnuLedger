import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationBar from '@/components/molecules/pagination-bar';
import UserTable from '@/components/organisms/user-table';
import { Input } from '@/components/ui/input';
import { useUserSearch } from '@/domain/admin';
import type { AdminUser, Paginated, UserFilters } from '@/domain/admin';
import { index } from '@/routes/admin/users';

export default function AdminUsers({
    users,
    filters,
}: {
    users: Paginated<AdminUser>;
    filters: UserFilters;
}) {
    const search = useUserSearch(filters.q);

    return (
        <>
            <Head title="Utilisateurs" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Utilisateurs"
                    description={`${users.total} compte${users.total > 1 ? 's' : ''}`}
                />

                <Input
                    type="search"
                    value={search.query}
                    onChange={(e) => search.change(e.target.value)}
                    placeholder="Rechercher par nom ou e-mail"
                    aria-label="Rechercher un utilisateur"
                    className="max-w-sm"
                />

                <UserTable users={users.data} />

                <PaginationBar
                    page={users.current_page}
                    lastPage={users.last_page}
                    onPage={search.goToPage}
                />
            </div>
        </>
    );
}

AdminUsers.layout = {
    breadcrumbs: [{ title: 'Utilisateurs', href: index() }],
};
