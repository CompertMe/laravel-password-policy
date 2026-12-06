<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftDeletingHistoryUser extends HistoryUser
{
    use SoftDeletes;
}
