<?php

namespace App\Policies;

class JobCircularPolicy extends ResourcePolicy
{
    protected string $resource = 'job_circular';
}
