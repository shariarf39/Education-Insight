<?php

namespace App\Support;

/**
 * Central permission registry. Permission names follow "{action}_{resource}".
 * The role matrix below is the default; it can be edited in Admin → Users → Roles.
 */
class Permissions
{
    public const CRUD = ['view_any', 'view', 'create', 'update', 'delete'];

    /** resource => actions */
    public static function resources(): array
    {
        $crud = self::CRUD;

        return [
            'post' => [...$crud, 'restore', 'force_delete', 'publish', 'approve', 'edit_others'],
            'category' => $crud,
            'tag' => [...$crud, 'merge'],
            'comment' => $crud,
            'media' => $crud,
            'homepage_section' => $crud,
            'menu' => $crud,
            'breaking_news' => $crud,
            'ad' => $crud,
            'ad_position' => $crud,
            'poll' => $crud,
            'gallery' => $crud,
            'video' => $crud,
            'epaper' => $crud,
            'notice' => $crud,
            'job_circular' => $crud,
            'result' => $crud,
            'routine' => $crud,
            'calendar_event' => $crud,
            'page' => $crud,
            'subscriber' => [...$crud, 'export', 'send_digest'],
            'push_notification' => [...$crud, 'send'],
            'contact_message' => $crud,
            'redirect' => $crud,
            'user' => $crud,
            'role' => $crud,
            'blocked_ip' => $crud,
        ];
    }

    /** Non-resource permissions (pages / tools). */
    public const EXTRA = [
        'manage_settings', 'manage_seo', 'view_reports', 'view_activity_log', 'manage_backups', 'clear_cache', 'view_dashboard',
    ];

    public static function all(): array
    {
        $names = [];
        foreach (self::resources() as $resource => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$action}_{$resource}";
            }
        }

        return array_merge($names, self::EXTRA);
    }

    public static function crudFor(string ...$resources): array
    {
        $out = [];
        foreach ($resources as $r) {
            foreach (self::resources()[$r] as $a) {
                $out[] = "{$a}_{$r}";
            }
        }

        return $out;
    }

    /** Default role → permissions matrix. */
    public static function roleMatrix(): array
    {
        $editorial = ['category', 'tag', 'comment', 'media', 'homepage_section', 'menu', 'breaking_news', 'poll', 'gallery', 'video',
            'epaper', 'notice', 'job_circular', 'result', 'routine', 'calendar_event', 'push_notification'];

        return [
            'Super Admin' => self::all(),
            'Admin' => array_values(array_diff(self::all(), ['delete_role'])),
            'Editor' => array_merge(self::crudFor('post', ...$editorial), ['view_dashboard', 'view_reports', 'clear_cache']),
            'Sub-editor' => array_merge(
                ['view_any_post', 'view_post', 'create_post', 'update_post', 'edit_others_post', 'approve_post'],
                self::crudFor('tag', 'comment', 'media', 'breaking_news', 'notice', 'job_circular', 'result', 'routine', 'calendar_event'),
                ['view_any_category', 'view_category', 'view_dashboard']
            ),
            'Reporter' => ['view_any_post', 'view_post', 'create_post', 'update_post', 'view_any_media', 'view_media', 'create_media',
                'view_any_category', 'view_category', 'view_any_tag', 'create_tag', 'view_dashboard'],
            'Contributor' => ['view_any_post', 'view_post', 'create_post', 'update_post', 'view_any_media', 'create_media', 'view_dashboard'],
            'SEO Manager' => array_merge(
                ['view_any_post', 'view_post', 'update_post', 'edit_others_post', 'manage_seo', 'view_reports', 'view_dashboard'],
                self::crudFor('redirect', 'tag'),
                ['view_any_category', 'view_category', 'update_category', 'view_any_page', 'view_page', 'update_page']
            ),
            'Ad Manager' => array_merge(self::crudFor('ad', 'ad_position'), ['view_reports', 'view_dashboard']),
        ];
    }
}
