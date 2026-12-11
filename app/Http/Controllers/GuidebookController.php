<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GuidebookController extends Controller
{
    /**
     * Supported guidebook locales.
     *
     * @var array<int, string>
     */
    protected const SUPPORTED_LANGS = ['en', 'id'];

    /**
     * Explicit allow-list of guidebook sections.
     *
     * @var array<string, array{title: string, title_id: string, group: string, group_id: string, file: string, role?: string, supplier_visible: bool}>
     */
    protected const SECTIONS = [
        'getting-started' => [
            'title' => 'Getting Started & Handoffs',
            'title_id' => 'Memulai & Handoff',
            'group' => 'Overview',
            'group_id' => 'Ringkasan',
            'file' => 'getting-started.md',
            'supplier_visible' => true,
        ],
        'role-admin' => [
            'title' => 'Administrator',
            'title_id' => 'Administrator',
            'group' => 'Role Guides',
            'group_id' => 'Panduan Role',
            'file' => 'role-admin.md',
            'role' => 'admin',
            'supplier_visible' => false,
        ],
        'role-engineering' => [
            'title' => 'Engineering',
            'title_id' => 'Engineering',
            'group' => 'Role Guides',
            'group_id' => 'Panduan Role',
            'file' => 'role-engineering.md',
            'role' => 'engineering',
            'supplier_visible' => false,
        ],
        'role-quality-engineer' => [
            'title' => 'Quality Engineer',
            'title_id' => 'Quality Engineer',
            'group' => 'Role Guides',
            'group_id' => 'Panduan Role',
            'file' => 'role-quality-engineer.md',
            'role' => 'quality_engineer',
            'supplier_visible' => false,
        ],
        'role-supplier' => [
            'title' => 'Supplier Portal',
            'title_id' => 'Portal Supplier',
            'group' => 'Role Guides',
            'group_id' => 'Panduan Role',
            'file' => 'role-supplier.md',
            'role' => 'supplier',
            'supplier_visible' => true,
        ],
        'role-production' => [
            'title' => 'Production',
            'title_id' => 'Production',
            'group' => 'Role Guides',
            'group_id' => 'Panduan Role',
            'file' => 'role-production.md',
            'role' => 'production',
            'supplier_visible' => false,
        ],
        'module-prerequisites' => [
            'title' => 'Before Creating a Part',
            'title_id' => 'Sebelum Membuat Part',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-prerequisites.md',
            'supplier_visible' => false,
        ],
        'module-parts-bom' => [
            'title' => 'Parts, Revisions & BOM',
            'title_id' => 'Parts, Revisions & BOM',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-parts-bom.md',
            'supplier_visible' => false,
        ],
        'module-csr-customers' => [
            'title' => 'Customers & CSR Profiles',
            'title_id' => 'Customers & CSR Profile',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-csr-customers.md',
            'supplier_visible' => false,
        ],
        'module-ppap-vaults' => [
            'title' => 'PPAP Quality Vaults',
            'title_id' => 'PPAP Quality Vaults',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-ppap-vaults.md',
            'supplier_visible' => false,
        ],
        'module-core-tools' => [
            'title' => 'Core Tools & Golden Thread',
            'title_id' => 'Core Tools & Golden Thread',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-core-tools.md',
            'supplier_visible' => false,
        ],
        'module-ecr-4m' => [
            'title' => 'Change Management (ECN/4M)',
            'title_id' => 'Change Management (ECN/4M)',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-ecr-4m.md',
            'supplier_visible' => false,
        ],
        'module-approvals-release-admin' => [
            'title' => 'Approvals, Release & Admin',
            'title_id' => 'Approvals, Release & Admin',
            'group' => 'Modules & Forms',
            'group_id' => 'Modul & Form',
            'file' => 'module-approvals-release-admin.md',
            'supplier_visible' => false,
        ],
    ];

    /**
     * Localized UI strings for the docs chrome.
     *
     * @var array<string, array<string, string>>
     */
    protected const UI_LABELS = [
        'en' => [
            'back_to_app' => 'Back to App',
            'search_placeholder' => 'Search roles, modules, forms... (press /)',
            'search_mobile' => 'Search docs...',
            'you' => 'You',
            'recommended' => 'Recommended for your role',
            'previous' => 'Previous',
            'next' => 'Next',
            'on_this_page' => 'On this page',
            'no_subsections' => 'No subsections.',
        ],
        'id' => [
            'back_to_app' => 'Kembali ke Aplikasi',
            'search_placeholder' => 'Cari role, modul, form... (tekan /)',
            'search_mobile' => 'Cari dokumen...',
            'you' => 'Anda',
            'recommended' => 'Direkomendasikan untuk role Anda',
            'previous' => 'Sebelumnya',
            'next' => 'Berikutnya',
            'on_this_page' => 'Di halaman ini',
            'no_subsections' => 'Tidak ada subbagian.',
        ],
    ];

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $lang = $this->resolveLanguage($request);

        $isSupplierOnly = $user->hasRole('supplier')
            && ! $user->isAdmin()
            && ! $user->hasAnyRole(['engineering', 'quality_engineer', 'production']);

        $visibleSections = [];
        foreach (self::SECTIONS as $slug => $meta) {
            if ($isSupplierOnly && ! $meta['supplier_visible']) {
                continue;
            }

            $title = $lang === 'id' ? $meta['title_id'] : $meta['title'];
            $group = $lang === 'id' ? $meta['group_id'] : $meta['group'];
            $raw = $this->loadMarkdown($meta['file'], $lang);

            $rawHtml = Str::markdown($raw, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);
            $tocData = $this->extractTocAndInjectAnchors($rawHtml);

            $visibleSections[$slug] = array_merge($meta, [
                'slug' => $slug,
                'title' => $title,
                'group' => $group,
                'raw' => $raw,
                'search_text' => Str::lower($title.' '.$group.' '.strip_tags($rawHtml)),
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
            'lang' => $lang,
            'labels' => self::UI_LABELS[$lang] ?? self::UI_LABELS['en'],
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

    protected function resolveLanguage(Request $request): string
    {
        $requested = strtolower((string) $request->query('lang', ''));
        if (in_array($requested, self::SUPPORTED_LANGS, true)) {
            $request->session()->put('guidebook_lang', $requested);

            return $requested;
        }

        $stored = (string) $request->session()->get('guidebook_lang', 'en');

        return in_array($stored, self::SUPPORTED_LANGS, true) ? $stored : 'en';
    }

    protected function loadMarkdown(string $file, string $lang): string
    {
        if ($lang === 'id') {
            $idPath = resource_path('docs/guidebook/id/'.$file);
            if (File::exists($idPath)) {
                return File::get($idPath);
            }
        }

        $enPath = resource_path('docs/guidebook/'.$file);

        return File::exists($enPath) ? File::get($enPath) : '';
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
