<?php

namespace App\Contracts;

use App\Enums\StatusGroup;

/** Each kind of work has its own statuses; the group they share is said here. */
interface WorkStatus
{
    public function group(): StatusGroup;
}
