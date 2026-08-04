<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use App\Domain\Subscription;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SubscriptionTest extends TestCase
{
    public function test_can_create_valid_subscription(): void
    {
        $sub = new Subscription(1, '  USER@Example.COM  ', '  PHP  ');

        $this->assertEquals(1, $sub->getId());
        $this->assertEquals('user@example.com', $sub->getEmail());
        $this->assertEquals('PHP', $sub->getSearchTerm());
        $this->assertNotNull($sub->getCreatedAt());
    }

    public function test_null_or_empty_search_term_normalizes_to_null(): void
    {
        $sub1 = new Subscription(null, 'test@example.com', '   ');
        $this->assertNull($sub1->getSearchTerm());

        $sub2 = new Subscription(null, 'test@example.com', null);
        $this->assertNull($sub2->getSearchTerm());
    }

    public function test_throws_exception_on_invalid_email(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address format.');

        new Subscription(null, 'invalid-email-address');
    }

    public function test_matches_job(): void
    {
        $job = new Job('1', 'Senior PHP Developer', 'We need a Symfony/Laravel or Native PHP expert', 'Avature', 'Remote');

        $subMatchingTitle = new Subscription(1, 'dev@example.com', 'php');
        $this->assertTrue($subMatchingTitle->matchesJob($job));

        $subMatchingDesc = new Subscription(2, 'dev2@example.com', 'symfony');
        $this->assertTrue($subMatchingDesc->matchesJob($job));

        $subNoMatch = new Subscription(3, 'dev3@example.com', 'Python');
        $this->assertFalse($subNoMatch->matchesJob($job));

        $subNullTerm = new Subscription(4, 'dev4@example.com', null);
        $this->assertTrue($subNullTerm->matchesJob($job));
    }

    public function test_to_array(): void
    {
        $sub = new Subscription(5, 'candidate@example.com', 'PHP');
        $array = $sub->toArray();

        $this->assertEquals(5, $array['id']);
        $this->assertEquals('candidate@example.com', $array['email']);
        $this->assertEquals('PHP', $array['search_term']);
        $this->assertArrayHasKey('created_at', $array);
    }
}
