<?php

declare(strict_types=1);

it('serves the welcome page', function (): void {
    $this->get('/')->assertOk();
});

it('responds on the health endpoint', function (): void {
    $this->get('/up')->assertOk();
});
