<?php

namespace App\Http\Controllers\Concerns;

use App\Domain\Exceptions\BusinessRuleException;
use Closure;
use Illuminate\Http\RedirectResponse;

trait HandlesBusinessRules
{
    /**
     * Run a service call; a violated business rule becomes a flash error instead of a 500.
     *
     * @param Closure():mixed $action
     * @param Closure(mixed):RedirectResponse|string $redirect route URL or closure receiving the action result
     */
    protected function attempt(Closure $action, Closure|string $redirect, string $success): RedirectResponse
    {
        try {
            $result = $action();
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $target = $redirect instanceof Closure ? $redirect($result) : $redirect;

        return redirect($target)->with('success', $success);
    }
}
