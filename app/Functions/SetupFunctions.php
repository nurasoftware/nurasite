<?php

namespace App\Functions;

use App\Models\Post;
use App\Models\PostContent;
use App\Models\User;
use App\Models\PostType;
use App\Models\PostTypeContent;
use App\Models\PostTypeTaxonomy;
use App\Models\PostTypeTaxonomyContent;
use App\Models\Language;
use App\Models\Block;
use App\Models\Theme;
use App\Models\ThemeButton;
use App\Models\ThemeStyle;
use App\Models\ThemeMenu;
use App\Models\ThemeMenuItem;
use App\Models\ThemeMenuContent;
use App\Models\Form;
use App\Models\FormDataStatus;
use App\Models\FormField;
use App\Models\FormFieldContent;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SetupFunctions
{

    // Add default post types, if not exists
    public static function check_default_post_types()
    {
        $default_language = Language::get_default_language();
        if (! $default_language) exit('Error. Default language not set.');

        if (PostType::where('type', 'page')->doesntExist()) {
            $post_type_page = PostType::create([
                'type' => 'page',
                'show_in_admin_menu' => 1,
                'admin_menu_icon' => '<i class="bi-files"></i>',
                'core' => 1,
                'active' => 1,
            ]);

            PostTypeContent::create([
                'lang_id' => $default_language->id,
                'post_type_id' => $post_type_page->id,
                'name' => 'Page',
                'labels' => '{"singular":"Page","plural":"Pages","create":"Create new page","update":"Update page","delete":"Delete page","all":"All pages","search":"Search in pages"}',
            ]);
        }

        if (PostType::where('type', 'post')->doesntExist()) {
            $post_type_post = PostType::create([
                'type' => 'post',
                'show_in_admin_menu' => 1,
                'admin_menu_icon' => '<i class="bi-file-text"></i>',
                'core' => 1,
                'active' => 1,
            ]);

            PostTypeContent::create([
                'lang_id' => $default_language->id,
                'post_type_id' => $post_type_post->id,
                'name' => 'Posts',
                'slug' => 'posts',
                'labels' => '{"singular":"Post","plural":"Posts","create":"Create new post","update":"Update post","delete":"Delete post","all":"All posts","search":"Search in posts"}',
            ]);


            $post_type_taxonomy_categ = PostTypeTaxonomy::create([
                'hierarchical' => 1,
                'post_type_id' => $post_type_post->id,
                'active' => 1,
                'position' => 1,
                'admin_filter' => 1,
            ]);

            PostTypeTaxonomyContent::create([
                'lang_id' => $default_language->id,
                'post_type_taxonomy_id' => $post_type_taxonomy_categ->id,
                'name' => 'Categories',
                'slug' => 'category',
                'labels' => '{"singular":"Category","plural":"Categories","create":"Create category","update":"Update category","delete":"Delete category","all":"All categories","search":"Search category"}',
            ]);


            $post_type_taxonomy_tag = PostTypeTaxonomy::create([
                'hierarchical' => 0,
                'post_type_id' => $post_type_post->id,
                'active' => 1,
                'position' => 2,
                'admin_filter' => 1,
            ]);

            PostTypeTaxonomyContent::create([
                'lang_id' => $default_language->id,
                'post_type_taxonomy_id' => $post_type_taxonomy_tag->id,
                'name' => 'Tags',
                'slug' => 'tag',
                'labels' => '{"singular":"Tag","plural":"Tags","create":"Create tag","update":"Update tag","delete":"Delete tag","all":"All tags","search":"Search tag"}',
            ]);
        }
        return;
    }


    // Add a default language, if not exists        
    public static function check_default_language()
    {
        if (Language::where('is_default', 1)->doesntExist()) {
            Language::updateOrCreate(['code' => 'en'], [
                'is_default' => 1,
                'name' => 'English',
                'locale' => 'en_US',
                'status' => 'active',
                'timezone' => 'Europe/London',
                'dir' => 'ltr',
            ]);
        }
    }


    public static function check_default_website_settings()
    {
        // first admin user_id
        $admin_user = User::with('roles')->get()->filter(
            fn($user) => $user->roles->where('name', 'admin')->first()
        )->first();

        // id for page type
        $page_post_type = PostType::where(['type' => 'page'])->first();

        // Add contact page, if not exists
        $pivlu_contact_page_identificator = md5('pivlu_contact_page');
        if (Post::where(['identificator' => $pivlu_contact_page_identificator])->doesntExist()) {
            $contact_page_post = Post::create([
                'post_type_id' => $page_post_type->id,
                'identificator' => $pivlu_contact_page_identificator,
                'status' => 'published',
                'user_id' => $admin_user->id
            ]);

            PostContent::create([
                'lang_id' => Language::get_default_language()->id,
                'post_id' => $contact_page_post->id,
                'title' => 'Contact',
                'slug' => 'contact'
            ]);

            $contact_block_form = Block::create([
                'type' => 'form',
                'post_id' => $contact_page_post->id,
                'source' => 'posts',
                'label' => 'Contact form',
                'position' => 1,
                'user_id' => $admin_user->id
            ]);

            $contact_form = Form::first();

            $block_settings = array('form_id' => $contact_form->id);
            $contact_block_form->update(['settings' => serialize($block_settings)]);

            $contact_page_post->update(['blocks' => serialize(['id' => $contact_block_form->id, 'type' => 'form'])]);
        }
    }


    public static function check_form()
    {
        // add default dorms messages statuses (new and closed)
        FormDataStatus::firstOrCreate(
            ['is_new' => 1],
            ['label' => 'New', 'description' => 'This is the default status for new messages.', 'color' => '#14a151']
        );
        FormDataStatus::firstOrCreate(
            ['is_closed' => 1],
            ['label' => 'Closed', 'description' => 'This message is mark as closed. No future action is needed.', 'color' => '#1a1a1a']
        );



        // Add a contact form, if no form exists
        if (Form::doesntExist()) {
            $contact_form = Form::create([
                'label' => 'Contact form',
                'active' => 1,
            ]);

            // insert NAME field
            $field_name = FormField::create([
                'form_id' => $contact_form->id,
                'type' => 'text',
                'required' => 1,
                'col_md' => 6,
                'active' => 1,
                'position' => 0,
                'protected' => 1,
                'is_default_name' => 1
            ]);
            foreach (admin_languages() as $lang) {
                FormFieldContent::create(['form_id' => $contact_form->id, 'field_id' => $field_name->id, 'lang_id' => $lang->id, 'label' => 'Name']);
            }

            // insert EMAIL field
            $field_email = FormField::create([
                'form_id' => $contact_form->id,
                'type' => 'email',
                'required' => 1,
                'col_md' => 6,
                'active' => 1,
                'position' => 1,
                'protected' => 1,
                'is_default_email' => 1
            ]);
            foreach (admin_languages() as $lang) {
                FormFieldContent::create(['form_id' => $contact_form->id, 'field_id' => $field_email->id, 'lang_id' => $lang->id, 'label' => 'Email']);
            }

            // insert SUBJECT field
            $field_subject = FormField::create([
                'form_id' => $contact_form->id,
                'type' => 'text',
                'required' => 1,
                'col_md' => 12,
                'active' => 1,
                'position' => 2,
                'protected' => 1,
                'is_default_subject' => 1
            ]);
            foreach (admin_languages() as $lang) {
                FormFieldContent::create(['form_id' => $contact_form->id, 'field_id' => $field_subject->id, 'lang_id' => $lang->id, 'label' => 'Subject']);
            }

            // insert MESSAGE field
            $field_message = FormField::create([
                'form_id' => $contact_form->id,
                'type' => 'textarea',
                'required' => 1,
                'col_md' => 12,
                'active' => 1,
                'position' => 3,
                'protected' => 1,
                'is_default_message' => 1
            ]);
            foreach (admin_languages() as $lang) {
                FormFieldContent::create(['form_id' => $contact_form->id, 'field_id' => $field_message->id, 'lang_id' => $lang->id, 'label' => 'Message']);
            }
        }
    }

    // Add default theme, if not exists        
    public static function check_default_theme()
    {

        if (Theme::where('is_active', 1)->doesntExist()) {
            Theme::create([
                'is_active' => 1,
                'label' => 'Default theme',
                'slug' => 'pivlu_default',
                'menu_id' => ThemeMenu::where('is_default', 1)->value('id'),
            ]);
        }
    }



    // Add a default button, if not exists        
    public static function check_default_button()
    {
        if (ThemeButton::where('is_default', 1)->doesntExist()) {
            $data = [
                'bg_color' => config('pivlu.defaults.button_bg_color'),
                'font_color' => config('pivlu.defaults.button_font_color'),
                'border_color' => config('pivlu.defaults.button_border_color'),
                'bg_color_hover' => config('pivlu.defaults.button_bg_color_hover'),
                'font_color_hover' => config('pivlu.defaults.button_font_color_hover'),
                'border_color_hover' => config('pivlu.defaults.button_border_color_hover'),
                'shadow' => null,
                'rounded' => null,
                "font_weight" => 'normal',
                "size" => null,
            ];

            ThemeButton::create([
                'is_default' => 1,
                'label' => 'Default button',
                'data' => json_encode($data)
            ]);
        }
    }


    // Add a default style, if not exists        
    public static function check_default_style()
    {
        if (ThemeStyle::where('is_default', 1)->doesntExist()) {
            $data = [
                'text_color' => config('pivlu.defaults.font_color'),
                'text_size' => config('pivlu.defaults.font_size'),
                'h1_size' => config('pivlu.defaults.h1_size'),
                'h2_size' => config('pivlu.defaults.h2_size'),
                'h3_size' => config('pivlu.defaults.h3_size'),

                "link_color" => config('pivlu.defaults.link_color'),
                "link_color_hover" => config('pivlu.defaults.link_color_hover'),
                "link_color_underline" => config('pivlu.defaults.link_color_underline'),
                "link_color_underline_hover" => config('pivlu.defaults.link_color_underline_hover'),
                "link_decoration" => config('pivlu.defaults.link_decoration'),
                "link_hover_decoration" => config('pivlu.defaults.link_hover_decoration'),

                "nav_bg_color" => config('pivlu.defaults.nav_bg_color'),
                "nav_font_color" => config('pivlu.defaults.nav_font_color'),
                "nav_font_size" => config('pivlu.defaults.nav_font_size'),
                "nav_link_color" => config('pivlu.defaults.nav_link_color'),
                "nav_link_color_hover" => config('pivlu.defaults.nav_link_color_hover'),
                "nav_link_color_underline" => config('pivlu.defaults.nav_link_color_underline'),
                "nav_link_hover_decoration" => config('pivlu.defaults.nav_link_hover_decoration'),

                "dropdown_font_color" => config('pivlu.defaults.dropdown_font_color'),
                "dropdown_bg_color" => config('pivlu.defaults.dropdown_bg_color'),
                "dropdown_link_color" => config('pivlu.defaults.dropdown_link_color'),
                "dropdown_link_color_hover" => config('pivlu.defaults.dropdown_link_color_hover'),
                "dropdown_link_color_underline" => config('pivlu.defaults.dropdown_link_color_underline'),
                "dropdown_bg_color_hover" => config('pivlu.defaults.dropdown_bg_color_hover'),
                "dropdown_link_hover_decoration" => config('pivlu.defaults.dropdown_link_hover_decoration'),
            ];

            ThemeStyle::create([
                'is_default' => 1,
                'label' => 'Default style',
                'data' => json_encode($data)
            ]);
        }
    }


    public static function check_default_menu()
    {
        // Add default menu, if not exists
        if (ThemeMenu::where(['is_default' => 1])->doesntExist()) {
            $menu = ThemeMenu::create([
                'label' => 'Default menu',
                'is_default' => 1,
            ]);

            $menu_item = ThemeMenuItem::create([
                'menu_id' => $menu->id,
                'type' => 'homepage',
                'position' => 1
            ]);

            ThemeMenuContent::create([
                'lang_id' => Language::get_default_language()->id,
                'menu_id' => $menu->id,
                'item_id' => $menu_item->id,
                'label' => 'Home'
            ]);
        }
    }


    // Add default roles and permissions, if not exists
    public static function check_default_roles_and_permissions()
    {
        $post_types = PostType::all();

        // DEFAULT ROLES
        Role::firstOrCreate(
            ['name' => 'admin'],
            ['is_core' => 1, 'group' => 'admin', 'module' => 'website', 'label' => 'Administrator', 'description' => 'Administrator: Has complete control over the entire Pivlu site, including access to all features, settings, and the ability to manage any account.']
        );

        Role::firstOrCreate(
            ['name' => 'website_editor'],
            ['is_core' => 1, 'group' => 'internal', 'module' => 'website', 'label' => 'Website editor', 'description' => 'Editor: By dfault, editor can manage and publish all posts and pages, manage post types, moderate comments, but cannot access settings.']
        );

        Role::firstOrCreate(
            ['name' => 'website_author'],
            ['is_core' => 1, 'group' => 'internal', 'module' => 'website', 'label' => 'Website author', 'description' => 'Author: By default, author has the ability to create, edit, and publish their own items, but not those created by others.']
        );

        Role::firstOrCreate(
            ['name' => 'website_contributor'],
            ['is_core' => 1, 'group' => 'internal', 'module' => 'website', 'label' => 'Website contributor', 'description' => 'Contributor: By default, contributor can create and edit their own items but must submit them for approval by an Editor or Administrator to be published.']
        );

        Role::firstOrCreate(
            ['name' => 'registered'],
            ['is_core' => 1, 'group' => 'registered', 'module' => 'website', 'label' => 'Registered user',  'description' => 'Registered: Registered user. Has the permissions set by plugins (for example, using the e-commerce plugin allows registered users to purchase products and make payments)...']
        );



        // DEFAULT PERMISSIONS - POSTS TYPES            
        foreach ($post_types as $post_type) {
            $perm_index = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_index'],
                [
                    'is_core' => 1,
                    'description' => 'Access to this section.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_view = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_view'],
                [
                    'is_core' => 1,
                    'description' => 'Permission to view their own content.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_viewAny =  Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_viewAny'],
                [
                    'is_core' => 1,
                    'description' => 'Permissio to view any content, including those created by others.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_create = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_create'],
                [
                    'is_core' => 1,
                    'description' => 'Create articles.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_update = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_update'],
                [
                    'is_core' => 1,
                    'description' => 'Update their own content.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_updateAny = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_updateAny'],
                [
                    'is_core' => 1,
                    'description' => 'Update any content, including those created by others.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_delete = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_delete'],
                [
                    'is_core' => 1,
                    'description' => 'Delete their own content.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_deleteAny = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_deleteAny'],
                [
                    'is_core' => 1,
                    'description' => 'Delete any content, including those created by others.',
                    'attention' => 1,
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_publish = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_publish'],
                [
                    'is_core' => 1,
                    'description' => 'Publish their own articles.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_publishAny = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_publishAny'],
                [
                    'is_core' => 1,
                    'description' => 'Publish any articles, including those created by others.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_update_published = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_update_published'],
                [
                    'is_core' => 1,
                    'description' => 'Edit or unpublish own articles after they are published.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_updateAny_published = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_updateAny_published'],
                [
                    'is_core' => 1,
                    'description' => 'Edit or unpublish any articles from any author after they are published.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_create_taxonomies = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_create_taxonomies'],
                [
                    'is_core' => 1,
                    'description' => 'The user can create taxonomies (categories, tags...)',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_update_taxonomies = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_update_taxonomies'],
                [
                    'is_core' => 1,
                    'description' => 'The user can update any taxononomy (categories, tags...).',
                    'attention' => 1,
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_delete_taxonomies = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_delete_taxonomies'],
                [
                    'is_core' => 1,
                    'description' => 'The user can delete any taxononomy (categories, tags...).',
                    'attention' => 1,
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_view_comments = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_view_comments'],
                [
                    'is_core' => 1,
                    'description' => 'View comments and reactions.',
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_update_comments = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_update_comments'],
                [
                    'is_core' => 1,
                    'description' => 'Edit comments and reactions.',
                    'attention' => 1,
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );

            $perm_delete_comments = Permission::firstOrCreate(
                ['post_type_id' => $post_type->id ?? null, 'name' => $post_type->type . '_delete_comments'],
                [
                    'is_core' => 1,
                    'description' => 'Delete comments and reactions.',
                    'group_type' => 'posts',
                    'attention' => 1,
                    'module_group' => 'website',
                    'module' => 'post_types',
                ]
            );


            $perm_index->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [
                            'switchCheck-' . $perm_view->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_viewAny->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_create->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_update->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_updateAny->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_delete->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_deleteAny->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_publish->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_publishAny->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_update_published->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_updateAny_published->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_create_taxonomies->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_update_taxonomies->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_delete_taxonomies->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_view_comments->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_update_comments->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_delete_comments->id ?? null  => 'disabled',
                        ],
                        'checked' => []
                    ]
                )
            ]);


            $perm_view->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_viewAny->id ?? null  => 'disabled',
                        ]
                    ]
                )
            ]);

            $perm_viewAny->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_view->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_create->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_update->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_updateAny->id ?? null  => 'disabled',
                        ]
                    ]
                )
            ]);

            $perm_updateAny->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_update->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_delete->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_deleteAny->id ?? null  => 'disabled',
                        ]
                    ]
                )
            ]);

            $perm_deleteAny->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_delete->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_publish->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_publishAny->id ?? null  => 'disabled',
                        ]
                    ]
                )
            ]);

            $perm_publishAny->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_publish->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_update_published->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_updateAny_published->id ?? null  => 'disabled',
                        ]
                    ]
                )
            ]);

            $perm_updateAny_published->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_update_published->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_create_taxonomies->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_update_taxonomies->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_delete_taxonomies->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_view_comments->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [
                            'switchCheck-' . $perm_update_comments->id ?? null  => 'disabled',
                            'switchCheck-' . $perm_delete_comments->id ?? null  => 'disabled',
                        ],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_update_comments->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_view_comments->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);

            $perm_delete_comments->update([
                'actions' => json_encode(
                    [
                        'unchecked' => [],
                        'checked' => [
                            'switchCheck-' . $perm_index->id ?? null  => 'enabled',
                            'switchCheck-' . $perm_view_comments->id ?? null  => 'enabled',
                        ]
                    ]
                )
            ]);
        }


        // DEFAULT PERMISSIONS - POST TYPES ACCESS
        Permission::firstOrCreate(
            ['name' => 'create_custom_post_type'],
            [
                'is_core' => 1,
                'description' => 'Create custom post type.',
                'attention' => 1,
                'module_group' => 'website',
                'module' => 'post_types',
            ]
        );

        Permission::firstOrCreate(
            ['name' => 'update_custom_post_type'],
            [
                'is_core' => 1,
                'description' => 'Update custom post type.',
                'attention' => 1,
                'module_group' => 'website',
                'module' => 'post_types',
            ]
        );

        Permission::firstOrCreate(
            ['name' => 'delete_custom_post_type'],
            [
                'is_core' => 1,
                'description' => 'Delete custom post type.',
                'attention' => 1,
                'module_group' => 'website',
                'module' => 'post_types',
            ]
        );


        // DEFAULT PERMISSIONS - FORMS
        $perm_view_forms_messages = Permission::firstOrCreate(
            ['name' => 'view_forms_messages'],
            [
                'is_core' => 1,
                'description' => 'View messages from forms',
                'module_group' => 'website',
                'module' => 'forms',
            ]
        );

        $perm_delete_forms_messages = Permission::firstOrCreate(
            ['name' => 'delete_forms_messages'],
            [
                'is_core' => 1,
                'description' => 'Delete forms messages.',
                'attention' => 1,
                'module_group' => 'website',
                'module' => 'forms',
            ]
        );

        $perm_reply_forms_messages = Permission::firstOrCreate(
            ['name' => 'reply_forms_messages'],
            [
                'is_core' => 1,
                'description' => 'Reply to forms messages.',
                'attention' => 1,
                'module_group' => 'website',
                'module' => 'forms',
            ]
        );

        $perm_view_forms_messages->update([
            'actions' => json_encode(
                [
                    'unchecked' => [
                        'switchCheck-' . $perm_delete_forms_messages->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_reply_forms_messages->id ?? null  => 'disabled',
                    ],
                    'checked' => []
                ]
            )
        ]);


        // DEFAULT PERMISSIONS - THEMES
        $perm_view_themes = Permission::firstOrCreate(
            ['name' => 'view_themes'],
            [
                'is_core' => 1,
                'description' => 'View themes and theme builder components (menus, styles, buttons, custom code...)',
                'module_group' => 'website',
            ]
        );

        $perm_install_themes = Permission::firstOrCreate(
            ['name' => 'install_themes'],
            [
                'is_core' => 1,
                'description' => 'Create or install new themes.',
                'module_group' => 'website',
            ]
        );

        $perm_update_themes = Permission::firstOrCreate(
            ['name' => 'update_themes'],
            [
                'is_core' => 1,
                'description' => 'Modify themes and manage theme builder components (menus, styles, buttons, custom code...)',
                'attention' => 1,
                'module_group' => 'website',
            ]
        );

        $perm_delete_themes = Permission::firstOrCreate(
            ['name' => 'delete_themes'],
            [
                'is_core' => 1,
                'description' => 'Delete themes.',
                'module_group' => 'website',
            ]
        );

        $perm_switch_themes = Permission::firstOrCreate(
            ['name' => 'switch_themes'],
            [
                'is_core' => 1,
                'description' => 'Switch themes (activate themes).',
                'attention' => 1,
                'module_group' => 'website',
            ]
        );

        $perm_view_themes->update([
            'actions' => json_encode(
                [
                    'unchecked' => [
                        'switchCheck-' . $perm_install_themes->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_update_themes->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_delete_themes->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_switch_themes->id ?? null  => 'disabled',
                    ],
                    'checked' => []
                ]
            )
        ]);


        // DEFAULT PERMISSIONS - ACCOUNTS
        $perm_view_users = Permission::firstOrCreate(
            ['name' => 'view_accounts'],
            ['is_core' => 1, 'description' => 'View all accounts.']
        );

        $perm_create_users = Permission::firstOrCreate(
            ['name' => 'create_account'],
            ['is_core' => 1, 'description' => 'Create accounts.']
        );

        $perm_update_users = Permission::firstOrCreate(
            ['name' => 'update_account'],
            ['is_core' => 1, 'description' => 'Update accounts details.', 'attention' => 1]
        );

        $perm_delete_users = Permission::firstOrCreate(
            ['name' => 'delete_account'],
            ['is_core' => 1, 'description' => 'Delete accounts.', 'attention' => 1]
        );

        $perm_view_users->update([
            'actions' => json_encode(
                [
                    'unchecked' => [
                        'switchCheck-' . $perm_create_users->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_update_users->id ?? null  => 'disabled',
                        'switchCheck-' . $perm_delete_users->id ?? null  => 'disabled',
                    ],
                    'checked' => []
                ]
            )
        ]);

        // ADD DEFAULT PERMISSIONS TO ROLES
        $role_website_editor = Role::where('name', 'website_editor')->first();
        $role_website_author = Role::where('name', 'website_author')->first();
        $role_website_contributor = Role::where('name', 'website_contributor')->first();
        $permissions = Permission::all();

        // Editor permissions
        foreach ($post_types as $post_type) {
            $editor_perms = [
                $post_type->type . '_index',
                $post_type->type . '_viewAny',
                $post_type->type . '_create',
                $post_type->type . '_updateAny',
                $post_type->type . '_deleteAny',
                $post_type->type . '_publishAny',
                $post_type->type . '_updateAny_published',
                $post_type->type . '_create_taxonomies',
                $post_type->type . '_update_taxonomies',
                $post_type->type . '_view_comments',
                $post_type->type . '_update_comments',
                $post_type->type . '_delete_comments',
                $post_type->type . '_create_custom_post_type',
                $post_type->type . '_update_custom_post_type',
                $post_type->type . '_delete_custom_post_type',
            ];
            foreach ($permissions as $permission) {
                if (in_array($permission->name, $editor_perms)) $permission->assignRole($role_website_editor->name);
            }

            // Author permissions
            $author_perms = [
                $post_type->type . '_index',
                $post_type->type . '_view',
                $post_type->type . '_create',
                $post_type->type . '_update',
                $post_type->type . '_publish',
            ];
            foreach ($permissions as $permission) {
                if (in_array($permission->name, $author_perms)) $permission->assignRole($role_website_author->name);
            }

            // Contributor permissions
            $contributor_perms = [
                $post_type->type . '_index',
                $post_type->type . '_view',
                $post_type->type . '_create',
                $post_type->type . '_update',
            ];
            foreach ($permissions as $permission) {
                if (in_array($permission->name, $contributor_perms)) $permission->assignRole($role_website_contributor->name);
            }
        }
    }
}
