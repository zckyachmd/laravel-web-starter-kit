<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTP Request Completion
    |--------------------------------------------------------------------------
    |
    | LOG_REQUEST_COMPLETION enables one completion log per request, excluding
    | health checks. Entries include the request context, route, method, status
    | and duration, not request bodies or query strings.
    |
    */

    'request_completion' => env('LOG_REQUEST_COMPLETION', false) === true,

];
