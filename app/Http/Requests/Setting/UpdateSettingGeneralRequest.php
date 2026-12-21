<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingGeneralRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $siteBaseLangRule = $this->routeIs('settings.general.update') ? 'required|string' : 'nullable|string';

        return [
            'site_base_lang' => $siteBaseLangRule,
            'title'          => 'nullable|string',
            'tagline'        => 'nullable|string',
            'desc'           => 'nullable|string',
            'address'        => 'nullable|string',
            'map'            => 'nullable|string',
            'logo'           => 'nullable|image',
            'email'          => 'nullable|string',
            'default_meta_title' => 'nullable|string|max:255',
            'default_meta_description' => 'nullable|string',
            'default_meta_keywords' => 'nullable|string|max:255',
            'default_meta_image' => 'nullable|string|max:500',
            'topbar_enabled' => 'nullable|boolean',
            'topbar_instagram_url' => 'nullable|string|max:500',
            'topbar_instagram_text_tr' => 'nullable|string|max:500',
            'topbar_instagram_text_en' => 'nullable|string|max:500',
            'topbar_instagram_text_ru' => 'nullable|string|max:500',
            'header_search_title_tr' => 'nullable|string|max:255',
            'header_search_title_en' => 'nullable|string|max:255',
            'header_search_title_ru' => 'nullable|string|max:255',
            'header_search_placeholder_tr' => 'nullable|string|max:255',
            'header_search_placeholder_en' => 'nullable|string|max:255',
            'header_search_placeholder_ru' => 'nullable|string|max:255',
            'header_search_submit_tr' => 'nullable|string|max:100',
            'header_search_submit_en' => 'nullable|string|max:100',
            'header_search_submit_ru' => 'nullable|string|max:100',
            'header_search_popular_tr' => 'nullable|string|max:255',
            'header_search_popular_en' => 'nullable|string|max:255',
            'header_search_popular_ru' => 'nullable|string|max:255',
            'header_search_popular_items_tr' => 'nullable|string|max:2000',
            'header_search_popular_items_en' => 'nullable|string|max:2000',
            'header_search_popular_items_ru' => 'nullable|string|max:2000',
            '404_title_ar' => 'nullable|string|max:255',
            '404_title_en' => 'nullable|string|max:255',
            '404_desc_ar' => 'nullable|string|max:1000',
            '404_desc_en' => 'nullable|string|max:1000',
            '404_btn_ar' => 'nullable|string|max:100',
            '404_btn_en' => 'nullable|string|max:100',
        ];
    }
}
