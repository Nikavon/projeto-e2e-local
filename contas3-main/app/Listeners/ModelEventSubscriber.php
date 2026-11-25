<?php

namespace App\Listeners;

use App\Concerns\Live\Properties\WithUsersProperty;
use App\Events\UserDeleted;
use App\Events\UserSaved;
use Illuminate\Events\Dispatcher;
use Livewire\Attributes\Computed;
use ReflectionClass;

class ModelEventSubscriber
{
    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            UserDeleted::class,
            [ModelEventSubscriber::class, 'handleUserDeleted']
        );

        $events->listen(
            UserSaved::class,
            [ModelEventSubscriber::class, 'handleUserSaved']
        );
    }

    public function handleUserDeleted(UserDeleted $event): void
    {
        $this->isolateUserProperty()->unset();
    }

    public function handleUserSaved(UserSaved $event): void
    {
        $this->isolateUserProperty()->unset();
    }

    private function isolateUserProperty(): object
    {
        return new class
        {
            use WithUsersProperty;

            public function unset()
            {
                $class = new ReflectionClass($this);
                $method = $class->getMethod('users');
                $computedAttribute = $method->getAttributes(Computed::class)[0]->newInstance();
                $computedAttribute->handleMagicUnset();
            }
        };
    }
}
