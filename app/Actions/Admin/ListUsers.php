<?php

namespace App\Actions\Admin;

use App\Domain\Admin\UserDirectory;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ListUsers
{
    public function __construct(private readonly UserDirectory $users) {}

    /** @return LengthAwarePaginator<int, User> */
    public function handle(?string $search): LengthAwarePaginator
    {
        return $this->users->paginate($search);
    }
}
