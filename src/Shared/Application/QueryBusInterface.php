<?php
declare(strict_types=1);

namespace App\Shared\Application;

use App\Shared\Application\Query\QueryInterface;

interface QueryBusInterface
{
    public function dispatch(QueryInterface $query): mixed;
}

