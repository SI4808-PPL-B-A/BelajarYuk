<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DualResourceController extends Controller
{
    public function index(Request $request)
    {
        return $this->dispatch($request, 'index', [$request]);
    }

    public function store(Request $request)
    {
        return $this->dispatch($request, 'store', [$request]);
    }

    public function show(Request $request, $id)
    {
        return $this->dispatch($request, 'show', [(int) $id], [$request, $id]);
    }

    public function update(Request $request, $id)
    {
        return $this->dispatch($request, 'update', [$request, (int) $id], [$request, $id]);
    }

    public function partial(Request $request, $id)
    {
        return $this->dispatch($request, 'update', [$request, (int) $id], [$request, $id], 'partialUpdate');
    }

    public function destroy(Request $request, $id)
    {
        return $this->dispatch($request, 'destroy', [(int) $id], [$request, $id]);
    }

    private function dispatch(Request $request, string $method, array $apiArguments, array $htmlArguments = [], ?string $htmlMethod = null)
    {
        $api = $request->route('api');
        if ($request->expectsJson()) {
            return app($api)->{$method}(...$apiArguments);
        }

        if (! auth()->check()) {
            return redirect('/masuk');
        }

        $controller = app(ResourceController::class);
        $htmlMethod ??= $method;

        return $controller->{$htmlMethod}(...($htmlArguments ?: $apiArguments));
    }
}
