<?php

use Fixture\Runtime\Http\AppRequest;

$factory = static fn(): AppRequest => AppRequest::fromGlobals();
$request = new AppRequest();
