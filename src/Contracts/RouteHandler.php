<?php

namespace LaraBoom\Contracts;

use Illuminate\Http\Request;

interface RouteHandler
{
    public function handle(Request $request, object $owner): mixed;
}
