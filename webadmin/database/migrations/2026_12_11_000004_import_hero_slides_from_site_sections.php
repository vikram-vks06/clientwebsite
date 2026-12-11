<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (DB::table('contents')->where('type', 'site')->where('slug', 'hero')->get(['app_client_id', 'body']) as $section) {
            if (DB::table('hero_slides')->where('app_client_id', $section->app_client_id)->exists()) continue;
            $document = new DOMDocument('1.0', 'UTF-8');
            @$document->loadHTML('<?xml encoding="UTF-8">' . $section->body, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $xpath = new DOMXPath($document);
            $nodes = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " hero-slide ")]');
            foreach ($nodes ?: [] as $order => $node) {
                $find = static fn(string $query) => $xpath->query($query, $node)?->item(0);
                $heading = $find('.//h2');
                $highlight = $heading ? $xpath->query('.//span', $heading)?->item(0)?->textContent : null;
                $title = '';
                if ($heading) foreach ($heading->childNodes as $child) if ($child->nodeName !== 'span') $title .= $child->textContent;
                $buttonNodes = $xpath->query('.//a[contains(@class,"btn-primary") or contains(@class,"btn-outline")]', $node);
                $buttons = [];
                foreach ($buttonNodes ?: [] as $button) $buttons[] = $button;
                $image = $find('.//img');
                $badge = $find('.//*[contains(concat(" ", normalize-space(@class), " "), " slide-badge ")]');
                $eyebrow = $badge?->textContent;
                $eyebrow = $eyebrow ? trim(preg_replace('/\s+/', ' ', $eyebrow)) : null;
                DB::table('hero_slides')->insert([
                    'app_client_id' => $section->app_client_id,
                    'eyebrow' => $eyebrow,
                    'title' => trim(preg_replace('/\s+/', ' ', $title)) ?: 'Welcome',
                    'highlight' => $highlight ? trim($highlight) : null,
                    'description' => trim($find('.//p')?->textContent ?? '') ?: null,
                    'image' => $image?->getAttribute('src') ?: null,
                    'image_alt' => $image?->getAttribute('alt') ?: null,
                    'primary_label' => isset($buttons[0]) ? trim($buttons[0]->textContent) : null,
                    'primary_url' => isset($buttons[0]) ? $buttons[0]->getAttribute('href') : null,
                    'secondary_label' => isset($buttons[1]) ? trim($buttons[1]->textContent) : null,
                    'secondary_url' => isset($buttons[1]) ? $buttons[1]->getAttribute('href') : null,
                    'sort_order' => $order + 1,
                    'is_active' => true,
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Imported slides can be edited after migration; retain them on rollback.
    }
};
