import { Badge } from '@/components/ui/badge';
import ConfirmDialog from '@/components/molecules/confirm-dialog';
import RoleSelect from '@/components/molecules/role-select';
import { changeUserRole, deleteUser, formatDateTime } from '@/domain/admin';
import type { AdminUser, Role } from '@/domain/admin';

function currentRole(user: AdminUser): Role {
    return user.roles.includes('admin') ? 'admin' : 'player';
}

export default function UserTable({ users }: { users: AdminUser[] }) {
    if (users.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                Aucun utilisateur ne correspond à la recherche.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-3 font-medium">Utilisateur</th>
                        <th className="p-3 font-medium">Personnages</th>
                        <th className="p-3 font-medium">Inscrit le</th>
                        <th className="p-3 font-medium">Rôle</th>
                        <th className="p-3" />
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {users.map((user) => (
                        <tr key={user.id}>
                            <td className="p-3">
                                <p className="font-medium">
                                    {user.name}{' '}
                                    {user.isSelf && (
                                        <Badge variant="secondary">Vous</Badge>
                                    )}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {user.email}
                                    {!user.verified && ' · e-mail non vérifié'}
                                </p>
                            </td>
                            <td className="p-3">{user.charactersCount}</td>
                            <td className="p-3 whitespace-nowrap">
                                {formatDateTime(user.createdAt)}
                            </td>
                            <td className="p-3">
                                <RoleSelect
                                    value={currentRole(user)}
                                    disabled={user.isSelf}
                                    label={`Rôle de ${user.name}`}
                                    onChange={(role) =>
                                        changeUserRole(user.id, role)
                                    }
                                />
                            </td>
                            <td className="p-3 text-right">
                                <ConfirmDialog
                                    title={`Supprimer ${user.name} ?`}
                                    description="Le compte, ses personnages, ses ensembles et tout leur historique seront supprimés définitivement."
                                    disabled={user.isSelf}
                                    onConfirm={() =>
                                        deleteUser(user.id, () => undefined)
                                    }
                                >
                                    Supprimer
                                </ConfirmDialog>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
