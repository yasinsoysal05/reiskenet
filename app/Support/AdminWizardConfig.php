<?php

namespace App\Support;

/**
 * Admin oluşturma/düzenleme sihirbazının adımları ve medya alanları (kaynak tipine göre).
 * Akış: Temel Bilgiler → SEO & Meta → Görseller → İçerik Editörü → Yayınla.
 */
class AdminWizardConfig
{
    /** @return array{steps: list<array<string, string>>, media: array<string, mixed>} */
    public static function for(string $resource, ?string $variant = null): array
    {
        return match ($resource) {
            'page' => self::page($variant),
            'category' => self::category($variant),
            'post' => self::post(),
            'product' => self::product(),
            'work' => self::work(),
            default => self::defaults(),
        };
    }

    /**
     * Tasarımda yalnızca kapak görseli kullanılıyor (banner alanı yok).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function coverMedia(array $overrides = []): array
    {
        return array_merge([
            'title' => __('admin.wizard_media_title'),
            'subtitle' => __('admin.wizard_media_subtitle'),
            'layout' => 'default',
            'cover' => true,
            'detail' => false,
            'banner' => false,
            'gallery' => false,
        ], $overrides);
    }

    /** @return array{steps: list<array<string, string>>, media: array<string, mixed>} */
    public static function page(?string $type): array
    {
        $media = self::coverMedia([
            'hint' => __('admin.wizard_media_hint_page'),
            'context' => 'blocks',
            'block_note' => match ($type) {
                'home' => __('admin.wizard_media_block_note_home'),
                'post_list' => __('admin.wizard_media_block_note_patterns'),
                default => __('admin.wizard_media_block_note_contact'),
            },
        ]);

        return [
            'steps' => self::steps(content: true, contentLabel: __('admin.wizard_step_blocks')),
            'media' => $media,
        ];
    }

    /** @return array{steps: list<array<string, string>>, media: array<string, mixed>} */
    public static function category(?string $type): array
    {
        return [
            'steps' => self::steps(content: true, contentLabel: __('admin.wizard_step_category_blocks')),
            'media' => self::coverMedia([
                'title' => 'Kategori Görseli',
                'hint' => __('admin.wizard_media_hint_category'),
            ]),
        ];
    }

    /** @return array{steps: list<array<string, string>>, media: array<string, mixed>} */
    public static function post(): array
    {
        return [
            'steps' => self::steps(content: true, contentLabel: __('admin.wizard_step_blocks')),
            'media' => self::coverMedia(['title' => 'Yazı Görselleri', 'hint' => 'Kapak: blog kartında ve listede. Banner: yazı sayfasının üst görseli (boşsa kapak kullanılır).', 'banner' => true, 'layout' => 'page-dual']),
        ];
    }

    /** @return array{steps: list<array<string, string>>, media: array<string, mixed>} */
    private static function defaults(): array
    {
        return [
            'steps' => self::steps(content: false),
            'media' => self::coverMedia(['hint' => '']),
        ];
    }

    /**
     * @return list<array{target: string, label: string, icon: string}>
     */
    private static function steps(bool $content, ?string $contentLabel = null): array
    {
        $steps = [
            ['target' => 'details', 'label' => __('admin.wizard_step_details'), 'icon' => 'wizardAccount'],
            ['target' => 'meta', 'label' => __('admin.wizard_step_meta'), 'icon' => 'wizardPersonal'],
            ['target' => 'address', 'label' => __('admin.wizard_step_media'), 'icon' => 'wizardAddress'],
        ];

        if ($content) {
            $steps[] = [
                'target' => 'social-links',
                'label' => $contentLabel ?? __('admin.wizard_step_content'),
                'icon' => 'wizardSocialLink',
            ];
        }

        $steps[] = ['target' => 'review-submit', 'label' => __('admin.wizard_step_publish'), 'icon' => 'wizardSubmit'];

        return $steps;
    }
}
