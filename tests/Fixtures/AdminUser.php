<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy\Tests\Fixtures;

/** A second user model on its own table, as for a second guard; its keys can equal HistoryUser's. */
class AdminUser extends HistoryUser
{
    protected $table = 'admins';
}
