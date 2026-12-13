import { TriangleAlert } from 'lucide-react';
import UsageMeter from '@/components/molecules/usage-meter';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { apiBlockedUntil, formatDateTime, usageMeters } from '@/domain/admin';
import type { ApiUsage } from '@/domain/admin';

export default function ApiUsagePanel({ api }: { api: ApiUsage }) {
    const blockedUntil = apiBlockedUntil(api);

    return (
        <div className="space-y-4">
            {blockedUntil && (
                <Alert variant="destructive">
                    <TriangleAlert />
                    <AlertTitle>Appels à l’API suspendus</AlertTitle>
                    <AlertDescription>
                        {api.breakerOpenUntil &&
                        new Date(api.breakerOpenUntil) > new Date()
                            ? 'Le coupe-circuit est ouvert après des erreurs répétées. '
                            : 'L’API a demandé de ralentir. '}
                        Aucun appel avant le {formatDateTime(blockedUntil)}.
                    </AlertDescription>
                </Alert>
            )}

            <div className="grid gap-4 sm:grid-cols-2">
                {usageMeters(api).map((meter) => (
                    <UsageMeter key={meter.label} meter={meter} />
                ))}
            </div>

            <p className="text-xs text-muted-foreground">
                Limites : {api.limits.per_second} / s · {api.limits.per_minute}{' '}
                / min · {api.limits.per_hour} / h · {api.limits.per_day} / jour
                · {api.limits.max_concurrent} appels simultanés.
            </p>
        </div>
    );
}
