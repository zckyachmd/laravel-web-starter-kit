@include('errors.document', ['status' => $exception->getStatusCode(), 'messageKey' => '5xx'])
