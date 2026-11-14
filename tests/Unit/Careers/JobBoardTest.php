<?php

declare(strict_types=1);

namespace App\Tests\Unit\Careers;

use App\Careers\JobBoard;
use App\Careers\JobFilters;
use App\Http\Request;
use PHPUnit\Framework\TestCase;

final class JobBoardTest extends TestCase
{
    private function board(): JobBoard
    {
        return new JobBoard([
            ['title' => 'Développeur PHP', 'department' => 'Tech', 'skills_list' => ['PHP', 'Symfony', 'MySQL'], 'location' => 'Paris'],
            ['title' => 'Data engineer', 'department' => 'Data', 'skills_list' => ['Python', 'SQL'], 'location' => 'Lyon'],
            ['title' => 'Designer UI', 'department' => 'Tech', 'skills_list' => ['Figma', 'php '], 'location' => 'Paris'],
        ]);
    }

    public function testFacets(): void
    {
        $board = $this->board();

        self::assertSame(['Tech' => 2, 'Data' => 1], $board->departments);
        self::assertSame(2, $board->skillCounts['php']);
        self::assertSame('PHP', $board->skillLabels['php'], 'premier libellé rencontré');
        self::assertSame(['php', 'python', 'figma', 'symfony', 'sql', 'mysql'], array_keys($board->topSkills('')));
    }

    public function testFilters(): void
    {
        $board = $this->board();
        $titles = static fn(array $jobs): array => array_column($jobs, 'title');

        self::assertSame(['Développeur PHP', 'Designer UI'], $titles($board->matching(new JobFilters('Tech'))));
        self::assertSame(['Développeur PHP', 'Designer UI'], $titles($board->matching(new JobFilters('all', 'php'))));
        self::assertSame(['Data engineer'], $titles($board->matching(new JobFilters('all', '', 'LYON'))));
        self::assertSame([], $board->matching(new JobFilters('Data', 'php')));
    }

    public function testFiltersAreReadFromTheUrl(): void
    {
        $filters = JobFilters::fromRequest(new Request('GET', '/carrieres', ['dept' => ' Tech ', 'skill' => ' PHP', 'q' => ['x']]));

        self::assertSame('Tech', $filters->department);
        self::assertSame('php', $filters->skill);
        self::assertSame('', $filters->query);
        self::assertTrue($filters->isActive());
        self::assertFalse(JobFilters::fromRequest(new Request('GET', '/carrieres'))->isActive());
    }
}
