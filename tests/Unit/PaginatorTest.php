<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Paginator;
use PHPUnit\Framework\TestCase;

class PaginatorTest extends TestCase
{
    public function testFirstPageComputesBounds(): void
    {
        $pagination = new Paginator(25, 1, 10);

        $this->assertSame(1, $pagination->page());
        $this->assertSame(3, $pagination->lastPage());
        $this->assertSame(0, $pagination->offset());
        $this->assertSame(1, $pagination->from());
        $this->assertSame(10, $pagination->to());
        $this->assertFalse($pagination->hasPrevious());
        $this->assertTrue($pagination->hasNext());
        $this->assertSame(2, $pagination->nextPage());
        $this->assertSame([1, 2, 3], $pagination->pages());
    }

    public function testLastPageHasNoNext(): void
    {
        $pagination = new Paginator(25, 3, 10);

        $this->assertSame(20, $pagination->offset());
        $this->assertSame(21, $pagination->from());
        $this->assertSame(25, $pagination->to());
        $this->assertTrue($pagination->hasPrevious());
        $this->assertFalse($pagination->hasNext());
        $this->assertSame(2, $pagination->previousPage());
    }

    public function testOutOfRangeAndInvalidValuesAreClamped(): void
    {
        $tooHigh = new Paginator(12, 99, 10);
        $this->assertSame(2, $tooHigh->page());

        $tooLow = new Paginator(12, -4, 10);
        $this->assertSame(1, $tooLow->page());

        $zeroPerPage = new Paginator(5, 1, 0);
        $this->assertSame(1, $zeroPerPage->perPage());
        $this->assertSame(5, $zeroPerPage->lastPage());
    }

    public function testEmptyResultHasSinglePage(): void
    {
        $pagination = new Paginator(0, 1, 10);

        $this->assertSame(1, $pagination->lastPage());
        $this->assertSame(0, $pagination->from());
        $this->assertSame(0, $pagination->to());
        $this->assertFalse($pagination->hasNext());
        $this->assertFalse($pagination->hasPrevious());
    }

    public function testPagesAreWindowedAroundCurrentPage(): void
    {
        $pagination = new Paginator(200, 10, 10);

        $this->assertSame([8, 9, 10, 11, 12], $pagination->pages());
    }
}
