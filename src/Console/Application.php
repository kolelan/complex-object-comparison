<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Console;

use Symfony\Component\Console\Application as BaseApplication;
use Symfony\Component\Console\Command\Command;

class Application extends BaseApplication
{
    public function __construct(string $name = 'UNKNOWN', string $version = 'UNKNOWN')
    {
        parent::__construct($name, $version);
        
        $this->setName('Complex Object Comparison Console');
        $this->setVersion('1.0.0');
    }

    public function add(Command $command): ?Command
    {
        $command->setName('complex-object:' . $command->getName());
        return parent::add($command);
    }
}
