<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GuidebookController extends Controller
{
    /**
     * Explicit allow-list of guidebook sections.
     *
     * @var array<string, array{title: string, group: string, file: string, role?: string, supplier_visible: bool}>
     */
    protected const SECTIONS = [
        'getting-started' => [
            'title' => 'Getting Started & Handoffs',
            'group' => 'Overview',
            'file' => 'getting-started.md',
            'supplier_visible' => true,
        ],
        'role-admin' => [
            'title' => 'Administrator',
            'group' => 'Role Guides',
            'file' => 'role-admin.md',
            'role' => 'admin',
            'supplier_visible' => false,
        ],
        'role-engineering' => [
            'title' => 'Engineering',
            'group' => 'Role Guides',
            'file' => 'role-engineering.md',
            'role' => 'engineering',
            'supplier_visible' => false,
        ],
        'role-quality-engineer' => [
            'title' => 'Quality Engineer',
            'group' => 'Role Guides',
            'file' => 'role-quality-engineer.md',
            'role' => 'quality_engineer',
            'supplier_visible' => false,
        ],
        'role-supplier' => [
            'title' => 'Supplier Portal',
            'group' => 'Role Guides',
            'file' => 'role-supplier.md',
            'role' => 'supplier',
            'supplier_visible' => true,
        ],
        'role-production' => [
            'title' => 'Production',
            'group' => 'Role Guides',
            'file' => 'role-production.md',
            'role' => 'production',
            'supplier_visible' => false,
        ],
        'module-prerequisites' => [
            'title' => 'Before Creating a Part',
            'group' => 'Modules & Forms',
            'file' => 'module-prerequisites.md',
            'supplier_visible' => false,
        ],
        'module-parts-bom' => [
            'title' => 'Parts, Revisions & BOM',
            'group' => 'Modules & Forms',
            'file' => 'module-parts-bom.md',
            'supplier_visible' => false,
        ],
        'module-csr-customers' => [
            'title' => 'Customers & CSR Profiles',
            'group' => 'Modules & Forms',
            'file' => 'module-csr-customers.md',
            'supplier_visible' => false,
        ],
        'module-ppap-vaults' => [
            'title' => 'PPAP Quality Vaults',
            'group' => 'Modules & Forms',
            'file' => 'module-ppap-vaults.md',
            'supplier_visible' => false,
        ],
        'module-core-tools' => [
            'title' => 'Core Tools & Golden Thread',
            'group' => 'Modules & Forms',
            'file' => 'module-core-tools.md',
            'supplier_visible' => false,
        ],
        'module-ecr-4m' => [
            'title' => 'Change Management (ECN/4M)',
            'group' => 'Modules & Forms',
            'file' => 'module-ecr-4m.md',
            'supplier_visible' => false,
        ],
        'module-approvals-release-admin' => [
            'title' => 'Approvals, Release & Admin',
            'group' => 'Modules & Forms',
            'file' => 'module-approvals-release-admin.md',
            'supplier_visible' => false,
        ],
    ];

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $isSupplierOnly = $user->hasRole('supplier')
            && ! $user->isAdmin()
            && ! $user->hasAnyRole(['engineering', 'quality_engineer', 'production']);

        $visibleSections = [];
        foreach (self::SECTIONS as $slug => $meta) {
            if ($isSupplierOnly && ! $meta['supplier_visible']) {
                continue;
            }

            $path = resource_path('docs/guidebook/'.$meta['file']);
            $raw = File::exists($path) ? File::get($path) : '';

            $rawHtml = Str::markdown($raw, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);
            $tocData = $this->extractTocAndInjectAnchors($rawHtml);

            $visibleSections[$slug] = array_merge($meta, [
                'slug' => $slug,
                'raw' => $raw,
                'search_text' => Str::lower($meta['title'].' '.$meta['group'].' '.strip_tags($rawHtml)),
                'html' => $tocData['html'],
                'toc' => $tocData['toc'],
            ]);
        }

        $primaryRoleSlug = $this->resolvePrimaryRoleSlug($user);
        $requestedSlug = (string) $request->query('section', '');

        if ($requestedSlug !== '') {
            if (! array_key_exists($requestedSlug, self::SECTIONS)) {
                abort(404);
            }
            if (! array_key_exists($requestedSlug, $visibleSections)) {
                abort(403);
            }
            $activeSlug = $requestedSlug;
        } else {
            $activeSlug = array_key_exists($primaryRoleSlug, $visibleSections)
                ? $primaryRoleSlug
                : array_key_first($visibleSections);
        }

        $groupedSections = collect($visibleSections)->groupBy('group');
        $slugOrder = array_keys($visibleSections);
        $currentIndex = array_search($activeSlug, $slugOrder, true);
        $prevSlug = $currentIndex !== false && $currentIndex > 0 ? $slugOrder[$currentIndex - 1] : null;
        $nextSlug = $currentIndex !== false && $currentIndex < count($slugOrder) - 1 ? $slugOrder[$currentIndex + 1] : null;

        return view('guidebook.index', [
            'sections' => $visibleSections,
            'groupedSections' => $groupedSections,
            'activeSection' => $visibleSections[$activeSlug],
            'activeSlug' => $activeSlug,
            'toc' => $visibleSections[$activeSlug]['toc'],
            'primaryRoleSlug' => $primaryRoleSlug,
            'prevSection' => $prevSlug ? $visibleSections[$prevSlug] : null,
            'nextSection' => $nextSlug ? $visibleSections[$nextSlug] : null,
        ]);
    }

    /**
     * Inject unique slugified id attributes on H2/H3 headings and extract TOC items.
     *
     * @return array{html: string, toc: array<int, array{id: string, text: string, level: int}>}
     */
    protected function extractTocAndInjectAnchors(string $html): array
    {
        $toc = [];
        $used = [];

        $updatedHtml = preg_replace_callback('/<h([23])>(.*?)<\/h\1>/is', function (array $m) use (&$toc, &$used): string {
            $level = (int) $m[1];
            $inner = $m[2];
            $text = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5));
            $baseId = Str::slug($text) ?: 'section';
            $id = $baseId;
            $suffix = 2;
            while (isset($used[$id])) {
                $id = "{$baseId}-{$suffix}";
                $suffix++;
            }
            $used[$id] = true;

            $toc[] = [
                'id' => $id,
                'text' => $text,
                'level' => $level,
            ];

            return "<h{$level} id=\"{$id}\">{$inner}</h{$level}>";
        }, $html) ?? $html;

        return [
            'html' => $updatedHtml,
            'toc' => $toc,
        ];
    }

    protected function resolvePrimaryRoleSlug(User $user): string
    {
        if ($user->isAdmin()) {
            return 'role-admin';
        }
        foreach (['engineering', 'quality_engineer', 'supplier', 'production'] as $role) {
            if ($user->hasRole($role)) {
                return 'role-'.str_replace('_', '-', $role);
            }
        }

        return 'getting-started';
    }
}
