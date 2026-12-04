<?php

namespace App\Policies;

class BlockedIpPolicy extends ResourcePolicy
{
    protected string $resource = 'blocked_ip';
}
