import { useState } from 'react';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    REFERENCE_NAME_MAX_LENGTH,
    SLOT_GROUP_OPTIONS,
    SLOT_MAX_PER_SET,
} from '@/domain/admin';
import type {
    ReferenceDraft,
    ReferenceType,
    SlotGroup,
    SlotReference,
} from '@/domain/admin';

type Initial = { name: string } & Partial<
    Pick<SlotReference, 'group' | 'maxPerSet' | 'sortOrder'>
>;

/** Create or edit one reference (class, server or slot). Server errors are shown under the fields. */
export default function ReferenceForm({
    type,
    initial,
    submitLabel,
    onSubmit,
    onCancel,
}: {
    type: ReferenceType;
    initial?: Initial;
    submitLabel: string;
    onSubmit: (
        draft: ReferenceDraft,
        done: () => void,
        fail: (errors: Record<string, string>) => void,
    ) => void;
    onCancel?: () => void;
}) {
    const [name, setName] = useState(initial?.name ?? '');
    const [group, setGroup] = useState<SlotGroup>(
        initial?.group ?? 'equipment',
    );
    const [maxPerSet, setMaxPerSet] = useState(String(initial?.maxPerSet ?? 1));
    const [sortOrder, setSortOrder] = useState(String(initial?.sortOrder ?? 0));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const idPrefix = `ref-${type}-${initial?.name ?? 'new'}`;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        setProcessing(true);
        setErrors({});

        const draft: ReferenceDraft =
            type === 'slots'
                ? {
                      name,
                      group,
                      max_per_set: Number(maxPerSet),
                      sort_order: Number(sortOrder),
                  }
                : { name };

        onSubmit(
            draft,
            () => {
                setProcessing(false);

                if (!initial) {
                    setName('');
                }
            },
            (serverErrors) => {
                setProcessing(false);
                setErrors(serverErrors);
            },
        );
    };

    return (
        <form
            onSubmit={submit}
            className="grid items-start gap-3 sm:grid-cols-[1fr_auto_auto_auto_auto]"
        >
            <FormField id={`${idPrefix}-name`} label="Nom" error={errors.name}>
                <Input
                    id={`${idPrefix}-name`}
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    maxLength={REFERENCE_NAME_MAX_LENGTH}
                    required
                />
            </FormField>

            {type === 'slots' && (
                <>
                    <FormField
                        id={`${idPrefix}-group`}
                        label="Groupe"
                        error={errors.group}
                    >
                        <Select
                            value={group}
                            onValueChange={(v) => setGroup(v as SlotGroup)}
                        >
                            <SelectTrigger
                                id={`${idPrefix}-group`}
                                className="w-40"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {SLOT_GROUP_OPTIONS.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        id={`${idPrefix}-max`}
                        label="Max par ensemble"
                        error={errors.max_per_set}
                    >
                        <Input
                            id={`${idPrefix}-max`}
                            type="number"
                            min={1}
                            max={SLOT_MAX_PER_SET}
                            className="w-28"
                            value={maxPerSet}
                            onChange={(e) => setMaxPerSet(e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField
                        id={`${idPrefix}-order`}
                        label="Ordre"
                        error={errors.sort_order}
                    >
                        <Input
                            id={`${idPrefix}-order`}
                            type="number"
                            min={0}
                            className="w-24"
                            value={sortOrder}
                            onChange={(e) => setSortOrder(e.target.value)}
                            required
                        />
                    </FormField>
                </>
            )}

            <div className="flex items-end gap-2 sm:pt-[1.625rem]">
                <Button type="submit" size="sm" disabled={processing}>
                    {submitLabel}
                </Button>
                {onCancel && (
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onClick={onCancel}
                    >
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}
