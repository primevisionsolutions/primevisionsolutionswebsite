<?php

declare(strict_types=1);

namespace App\Careers;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\PageResponder;
use Closure;

/**
 * Page « Carrières » (/carrieres) : offres publiées, pôles, compétences clés et filtres.
 */
final class JobBoardController implements Controller
{
    /**
     * @param Closure(): string $pageLanguage
     */
    public function __construct(
        private readonly JobOffers $offers,
        private readonly PageResponder $pages,
        private readonly Closure $pageLanguage,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->pages->cached($request, $route);
        if ($cached !== null) {
            return $cached;
        }

        $curLang = ($this->pageLanguage)();
        $board = new JobBoard($this->offers->published($curLang));
        $filters = JobFilters::fromRequest($request);
        $filteredJobs = $board->matching($filters);

        return $this->pages->respond($request, $route, [
            'curLang' => $curLang,
            'allJobs' => $board->jobs,
            'filterDept' => $filters->department,
            'filterSkill' => $filters->skill,
            'filterQ' => $filters->query,
            'departments' => $board->departments,
            'skillsFreq' => $board->skillCounts,
            'skillsLabel' => $board->skillLabels,
            'topSkills' => $board->topSkills($filters->skill),
            'filteredJobs' => $filteredJobs,
            'hasActiveFilter' => $filters->isActive(),
            'totalOpen' => count($board->jobs),
            'visibleN' => count($filteredJobs),
        ]);
    }
}
