<?php

namespace App\Support;

/**
 * Extra TinyMCE settings for the newsroom editor ("news" profile):
 * article-like editing canvas, ready-made styles, brand colour palette,
 * image captions, table styles, quick toolbars and word count.
 *
 * Note: values are passed to JS through the plugin, which converts double
 * quotes to single quotes — so avoid apostrophes inside these strings.
 */
class EditorConfig
{
    public static function news(): array
    {
        $v = @filemtime(public_path('css/editor-content.css')) ?: 1;

        return [
            'content_css' => asset('css/editor-content.css').'?v='.$v,
            'statusbar' => true,
            'elementpath' => false,
            'branding' => false,
            'toolbar_mode' => 'sliding',   // one compact row; extra tools open from the ⋯ button
            'toolbar_sticky' => true,
            'toolbar_sticky_offset' => 60,
            'min_height' => 680,
            'autoresize_bottom_margin' => 40,
            'browser_spellcheck' => true,
            'contextmenu' => 'link image table',

            'block_formats' => 'অনুচ্ছেদ (Paragraph)=p; উপশিরোনাম H2=h2; উপশিরোনাম H3=h3; ছোট শিরোনাম H4=h4',
            'font_size_formats' => '14px 16px 18px 20px 22px 24px 28px 32px',
            'line_height_formats' => '1.4 1.6 1.8 1.9 2.1',

            // Brand palette (works in light and dark mode on the website)
            'color_map' => [
                '0E2A5C', 'নেভি (Navy)',
                '1B7A3A', 'সবুজ (Green)',
                'B8913A', 'সোনালি (Gold)',
                'D7263D', 'লাল (Red)',
                '1C78C8', 'নীল (Blue)',
                '7C3AED', 'বেগুনি (Purple)',
                '334155', 'গাঢ় ধূসর (Dark grey)',
                '64748B', 'ধূসর (Grey)',
                'FFF1B8', 'হলুদ হাইলাইট',
                'EAF6EE', 'সবুজ হাইলাইট',
                'EEF4FC', 'নীল হাইলাইট',
                'FDECEE', 'লাল হাইলাইট',
            ],
            'color_cols' => 4,
            'custom_colors' => true,

            // Formats ▸ Styles: ready-made professional blocks
            'style_formats' => [
                ['title' => 'লিড অনুচ্ছেদ (Lead paragraph)', 'selector' => 'p', 'classes' => 'ei-lead'],
                ['title' => 'হাইলাইট (Highlight)', 'inline' => 'span', 'classes' => 'ei-highlight'],
                ['title' => 'ছোট লেখা (Small note)', 'inline' => 'span', 'classes' => 'ei-small'],
                ['title' => 'তথ্য বক্স — নীল (Info box)', 'block' => 'div', 'classes' => 'ei-box ei-box-info', 'wrapper' => true],
                ['title' => 'সফল/গুরুত্বপূর্ণ বক্স — সবুজ', 'block' => 'div', 'classes' => 'ei-box ei-box-success', 'wrapper' => true],
                ['title' => 'সতর্কতা বক্স — সোনালি', 'block' => 'div', 'classes' => 'ei-box ei-box-warning', 'wrapper' => true],
                ['title' => 'জরুরি বক্স — লাল', 'block' => 'div', 'classes' => 'ei-box ei-box-danger', 'wrapper' => true],
                ['title' => 'বড় উদ্ধৃতি (Pull quote)', 'block' => 'blockquote', 'classes' => 'ei-pullquote', 'wrapper' => true],
                ['title' => 'মূল পয়েন্ট তালিকা (Key points)', 'selector' => 'ul', 'classes' => 'ei-keypoints'],
                ['title' => 'ডোরাকাটা টেবিল (Striped table)', 'selector' => 'table', 'classes' => 'ei-table-striped'],
            ],
            'style_formats_autohide' => true,

            // Images: captions (figure/figcaption), lazy loading, no hard-coded sizes
            'image_caption' => true,
            'image_title' => true,
            'image_dimensions' => false,
            'image_class_list' => [
                ['title' => 'পূর্ণ প্রস্থ (Full width)', 'value' => 'ei-img-full'],
                ['title' => 'বামে (Left)', 'value' => 'ei-img-left'],
                ['title' => 'ডানে (Right)', 'value' => 'ei-img-right'],
            ],
            'media_live_embeds' => true,

            // Tables
            'table_default_attributes' => ['border' => '0'],
            'table_default_styles' => ['width' => '100%'],
            'table_header_type' => 'sectionCells',
            'table_class_list' => [
                ['title' => 'সাধারণ', 'value' => ''],
                ['title' => 'ডোরাকাটা (Striped)', 'value' => 'ei-table-striped'],
            ],

            // Links
            'link_default_target' => '_blank',
            'link_assume_external_targets' => 'https',
            'link_target_list' => [
                ['title' => 'নতুন ট্যাবে', 'value' => '_blank'],
                ['title' => 'একই ট্যাবে', 'value' => ''],
            ],

            // Clean pasting from Word / websites
            'paste_data_images' => false,
            'paste_webkit_styles' => 'color font-weight font-style text-decoration',
            'paste_remove_styles_if_webkit' => true,
            'invalid_styles' => 'font-family',

            // Quick toolbar when text is selected
            'quickbars_selection_toolbar' => 'bold italic underline | forecolor backcolor | quicklink h2 h3 blockquote',
            'quickbars_insert_toolbar' => false,
            'quickbars_image_toolbar' => 'alignleft aligncenter alignright | imageoptions',
        ];
    }
}
