<?php

namespace command;

use PHPUnit\Framework\TestCase;

class AbstractCommandTest extends TestCase
{
    private $parameters;
    private $command;

    protected function setUp(): void
    {
        $this->parameters = [
            'old' => 'state',
            'new' => 'state',
        ];
        $this->command = new class($this->parameters) extends AbstractCommand {
            public $executeWasCalled = false;
            public $undoWasCalled = false;
            public $undoCallCount = 0;
            public $serializeWakeupWasCalled = false;
            public $wakeupWasCalled = false;

            public function execute()
            {
                $this->executeWasCalled = true;
            }

            public function undo()
            {
                $this->undoWasCalled = true;
                $this->undoCallCount++;
            }

            public function __wakeup()
            {
                parent::__wakeup();
                $this->serializeWakeupWasCalled = true;
            }

            public function wakeup()
            {
                $this->wakeupWasCalled = true;
            }

            public function getInputParameters()
            {
                return $this->parameters;
            }
        };
    }

    public function testCommandWasInitialized()
    {
        self::assertTrue($this->command->serializeWakeupWasCalled, '::__wakeup() was not called');
        self::assertTrue($this->command->wakeupWasCalled, '::wakeup() was not called');
        self::assertSame($this->parameters, $this->command->getInputParameters());
    }

    public function testProvisionMergesIntoExistingParameters()
    {
        $this->command->provision([
            'new' => 'updated',
            'extra' => 'value',
        ]);
        self::assertSame([
            'old' => 'state',
            'new' => 'updated',
            'extra' => 'value',
        ], $this->command->getInputParameters());
    }

    public function testCommandExecute()
    {
        self::assertFalse($this->command->executeWasCalled, 'execute should not be called yet');
        $this->command->execute();
        self::assertTrue($this->command->executeWasCalled, 'execute should be called');
    }

    public function testCommandUndo()
    {
        self::assertFalse($this->command->undoWasCalled, 'undo should not be called yet');
        $this->command->undo();
        self::assertTrue($this->command->undoWasCalled, 'undo should be called');
    }

    public function testCommandUndoTwice()
    {
        self::assertSame(0, $this->command->undoCallCount, 'undo should not be called yet');
        $this->command->undo();
        $this->command->undo();
        self::assertSame(2, $this->command->undoCallCount, 'undo should be called twice');
        self::assertTrue($this->command->undoWasCalled, 'undo should be called');
    }
}
