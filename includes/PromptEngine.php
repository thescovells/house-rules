<?php
/**
 * House Rules - Prompt Engine
 * Compiles dynamic brand context into structured prompts for LLMs and Human Creators
 */

require_once __DIR__ . '/BrandModel.php';

class PromptEngine {

    /**
     * Build context based on task type
     * Task types:
     * - 'copywriting' (Blog, ad copy, emails, press releases)
     * - 'ui_design' (Landing pages, components, design tokens, HTML/CSS)
     * - 'image_gen' (Midjourney, DALL-E, Imagen, visual prompting)
     * - 'strategy' (Positioning, pitch decks, competitive intelligence)
     * - 'full' (Complete brand dossier)
     */
    public static function buildPrompt(int $brandId, string $task = 'copywriting', array $options = [], ?int $workspaceId = null): array {
        if ($workspaceId === null) {
            return ['error' => 'Workspace context required'];
        }
        $brand = BrandModel::getById($brandId, $workspaceId);
        if (!$brand) {
            return ['error' => 'Brand not found'];
        }

        $dossier = BrandModel::getFullBrandDossier($brandId, $workspaceId);
        $sections = [];
        $structuredData = [
            'brand_name' => $brand['name'],
            'uuid' => $brand['uuid'],
            'task' => $task,
        ];

        // 1. Root System Primer & Identity
        $sections[] = "# Brand Context: " . $brand['name'] . ($brand['tagline'] ? " — " . $brand['tagline'] : "");
        if (!empty($brand['system_prompt_primer'])) {
            $sections[] = "## Core Persona & Identity Primer\n" . $brand['system_prompt_primer'];
            $structuredData['system_primer'] = $brand['system_prompt_primer'];
        }

        // 2. Competitor Red Lines (Always inject as anti-brand guardrails)
        if (!empty($brand['competitor_watchouts'])) {
            $sections[] = "## ⚠️ Anti-Brand & Competitor Red Lines (Strict Negative Constraints)\n" . $brand['competitor_watchouts'];
            $structuredData['competitor_watchouts'] = $brand['competitor_watchouts'];
        }

        // 3. Task-Specific Section Assembly
        switch ($task) {
            case 'copywriting':
            case 'ad_copy':
            case 'email_campaign':
            case 'blog_post':
                self::appendCopywritingContext($dossier, $sections, $structuredData);
                break;

            case 'ui_design':
            case 'frontend_code':
            case 'landing_page':
                self::appendVisualIdentityContext($dossier, $sections, $structuredData);
                self::appendTypographyContext($dossier, $sections, $structuredData);
                self::appendLogoContext($dossier, $sections, $structuredData);
                break;

            case 'image_gen':
            case 'photography':
            case 'creative_direction':
                self::appendVisualGuidelinesContext($dossier, $sections, $structuredData);
                self::appendDistinctiveAssetsContext($dossier, $sections, $structuredData);
                break;

            case 'strategy':
            case 'pitch_deck':
                self::appendDistinctiveAssetsContext($dossier, $sections, $structuredData);
                self::appendCopywritingContext($dossier, $sections, $structuredData);
                self::appendExemplarsContext($dossier, $sections, $structuredData);
                break;

            case 'full':
            default:
                self::appendCopywritingContext($dossier, $sections, $structuredData);
                self::appendVisualIdentityContext($dossier, $sections, $structuredData);
                self::appendTypographyContext($dossier, $sections, $structuredData);
                self::appendLogoContext($dossier, $sections, $structuredData);
                self::appendDistinctiveAssetsContext($dossier, $sections, $structuredData);
                self::appendVisualGuidelinesContext($dossier, $sections, $structuredData);
                self::appendExemplarsContext($dossier, $sections, $structuredData);
                break;
        }

        // 4. Custom Task Instruction Injection
        if (!empty($options['user_task_instructions'])) {
            $sections[] = "## Your Task Instructions\n" . $options['user_task_instructions'];
        }

        $markdownPrompt = implode("\n\n", $sections);

        return [
            'brand_id' => $brand['id'],
            'brand_name' => $brand['name'],
            'task' => $task,
            'markdown' => $markdownPrompt,
            'structured' => $structuredData
        ];
    }

    private static function appendCopywritingContext(array $dossier, array &$sections, array &$data): void {
        $copy = $dossier['copy_guidelines'] ?? null;
        if (!$copy) return;

        $lines = ["## Tone of Voice (ToV) Guidelines"];

        if (!empty($copy['tov_pillars'])) {
            $lines[] = "### Core Personality Pillars";
            foreach ((array)$copy['tov_pillars'] as $p) {
                if (is_array($p)) {
                    $pTitle = $p['title'] ?? 'Pillar';
                    $pDesc = $p['description'] ?? '';
                    $lines[] = "- **{$pTitle}:** {$pDesc}";
                } else {
                    $lines[] = "- **{$p}**";
                }
            }
            $data['tov_pillars'] = $copy['tov_pillars'];
        }

        if (!empty($copy['tov_do_markdown'])) {
            $lines[] = "### Tone of Voice: Do's\n" . $copy['tov_do_markdown'];
            $data['tov_do'] = $copy['tov_do_markdown'];
        }

        if (!empty($copy['tov_dont_markdown'])) {
            $lines[] = "### Tone of Voice: Don'ts & Banned Patterns\n" . $copy['tov_dont_markdown'];
            $data['tov_dont'] = $copy['tov_dont_markdown'];
        }

        if (!empty($copy['sample_copy_markdown'])) {
            $lines[] = "### Benchmark Copy Sample\n" . $copy['sample_copy_markdown'];
            $data['sample_copy'] = $copy['sample_copy_markdown'];
        }

        $sections[] = implode("\n\n", $lines);
    }

