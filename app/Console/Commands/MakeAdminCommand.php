<?php

namespace App\Console\Commands;

use App\Actions\Admin\GrantAdminRole;
use App\Domain\Shared\Exceptions\RuleViolation;
use Illuminate\Console\Command;

class MakeAdminCommand extends Command
{
    protected $signature = 'user:make-admin {email : Adresse e-mail du compte} {--revoke : Retirer le rôle administrateur}';

    protected $description = 'Donne (ou retire) le rôle administrateur à un compte';

    public function handle(GrantAdminRole $admins): int
    {
        $user = $admins->find((string) $this->argument('email'));

        if ($user === null) {
            $this->error('Aucun compte avec cette adresse e-mail.');

            return self::FAILURE;
        }

        try {
            if ($this->option('revoke')) {
                $admins->revoke($user);
                $this->info("{$user->email} n'est plus administrateur.");
            } else {
                $admins->grant($user);
                $this->info("{$user->email} est maintenant administrateur.");
            }
        } catch (RuleViolation $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
