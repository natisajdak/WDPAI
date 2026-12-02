<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\RequestHandlerInterface;
use App\Http\Response;
use App\View\View;

/**
 * Udostępnia widokom informacje o bieżącym żądaniu, np. ścieżkę do oznaczenia aktywnej pozycji menu.
 */
final class ViewContextMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly View $view)
    {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $this->view->share('currentPath', $request->path());

        return $next->handle($request);
    }
}
