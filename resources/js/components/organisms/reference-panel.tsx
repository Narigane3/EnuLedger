import { useState } from 'react';
import ConfirmDialog from '@/components/molecules/confirm-dialog';
import ReferenceForm from '@/components/organisms/reference-form';
import { Button } from '@/components/ui/button';
import {
    createReference,
    deleteReference,
    isReferenceInUse,
    referenceUsageLabel,
    slotGroupLabel,
    updateReference,
} from '@/domain/admin';
import type {
    NamedReference,
    ReferenceType,
    SlotReference,
} from '@/domain/admin';

type Row = NamedReference | SlotReference;

function RowView({ type, row }: { type: ReferenceType; row: Row }) {
    const [editing, setEditing] = useState(false);
    const inUse = isReferenceInUse(type, row);

    if (editing) {
        return (
            <li className="rounded-lg border p-3">
                <ReferenceForm
                    type={type}
                    initial={
                        type === 'slots'
                            ? {
                                  name: row.name,
                                  group: (row as SlotReference).group,
                                  maxPerSet: (row as SlotReference).maxPerSet,
                                  sortOrder: (row as SlotReference).sortOrder,
                              }
                            : { name: row.name }
                    }
                    submitLabel="Enregistrer"
                    onSubmit={(draft, done, fail) =>
                        updateReference(
                            type,
                            row.id,
                            draft,
                            () => {
                                done();
                                setEditing(false);
                            },
                            fail,
                        )
                    }
                    onCancel={() => setEditing(false)}
                />
            </li>
        );
    }

    return (
        <li className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
            <div className="min-w-0">
                <p className="font-medium">{row.name}</p>
                <p className="text-xs text-muted-foreground">
                    {row.slug}
                    {type === 'slots' &&
                        ` · ${slotGroupLabel((row as SlotReference).group)} · max ${(row as SlotReference).maxPerSet} · ordre ${(row as SlotReference).sortOrder}`}
                    {' · '}
                    {referenceUsageLabel(type, row)}
                </p>
            </div>
            <div className="flex gap-2">
                <Button
                    size="sm"
                    variant="secondary"
                    onClick={() => setEditing(true)}
                >
                    Modifier
                </Button>
                <ConfirmDialog
                    title={`Supprimer « ${row.name} » ?`}
                    description={
                        inUse
                            ? 'Cet élément est utilisé : le serveur refusera la suppression.'
                            : 'Cet élément n’est utilisé nulle part, il sera supprimé définitivement.'
                    }
                    onConfirm={() =>
                        deleteReference(type, row.id, () => undefined)
                    }
                >
                    Supprimer
                </ConfirmDialog>
            </div>
        </li>
    );
}

/** The list of one reference type with its add form. */
export default function ReferencePanel({
    type,
    rows,
}: {
    type: ReferenceType;
    rows: Row[];
}) {
    return (
        <div className="space-y-4">
            <div className="rounded-lg border bg-muted/30 p-3">
                <ReferenceForm
                    key={type}
                    type={type}
                    submitLabel="Ajouter"
                    onSubmit={(draft, done, fail) =>
                        createReference(type, draft, done, fail)
                    }
                />
            </div>

            <ul className="space-y-2">
                {rows.map((row) => (
                    <RowView key={`${type}-${row.id}`} type={type} row={row} />
                ))}
            </ul>

            {rows.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Aucun élément pour le moment.
                </p>
            )}
        </div>
    );
}