    private static function appendVisualIdentityContext(array $dossier, array &$sections, array &$data): void {
        $colors = $dossier['colors'] ?? [];
        $pairings = $dossier['pairings'] ?? [];
        if (empty($colors)) return;

        $lines = ["## Color Palette & Visual Constraints"];
        $colorList = [];

        foreach ($colors as $c) {
            $primaryFlag = $c['is_primary_brand_color'] ? ' (PRIMARY)' : '';
            $domain = ($c['usage_domain'] === 'internal_only') ? ' [INTERNAL ONLY - NEVER USE IN PUBLIC ADS]' : '';
            $desc = $c['ratio_guidelines_markdown'] ? " — " . $c['ratio_guidelines_markdown'] : "";
            $lines[] = "- **{$c['name']}**: `{$c['hex']}`{$primaryFlag}{$domain}{$desc}";
            $colorList[] = [
                'name' => $c['name'],
                'hex' => $c['hex'],
                'is_primary' => (bool)$c['is_primary_brand_color'],
                'domain' => $c['usage_domain']
            ];
        }

        if (!empty($pairings)) {
            $lines[] = "\n### Strict Color Contrast & Pairing Rules";
            foreach ($pairings as $p) {
                $lines[] = "- **Background: {$p['bg_name']} ({$p['bg_hex']})**: {$p['pairing_notes']}";
            }
        }

        $data['colors'] = $colorList;
        $sections[] = implode("\n", $lines);
    }

    private static function appendTypographyContext(array $dossier, array &$sections, array &$data): void {
        $typo = $dossier['typography'] ?? [];
        if (empty($typo)) return;

        $lines = ["## Typography & Font Hierarchy"];
        $fontList = [];

        foreach ($typo as $t) {
            $roleUpper = strtoupper($t['role']);
            $embed = $t['url_embed'] ? " (Embed: `{$t['url_embed']}`)" : "";
            $usage = $t['usage_markdown'] ? " — {$t['usage_markdown']}" : "";
            $lines[] = "- **{$roleUpper}**: {$t['font_family']} [Weights: {$t['weights']}]{$embed}{$usage}";
            $fontList[] = [
                'role' => $t['role'],
                'font_family' => $t['font_family'],
                'weights' => $t['weights'],
                'embed_url' => $t['url_embed']
            ];
        }

        $data['typography'] = $fontList;
        $sections[] = implode("\n", $lines);
    }

    private static function appendLogoContext(array $dossier, array &$sections, array &$data): void {
        $logos = $dossier['logos'] ?? [];
        if (empty($logos)) return;

        $lines = ["## Logo Guidelines & Clear Space"];
        $logoList = [];

        foreach ($logos as $l) {
            $rules = $l['clear_space_rules'] ? " | Clear space: {$l['clear_space_rules']}" : "";
            $lines[] = "- **{$l['name']}** ({$l['orientation']}, mode: {$l['mode']}, min: {$l['min_size_digital_px']}px){$rules}";
            $logoList[] = [
                'name' => $l['name'],
                'orientation' => $l['orientation'],
                'mode' => $l['mode'],
                'svg_url' => $l['url_embeddable_svg'],
                'min_size_px' => $l['min_size_digital_px']
            ];
        }

        $data['logos'] = $logoList;
        $sections[] = implode("\n", $lines);
    }

    private static function appendDistinctiveAssetsContext(array $dossier, array &$sections, array &$data): void {
        $assets = $dossier['distinctive_assets'] ?? [];
        if (empty($assets)) return;

        $lines = ["## Jenni Romaniuk Distinctive Asset Matrix (Strategic Weight)"];
        $assetList = [];

        foreach ($assets as $a) {
            $strategy = strtoupper($a['strategy_tag']);
            $rules = $a['usage_rules'] ? " — {$a['usage_rules']}" : "";
            $lines[] = "- **{$a['name']}** [Type: {$a['type']} | Strategy: `{$strategy}` | Fame: {$a['fame_score']}/100, Uniqueness: {$a['uniqueness_score']}/100]{$rules}";
            $assetList[] = [
                'name' => $a['name'],
                'type' => $a['type'],
                'strategy' => $a['strategy_tag'],
                'fame' => $a['fame_score'],
                'uniqueness' => $a['uniqueness_score']
            ];
        }

        $data['distinctive_assets'] = $assetList;
        $sections[] = implode("\n", $lines);
    }

    private static function appendVisualGuidelinesContext(array $dossier, array &$sections, array &$data): void {
        $visual = $dossier['visual_guidelines'] ?? null;
        if (!$visual) return;

        $lines = ["## Visual, Photography & Art Direction Guidelines"];

        if (!empty($visual['imagery_description'])) {
            $lines[] = "### Photography & Imagery Aesthetic\n" . $visual['imagery_description'];
            $data['imagery_description'] = $visual['imagery_description'];
        }

        if (!empty($visual['illustration_description'])) {
            $lines[] = "### Illustration & Iconography Style\n" . $visual['illustration_description'];
            $data['illustration_description'] = $visual['illustration_description'];
        }

        $sections[] = implode("\n\n", $lines);
    }

    private static function appendExemplarsContext(array $dossier, array &$sections, array &$data): void {
        $exemplars = $dossier['exemplars'] ?? [];
        if (empty($exemplars)) return;

        $lines = ["## Best-in-Class Campaign Benchmarks"];
        foreach ($exemplars as $ex) {
            $why = $ex['why_it_works'] ? " ({$ex['why_it_works']})" : "";
            $lines[] = "- **{$ex['campaign_name']}** [{$ex['format']}]{$why}";
        }
        $sections[] = implode("\n", $lines);
    }
}
