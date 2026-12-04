<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Symfony test requests default to "en-us"; the site's primary language is Arabic.
        $this->withHeader('Accept-Language', 'ar');
    }
}
